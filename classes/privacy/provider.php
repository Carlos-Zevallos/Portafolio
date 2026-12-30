<?php
// This file is part of portafoliomauri module for Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Privacy Subsystem implementation for mod_portafoliomauri.
 *
 * @package    mod_portafoliomauri
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_portafoliomauri\privacy;

defined('MOODLE_INTERNAL') || die();

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\helper;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy Subsystem for mod_portafoliomauri.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\user_preference_provider {

    /**
     * Returns metadata about this plugin's stored personal data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(
            'portafoliomauri_chapters',
            array(
                'userid' => 'privacy:metadata:portafoliomauri_chapters:userid',
                'title' => 'privacy:metadata:portafoliomauri_chapters:title',
                'content' => 'privacy:metadata:portafoliomauri_chapters:content',
                'timecreated' => 'privacy:metadata:portafoliomauri_chapters:timecreated',
                'timemodified' => 'privacy:metadata:portafoliomauri_chapters:timemodified',
            ),
            'privacy:metadata:portafoliomauri_chapters'
        );

        $collection->add_database_table(
            'portafoliomauri_contribs',
            array(
                'userid' => 'privacy:metadata:portafoliomauri_contribs:userid',
                'chapterid' => 'privacy:metadata:portafoliomauri_contribs:chapterid',
                'title' => 'privacy:metadata:portafoliomauri_contribs:title',
                'content' => 'privacy:metadata:portafoliomauri_contribs:content',
                'shared' => 'privacy:metadata:portafoliomauri_contribs:shared',
                'hidden' => 'privacy:metadata:portafoliomauri_contribs:hidden',
                'timecreated' => 'privacy:metadata:portafoliomauri_contribs:timecreated',
                'timemodified' => 'privacy:metadata:portafoliomauri_contribs:timemodified',
            ),
            'privacy:metadata:portafoliomauri_contribs'
        );

        $collection->add_database_table(
            'portafoliomauri_status',
            array(
                'userid' => 'privacy:metadata:portafoliomauri_status:userid',
                'status' => 'privacy:metadata:portafoliomauri_status:status',
                'timecreated' => 'privacy:metadata:portafoliomauri_status:timecreated',
                'timemodified' => 'privacy:metadata:portafoliomauri_status:timemodified',
            ),
            'privacy:metadata:portafoliomauri_status'
        );

        $collection->add_database_table(
            'portafoliomauri_accounts',
            array(
                'userid' => 'privacy:metadata:portafoliomauri_accounts:userid',
                'accountemail' => 'privacy:metadata:portafoliomauri_accounts:accountemail',
                'accountname' => 'privacy:metadata:portafoliomauri_accounts:accountname',
                'provider' => 'privacy:metadata:portafoliomauri_accounts:provider',
                'institution' => 'privacy:metadata:portafoliomauri_accounts:institution',
                'timecreated' => 'privacy:metadata:portafoliomauri_accounts:timecreated',
                'timemodified' => 'privacy:metadata:portafoliomauri_accounts:timemodified',
            ),
            'privacy:metadata:portafoliomauri_accounts'
        );

        $collection->link_subsystem('core_files', 'privacy:metadata:core_files');
        $collection->link_subsystem('core_comment', 'privacy:metadata:core_comment');

        $collection->add_user_preference('portafoliomauri_perpage', 'privacy:metadata:preference:perpage');
        $collection->add_user_preference('portafoliomauri_quickgrade', 'privacy:metadata:preference:quickgrade');
        $collection->add_user_preference('portafoliomauri_filter', 'privacy:metadata:preference:filter');

        return $collection;
    }

    /**
     * Export all user preferences for the plugin.
     *
     * @param int $userid
     */
    public static function export_user_preferences(int $userid) {
        $perpage = get_user_preferences('portafoliomauri_perpage', null, $userid);
        if ($perpage !== null) {
            writer::export_user_preference(
                'mod_portafoliomauri',
                'portafoliomauri_perpage',
                $perpage,
                get_string('privacy:metadata:preference:perpage', 'mod_portafoliomauri')
            );
        }
        $quickgrade = get_user_preferences('portafoliomauri_quickgrade', null, $userid);
        if ($quickgrade !== null) {
            writer::export_user_preference(
                'mod_portafoliomauri',
                'portafoliomauri_quickgrade',
                transform::yesno((bool)$quickgrade),
                get_string('privacy:metadata:preference:quickgrade', 'mod_portafoliomauri')
            );
        }
        $filter = get_user_preferences('portafoliomauri_filter', null, $userid);
        if ($filter !== null) {
            writer::export_user_preference(
                'mod_portafoliomauri',
                'portafoliomauri_filter',
                $filter,
                get_string('privacy:metadata:preference:filter', 'mod_portafoliomauri')
            );
        }
    }

    /**
     * Get the list of contexts that contain user information for the specified user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        $params = array(
            'contextmodule' => CONTEXT_MODULE,
            'modname' => 'portafoliomauri',
            'userid1' => $userid,
            'userid2' => $userid,
            'userid3' => $userid,
            'userid4' => $userid,
        );

        $sql = "SELECT DISTINCT c.id
                  FROM {context} c
            INNER JOIN {course_modules} cm ON cm.id = c.instanceid AND c.contextlevel = :contextmodule
            INNER JOIN {modules} m ON m.id = cm.module AND m.name = :modname
            INNER JOIN {portafoliomauri} g ON g.id = cm.instance
             LEFT JOIN {portafoliomauri_contribs} gc ON gc.portafoliomauriid = g.id AND gc.userid = :userid1
             LEFT JOIN {portafoliomauri_chapters} gch ON gch.portafoliomauriid = g.id AND gch.userid = :userid2
             LEFT JOIN {portafoliomauri_status} gs ON gs.portafoliomauriid = g.id AND gs.userid = :userid3
             LEFT JOIN {comments} com ON com.contextid = c.id AND com.component = 'mod_portafoliomauri' AND com.userid = :userid4
                 WHERE gc.id IS NOT NULL
                    OR gch.id IS NOT NULL
                    OR gs.id IS NOT NULL
                    OR com.id IS NOT NULL";

        $contextlist->add_from_sql($sql, $params);

        $usersql = "SELECT DISTINCT c.id
                      FROM {context} c
                INNER JOIN {portafoliomauri_accounts} gta ON gta.userid = c.instanceid AND c.contextlevel = :contextuser
                     WHERE gta.userid = :userid";
        $contextlist->add_from_sql($usersql, array(
            'contextuser' => CONTEXT_USER,
            'userid' => $userid,
        ));

        return $contextlist;
    }

    /**
     * Get the list of users who have data within a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if ($context instanceof \context_user) {
            $sql = "SELECT userid FROM {portafoliomauri_accounts} WHERE userid = :userid";
            $userlist->add_from_sql('userid', $sql, array('userid' => $context->instanceid));
            return;
        }
        if (!$context instanceof \context_module) {
            return;
        }

        $params = array(
            'cmid' => $context->instanceid,
            'modname' => 'portafoliomauri',
        );

        $sql = "SELECT gc.userid
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {portafoliomauri_contribs} gc ON gc.portafoliomauriid = cm.instance
                 WHERE cm.id = :cmid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT gch.userid
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {portafoliomauri_chapters} gch ON gch.portafoliomauriid = cm.instance AND gch.userid > 0
                 WHERE cm.id = :cmid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT gs.userid
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {portafoliomauri_status} gs ON gs.portafoliomauriid = cm.instance
                 WHERE cm.id = :cmid";
        $userlist->add_from_sql('userid', $sql, $params);

        \core_comment\privacy\provider::get_users_in_context_from_sql(
            $userlist,
            'com',
            'mod_portafoliomauri',
            'portafoliomauri_contribution',
            $context->id
        );
    }

    /**
     * Export all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        if (empty($contextlist->count())) {
            return;
        }

        $user = $contextlist->get_user();
        $userid = $user->id;

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_USER && (int)$context->instanceid === (int)$userid) {
                $accounts = $DB->get_records('portafoliomauri_accounts', array('userid' => $userid));
                foreach ($accounts as $acc) {
                    writer::with_context($context)->export_data(
                        array(get_string('institutionalaccount', 'mod_portafoliomauri'), $acc->id),
                        (object)array(
                            'accountemail' => $acc->accountemail,
                            'accountname' => $acc->accountname,
                            'provider' => $acc->provider,
                            'institution' => $acc->institution,
                            'isdefault' => transform::yesno((bool)$acc->isdefault),
                            'timecreated' => transform::datetime($acc->timecreated),
                            'timemodified' => transform::datetime($acc->timemodified),
                        )
                    );
                }
                continue;
            }
            if ($context->contextlevel != CONTEXT_MODULE) {
                continue;
            }

            $cm = get_coursemodule_from_id('portafoliomauri', $context->instanceid);
            if (!$cm) {
                continue;
            }

            $contextdata = helper::get_context_data($context, $user);
            writer::with_context($context)->export_data(array(), $contextdata);

            // Export user-created chapters.
            $userchapters = $DB->get_records('portafoliomauri_chapters', array(
                'portafoliomauriid' => $cm->instance,
                'userid' => $userid,
            ));
            foreach ($userchapters as $chapter) {
                $subcontext = array(get_string('chapters', 'mod_portafoliomauri'), $chapter->id);
                $chaptercontent = writer::with_context($context)->rewrite_pluginfile_urls(
                    $subcontext,
                    'mod_portafoliomauri',
                    'chapter',
                    $chapter->id,
                    $chapter->content
                );
                writer::with_context($context)->export_area_files($subcontext, 'mod_portafoliomauri', 'chapter', $chapter->id);
                writer::with_context($context)->export_data($subcontext, (object)array(
                    'title' => $chapter->title,
                    'content' => format_text($chaptercontent, $chapter->contentformat, array('context' => $context)),
                    'subchapter' => transform::yesno((bool)$chapter->subchapter),
                    'hidden' => transform::yesno((bool)$chapter->hidden),
                    'timecreated' => transform::datetime($chapter->timecreated),
                    'timemodified' => transform::datetime($chapter->timemodified),
                ));
            }

            // Export user contributions, files, and comments.
            $exportedcommentitems = array();
            $contributions = $DB->get_records('portafoliomauri_contribs', array(
                'portafoliomauriid' => $cm->instance,
                'userid' => $userid,
            ));
            foreach ($contributions as $contrib) {
                $subcontext = array(get_string('contributions', 'mod_portafoliomauri'), $contrib->id);
                $contribcontent = writer::with_context($context)->rewrite_pluginfile_urls(
                    $subcontext,
                    'mod_portafoliomauri',
                    'contribution',
                    $contrib->id,
                    $contrib->content
                );
                writer::with_context($context)->export_area_files($subcontext, 'mod_portafoliomauri', 'contribution', $contrib->id);
                writer::with_context($context)->export_area_files($subcontext, 'mod_portafoliomauri', 'attachment', $contrib->id);
                writer::with_context($context)->export_data($subcontext, (object)array(
                    'chapterid' => $contrib->chapterid,
                    'title' => $contrib->title,
                    'content' => format_text($contribcontent, $contrib->contentformat, array('context' => $context)),
                    'shared' => transform::yesno((bool)$contrib->shared),
                    'hidden' => transform::yesno((bool)$contrib->hidden),
                    'timecreated' => transform::datetime($contrib->timecreated),
                    'timemodified' => transform::datetime($contrib->timemodified),
                ));

                \core_comment\privacy\provider::export_comments(
                    $context,
                    'mod_portafoliomauri',
                    'portafoliomauri_contribution',
                    $contrib->id,
                    $subcontext,
                    false
                );
                $exportedcommentitems[(int)$contrib->id] = true;
            }

            // Export comments authored by this user on other users' portfolio contributions.
            $authoredcommentitems = $DB->get_fieldset_sql(
                "SELECT DISTINCT itemid
                   FROM {comments}
                  WHERE contextid = :contextid
                    AND component = :component
                    AND commentarea = :commentarea
                    AND userid = :userid",
                array(
                    'contextid' => $context->id,
                    'component' => 'mod_portafoliomauri',
                    'commentarea' => 'portafoliomauri_contribution',
                    'userid' => $userid,
                )
            );
            foreach ($authoredcommentitems as $commenteditemid) {
                $commenteditemid = (int)$commenteditemid;
                if (isset($exportedcommentitems[$commenteditemid])) {
                    continue;
                }
                \core_comment\privacy\provider::export_comments(
                    $context,
                    'mod_portafoliomauri',
                    'portafoliomauri_contribution',
                    $commenteditemid,
                    array(get_string('contributions', 'mod_portafoliomauri'), $commenteditemid),
                    true
                );
            }

            // Export status records.
            $statuses = $DB->get_records('portafoliomauri_status', array(
                'portafoliomauriid' => $cm->instance,
                'userid' => $userid,
            ));
            foreach ($statuses as $status) {
                writer::with_context($context)->export_data(
                    array(get_string('privacy:metadata:portafoliomauri_status', 'mod_portafoliomauri'), $status->id),
                    (object)array(
                        'status' => $status->status,
                        'timecreated' => transform::datetime($status->timecreated),
                        'timemodified' => transform::datetime($status->timemodified),
                    )
                );
            }
        }
    }

    /**
     * Delete all data for all users in the specified context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;

        if ($context->contextlevel == CONTEXT_USER) {
            $DB->delete_records('portafoliomauri_accounts', array('userid' => $context->instanceid));
            return;
        }
        if ($context->contextlevel != CONTEXT_MODULE) {
            return;
        }

        $cm = get_coursemodule_from_id('portafoliomauri', $context->instanceid);
        if (!$cm) {
            return;
        }

        $fs = get_file_storage();

        // Delete contribution files and records.
        $contributions = $DB->get_records('portafoliomauri_contribs', array('portafoliomauriid' => $cm->instance), '', 'id');
        foreach ($contributions as $contrib) {
            $fs->delete_area_files($context->id, 'mod_portafoliomauri', 'contribution', $contrib->id);
            $fs->delete_area_files($context->id, 'mod_portafoliomauri', 'attachment', $contrib->id);
        }
        $DB->delete_records('portafoliomauri_contribs', array('portafoliomauriid' => $cm->instance));

        // Delete user-created chapters (preserve teacher template chapters where userid = 0).
        $userchapters = $DB->get_records_select(
            'portafoliomauri_chapters',
            'portafoliomauriid = :portafoliomauriid AND userid > 0',
            array('portafoliomauriid' => $cm->instance),
            '',
            'id'
        );
        foreach ($userchapters as $chapter) {
            $fs->delete_area_files($context->id, 'mod_portafoliomauri', 'chapter', $chapter->id);
        }
        $DB->delete_records_select(
            'portafoliomauri_chapters',
            'portafoliomauriid = :portafoliomauriid AND userid > 0',
            array('portafoliomauriid' => $cm->instance)
        );

        $DB->delete_records('portafoliomauri_status', array('portafoliomauriid' => $cm->instance));

        \core_comment\privacy\provider::delete_comments_for_all_users($context, 'mod_portafoliomauri', 'portafoliomauri_contribution');
    }

    /**
     * Delete all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;

        if (empty($contextlist->count())) {
            return;
        }

        $userid = $contextlist->get_user()->id;
        $fs = get_file_storage();

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_USER && (int)$context->instanceid === (int)$userid) {
                $DB->delete_records('portafoliomauri_accounts', array('userid' => $userid));
                continue;
            }
            if ($context->contextlevel != CONTEXT_MODULE) {
                continue;
            }
            $cm = get_coursemodule_from_id('portafoliomauri', $context->instanceid);
            if (!$cm) {
                continue;
            }

            $contributions = $DB->get_records('portafoliomauri_contribs', array(
                'portafoliomauriid' => $cm->instance,
                'userid' => $userid,
            ), '', 'id');
            foreach ($contributions as $contrib) {
                $fs->delete_area_files($context->id, 'mod_portafoliomauri', 'contribution', $contrib->id);
                $fs->delete_area_files($context->id, 'mod_portafoliomauri', 'attachment', $contrib->id);
            }
            $DB->delete_records('portafoliomauri_contribs', array(
                'portafoliomauriid' => $cm->instance,
                'userid' => $userid,
            ));

            $userchapters = $DB->get_records('portafoliomauri_chapters', array(
                'portafoliomauriid' => $cm->instance,
                'userid' => $userid,
            ), '', 'id');
            foreach ($userchapters as $chapter) {
                $fs->delete_area_files($context->id, 'mod_portafoliomauri', 'chapter', $chapter->id);
            }
            $DB->delete_records('portafoliomauri_chapters', array(
                'portafoliomauriid' => $cm->instance,
                'userid' => $userid,
            ));

            $DB->delete_records('portafoliomauri_status', array(
                'portafoliomauriid' => $cm->instance,
                'userid' => $userid,
            ));
        }

        \core_comment\privacy\provider::delete_comments_for_user($contextlist, 'mod_portafoliomauri', 'portafoliomauri_contribution');
    }

    /**
     * Delete multiple users within a single context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;

        $context = $userlist->get_context();
        if ($context instanceof \context_user) {
            $userids = $userlist->get_userids();
            if (!empty($userids) && in_array((int)$context->instanceid, array_map('intval', $userids), true)) {
                $DB->delete_records('portafoliomauri_accounts', array('userid' => $context->instanceid));
            }
            return;
        }
        if (!$context instanceof \context_module) {
            return;
        }

        $cm = get_coursemodule_from_id('portafoliomauri', $context->instanceid);
        if (!$cm) {
            return;
        }

        $userids = $userlist->get_userids();
        if (empty($userids)) {
            return;
        }

        $fs = get_file_storage();
        list($insql, $inparams) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params = array('portafoliomauriid' => $cm->instance) + $inparams;

        $contributions = $DB->get_records_select(
            'portafoliomauri_contribs',
            "portafoliomauriid = :portafoliomauriid AND userid $insql",
            $params,
            '',
            'id'
        );
        foreach ($contributions as $contrib) {
            $fs->delete_area_files($context->id, 'mod_portafoliomauri', 'contribution', $contrib->id);
            $fs->delete_area_files($context->id, 'mod_portafoliomauri', 'attachment', $contrib->id);
        }
        $DB->delete_records_select('portafoliomauri_contribs', "portafoliomauriid = :portafoliomauriid AND userid $insql", $params);

        $userchapters = $DB->get_records_select(
            'portafoliomauri_chapters',
            "portafoliomauriid = :portafoliomauriid AND userid > 0 AND userid $insql",
            $params,
            '',
            'id'
        );
        foreach ($userchapters as $chapter) {
            $fs->delete_area_files($context->id, 'mod_portafoliomauri', 'chapter', $chapter->id);
        }
        $DB->delete_records_select('portafoliomauri_chapters', "portafoliomauriid = :portafoliomauriid AND userid > 0 AND userid $insql", $params);

        $DB->delete_records_select('portafoliomauri_status', "portafoliomauriid = :portafoliomauriid AND userid $insql", $params);

        \core_comment\privacy\provider::delete_comments_for_users($userlist, 'mod_portafoliomauri', 'portafoliomauri_contribution');
    }
}
