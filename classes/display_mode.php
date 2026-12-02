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

namespace block_sqlreports;

/**
 * How a block instance displays its content. The backing value is what is stored in the block's
 * `displaymode` config and what the edit form submits.
 *
 * @package   block_sqlreports
 * @copyright 2026 Catalyst IT Australia
 * @author    Matthew Hilton <matthewhilton@catalyst-au.net>
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
enum display_mode: string {
    // One report, as a chart when it has one, otherwise as a table.
    case Auto = 'auto';

    // One report, always as a table.
    case Table = 'table';

    // One report, always as a chart.
    case Chart = 'chart';

    // Links to every report the viewer may open.
    case ReportList = 'list';

    /**
     * Name shown for this mode in the edit form.
     *
     * @return string
     */
    public function label(): string {
        return get_string('mode' . $this->value, 'block_sqlreports');
    }

    /**
     * The mode stored in a block instance's config, defaulting to auto when unset or unrecognised.
     *
     * @param \stdClass|null $config Block instance config.
     * @return self
     */
    public static function from_config(?\stdClass $config): self {
        return self::tryFrom((string) ($config->displaymode ?? '')) ?? self::Auto;
    }
}
