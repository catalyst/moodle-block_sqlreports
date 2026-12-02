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
 * Strings for block_sqlreports.
 *
 * @package   block_sqlreports
 * @copyright 2026 Marcus Green
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['bcrmigrate'] = 'Migrate Configurable Reports blocks';
$string['bcrmigrate_colbefore'] = 'Configurable Reports block';
$string['bcrmigrate_collocation'] = 'Location';
$string['bcrmigrate_colresult'] = 'Result';
$string['bcrmigrate_confirm'] = 'Migrate {$a} block(s)';
$string['bcrmigrate_done'] = '{$a} block(s) migrated to SQL report list blocks.';
$string['bcrmigrate_failed'] = '{$a} block(s) could not be migrated and were left unchanged. See the reasons below.';
$string['bcrmigrate_intro'] = 'Replaces each Configurable Reports block with a SQL report block that lists reports. Each new block keeps the old block\'s position, the pages it appears on, its hidden or shown state, who can see or edit it, its title, and its site and course report settings. This does not import or publish any reports. Do that in SQL data sources first, and set each report\'s audience there. Configurable Reports permissions are not migrated.';
$string['bcrmigrate_link'] = 'Go to the Configurable Reports migration';
$string['bcrmigrate_none'] = 'There are no Configurable Reports blocks to migrate.';
$string['bcrmigrate_preview'] = 'These blocks will be replaced:';
$string['bcrmigrate_settingsdesc'] = 'Moving from Configurable Reports? Replace its blocks with SQL report list blocks.';
$string['bcrmigrate_statusfailed'] = 'Failed: {$a}';
$string['bcrmigrate_statusmigrated'] = 'Migrated';
$string['bcrmigrate_statuswill'] = 'Will be replaced';
$string['blocktitle'] = 'Custom block title';
$string['choosereport'] = 'Choose a report…';
$string['configlayout'] = 'Table layout';
$string['configlayout_help'] = 'How the table view is laid out. Only affects the table (not charts).

**Adaptive:** Report Builder shows cards in a narrow block and a table when there is room.
**Cards:** Always show cards.
**Table:** Always show a table.';
$string['coursereports'] = 'Course reports';
$string['displayadaptive'] = 'Adaptive';
$string['displayascards'] = 'Cards';
$string['displayastable'] = 'Table';
$string['displaymode'] = 'Display as';
$string['download'] = 'Download';
$string['downloadpng'] = 'PNG image';
$string['downloadsvg'] = 'SVG vector';
$string['embedcode'] = 'Filter embed code: {$a}';
$string['embedcopied'] = 'Embed code copied to clipboard';
$string['embedcopy'] = 'Copy this embed code to the clipboard';
$string['errdata'] = 'This report cannot be displayed here.';
$string['errnolistsource'] = 'Select at least one of "Show site reports" or "Show course reports".';
$string['exitfullscreen'] = 'Exit fullscreen';
$string['expandchart'] = 'Expand chart';
$string['fullscreen'] = 'Fullscreen';
$string['hidecolumns'] = 'Hide columns';
$string['hidecolumns_help'] = 'Columns to leave out of this block\'s table. The report still reads the hidden columns (so filtering, links and per-viewer scoping keep working) — they are only removed from what this block displays. Choose the report and save once before its columns appear here.';
$string['hidecolumnsnone'] = 'This report has no columns to hide yet — publish it first.';
$string['hidecolumnspickfirst'] = 'Choose a report and save, then reopen this form to pick columns to hide.';
$string['listtitle'] = 'Reports';
$string['managereports'] = 'Manage reports';
$string['modeauto'] = 'Automatic (chart if configured, else table)';
$string['modechart'] = 'Chart';
$string['modelist'] = 'List of reports';
$string['modetable'] = 'Table';
$string['noreports'] = 'No reports available.';
$string['norows'] = 'No data to show.';
$string['notconfigured'] = 'Edit this block and choose a report to display.';
$string['pluginname'] = 'SQL report';
$string['privacy:metadata'] = 'The SQL report block only displays data stored in other locations.';
$string['report'] = 'Report';
$string['report_help'] = 'The published report to show in this block. Only published reports are listed. Each viewer still sees only the rows the report itself allows them to see (for example, only the courses they teach). On a course page the block is limited to that course; the "View full report" link opens the complete report without that course limit.';
$string['roles'] = 'Show only to roles';
$string['roles_help'] = 'Restrict this block to viewers who hold one of the selected roles in this context (or a parent context). Leave empty to show the block to everyone who can already view the report. This only narrows visibility on top of the report\'s own per-viewer access — it never widens it. Site administrators always see the block regardless of this setting.';
$string['rowcount'] = '{$a} rows';
$string['rowcountpartial'] = 'Showing {$a->shown} of {$a->total} rows';
$string['rowlimit'] = 'Rows to show';
$string['rowlimit_help'] = 'How many rows to show in the block by default. Choose "All" to show every row (up to a safety cap). When the report has more rows than shown, viewers get a "Show all" link to expand the block in place, keeping the current course scope.';
$string['rowsall'] = 'All';
$string['showall'] = 'Show all {$a} rows';
$string['showcoursereports'] = 'Show course reports';
$string['showcoursereports_help'] = 'List the published reports scoped to the course this block is on. Reports are listed under "Course reports", sorted by name. On the site front page or the Dashboard there is no course, so this section is empty.';
$string['showfewer'] = 'Show fewer';
$string['showfull'] = 'Show "View full report" link';
$string['showfull_help'] = 'When enabled, the block shows a "View full report" link that opens the complete report. On a course page the block itself is limited to that course, but the full report is not. Turn this off to hide the link and keep viewers within the block\'s course-scoped view.';
$string['showsitereports'] = 'Show site reports';
$string['showsitereports_help'] = 'List the published reports that are not tied to a course (site reports), under "Site reports", sorted by name. Each viewer only sees reports they are allowed to view.';
$string['sitereports'] = 'Site reports';
$string['sqlreports:addinstance'] = 'Add a new SQL report block';
$string['sqlreports:myaddinstance'] = 'Add a new SQL report block to the Dashboard';
$string['unknown'] = 'Unknown';
$string['viewchartfor'] = 'View chart for {$a}';
$string['viewfull'] = 'View full report';
$string['viewfull_title'] = 'Opens the complete report with every row you are allowed to see. Unlike this block, it is not limited to the current course.';
