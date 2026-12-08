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

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\helper;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider for the learning e-portal home block.
 *
 * Any user may add the block to their own Dashboard and write notices there. Those notices are
 * stored in the block instance configuration (the block subsystem) in the user's context, so they
 * are that user's data. Blocks on the site front page or in a course hold the school's notices,
 * not personal data, and a privacy request never deletes them.
 *
 * The block also shows activities and MEXCBT results owned by core and mod_mexcbt, which declare
 * that data themselves.
 *
 * Modelled on core block_html's privacy provider.
 *
 * @package    block_eportal_home
 * @copyright  2018 Andrew Nicols <andrew@nicols.co.uk>
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string the block name in block_instances */
    private const BLOCKNAME = 'eportal_home';

    /**
     * Describe the data the block stores.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->link_subsystem('block', 'privacy:metadata:block');
        return $collection;
    }

    /**
     * Block contexts of the blocks on the user's own Dashboard.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $sql = "SELECT c.id
                  FROM {block_instances} bi
                  JOIN {context} c ON c.instanceid = bi.id AND c.contextlevel = :contextblock
                  JOIN {context} bpc ON bpc.id = bi.parentcontextid
                 WHERE bi.blockname = :blockname
                   AND bpc.contextlevel = :contextuser
                   AND bpc.instanceid = :userid";
        $contextlist->add_from_sql($sql, [
            'contextblock' => CONTEXT_BLOCK,
            'blockname' => self::BLOCKNAME,
            'contextuser' => CONTEXT_USER,
            'userid' => $userid,
        ]);
        return $contextlist;
    }

    /**
     * The owner of a Dashboard block; nobody for front-page and course blocks.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_block) {
            return;
        }
        $sql = "SELECT bpc.instanceid AS userid
                  FROM {block_instances} bi
                  JOIN {context} bpc ON bpc.id = bi.parentcontextid
                 WHERE bi.blockname = :blockname
                   AND bpc.contextlevel = :contextuser
                   AND bi.id = :blockinstanceid";
        $userlist->add_from_sql('userid', $sql, [
            'blockname' => self::BLOCKNAME,
            'contextuser' => CONTEXT_USER,
            'blockinstanceid' => $context->instanceid,
        ]);
    }

    /**
     * Export the notices and settings of the user's Dashboard blocks.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        $user = $contextlist->get_user();
        foreach ($contextlist as $context) {
            if (!$context instanceof \context_block) {
                continue;
            }
            $instance = static::get_user_instance($context, (int)$user->id);
            if ($instance === null) {
                continue;
            }
            $block = block_instance(self::BLOCKNAME, $instance);
            if (!$block || empty($block->config)) {
                // Not configured: nothing written by the user.
                continue;
            }
            $data = helper::get_context_data($context, $user);
            $data->notices = $block->get_notices_html();
            $data->udfont = transform::yesno(!empty($block->config->udfont));
            $data->groupby = get_string('groupby_' . $block->get_groupby(), 'block_eportal_home');
            writer::with_context($context)->export_data([], $data);
        }
    }

    /**
     * Delete a Dashboard block. Front-page and course blocks are left alone.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        if (!$context instanceof \context_block) {
            return;
        }
        // The only way to delete the notices is to delete the block instance itself.
        $instance = static::get_user_instance($context);
        if ($instance !== null) {
            blocks_delete_instance($instance);
        }
    }

    /**
     * Delete a Dashboard block when its owner is on the approved list.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_block) {
            return;
        }
        $instance = static::get_user_instance($context);
        if ($instance !== null && in_array((int)$instance->ownerid, array_map('intval', $userlist->get_userids()), true)) {
            blocks_delete_instance($instance);
        }
    }

    /**
     * Delete the user's own Dashboard blocks among the approved contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        $userid = (int)$contextlist->get_user()->id;
        foreach ($contextlist as $context) {
            if (!$context instanceof \context_block) {
                continue;
            }
            $instance = static::get_user_instance($context, $userid);
            if ($instance !== null) {
                blocks_delete_instance($instance);
            }
        }
    }

    /**
     * The block instance behind a block context, only when it sits in a user context.
     *
     * @param \context_block $context
     * @param int|null $userid when given, the user whose context it must sit in
     * @return \stdClass|null block_instances record plus ownerid (the user id of the parent context)
     */
    protected static function get_user_instance(\context_block $context, ?int $userid = null): ?\stdClass {
        global $DB;
        $sql = "SELECT bi.*, bpc.instanceid AS ownerid
                  FROM {block_instances} bi
                  JOIN {context} bpc ON bpc.id = bi.parentcontextid
                 WHERE bi.id = :id
                   AND bi.blockname = :blockname
                   AND bpc.contextlevel = :contextuser";
        $params = ['id' => $context->instanceid, 'blockname' => self::BLOCKNAME, 'contextuser' => CONTEXT_USER];
        if ($userid !== null) {
            $sql .= " AND bpc.instanceid = :userid";
            $params['userid'] = $userid;
        }
        $instance = $DB->get_record_sql($sql, $params);
        return $instance ?: null;
    }
}
