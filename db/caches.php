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
 * Cache definitions for the learning e-portal home block.
 *
 * @package    block_eportal_home
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$definitions = [
    // Per course: the first subject from tool_oneroster ('' when the course has none), for the
    // "group by subject" tiles. Without this the block asked tool_oneroster once per course on
    // every Dashboard and front-page view. A new roster import shows within the TTL.
    'coursesubject' => [
        'mode' => cache_store::MODE_APPLICATION,
        'simplekeys' => true,
        'simpledata' => true,
        'staticacceleration' => true,
        'staticaccelerationsize' => 100,
        'ttl' => 300,
    ],
    // Per user: [mexcbt instance id => taken (bool)], for the 受検済み / 未受検 badges. The block
    // runs on every Dashboard and front-page view; without this it would run one mod_mexcbt result
    // query per MEXCBT activity on each view. A score from MEXCBT clears the user's entry
    // (db/events.php); anything else (an activity reset, a privacy deletion) shows after the TTL.
    'mexcbtstatus' => [
        'mode' => cache_store::MODE_APPLICATION,
        'simplekeys' => true,
        'simpledata' => true,
        'staticacceleration' => true,
        'staticaccelerationsize' => 30,
        'ttl' => 300,
    ],
];
