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

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist_collection;
use core_privacy\local\request\userlist_collection;
use core_privacy\local\request\writer;

/**
 * Privacy provider tests.
 *
 * Every call goes through the core privacy manager, as a data request does, so the tests see what
 * a site administrator's export or deletion would see. A block on a user's own Dashboard holds
 * that user's notices; blocks on the site front page or in a course belong to the school.
 *
 * The test structure follows core block_html's privacy provider test.
 *
 * @package    block_eportal_home
 * @category   test
 * @copyright  2018 Andrew Nicols <andrew@nicols.co.uk>
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /** @var string the component under test */
    private const COMPONENT = 'block_eportal_home';

    /**
     * Add a configured block instance.
     *
     * @param \context $parent the context the block lives in
     * @param string $pagetype page type pattern
     * @param string $notices notices text (HTML)
     * @return \context_block the block's context
     */
    private function add_block(\context $parent, string $pagetype, string $notices): \context_block {
        global $DB;
        $record = $this->getDataGenerator()->create_block('eportal_home', [
            'parentcontextid' => $parent->id,
            'pagetypepattern' => $pagetype,
        ]);
        $block = block_instance('eportal_home', $DB->get_record('block_instances', ['id' => $record->id]));
        $block->instance_config_save((object)[
            'notices' => ['text' => $notices, 'format' => FORMAT_HTML],
            'udfont' => 1,
            'groupby' => 'course',
        ]);
        return \context_block::instance($record->id);
    }

    /**
     * Add a block to a user's own Dashboard.
     *
     * @param \stdClass $user
     * @param string $notices
     * @return \context_block
     */
    private function add_user_block(\stdClass $user, string $notices): \context_block {
        return $this->add_block(\context_user::instance($user->id), 'my-index', $notices);
    }

    /**
     * Add a block to the site front page.
     *
     * @param string $notices
     * @return \context_block
     */
    private function add_site_block(string $notices): \context_block {
        return $this->add_block(\context_course::instance(SITEID), 'site-index', $notices);
    }

    /**
     * Context ids the privacy manager reports for this component and a user.
     *
     * @param int $userid
     * @return int[]
     */
    private function contextids_for_user(int $userid): array {
        $collection = (new \core_privacy\manager())->get_contexts_for_userid($userid);
        $contextlist = $collection->get_contextlist_for_component(self::COMPONENT);
        return $contextlist === null ? [] : array_map('intval', $contextlist->get_contextids());
    }

    /**
     * User ids the privacy manager reports for this component in a context.
     *
     * @param \context $context
     * @return int[]
     */
    private function userids_in_context(\context $context): array {
        $collection = (new \core_privacy\manager())->get_users_in_context($context);
        $userlist = $collection->get_userlist_for_component(self::COMPONENT);
        return $userlist === null ? [] : array_map('intval', $userlist->get_userids());
    }

    /**
     * The block declares that it keeps its data in the block subsystem.
     */
    public function test_get_metadata(): void {
        $metadata = (new \core_privacy\manager())->get_metadata_for_components();
        $this->assertArrayHasKey(self::COMPONENT, $metadata);
        $links = [];
        foreach ($metadata[self::COMPONENT]->get_collection() as $item) {
            if ($item instanceof \core_privacy\local\metadata\types\subsystem_link) {
                $links[] = $item->get_name();
            }
        }
        // Same subsystem name as core's block_html provider (blocks/html/classes/privacy/provider.php).
        $this->assertContains('block', $links);
    }

    /**
     * A Dashboard block is the user's data; front-page blocks and other users' blocks are not.
     */
    public function test_get_contexts_for_userid(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $user1 = $gen->create_user();
        $user2 = $gen->create_user();
        $this->setAdminUser();
        $context1 = $this->add_user_block($user1, '<p>My reminders</p>');
        $this->add_user_block($user2, '<p>Other reminders</p>');
        $this->add_site_block('<p>Sports day tomorrow</p>');

        $this->assertSame([(int)$context1->id], $this->contextids_for_user((int)$user1->id));
    }

    /**
     * The owner of a Dashboard block is the only user in its context; a front-page block has none.
     */
    public function test_get_users_in_context(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $user1 = $gen->create_user();
        $gen->create_user();
        $this->setAdminUser();
        $context1 = $this->add_user_block($user1, '<p>My reminders</p>');
        $sitecontext = $this->add_site_block('<p>Sports day tomorrow</p>');

        $this->assertSame([(int)$user1->id], $this->userids_in_context($context1));
        $this->assertSame([], $this->userids_in_context($sitecontext));
    }

    /**
     * The export holds the user's notices (formatted) and block settings.
     */
    public function test_export_user_data(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setAdminUser();
        $context = $this->add_user_block($user, '<p>Bring a recorder on Friday</p>');

        $collection = new contextlist_collection((int)$user->id);
        $collection->add_contextlist(new approved_contextlist($user, self::COMPONENT, [$context->id]));
        (new \core_privacy\manager())->export_user_data($collection);

        $writer = writer::with_context($context);
        $this->assertTrue($writer->has_any_data());
        $data = $writer->get_data([]);
        $this->assertIsObject($data);
        $this->assertObjectHasProperty('notices', $data);
        $this->assertStringContainsString('Bring a recorder on Friday', $data->notices);
    }

    /**
     * Deleting all data in a Dashboard block's context deletes the block; the school's front-page
     * block is never deleted by a privacy request.
     */
    public function test_delete_data_for_all_users_in_context(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setAdminUser();
        $context = $this->add_user_block($user, '<p>My reminders</p>');
        $sitecontext = $this->add_site_block('<p>Sports day tomorrow</p>');

        $manager = new \core_privacy\manager();
        $manager->delete_data_for_all_users_in_context($context);
        $manager->delete_data_for_all_users_in_context($sitecontext);

        $this->assertFalse($DB->record_exists('block_instances', ['id' => $context->instanceid]));
        $this->assertTrue($DB->record_exists('block_instances', ['id' => $sitecontext->instanceid]));
        $this->assertSame([], $this->contextids_for_user((int)$user->id));
    }

    /**
     * Deleting one user's data removes that user's Dashboard block only.
     */
    public function test_delete_data_for_user(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $user1 = $gen->create_user();
        $user2 = $gen->create_user();
        $this->setAdminUser();
        $context1 = $this->add_user_block($user1, '<p>Mine</p>');
        $context2 = $this->add_user_block($user2, '<p>Theirs</p>');
        $sitecontext = $this->add_site_block('<p>Sports day tomorrow</p>');

        $collection = new contextlist_collection((int)$user1->id);
        $collection->add_contextlist(
            new approved_contextlist($user1, self::COMPONENT, [$context1->id, $context2->id, $sitecontext->id])
        );
        (new \core_privacy\manager())->delete_data_for_user($collection);

        $this->assertFalse($DB->record_exists('block_instances', ['id' => $context1->instanceid]));
        $this->assertTrue($DB->record_exists('block_instances', ['id' => $context2->instanceid]));
        $this->assertTrue($DB->record_exists('block_instances', ['id' => $sitecontext->instanceid]));
    }

    /**
     * Deleting an approved user list removes the block only when its owner is on the list.
     */
    public function test_delete_data_for_users(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $user1 = $gen->create_user();
        $user2 = $gen->create_user();
        $this->setAdminUser();
        $context1 = $this->add_user_block($user1, '<p>Mine</p>');
        $context2 = $this->add_user_block($user2, '<p>Theirs</p>');

        $manager = new \core_privacy\manager();

        // A list naming someone else leaves user 2's block alone.
        $collection = new userlist_collection($context2);
        $collection->add_userlist(new approved_userlist($context2, self::COMPONENT, [(int)$user1->id]));
        $manager->delete_data_for_users_in_context($collection);
        $this->assertTrue($DB->record_exists('block_instances', ['id' => $context2->instanceid]));

        // A list naming the owner deletes the block.
        $collection = new userlist_collection($context1);
        $collection->add_userlist(new approved_userlist($context1, self::COMPONENT, [(int)$user1->id]));
        $manager->delete_data_for_users_in_context($collection);
        $this->assertFalse($DB->record_exists('block_instances', ['id' => $context1->instanceid]));
        $this->assertSame([(int)$user2->id], $this->userids_in_context($context2));
    }
}
