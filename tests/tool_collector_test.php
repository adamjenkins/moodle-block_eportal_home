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

namespace block_eportal_home;

use block_eportal_home\local\tool_collector;

/**
 * Tests for the "My tools" collector: visibility, grouping and the soft sibling paths.
 *
 * @package    block_eportal_home
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(tool_collector::class)]
final class tool_collector_test extends \advanced_testcase {
    /**
     * Only visible LTI (and MEXCBT) activities of the user's courses become tiles, grouped by course.
     */
    public function test_visibility_and_course_grouping(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course1 = $gen->create_course(['fullname' => 'Class 5-1 Maths']);
        $course2 = $gen->create_course(['fullname' => 'Class 5-1 Science']);
        $other = $gen->create_course();
        $student = $gen->create_and_enrol($course1, 'student');
        $gen->enrol_user($student->id, $course2->id, 'student');

        $drill = $gen->create_module('lti', ['course' => $course1->id, 'name' => 'Drill']);
        $hidden = $gen->create_module('lti', ['course' => $course1->id, 'name' => 'Hidden tool']);
        set_coursemodule_visible($hidden->cmid, 0);
        $gen->create_module('lti', ['course' => $course2->id, 'name' => 'Lab tool']);
        $gen->create_module('lti', ['course' => $other->id, 'name' => 'Not mine']);
        $gen->create_module('page', ['course' => $course1->id, 'name' => 'Not a tool']);

        $groups = (new tool_collector((int)$student->id))->collect(tool_collector::GROUP_COURSE);
        $this->assertCount(2, $groups);
        // Group order follows the user's course order, not creation order: index by key.
        $bykey = array_column($groups, null, 'key');
        $groups = [$bykey['course:' . $course1->id] ?? null, $bykey['course:' . $course2->id] ?? null];
        $this->assertSame('course:' . $course1->id, $groups[0]['key']);
        $this->assertSame('Class 5-1 Maths', $groups[0]['label']);
        $this->assertSame(['Drill'], array_column($groups[0]['tools'], 'name'));
        $this->assertSame((int)$drill->cmid, $groups[0]['tools'][0]['cmid']);
        $this->assertNull($groups[0]['tools'][0]['status']);
        $this->assertStringContainsString('/mod/lti/view.php', $groups[0]['tools'][0]['url']);
        $this->assertSame(['Lab tool'], array_column($groups[1]['tools'], 'name'));

        // A hidden course disappears for a student.
        $DB->set_field('course', 'visible', 0, ['id' => $course2->id]);
        $groups = (new tool_collector((int)$student->id))->collect(tool_collector::GROUP_COURSE);
        $this->assertCount(1, $groups);
    }

    /**
     * Without tool_oneroster (or without subject data) subject grouping falls back to courses.
     */
    public function test_subject_grouping_fallback(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['fullname' => 'Homeroom']);
        $student = $gen->create_and_enrol($course, 'student');
        $gen->create_module('lti', ['course' => $course->id, 'name' => 'Tool']);

        // The course was not created by the importer, so it has no subject either way.
        $groups = (new tool_collector((int)$student->id))->collect(tool_collector::GROUP_SUBJECT);
        $this->assertCount(1, $groups);
        $this->assertSame('course:' . $course->id, $groups[0]['key']);
    }

    /**
     * A user with no courses gets no groups.
     */
    public function test_no_courses(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->assertSame([], (new tool_collector((int)$user->id))->collect());
    }

    /**
     * Unknown components are unavailable.
     */
    public function test_is_available(): void {
        $this->assertFalse(tool_collector::is_available('mod_doesnotexist', '\mod_doesnotexist\api'));
        $this->assertTrue(tool_collector::is_available('block_eportal_home', tool_collector::class));
    }

    /**
     * With mod_mexcbt: 受検済み / 未受検 badges for students, none for teachers.
     */
    public function test_mexcbt_status(): void {
        if (!tool_collector::has_mexcbt()) {
            $this->markTestSkipped('mod_mexcbt is not installed.');
        }
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $student1 = $gen->create_and_enrol($course, 'student');
        $student2 = $gen->create_and_enrol($course, 'student');
        $teacher = $gen->create_and_enrol($course, 'editingteacher');
        $test = $gen->create_module('mexcbt', ['course' => $course->id, 'name' => 'Maths check']);
        $gen->get_plugin_generator('mod_mexcbt')->create_score((int)$test->id, (int)$student1->id, [
            'activityprogress' => 'Completed',
            'gradingprogress' => 'FullyGraded',
            'scoregiven' => 7,
            'scoremaximum' => 10,
        ]);

        $tool = fn(int $userid) => (new tool_collector($userid))->collect(tool_collector::GROUP_COURSE)[0]['tools'][0];
        $this->assertSame('taken', $tool((int)$student1->id)['status']);
        $this->assertSame('nottaken', $tool((int)$student2->id)['status']);
        $this->assertNull($tool((int)$teacher->id)['status']);
        $this->assertTrue($tool((int)$student1->id)['ismexcbt']);
    }

    /**
     * The 受検済み / 未受検 badges do not cost one database query per MEXCBT activity on every
     * page view: once a user's statuses are known, a repeat collect() reads the same number of
     * rows whether the user has one test or four.
     */
    public function test_mexcbt_status_query_count(): void {
        global $DB;
        if (!tool_collector::has_mexcbt()) {
            $this->markTestSkipped('mod_mexcbt is not installed.');
        }
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $student = $gen->create_and_enrol($course, 'student');
        $gen->create_module('mexcbt', ['course' => $course->id, 'name' => 'Test 1']);
        // The block runs for the logged-in user. Collecting for another user adds core's per-check
        // dirty-user lookup (cache_flags) to every capability check, which is not what this test measures.
        $this->setUser($student);

        $collector = new tool_collector((int)$student->id);
        $collector->collect(tool_collector::GROUP_COURSE);
        $before = $DB->perf_get_reads();
        $collector->collect(tool_collector::GROUP_COURSE);
        $onetest = $DB->perf_get_reads() - $before;

        for ($i = 2; $i <= 4; $i++) {
            $gen->create_module('mexcbt', ['course' => $course->id, 'name' => 'Test ' . $i]);
        }
        $groups = $collector->collect(tool_collector::GROUP_COURSE);
        $this->assertCount(4, $groups[0]['tools']);
        $before = $DB->perf_get_reads();
        $groups = $collector->collect(tool_collector::GROUP_COURSE);
        $fourtests = $DB->perf_get_reads() - $before;

        $this->assertSame(['nottaken', 'nottaken', 'nottaken', 'nottaken'], array_column($groups[0]['tools'], 'status'));
        $this->assertSame($onetest, $fourtests, 'MEXCBT status reads grow with the number of tests');
    }

    /**
     * A score from MEXCBT updates the badge on the next page view, even while statuses are cached.
     */
    public function test_mexcbt_status_follows_new_score(): void {
        if (!tool_collector::has_mexcbt()) {
            $this->markTestSkipped('mod_mexcbt is not installed.');
        }
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $student = $gen->create_and_enrol($course, 'student');
        $test = $gen->create_module('mexcbt', ['course' => $course->id, 'name' => 'Maths check']);

        $status = fn() => (new tool_collector((int)$student->id))->collect(tool_collector::GROUP_COURSE)[0]['tools'][0]['status'];
        $this->assertSame('nottaken', $status());

        // The generator writes the score row; mod_mexcbt's AGS endpoint also fires score_received.
        $gen->get_plugin_generator('mod_mexcbt')->create_score((int)$test->id, (int)$student->id, [
            'activityprogress' => 'Submitted',
            'gradingprogress' => 'Pending',
            'scoregiven' => null,
            'scoremaximum' => null,
        ]);
        \mod_mexcbt\event\score_received::create([
            'context' => \context_module::instance((int)$test->cmid),
            'objectid' => (int)$test->id,
            'relateduserid' => (int)$student->id,
            'other' => ['activityprogress' => 'Submitted', 'gradingprogress' => 'Pending'],
        ])->trigger();

        $this->assertSame('taken', $status());
    }

    /**
     * With tool_oneroster and an imported course: grouped by the first subject.
     */
    public function test_subject_grouping_with_oneroster(): void {
        if (!tool_collector::has_oneroster()) {
            $this->markTestSkipped('tool_oneroster is not installed.');
        }
        try {
            $generator = $this->getDataGenerator()->get_plugin_generator('tool_oneroster');
        } catch (\coding_exception $e) {
            $this->markTestSkipped('tool_oneroster has no data generator.');
        }
        if (!method_exists($generator, 'create_managed_course')) {
            $this->markTestSkipped('tool_oneroster has no generator for managed courses.');
        }
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $generator->create_managed_course(['subjects' => ['算数']]);
        $student = $gen->create_and_enrol($course, 'student');
        $gen->create_module('lti', ['course' => $course->id, 'name' => 'Tool']);

        $groups = (new tool_collector((int)$student->id))->collect(tool_collector::GROUP_SUBJECT);
        $this->assertSame('subject:算数', $groups[0]['key']);
        $this->assertSame('算数', $groups[0]['label']);
    }

    /**
     * Grouping by subject does not ask tool_oneroster once per course on every page view: on a
     * repeat view it reads the database exactly as often as grouping by course does.
     */
    public function test_subject_grouping_query_count(): void {
        global $DB;
        if (!tool_collector::has_oneroster()) {
            $this->markTestSkipped('tool_oneroster is not installed.');
        }
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $student = $gen->create_user();
        $courseids = [];
        foreach (['算数', '理科', '国語', ''] as $i => $subject) {
            $course = $gen->create_course(['fullname' => 'Class ' . $i, 'summary' => '']);
            $gen->enrol_user($student->id, $course->id, 'student');
            $gen->create_module('lti', ['course' => $course->id, 'name' => 'Tool ' . $i]);
            $courseids[] = (int)$course->id;
            if ($subject === '') {
                // A course the importer did not create: no subject, grouped by course.
                continue;
            }
            $DB->insert_record('tool_oneroster_class', (object)[
                'classkey' => sha1('block_eportal_home test ' . $i),
                'courseid' => $course->id,
                'schoolyear' => '2026',
                'schoolidentifier' => 'B000000000000',
                'classtype' => 'scheduled',
                'classcode' => null,
                'title' => 'Class ' . $i,
                'subjects' => json_encode([$subject]),
                'subjectcodes' => json_encode([]),
                'lastsourcedid' => 'class-' . $i,
                'lastimportid' => 0,
                'timemodified' => time(),
            ]);
        }
        // The block runs for the logged-in user (see test_mexcbt_status_query_count).
        $this->setUser($student);

        // First views fill Moodle's own caches (and the block's).
        (new tool_collector((int)$student->id))->collect(tool_collector::GROUP_SUBJECT);
        (new tool_collector((int)$student->id))->collect(tool_collector::GROUP_COURSE);

        $before = $DB->perf_get_reads();
        (new tool_collector((int)$student->id))->collect(tool_collector::GROUP_COURSE);
        $bycourse = $DB->perf_get_reads() - $before;

        $before = $DB->perf_get_reads();
        $groups = (new tool_collector((int)$student->id))->collect(tool_collector::GROUP_SUBJECT);
        $bysubject = $DB->perf_get_reads() - $before;

        $keys = array_column($groups, 'key');
        sort($keys);
        $expected = ['course:' . $courseids[3], 'subject:国語', 'subject:理科', 'subject:算数'];
        sort($expected);
        $this->assertSame($expected, $keys);
        $this->assertSame($bycourse, $bysubject, 'Subject grouping reads tool_oneroster once per course on every view');
    }

    /**
     * Checking whether a sibling plugin is installed does not build plugin_manager's plugininfo
     * for every plugin of the type on each page view.
     */
    public function test_is_available_skips_plugin_manager(): void {
        if (method_exists(tool_collector::class, 'reset_caches')) {
            tool_collector::reset_caches();
        }
        \core\plugin_manager::reset_caches();
        $pluginsinfo = new \ReflectionProperty(\core\plugin_manager::class, 'pluginsinfo');

        $this->assertFalse(tool_collector::is_available('mod_doesnotexist', '\mod_doesnotexist\api'));
        $this->assertTrue(tool_collector::is_available('block_eportal_home', tool_collector::class));
        tool_collector::has_mexcbt();
        tool_collector::has_oneroster();

        $built = $pluginsinfo->getValue(\core\plugin_manager::instance());
        $this->assertNull($built, 'is_available() built plugininfo for every plugin of the type');
    }
}
