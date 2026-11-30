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

use report_sql\local\query;

/**
 * Builds the "list of reports" display mode: the published reports a viewer may open, grouped into
 * site reports and course reports. The web block and the mobile output share this one scoping and
 * access path.
 *
 * Access is decided entirely by report_sql ({@see query::current_user_can_view_report()}); this class
 * adds no restriction of its own.
 *
 * @package   block_sqlreports
 * @copyright 2026 Catalyst IT Australia
 * @author    Matthew Hilton <matthewhilton@catalyst-au.net>
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class report_list {
    /**
     * Groups of reports the viewer may open, omitting any group with no reports.
     *
     * @param int $pagecourseid Course the block is on; 0 or SITEID means there is no course group.
     * @param bool $showsite Whether to include the site reports group.
     * @param bool $showcourse Whether to include the course reports group.
     * @return report_list_section[]
     */
    public static function for_viewer(int $pagecourseid, bool $showsite, bool $showcourse): array {
        $sections = [];

        if ($showsite) {
            $items = self::items_for_course(0);
            if ($items) {
                $sections[] = new report_list_section(section_type::Site, $items);
            }
        }

        if ($showcourse && $pagecourseid > 0 && $pagecourseid !== (int) SITEID) {
            $items = self::items_for_course($pagecourseid);
            if ($items) {
                $sections[] = new report_list_section(section_type::Course, $items);
            }
        }

        return $sections;
    }

    /**
     * Template context for a list of groups.
     *
     * @param report_list_section[] $sections Groups from {@see for_viewer()}.
     * @return array[]
     */
    public static function export_sections(array $sections): array {
        return array_map(
            static fn(report_list_section $section): array => $section->to_array(),
            $sections
        );
    }

    /**
     * Published reports bound to a course (0 = site) that the viewer may open, sorted by name.
     *
     * Costs a few queries per report (loading the query, then the Report Builder access check), so
     * the total grows with the number of published reports for that course, not with course size.
     *
     * @param int $courseid Course id, or 0 for site reports.
     * @return report_list_item[]
     */
    private static function items_for_course(int $courseid): array {
        global $DB;

        $records = $DB->get_records(
            query::TABLE,
            ['status' => query::STATUS_PUBLISHED, 'courseid' => $courseid],
            '',
            'id, name, reportid, chartmeta'
        );

        $items = [];
        foreach ($records as $rec) {
            // Nothing to link to without a bound Report Builder report.
            if (empty($rec->reportid)) {
                continue;
            }
            $query = query::get((int) $rec->id);
            if (!$query->current_user_can_view_report()) {
                continue;
            }
            $items[] = new report_list_item(
                name: format_string($rec->name),
                url: new \moodle_url('/reportbuilder/view.php', ['id' => (int) $rec->reportid]),
                charturl: self::chart_url($rec, $query),
            );
        }

        // Sorted here, not with SQL ORDER BY, so the order is the same whatever the database collation.
        \core_collator::asort_objects_by_property($items, 'name');
        return array_values($items);
    }

    /**
     * URL of the report's chart page, or null when it has no chart.
     *
     * The chart report is created with the same context and audience as the data report, so a viewer
     * who passed {@see query::current_user_can_view_report()} may open it too (chart.php relies on the
     * same fact when it redirects to it).
     *
     * @param \stdClass $rec The query record (needs chartmeta).
     * @param query $query The published query.
     * @return \moodle_url|null
     */
    private static function chart_url(\stdClass $rec, query $query): ?\moodle_url {
        // The chart lookup scans plugin config when nothing is stored, so only ask for queries that
        // are configured with a chart rather than paying that for every report in the list.
        $chartmeta = $rec->chartmeta ? json_decode($rec->chartmeta, true) : [];
        if (empty($chartmeta['type']) || $chartmeta['type'] === 'none') {
            return null;
        }

        $chartreportid = $query->chart_report_id();
        if (!$chartreportid) {
            return null;
        }
        return new \moodle_url('/reportbuilder/view.php', ['id' => $chartreportid]);
    }
}
