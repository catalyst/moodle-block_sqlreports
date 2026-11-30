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
 * A titled group of reports in a report list.
 *
 * @package   block_sqlreports
 * @copyright 2026 Catalyst IT Australia
 * @author    Matthew Hilton <matthewhilton@catalyst-au.net>
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class report_list_section {
    /** @var section_type Which group of reports this is. */
    public readonly section_type $type;

    /** @var report_list_item[] The reports in the group, in display order. */
    public readonly array $items;

    /**
     * Constructor.
     *
     * @param section_type $type Which group of reports this is.
     * @param report_list_item[] $items The reports in the group, in display order.
     */
    public function __construct(section_type $type, array $items) {
        $this->type = $type;
        $this->items = $items;
    }

    /**
     * Template context for the group: its heading and entries.
     *
     * @return array
     */
    public function to_array(): array {
        return [
            'heading' => $this->type->heading(),
            'items' => array_map(
                static fn(report_list_item $item): array => $item->to_array(),
                $this->items
            ),
        ];
    }
}
