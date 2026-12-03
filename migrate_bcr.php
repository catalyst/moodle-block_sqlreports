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

/**
 * Replace Configurable Reports blocks with SQL report list blocks.
 *
 * Shows the blocks that will be replaced, then migrates them when the admin confirms. Works from
 * database rows only, so it also works after Configurable Reports has been removed from disk.
 *
 * @package   block_sqlreports
 * @copyright 2026 Catalyst IT Australia
 * @author    Kevin Pham <kevinpham@catalyst-au.net>
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use block_sqlreports\local\bcr_migrate;
use block_sqlreports\local\bcr_migration_item;
use core\output\notification;

require_login();
admin_externalpage_setup('block_sqlreports_migratebcr');

$pageurl = new moodle_url('/blocks/sqlreports/migrate_bcr.php');
$confirmed = optional_param('confirm', 0, PARAM_BOOL) && confirm_sesskey();

// Migrating is the only write, so it is done once, before any output.
$items = bcr_migrate::migrate(!$confirmed);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('bcrmigrate', 'block_sqlreports'));

if (!$items) {
    echo $OUTPUT->notification(get_string('bcrmigrate_none', 'block_sqlreports'), notification::NOTIFY_INFO);
    echo $OUTPUT->footer();
    exit;
}

if ($confirmed) {
    $failed = count(array_filter($items, static fn($i): bool => $i->status === bcr_migration_item::FAILED));
    echo $OUTPUT->notification(
        get_string('bcrmigrate_done', 'block_sqlreports', count($items) - $failed),
        notification::NOTIFY_SUCCESS
    );
    if ($failed) {
        echo $OUTPUT->notification(get_string('bcrmigrate_failed', 'block_sqlreports', $failed), notification::NOTIFY_WARNING);
    }
} else {
    echo html_writer::tag('p', get_string('bcrmigrate_intro', 'block_sqlreports'));
    echo html_writer::tag('p', get_string('bcrmigrate_preview', 'block_sqlreports'));
}

$table = new html_table();
$table->attributes['class'] = 'generaltable';
$table->head = [
    get_string('bcrmigrate_colbefore', 'block_sqlreports'),
    get_string('bcrmigrate_collocation', 'block_sqlreports'),
    get_string('bcrmigrate_colresult', 'block_sqlreports'),
];
foreach ($items as $item) {
    if ($item->status === bcr_migration_item::FAILED) {
        $result = get_string('bcrmigrate_statusfailed', 'block_sqlreports', s($item->detail));
    } else {
        $result = get_string($confirmed ? 'bcrmigrate_statusmigrated' : 'bcrmigrate_statuswill', 'block_sqlreports');
    }
    $table->data[] = [$item->id, s($item->location), $result];
}
echo html_writer::table($table);

if (!$confirmed) {
    echo $OUTPUT->single_button(
        new moodle_url($pageurl, ['confirm' => 1]),
        get_string('bcrmigrate_confirm', 'block_sqlreports', count($items)),
        'post',
        ['class' => 'mt-2']
    );
}

echo $OUTPUT->footer();
