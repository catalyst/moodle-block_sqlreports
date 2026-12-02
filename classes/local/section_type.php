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

/**
 * The groups a report list is split into.
 *
 * @package   block_sqlreports
 * @copyright 2026 Catalyst IT Australia
 * @author    Matthew Hilton <matthewhilton@catalyst-au.net>
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
enum section_type: string {
    // Reports not tied to a course.
    case Site = 'site';

    // Reports scoped to the course the block is on.
    case Course = 'course';

    /**
     * Heading shown above this group of reports.
     *
     * @return string
     */
    public function heading(): string {
        return match ($this) {
            self::Site => get_string('sitereports', 'block_sqlreports'),
            self::Course => get_string('coursereports', 'block_sqlreports'),
        };
    }
}
