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
 * CLI version of the Configurable Reports block migration.
 *
 * Usage (from the Moodle root):
 *   php blocks/sqlreports/cli/migrate_bcr.php --dry-run
 *   php blocks/sqlreports/cli/migrate_bcr.php
 *
 * @package   block_sqlreports
 * @copyright 2026 Catalyst IT Australia
 * @author    Kevin Pham <kevinpham@catalyst-au.net>
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use block_sqlreports\local\bcr_migrate;
use block_sqlreports\local\bcr_migration_item;

[$options, $unrecognised] = cli_get_params(
    ['help' => false, 'dry-run' => false],
    ['h' => 'help']
);

if ($unrecognised) {
    cli_error(get_string('cliunknowoption', 'core_admin', implode("\n  ", $unrecognised)));
}

if ($options['help']) {
    cli_writeln(<<<'HELP'
Replace Configurable Reports blocks with SQL report list blocks.

Each new block keeps the old block's position, page patterns, hidden/shown state, view/edit
permissions, title and site/course report settings. Reports are not imported or published.

Options:
  -h, --help   Print this help.
  --dry-run    Show what would change without writing.
HELP);
    exit(0);
}

$items = bcr_migrate::migrate((bool) $options['dry-run']);

foreach ($items as $item) {
    $detail = $item->status === bcr_migration_item::FAILED ? ": {$item->detail}" : '';
    cli_writeln("Block {$item->id} ({$item->location}): {$item->status}{$detail}");
}
cli_writeln(count($items) . ' block(s) ' . ($options['dry-run'] ? 'would be processed (dry run, nothing changed).' : 'processed.'));
