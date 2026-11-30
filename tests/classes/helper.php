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

namespace block_sqlreports\tests;

/**
 * Shared test plumbing for block_sqlreports.
 *
 * @package   block_sqlreports
 * @copyright 2026 Marcus Green
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait helper {
    /**
     * Drop the VIEWs left by publish() before the framework reset, which DROP TABLEs and errors on a VIEW.
     */
    protected function drop_report_views(): void {
        global $DB;
        $prefix = $DB->get_prefix() . 'report_sql_v_';
        $scope = match ($DB->get_dbfamily()) {
            'postgres' => 'table_schema = current_schema()',
            'mssql' => 'table_catalog = DB_NAME()',
            default => 'table_schema = DATABASE()',
        };
        $views = $DB->get_records_sql(
            "SELECT table_name AS table_name FROM information_schema.views WHERE {$scope} AND table_name LIKE ?",
            [$prefix . '%']
        );
        foreach ($views as $view) {
            $DB->execute('DROP VIEW IF EXISTS ' . $view->table_name);
        }
    }
}
