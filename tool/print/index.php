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
 * portafoliomauri printing
 *
 * @package    portafoliomauritool_print
 * @copyright  2012 Synergy Learning / Manolescu Dorel based on book module
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../../config.php');
require_once(__DIR__ . '/locallib.php');

global $CFG, $DB, $SITE, $USER, $PAGE;

$id = required_param('id', PARAM_INT); // Course Module ID.
$chapterid = optional_param('chapterid', 0, PARAM_INT); // Chapter ID.
$userid = optional_param('userid', 0, PARAM_INT); // Target student user ID (0 = current user).

$cm = get_coursemodule_from_id('portafoliomauri', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $cm->instance), '*', MUST_EXIST);

require_course_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/portafoliomauri:view', $context);
require_capability('portafoliomauritool/print:print', $context);

$targetuserid = $userid ? $userid : (int)$USER->id;
$institutionalaccount = null;
if ($targetuserid !== (int)$USER->id) {
    require_capability('mod/portafoliomauri:viewportafoliomauris', $context);
    portafoliomauri_require_group_access($cm, $course, $context, $targetuserid);
    $institutionalaccount = \mod_portafoliomauri\institutional_account::enforce_if_required((int)$USER->id, $cm->id, true);
} else {
    $institutionalaccount = \mod_portafoliomauri\institutional_account::get_default_account((int)$USER->id);
}
$targetuser = $DB->get_record('user', array('id' => $targetuserid), '*', MUST_EXIST);

if (!empty($portafoliomauri->printing) && !has_capability('mod/portafoliomauri:edit', $context)) {
    throw new moodle_exception('printing', 'mod_portafoliomauri');
}

if ($chapterid) {
    $chapter = $DB->get_record('portafoliomauri_chapters', array(
        'id' => $chapterid,
        'portafoliomauriid' => $portafoliomauri->id,
    ), '*', MUST_EXIST);
    if ($chapter->userid && $chapter->userid != $targetuserid) {
        throw new moodle_exception('notyourchapter', 'mod_portafoliomauri');
    }
} else {
    $chapter = false;
}

$PAGE->set_url('/mod/portafoliomauri/tool/print/index.php', array('id' => $cm->id, 'chapterid' => $chapterid, 'userid' => $targetuserid));

$chapters = portafoliomauri_preload_chapters($portafoliomauri);
$additionalchapters = portafoliomauri_preload_userchapters($portafoliomauri, $targetuserid);
if ($additionalchapters) {
    $chapters = $chapters + $additionalchapters;
}

$dateformat = !empty($portafoliomauri->timeofday) ? get_string('strftimedatetime', 'langconfig') : get_string('strftimedatefullshort', 'langconfig');

@header('Cache-Control: private, pre-check=0, post-check=0, max-age=0');
@header('Pragma: no-cache');
@header('Expires: ');
@header('Accept-Ranges: none');
@header('Content-type: text/html; charset=utf-8');

if ($chapter) {
    if ($chapter->hidden) {
        require_capability('mod/portafoliomauri:viewhiddenchapters', $context);
    }
    \portafoliomauritool_print\event\chapter_printed::create_from_chapter($portafoliomauri, $context, $chapter)->trigger();
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title><?php echo format_string($portafoliomauri->name, true, array('context' => $context)); ?></title>
        <meta charset="utf-8" />
        <meta name="description" content="<?php echo s(format_string($portafoliomauri->name, true, array('context' => $context))); ?>" />
        <link rel="stylesheet" type="text/css" href="print.css" />
    </head>
    <body>
    <a name="top"></a>
    <div class="chapter">
    <?php
    if (!$portafoliomauri->customtitles) {
        if (!$chapter->subchapter) {
            $currtitle = portafoliomauri_get_chapter_title($chapter->id, $chapters, $portafoliomauri, $context);
            echo '<p class="portafoliomauri_chapter_title">' . $currtitle . '</p>';
        } else {
            $currtitle = portafoliomauri_get_chapter_title((int)$chapters[$chapter->id]->parent, $chapters, $portafoliomauri, $context);
            $currsubtitle = portafoliomauri_get_chapter_title($chapter->id, $chapters, $portafoliomauri, $context);
            echo '<p class="portafoliomauri_chapter_title">' . $currtitle . '<br />' . $currsubtitle . '</p>';
        }
    }

    $chaptertext = file_rewrite_pluginfile_urls($chapter->content, 'pluginfile.php', $context->id, 'mod_portafoliomauri', 'chapter', $chapter->id);
    echo format_text($chaptertext, $chapter->contentformat, array('noclean' => empty($chapter->userid), 'context' => $context));
    $contriblist = portafoliomauri_get_user_contributions($chapter->id, $chapter->portafoliomauriid, $targetuserid);
    if ($contriblist) {
        foreach ($contriblist as $contrib) {
            if (!empty($contrib->hidden) && $targetuserid !== (int)$USER->id) {
                continue;
            }
            $contribtitle = format_string($contrib->title, true, array('context' => $context));
            echo '<strong>' . $contribtitle . '</strong><br />';
            echo userdate($contrib->timecreated, $dateformat);
            if ((int)$contrib->timecreated !== (int)$contrib->timemodified) {
                echo '<br /><i>' . get_string('lastmodified', 'mod_portafoliomauri') .
                    userdate($contrib->timemodified, $dateformat) . '</i>';
            }
            $contribtext = file_rewrite_pluginfile_urls(
                $contrib->content,
                'pluginfile.php',
                $context->id,
                'mod_portafoliomauri',
                'contribution',
                $contrib->id
            );
            echo format_text($contribtext, $contrib->contentformat, array('context' => $context));
            echo '<br /><br />';
        }
    }
    echo '</div></body></html>';
} else {
    \portafoliomauritool_print\event\portafoliomauri_printed::create_from_portafoliomauri($portafoliomauri, $context)->trigger();

    $allchapters = $DB->get_records('portafoliomauri_chapters', array('portafoliomauriid' => $portafoliomauri->id, 'userid' => 0), 'pagenum');
    $alluserchapters = $DB->get_records('portafoliomauri_chapters', array('portafoliomauriid' => $portafoliomauri->id, 'userid' => $targetuserid), 'pagenum');
    if ($alluserchapters) {
        $allchapters = $alluserchapters + $allchapters;
    }
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title><?php echo format_string($portafoliomauri->name, true, array('context' => $context)); ?></title>
        <meta charset="utf-8" />
        <meta name="description" content="<?php echo s(format_string($portafoliomauri->name, true, array('context' => $context))); ?>" />
        <link rel="stylesheet" type="text/css" href="print.css" />
    </head>
    <body>
    <a name="top"></a>
    <p class="portafoliomauri_title"><?php echo format_string($portafoliomauri->name, true, array('context' => $context)); ?></p>
    <p class="portafoliomauri_summary"><?php echo format_text($portafoliomauri->intro, $portafoliomauri->introformat, array('noclean' => true, 'context' => $context)); ?></p>
    <div class="portafoliomauri_info">
        <table>
            <tr>
                <td><?php echo get_string('site'); ?>:</td>
                <td><a href="<?php echo $CFG->wwwroot; ?>"><?php echo format_string($SITE->fullname, true, array('context' => $context)); ?></a></td>
            </tr>
            <tr>
                <td><?php echo get_string('course'); ?>:</td>
                <td><?php echo format_string($course->fullname, true, array('context' => $context)); ?></td>
            </tr>
            <tr>
                <td><?php echo get_string('modulename', 'mod_portafoliomauri'); ?>:</td>
                <td><?php echo format_string($portafoliomauri->name, true, array('context' => $context)); ?></td>
            </tr>
            <tr>
                <td><?php echo get_string('fullnameuser'); ?>:</td>
                <td><?php echo fullname($targetuser, true); ?></td>
            </tr>
            <tr>
                <td><?php echo get_string('printedby', 'portafoliomauritool_print'); ?>:</td>
                <td><?php echo fullname($USER, true); ?></td>
            </tr>
            <?php if ($institutionalaccount) { ?>
            <tr>
                <td><?php echo get_string('institutionalemail', 'mod_portafoliomauri'); ?>:</td>
                <td><?php echo s($institutionalaccount->accountemail) . (!empty($institutionalaccount->institution) ? ' (' . s($institutionalaccount->institution) . ')' : ''); ?></td>
            </tr>
            <?php } ?>
            <tr>
                <td><?php echo get_string('printdate', 'portafoliomauritool_print'); ?>:</td>
                <td><?php echo userdate(time()); ?></td>
            </tr>
        </table>
    </div>
    <?php
    list($toc, $titles) = portafoliomauritool_print_get_toc($chapters, $portafoliomauri, $cm);
    echo $toc;
    $link1 = $CFG->wwwroot . '/mod/portafoliomauri/viewportafoliomauri.php?id=' . $cm->id . '&chapterid=';
    $link2 = $CFG->wwwroot . '/mod/portafoliomauri/viewportafoliomauri.php?id=' . $cm->id;
    foreach ($chapters as $ch) {
        if (!isset($allchapters[$ch->id])) {
            continue;
        }
        $chapter = $allchapters[$ch->id];
        if ($chapter->hidden) {
            continue;
        }
        echo '<div class="portafoliomauri_chapter"><a name="ch' . $ch->id . '"></a>';
        if (!$portafoliomauri->customtitles) {
            echo '<p class="portafoliomauri_chapter_title">' . $titles[$ch->id] . '</p>';
        }
        $content = str_replace($link1, '#ch', $chapter->content);
        $content = str_replace($link2, '#top', $content);
        $content = file_rewrite_pluginfile_urls($content, 'pluginfile.php', $context->id, 'mod_portafoliomauri', 'chapter', $ch->id);
        echo format_text($content, $chapter->contentformat, array('noclean' => empty($chapter->userid), 'context' => $context));

        $contriblist = portafoliomauri_get_user_contributions($chapter->id, $chapter->portafoliomauriid, $targetuserid);
        if ($contriblist) {
            foreach ($contriblist as $contrib) {
                if (!empty($contrib->hidden) && $targetuserid !== (int)$USER->id) {
                    continue;
                }
                $contribtitle = format_string($contrib->title, true, array('context' => $context));
                echo '<strong>' . $contribtitle . '</strong><br />';
                echo userdate($contrib->timecreated, $dateformat);
                if ((int)$contrib->timecreated !== (int)$contrib->timemodified) {
                    echo '<br /><i>' . get_string('lastmodified', 'mod_portafoliomauri') .
                        userdate($contrib->timemodified, $dateformat) . '</i>';
                }
                echo '<br /><br />';
                $contribtext = file_rewrite_pluginfile_urls(
                    $contrib->content,
                    'pluginfile.php',
                    $context->id,
                    'mod_portafoliomauri',
                    'contribution',
                    $contrib->id
                );
                echo format_text($contribtext, $contrib->contentformat, array('context' => $context));
                echo '<br /><br />';
            }
        }
        echo '</div>';
    }
    echo '</body></html>';
}
