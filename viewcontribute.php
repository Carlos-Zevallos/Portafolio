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
 * portafoliomauri student view page
 *
 * @package    mod_portafoliomauri
 * @copyright  2012 Synergy Learning / Manolescu Dorel based on book module
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
global $CFG, $DB, $OUTPUT, $PAGE, $SITE, $USER;
require_once(__DIR__ . '/locallib.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->dirroot . '/comment/lib.php');

$userid = required_param('userid', PARAM_INT);
$id = optional_param('id', 0, PARAM_INT); // Course Module ID.
$bid = optional_param('b', 0, PARAM_INT); // Portafoliomauri id.
$chapterid = optional_param('chapterid', 0, PARAM_INT); // Chapter ID.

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
require_capability('mod/portafoliomauri:viewportafoliomauris', $context);

$viewhidden = has_capability('mod/portafoliomauri:viewhiddenchapters', $context);
$edit = 0;

$chapters = portafoliomauri_preload_chapters($portafoliomauri);
$additionalchapters = portafoliomauri_preload_userchapters($portafoliomauri, $userid);
if ($additionalchapters) {
    $chapters = $chapters + $additionalchapters;
}

if ($chapterid == 0) {
    foreach ($chapters as $ch) {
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
if ($chapter->userid && $chapter->userid != $userid) {
    throw new moodle_exception('errorchapter', 'mod_portafoliomauri', $courseurl);
}
if ($chapter->hidden && !$viewhidden) {
    throw new moodle_exception('errorchapter', 'mod_portafoliomauri', $courseurl);
}

$PAGE->set_url('/mod/portafoliomauri/viewcontribute.php', array('id' => $cm->id, 'chapterid' => $chapter->id, 'userid' => $userid));

\mod_portafoliomauri\event\chapter_viewed::create_from_chapter($portafoliomauri, $context, $chapter)->trigger();

$PAGE->set_title(format_string($portafoliomauri->name));
$PAGE->add_body_class('mod_portafoliomauri');
$PAGE->set_heading(format_string($course->fullname));

portafoliomauri_adduser_fake_block($userid, $portafoliomauri, $cm, $course->id);
portafoliomauri_add_fakeuser_block($chapters, $chapter, $portafoliomauri, $cm, $edit, $userid);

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
    $chnavigation .= '<a title="' . get_string('navprev', 'portafoliomauri') . '" href="viewcontribute.php?id=' . $cm->id .
        '&amp;chapterid=' . $previd . '&amp;userid=' . $userid . '">
        <img src="' . $OUTPUT->image_url('nav_prev', 'mod_portafoliomauri') . '" class="bigicon" alt="' .
        get_string('navprev', 'portafoliomauri') . '"/></a>';
} else {
    $chnavigation .= '<img src="' . $OUTPUT->image_url('nav_prev_dis', 'mod_portafoliomauri') . '" class="bigicon" alt="" />';
}
if ($nextid) {
    $chnavigation .= '<a title="' . get_string('navnext', 'portafoliomauri') . '" href="viewcontribute.php?id=' . $cm->id .
        '&amp;chapterid=' . $nextid . '&amp;userid=' . $userid . '">
        <img src="' . $OUTPUT->image_url('nav_next', 'mod_portafoliomauri') . '" class="bigicon" alt="' .
        get_string('navnext', 'portafoliomauri') . '" /></a>';
} else {
    if ($course->id == $SITE->id) {
        $returnurl = "$CFG->wwwroot/";
    } else {
        $returnurl = "$CFG->wwwroot/mod/portafoliomauri/submissions.php?id=$cm->id";
    }
    $chnavigation .= '<a title="' . get_string('navexit', 'portafoliomauri') . '" href="' . $returnurl . '">
    <img src="' . $OUTPUT->image_url('nav_exit', 'mod_portafoliomauri') . '" class="bigicon" alt="' .
        get_string('navexit', 'portafoliomauri') . '" /></a>';

    $completion = new completion_info($course);
    $completion->set_module_viewed($cm);
}

$realuser = $DB->get_record('user', array('id' => $userid), '*', MUST_EXIST);
$PAGE->navbar->add(
    get_string('studentportafoliomauri', 'mod_portafoliomauri'),
    new moodle_url('/mod/portafoliomauri/submissions.php', array('id' => $cm->id))
);
$PAGE->navbar->add(fullname($realuser));

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($portafoliomauri->name));

echo portafoliomauri_render_institutional_account_banner($cm->id);

$extralinks = '';
$exportparams = array('id' => $cm->id, 'userid' => $userid);
$extralinks .= html_writer::link(
    new moodle_url('/mod/portafoliomauri/tool/export/zipportafoliomauri.php', $exportparams),
    get_string('exportzip', 'mod_portafoliomauri')
) . html_writer::empty_tag('br');
$extralinks .= html_writer::link(
    new moodle_url('/mod/portafoliomauri/tool/print/pdfportafoliomauri.php', $exportparams + array('sesskey' => sesskey())),
    get_string('exportpdf', 'mod_portafoliomauri')
) . html_writer::empty_tag('br');
$extralinks .= html_writer::link(
    new moodle_url('/mod/portafoliomauri/tool/print/index.php', $exportparams),
    get_string('printportafoliomauri', 'portafoliomauritool_print')
) . html_writer::empty_tag('br');
$portfoliobtn = portafoliomauri_get_portfolio_export_button($cm->id, (int)$userid);
if ($portfoliobtn !== '') {
    $extralinks .= $portfoliobtn . html_writer::empty_tag('br');
}
echo html_writer::div($extralinks, 'mod_portafoliomauri-extralinks');

echo '<div class="navtop">' . $chnavigation . '</div>';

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

$contriblist = portafoliomauri_get_user_contributions($chapter->id, $chapter->portafoliomauriid, $userid);
$chaptertext = file_rewrite_pluginfile_urls($chapter->content, 'pluginfile.php', $context->id, 'mod_portafoliomauri', 'chapter', $chapter->id);
echo format_text($chaptertext, $chapter->contentformat, array('noclean' => true, 'context' => $context));

$dateformat = !empty($portafoliomauri->timeofday) ? get_string('strftimedatetime', 'langconfig') : get_string('strftimedatefullshort', 'langconfig');

if ($contriblist) {
    $ismine = ($userid == $USER->id);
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
        if (!$contrib->hidden) {
            $cout = '';
            $contribtitle = format_string($contrib->title, true, array('context' => $context));
            $cout .= '<strong>' . $contribtitle . '</strong><br />';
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

            $commentopts->itemid = $contrib->id;
            $commentbox = new comment($commentopts);
            $cout .= html_writer::div($commentbox->output(), 'portafoliomauri-contrib-comment');

            $contributioncount++;
            $contributionbuffer .= html_writer::tag(
                'article',
                $cout,
                array('class' => 'portafoliomauri-contribution', 'id' => 'contribution' . $contributioncount)
            );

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
                    '<td><a href="#contribution' . $contributioncount . '">' . $contribtitle . '</a></td>' .
                        '<td class="contribdate">' . $datedisplay . '</td>',
                    array('class' => ($ismine ? 'mine' : 'notmine'))
                );
            }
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
