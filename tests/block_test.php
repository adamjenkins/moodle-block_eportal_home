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

/**
 * Tests for the block class: config save, notices formatting and rendering.
 *
 * @package    block_eportal_home
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\block_eportal_home::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(output\home::class)]
final class block_test extends \advanced_testcase {
    /**
     * Create a Dashboard block instance for a user and return it reloaded from the database.
     *
     * @param \stdClass $user
     * @param \stdClass|null $config data as the edit form would submit it
     * @return \block_eportal_home
     */
    private function make_block(\stdClass $user, ?\stdClass $config = null): \block_eportal_home {
        global $DB;
        $record = $this->getDataGenerator()->create_block('eportal_home', [
            'parentcontextid' => \context_user::instance($user->id)->id,
            'pagetypepattern' => 'my-index',
        ]);
        $page = new \moodle_page();
        $page->set_url('/my/');
        $page->set_context(\context_user::instance($user->id));
        $block = block_instance('eportal_home', $DB->get_record('block_instances', ['id' => $record->id]), $page);
        if ($config !== null) {
            $block->instance_config_save($config);
            $block = block_instance('eportal_home', $DB->get_record('block_instances', ['id' => $record->id]), $page);
        }
        return $block;
    }

    /**
     * Notices are stored as text and format, cleaned on output, and tiles are rendered.
     */
    public function test_content(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['fullname' => 'Class 5-1']);
        $student = $gen->create_and_enrol($course, 'student');
        $gen->create_module('lti', ['course' => $course->id, 'name' => 'Kanji drill']);
        $this->setUser($student);

        $block = $this->make_block($student, (object)[
            'notices' => ['text' => '<p>Sports day tomorrow<script>alert(1)</script></p>', 'format' => FORMAT_HTML],
            'udfont' => 1,
            'groupby' => 'course',
        ]);
        $this->assertSame('<p>Sports day tomorrow<script>alert(1)</script></p>', $block->config->notices);
        $this->assertEquals(FORMAT_HTML, $block->config->noticesformat);
        $this->assertSame('course', $block->get_groupby());

        $html = $block->get_content()->text;
        $this->assertStringContainsString('Sports day tomorrow', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringContainsString('eportal-udfont', $html);
        $this->assertStringContainsString('Kanji drill', $html);
        $this->assertStringContainsString('Class 5-1', $html);
        $this->assertStringContainsString(get_string('mytools', 'block_eportal_home'), $html);
    }

    /**
     * An unconfigured block shows the empty state and defaults to subject grouping.
     */
    public function test_defaults(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $block = $this->make_block($user);
        $this->assertSame('subject', $block->get_groupby());
        $this->assertSame('', $block->get_notices_html());
        $html = $block->get_content()->text;
        $this->assertStringContainsString(get_string('notools', 'block_eportal_home'), $html);
        $this->assertStringNotContainsString('eportal-udfont', $html);
    }

    /**
     * Create a configured block on the site front page and return it reloaded from the database.
     *
     * @return \block_eportal_home
     */
    private function make_site_block(): \block_eportal_home {
        global $DB;
        $record = $this->getDataGenerator()->create_block('eportal_home', [
            'parentcontextid' => \context_course::instance(SITEID)->id,
            'pagetypepattern' => 'site-index',
        ]);
        $page = new \moodle_page();
        $page->set_url('/');
        $page->set_context(\context_course::instance(SITEID));
        $block = block_instance('eportal_home', $DB->get_record('block_instances', ['id' => $record->id]), $page);
        $block->instance_config_save((object)[
            'notices' => ['text' => '<p>Sports day tomorrow</p>', 'format' => FORMAT_HTML],
            'udfont' => 0,
            'groupby' => 'subject',
        ]);
        return block_instance('eportal_home', $DB->get_record('block_instances', ['id' => $record->id]), $page);
    }

    /**
     * Front-page visitors who are not logged in, and guests, see the notices but no "My tools".
     */
    public function test_front_page_without_login(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['fullname' => 'Open class', 'summary' => '']);
        $gen->create_module('lti', ['course' => $course->id, 'name' => 'Kanji drill']);
        $this->setAdminUser();
        $block = $this->make_site_block();

        foreach (['notloggedin' => fn() => $this->setUser(0), 'guest' => fn() => $this->setGuestUser()] as $who => $login) {
            $login();
            $block->content = null;
            $html = $block->get_content()->text;
            $this->assertStringContainsString('Sports day tomorrow', $html, $who);
            $this->assertStringNotContainsString(get_string('mytools', 'block_eportal_home'), $html, $who);
            $this->assertStringNotContainsString(get_string('notools', 'block_eportal_home'), $html, $who);
            $this->assertStringNotContainsString('Kanji drill', $html, $who);
        }
    }

    /**
     * An unknown grouping value is normalised on save.
     */
    public function test_groupby_normalised(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $block = $this->make_block($user, (object)['groupby' => 'bogus', 'udfont' => 0]);
        $this->assertSame('subject', $block->config->groupby);
        $external = $block->get_config_for_external();
        $this->assertSame('subject', $external->instance->groupby);
    }
}
