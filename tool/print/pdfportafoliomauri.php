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
 * portafoliomauri export pdf
 *
 * @package    portafoliomauritool_print
 * @copyright  2012 Synergy Learning / Manolescu Dorel based on book module and TCPDF library
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../../config.php');
require_once(__DIR__ . '/locallib.php');
global $CFG, $DB, $USER, $PAGE, $SITE;
require_once($CFG->libdir . '/pdflib.php');
require_once($CFG->dirroot . '/mod/portafoliomauri/tool/print/pdflib.php');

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

$PAGE->set_url('/mod/portafoliomauri/tool/print/pdfportafoliomauri.php', array('id' => $cm->id, 'chapterid' => $chapterid, 'userid' => $targetuserid));

$chapters = portafoliomauri_preload_chapters($portafoliomauri);
$additionalchapters = portafoliomauri_preload_userchapters($portafoliomauri, $targetuserid);
if ($additionalchapters) {
    $chapters = $chapters + $additionalchapters;
}

class PORTFOLIOPDF extends pdf {
    public function Header() {
        $style = array('width' => 0.5, 'cap' => 'butt', 'join' => 'miter', 'dash' => 0, 'color' => array(0, 64, 128));
        $this->Line(10, 7, 200, 7, $style);
        $this->SetFont('helvetica', 'B', 20);
    }

    public function Footer() {
        $style = array('width' => 0.5, 'cap' => 'butt', 'join' => 'miter', 'dash' => 0, 'color' => array(0, 64, 128));
        $this->SetY(-15);
        $this->Line(10, 280, 200, 280, $style);
        $this->SetFont('helvetica', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->getAliasNumPage() . '/' . $this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
    }
}

$allchapters = $DB->get_records('portafoliomauri_chapters', array('portafoliomauriid' => $portafoliomauri->id, 'userid' => 0), 'pagenum');
$alluserchapters = $DB->get_records('portafoliomauri_chapters', array('portafoliomauriid' => $portafoliomauri->id, 'userid' => $targetuserid), 'pagenum');
if ($alluserchapters) {
    $allchapters = $alluserchapters + $allchapters;
}

$pdf = new PORTFOLIOPDF('P', 'mm', 'A4', true, 'UTF-8', false);

$pdfauthorname = $SITE->fullname;
$pdflogolink = '';
$pdfdetailsfile = $CFG->dirroot . '/mod/portafoliomauri/tool/print/pdfportafoliomauri_details.php';
if (file_exists($pdfdetailsfile)) {
    require_once($pdfdetailsfile);
}

$pdf->SetAuthor($pdfauthorname);
$pdf->SetTitle(format_string($portafoliomauri->name, true, array('context' => $context)));
$pdf->SetSubject('Export Portfolio');
$pdf->SetKeywords('Export Portfolio');

$pdf->setFontSubsetting(true);
$pdf->SetFont('helvetica', 'B', 20);
$pdf->AddPage();
$pdf->setCellPaddings(1, 1, 1, 1);
$pdf->setCellMargins(1, 1, 1, 1);
$pdf->SetFillColor(255, 255, 255);

$logofile = $CFG->dirroot . '/mod/portafoliomauri/tool/print/pix/glogo.jpg';
if (file_exists($logofile)) {
    $pdf->Image($logofile, 170, 10, 30, 15, 'JPG', $pdflogolink, '', true, 170, '', false, false, 0, false, false, false);
}
$pdf->MultiCell(155, 4, format_string($portafoliomauri->name, true, array('context' => $context)), 0, 'C', 1, 0, '', '', true);
$pdf->Ln(20);
$pdf->SetFont('helvetica', '', 8);

$intro = file_rewrite_pluginfile_urls((string)$portafoliomauri->intro, 'pluginfile.php', $context->id, 'mod_portafoliomauri', 'intro', '');
$intro = format_text($intro, $portafoliomauri->introformat, array('noclean' => true, 'context' => $context));
$intro = pdfportafoliomauri_fix_image_links($intro, $context, $portafoliomauri, $targetuserid);
$pdf->writeHTML($intro);

$pdf->Ln(5);
$site = '<a href="' . $CFG->wwwroot . '">' . format_string($SITE->fullname, true, array('context' => $context)) . '</a>';
$pdf->MultiCell(35, 4, get_string('site'), 0, 'L', 0, 0, '', '', true);
$pdf->writeHTMLCell(0, 0, '', '', $site, 0, 1, 0, true, '', true);
$pdf->MultiCell(35, 4, get_string('course'), 0, 'L', 0, 0, '', '', true);
$pdf->writeHTMLCell(0, 0, '', '', format_string($course->fullname, true, array('context' => $context)), 0, 1, 0, true, '', true);
$pdf->MultiCell(35, 4, get_string('modulename', 'mod_portafoliomauri'), 0, 'L', 0, 0, '', '', true);
$pdf->writeHTMLCell(0, 0, '', '', format_string($portafoliomauri->name, true, array('context' => $context)), 0, 1, 0, true, '', true);
$pdf->MultiCell(35, 4, get_string('fullnameuser'), 0, 'L', 0, 0, '', '', true);
$pdf->writeHTMLCell(0, 0, '', '', s(fullname($targetuser, true)), 0, 1, 0, true, '', true);
$pdf->MultiCell(35, 4, get_string('printedby', 'portafoliomauritool_print'), 0, 'L', 0, 0, '', '', true);
$pdf->writeHTMLCell(0, 0, '', '', s(fullname($USER, true)), 0, 1, 0, true, '', true);
if ($institutionalaccount) {
    $instinfo = s($institutionalaccount->accountemail) .
        (!empty($institutionalaccount->institution) ? ' (' . s($institutionalaccount->institution) . ')' : '');
    $pdf->MultiCell(35, 4, get_string('institutionalemail', 'mod_portafoliomauri'), 0, 'L', 0, 0, '', '', true);
    $pdf->writeHTMLCell(0, 0, '', '', $instinfo, 0, 1, 0, true, '', true);
}
$pdf->MultiCell(35, 4, get_string('printdate', 'portafoliomauritool_print'), 0, 'L', 0, 0, '', '', true);
$pdf->writeHTMLCell(0, 0, '', '', userdate(time()), 0, 1, 0, true, '', true);
$pdf->Ln(5);

list($toc, $titles) = portafoliomauritool_print_get_toc($chapters, $portafoliomauri, $cm);
$pdf->writeHTMLCell(0, 0, '', '', $toc, 0, 1, 0, true, '', true);

$link1 = $CFG->wwwroot . '/mod/portafoliomauri/viewportafoliomauri.php?id=' . $cm->id . '&chapterid=';
$link2 = $CFG->wwwroot . '/mod/portafoliomauri/viewportafoliomauri.php?id=' . $cm->id;
$dateformat = !empty($portafoliomauri->timeofday) ? get_string('strftimedatetime', 'langconfig') : get_string('strftimedatefullshort', 'langconfig');

foreach ($chapters as $ch) {
    if (!isset($allchapters[$ch->id])) {
        continue;
    }
    $chapter = $allchapters[$ch->id];
    if ($chapter->hidden) {
        continue;
    }
    $pdf->writeHTMLCell(0, 0, '', '', '<div class="portafoliomauri_chapter"><a name="ch' . $ch->id . '"></a>', 0, 1, 0, true, '', true);
    if (!$portafoliomauri->customtitles) {
        $pdf->writeHTMLCell(0, 0, '', '', '<p class="portafoliomauri_chapter_title">' . $titles[$ch->id] . '</p>', 0, 1, 0, true, '', true);
    }
    $content = str_replace($link1, '#ch', $chapter->content);
    $content = str_replace($link2, '#top', $content);

    $content = file_rewrite_pluginfile_urls($content, 'pluginfile.php', $context->id, 'mod_portafoliomauri', 'chapter', $ch->id);
    $content = format_text($content, $chapter->contentformat, array('noclean' => empty($chapter->userid), 'context' => $context));
    $content = pdfportafoliomauri_fix_image_links($content, $context, $portafoliomauri, $targetuserid);
    $pdf->writeHTML($content);

    $contriblist = portafoliomauri_get_user_contributions($chapter->id, $chapter->portafoliomauriid, $targetuserid);
    if ($contriblist) {
        foreach ($contriblist as $contrib) {
            if (!empty($contrib->hidden) && $targetuserid !== (int)$USER->id) {
                continue;
            }
            $contribtitle = format_string($contrib->title, true, array('context' => $context));
            $pdf->writeHTMLCell(0, 0, '', '', '<strong>' . $contribtitle . '</strong><br />', 0, 1, 0, true, '', true);
            $pdf->writeHTMLCell(0, 0, '', '', userdate($contrib->timecreated, $dateformat), 0, 1, 0, true, '', true);
            if ((int)$contrib->timecreated !== (int)$contrib->timemodified) {
                $pdf->writeHTMLCell(
                    0,
                    0,
                    '',
                    '',
                    '<i>' . get_string('lastmodified', 'mod_portafoliomauri') . userdate($contrib->timemodified, $dateformat) . '</i>',
                    0,
                    1,
                    0,
                    true,
                    '',
                    true
                );
            }
            $contribtext = file_rewrite_pluginfile_urls(
                $contrib->content,
                'pluginfile.php',
                $context->id,
                'mod_portafoliomauri',
                'contribution',
                $contrib->id
            );
            $contribtext = format_text($contribtext, $contrib->contentformat, array('context' => $context));
            $contribtext = pdfportafoliomauri_fix_image_links($contribtext, $context, $portafoliomauri, $targetuserid);
            $pdf->writeHTML($contribtext);
        }
    }
    $pdf->writeHTMLCell(0, 0, '', '', '</div>', 0, 1, 0, true, '', true);
}

\mod_portafoliomauri\event\portfolio_exported::create_for_export($portafoliomauri, $context, $targetuserid, 'pdf')->trigger();

$filename = clean_filename('portafoliomauri-' . $portafoliomauri->name . '-' . fullname($targetuser)) . '.pdf';
$pdf->Output($filename, 'I');
