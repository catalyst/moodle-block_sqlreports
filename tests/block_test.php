<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

declare(strict_types=1);

namespace block_sqlreports;

use report_sql\local\query;

/**
 * Smoke tests for block_sqlreports.
 *
 * @package   block_sqlreports
 * @copyright 2026 Marcus Green
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \block_sqlreports
 */
final class block_test extends \advanced_testcase {
    use \block_sqlreports\tests\helper;

    /**
     * Build a standalone page for a block instance under test.
     *
     * Blocks may not use the global $PAGE (moodle.PHP.ForbiddenGlobalUse); a fresh page in the system
     * context gives get_content() a URL and a Report Builder renderer without touching the global.
     *
     * @return \moodle_page
     */
    private function make_page(): \moodle_page {
        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_url('/');
        // Report Builder output reads the request page's URL; give the framework page one too so
        // rendering does not emit a "page did not call set_url()" debugging notice. Accessed via
        // $GLOBALS as blocks may not declare `global $PAGE` (moodle.PHP.ForbiddenGlobalUse).
        if (!$GLOBALS['PAGE']->has_set_url()) {
            $GLOBALS['PAGE']->set_url('/');
        }
        return $page;
    }

    /**
     * Drop any VIEWs left by publish() before the framework reset (which DROP TABLEs a VIEW errors on).
     */
    protected function tearDown(): void {
        $this->drop_report_views();
        parent::tearDown();
    }

    /**
     * Build a minimal valid form-data object for query::save().
     *
     * @param array $extra
     * @return \stdClass
     */
    private function formdata(array $extra = []): \stdClass {
        return (object) array_merge([
            'name'     => 'Block test view',
            'querysql' => 'SELECT id FROM {user}',
            'courseid' => 0,
            'visible'  => 1,
        ], $extra);
    }

    public function test_block_class_loads_and_declares_formats(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/sqlreports/block_sqlreports.php');

        $block = new \block_sqlreports();
        $block->init();

        $this->assertSame(get_string('pluginname', 'block_sqlreports'), $block->title);
        $this->assertTrue($block->instance_allow_multiple());

        $formats = $block->applicable_formats();
        $this->assertArrayHasKey('course-view', $formats);
        $this->assertArrayHasKey('my', $formats);
    }

    public function test_capabilities_allow_editingteacher_to_add(): void {
        // The db/access.php file grants addinstance to the editingteacher archetype.
        $caps = get_default_capabilities('editingteacher');
        $this->assertArrayHasKey('block/sqlreports:addinstance', $caps);
        $this->assertSame((string) CAP_ALLOW, (string) $caps['block/sqlreports:addinstance']);
    }

    public function test_published_menu_feeds_the_picker(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $id = query::save($this->formdata(['name' => 'Pickable']));
        query::get($id)->publish();

        $this->assertArrayHasKey($id, query::published_menu());
    }

    public function test_get_content_renders_table_and_footer_link(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/sqlreports/block_sqlreports.php');

        $this->resetAfterTest();
        $this->setAdminUser();

        $id = query::save($this->formdata(['querysql' => 'SELECT id, username FROM {user}']));
        query::get($id)->publish();
        $reportid = (int) query::get($id)->reportid();

        $block = new \block_sqlreports();
        $block->init();
        // The showfull option is off by default; opt in so the footer link is present to assert on.
        $block->config = (object) ['queryid' => $id, 'displaymode' => 'table', 'rowlimit' => 5, 'showfull' => 1];
        $block->page = $this->make_page();

        $content = $block->get_content();
        $this->assertNotNull($content);
        $this->assertStringContainsString('<table', $content->text);
        $this->assertStringContainsString('/reportbuilder/view.php', $content->footer);
        $this->assertStringContainsString('id=' . $reportid, $content->footer);
    }

    public function test_get_content_chart_mode_includes_popout(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/sqlreports/block_sqlreports.php');

        $this->resetAfterTest();
        $this->setAdminUser();

        $id = query::save($this->formdata([
            'querysql'       => 'SELECT username AS label, id AS val FROM {user}',
            'chart_type'     => 'bar',
            'chart_xcol'     => 'label',
            'chart_ycol'     => 'val',
            'chart_rowlimit' => 50,
        ]));
        query::get($id)->publish();

        $block = new \block_sqlreports();
        $block->init();
        $block->config = (object) ['queryid' => $id, 'displaymode' => 'chart', 'rowlimit' => 5];
        $block->page = $this->make_page();

        $content = $block->get_content();
        $this->assertStringContainsString(get_string('expandchart', 'block_sqlreports'), $content->text);
        // The chart is a server-rendered SVG data URI; the Expand trigger carries a larger copy.
        $this->assertStringContainsString('data:image/svg+xml;base64,', $content->text);
        $this->assertStringContainsString('data-rsblock-expand', $content->text);
        $this->assertStringContainsString('data-chart-src', $content->text);
    }

    public function test_get_content_chart_honours_saved_labelsize(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/sqlreports/block_sqlreports.php');

        $this->resetAfterTest();
        $this->setAdminUser();

        // Publish a bar chart with a non-default category-label size.
        $id = query::save($this->formdata([
            'querysql'        => 'SELECT username AS label, id AS val FROM {user}',
            'chart_type'      => 'bar',
            'chart_xcol'      => 'label',
            'chart_ycol'      => 'val',
            'chart_rowlimit'  => 50,
            'chart_labelsize' => 42,
        ]));
        query::get($id)->publish();

        $block = new \block_sqlreports();
        $block->init();
        $block->config = (object) ['queryid' => $id, 'displaymode' => 'chart', 'rowlimit' => 5];
        $block->page = $this->make_page();

        $content = $block->get_content();

        // Decode every base64 SVG data URI the block emitted (inline + Expand copy) and confirm the
        // category labels are drawn at the saved 42px (the top increment) — not the hardcoded 16px
        // default the block used before it forwarded chartmeta['labelsize'] to chart_svg::render(),
        // and not the old 32px clamp ceiling.
        preg_match_all('#data:image/svg\+xml;base64,([A-Za-z0-9+/=]+)#', $content->text, $m);
        $this->assertNotEmpty($m[1], 'expected at least one SVG data URI');
        foreach ($m[1] as $b64) {
            $this->assertStringContainsString('font-size="42"', base64_decode($b64));
        }
    }

    public function test_get_content_chart_labels_apply_textcase(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/sqlreports/block_sqlreports.php');

        $this->resetAfterTest();
        $this->setAdminUser();

        // The x-column carries a %%CASE(..., title)%% transform. It is display-only (the stored value
        // stays raw), applied by the RB entity / chart.php via query::column_textcase(). The block
        // must apply it too, or its chart labels differ from every other surface.
        $user = $this->getDataGenerator()->create_user(['username' => 'zeta_user']);

        $id = query::save($this->formdata([
            'querysql'       => 'SELECT %%CASE(username, title)%% AS label, id AS val '
                . "FROM {user} WHERE username = 'zeta_user'",
            'chart_type'     => 'bar',
            'chart_xcol'     => 'label',
            'chart_ycol'     => 'val',
            'chart_rowlimit' => 50,
        ]));
        query::get($id)->publish();

        $block = new \block_sqlreports();
        $block->init();
        $block->config = (object) ['queryid' => $id, 'displaymode' => 'chart', 'rowlimit' => 5];
        $block->page = $this->make_page();

        $content = $block->get_content();

        // Decode the SVG and confirm the label was title-cased ("Zeta_User"), not left raw ("zeta_user").
        preg_match_all('#data:image/svg\+xml;base64,([A-Za-z0-9+/=]+)#', $content->text, $m);
        $this->assertNotEmpty($m[1], 'expected at least one SVG data URI');
        $svg = base64_decode($m[1][0]);
        $this->assertStringContainsString('Zeta_User', $svg);
        $this->assertStringNotContainsString('zeta_user', $svg);
    }

    public function test_get_content_table_applies_column_transforms(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/sqlreports/block_sqlreports.php');

        $this->resetAfterTest();
        $this->setAdminUser();

        // A table (no chart) with an %%CASE()%% column and a %%TIMESTAMP()%% column. Both transforms
        // are display-only, applied by the RB data report via column callbacks — the block table must
        // apply them too or it shows raw upper/lower text and a bare epoch instead of a date.
        $epoch = 1700000000; // 2023-11-14.
        $user = $this->getDataGenerator()->create_user([
            'username' => 'zeta_user',
            'timecreated' => $epoch,
        ]);

        $id = query::save($this->formdata([
            'querysql'   => 'SELECT id, %%CASE(username, upper)%% AS uname, '
                . '%%TIMESTAMP(timecreated, dd/mm/yyyy)%% AS created '
                . "FROM {user} WHERE username = 'zeta_user'",
            'chart_type' => 'none',
        ]));
        query::get($id)->publish();

        $block = new \block_sqlreports();
        $block->init();
        $block->config = (object) ['queryid' => $id, 'displaymode' => 'table', 'rowlimit' => 5];
        $block->page = $this->make_page();

        $html = $block->get_content()->text;

        // The %%CASE(upper)%% column: raw "zeta_user" rendered upper-cased, not raw.
        $this->assertStringContainsString('ZETA_USER', $html);
        $this->assertStringNotContainsString('zeta_user', $html);
        // The %%TIMESTAMP(..., dd/mm/yyyy)%% column: epoch formatted as a date, not the bare integer.
        $this->assertStringContainsString(userdate($epoch, '%d/%m/%Y', 99, false), $html);
        $this->assertStringNotContainsString((string) $epoch, $html);
    }

    public function test_get_content_full_report_link_off_by_default(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/sqlreports/block_sqlreports.php');

        $this->resetAfterTest();
        $this->setAdminUser();

        $id = query::save($this->formdata(['querysql' => 'SELECT id, username FROM {user}']));
        query::get($id)->publish();

        $block = new \block_sqlreports();
        $block->init();
        // No showfull key: defaults to off, so the full-report link must not appear.
        $block->config = (object) ['queryid' => $id, 'displaymode' => 'table', 'rowlimit' => 5];
        $block->page = $this->make_page();

        $this->assertStringNotContainsString('/reportbuilder/view.php', $block->get_content()->footer);
    }

    public function test_get_content_published_report_pages_via_report_builder(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/sqlreports/block_sqlreports.php');

        $this->resetAfterTest();
        $this->setAdminUser();

        $gen = $this->getDataGenerator();
        for ($i = 0; $i < 12; $i++) {
            $gen->create_user();
        }
        $total = (int) $GLOBALS['DB']->count_records('user', ['deleted' => 0]);

        $id = query::save($this->formdata(['querysql' => 'SELECT id, username FROM {user}']));
        query::get($id)->publish();

        // A published query is bound to a Report Builder report, so the block renders through RB's own
        // output pipeline. RB pages the table itself, so the block's legacy Show all / Show fewer
        // toggle and partial "Showing N of M" count are superseded by a plain total row count.
        $block = new \block_sqlreports();
        $block->init();
        $block->config   = (object) ['queryid' => $id, 'displaymode' => 'table', 'rowlimit' => 5];
        $block->instance = (object) ['id' => 4242];
        $block->page = $this->make_page();

        $footer = $block->get_content()->footer;
        $this->assertStringContainsString(get_string('rowcount', 'block_sqlreports', $total), $footer);
        $this->assertStringNotContainsString('sqlreportsall=', $footer);
        $this->assertStringNotContainsString(get_string('showfewer', 'block_sqlreports'), $footer);
    }

    /**
     * Build a configured block bound to a course context, ready for a role-gate assertion.
     *
     * @param int $queryid Published query id.
     * @param \context $context Block instance context.
     * @param int[] $roles Configured role ids (empty = no restriction).
     * @return \block_sqlreports
     */
    private function role_gated_block(int $queryid, \context $context, array $roles): \block_sqlreports {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/sqlreports/block_sqlreports.php');

        $block = new \block_sqlreports();
        $block->init();
        $block->config  = (object) ['queryid' => $queryid, 'displaymode' => 'table', 'rowlimit' => 5,
            'roles' => $roles];
        $block->context = $context;
        $block->page = $this->make_page();
        return $block;
    }

    public function test_role_gate_hides_block_from_non_matching_viewer(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $id = query::save($this->formdata(['querysql' => 'SELECT id, username FROM {user}']));
        query::get($id)->publish();

        $course  = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $teacher = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);

        // A student in the course, block restricted to the teacher role → no match → block hidden.
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($user);

        $block = $this->role_gated_block($id, $context, [(int) $teacher]);
        $this->assertSame('', $block->get_content()->text);
    }

    public function test_role_gate_shows_block_to_matching_viewer(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $id = query::save($this->formdata(['querysql' => 'SELECT id, username FROM {user}']));
        query::get($id)->publish();

        $course  = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $teacher = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);

        // A teacher in the course, block restricted to the teacher role → match → block shows.
        $user = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($user);

        $block = $this->role_gated_block($id, $context, [(int) $teacher]);
        $this->assertStringContainsString('<table', $block->get_content()->text);
    }

    public function test_role_gate_empty_config_shows_to_everyone(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $id = query::save($this->formdata(['querysql' => 'SELECT id, username FROM {user}']));
        query::get($id)->publish();

        $course  = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);

        // No roles configured: a plain student still sees the block.
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($user);

        $block = $this->role_gated_block($id, $context, []);
        $this->assertStringContainsString('<table', $block->get_content()->text);
    }

    public function test_role_gate_admin_bypass(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $id = query::save($this->formdata(['querysql' => 'SELECT id, username FROM {user}']));
        query::get($id)->publish();

        $course  = \context_course::instance($this->getDataGenerator()->create_course()->id);
        $teacher = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);

        // Admin holds no course role, yet the block restricted to teacher is still shown to them.
        $this->setAdminUser();
        $block = $this->role_gated_block($id, $course, [(int) $teacher]);
        $this->assertStringContainsString('<table', $block->get_content()->text);
    }

    public function test_get_content_empty_when_unconfigured_and_not_editing(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/sqlreports/block_sqlreports.php');

        $this->resetAfterTest();
        $this->setAdminUser();

        $block = new \block_sqlreports();
        $block->init();
        $block->config = new \stdClass();
        $block->page = $this->make_page();

        $content = $block->get_content();
        $this->assertSame('', $content->text);
    }

    /**
     * A page inside a course, so the list mode's page-course scope is exercised.
     *
     * @param \stdClass $course
     * @return \moodle_page
     */
    private function make_course_page(\stdClass $course): \moodle_page {
        $page = new \moodle_page();
        $page->set_context(\context_course::instance($course->id));
        $page->set_course($course);
        $page->set_url('/');
        return $page;
    }

    /**
     * A list-mode block with the default toggles (both on) unless overridden.
     *
     * @param array $config Config overrides.
     * @param \moodle_page|null $page Page to render on (defaults to the system page).
     * @param \context|null $context Block context (defaults to the system context).
     * @return \block_sqlreports
     */
    private function list_block(array $config = [], ?\moodle_page $page = null, ?\context $context = null): \block_sqlreports {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/sqlreports/block_sqlreports.php');

        $block = new \block_sqlreports();
        $block->init();
        $block->config = (object) array_merge(
            ['displaymode' => 'list', 'showsitereports' => 1, 'showcoursereports' => 1],
            $config
        );
        $block->context = $context ?? \context_system::instance();
        $block->page = $page ?? $this->make_page();
        return $block;
    }

    /**
     * In list mode the title defaults to "Reports", and a custom title still wins.
     */
    public function test_list_mode_title_defaults_to_reports_and_custom_title_wins(): void {
        $this->resetAfterTest();

        $block = $this->list_block();
        $block->specialization();
        $this->assertSame(get_string('listtitle', 'block_sqlreports'), $block->title);

        $block = $this->list_block(['title' => 'My list']);
        $block->specialization();
        $this->assertSame('My list', $block->title);
    }

    /**
     * An author sees the course's reports under a heading, plus the manage link scoped to the course.
     */
    public function test_list_mode_lists_reports_and_manage_link_for_author(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $id = query::save($this->formdata(['name' => 'Listed course report', 'courseid' => $course->id,
            'audiencetype' => query::AUDIENCE_ALLUSERS]));
        query::get($id)->publish();

        $block = $this->list_block([], $this->make_course_page($course), \context_course::instance($course->id));
        $content = $block->get_content();

        $this->assertStringContainsString('Listed course report', $content->text);
        $this->assertStringContainsString(get_string('coursereports', 'block_sqlreports'), $content->text);
        $this->assertStringContainsString('/report/sql/index.php?courseid=' . $course->id, $content->footer);
    }

    /**
     * A viewer with nothing to list and no authoring access gets an empty block, so it hides.
     */
    public function test_list_mode_hides_block_for_viewer_with_nothing_to_list(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $content = $this->list_block()->get_content();

        $this->assertSame('', $content->text);
        $this->assertSame('', $content->footer);
    }

    /**
     * An author with nothing to list sees "No reports available" and the manage link.
     */
    public function test_list_mode_shows_empty_message_and_manage_link_to_author(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $content = $this->list_block()->get_content();

        $this->assertSame(get_string('noreports', 'block_sqlreports'), $content->text);
        $this->assertStringContainsString('/report/sql/index.php', $content->footer);
    }

    /**
     * A viewer without authoring access sees the reports but no manage link.
     */
    public function test_list_mode_gives_viewers_no_manage_link(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = query::save($this->formdata(['name' => 'Visible to all']));
        query::get($id)->publish();

        $this->setUser($this->getDataGenerator()->create_user());
        $content = $this->list_block()->get_content();

        $this->assertStringContainsString('Visible to all', $content->text);
        $this->assertSame('', $content->footer);
    }

    /**
     * The per-instance role restriction hides the list from viewers who lack the configured role.
     */
    public function test_list_mode_role_gate_hides_block(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $id = query::save($this->formdata(['name' => 'Gated', 'courseid' => $course->id,
            'audiencetype' => query::AUDIENCE_ALLUSERS]));
        query::get($id)->publish();
        $teacher = (int) $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);

        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $block = $this->list_block(
            ['roles' => [$teacher]],
            $this->make_course_page($course),
            \context_course::instance($course->id)
        );

        $this->assertSame('', $block->get_content()->text);
    }

    /**
     * The edit form rejects list mode only when both the site and course toggles are off.
     */
    public function test_list_source_errors_only_when_list_mode_has_no_source(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/edit_form.php');
        require_once($CFG->dirroot . '/blocks/sqlreports/edit_form.php');

        $errors = \block_sqlreports_edit_form::list_source_errors([
            'config_displaymode' => 'list',
            'config_showsitereports' => 0,
            'config_showcoursereports' => 0,
        ]);
        $this->assertSame(
            ['config_showsitereports' => get_string('errnolistsource', 'block_sqlreports')],
            $errors
        );

        $this->assertSame([], \block_sqlreports_edit_form::list_source_errors([
            'config_displaymode' => 'list',
            'config_showsitereports' => 0,
            'config_showcoursereports' => 1,
        ]));
        $this->assertSame([], \block_sqlreports_edit_form::list_source_errors([
            'config_displaymode' => 'table',
            'config_showsitereports' => 0,
            'config_showcoursereports' => 0,
        ]));
    }
}
