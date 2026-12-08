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

namespace block_eportal_home\local;

/**
 * Event observers.
 *
 * @package    block_eportal_home
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * MEXCBT sent a score: forget the user's cached 受検済み / 未受検 statuses.
     *
     * @param \core\event\base $event a \mod_mexcbt\event\score_received event
     */
    public static function mexcbt_score_received(\core\event\base $event): void {
        if (!empty($event->relateduserid)) {
            tool_collector::forget_mexcbt_statuses((int)$event->relateduserid);
        }
    }
}
