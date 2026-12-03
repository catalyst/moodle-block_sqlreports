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
 * Admin settings: a link to the Configurable Reports migration page.
 *
 * @package   block_sqlreports
 * @copyright 2026 Catalyst IT Australia
 * @author    Kevin Pham <kevinpham@catalyst-au.net>
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$migrateurl = new moodle_url('/blocks/sqlreports/migrate_bcr.php');

// The page itself is hidden from the admin tree; the settings page below links to it.
$ADMIN->add('blocksettings', new admin_externalpage(
    'block_sqlreports_migratebcr',
    get_string('bcrmigrate', 'block_sqlreports'),
    $migrateurl,
    'moodle/site:config',
    true
));

$settings->add(new admin_setting_heading(
    'block_sqlreports/bcrmigrate',
    get_string('bcrmigrate', 'block_sqlreports'),
    get_string('bcrmigrate_settingsdesc', 'block_sqlreports') . ' ' .
        html_writer::link($migrateurl, get_string('bcrmigrate_link', 'block_sqlreports'))
));
