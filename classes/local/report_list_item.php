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
 * One report in a report list: its name, where to open it, and where to open its chart (if any).
 *
 * @package   block_sqlreports
 * @copyright 2026 Catalyst IT Australia
 * @author    Matthew Hilton <matthewhilton@catalyst-au.net>
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class report_list_item {
    /** @var string Formatted report name. */
    public readonly string $name;

    /** @var \moodle_url The report's Report Builder page. */
    public readonly \moodle_url $url;

    /** @var \moodle_url|null The report's chart page, or null when it has no chart. */
    public readonly ?\moodle_url $charturl;

    /**
     * Constructor.
     *
     * @param string $name Formatted report name.
     * @param \moodle_url $url The report's Report Builder page.
     * @param \moodle_url|null $charturl The report's chart page, or null when it has no chart.
     */
    public function __construct(string $name, \moodle_url $url, ?\moodle_url $charturl = null) {
        $this->name = $name;
        $this->url = $url;
        $this->charturl = $charturl;
    }

    /**
     * Template context for one list entry.
     *
     * @return array
     */
    public function to_array(): array {
        $data = [
            'name' => $this->name,
            'url' => $this->url->out(false),
        ];
        if ($this->charturl) {
            $data['charturl'] = $this->charturl->out(false);
            $data['charttitle'] = get_string('viewchartfor', 'block_sqlreports', $this->name);
        }
        return $data;
    }
}
