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
        case PORTAFOLIOMAURI_NUM_NONE:
            $toc .= '<div class="portafoliomauri_toc_none">';
            break;
        case PORTAFOLIOMAURI_NUM_NUMBERS:
            $toc .= '<div class="portafoliomauri_toc_numbered">';
            break;
        case PORTAFOLIOMAURI_NUM_BULLETS:
            $toc .= '<div class="portafoliomauri_toc_bullets">';
            break;
        case PORTAFOLIOMAURI_NUM_INDENTED:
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
 * @param string $prefix Optional folder prefix inside the ZIP archive
 * @return string HTML snippet
 */
function portafoliomauritool_export_add_filearea_to_zip(
    zip_archive $zip,
    int $contextid,
    string $filearea,
    int $itemid,
    string $prefix = ''
): string {
    $fs = get_file_storage();
    $files = $fs->get_area_files($contextid, 'mod_portafoliomauri', $filearea, $itemid, '', false);
    $result = '';
    foreach ($files as $file) {
        $filename = $file->get_filename();
        $zip->add_file_from_string($prefix . $filearea . '/' . $filename, $file->get_content());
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
 * @param string $prefix Optional folder prefix inside the ZIP archive
 * @return string HTML snippet
 */
function portafoliomauritool_export_add_contribution(
    zip_archive $zip,
    context $context,
    stdClass $contrib,
    string $prefix = ''
): string {
    $output = '';

    $contribtitle = format_string($contrib->title, true, array('context' => $context));
    $output .= "<div class='portafoliomauri_contribution_title'>$contribtitle</div>";
    $output .= "<div class='portafoliomauri_contribution_data'>" . userdate($contrib->timemodified) . "</div>";

    $contribtext = $contrib->content;
    portafoliomauritool_export_add_filearea_to_zip($zip, $context->id, 'contribution', $contrib->id, $prefix);
    $contribtext = str_replace('@@PLUGINFILE@@', 'contribution', $contribtext);
    $output .= "<div class='portafoliomauri_contribution_content'>" .
        format_text($contribtext, $contrib->contentformat, array('context' => $context)) . "</div>";

    $output .= "<div class='portafoliomauri_contribution_attachments'>";
    $output .= portafoliomauritool_export_add_filearea_to_zip($zip, $context->id, 'attachment', $contrib->id, $prefix);
    $output .= "</div>";

    return $output;
}

/**
 * Populate a single user's portfolio files and index.html inside a ZIP archive (optionally under a subfolder prefix).
 *
 * @param zip_archive $zipfile
 * @param context $context
 * @param stdClass $course
 * @param stdClass $portafoliomauri
 * @param stdClass|cm_info $cm
 * @param stdClass $targetuser
 * @param stdClass|null $institutionalaccount
 * @param string $prefix Subfolder prefix ending with '/' (or '' for archive root)
 * @return int Latest contribution timestamp for this student (0 if none)
 */
function portafoliomauritool_export_populate_student_zip(
    zip_archive $zipfile,
    context $context,
    stdClass $course,
    stdClass $portafoliomauri,
    $cm,
    stdClass $targetuser,
    ?stdClass $institutionalaccount = null,
    string $prefix = ''
): int {
    global $CFG, $DB, $USER;

    $targetuserid = (int)$targetuser->id;
    $chapters = portafoliomauri_preload_chapters($portafoliomauri);
    $additionalchapters = portafoliomauri_preload_userchapters($portafoliomauri, $targetuserid);
    if ($additionalchapters) {
        $chapters = $chapters + $additionalchapters;
    }

    $allchapters = $DB->get_records('portafoliomauri_chapters', array('portafoliomauriid' => $portafoliomauri->id, 'userid' => 0), 'pagenum');
    $alluserchapters = $DB->get_records('portafoliomauri_chapters', array('portafoliomauriid' => $portafoliomauri->id, 'userid' => $targetuserid), 'pagenum');
    if ($alluserchapters) {
        $allchapters = $alluserchapters + $allchapters;
    }

    $output = '';
    $output .= "<div class='portafoliomauri_name'>" . format_string($portafoliomauri->name, true, array('context' => $context)) . "</div>";

    portafoliomauritool_export_add_filearea_to_zip($zipfile, $context->id, 'intro', 0, $prefix);
    $intro = str_replace('@@PLUGINFILE@@', 'intro', (string)$portafoliomauri->intro);
    $output .= "<div class='portafoliomauri_intro'>" . format_text($intro, $portafoliomauri->introformat, array('noclean' => true, 'context' => $context)) . "</div>";

    $output .= portafoliomauritool_export_get_summary($context, $course, $portafoliomauri, $targetuser, $institutionalaccount);

    list($toc, $titles) = portafoliomauritool_export_get_toc($chapters, $portafoliomauri, $cm);
    $output .= $toc;

    $link1 = $CFG->wwwroot . '/mod/portafoliomauri/viewportafoliomauri.php?id=' . $cm->id . '&chapterid=';
    $link2 = $CFG->wwwroot . '/mod/portafoliomauri/viewportafoliomauri.php?id=' . $cm->id;

    $latestts = 0;
    foreach ($chapters as $ch) {
        if (!isset($allchapters[$ch->id])) {
            continue;
        }
        $chapter = $allchapters[$ch->id];
        if ($chapter->hidden) {
            continue;
        }

        $output .= '<div class="portafoliomauri_chapter"><a name="ch' . $ch->id . '"></a>';
        if (!$portafoliomauri->customtitles) {
            $output .= '<p class="portafoliomauri_chapter_title">' . $titles[$ch->id] . '</p>';
        }
        $content = str_replace($link1, '#ch', $chapter->content);
        $content = str_replace($link2, '#top', $content);

        portafoliomauritool_export_add_filearea_to_zip($zipfile, $context->id, 'chapter', $ch->id, $prefix);
        $content = str_replace('@@PLUGINFILE@@', 'chapter', $content);
        $output .= format_text($content, $chapter->contentformat, array('noclean' => empty($chapter->userid), 'context' => $context));

        $contriblist = portafoliomauri_get_user_contributions($chapter->id, $chapter->portafoliomauriid, $targetuserid);
        if ($contriblist) {
            foreach ($contriblist as $contrib) {
                if (!empty($contrib->hidden) && $targetuserid !== (int)$USER->id) {
                    continue;
                }
                if ((int)$contrib->timemodified > $latestts) {
                    $latestts = (int)$contrib->timemodified;
                }
                $output .= portafoliomauritool_export_add_contribution($zipfile, $context, $contrib, $prefix);
            }
        }
        $output .= '</div>';
    }

    $zipfile->add_file_from_pathname($prefix . 'styles.css', __DIR__ . '/styles.css');
    $head = "<meta charset=\"utf-8\"><link rel='stylesheet' type='text/css' href='styles.css'>";
    $html = "<!DOCTYPE html><html><head>$head</head><body>$output</body></html>";
    $zipfile->add_file_from_string($prefix . 'index.html', $html);

    return $latestts;
}

/**
 * Build a consolidated ZIP archive containing all students' portfolios organized by student subfolder.
 *
 * @param stdClass|cm_info $cm
 * @param stdClass $course
 * @param stdClass $portafoliomauri
 * @param stdClass|null $institutionalaccount
 * @param int $groupid
 * @return array{0: string, 1: string, 2: int} [zippath, downloadname, studentcount]
 */
function portafoliomauritool_export_build_bulk_zip(
    $cm,
    stdClass $course,
    stdClass $portafoliomauri,
    ?stdClass $institutionalaccount = null,
    int $groupid = 0
): array {
    global $CFG, $USER;

    require_once($CFG->libdir . '/filestorage/zip_archive.php');

    $context = context_module::instance($cm->id);
    if ($groupid && groups_get_activity_groupmode($cm, $course) == SEPARATEGROUPS &&
        !has_capability('moodle/site:accessallgroups', $context) && !groups_is_member($groupid, $USER->id)) {
        throw new moodle_exception('notingroup');
    }
    $students = get_users_by_capability(
        $context,
        'mod/portafoliomauri:submitportfolio',
        'u.*',
        'u.lastname ASC, u.firstname ASC',
        '',
        '',
        $groupid,
        '',
        false,
        true
    );
    $students = array_filter($students, function($student) use ($cm, $course, $context) {
        return portafoliomauri_can_access_user($cm, $course, $context, (int)$student->id);
    });

    $workdir = make_temp_directory('mod_portafoliomauri/zipportafoliomauri');
    $filename = "bulk-{$course->id}-{$portafoliomauri->id}-g{$groupid}-{$USER->id}.zip";
    $zippath = $workdir . '/' . $filename;
    if (file_exists($zippath)) {
        @unlink($zippath);
    }

    $zipfile = new zip_archive();
    $zipfile->open($zippath);
    $zipfile->add_file_from_pathname('styles.css', __DIR__ . '/styles.css');

    $masterrows = '';
    foreach ($students as $student) {
        $studentfolder = clean_filename(fullname($student) . '_' . $student->id);
        if ($studentfolder === '' || $studentfolder === (string)$student->id) {
            $studentfolder = 'student_' . $student->id;
        }
        $prefix = $studentfolder . '/';

        $latestts = portafoliomauritool_export_populate_student_zip(
            $zipfile,
            $context,
            $course,
            $portafoliomauri,
            $cm,
            $student,
            $institutionalaccount,
            $prefix
        );

        $statusstr = $latestts ? userdate($latestts) : get_string('notstarted', 'mod_portafoliomauri');
        $masterrows .= '<tr><td>' . s(fullname($student)) . '</td><td>' . s((string)($student->email ?? '')) . '</td>' .
            '<td>' . s($statusstr) . '</td>' .
            '<td><a href="' . s($prefix) . 'index.html">' . s(get_string('view')) . '</a></td></tr>';
    }

    $summary = portafoliomauritool_export_get_summary($context, $course, $portafoliomauri, $USER, $institutionalaccount);
    $table = '<h2>' . s(get_string('studentportafoliomauri', 'mod_portafoliomauri')) . ' (' . count($students) . ')</h2>';
    if ($masterrows !== '') {
        $table .= '<table class="portafoliomauri_summary"><thead><tr>' .
            '<th>' . s(get_string('fullnameuser')) . '</th>' .
            '<th>' . s(get_string('email')) . '</th>' .
            '<th>' . s(get_string('lastupdated', 'mod_portafoliomauri')) . '</th>' .
            '<th>' . s(get_string('viewportafoliomauri', 'mod_portafoliomauri')) . '</th>' .
            '</tr></thead><tbody>' . $masterrows . '</tbody></table>';
    } else {
        $table .= '<p>' . s(get_string('nosubmisson', 'mod_portafoliomauri')) . '</p>';
    }

    $head = "<meta charset=\"utf-8\"><link rel='stylesheet' type='text/css' href='styles.css'>";
    $masterhtml = "<!DOCTYPE html><html><head>$head</head><body>" .
        "<div class='portafoliomauri_name'>" . format_string($portafoliomauri->name, true, array('context' => $context)) . "</div>" .
        $summary . $table . "</body></html>";
    $zipfile->add_file_from_string('index.html', $masterhtml);
    $zipfile->close();

    $downloadname = clean_filename('Portfolio-' . format_string($portafoliomauri->name, true, array('context' => $context)) . '-All-Students') . '.zip';
    return array($zippath, $downloadname, count($students));
}
