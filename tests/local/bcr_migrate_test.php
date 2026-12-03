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

/**
 * Tests for migrating Configurable Reports blocks to SQL report list blocks.
 *
 * The migration reads only block_instances, so no Configurable Reports plugin code or tables are needed.
 *
 * @package   block_sqlreports
 * @copyright 2026 Catalyst IT Australia
 * @author    Kevin Pham <kevinpham@catalyst-au.net>
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \block_sqlreports\local\bcr_migrate
 */
final class bcr_migrate_test extends \advanced_testcase {
    /**
     * Insert a Configurable Reports block instance.
     *
     * @param \context $context Parent context.
     * @param \stdClass|null $config Block config; null stores none.
     * @return \stdClass The block_instances row.
     */
    private function create_bcr_block(\context $context, ?\stdClass $config): \stdClass {
        global $DB;

        $now = time();
        $record = (object) [
            'blockname' => 'configurable_reports',
            'parentcontextid' => $context->id,
            'showinsubcontexts' => 1,
            'requiredbytheme' => 0,
            'pagetypepattern' => 'course-view-*',
            'subpagepattern' => null,
            'defaultregion' => 'side-pre',
            'defaultweight' => 3,
            'configdata' => $config ? base64_encode(serialize($config)) : '',
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $record->id = $DB->insert_record('block_instances', $record);
        return $record;
    }

    /**
     * The block_sqlreports config of the only migrated block in a context.
     *
     * @param \context $context Parent context.
     * @return \stdClass
     */
    private function migrated_config(\context $context): \stdClass {
        global $DB;

        $blocks = $DB->get_records('block_instances', ['blockname' => 'sqlreports', 'parentcontextid' => $context->id]);
        $this->assertCount(1, $blocks);
        return unserialize_object(base64_decode(reset($blocks)->configdata));
    }

    /**
     * Placement, visibility and permissions move to the new block, the old one is removed, and a
     * dry run or second run changes nothing.
     */
    public function test_migration_keeps_placement_and_visibility(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();
        $context = \context_course::instance($course->id);
        $old = $this->create_bcr_block($context, (object) [
            'title' => 'My reports',
            'displayglobalreports' => 0,
            'displayreportslist' => 1,
        ]);

        // Hidden on one page, a per-user collapsed flag, and a "who can view" override.
        $DB->insert_record('block_positions', (object) [
            'blockinstanceid' => $old->id,
            'contextid' => $context->id,
            'pagetype' => 'course-view-topics',
            'subpage' => '',
            'visible' => 0,
            'region' => 'side-post',
            'weight' => 7,
        ]);
        set_user_preference("block{$old->id}hidden", 1, $user);
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('moodle/block:view', CAP_PROHIBIT, $roleid, \context_block::instance((int) $old->id));

        $dry = bcr_migrate::migrate(true);
        $this->assertCount(1, $dry);
        $this->assertTrue($DB->record_exists('block_instances', ['id' => $old->id]));
        $this->assertSame(1, bcr_migrate::count_pending());

        $items = bcr_migrate::migrate();
        $this->assertSame(bcr_migration_item::MIGRATED, $items[0]->status);
        $this->assertFalse($DB->record_exists('block_instances', ['id' => $old->id]));
        $this->assertFalse($DB->record_exists('block_positions', ['blockinstanceid' => $old->id]));

        $new = $DB->get_record('block_instances', ['id' => $items[0]->newid], '*', MUST_EXIST);
        $this->assertSame('sqlreports', $new->blockname);
        $this->assertSame('course-view-*', $new->pagetypepattern);
        $this->assertSame('side-pre', $new->defaultregion);
        $this->assertEquals(3, $new->defaultweight);
        $this->assertEquals(1, $new->showinsubcontexts);

        $position = $DB->get_record('block_positions', ['blockinstanceid' => $new->id], '*', MUST_EXIST);
        $this->assertEquals(0, $position->visible);
        $this->assertSame('side-post', $position->region);
        $this->assertSame('course-view-topics', $position->pagetype);

        $this->assertTrue($DB->record_exists('user_preferences', ['userid' => $user->id, 'name' => "block{$new->id}hidden"]));
        $this->assertFalse($DB->record_exists('user_preferences', ['name' => "block{$old->id}hidden"]));
        $this->assertTrue($DB->record_exists('role_capabilities', [
            'contextid' => \context_block::instance((int) $new->id)->id,
            'roleid' => $roleid,
            'capability' => 'moodle/block:view',
            'permission' => CAP_PROHIBIT,
        ]));

        $config = $this->migrated_config($context);
        $this->assertSame('list', $config->displaymode);
        $this->assertSame('My reports', $config->title);
        $this->assertSame(0, $config->showsitereports);
        $this->assertSame(1, $config->showcoursereports);

        $this->assertSame([], bcr_migrate::migrate());
        $this->assertSame(0, bcr_migrate::count_pending());
    }

    /**
     * The new block's settings follow what the old block actually showed.
     */
    public function test_migration_maps_old_settings(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $unconfigured = \context_course::instance($generator->create_course()->id);
        $defaulttitle = \context_course::instance($generator->create_course()->id);
        $coursehidden = \context_course::instance($generator->create_course()->id);

        $this->create_bcr_block($unconfigured, null);
        $this->create_bcr_block($defaulttitle, (object) [
            'title' => 'Configurable reports',
            'displayglobalreports' => 1,
            'displayreportslist' => 1,
        ]);
        $this->create_bcr_block($coursehidden, (object) ['displayglobalreports' => 1, 'displayreportslist' => 0]);

        bcr_migrate::migrate();

        // Never configured: BCR showed both lists.
        $config = $this->migrated_config($unconfigured);
        $this->assertSame(1, $config->showsitereports);
        $this->assertSame(1, $config->showcoursereports);

        // BCR's own default title is not carried over, so the block keeps its normal title.
        $this->assertObjectNotHasProperty('title', $this->migrated_config($defaulttitle));

        $config = $this->migrated_config($coursehidden);
        $this->assertSame(1, $config->showsitereports);
        $this->assertSame(0, $config->showcoursereports);
    }
}
