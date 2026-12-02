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

namespace block_sqlreports\output;

use report_sql\local\query;

/**
 * Tests for the mobile app's list-of-reports output.
 *
 * @package   block_sqlreports
 * @copyright 2026 Catalyst IT Australia
 * @author    Matthew Hilton <matthewhilton@catalyst-au.net>
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \block_sqlreports\output\mobile
 */
final class mobile_test extends \advanced_testcase {
    use \block_sqlreports\tests\helper;

    /**
     * Drop the report views before the framework resets the database.
     */
    protected function tearDown(): void {
        $this->drop_report_views();
        parent::tearDown();
    }

    /**
     * Insert a list-mode block instance in a course and return its id.
     *
     * @param \stdClass $course
     * @param array $config Block config.
     * @return int Block instance id.
     */
    private function list_block_in_course(\stdClass $course, array $config = []): int {
        global $DB;
        $this->use_real_renderer();
        $context = \context_course::instance($course->id);
        $configdata = (object) array_merge(
            ['displaymode' => 'list', 'showsitereports' => 1, 'showcoursereports' => 1],
            $config
        );
        $id = $DB->insert_record('block_instances', (object) [
            'blockname'          => 'sqlreports',
            'parentcontextid'    => $context->id,
            'showinsubcontexts'  => 0,
            'requiredbytheme'    => 0,
            'pagetypepattern'    => 'course-view-*',
            'subpagepattern'     => null,
            'defaultregion'      => 'side-pre',
            'defaultweight'      => 0,
            'configdata'         => base64_encode(serialize($configdata)),
            'timecreated'        => time(),
            'timemodified'       => time(),
        ]);
        \context_block::instance($id);
        return $id;
    }

    /**
     * Save and publish a report for the mobile tests.
     *
     * @param string $name
     * @param int $courseid
     * @param array $extra
     */
    private function publish(string $name, int $courseid, array $extra = []): void {
        $id = query::save((object) array_merge([
            'name'         => $name,
            'querysql'     => 'SELECT id FROM {course}',
            'courseid'     => $courseid,
            'visible'      => 1,
            'audiencetype' => query::AUDIENCE_ALLUSERS,
        ], $extra));
        query::get($id)->publish();
    }

    /**
     * List mode returns links to the reports the viewer may open, and no manage link.
     */
    public function test_list_mode_returns_links_to_viewable_reports(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $this->publish('Mobile site report', 0);
        $this->publish('Mobile course report', (int) $course->id);
        $blockid = $this->list_block_in_course($course);

        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $html = mobile::mobile_block_view(['blockid' => $blockid])['templates'][0]['html'];

        $this->assertStringContainsString('Mobile site report', $html);
        $this->assertStringContainsString('Mobile course report', $html);
        $this->assertStringContainsString('/reportbuilder/view.php?id=', $html);
        $this->assertStringNotContainsString('/report/sql/index.php', $html, 'Apps get no manage link.');
    }

    /**
     * A report the viewer cannot open (here: hidden, so it has no audience) is not listed.
     */
    public function test_list_mode_omits_reports_the_viewer_cannot_open(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $this->publish('Mobile hidden report', (int) $course->id, [
            'visible' => 0,
            'audiencetype' => query::AUDIENCE_DEFAULT,
        ]);
        $blockid = $this->list_block_in_course($course);

        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $html = mobile::mobile_block_view(['blockid' => $blockid])['templates'][0]['html'];

        $this->assertStringNotContainsString('Mobile hidden report', $html);
    }
}
