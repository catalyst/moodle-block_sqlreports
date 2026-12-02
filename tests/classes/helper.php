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

use report_sql\local\query;
use report_sql\local\sql\view;

/**
 * Shared test plumbing for block_sqlreports.
 *
 * @package   block_sqlreports
 * @copyright 2026 Catalyst IT Australia
 * @author    Matthew Hilton <matthewhilton@catalyst-au.net>
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait helper {
    /**
     * Use a real renderer for the global $OUTPUT, as in a web request.
     *
     * PHPUnit leaves a bootstrap stand-in there, which code that type-hints a renderer rejects.
     */
    protected function use_real_renderer(): void {
        global $PAGE, $OUTPUT;
        $PAGE->set_url('/');
        $PAGE->set_context(\context_system::instance());
        $OUTPUT = $PAGE->get_renderer('core');
    }
    /**
     * Drop the VIEWs left by publish() before the framework reset, which DROP TABLEs and errors on a VIEW.
     */
    protected function drop_report_views(): void {
        global $DB;
        foreach ($DB->get_fieldset(query::TABLE, 'id') as $queryid) {
            view::drop((int) $queryid);
        }
    }
}
