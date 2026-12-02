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
 * Instance configuration form for block_sqlreports.
 *
 * @package   block_sqlreports
 * @copyright 2026 Marcus Green
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_sqlreports\constants;
use block_sqlreports\display_mode;
use report_sql\local\query;

/**
 * Per-instance settings: which report to show, how to render it, and how many rows.
 */
class block_sqlreports_edit_form extends block_edit_form {
    /**
     * Define the block-specific config fields.
     *
     * @param MoodleQuickForm $mform
     */
    protected function specific_definition($mform): void {
        $mform->addElement('header', 'configheader', get_string('blocksettings', 'block'));

        $modes = [];
        foreach (display_mode::cases() as $mode) {
            $modes[$mode->value] = $mode->label();
        }
        $mform->addElement('select', 'config_displaymode', get_string('displaymode', 'block_sqlreports'), $modes);
        $mform->setType('config_displaymode', PARAM_ALPHA);
        $mform->setDefault('config_displaymode', display_mode::Auto->value);

        $menu = ['' => get_string('choosereport', 'block_sqlreports')] + query::published_menu();
        $mform->addElement('select', 'config_queryid', get_string('report', 'block_sqlreports'), $menu);
        $mform->setType('config_queryid', PARAM_INT);
        $mform->addHelpButton('config_queryid', 'report', 'block_sqlreports');
        $mform->hideIf('config_queryid', 'config_displaymode', 'eq', display_mode::ReportList->value);

        // Which reports the list mode includes. Only relevant to the list display mode.
        $mform->addElement('advcheckbox', 'config_showsitereports', get_string('showsitereports', 'block_sqlreports'));
        $mform->setType('config_showsitereports', PARAM_BOOL);
        $mform->setDefault('config_showsitereports', 1);
        $mform->addHelpButton('config_showsitereports', 'showsitereports', 'block_sqlreports');
        $mform->hideIf('config_showsitereports', 'config_displaymode', 'neq', display_mode::ReportList->value);

        $mform->addElement('advcheckbox', 'config_showcoursereports', get_string('showcoursereports', 'block_sqlreports'));
        $mform->setType('config_showcoursereports', PARAM_BOOL);
        $mform->setDefault('config_showcoursereports', 1);
        $mform->addHelpButton('config_showcoursereports', 'showcoursereports', 'block_sqlreports');
        $mform->hideIf('config_showcoursereports', 'config_displaymode', 'neq', display_mode::ReportList->value);

        // Table layout, applied only to the Report Builder table view (mirrors block_rbreport): force
        // cards, force a table, or let Report Builder adapt to the block width. Ignored for charts.
        $mform->addElement('select', 'config_layout', get_string('configlayout', 'block_sqlreports'), [
            constants::LAYOUT_ADAPTIVE => get_string('displayadaptive', 'block_sqlreports'),
            constants::LAYOUT_CARDS    => get_string('displayascards', 'block_sqlreports'),
            constants::LAYOUT_TABLE    => get_string('displayastable', 'block_sqlreports'),
        ]);
        $mform->setType('config_layout', PARAM_ALPHA);
        $mform->setDefault('config_layout', constants::LAYOUT_ADAPTIVE);
        $mform->addHelpButton('config_layout', 'configlayout', 'block_sqlreports');
        $mform->hideIf('config_layout', 'config_displaymode', 'eq', display_mode::Chart->value);
        $mform->hideIf('config_layout', 'config_displaymode', 'eq', display_mode::ReportList->value);

        // 0 = All (fetch caps internally at 5000). Named options keep the block's initial render small
        // while letting a viewer expand via the "Show all" toggle in the block itself.
        $rowlimits = [
            5   => 5,
            10  => 10,
            25  => 25,
            50  => 50,
            100 => 100,
            0   => get_string('rowsall', 'block_sqlreports'),
        ];
        $mform->addElement('select', 'config_rowlimit', get_string('rowlimit', 'block_sqlreports'), $rowlimits);
        $mform->setType('config_rowlimit', PARAM_INT);
        $mform->setDefault('config_rowlimit', 0);
        $mform->addHelpButton('config_rowlimit', 'rowlimit', 'block_sqlreports');
        $mform->hideIf('config_rowlimit', 'config_displaymode', 'eq', display_mode::ReportList->value);

        $mform->addElement('advcheckbox', 'config_showfull', get_string('showfull', 'block_sqlreports'));
        $mform->setType('config_showfull', PARAM_BOOL);
        $mform->setDefault('config_showfull', 0);
        $mform->addHelpButton('config_showfull', 'showfull', 'block_sqlreports');
        $mform->hideIf('config_showfull', 'config_displaymode', 'eq', display_mode::ReportList->value);

        // Columns to hide from the rendered table. Options come from the currently-bound query, so
        // the report must be chosen and saved once before its columns can be picked.
        $queryid = (int) ($this->block->config->queryid ?? 0);
        $cols = [];
        if ($queryid) {
            try {
                $cols = array_keys(query::get($queryid)->columns_meta());
            } catch (\Throwable $e) {
                $cols = [];
            }
        }
        if ($cols) {
            $sel = $mform->addElement(
                'select',
                'config_hidecolumns',
                get_string('hidecolumns', 'block_sqlreports'),
                array_combine($cols, $cols)
            );
            $sel->setMultiple(true);
            $mform->setType('config_hidecolumns', PARAM_TEXT);
            $mform->addHelpButton('config_hidecolumns', 'hidecolumns', 'block_sqlreports');
            $mform->hideIf('config_hidecolumns', 'config_displaymode', 'eq', display_mode::ReportList->value);
        } else {
            $mform->addElement(
                'static',
                'hidecolumnsnote',
                get_string('hidecolumns', 'block_sqlreports'),
                get_string($queryid ? 'hidecolumnsnone' : 'hidecolumnspickfirst', 'block_sqlreports')
            );
            $mform->hideIf('hidecolumnsnote', 'config_displaymode', 'eq', display_mode::ReportList->value);
        }

        // Restrict who sees the block by role. Empty = no restriction (everyone who can already view
        // the report). Only narrows visibility; never widens the report's own per-viewer access.
        $roleopts = [];
        foreach (role_fix_names(get_all_roles(), $this->page->context, ROLENAME_ALIAS) as $role) {
            $roleopts[$role->id] = $role->localname;
        }
        $rolesel = $mform->addElement(
            'select',
            'config_roles',
            get_string('roles', 'block_sqlreports'),
            $roleopts
        );
        $rolesel->setMultiple(true);
        $mform->setType('config_roles', PARAM_INT);
        $mform->addHelpButton('config_roles', 'roles', 'block_sqlreports');

        $mform->addElement('text', 'config_title', get_string('blocktitle', 'block_sqlreports'));
        $mform->setType('config_title', PARAM_TEXT);
    }

    /**
     * Validate the form, including the list mode's source choice.
     *
     * @param array $data Submitted data.
     * @param array $files Uploaded files.
     * @return array Errors keyed by element name.
     */
    public function validation($data, $files): array {
        return array_merge(parent::validation($data, $files), self::list_source_errors($data));
    }

    /**
     * Errors for the list display mode when it would list no source at all.
     *
     * @param array $data Submitted data.
     * @return array<string, string> Errors keyed by element name (empty when valid).
     */
    public static function list_source_errors(array $data): array {
        if (($data['config_displaymode'] ?? '') !== display_mode::ReportList->value) {
            return [];
        }
        if (empty($data['config_showsitereports']) && empty($data['config_showcoursereports'])) {
            return ['config_showsitereports' => get_string('errnolistsource', 'block_sqlreports')];
        }
        return [];
    }
}
