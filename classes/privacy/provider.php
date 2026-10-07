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

namespace block_eportal_home\privacy;

/**
 * Privacy provider: the block stores no personal data.
 *
 * Its only stored data is the block instance configuration (notices written by teachers), and it
 * only displays activities and results owned by core and mod_mexcbt, which declare their own data.
 *
 * @package    block_eportal_home
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements \core_privacy\local\metadata\null_provider {
    /**
     * Reason why this plugin stores no data.
     *
     * @return string language string identifier
     */
    public static function get_reason(): string {
        return 'privacy:metadata';
    }
}
