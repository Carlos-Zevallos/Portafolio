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
 * portafoliomauri export zip helper library
 *
 * @package    portafoliomauritool_export
 * @copyright  2015 Synergy Learning
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @author     Phil Lello <phil@dunlop-lello.uk>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/portafoliomauri/locallib.php');

/**
 * Generate summary information for a portfolio.
 *
 * @param context $context
 * @param stdClass $course
 * @param stdClass $portafoliomauri
 * @param stdClass|null $user
 * @return string HTML
 */
function portafoliomauritool_export_get_summary(
    context $context,
    stdClass $course,
    stdClass $portafoliomauri,
    ?stdClass $user = null,
    ?stdClass $institutionalaccount = null
): string {
    global $CFG, $SITE, $USER;

    if ($user === null) {
        $user = $USER;
    }

    $site = '<a href="' . $CFG->wwwroot . '">' . format_string($SITE->fullname, true, array('context' => $context)) . '</a>';

    $output = '<table class="portafoliomauri_summary">';
    $output .= '<tr><td class="fieldname">' . get_string('site') . '</td><td class="value">' . $site . '</td></tr>';
    $output .= '<tr><td class="fieldname">' . get_string('course') . '</td><td class="value">' .
        format_string($course->fullname, true, array('context' => $context)) . '</td></tr>';
    $output .= '<tr><td class="fieldname">' . get_string('modulename', 'mod_portafoliomauri') . '</td><td class="value">' .
        format_string($portafoliomauri->name, true, array('context' => $context)) . '</td></tr>';
    $output .= '<tr><td class="fieldname">' . get_string('fullnameuser') . '</td><td class="value">' .
        s(fullname($user)) . '</td></tr>';
    $output .= '<tr><td class="fieldname">' . get_string('exportedby', 'portafoliomauritool_export') . '</td><td class="value">' .
        s(fullname($USER)) . '</td></tr>';
    if ($institutionalaccount) {
        $instinfo = s($institutionalaccount->accountemail);
        if (!empty($institutionalaccount->institution)) {
            $instinfo .= ' (' . s($institutionalaccount->institution) . ')';
        }
        $output .= '<tr><td class="fieldname">' . get_string('institutionalemail', 'mod_portafoliomauri') .
            '</td><td class="value">' . $instinfo . '</td></tr>';
    }
    $output .= '<tr><td class="fieldname">' . get_string('exportdate', 'portafoliomauritool_export') . '</td><td class="value">' .
        userdate(time()) . '</td></tr>';
    $output .= '</table>';
    return $output;
}

/**
 * Generate toc structure and titles.
 *
 * @param array $chapters
 * @param stdClass $portafoliomauri
 * @param stdClass|cm_info $cm
 * @return array
 */
function portafoliomauritool_export_get_toc(array $chapters, stdClass $portafoliomauri, $cm): array {
    $first = true;
    $titles = array();
    $context = context_module::instance($cm->id);
    $toc = '';

    switch ($portafoliomauri->numbering) {
        case PORTFOLIO_NUM_NONE:
            $toc .= '<div class="portafoliomauri_toc_none">';
            break;
        case PORTFOLIO_NUM_NUMBERS:
            $toc .= '<div class="portafoliomauri_toc_numbered">';
            break;
        case PORTFOLIO_NUM_BULLETS:
            $toc .= '<div class="portafoliomauri_toc_bullets">';
            break;
        case PORTFOLIO_NUM_INDENTED:
        default:
            $toc .= '<div class="portafoliomauri_toc_indented">';
            break;
    }

    $toc .= '<a name="toc"></a>';

    if ($portafoliomauri->customtitles) {
        $toc .= '<h1>' . get_string('toc', 'mod_portafoliomauri') . '</h1>';
    } else {
        $toc .= '<p class="portafoliomauri_chapter_title">' . get_string('toc', 'mod_portafoliomauri') . '</p>';
    }
    $toc .= '<ul>';
    foreach ($chapters as $ch) {
        if (!$ch->hidden) {
            $title = portafoliomauri_get_chapter_title($ch->id, $chapters, $portafoliomauri, $context);
            if (!$ch->subchapter) {
                $toc .= $first ? '<li>' : '</ul></li><li>';
            } else {
                $toc .= $first ? '<li><ul><li>' : '<li>';
            }
            $titles[$ch->id] = $title;
            $toc .= '<a title="' . s($title) . '" href="#ch' . $ch->id . '">' . $title . '</a>';
            $toc .= (!$ch->subchapter) ? '<ul>' : '</li>';
            $first = false;
        }
    }
    $toc .= '</ul></li></ul>';
    $toc .= '</div>';
    $toc = str_replace('<ul></ul>', '', $toc);

    return array($toc, $titles);
}

/**
 * Add the contents of a mod_portafoliomauri filearea to a zip.
 *
 * @param zip_archive $zip
 * @param int $contextid
 * @param string $filearea
 * @param int $itemid
 * @return string HTML snippet
 */
function portafoliomauritool_export_add_filearea_to_zip(zip_archive $zip, int $contextid, string $filearea, int $itemid): string {
    $fs = get_file_storage();
    $files = $fs->get_area_files($contextid, 'mod_portafoliomauri', $filearea, $itemid, '', false);
    $result = '';
    foreach ($files as $file) {
        $filename = $file->get_filename();
        $zip->add_file_from_string($filearea . '/' . $filename, $file->get_content());
        $result .= "<li class='file'><a href='$filearea/" . s($filename) . "'>" . s($filename) . "</a></li>";
    }
    if ($result) {
        $result = '<p>' . get_string('attachment', 'mod_portafoliomauri') . '</p><ul class="file-list">' . $result . '</ul>';
    }
    return $result;
}

/**
 * Generate HTML for a contribution and export its files.
 *
 * @param zip_archive $zip
 * @param context $context
 * @param stdClass $contrib
 * @return string HTML snippet
 */
function portafoliomauritool_export_add_contribution(zip_archive $zip, context $context, stdClass $contrib): string {
    $output = '';

    $contribtitle = format_string($contrib->title, true, array('context' => $context));
    $output .= "<div class='portafoliomauri_contribution_title'>$contribtitle</div>";
    $output .= "<div class='portafoliomauri_contribution_data'>" . userdate($contrib->timemodified) . "</div>";

    $contribtext = $contrib->content;
    portafoliomauritool_export_add_filearea_to_zip($zip, $context->id, 'contribution', $contrib->id);
    $contribtext = str_replace('@@PLUGINFILE@@', 'contribution', $contribtext);
    $output .= "<div class='portafoliomauri_contribution_content'>" .
        format_text($contribtext, $contrib->contentformat, array('noclean' => true, 'context' => $context)) . "</div>";

    $output .= "<div class='portafoliomauri_contribution_attachments'>";
    $output .= portafoliomauritool_export_add_filearea_to_zip($zip, $context->id, 'attachment', $contrib->id);
    $output .= "</div>";

    return $output;
}
