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
 * Learning e-portal home block: notices and a "My tools" launcher.
 *
 * The editor-to-config handling in instance_config_save() follows core block_html.
 *
 * @package    block_eportal_home
 * @copyright  1999 onwards Martin Dougiamas (http://dougiamas.com)
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_eportal_home\local\tool_collector;
use block_eportal_home\output\home;

/**
 * Learning e-portal home block.
 *
 * @package    block_eportal_home
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_eportal_home extends block_base {
    /**
     * Set the block title.
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_eportal_home');
    }

    /**
     * Where the block can be added: the Dashboard and the site front page.
     *
     * @return array
     */
    public function applicable_formats() {
        return ['all' => false, 'my' => true, 'site-index' => true];
    }

    /**
     * One instance per page is enough.
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return false;
    }

    /**
     * No site-level settings; everything is instance config.
     *
     * @return bool
     */
    public function has_config() {
        return false;
    }

    /**
     * The block content.
     *
     * @return stdClass
     */
    public function get_content() {
        global $USER;

        if ($this->content !== null) {
            return $this->content;
        }
        $this->content = new stdClass();
        $this->content->text = '';
        $this->content->footer = '';

        $showtools = isloggedin() && !isguestuser();
        $groups = [];
        if ($showtools) {
            $groups = (new tool_collector((int)$USER->id))->collect($this->get_groupby());
        }
        $home = new home($groups, $this->get_notices_html(), !empty($this->config->udfont), $showtools);
        $this->content->text = $this->page->get_renderer('block_eportal_home')->render($home);
        return $this->content;
    }

    /**
     * Grouping chosen for this instance.
     *
     * @return string tool_collector::GROUP_SUBJECT or GROUP_COURSE
     */
    public function get_groupby(): string {
        $groupby = $this->config->groupby ?? tool_collector::GROUP_SUBJECT;
        return $groupby === tool_collector::GROUP_COURSE ? tool_collector::GROUP_COURSE : tool_collector::GROUP_SUBJECT;
    }

    /**
     * Notices, formatted with format_text() in the block context so that enabled filters
     * (for example filter_ruby furigana) apply.
     *
     * @return string HTML, '' when there are no notices
     */
    public function get_notices_html(): string {
        if (empty($this->config->notices) || !is_string($this->config->notices)) {
            return '';
        }
        $format = $this->config->noticesformat ?? FORMAT_HTML;
        return format_text($this->config->notices, $format, ['context' => $this->context]);
    }

    /**
     * Store the editor value as text plus format.
     *
     * @param stdClass $data form data
     * @param bool $nolongerused not used
     */
    public function instance_config_save($data, $nolongerused = false) {
        $config = clone($data);
        if (isset($data->notices) && is_array($data->notices)) {
            $config->notices = (string)($data->notices['text'] ?? '');
            $config->noticesformat = (int)($data->notices['format'] ?? FORMAT_HTML);
        }
        $config->udfont = empty($data->udfont) ? 0 : 1;
        $config->groupby = (($data->groupby ?? '') === tool_collector::GROUP_COURSE)
            ? tool_collector::GROUP_COURSE : tool_collector::GROUP_SUBJECT;
        parent::instance_config_save($config, $nolongerused);
    }

    /**
     * Instance config for web services and the Moodle app (degrades to the notices text).
     *
     * @return stdClass
     */
    public function get_config_for_external() {
        $instance = new stdClass();
        if (!empty($this->config)) {
            $instance->notices = $this->get_notices_html();
            $instance->udfont = !empty($this->config->udfont) ? 1 : 0;
            $instance->groupby = $this->get_groupby();
        }
        return (object)['instance' => $instance, 'plugin' => new stdClass()];
    }
}
