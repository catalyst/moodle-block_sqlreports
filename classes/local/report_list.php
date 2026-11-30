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

namespace block_sqlreports\local;

use core_reportbuilder\local\models\report as report_model;
use core_reportbuilder\permission;
use report_sql\local\query;

/**
 * Builds the "list of reports" display mode: the published reports a viewer may open, grouped into
 * site reports and course reports. Returns plain data so the web block and the mobile output share
 * one scoping and access path.
 *
 * @package   block_sqlreports
 * @copyright 2026 Marcus Green
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report_list {
    /** Section key for reports not tied to a course. */
    public const SECTION_SITE = 'site';

    /** Section key for reports scoped to the page's course. */
    public const SECTION_COURSE = 'course';

    /**
     * Sections of reports the viewer may open, omitting any section with no items.
     *
     * Each section is ['key' => 'site'|'course', 'heading' => string, 'items' => array]. Each item is
     * ['name' => string, 'url' => string, 'hidden' => bool, 'charturl' => string|null]. Hidden reports
     * (visible = 0) are only included for viewers holding block/sqlreports:viewhiddenreports in the
     * block context.
     *
     * @param \context $blockcontext The block instance context (used for the hidden-report capability).
     * @param int $pagecourseid Course the block is on; 0 or SITEID means there is no course section.
     * @param bool $showsite Whether to include the site reports section.
     * @param bool $showcourse Whether to include the course reports section.
     * @return array<int, array{key: string, heading: string, items: array}>
     */
    public static function for_viewer(\context $blockcontext, int $pagecourseid, bool $showsite, bool $showcourse): array {
        $sections = [];

        if ($showsite) {
            $items = self::items_for_course($blockcontext, 0);
            if ($items) {
                $sections[] = [
                    'key'     => self::SECTION_SITE,
                    'heading' => get_string('sitereports', 'block_sqlreports'),
                    'items'   => $items,
                ];
            }
        }

        if ($showcourse && $pagecourseid > 0 && $pagecourseid !== (int) SITEID) {
            $items = self::items_for_course($blockcontext, $pagecourseid);
            if ($items) {
                $sections[] = [
                    'key'     => self::SECTION_COURSE,
                    'heading' => get_string('coursereports', 'block_sqlreports'),
                    'items'   => $items,
                ];
            }
        }

        return $sections;
    }

    /**
     * Published reports bound to a course (0 = site), filtered to those the viewer may open.
     *
     * @param \context $blockcontext The block instance context.
     * @param int $courseid Course id, or 0 for site reports.
     * @return array<int, array{name: string, url: string, hidden: bool, charturl: ?string}>
     */
    private static function items_for_course(\context $blockcontext, int $courseid): array {
        global $DB;

        $canseehidden = has_capability('block/sqlreports:viewhiddenreports', $blockcontext);
        // No SQL ORDER BY: collation differs between databases (MSSQL, PostgreSQL, MySQL), so names are
        // sorted in PHP below for a consistent order everywhere.
        $records = $DB->get_records(query::TABLE, ['status' => query::STATUS_PUBLISHED, 'courseid' => $courseid]);

        $items = [];
        foreach ($records as $rec) {
            $hidden = !(bool) $rec->visible;
            if ($hidden && !$canseehidden) {
                continue;
            }
            if (empty($rec->reportid)) {
                continue;
            }
            $query = query::get((int) $rec->id);
            if (!$query->current_user_can_view_report()) {
                continue;
            }
            $items[] = [
                'name'     => format_string($rec->name),
                'url'      => (new \moodle_url('/reportbuilder/view.php', ['id' => (int) $rec->reportid]))->out(false),
                'hidden'   => $hidden,
                'charturl' => self::chart_url($query),
            ];
        }
        \core_collator::asort_array_of_arrays_by_key($items, 'name');
        return array_values($items);
    }

    /**
     * URL of the bound chart report, or null when there is no chart or the viewer may not open it.
     *
     * @param query $query The published query.
     * @return string|null
     */
    private static function chart_url(query $query): ?string {
        $chartid = $query->chart_report_id();
        if ($chartid <= 0) {
            return null;
        }
        $model = report_model::get_record(['id' => $chartid]);
        if (!$model || !permission::can_view_report($model)) {
            return null;
        }
        return (new \moodle_url('/reportbuilder/view.php', ['id' => $chartid]))->out(false);
    }
}
