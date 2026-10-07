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
 * Instance settings for the learning e-portal home block.
 *
 * The editor round trip in set_data() follows core block_html's edit form.
 *
 * @package    block_eportal_home
 * @copyright  2009 Tim Hunt
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_eportal_home\local\tool_collector;

/**
 * Instance settings form: notices, UD font and grouping.
 *
 * @package    block_eportal_home
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_eportal_home_edit_form extends block_edit_form {
    /**
     * Block-specific fields.
     *
     * @param MoodleQuickForm $mform
     */
    protected function specific_definition($mform) {
        $mform->addElement('header', 'configheader', get_string('blocksettings', 'block'));

        // Notices: no files, cleaned on output by format_text().
        $editoroptions = ['maxfiles' => 0, 'noclean' => false, 'context' => $this->block->context];
        $mform->addElement('editor', 'config_notices', get_string('notices', 'block_eportal_home'), null, $editoroptions);
        $mform->setType('config_notices', PARAM_RAW);
        $mform->addHelpButton('config_notices', 'notices', 'block_eportal_home');

        $mform->addElement('advcheckbox', 'config_udfont', get_string('udfont', 'block_eportal_home'));
        $mform->addHelpButton('config_udfont', 'udfont', 'block_eportal_home');
        $mform->setDefault('config_udfont', 0);

        $mform->addElement('select', 'config_groupby', get_string('groupby', 'block_eportal_home'), [
            tool_collector::GROUP_SUBJECT => get_string('groupby_subject', 'block_eportal_home'),
            tool_collector::GROUP_COURSE => get_string('groupby_course', 'block_eportal_home'),
        ]);
        $mform->addHelpButton('config_groupby', 'groupby', 'block_eportal_home');
        $mform->setDefault('config_groupby', tool_collector::GROUP_SUBJECT);
    }

    /**
     * Load the stored notices text and format into the editor.
     *
     * @param array|stdClass $defaults
     */
    public function set_data($defaults) {
        $notices = null;
        if (!empty($this->block->config) && isset($this->block->config->notices)) {
            $notices = $this->block->config->notices;
            $defaults = (object)$defaults;
            $defaults->config_notices = [
                'text' => (string)$notices,
                'format' => $this->block->config->noticesformat ?? FORMAT_HTML,
            ];
            // Stop the parent from overwriting the editor array with the plain string.
            unset($this->block->config->notices);
        }
        parent::set_data($defaults);
        if ($notices !== null) {
            $this->block->config->notices = $notices;
        }
    }
}
