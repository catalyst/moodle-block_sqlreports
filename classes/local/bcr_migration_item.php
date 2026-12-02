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
 * The outcome (or, in a dry run, the planned outcome) of migrating one Configurable Reports block.
 *
 * @package   block_sqlreports
 * @copyright 2026 Catalyst IT Australia
 * @author    Kevin Pham <kevinpham@catalyst-au.net>
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class bcr_migration_item {
    /** @var string Status: the block was (or would be) replaced. */
    public const MIGRATED = 'migrated';

    /** @var string Status: the block could not be migrated and was left untouched. */
    public const FAILED = 'failed';

    /** @var int Configurable Reports block instance id. */
    public readonly int $id;

    /** @var string Where the block lives, e.g. the course name. */
    public readonly string $location;

    /** @var string The migration status. */
    public readonly string $status;

    /** @var string Why the migration failed; empty otherwise. */
    public readonly string $detail;

    /** @var int Replacement block instance id; 0 in a dry run or on failure. */
    public readonly int $newid;

    /**
     * Constructor.
     *
     * @param int $id Configurable Reports block instance id.
     * @param string $location Where the block lives, e.g. the course name.
     * @param string $status {@see self::MIGRATED} or {@see self::FAILED}.
     * @param string $detail Why the migration failed; empty otherwise.
     * @param int $newid Replacement block instance id; 0 in a dry run or on failure.
     */
    public function __construct(
        int $id,
        string $location,
        string $status,
        string $detail = '',
        int $newid = 0
    ) {
        $this->id = $id;
        $this->location = $location;
        $this->status = $status;
        $this->detail = $detail;
        $this->newid = $newid;
    }
}
