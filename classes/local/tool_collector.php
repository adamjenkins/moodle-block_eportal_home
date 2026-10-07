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

use cm_info;
use context_course;
use stdClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/enrollib.php');

/**
 * Collects the "My tools" tiles: the user's visible LTI and MEXCBT activities, grouped.
 *
 * Contract: dev-docs/gakushu-e-portal/RELATIONS.md §6.2. Sibling plugins are optional:
 * grouping by subject uses tool_oneroster when installed (else by course), and the
 * 未受検 / 受検済み badge uses mod_mexcbt's API.
 *
 * @package    block_eportal_home
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tool_collector {
    /** @var string[] module names shown as tiles */
    public const MODULES = ['lti', 'mexcbt'];

    /** @var string[] MEXCBT activityProgress values that count as taken (受検済み) */
    public const TAKEN_STATUSES = ['Submitted', 'Completed'];

    /** @var string group tiles by subject (tool_oneroster), falling back to the course */
    public const GROUP_SUBJECT = 'subject';

    /** @var string group tiles by course */
    public const GROUP_COURSE = 'course';

    /** @var int the user whose tools are collected */
    protected int $userid;

    /**
     * Constructor.
     *
     * @param int $userid
     */
    public function __construct(int $userid) {
        $this->userid = $userid;
    }

    /**
     * Whether a sibling plugin is installed and its API class can be loaded.
     *
     * @param string $component frankenstyle component
     * @param string $class fully qualified class name
     * @return bool
     */
    public static function is_available(string $component, string $class): bool {
        $info = \core\plugin_manager::instance()->get_plugin_info($component);
        if ($info === null || empty($info->versiondb)) {
            return false;
        }
        return class_exists($class);
    }

    /**
     * Whether mod_mexcbt's API is available.
     *
     * @return bool
     */
    public static function has_mexcbt(): bool {
        return self::is_available('mod_mexcbt', '\mod_mexcbt\api');
    }

    /**
     * Whether tool_oneroster's API is available.
     *
     * @return bool
     */
    public static function has_oneroster(): bool {
        return self::is_available('tool_oneroster', '\tool_oneroster\api');
    }

    /**
     * Collect the tiles.
     *
     * @param string $groupby GROUP_SUBJECT or GROUP_COURSE
     * @return array list of groups: ['key' => string, 'label' => string (HTML), 'tools' => array[]];
     *     each tool: cmid, courseid, name (HTML), url, iconurl, modname, ismexcbt, status (null|'taken'|'nottaken'),
     *     coursename (HTML)
     */
    public function collect(string $groupby = self::GROUP_SUBJECT): array {
        $groups = [];
        $bysubject = $groupby !== self::GROUP_COURSE && self::has_oneroster();
        $hasmexcbt = self::has_mexcbt();

        $courses = enrol_get_users_courses($this->userid, true, 'id, fullname, shortname, visible', 'sortorder ASC');
        foreach ($courses as $course) {
            $context = context_course::instance($course->id);
            if (!$course->visible && !has_capability('moodle/course:viewhiddencourses', $context, $this->userid)) {
                continue;
            }
            $modinfo = get_fast_modinfo($course, $this->userid);
            $coursename = format_string($course->fullname, true, ['context' => $context]);
            $tools = [];
            foreach ($modinfo->get_cms() as $cm) {
                if (!in_array($cm->modname, self::MODULES, true) || !$cm->uservisible || $cm->url === null) {
                    continue;
                }
                $tools[] = [
                    'cmid' => (int)$cm->id,
                    'courseid' => (int)$course->id,
                    'name' => $cm->get_formatted_name(),
                    'url' => $cm->url->out(false),
                    'iconurl' => $cm->get_icon_url()->out(false),
                    'modname' => $cm->modname,
                    'ismexcbt' => $cm->modname === 'mexcbt',
                    'status' => ($cm->modname === 'mexcbt' && $hasmexcbt) ? $this->get_mexcbt_status($cm) : null,
                    'coursename' => $coursename,
                ];
            }
            if (!$tools) {
                continue;
            }

            [$key, $label] = ['course:' . $course->id, $coursename];
            if ($bysubject) {
                $subject = $this->get_subject((int)$course->id);
                if ($subject !== null) {
                    [$key, $label] = ['subject:' . $subject, s($subject)];
                }
            }
            if (!isset($groups[$key])) {
                $groups[$key] = ['key' => $key, 'label' => $label, 'tools' => []];
            }
            array_push($groups[$key]['tools'], ...$tools);
        }
        return array_values($groups);
    }

    /**
     * First subject of a course from tool_oneroster, or null.
     *
     * @param int $courseid
     * @return string|null
     */
    protected function get_subject(int $courseid): ?string {
        $info = \tool_oneroster\api::get_course_info($courseid);
        if ($info === null) {
            return null;
        }
        $subject = trim((string)($info->subjects[0] ?? ''));
        return $subject !== '' ? $subject : null;
    }

    /**
     * 受検済み / 未受検 for the user, or null when the user does not take tests here.
     *
     * @param cm_info $cm a mexcbt course module
     * @return string|null 'taken', 'nottaken' or null
     */
    protected function get_mexcbt_status(cm_info $cm): ?string {
        if (!has_capability('mod/mexcbt:attempt', $cm->context, $this->userid)) {
            return null;
        }
        $results = \mod_mexcbt\api::get_results((int)$cm->instance, [$this->userid]);
        $result = $results[$this->userid] ?? null;
        if ($result instanceof stdClass && in_array((string)$result->activityprogress, self::TAKEN_STATUSES, true)) {
            return 'taken';
        }
        return 'nottaken';
    }
}
