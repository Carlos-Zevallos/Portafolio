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
 * portafoliomauri view page
 *
 * @package    mod_portafoliomauri
 * @copyright  2012 Synergy Learning / Manolescu Dorel based on book module
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
global $CFG, $DB, $PAGE, $OUTPUT, $SITE, $USER, $SESSION;
require_once(__DIR__ . '/locallib.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->dirroot . '/comment/lib.php');

$id = optional_param('id', 0, PARAM_INT); // Course Module ID.
$bid = optional_param('b', 0, PARAM_INT); // Portafoliomauri id.
$chapterid = optional_param('chapterid', 0, PARAM_INT); // Chapter ID.
$edit = optional_param('edit', -1, PARAM_BOOL); // Edit mode.
$useredit = optional_param('useredit', 0, PARAM_BOOL); // User edit mode.
$showshared = optional_param('showshared', null, PARAM_BOOL);

if ($id) {
    $cm = get_coursemodule_from_id('portafoliomauri', $id, 0, false, MUST_EXIST);
    $course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
    $portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $cm->instance), '*', MUST_EXIST);
} else {
    $portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $bid), '*', MUST_EXIST);
    $cm = get_coursemodule_from_instance('portafoliomauri', $portafoliomauri->id, 0, false, MUST_EXIST);
    $course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
    $id = $cm->id;
}

require_course_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/portafoliomauri:view', $context);

$allowedit = has_capability('mod/portafoliomauri:edit', $context);
$viewhidden = has_capability('mod/portafoliomauri:viewhiddenchapters', $context);
$allowcontribute = has_capability('mod/portafoliomauri:submitportfolio', $context);

if ($allowedit) {
    // Keep chapter editing icons and controls always visible for teachers so errors can be corrected anytime.
    $edit = 1;
} else {
    $edit = 0;
}

if ($showshared === null) {
    $showshared = false;
    if (isset($SESSION->portafoliomauri_show_shared)) {
        $showshared = (bool)$SESSION->portafoliomauri_show_shared;
    }
} else {
    $SESSION->portafoliomauri_show_shared = (bool)$showshared;
}

$chapters = portafoliomauri_preload_chapters($portafoliomauri);
$additionalchapters = portafoliomauri_preload_userchapters($portafoliomauri);
if ($additionalchapters) {
    $chapters = $chapters + $additionalchapters;
}

if ($allowedit && !$chapters) {
    redirect(new moodle_url('/mod/portafoliomauri/edit.php', array('cmid' => $cm->id)));
}

if ($chapterid == 0) {
    foreach ($chapters as $ch) {
        if ($edit) {
            $chapterid = $ch->id;
            break;
        }
        if (!$ch->hidden) {
            $chapterid = $ch->id;
            break;
        }
    }
}

$courseurl = new moodle_url('/course/view.php', array('id' => $course->id));
if (!$chapterid) {
    throw new moodle_exception('errorchapter', 'mod_portafoliomauri', $courseurl);
}

if (!$chapter = $DB->get_record('portafoliomauri_chapters', array('id' => $chapterid, 'portafoliomauriid' => $portafoliomauri->id))) {
    throw new moodle_exception('errorchapter', 'mod_portafoliomauri', $courseurl);
}

$isuserchapter = (bool)$chapter->userid;
if ($isuserchapter && $chapter->userid != $USER->id) {
    throw new moodle_exception('notyourchapter', 'mod_portafoliomauri', $courseurl);
}

if ($chapter->hidden && !$viewhidden) {
    throw new moodle_exception('errorchapter', 'mod_portafoliomauri', $courseurl);
}

$PAGE->set_url('/mod/portafoliomauri/viewportafoliomauri.php', array('id' => $cm->id, 'chapterid' => $chapter->id));

\mod_portafoliomauri\event\chapter_viewed::create_from_chapter($portafoliomauri, $context, $chapter)->trigger();

$PAGE->set_title(format_string($portafoliomauri->name));
$PAGE->add_body_class('mod_portafoliomauri');
$PAGE->set_heading(format_string($course->fullname));

portafoliomauri_add_fake_block($chapters, $chapter, $portafoliomauri, $cm, $edit, $useredit);

// Prepare chapter navigation icons.
$previd = null;
$nextid = null;
$last = null;
foreach ($chapters as $ch) {
    if (!$edit && $ch->hidden) {
        continue;
    }
    if ($last == $chapter->id) {
        $nextid = $ch->id;
        break;
    }
    if ($ch->id != $chapter->id) {
        $previd = $ch->id;
    }
    $last = $ch->id;
}

$chnavigation = '';
if ($previd) {
    $chnavigation .= '<a title="' . get_string('navprev', 'portafoliomauri') . '" href="viewportafoliomauri.php?id=' . $cm->id .
        '&amp;chapterid=' . $previd . '">
        <img src="' . $OUTPUT->image_url('nav_prev', 'mod_portafoliomauri') . '" class="bigicon" alt="' .
        get_string('navprev', 'portafoliomauri') . '"/></a>';
} else {
    $chnavigation .= '<img src="' . $OUTPUT->image_url('nav_prev_dis', 'mod_portafoliomauri') . '" class="bigicon" alt="" />';
}
if ($nextid) {
    $chnavigation .= '<a title="' . get_string('navnext', 'portafoliomauri') . '" href="viewportafoliomauri.php?id=' . $cm->id .
        '&amp;chapterid=' . $nextid . '">
        <img src="' . $OUTPUT->image_url('nav_next', 'mod_portafoliomauri') . '" class="bigicon" alt="' .
        get_string('navnext', 'portafoliomauri') . '" /></a>';
} else {
    $sec = '';
    if ($section = $DB->get_record('course_sections', array('id' => $cm->section))) {
        $sec = $section->section;
    }
    if ($course->id == $SITE->id) {
        $returnurl = "$CFG->wwwroot/";
    } else {
        $returnurl = "$CFG->wwwroot/course/view.php?id=$course->id#section-$sec";
    }
    $chnavigation .= '<a title="' . get_string('navexit', 'portafoliomauri') . '" href="' . $returnurl . '">
    <img src="' . $OUTPUT->image_url('nav_exit', 'mod_portafoliomauri') . '" class="bigicon" alt="' .
        get_string('navexit', 'portafoliomauri') . '" /></a>';

    $completion = new completion_info($course);
    $completion->set_module_viewed($cm);
}

// Add extra links.
$extralinks = '';
if (empty($portafoliomauri->printing) && has_capability('portafoliomauritool/print:print', $context)) {
    $printallurl = new moodle_url('/mod/portafoliomauri/tool/print/index.php', array('id' => $cm->id));
    $extralinks .= html_writer::link($printallurl, get_string('printportafoliomauri', 'portafoliomauritool_print'));
    $extralinks .= html_writer::empty_tag('br');
    $printchapterurl = new moodle_url('/mod/portafoliomauri/tool/print/index.php', array('id' => $cm->id, 'chapterid' => $chapter->id));
    $extralinks .= html_writer::link($printchapterurl, get_string('printchapter', 'portafoliomauritool_print'));
    $extralinks .= html_writer::empty_tag('br');
}
if (has_capability('mod/portafoliomauri:viewportafoliomauris', $context)) {
    $url = new moodle_url('/mod/portafoliomauri/submissions.php', array('id' => $cm->id));
    $extralinks .= html_writer::link($url, get_string('studentportafoliomauri', 'mod_portafoliomauri'));
    $extralinks .= html_writer::empty_tag('br');
}
if (has_capability('portafoliomauritool/print:print', $context)) {
    $url = new moodle_url('/mod/portafoliomauri/tool/export/zipportafoliomauri.php', array('id' => $cm->id));
    $extralinks .= html_writer::link($url, get_string('exportzip', 'mod_portafoliomauri'));
    $extralinks .= html_writer::empty_tag('br');
}
$portfoliobtn = portafoliomauri_get_portfolio_export_button($cm->id, (int)$USER->id, (int)$chapter->id);
if ($portfoliobtn !== '') {
    $extralinks .= $portfoliobtn;
}
$extralinks = html_writer::div($extralinks, 'mod_portafoliomauri-extralinks');

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($portafoliomauri->name));

echo '<div class="navtop">' . $chnavigation . '</div>';
echo $extralinks;

echo $OUTPUT->box_start('generalbox portafoliomauri_content');
if (!$portafoliomauri->customtitles) {
    $hidden = $chapter->hidden ? 'dimmed_text' : '';
    if (!$chapter->subchapter) {
        $currtitle = portafoliomauri_get_chapter_title($chapter->id, $chapters, $portafoliomauri, $context);
        echo '<p class="portafoliomauri_chapter_title ' . $hidden . '">' . $currtitle . '</p>';
    } else {
        $currtitle = portafoliomauri_get_chapter_title((int)$chapters[$chapter->id]->parent, $chapters, $portafoliomauri, $context);
        $currsubtitle = portafoliomauri_get_chapter_title($chapter->id, $chapters, $portafoliomauri, $context);
        echo '<p class="portafoliomauri_chapter_title ' . $hidden . '">' . $currtitle . '<br />' . $currsubtitle . '</p>';
    }
}

$contriblist = portafoliomauri_get_user_contributions($chapter->id, $chapter->portafoliomauriid, $USER->id, $showshared);
$chaptertext = file_rewrite_pluginfile_urls($chapter->content, 'pluginfile.php', $context->id, 'mod_portafoliomauri', 'chapter', $chapter->id);
echo format_text($chaptertext, $chapter->contentformat, array('noclean' => true, 'context' => $context));

if ($allowedit) {
    $editurl = new moodle_url('/mod/portafoliomauri/edit.php', array('cmid' => $cm->id, 'id' => $chapter->id));
    $addchapurl = new moodle_url('/mod/portafoliomauri/edit.php', array('cmid' => $cm->id, 'pagenum' => $chapter->pagenum, 'subchapter' => 0));
    $addsuburl = new moodle_url('/mod/portafoliomauri/edit.php', array('cmid' => $cm->id, 'pagenum' => $chapter->pagenum, 'subchapter' => 1));
    $toggleurl = new moodle_url('/mod/portafoliomauri/show.php', array('id' => $cm->id, 'chapterid' => $chapter->id, 'sesskey' => sesskey()));
    $deleteurl = new moodle_url('/mod/portafoliomauri/delete.php', array('id' => $cm->id, 'chapterid' => $chapter->id, 'sesskey' => sesskey()));

    echo html_writer::start_div('portafoliomauri-teacher-toolbar');
    echo html_writer::link(
        $editurl,
        $OUTPUT->pix_icon('t/edit', '', 'moodle', array('class' => 'icon')) . ' ' . get_string('editchapter', 'mod_portafoliomauri'),
        array('class' => 'btn btn-primary btn-sm')
    );
    echo html_writer::link(
        $addchapurl,
        $OUTPUT->pix_icon('t/add', '', 'moodle', array('class' => 'icon')) . ' ' . get_string('addchapter', 'mod_portafoliomauri'),
        array('class' => 'btn btn-outline-secondary btn-sm')
    );
    echo html_writer::link(
        $addsuburl,
        $OUTPUT->pix_icon('t/add', '', 'moodle', array('class' => 'icon')) . ' ' . get_string('addsubchapter', 'mod_portafoliomauri'),
        array('class' => 'btn btn-outline-secondary btn-sm')
    );
    $toggleicon = $chapter->hidden ? 't/show' : 't/hide';
    $togglelabel = $chapter->hidden ? get_string('showchapter', 'mod_portafoliomauri') : get_string('hidechapter', 'mod_portafoliomauri');
    echo html_writer::link(
        $toggleurl,
        $OUTPUT->pix_icon($toggleicon, '', 'moodle', array('class' => 'icon')) . ' ' . $togglelabel,
        array('class' => 'btn btn-outline-secondary btn-sm')
    );
    echo html_writer::link(
        $deleteurl,
        $OUTPUT->pix_icon('t/delete', '', 'moodle', array('class' => 'icon')) . ' ' . get_string('deletechapter', 'mod_portafoliomauri'),
        array('class' => 'btn btn-outline-danger btn-sm')
    );
    echo html_writer::end_div();
}

echo $OUTPUT->box_start('portafoliomauri_actions');
if (!$allowedit && $allowcontribute) {
    $addurl = new moodle_url('/mod/portafoliomauri/editcontribution.php', array('id' => $cm->id, 'chapterid' => $chapter->id));
    echo $OUTPUT->single_button($addurl, get_string('addcontrib', 'mod_portafoliomauri'), 'get');
}
$otherusers = array();
if (!empty($portafoliomauri->peersharing) && $showshared) {
    $userids = array();
    foreach ($contriblist as $contrib) {
        if ($contrib->userid != $USER->id) {
            $userids[$contrib->userid] = $contrib->userid;
        }
    }
    if ($userids) {
        $namefields = \core_user\fields::for_name()->get_sql('', false, '', '', false)->selects;
        $users = $DB->get_records_list('user', 'id', $userids, '', 'id,' . $namefields);
        foreach ($users as $user) {
            $fullname = fullname($user);
            $profile = new moodle_url('/user/view.php', array('id' => $user->id, 'course' => $course->id));
            $otherusers[$user->id] = html_writer::link($profile, $fullname);
        }
    } else {
        echo html_writer::tag('p', get_string('noshared', 'mod_portafoliomauri'));
    }
}

if (!$isuserchapter && !empty($portafoliomauri->peersharing)) {
    if ($showshared) {
        $hidesharedurl = new moodle_url($PAGE->url, array('showshared' => 0));
        echo $OUTPUT->single_button($hidesharedurl, get_string('hideshared', 'mod_portafoliomauri'), 'get');
    } else {
        $showsharedurl = new moodle_url($PAGE->url, array('showshared' => 1));
        echo $OUTPUT->single_button($showsharedurl, get_string('showshared', 'mod_portafoliomauri'), 'get');
    }
}
echo $OUTPUT->box_end();

if (!empty($portafoliomauri->klassenbuchtrainer) && portafoliomauri_include_klassenbuchtrainer()) {
    echo $OUTPUT->box_start('portafoliomauri_klassenbuchtrainer');
    echo klassenbuchtool_lernschritte_get_subcontent($chapter->id, $context, 'portafoliomauri');
    echo $OUTPUT->box_end();
}

$dateformat = !empty($portafoliomauri->timeofday) ? get_string('strftimedatetime', 'langconfig') : get_string('strftimedatefullshort', 'langconfig');

if ($contriblist) {
    echo $OUTPUT->box_start('portafoliomauri_contribs');

    $contributionbuffer = '';
    $contributionoutline = '';
    if (!empty($portafoliomauri->displayoutline)) {
        $PAGE->requires->js_call_amd('mod_portafoliomauri/outline', 'init');
        $contributionoutline = '<p class="portafoliomauri_outline">' . get_string('outline', 'mod_portafoliomauri') .
            ' <span id="toggleoutline" class="toggleoutline">[ ' .
            '<span id="togglehide">' . get_string('outline_hide', 'mod_portafoliomauri') . '</span>' .
            '<span id="toggleshow">' . get_string('outline_show', 'mod_portafoliomauri') . '</span> ]' .
            '</span></p><table id="portafoliomauri_outline" class="contents">';
    }
    $contributioncount = 0;

    comment::init();
    $commentopts = (object)array(
        'context' => $context,
        'component' => 'mod_portafoliomauri',
        'area' => 'portafoliomauri_contribution',
        'cm' => $cm,
        'course' => $course,
        'autostart' => true,
        'showcount' => true,
        'displaycancel' => true,
    );

    foreach ($contriblist as $contrib) {
        $ismine = ($contrib->userid == $USER->id);

        if ($ismine) {
            $baseurl = new moodle_url('/mod/portafoliomauri/editcontribution.php', array(
                'id' => $cm->id,
                'contributionid' => $contrib->id,
                'chapterid' => $contrib->chapterid,
            ));

            $editicon = html_writer::link($baseurl, $OUTPUT->pix_icon('t/edit', get_string('edit')));
            $delurl = new moodle_url($baseurl, array('action' => 'delete'));
            $delicon = html_writer::link($delurl, $OUTPUT->pix_icon('t/delete', get_string('delete')));

            if ($contrib->hidden) {
                $showurl = new moodle_url($baseurl, array('action' => 'show', 'sesskey' => sesskey()));
                $showicon = $OUTPUT->pix_icon('t/show', get_string('show', 'mod_portafoliomauri'));
            } else {
                $showurl = new moodle_url($baseurl, array('action' => 'hide', 'sesskey' => sesskey()));
                $showicon = $OUTPUT->pix_icon('t/hide', get_string('hide', 'mod_portafoliomauri'));
            }
            $showicon = html_writer::link($showurl, $showicon);

            $shareicon = '';
            if (!$isuserchapter && !empty($portafoliomauri->peersharing)) {
                if ($contrib->shared) {
                    $shareurl = new moodle_url($baseurl, array('action' => 'unshare', 'sesskey' => sesskey()));
                    $shareicon = $OUTPUT->pix_icon('unshare', get_string('unshare', 'mod_portafoliomauri'), 'mod_portafoliomauri');
                } else {
                    $shareurl = new moodle_url($baseurl, array('action' => 'share', 'sesskey' => sesskey()));
                    $shareicon = $OUTPUT->pix_icon('share', get_string('share', 'mod_portafoliomauri'), 'mod_portafoliomauri');
                }
                $shareicon = html_writer::link($shareurl, $shareicon);
            }
            $actions = array($editicon, $delicon, $showicon, $shareicon);
            $userfullname = '';
        } else if (!empty($portafoliomauri->peersharing)) {
            $actions = array();
            $userfullname = isset($otherusers[$contrib->userid]) ? $otherusers[$contrib->userid] . ': ' : '';
        } else {
            continue;
        }

        $cout = '';
        $cout .= $userfullname . '<strong>' . format_string($contrib->title, true, array('context' => $context)) . '</strong> ' .
            implode(' ', $actions) . '<br />';
        $cout .= userdate($contrib->timecreated, $dateformat);
        if ((int)$contrib->timecreated !== (int)$contrib->timemodified) {
            $cout .= '<br /><i>' . get_string('lastmodified', 'mod_portafoliomauri') .
                userdate($contrib->timemodified, $dateformat) . '</i>';
        }
        $cout .= '<br /><br />';

        $cout = html_writer::div($cout, 'portafoliomauri-contrib-header');
        $contribtext = file_rewrite_pluginfile_urls(
            $contrib->content,
            'pluginfile.php',
            $context->id,
            'mod_portafoliomauri',
            'contribution',
            $contrib->id
        );
        $cout .= html_writer::div(
            format_text($contribtext, $contrib->contentformat, array('noclean' => true, 'context' => $context)),
            'portafoliomauri-contrib-text'
        );

        $files = portafoliomauri_print_attachments($contrib, $cm, null, 'right');
        if ($files) {
            $cout .= "<table border=\"0\" width=\"100%\" align=\"right\"><tr><td align=\"right\" nowrap=\"nowrap\">\n";
            $cout .= $files;
            $cout .= "</td></tr></table>\n<br />";
        }

        if ($ismine) {
            $commentopts->itemid = $contrib->id;
            $commentbox = new comment($commentopts);
            $cout .= html_writer::div($commentbox->output(), 'portafoliomauri-contrib-comment');
            $cout .= '<br />';
        }

        $contributioncount++;
        $class = 'portafoliomauri-contribution' . ($ismine ? ' mine' : ' notmine');
        $contributionbuffer .= html_writer::tag('article', $cout, array('class' => $class, 'id' => 'contribution' . $contributioncount));

        if (!empty($portafoliomauri->displayoutline)) {
            $datedisplay = userdate($contrib->timecreated, $dateformat);
            if ((int)$contrib->timecreated !== (int)$contrib->timemodified) {
                $datedisplay .= '&nbsp;<span class="timemodified">&raquo;<span class="timemodified_details">' .
                    get_string('lastmodified', 'mod_portafoliomauri') . '<br />' .
                    userdate($contrib->timemodified, $dateformat) .
                    '</span></span>';
            }

            $contributionoutline .= html_writer::tag(
                'tr',
                '<td><a href="#contribution' . $contributioncount . '">' .
                    format_string($contrib->title, true, array('context' => $context)) . '</a></td>' .
                    '<td class="contribdate">' . $datedisplay . '</td>',
                array('class' => ($ismine ? 'mine' : 'notmine'))
            );
        }
    }

    if (!empty($portafoliomauri->displayoutline)) {
        echo $contributionoutline . '</table><br />';
    }
    echo $contributionbuffer;
    echo $OUTPUT->box_end();
}

echo $OUTPUT->box_end();
echo '<br />';
echo '<div class="navbottom">' . $chnavigation . '</div>';

echo $OUTPUT->footer();
