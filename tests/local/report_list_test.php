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
 * Tests for the list-of-reports scoping, access and chart handling.
 *
 * @package   block_sqlreports
 * @copyright 2026 Catalyst IT Australia
 * @author    Matthew Hilton <matthewhilton@catalyst-au.net>
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \block_sqlreports\local\report_list
 */
final class report_list_test extends \advanced_testcase {
    use \block_sqlreports\tests\helper;

    /**
     * Drop the report views before the framework resets the database.
     */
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
            'name' => $name,
            'querysql' => 'SELECT id, shortname FROM {course}',
            'courseid' => $courseid,
            'visible' => 1,
            'audiencetype' => query::AUDIENCE_ALLUSERS,
        ], $extra));
        query::get($id)->publish();
        return $id;
    }

    /**
     * Names of the reports in one section, or null when the section is absent.
     *
     * @param report_list_section[] $sections Output of report_list::for_viewer().
     * @param section_type $type Which section to read.
     * @return string[]|null
     */
    private function names(array $sections, section_type $type): ?array {
        foreach ($sections as $section) {
            if ($section->type === $type) {
                return array_map(static fn(report_list_item $item): string => $item->name, $section->items);
            }
        }
        return null;
    }

    /**
     * On the site front page only site reports are listed, even when the course group is requested.
     */
    public function test_site_page_lists_only_site_reports(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->make_report('Site report');
        $this->make_report('Course A report', (int) $this->getDataGenerator()->create_course()->id);

        $sections = report_list::for_viewer(pagecourseid: (int) SITEID, showsite: true, showcourse: true);

        $this->assertCount(1, $sections);
        $this->assertSame(['Site report'], $this->names($sections, section_type::Site));
    }

    /**
     * A course page lists that course's reports and the site reports, but not another course's.
     */
    public function test_course_page_lists_its_course_and_site_reports_but_not_other_courses(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $gen = $this->getDataGenerator();
        $coursea = $gen->create_course();
        $courseb = $gen->create_course();
        $this->make_report('Site report');
        $this->make_report('Course A report', (int) $coursea->id);
        $this->make_report('Course B report', (int) $courseb->id);

        $sections = report_list::for_viewer(pagecourseid: (int) $coursea->id, showsite: true, showcourse: true);

        $this->assertSame(['Site report'], $this->names($sections, section_type::Site));
        $this->assertSame(['Course A report'], $this->names($sections, section_type::Course));
    }

    /**
     * Links carry the block's course so the report can scope its rows; the site front page adds nothing.
     */
    public function test_links_carry_the_page_course(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $this->make_report('Site report');

        $oncourse = report_list::for_viewer(pagecourseid: (int) $course->id, showsite: true, showcourse: true);
        $this->assertSame((int) $course->id, (int) $oncourse[0]->items[0]->url->get_param('pagecourseid'));

        $onsite = report_list::for_viewer(pagecourseid: (int) SITEID, showsite: true, showcourse: true);
        $this->assertNull($onsite[0]->items[0]->url->get_param('pagecourseid'));
    }

    /**
     * Turning off a toggle drops that whole section.
     */
    public function test_section_toggles_drop_their_section(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $this->make_report('Site report');
        $this->make_report('Course report', (int) $course->id);

        $courseonly = report_list::for_viewer(pagecourseid: (int) $course->id, showsite: false, showcourse: true);
        $this->assertNull($this->names($courseonly, section_type::Site));
        $this->assertSame(['Course report'], $this->names($courseonly, section_type::Course));

        $siteonly = report_list::for_viewer(pagecourseid: (int) $course->id, showsite: true, showcourse: false);
        $this->assertNull($this->names($siteonly, section_type::Course));
        $this->assertSame(['Site report'], $this->names($siteonly, section_type::Site));
    }

    /**
     * A report's audience decides who sees it: a teacher-only report is listed for the teacher, not a student.
     */
    public function test_audience_decides_who_sees_a_report(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $teacherrole = (int) $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        $this->make_report('Teachers only', (int) $course->id, [
            'audiencetype' => query::AUDIENCE_COURSEROLE,
            'audienceroles' => [$teacherrole],
        ]);

        $teacher = $gen->create_and_enrol($course, 'editingteacher');
        $student = $gen->create_and_enrol($course, 'student');

        $this->setUser($teacher);
        $this->assertSame(['Teachers only'], $this->names(
            report_list::for_viewer(pagecourseid: (int) $course->id, showsite: true, showcourse: true),
            section_type::Course
        ));

        $this->setUser($student);
        $this->assertSame([], report_list::for_viewer(pagecourseid: (int) $course->id, showsite: true, showcourse: true));
    }

    /**
     * The list adds no hidden-report rule of its own: whether a hidden report is listed is whatever
     * report_sql's view check says (a hidden report has no audience by default, so only users with
     * report_sql's own management access can open it).
     */
    public function test_hidden_reports_follow_report_sql_access(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->make_report('Hidden report', 0, ['visible' => 0, 'audiencetype' => query::AUDIENCE_DEFAULT]);

        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame([], report_list::for_viewer(pagecourseid: (int) SITEID, showsite: true, showcourse: false));

        $this->setAdminUser();
        $sections = report_list::for_viewer(pagecourseid: (int) SITEID, showsite: true, showcourse: false);
        $this->assertSame(['Hidden report'], $this->names($sections, section_type::Site));
    }

    /**
     * Draft (unpublished) reports are never listed, even for an admin.
     */
    public function test_unpublished_reports_are_never_listed(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        query::save((object) [
            'name' => 'Draft report',
            'querysql' => 'SELECT id FROM {course}',
            'courseid' => 0,
            'visible' => 1,
            'audiencetype' => query::AUDIENCE_ALLUSERS,
        ]);

        $this->assertSame([], report_list::for_viewer(pagecourseid: (int) SITEID, showsite: true, showcourse: true));
    }

    /**
     * Only reports configured with a chart get a chart link, and it points at the chart report.
     */
    public function test_chart_link_only_when_a_chart_report_exists(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->make_report('Table only');
        $this->make_report('With chart', 0, [
            'chart_type' => 'bar',
            'chart_xcol' => 'id',
            'chart_ycol' => 'id',
        ]);

        $sections = report_list::for_viewer(pagecourseid: (int) SITEID, showsite: true, showcourse: false);
        $byname = [];
        foreach ($sections[0]->items as $item) {
            $byname[$item->name] = $item;
        }

        $this->assertNull($byname['Table only']->charturl);
        $this->assertNotNull($byname['With chart']->charturl);
        $this->assertNotEquals(
            $byname['With chart']->url->get_param('id'),
            $byname['With chart']->charturl->get_param('id'),
            'The chart link must point at the chart report, not the table report.'
        );
    }

    /**
     * Reports within a section are sorted by name.
     */
    public function test_items_are_sorted_by_name(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->make_report('Zebra');
        $this->make_report('Apple');

        $sections = report_list::for_viewer(pagecourseid: (int) SITEID, showsite: true, showcourse: false);
        $this->assertSame(['Apple', 'Zebra'], $this->names($sections, section_type::Site));
    }
}
