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

namespace block_sqlreports\local;

use report_sql\local\query;

/**
 * Tests for the list-of-reports scoping, access and hidden/chart handling.
 *
 * @package   block_sqlreports
 * @copyright 2026 Marcus Green
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \block_sqlreports\local\report_list
 */
final class report_list_test extends \advanced_testcase {
    use \block_sqlreports\tests\helper;

    protected function tearDown(): void {
        $this->drop_report_views();
        parent::tearDown();
    }

    /**
     * Save and publish a report that every user may view (unless overridden).
     *
     * @param string $name Report name.
     * @param int $courseid Course scope (0 = site).
     * @param array $extra Overrides for the form data.
     * @return int Query id.
     */
    private function make_report(string $name, int $courseid = 0, array $extra = []): int {
        $id = query::save((object) array_merge([
            'name'         => $name,
            'querysql'     => 'SELECT id, shortname FROM {course}',
            'courseid'     => $courseid,
            'visible'      => 1,
            'audiencetype' => query::AUDIENCE_ALLUSERS,
        ], $extra));
        query::get($id)->publish();
        return $id;
    }

    /**
     * Names of the items in one section key, or null when the section is absent.
     *
     * @param array $sections Output of report_list::for_viewer().
     * @param string $key Section key.
     * @return string[]|null
     */
    private function names(array $sections, string $key): ?array {
        foreach ($sections as $section) {
            if ($section['key'] === $key) {
                return array_column($section['items'], 'name');
            }
        }
        return null;
    }

    public function test_site_page_lists_only_site_reports(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->make_report('Site report');
        $this->make_report('Course A report', (int) $this->getDataGenerator()->create_course()->id);

        $sections = report_list::for_viewer(\context_system::instance(), (int) SITEID, true, true);

        $this->assertCount(1, $sections);
        $this->assertSame(['Site report'], $this->names($sections, report_list::SECTION_SITE));
    }

    public function test_course_page_lists_its_course_and_site_reports_but_not_other_courses(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $gen = $this->getDataGenerator();
        $coursea = $gen->create_course();
        $courseb = $gen->create_course();
        $this->make_report('Site report');
        $this->make_report('Course A report', (int) $coursea->id);
        $this->make_report('Course B report', (int) $courseb->id);

        $sections = report_list::for_viewer(
            \context_course::instance($coursea->id),
            (int) $coursea->id,
            true,
            true
        );

        $this->assertSame(['Site report'], $this->names($sections, report_list::SECTION_SITE));
        $this->assertSame(['Course A report'], $this->names($sections, report_list::SECTION_COURSE));
    }

    public function test_section_toggles_drop_their_section(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $this->make_report('Site report');
        $this->make_report('Course report', (int) $course->id);
        $context = \context_course::instance($course->id);

        $courseonly = report_list::for_viewer($context, (int) $course->id, false, true);
        $this->assertNull($this->names($courseonly, report_list::SECTION_SITE));
        $this->assertSame(['Course report'], $this->names($courseonly, report_list::SECTION_COURSE));

        $siteonly = report_list::for_viewer($context, (int) $course->id, true, false);
        $this->assertNull($this->names($siteonly, report_list::SECTION_COURSE));
        $this->assertSame(['Site report'], $this->names($siteonly, report_list::SECTION_SITE));
    }

    public function test_audience_decides_who_sees_a_report(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $teacherrole = (int) $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        $this->make_report('Teachers only', (int) $course->id, [
            'audiencetype'  => query::AUDIENCE_COURSEROLE,
            'audienceroles' => [$teacherrole],
        ]);
        $context = \context_course::instance($course->id);

        $teacher = $gen->create_and_enrol($course, 'editingteacher');
        $student = $gen->create_and_enrol($course, 'student');

        $this->setUser($teacher);
        $this->assertSame(['Teachers only'], $this->names(
            report_list::for_viewer($context, (int) $course->id, true, true),
            report_list::SECTION_COURSE
        ));

        $this->setUser($student);
        $this->assertSame([], report_list::for_viewer($context, (int) $course->id, true, true));
    }

    public function test_hidden_reports_need_the_capability(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->make_report('Hidden report', 0, ['visible' => 0]);
        $syscontext = \context_system::instance();

        $viewer = $this->getDataGenerator()->create_user();
        $this->setUser($viewer);
        $this->assertSame([], report_list::for_viewer($syscontext, (int) SITEID, true, false));

        $roleid = create_role('Hidden report viewer', 'hiddenreportviewer', '', '');
        assign_capability('block/sqlreports:viewhiddenreports', CAP_ALLOW, $roleid, $syscontext->id, true);
        role_assign($roleid, $viewer->id, $syscontext->id);

        $sections = report_list::for_viewer($syscontext, (int) SITEID, true, false);
        $this->assertSame(['Hidden report'], $this->names($sections, report_list::SECTION_SITE));
        $this->assertTrue($sections[0]['items'][0]['hidden']);
    }

    public function test_unpublished_reports_are_never_listed(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        query::save((object) [
            'name'         => 'Draft report',
            'querysql'     => 'SELECT id FROM {course}',
            'courseid'     => 0,
            'visible'      => 1,
            'audiencetype' => query::AUDIENCE_ALLUSERS,
        ]);

        $this->assertSame([], report_list::for_viewer(\context_system::instance(), (int) SITEID, true, true));
    }

    public function test_chart_link_only_when_a_chart_report_exists(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->make_report('Table only');
        $this->make_report('With chart', 0, [
            'chart_type'  => 'bar',
            'chart_xcol'  => 'id',
            'chart_ycol'  => 'id',
        ]);

        $items = report_list::for_viewer(\context_system::instance(), (int) SITEID, true, false)[0]['items'];
        $byname = array_column($items, null, 'name');

        $this->assertNull($byname['Table only']['charturl']);
        $this->assertStringContainsString('/reportbuilder/view.php?id=', $byname['With chart']['charturl']);
        $this->assertStringNotContainsString(
            $byname['With chart']['url'],
            $byname['With chart']['charturl'],
            'The chart link must point at the chart report, not the table report.'
        );
    }

    public function test_items_are_sorted_by_name(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->make_report('Zebra');
        $this->make_report('Apple');

        $sections = report_list::for_viewer(\context_system::instance(), (int) SITEID, true, false);
        $this->assertSame(['Apple', 'Zebra'], $this->names($sections, report_list::SECTION_SITE));
    }
}
