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
 * portafoliomauri module local lib functions
 *
 * @package    mod_portafoliomauri
 * @copyright  2012 Synergy Learning / Manolescu Dorel based on book module
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once(__DIR__ . '/lib.php');
require_once($CFG->libdir . '/filelib.php');

define('PORTAFOLIOMAURI_NUM_NONE', '0');
define('PORTAFOLIOMAURI_NUM_NUMBERS', '1');
define('PORTAFOLIOMAURI_NUM_BULLETS', '2');
define('PORTAFOLIOMAURI_NUM_INDENTED', '3');

/**
 * Preload portafoliomauri chapters and fix toc structure if necessary.
 *
 * Returns array of chapters with standard 'pagenum', 'id, pagenum, subchapter, title, hidden'
 * and extra 'parent, number, subchapters, prev, next'.
 * Please note the content/text of chapters is not included.
 *
 * @param  stdClass $portafoliomauri
 * @return array of id=>chapter
 */
function portafoliomauri_preload_chapters(stdClass $portafoliomauri): array {
    global $DB;
    $chapters = $DB->get_records(
        'portafoliomauri_chapters',
        array('portafoliomauriid' => $portafoliomauri->id, 'userid' => 0),
        'pagenum',
        'id, pagenum, subchapter, title, hidden, userid'
    );
    if (!$chapters) {
        return array();
    }

    $prev = null;
    $prevsub = null;

    $first = true;
    $hidesub = true;
    $parent = null;
    $pagenum = 0; // Chapter sort.
    $i = 0; // Main chapter num.
    $j = 0; // Subchapter num.
    foreach ($chapters as $id => $ch) {
        $oldch = clone($ch);
        $pagenum++;
        $ch->pagenum = $pagenum;
        if ($first) {
            // Portafoliomauri cannot start with a subchapter.
            $ch->subchapter = 0;
            $first = false;
        }
        if (!$ch->subchapter) {
            $ch->prev = $prev;
            $ch->next = null;
            if ($prev) {
                $chapters[$prev]->next = $ch->id;
            }
            $prev = $ch->id;
            if ($ch->hidden) {
                if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                    $ch->number = 'x';
                } else {
                    $ch->number = null;
                }
            } else {
                $i++;
                $ch->number = $i;
            }
            $j = 0;
            $prevsub = null;
            $hidesub = $ch->hidden;
            $parent = $ch->id;
            $ch->parent = null;
            $ch->subchapters = array();
        } else {
            $ch->prev = $prevsub;
            $ch->next = null;
            if ($prevsub) {
                $chapters[$prevsub]->next = $ch->id;
            }
            $prevsub = $ch->id;
            $ch->parent = $parent;
            $ch->subchapters = null;
            if ($parent !== null && isset($chapters[$parent])) {
                $chapters[$parent]->subchapters[$ch->id] = $ch->id;
            }
            if ($hidesub) {
                // All subchapters in hidden chapter must be hidden too.
                $ch->hidden = 1;
            }
            if ($ch->hidden) {
                if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                    $ch->number = 'x';
                } else {
                    $ch->number = null;
                }
            } else {
                $j++;
                $ch->number = $j;
            }
        }
        if ($oldch->subchapter != $ch->subchapter || $oldch->pagenum != $ch->pagenum || $oldch->hidden != $ch->hidden) {
            $DB->update_record('portafoliomauri_chapters', $ch);
        }
        $chapters[$id] = $ch;
    }

    return $chapters;
}

/**
 * Preload portafoliomauri user chapters and fix toc structure if necessary.
 *
 * Returns array of chapters with standard 'pagenum', 'id, pagenum, subchapter, title, hidden'
 * and extra 'parent, number, subchapters, prev, next'.
 *
 * @param  stdClass $portafoliomauri
 * @param int|null $userid (optional) defaults to current user
 * @return array of id=>chapter
 */
function portafoliomauri_preload_userchapters(stdClass $portafoliomauri, ?int $userid = null): array {
    global $DB, $USER;
    if (!$userid) {
        $userid = $USER->id;
    }
    $chapters = $DB->get_records(
        'portafoliomauri_chapters',
        array('portafoliomauriid' => $portafoliomauri->id, 'userid' => $userid),
        'pagenum',
        'id, pagenum, subchapter, title, hidden, userid'
    );
    if (!$chapters) {
        return array();
    }

    $lastpage = portafoliomauri_get_last_chapter($portafoliomauri->id);
    $lastpagenum = $lastpage ? (int)$lastpage->pagenum : 0;

    $prev = null;
    $prevsub = null;

    $first = true;
    $hidesub = true;
    $parent = null;
    $pagenum = $lastpagenum; // Chapter sort.
    $i = $lastpagenum; // Main chapter num.
    $j = 0; // Subchapter num.
    foreach ($chapters as $id => $ch) {
        $oldch = clone($ch);
        $pagenum++;
        $ch->pagenum = $pagenum;
        if ($first) {
            $ch->subchapter = 0;
            $first = false;
        }
        if (!$ch->subchapter) {
            $ch->prev = $prev;
            $ch->next = null;
            if ($prev) {
                $chapters[$prev]->next = $ch->id;
            }
            $prev = $ch->id;
            if ($ch->hidden) {
                if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                    $ch->number = 'x';
                } else {
                    $ch->number = null;
                }
            } else {
                $i++;
                $ch->number = $i;
            }
            $j = 0;
            $prevsub = null;
            $hidesub = $ch->hidden;
            $parent = $ch->id;
            $ch->parent = null;
            $ch->subchapters = array();
        } else {
            $ch->prev = $prevsub;
            $ch->next = null;
            if ($prevsub) {
                $chapters[$prevsub]->next = $ch->id;
            }
            $prevsub = $ch->id;
            $ch->parent = $parent;
            $ch->subchapters = null;
            if ($parent !== null && isset($chapters[$parent])) {
                $chapters[$parent]->subchapters[$ch->id] = $ch->id;
            }
            if ($hidesub) {
                $ch->hidden = 1;
            }
            if ($ch->hidden) {
                if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                    $ch->number = 'x';
                } else {
                    $ch->number = null;
                }
            } else {
                $j++;
                $ch->number = $j;
            }
        }
        if ($oldch->subchapter != $ch->subchapter || $oldch->pagenum != $ch->pagenum || $oldch->hidden != $ch->hidden) {
            $DB->update_record('portafoliomauri_chapters', $ch);
        }
        $chapters[$id] = $ch;
    }

    return $chapters;
}

/**
 * Get formatted chapter title including optional numbering.
 *
 * @param int $chid
 * @param array $chapters
 * @param stdClass $portafoliomauri
 * @param context $context
 * @return string
 */
function portafoliomauri_get_chapter_title(int $chid, array $chapters, stdClass $portafoliomauri, context $context): string {
    if (!isset($chapters[$chid])) {
        return '';
    }
    $ch = $chapters[$chid];

    $title = trim(format_string($ch->title, true, array('context' => $context)));
    $numbers = array();
    if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
        if (!empty($ch->parent) && !empty($chapters[$ch->parent]->number)) {
            $numbers[] = $chapters[$ch->parent]->number;
        }
        if (!empty($ch->number)) {
            $numbers[] = $ch->number;
        }
    }

    if ($numbers) {
        $title = implode('.', $numbers) . ' ' . $title;
    }

    return $title;
}

/**
 * General logging to table
 * @param string $str1
 * @param string $str2
 * @param int $level
 * @return void
 */
function portafoliomauri_log(string $str1, string $str2, int $level = 0): void {
    switch ($level) {
        case 1:
            echo '<tr><td><span class="dimmed_text">' . $str1 . '</span></td><td><span class="dimmed_text">' . $str2 . '</span></td></tr>';
            break;
        case 2:
            echo '<tr><td><span style="color: rgb(255, 0, 0);">' . $str1 . '</span></td><td><span style="color: rgb(255, 0, 0);">' .
                $str2 . '</span></td></tr>';
            break;
        default:
            echo '<tr><td>' . $str1 . '</td><td>' . $str2 . '</td></tr>';
            break;
    }
}

/**
 * Add TOC fake block to the page.
 *
 * @param array $chapters
 * @param stdClass $chapter
 * @param stdClass $portafoliomauri
 * @param stdClass|cm_info $cm
 * @param bool|int $edit
 * @param bool|int $useredit
 * @return void
 */
function portafoliomauri_add_fake_block(array $chapters, stdClass $chapter, stdClass $portafoliomauri, $cm, $edit, $useredit): void {
    global $OUTPUT, $PAGE, $USER, $COURSE;

    $context = context_module::instance($cm->id);
    $coursecontext = $context->get_course_context();
    $allowreport = has_capability('report/outline:view', $coursecontext);

    if (portafoliomauri_get_collaborative_status($portafoliomauri) && !$edit) {
        $toc = portafoliomauri_get_usertoc($chapters, $chapter, $portafoliomauri, $cm, $edit, $USER->id, $useredit);
    } else {
        $toc = portafoliomauri_get_toc($chapters, $chapter, $portafoliomauri, $cm, $edit);
    }

    if ($edit) {
        $toc .= '<div class="portafoliomauri_faq">';
        $toc .= $OUTPUT->help_icon('faq', 'mod_portafoliomauri', get_string('faq', 'mod_portafoliomauri'));
        $toc .= '</div>';
    }

    $bc = new block_contents();
    $bc->title = get_string('toc', 'mod_portafoliomauri');
    $bc->attributes['class'] = 'block';
    $bc->content = $toc;
    if ($allowreport && !empty($portafoliomauri->myactivitylink)) {
        $reportlink = new moodle_url(
            '/report/outline/user.php',
            array('id' => $USER->id, 'course' => $COURSE->id, 'mode' => 'outline')
        );
        $bc->content .= $OUTPUT->single_button($reportlink, get_string('courseoverview', 'mod_portafoliomauri'), 'get');
    }

    $PAGE->blocks->show_only_fake_blocks(true);
    $regions = $PAGE->blocks->get_regions();
    $firstregion = reset($regions);
    $PAGE->blocks->add_fake_block($bc, $firstregion);

    if (!$edit) {
        $PAGE->requires->js_call_amd('mod_portafoliomauri/toc', 'init');
    }
}

/**
 * Add student TOC fake block for teacher review view.
 *
 * @param array $chapters
 * @param stdClass $chapter
 * @param stdClass $portafoliomauri
 * @param stdClass|cm_info $cm
 * @param bool|int $edit
 * @param int $userid
 * @return void
 */
function portafoliomauri_add_fakeuser_block(array $chapters, stdClass $chapter, stdClass $portafoliomauri, $cm, $edit, int $userid): void {
    global $OUTPUT, $PAGE;

    if (!$edit) {
        $toc = portafoliomauri_get_userviewtoc($chapters, $chapter, $portafoliomauri, $cm, $edit, $userid);
    } else {
        $toc = portafoliomauri_get_toc($chapters, $chapter, $portafoliomauri, $cm, $edit);
    }

    if ($edit) {
        $toc .= '<div class="portafoliomauri_faq">';
        $toc .= $OUTPUT->help_icon('faq', 'mod_portafoliomauri', get_string('faq', 'mod_portafoliomauri'));
        $toc .= '</div>';
    }

    $bc = new block_contents();
    $bc->title = get_string('usertoc', 'mod_portafoliomauri');
    $bc->attributes['class'] = 'block';
    $bc->content = $toc;

    $PAGE->blocks->show_only_fake_blocks(true);
    $regions = $PAGE->blocks->get_regions();
    $firstregion = reset($regions);
    $PAGE->blocks->add_fake_block($bc, $firstregion);

    if (!$edit) {
        $PAGE->requires->js_call_amd('mod_portafoliomauri/toc', 'init');
    }
}

/**
 * Return opening TOC container div based on numbering style.
 *
 * @param stdClass $portafoliomauri
 * @return string
 */
function portafoliomauri_toc_wrapper_start(stdClass $portafoliomauri): string {
    $tocid = ' id="portafoliomauri-toc" ';
    switch ($portafoliomauri->numbering) {
        case PORTAFOLIOMAURI_NUM_NONE:
            return '<div class="portafoliomauri_toc_none"' . $tocid . '>';
        case PORTAFOLIOMAURI_NUM_NUMBERS:
            return '<div class="portafoliomauri_toc_numbered"' . $tocid . '>';
        case PORTAFOLIOMAURI_NUM_BULLETS:
            return '<div class="portafoliomauri_toc_bullets"' . $tocid . '>';
        case PORTAFOLIOMAURI_NUM_INDENTED:
        default:
            return '<div class="portafoliomauri_toc_indented"' . $tocid . '>';
    }
}

/**
 * Generate toc structure
 *
 * @param array $chapters
 * @param stdClass $chapter
 * @param stdClass $portafoliomauri
 * @param stdClass|cm_info $cm
 * @param bool|int $edit
 * @return string
 */
function portafoliomauri_get_toc(array $chapters, stdClass $chapter, stdClass $portafoliomauri, $cm, $edit): string {
    global $USER, $OUTPUT;

    $toc = portafoliomauri_toc_wrapper_start($portafoliomauri);
    $nch = 0;
    $ns = 0;
    $first = 1;
    $context = context_module::instance($cm->id);

    if ($edit) {
        $toc .= '<ul>';
        $i = 0;
        $total = count($chapters);
        foreach ($chapters as $ch) {
            $i++;
            $title = trim(format_string($ch->title, true, array('context' => $context)));
            if (!$ch->subchapter) {
                $toc .= ($first) ? '<li>' : '</ul></li><li>';
                if (!$ch->hidden) {
                    $nch++;
                    $ns = 0;
                    if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                        $title = "$nch $title";
                    }
                } else {
                    if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                        $title = "x $title";
                    }
                    $title = '<span class="dimmed_text">' . $title . '</span>';
                }
            } else {
                $toc .= ($first) ? '<li><ul><li>' : '<li>';
                if (!$ch->hidden) {
                    $ns++;
                    if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                        $title = "$nch.$ns $title";
                    }
                } else {
                    if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                        $title = "x.x $title";
                    }
                    $title = '<span class="dimmed_text">' . $title . '</span>';
                }
            }

            $toc .= '<div class="portafoliomauri-toc-row">';
            $toc .= '<span class="portafoliomauri-toc-title">';
            if ($ch->id == $chapter->id) {
                $toc .= '<strong>' . $title . '</strong>';
            } else {
                $toc .= '<a title="' . s($title) . '" href="viewportafoliomauri.php?id=' . $cm->id . '&amp;chapterid=' . $ch->id . '">' .
                    $title . '</a>';
            }
            $toc .= '</span>';
            $toc .= '<span class="portafoliomauri-toc-actions">';
            if ($i != 1) {
                $toc .= '<a class="portafoliomauri-toc-btn" title="' . get_string('up') . '" href="move.php?id=' . $cm->id . '&amp;chapterid=' . $ch->id .
                    '&amp;up=1&amp;sesskey=' . $USER->sesskey . '">' .
                    $OUTPUT->pix_icon('t/up', get_string('up'), 'moodle', array('class' => 'iconsmall portafoliomauri-toc-icon')) . '</a>';
            }
            if ($i != $total) {
                $toc .= '<a class="portafoliomauri-toc-btn" title="' . get_string('down') . '" href="move.php?id=' . $cm->id . '&amp;chapterid=' . $ch->id .
                    '&amp;up=0&amp;sesskey=' . $USER->sesskey . '">' .
                    $OUTPUT->pix_icon('t/down', get_string('down'), 'moodle', array('class' => 'iconsmall portafoliomauri-toc-icon')) . '</a>';
            }
            $toc .= '<a class="portafoliomauri-toc-btn" title="' . get_string('edit') . '" href="edit.php?cmid=' . $cm->id . '&amp;id=' . $ch->id . '">' .
                $OUTPUT->pix_icon('t/edit', get_string('edit'), 'moodle', array('class' => 'iconsmall portafoliomauri-toc-icon')) . '</a>';
            $toc .= '<a class="portafoliomauri-toc-btn" title="' . get_string('delete') . '" href="delete.php?id=' . $cm->id . '&amp;chapterid=' . $ch->id .
                '&amp;sesskey=' . $USER->sesskey . '">' .
                $OUTPUT->pix_icon('t/delete', get_string('delete'), 'moodle', array('class' => 'iconsmall portafoliomauri-toc-icon')) . '</a>';
            if ($ch->hidden) {
                $toc .= '<a class="portafoliomauri-toc-btn" title="' . get_string('show') . '" href="show.php?id=' . $cm->id . '&amp;chapterid=' . $ch->id .
                    '&amp;sesskey=' . $USER->sesskey . '">' .
                    $OUTPUT->pix_icon('t/show', get_string('show'), 'moodle', array('class' => 'iconsmall portafoliomauri-toc-icon')) . '</a>';
            } else {
                $toc .= '<a class="portafoliomauri-toc-btn" title="' . get_string('hide') . '" href="show.php?id=' . $cm->id . '&amp;chapterid=' . $ch->id .
                    '&amp;sesskey=' . $USER->sesskey . '">' .
                    $OUTPUT->pix_icon('t/hide', get_string('hide'), 'moodle', array('class' => 'iconsmall portafoliomauri-toc-icon')) . '</a>';
            }
            $toc .= '<a class="portafoliomauri-toc-btn" title="' . get_string('addafter', 'mod_portafoliomauri') . '" href="edit.php?cmid=' . $cm->id .
                '&amp;pagenum=' . $ch->pagenum . '&amp;subchapter=' . $ch->subchapter . '">' .
                $OUTPUT->pix_icon('t/add', get_string('addafter', 'mod_portafoliomauri'), 'moodle', array('class' => 'iconsmall portafoliomauri-toc-icon')) . '</a>';
            $toc .= '</span>';
            $toc .= '</div>';
            $toc .= (!$ch->subchapter) ? '<ul>' : '</li>';
            $first = 0;
        }
        $toc .= '</ul></li></ul>';
    } else {
        $toc .= '<ul>';
        $currentch = 0;
        $opench = 0;
        foreach ($chapters as $ch) {
            if (!$currentch || !$ch->subchapter) {
                $currentch = $ch->id;
            }
            if ($ch->id == $chapter->id) {
                $opench = $currentch;
                break;
            }
        }
        foreach ($chapters as $ch) {
            $title = trim(format_string($ch->title, true, array('context' => $context)));
            if (!$ch->hidden) {
                if (!$ch->subchapter) {
                    $nch++;
                    $ns = 0;
                    $li = '<li>';
                    if ($ch->id == $opench || empty($portafoliomauri->collapsesubchapters)) {
                        $li = '<li class="expanded">';
                    }
                    $toc .= ($first) ? $li : '</ul></li>' . $li;
                    if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                        $title = "$nch $title";
                    }
                } else {
                    $ns++;
                    $toc .= ($first) ? '<li><ul><li>' : '<li>';
                    if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                        $title = "$nch.$ns $title";
                    }
                }
                if ($ch->id == $chapter->id) {
                    $toc .= '<strong>' . $title . '</strong>';
                } else {
                    $toc .= '<a title="' . s($title) . '" href="viewportafoliomauri.php?id=' . $cm->id . '&amp;chapterid=' . $ch->id . '">' .
                        $title . '</a>';
                }
                $toc .= (!$ch->subchapter) ? '<ul>' : '</li>';
                $first = 0;
            }
        }
        $toc .= '</ul></li></ul>';
    }

    $toc .= '</div>';
    $toc = str_replace('<ul></ul>', '', $toc);

    return $toc;
}

/**
 * Generate user toc structure.
 *
 * @param array $chapters
 * @param stdClass $chapter
 * @param stdClass $portafoliomauri
 * @param stdClass|cm_info $cm
 * @param bool|int $edit
 * @param int $userid
 * @param bool|int $useredit
 * @return string
 */
function portafoliomauri_get_usertoc(array $chapters, stdClass $chapter, stdClass $portafoliomauri, $cm, $edit, int $userid, $useredit): string {
    global $USER, $OUTPUT;

    $toc = portafoliomauri_toc_wrapper_start($portafoliomauri);
    $nch = 0;
    $ns = 0;
    $first = 1;
    $context = context_module::instance($cm->id);
    $allowuser = portafoliomauri_get_collaborative_status($portafoliomauri);

    if ($allowuser && $useredit) {
        $toc .= '<ul>';
        $i = 0;
        $total = count($chapters);
        $currentch = 0;
        $opench = 0;
        foreach ($chapters as $ch) {
            if (!$currentch || !$ch->subchapter) {
                $currentch = $ch->id;
            }
            if ($ch->id == $chapter->id) {
                $opench = $currentch;
                break;
            }
        }

        foreach ($chapters as $ch) {
            $i++;
            $title = trim(format_string($ch->title, true, array('context' => $context)));
            if (!$ch->subchapter) {
                $li = ($ch->id == $opench || empty($portafoliomauri->collapsesubchapters)) ? '<li class="expanded">' : '<li>';
                $toc .= ($first) ? $li : '</ul></li>' . $li;
                if (!$ch->hidden) {
                    $nch++;
                    $ns = 0;
                    if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                        $title = "$nch $title";
                    }
                } else {
                    if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                        $title = "x $title";
                    }
                    $title = '<span class="dimmed_text">' . $title . '</span>';
                }
            } else {
                $toc .= ($first) ? '<li><ul><li>' : '<li>';
                if (!$ch->hidden) {
                    $ns++;
                    if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                        $title = "$nch.$ns $title";
                    }
                } else {
                    if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                        $title = "x.x $title";
                    }
                    $title = '<span class="dimmed_text">' . $title . '</span>';
                }
            }

            $toc .= '<div class="portafoliomauri-toc-row">';
            $toc .= '<span class="portafoliomauri-toc-title">';
            if ($ch->id == $chapter->id) {
                $toc .= '<strong>' . $title . '</strong>';
            } else {
                $toc .= '<a title="' . s($title) . '" href="viewportafoliomauri.php?id=' . $cm->id . '&amp;chapterid=' . $ch->id .
                    '&amp;useredit=1">' . $title . '</a>';
            }
            $toc .= '</span>';
            $toc .= '<span class="portafoliomauri-toc-actions">';
            if (portafoliomauri_check_user_chapter($ch, $userid)) {
                if ($i != 1) {
                    if (!portafoliomauri_get_first_userchapter($portafoliomauri->id, $ch->id, $userid)) {
                        $toc .= '<a class="portafoliomauri-toc-btn" title="' . get_string('up') . '" href="moveuserchapter.php?id=' . $cm->id .
                            '&amp;chapterid=' . $ch->id . '&amp;up=1&amp;sesskey=' . $USER->sesskey . '">' .
                            $OUTPUT->pix_icon('t/up', get_string('up'), 'moodle', array('class' => 'iconsmall portafoliomauri-toc-icon')) . '</a>';
                    }
                }
                if ($i != $total) {
                    $toc .= '<a class="portafoliomauri-toc-btn" title="' . get_string('down') . '" href="moveuserchapter.php?id=' . $cm->id .
                        '&amp;chapterid=' . $ch->id . '&amp;up=0&amp;sesskey=' . $USER->sesskey . '">' .
                        $OUTPUT->pix_icon('t/down', get_string('down'), 'moodle', array('class' => 'iconsmall portafoliomauri-toc-icon')) . '</a>';
                }
                $toc .= '<a class="portafoliomauri-toc-btn" title="' . get_string('edit') . '" href="editstudent.php?cmid=' . $cm->id . '&amp;id=' . $ch->id . '">' .
                    $OUTPUT->pix_icon('t/edit', get_string('edit'), 'moodle', array('class' => 'iconsmall portafoliomauri-toc-icon')) . '</a>';
                $toc .= '<a class="portafoliomauri-toc-btn" title="' . get_string('delete') . '" href="deleteuserchapter.php?id=' . $cm->id . '&amp;chapterid=' . $ch->id .
                    '&amp;sesskey=' . $USER->sesskey . '">' .
                    $OUTPUT->pix_icon('t/delete', get_string('delete'), 'moodle', array('class' => 'iconsmall portafoliomauri-toc-icon')) . '</a>';
            }

            if (portafoliomauri_check_user_chapter($ch, $userid) ||
                portafoliomauri_get_last_chapter($portafoliomauri->id, $ch->id)) {
                $toc .= '<a class="portafoliomauri-toc-btn" title="' . get_string('addafter', 'mod_portafoliomauri') . '" href="editstudent.php?cmid=' . $cm->id .
                    '&amp;pagenum=' . $ch->pagenum . '&amp;subchapter=' . $ch->subchapter . '">' .
                    $OUTPUT->pix_icon('t/add', get_string('addafter', 'mod_portafoliomauri'), 'moodle', array('class' => 'iconsmall portafoliomauri-toc-icon')) . '</a>';
            }
            $toc .= '</span>';
            $toc .= '</div>';
            $toc .= (!$ch->subchapter) ? '<ul>' : '</li>';
            $first = 0;
        }
        $toc .= '</ul></li></ul>';
    } else {
        $toc .= '<ul>';
        $currentch = 0;
        $opench = 0;
        foreach ($chapters as $ch) {
            if (!$currentch || !$ch->subchapter) {
                $currentch = $ch->id;
            }
            if ($ch->id == $chapter->id) {
                $opench = $currentch;
                break;
            }
        }
        foreach ($chapters as $ch) {
            $title = trim(format_string($ch->title, true, array('context' => $context)));
            if (!$ch->hidden) {
                if (!$ch->subchapter) {
                    $nch++;
                    $ns = 0;
                    $li = ($ch->id == $opench || empty($portafoliomauri->collapsesubchapters)) ? '<li class="expanded">' : '<li>';
                    $toc .= ($first) ? $li : '</ul></li>' . $li;
                    if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                        $title = "$nch $title";
                    }
                } else {
                    $ns++;
                    $toc .= ($first) ? '<li><ul><li>' : '<li>';
                    if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                        $title = "$nch.$ns $title";
                    }
                }
                if ($ch->id == $chapter->id) {
                    $toc .= '<strong>' . $title . '</strong>';
                } else {
                    $toc .= '<a title="' . s($title) . '" href="viewportafoliomauri.php?id=' . $cm->id . '&amp;chapterid=' . $ch->id . '">' .
                        $title . '</a>';
                }
                $toc .= (!$ch->subchapter) ? '<ul>' : '</li>';
                $first = 0;
            }
        }
        $toc .= '</ul></li></ul>';
    }

    $toc .= '</div>';
    $toc = str_replace('<ul></ul>', '', $toc);

    return $toc;
}

/**
 * Generate student TOC for teacher review view.
 *
 * @param array $chapters
 * @param stdClass $chapter
 * @param stdClass $portafoliomauri
 * @param stdClass|cm_info $cm
 * @param bool|int $edit
 * @param int $userid
 * @return string
 */
function portafoliomauri_get_userviewtoc(array $chapters, stdClass $chapter, stdClass $portafoliomauri, $cm, $edit, int $userid): string {
    $toc = portafoliomauri_toc_wrapper_start($portafoliomauri);
    $nch = 0;
    $ns = 0;
    $first = 1;
    $context = context_module::instance($cm->id);

    $toc .= '<ul>';
    $currentch = 0;
    $opench = 0;
    foreach ($chapters as $ch) {
        if (!$currentch || !$ch->subchapter) {
            $currentch = $ch->id;
        }
        if ($ch->id == $chapter->id) {
            $opench = $currentch;
            break;
        }
    }

    foreach ($chapters as $ch) {
        $title = trim(format_string($ch->title, true, array('context' => $context)));
        if (!$ch->subchapter) {
            if (!$ch->hidden) {
                $nch++;
                $ns = 0;
                $li = ($ch->id == $opench || empty($portafoliomauri->collapsesubchapters)) ? '<li class="expanded">' : '<li>';
                $toc .= ($first) ? $li : '</ul></li>' . $li;
                if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                    $title = "$nch $title";
                }
            } else {
                $li = ($ch->id == $opench || empty($portafoliomauri->collapsesubchapters)) ? '<li class="expanded">' : '<li>';
                $toc .= ($first) ? $li : '</ul></li>' . $li;
                if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                    $title = "x $title";
                }
                $title = '<span class="dimmed_text">' . $title . '</span>';
            }
        } else {
            $toc .= ($first) ? '<li><ul><li>' : '<li>';
            if (!$ch->hidden) {
                $ns++;
                if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                    $title = "$nch.$ns $title";
                }
            } else {
                if ($portafoliomauri->numbering == PORTAFOLIOMAURI_NUM_NUMBERS) {
                    $title = "x.x $title";
                }
                $title = '<span class="dimmed_text">' . $title . '</span>';
            }
        }

        if ($ch->id == $chapter->id) {
            $toc .= '<strong>' . $title . '</strong>';
        } else {
            $toc .= '<a title="' . s($title) . '" href="viewcontribute.php?id=' . $cm->id . '&amp;chapterid=' . $ch->id .
                '&amp;userid=' . $userid . '">' . $title . '</a>';
        }
        $toc .= '&nbsp;&nbsp;';
        $toc .= (!$ch->subchapter) ? '<ul>' : '</li>';
        $first = 0;
    }
    $toc .= '</ul></li></ul>';
    $toc .= '</div>';
    $toc = str_replace('<ul></ul>', '', $toc);

    return $toc;
}

/**
 * Check if the activity allows participants to add their own chapters.
 *
 * @param stdClass $portafoliomauri
 * @return bool
 */
function portafoliomauri_get_collaborative_status(stdClass $portafoliomauri): bool {
    return !empty($portafoliomauri->participantadd);
}

/**
 * Return user contributions for a chapter page.
 *
 * @param int $chapterid
 * @param int $portafoliomauriid
 * @param int $userid
 * @param bool $showshared
 * @return array
 */
function portafoliomauri_get_user_contributions(int $chapterid, int $portafoliomauriid, int $userid, bool $showshared = false): array {
    global $DB;

    $sharedsql = '';
    if ($showshared) {
        $sharedsql = ' OR (shared = 1 AND hidden = 0)';
    }
    $sql = "SELECT * FROM {portafoliomauri_contribs}
             WHERE chapterid = :chapterid AND portafoliomauriid = :portafoliomauriid
               AND (userid = :userid $sharedsql)
          ORDER BY timemodified DESC";
    $params = array('portafoliomauriid' => $portafoliomauriid, 'chapterid' => $chapterid, 'userid' => $userid);

    return $DB->get_records_sql($sql, $params);
}

/**
 * Return user added chapters for a portafoliomauri.
 *
 * @param int $portafoliomauriid
 * @param int $userid
 * @return array|int
 */
function portafoliomauri_get_user_chapters(int $portafoliomauriid, int $userid) {
    global $DB;

    $sql = "SELECT * FROM {portafoliomauri_chapters}
             WHERE portafoliomauriid = :portafoliomauriid AND userid = :userid
          ORDER BY pagenum ASC";
    $params = array('portafoliomauriid' => $portafoliomauriid, 'userid' => $userid);

    $userchapters = $DB->get_records_sql($sql, $params);
    return $userchapters ? $userchapters : 0;
}

/**
 * Return (if exists) the last contribution date to a portafoliomauri for a user.
 *
 * @param int $portafoliomauriid
 * @param int $userid
 * @return int
 */
function portafoliomauri_get_user_contribution_status(int $portafoliomauriid, int $userid): int {
    global $DB;

    $params = array(
        'portafoliomauriid' => $portafoliomauriid,
        'userid' => $userid,
        'hidden' => 0,
    );
    $contribtime = (int)$DB->get_field('portafoliomauri_contribs', 'MAX(timemodified)', $params);
    $chaptertime = (int)$DB->get_field('portafoliomauri_chapters', 'MAX(timemodified)', $params);

    return max($contribtime, $chaptertime);
}

/**
 * Return the number of student portfolios that have at least one submission.
 *
 * @param int $portafoliomauriid
 * @param int $cmid
 * @return int
 */
function portafoliomauri_get_portafoliomauris_number(int $portafoliomauriid, int $cmid): int {
    global $DB;

    $context = context_module::instance($cmid);
    $userids = get_users_by_capability($context, 'mod/portafoliomauri:submitportfolio', 'u.id', '', '', '', '', '', false, true);
    if (empty($userids)) {
        return 0;
    }

    list($usql, $params) = $DB->get_in_or_equal(array_keys($userids), SQL_PARAMS_NAMED);
    $sql = "SELECT COUNT(DISTINCT submitted.userid)
              FROM (
                SELECT userid
                  FROM {portafoliomauri_contribs}
                 WHERE portafoliomauriid = :portafoliomauriid
                 GROUP BY userid
                 UNION
                SELECT userid
                  FROM {portafoliomauri_chapters}
                 WHERE portafoliomauriid = :portafoliomauriid2
                 GROUP BY userid
              ) AS submitted
             WHERE submitted.userid $usql";
    $params['portafoliomauriid'] = $portafoliomauriid;
    $params['portafoliomauriid2'] = $portafoliomauriid;

    return (int)$DB->count_records_sql($sql, $params);
}

/**
 * Count contributions in a chapter and its subchapters.
 *
 * @param int $portafoliomauriid
 * @param int $chapterid
 * @return int
 */
function portafoliomauri_chapter_count_contributions(int $portafoliomauriid, int $chapterid): int {
    global $DB;

    $chapterids = array($chapterid);
    $chapters = $DB->get_records('portafoliomauri_chapters', array('portafoliomauriid' => $portafoliomauriid), 'pagenum', 'id, subchapter');
    $found = false;
    foreach ($chapters as $ch) {
        if ($ch->id == $chapterid) {
            $found = true;
            if ($ch->subchapter) {
                break;
            }
        } else if ($found && $ch->subchapter) {
            $chapterids[] = $ch->id;
        } else if ($found) {
            break;
        }
    }

    list($csql, $params) = $DB->get_in_or_equal($chapterids, SQL_PARAMS_NAMED);
    $select = "portafoliomauriid = :portafoliomauriid AND chapterid $csql";
    $params['portafoliomauriid'] = $portafoliomauriid;

    return $DB->count_records_select('portafoliomauri_contribs', $select, $params);
}

/**
 * Add student info fake block for teacher review page.
 *
 * @param int $userid
 * @param stdClass $portafoliomauri
 * @param stdClass|cm_info $cm
 * @param int $courseid
 * @return void
 */
function portafoliomauri_adduser_fake_block(int $userid, stdClass $portafoliomauri, $cm, int $courseid): void {
    global $OUTPUT, $PAGE, $CFG, $DB;

    require_once($CFG->libdir . '/gradelib.php');

    $userfields = \core_user\fields::for_userpic()->get_sql('u', false, '', '', false)->selects;
    $sql = "SELECT $userfields FROM {user} u WHERE u.id = :userid";
    $user = $DB->get_record_sql($sql, array('userid' => $userid), MUST_EXIST);

    $picture = $OUTPUT->user_picture($user);
    $usercontribution = portafoliomauri_get_user_contribution_status($portafoliomauri->id, $userid);

    $lastupdated = '-';
    $userfinalgrade = null;
    if ($usercontribution) {
        $lastupdated = userdate($usercontribution);
        $usergrade = grade_get_grades($courseid, 'mod', 'portafoliomauri', $portafoliomauri->id, $userid);
        if ($usergrade->items && isset($usergrade->items[0]->grades[$userid])) {
            $userfinalgrade = $usergrade->items[0]->grades[$userid];
        }
    }

    $bc = new block_contents();
    $bc->title = get_string('portafoliomauriof', 'mod_portafoliomauri');
    $bc->attributes['class'] = 'block';
    $bc->content = '<strong>' . fullname($user, true) . '</strong>';
    $bc->content .= '<br />';
    $bc->content .= $picture;
    $bc->content .= '<br />';
    $bc->content .= '<strong>' . get_string('lastupdated', 'mod_portafoliomauri') . '</strong>';
    $bc->content .= '<br />';
    $bc->content .= $lastupdated;

    $hasgrade = ($userfinalgrade && (!is_null($userfinalgrade->grade) || !empty($userfinalgrade->feedback)));
    $gradelocked = ($userfinalgrade && !empty($userfinalgrade->locked));

    $bc->content .= '<br />';
    if ($hasgrade) {
        $bc->content .= '<strong>' . get_string('grade', 'grades') . '</strong>';
        $bc->content .= '<br />';
        $bc->content .= ($userfinalgrade->str_grade ?? $userfinalgrade->grade) . '  ';
    }
    if (!$gradelocked) {
        $gradeurl = new moodle_url('/mod/portafoliomauri/updategrade.php', array('id' => $cm->id, 'userid' => $userid));
        $strgrade = $hasgrade ? get_string('upgrade', 'mod_portafoliomauri') : get_string('insertgrade', 'mod_portafoliomauri');
        $bc->content .= html_writer::link($gradeurl, $strgrade);
    }
    if ($hasgrade) {
        $feedback = !empty($userfinalgrade->feedback) ? format_text($userfinalgrade->feedback, FORMAT_HTML) : '-';
        $bc->content .= '<br />';
        $bc->content .= '<strong>' . get_string('feedback') . '</strong>';
        $bc->content .= '<br />';
        $bc->content .= $feedback;
    }
    $bc->content .= '<br />';

    $PAGE->blocks->show_only_fake_blocks(true);
    $regions = $PAGE->blocks->get_regions();
    $firstregion = reset($regions);
    $PAGE->blocks->add_fake_block($bc, $firstregion);
}

/**
 * Quick update grades and/or feedback using the Moodle Gradebook API.
 *
 * @param int $cmid
 * @param array $gradesmenu
 * @param array $feedbackmenu
 * @param int $currentgroup
 * @param int $portafoliomauriid
 * @return void
 */
function portafoliomauri_quick_update_grades_and_feedback(
    int $cmid,
    array $gradesmenu,
    array $feedbackmenu,
    int $currentgroup,
    int $portafoliomauriid
): void {
    global $USER, $DB;

    $context = context_module::instance($cmid);
    $cm = get_coursemodule_from_id('portafoliomauri', $cmid, 0, false, MUST_EXIST);
    $course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
    $portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $portafoliomauriid), '*', MUST_EXIST);
    $allusers = get_users_by_capability(
        $context,
        'mod/portafoliomauri:submitportfolio',
        'u.id',
        'u.firstname ASC',
        '',
        '',
        $currentgroup,
        '',
        false,
        true
    );

    $grades = array();
    foreach ($allusers as $puser) {
        $uid = (int)$puser->id;
        if (!portafoliomauri_can_access_user($cm, $course, $context, $uid)) {
            continue;
        }
        $hasgrade = array_key_exists($uid, $gradesmenu);
        $hasfeedback = array_key_exists($uid, $feedbackmenu);
        if (!$hasgrade && !$hasfeedback) {
            continue;
        }

        $grade = new stdClass();
        $grade->userid = $uid;
        $grade->usermodified = $USER->id;
        if ($hasgrade) {
            $raw = (float)$gradesmenu[$uid];
            $grade->rawgrade = ($raw < 0) ? null : $raw;
        }
        if ($hasfeedback) {
            $grade->feedback = clean_param((string)$feedbackmenu[$uid], PARAM_CLEANHTML);
            $grade->feedbackformat = FORMAT_HTML;
        }
        $grades[$uid] = $grade;
    }

    if (!empty($grades)) {
        portafoliomauri_grade_item_update($portafoliomauri, $grades);
    }
}

/**
 * Update grades from quick grading form via Gradebook API.
 *
 * @param int $id cmid
 * @param array $menu
 * @param int $currentgroup
 * @param int $portafoliomauriid
 * @return void
 */
function portafoliomauri_quick_update_grades(int $id, array $menu, int $currentgroup, int $portafoliomauriid): void {
    portafoliomauri_quick_update_grades_and_feedback($id, $menu, array(), $currentgroup, $portafoliomauriid);
}

/**
 * Update feedback from quick grading form via Gradebook API.
 *
 * @param int $id cmid
 * @param array $menu
 * @param int $currentgroup
 * @param int $portafoliomauriid
 * @return void
 */
function portafoliomauri_quick_update_feedback(int $id, array $menu, int $currentgroup, int $portafoliomauriid): void {
    portafoliomauri_quick_update_grades_and_feedback($id, array(), $menu, $currentgroup, $portafoliomauriid);
}

/**
 * Return grade item id for update.
 *
 * @param int $portafoliomauriid
 * @return int
 */
function portafoliomauri_get_gradeitem(int $portafoliomauriid): int {
    global $DB;
    $sql = "SELECT gi.id AS itemid
              FROM {portafoliomauri} p
         LEFT JOIN {grade_items} gi ON (p.id = gi.iteminstance AND p.course = gi.courseid AND gi.itemmodule = 'portafoliomauri')
             WHERE p.id = :portafoliomauriid";
    $record = $DB->get_record_sql($sql, array('portafoliomauriid' => $portafoliomauriid));
    return ($record && !empty($record->itemid)) ? (int)$record->itemid : 0;
}

/**
 * Return grade_grades id for user and grade item.
 *
 * @param int $itemid
 * @param int $userid
 * @return int
 */
function portafoliomauri_get_usergrade_id(int $itemid, int $userid): int {
    global $DB;
    $gradeid = $DB->get_field('grade_grades', 'id', array('itemid' => $itemid, 'userid' => $userid));
    return $gradeid ? (int)$gradeid : 0;
}

/**
 * Return the last chapter of a teacher defined portafoliomauri.
 *
 * @param int $portafoliomauriid
 * @param int|null $chapterid
 * @return stdClass|false
 */
function portafoliomauri_get_last_chapter(int $portafoliomauriid, ?int $chapterid = null) {
    global $DB;

    if ($chapterid) {
        $sql = "SELECT * FROM {portafoliomauri_chapters}
                 WHERE pagenum = (
                    SELECT MAX(pagenum)
                      FROM {portafoliomauri_chapters}
                     WHERE portafoliomauriid = :portafoliomauriid AND userid = 0
                 ) AND portafoliomauriid = :portafoliomauriid2 AND id = :chapterid";
        $params = array('portafoliomauriid' => $portafoliomauriid, 'portafoliomauriid2' => $portafoliomauriid, 'chapterid' => $chapterid);
    } else {
        $sql = "SELECT * FROM {portafoliomauri_chapters}
                 WHERE pagenum = (
                    SELECT MAX(pagenum)
                      FROM {portafoliomauri_chapters}
                     WHERE portafoliomauriid = :portafoliomauriid AND userid = 0
                 ) AND portafoliomauriid = :portafoliomauriid2 AND userid = 0";
        $params = array('portafoliomauriid' => $portafoliomauriid, 'portafoliomauriid2' => $portafoliomauriid);
    }

    return $DB->get_record_sql($sql, $params);
}

/**
 * Return the first user defined chapter.
 *
 * @param int $portafoliomauriid
 * @param int $chapterid
 * @param int $userid
 * @return stdClass|false
 */
function portafoliomauri_get_first_userchapter(int $portafoliomauriid, int $chapterid, int $userid) {
    global $DB;

    $sql = "SELECT * FROM {portafoliomauri_chapters}
             WHERE pagenum = (
                SELECT MIN(pagenum)
                  FROM {portafoliomauri_chapters}
                 WHERE portafoliomauriid = :portafoliomauriid AND userid = :userid
             ) AND portafoliomauriid = :portafoliomauriid2 AND id = :chapterid AND userid = :userid2";
    $params = array(
        'portafoliomauriid' => $portafoliomauriid,
        'portafoliomauriid2' => $portafoliomauriid,
        'chapterid' => $chapterid,
        'userid' => $userid,
        'userid2' => $userid,
    );

    return $DB->get_record_sql($sql, $params);
}

/**
 * Check if chapter is user defined one.
 *
 * @param stdClass $chapter
 * @param int $userid
 * @return bool
 */
function portafoliomauri_check_user_chapter(stdClass $chapter, int $userid): bool {
    if ($chapter->userid && $chapter->userid != $userid) {
        throw new coding_exception('Chapter user does not match the user provided');
    }
    return (bool)$chapter->userid;
}

/**
 * Delete user contributions and their files from a chapter before deleting the chapter.
 *
 * @param int $chapterid
 * @param int $userid
 * @param int $portafoliomauriid
 * @return void
 */
function portafoliomauri_delete_user_contributions(int $chapterid, int $userid, int $portafoliomauriid): void {
    global $DB;

    $params = array('portafoliomauriid' => $portafoliomauriid, 'userid' => $userid, 'chapterid' => $chapterid);
    $usercontributions = $DB->get_records('portafoliomauri_contribs', $params, '', 'id');

    if ($usercontributions) {
        $cm = get_coursemodule_from_instance('portafoliomauri', $portafoliomauriid);
        $context = $cm ? context_module::instance($cm->id) : null;
        $fs = $context ? get_file_storage() : null;

        foreach ($usercontributions as $usercontrib) {
            if ($fs && $context) {
                $fs->delete_area_files($context->id, 'mod_portafoliomauri', 'contribution', $usercontrib->id);
                $fs->delete_area_files($context->id, 'mod_portafoliomauri', 'attachment', $usercontrib->id);
            }
        }

        $DB->delete_records('portafoliomauri_contribs', $params);
    }
}

/**
 * Delete all contributions and stored files for a chapter.
 *
 * @param int $chapterid
 * @param int $cmid
 * @param int $portafoliomauriid
 * @return void
 */
function portafoliomauri_delete_chapter_contributions(int $chapterid, int $cmid, int $portafoliomauriid): void {
    global $DB;

    $params = array(
        'portafoliomauriid' => $portafoliomauriid,
        'chapterid' => $chapterid,
    );

    $context = context_module::instance($cmid);
    $fs = get_file_storage();
    $contributions = $DB->get_records('portafoliomauri_contribs', $params, '', 'id');
    foreach ($contributions as $contrib) {
        $fs->delete_area_files($context->id, 'mod_portafoliomauri', 'contribution', $contrib->id);
        $fs->delete_area_files($context->id, 'mod_portafoliomauri', 'attachment', $contrib->id);
    }

    $DB->delete_records('portafoliomauri_contribs', $params);
}

/**
 * File browsing support class.
 */
class portafoliomauri_file_info extends file_info {
    protected $course;
    protected $cm;
    protected $areas;
    protected $filearea;

    public function __construct($browser, $course, $cm, $context, $areas, $filearea) {
        parent::__construct($browser, $context);
        $this->course = $course;
        $this->cm = $cm;
        $this->areas = $areas;
        $this->filearea = $filearea;
    }

    /**
     * Returns list of standard virtual file/directory identification.
     *
     * @return array with keys contextid, filearea, itemid, filepath and filename
     */
    public function get_params() {
        return array(
            'contextid' => $this->context->id,
            'component' => 'mod_portafoliomauri',
            'filearea' => $this->filearea,
            'itemid' => null,
            'filepath' => null,
            'filename' => null,
        );
    }

    /**
     * Returns localised visible name.
     *
     * @return string
     */
    public function get_visible_name() {
        return $this->areas[$this->filearea];
    }

    /**
     * Can I add new files or directories?
     *
     * @return bool
     */
    public function is_writable() {
        return false;
    }

    /**
     * Is directory?
     *
     * @return bool
     */
    public function is_directory() {
        return true;
    }

    /**
     * Returns list of children.
     *
     * @return array of file_info instances
     */
    public function get_children() {
        global $DB;

        $children = array();
        $chapters = $DB->get_records(
            'portafoliomauri_chapters',
            array('portafoliomauriid' => $this->cm->instance),
            'pagenum',
            'id, pagenum'
        );
        foreach ($chapters as $itemid => $unused) {
            if ($child = $this->browser->get_file_info($this->context, 'mod_portafoliomauri', $this->filearea, $itemid)) {
                $children[] = $child;
            }
        }
        return $children;
    }

    /**
     * Returns parent file_info instance.
     *
     * @return file_info|null for root
     */
    public function get_parent() {
        return $this->browser->get_file_info($this->context);
    }
}

/**
 * Checks whether the current user is allowed to access or grade the target user under Separate Groups.
 *
 * @param stdClass|cm_info $cm
 * @param stdClass $course
 * @param context_module $context
 * @param int $targetuserid
 * @return bool
 */
function portafoliomauri_can_access_user($cm, stdClass $course, context_module $context, int $targetuserid): bool {
    global $USER;

    if ($targetuserid === (int)$USER->id) {
        return true;
    }

    $groupmode = groups_get_activity_groupmode($cm, $course);
    if ($groupmode != SEPARATEGROUPS || has_capability('moodle/site:accessallgroups', $context)) {
        return true;
    }

    $groupingid = !empty($cm->groupingid) ? (int)$cm->groupingid : 0;
    $allowedgroups = groups_get_all_groups($course->id, $USER->id, $groupingid);
    if (empty($allowedgroups)) {
        return false;
    }
    $targetgroups = groups_get_all_groups($course->id, $targetuserid, $groupingid);
    if (empty($targetgroups)) {
        return false;
    }
    return !empty(array_intersect(array_keys($allowedgroups), array_keys($targetgroups)));
}

/**
 * Enforces separate groups access control when a user views, exports, or grades another user's portfolio.
 *
 * @param stdClass|cm_info $cm
 * @param stdClass $course
 * @param context_module $context
 * @param int $targetuserid
 * @return void
 */
function portafoliomauri_require_group_access($cm, stdClass $course, context_module $context, int $targetuserid): void {
    if (!portafoliomauri_can_access_user($cm, $course, $context, $targetuserid)) {
        throw new moodle_exception('notingroup');
    }
}

/**
 * Renders chapter previous/next/exit navigation via Mustache template.
 *
 * @param moodle_url|null $prevurl
 * @param moodle_url|null $nexturl
 * @param moodle_url|string $exiturl
 * @param string $navclass 'navtop' or 'navbottom'
 * @return string
 */
function portafoliomauri_render_chapter_nav(
    ?moodle_url $prevurl,
    ?moodle_url $nexturl,
    $exiturl,
    string $navclass = 'navtop'
): string {
    global $OUTPUT;

    $data = array(
        'navclass' => $navclass,
        'hasprev' => $prevurl !== null,
        'prevurl' => $prevurl ? $prevurl->out(false) : '',
        'prevtitle' => get_string('navprev', 'mod_portafoliomauri'),
        'previcon' => $OUTPUT->image_url('nav_prev', 'mod_portafoliomauri')->out(false),
        'prevdisicon' => $OUTPUT->image_url('nav_prev_dis', 'mod_portafoliomauri')->out(false),
        'hasnext' => $nexturl !== null,
        'nexturl' => $nexturl ? $nexturl->out(false) : '',
        'nexttitle' => get_string('navnext', 'mod_portafoliomauri'),
        'nexticon' => $OUTPUT->image_url('nav_next', 'mod_portafoliomauri')->out(false),
        'exiturl' => ($exiturl instanceof moodle_url) ? $exiturl->out(false) : (string)$exiturl,
        'exittitle' => get_string('navexit', 'mod_portafoliomauri'),
        'exiticon' => $OUTPUT->image_url('nav_exit', 'mod_portafoliomauri')->out(false),
    );

    return $OUTPUT->render_from_template('mod_portafoliomauri/chapter_nav', $data);
}

/**
 * Renders the chapter heading via Mustache template.
 *
 * @param stdClass $chapter
 * @param array $chapters
 * @param stdClass $portafoliomauri
 * @param context $context
 * @return string
 */
function portafoliomauri_render_chapter_header(
    stdClass $chapter,
    array $chapters,
    stdClass $portafoliomauri,
    context $context
): string {
    global $OUTPUT;

    if (!$chapter->subchapter) {
        $data = array(
            'hidden' => !empty($chapter->hidden),
            'title' => portafoliomauri_get_chapter_title($chapter->id, $chapters, $portafoliomauri, $context),
            'hasparent' => false,
            'subtitle' => '',
        );
    } else {
        $data = array(
            'hidden' => !empty($chapter->hidden),
            'title' => portafoliomauri_get_chapter_title((int)$chapters[$chapter->id]->parent, $chapters, $portafoliomauri, $context),
            'hasparent' => true,
            'subtitle' => portafoliomauri_get_chapter_title($chapter->id, $chapters, $portafoliomauri, $context),
        );
    }

    return $OUTPUT->render_from_template('mod_portafoliomauri/chapter_header', $data);
}

/**
 * Render an institutional account & Moodle Portfolios status banner for teachers.
 *
 * @param int $cmid
 * @return string
 */
function portafoliomauri_render_institutional_account_banner(int $cmid, int $groupid = 0, bool $showbulkexport = false): string {
    global $CFG, $OUTPUT, $USER;

    $account = \mod_portafoliomauri\institutional_account::get_default_account((int)$USER->id);
    $manageurl = new moodle_url('/mod/portafoliomauri/institutionalaccount.php', array('id' => $cmid));
    $providers = \mod_portafoliomauri\institutional_account::get_providers();

    $content = '';
    if ($account) {
        $providerlabel = $providers[$account->provider] ?? $account->provider;
        $info = get_string(
            'activeinstitutionalaccount',
            'mod_portafoliomauri',
            (object)array(
                'email' => s($account->accountemail),
                'provider' => s($providerlabel),
                'institution' => s($account->institution !== '' ? $account->institution : '-'),
            )
        );
        $content .= html_writer::div($info, 'mb-2');
    } else {
        $require = !empty(get_config('portafoliomauri', 'requireinstitutional'));
        $msgkey = $require ? 'noinstitutionalaccount_required' : 'noinstitutionalaccount_optional';
        $content .= html_writer::div(get_string($msgkey, 'mod_portafoliomauri'), 'mb-2 fw-bold');
    }

    $buttons = html_writer::link($manageurl, get_string('manageinstitutionalaccount', 'mod_portafoliomauri'), array(
        'class' => 'btn btn-secondary btn-sm mr-2 me-2 mb-1',
    ));
    if (!empty($CFG->enableportfolios)) {
        $portfoliourl = new moodle_url('/user/portfolio.php');
        $buttons .= html_writer::link($portfoliourl, get_string('configuremoodleportfolios', 'mod_portafoliomauri'), array(
            'class' => 'btn btn-outline-primary btn-sm mr-2 me-2 mb-1',
        ));
    }

    if ($showbulkexport) {
        $context = context_module::instance($cmid);
        $bulkurl = new moodle_url('/mod/portafoliomauri/tool/export/zipportafoliomauri.php', array(
            'id' => $cmid,
            'bulk' => 1,
            'groupid' => $groupid,
            'sesskey' => sesskey(),
        ));
        $bulksection = html_writer::start_div('mt-3 pt-2 border-top d-flex flex-wrap align-items-center gap-2');
        $bulksection .= html_writer::tag('strong', get_string('bulkexportheading', 'mod_portafoliomauri') . ': ', array('class' => 'mr-2 me-2'));

        if (has_capability('portafoliomauritool/print:print', $context)) {
            $bulksection .= html_writer::link(
                $bulkurl,
                get_string('bulkexportzip', 'mod_portafoliomauri'),
                array('class' => 'btn btn-primary btn-sm mr-2 me-2 mb-1')
            );
        }

        $portfoliobulkbtn = '';
        if (!empty($CFG->enableportfolios)) {
            require_once($CFG->libdir . '/portfoliolib.php');
            $portfoliobulkbtn = portafoliomauri_get_portfolio_export_button(
                $cmid,
                0,
                0,
                0,
                PORTFOLIO_ADD_FULL_FORM,
                1,
                $groupid
            );
        }

        if ($portfoliobulkbtn !== '') {
            $bulksection .= html_writer::span(
                get_string('bulkexportdrive', 'mod_portafoliomauri') . ': ' . $portfoliobulkbtn,
                'd-inline-flex flex-wrap align-items-center mr-2 me-2 mb-1'
            );
        }

        if ($account && !empty($account->accountemail)) {
            $detected = \mod_portafoliomauri\institutional_account::detect_cloud_provider(
                $account->accountemail,
                $account->provider
            );
            $targets = ($detected === 'both') ? array('onedrive', 'googledrive') : array($detected);
            foreach ($targets as $target) {
                $cloudurl = \mod_portafoliomauri\institutional_account::get_cloud_destination_url($target, $account->accountemail);
                $labelkey = ($target === 'onedrive') ? 'bulkexportonedrive' : 'bulkexportgoogledrive';
                $btnclass = ($target === 'onedrive') ? 'btn btn-outline-primary btn-sm mr-2 me-2 mb-1' : 'btn btn-outline-success btn-sm mr-2 me-2 mb-1';
                $bulksection .= html_writer::link(
                    $bulkurl,
                    get_string($labelkey, 'mod_portafoliomauri', s($account->accountemail)),
                    array(
                        'class' => $btnclass,
                        'data-cloudurl' => $cloudurl,
                        'onclick' => "window.open(this.getAttribute('data-cloudurl'), '_blank', 'noopener'); return true;",
                    )
                );
            }
        }

        $bulksection .= html_writer::end_div();
        $buttons .= $bulksection;
    }

    $alertclass = $account ? 'alert alert-info mb-3' : 'alert alert-warning mb-3';
    return html_writer::div($content . html_writer::div($buttons), $alertclass);
}

/**
 * Render a Moodle Portfolio export button (portfolio_add_button) if Moodle Portfolios are enabled.
 *
 * @param int $cmid
 * @param int $userid Target portfolio owner user ID (0 = current user)
 * @param int $chapterid Optional single chapter ID
 * @param int $contributionid Optional single contribution ID
 * @param int $format PORTFOLIO_ADD_* display format
 * @param int $bulk Set to 1 to export all students in bulk
 * @param int $groupid Optional group ID when exporting in bulk
 * @return string HTML button or empty string
 */
function portafoliomauri_get_portfolio_export_button(
    int $cmid,
    int $userid = 0,
    int $chapterid = 0,
    int $contributionid = 0,
    ?int $format = null,
    int $bulk = 0,
    int $groupid = 0
): string {
    global $CFG, $USER;

    if (empty($CFG->enableportfolios)) {
        return '';
    }

    $context = context_module::instance($cmid);
    if (!has_capability('mod/portafoliomauri:exporttoportfolio', $context)) {
        return '';
    }

    if ($bulk) {
        if (!has_capability('mod/portafoliomauri:viewportafoliomauris', $context)) {
            return '';
        }
        $targetuserid = 0;
    } else {
        $targetuserid = $userid ? $userid : (int)$USER->id;
        if ($targetuserid !== (int)$USER->id && !has_capability('mod/portafoliomauri:viewportafoliomauris', $context)) {
            return '';
        }
    }

    require_once($CFG->libdir . '/portfoliolib.php');

    if ($format === null) {
        $format = PORTFOLIO_ADD_TEXT_LINK;
    }

    $button = new portfolio_add_button();
    $button->set_callback_options(
        'portafoliomauri_portfolio_caller',
        array(
            'id' => $cmid,
            'userid' => $targetuserid,
            'chapterid' => $chapterid,
            'contributionid' => $contributionid,
            'bulk' => $bulk,
            'groupid' => $groupid,
        ),
        'mod_portafoliomauri'
    );
    if ($bulk) {
        $button->set_formats(array(PORTFOLIO_FORMAT_FILE, PORTFOLIO_FORMAT_RICHHTML, PORTFOLIO_FORMAT_PLAINHTML));
    } else {
        $button->set_formats(array(PORTFOLIO_FORMAT_RICHHTML, PORTFOLIO_FORMAT_PLAINHTML, PORTFOLIO_FORMAT_FILE));
    }
    return (string)$button->to_html($format);
}

if (file_exists($CFG->libdir . '/portfolio/caller.php')) {
    require_once($CFG->libdir . '/portfolio/caller.php');
}

if (class_exists('portfolio_module_caller_base')) {
    /**
     * Moodle Portfolio API caller for exporting student portfolios to institutional destinations
     * (e.g. Google Drive, OneDrive, Nextcloud, Mahara, or File download).
     */
    class portafoliomauri_portfolio_caller extends portfolio_module_caller_base {
        /** @var int Target user ID whose portfolio is exported. */
        protected $userid = 0;
        /** @var int Optional chapter ID. */
        protected $chapterid = 0;
        /** @var int Optional contribution ID. */
        protected $contributionid = 0;
        /** @var int Set to 1 to export all students' portfolios in bulk. */
        protected $bulk = 0;
        /** @var int Optional group ID filter for bulk export. */
        protected $groupid = 0;
        /** @var int Count of students included in bulk export. */
        protected $bulkstudentcount = 0;
        /** @var stdClass|null Portafoliomauri record. */
        protected $portafoliomauri = null;
        /** @var stdClass|null Target student user record. */
        protected $targetuser = null;
        /** @var array Chapters to export. */
        protected $chapters = array();
        /** @var array Contributions indexed by chapterid. */
        protected $contributions = array();
        /** @var stored_file[] Stored files to include in the export package. */
        protected $exportfiles = array();

        /**
         * Expected callback arguments passed via portfolio_add_button.
         *
         * @return array
         */
        public static function expected_callbackargs() {
            return array(
                'id' => true,
                'userid' => false,
                'chapterid' => false,
                'contributionid' => false,
                'bulk' => false,
                'groupid' => false,
            );
        }

        /**
         * Supported portfolio export formats.
         *
         * @return array
         */
        public static function base_supported_formats() {
            return array(PORTFOLIO_FORMAT_FILE, PORTFOLIO_FORMAT_RICHHTML, PORTFOLIO_FORMAT_PLAINHTML);
        }

        /**
         * Human-readable caller name.
         *
         * @return string
         */
        public static function display_name() {
            return get_string('modulename', 'mod_portafoliomauri');
        }

        /**
         * Load portfolio records and attachments for the export.
         *
         * @return void
         */
        public function load_data() {
            global $DB, $USER;

            if (!$this->cm = get_coursemodule_from_id('portafoliomauri', $this->id)) {
                throw new portfolio_caller_exception('invalidcoursemodule', 'error');
            }
            $this->course = $DB->get_record('course', array('id' => $this->cm->course), '*', MUST_EXIST);
            $this->portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $this->cm->instance), '*', MUST_EXIST);
            $context = context_module::instance($this->cm->id);

            if (!empty($this->bulk)) {
                $groupid = (int)$this->groupid;
                if ($groupid && groups_get_activity_groupmode($this->cm, $this->course) == SEPARATEGROUPS &&
                    !has_capability('moodle/site:accessallgroups', $context) && !groups_is_member($groupid, $USER->id)) {
                    throw new portfolio_caller_exception('notingroup', 'error');
                }
                $students = get_users_by_capability(
                    $context,
                    'mod/portafoliomauri:submitportfolio',
                    'u.id, u.firstname, u.lastname, u.email',
                    'u.lastname ASC, u.firstname ASC',
                    '',
                    '',
                    $groupid,
                    '',
                    false,
                    true
                );
                $students = array_filter($students, function($student) use ($context) {
                    return portafoliomauri_can_access_user($this->cm, $this->course, $context, (int)$student->id);
                });
                $this->bulkstudentcount = count($students);
                $this->supportedformats = self::base_supported_formats();
                return;
            }

            $targetuserid = !empty($this->userid) ? (int)$this->userid : (int)$USER->id;
            $this->userid = $targetuserid;
            $this->targetuser = $DB->get_record('user', array('id' => $targetuserid), '*', MUST_EXIST);
            $fs = get_file_storage();
            $this->exportfiles = array();
            $this->contributions = array();

            $allchapters = portafoliomauri_preload_chapters($this->portafoliomauri);
            $userchapters = portafoliomauri_preload_userchapters($this->portafoliomauri, $targetuserid);
            if ($userchapters) {
                $allchapters = $allchapters + $userchapters;
            }

            if (!empty($this->contributionid)) {
                $contrib = $DB->get_record('portafoliomauri_contribs', array(
                    'id' => (int)$this->contributionid,
                    'portafoliomauriid' => $this->portafoliomauri->id,
                    'userid' => $targetuserid,
                ), '*', MUST_EXIST);
                $chapter = $DB->get_record('portafoliomauri_chapters', array(
                    'id' => $contrib->chapterid,
                    'portafoliomauriid' => $this->portafoliomauri->id,
                ), '*', MUST_EXIST);
                $this->chapters = array($chapter->id => $chapter);
                $this->contributions[$chapter->id] = array($contrib->id => $contrib);
            } else if (!empty($this->chapterid)) {
                $chapter = $DB->get_record('portafoliomauri_chapters', array(
                    'id' => (int)$this->chapterid,
                    'portafoliomauriid' => $this->portafoliomauri->id,
                ), '*', MUST_EXIST);
                if ($chapter->userid && $chapter->userid != $targetuserid) {
                    throw new portfolio_caller_exception('notyourchapter', 'mod_portafoliomauri');
                }
                $this->chapters = array($chapter->id => $chapter);
                $this->contributions[$chapter->id] = portafoliomauri_get_user_contributions(
                    $chapter->id,
                    $this->portafoliomauri->id,
                    $targetuserid
                );
            } else {
                $records = $DB->get_records_select(
                    'portafoliomauri_chapters',
                    'portafoliomauriid = :portafoliomauriid AND (userid = 0 OR userid = :userid)',
                    array('portafoliomauriid' => $this->portafoliomauri->id, 'userid' => $targetuserid),
                    'pagenum ASC'
                );
                $this->chapters = $records;
                foreach ($this->chapters as $ch) {
                    $this->contributions[$ch->id] = portafoliomauri_get_user_contributions(
                        $ch->id,
                        $this->portafoliomauri->id,
                        $targetuserid
                    );
                }
            }

            foreach ($this->chapters as $ch) {
                if (!empty($ch->hidden) && !has_capability('mod/portafoliomauri:viewhiddenchapters', $context)) {
                    continue;
                }
                $chapterfiles = $fs->get_area_files($context->id, 'mod_portafoliomauri', 'chapter', $ch->id, 'id', false);
                foreach ($chapterfiles as $file) {
                    $this->exportfiles[] = $file;
                }
                if (!empty($this->contributions[$ch->id])) {
                    foreach ($this->contributions[$ch->id] as $contrib) {
                        if (!empty($contrib->hidden) && $contrib->userid != $USER->id) {
                            continue;
                        }
                        foreach (array('contribution', 'attachment') as $area) {
                            $cfiles = $fs->get_area_files($context->id, 'mod_portafoliomauri', $area, $contrib->id, 'id', false);
                            foreach ($cfiles as $file) {
                                $this->exportfiles[] = $file;
                            }
                        }
                    }
                }
            }

            if (!empty($this->exportfiles)) {
                $this->set_file_and_format_data($this->exportfiles);
            }
            $this->supportedformats = self::base_supported_formats();
        }

        /**
         * Check user permissions for exporting this portfolio.
         *
         * @return bool
         */
        public function check_permissions() {
            global $USER;

            $context = context_module::instance($this->cm->id);
            if (!has_capability('mod/portafoliomauri:exporttoportfolio', $context)) {
                return false;
            }
            if ($this->bulk || $this->userid !== (int)$USER->id) {
                if (!has_capability('mod/portafoliomauri:viewportafoliomauris', $context)) {
                    return false;
                }
                if (!$this->bulk && !portafoliomauri_can_access_user($this->cm, $this->course, $context, (int)$this->userid)) {
                    return false;
                }
                if (!empty(get_config('portafoliomauri', 'requireinstitutional')) &&
                    !\mod_portafoliomauri\institutional_account::get_default_account((int)$USER->id)) {
                    return false;
                }
            }
            return true;
        }

        /**
         * Build HTML document and copy attachments into portfolio exporter staging area.
         *
         * @return void
         */
        public function prepare_package() {
            global $CFG, $USER;

            $context = context_module::instance($this->cm->id);
            $exporter = $this->get('exporter');
            $account = \mod_portafoliomauri\institutional_account::get_default_account((int)$USER->id);

            if (!empty($this->bulk)) {
                require_once($CFG->dirroot . '/mod/portafoliomauri/tool/export/locallib.php');
                list($zippath, $downloadname) = portafoliomauritool_export_build_bulk_zip(
                    $this->cm,
                    $this->course,
                    $this->portafoliomauri,
                    $account,
                    (int)$this->groupid
                );
                $exporter->write_new_file(file_get_contents($zippath), $downloadname, false);
                @unlink($zippath);

                \mod_portafoliomauri\event\portfolio_exported::create_for_export(
                    $this->portafoliomauri,
                    $context,
                    (int)$USER->id,
                    'moodleportfolio_bulk'
                )->trigger();
                return;
            }

            foreach ($this->exportfiles as $file) {
                $exporter->copy_existing_file($file);
            }

            $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' .
                s(format_string($this->portafoliomauri->name, true, array('context' => $context))) .
                '</title></head><body>';
            $html .= '<h1>' . format_string($this->portafoliomauri->name, true, array('context' => $context)) . '</h1>';
            $html .= '<p><strong>' . get_string('course') . ':</strong> ' .
                format_string($this->course->fullname, true, array('context' => $context)) . '<br />';
            $html .= '<strong>' . get_string('fullnameuser') . ':</strong> ' . s(fullname($this->targetuser)) . '<br />';
            $html .= '<strong>' . get_string('exportedby', 'portafoliomauritool_export') . ':</strong> ' . s(fullname($USER)) . '<br />';
            if ($account) {
                $html .= '<strong>' . get_string('institutionalemail', 'mod_portafoliomauri') . ':</strong> ' .
                    s($account->accountemail) .
                    ($account->institution !== '' ? ' (' . s($account->institution) . ')' : '') . '<br />';
            }
            $html .= '<strong>' . get_string('exportdate', 'portafoliomauritool_export') . ':</strong> ' . userdate(time()) . '</p>';

            foreach ($this->chapters as $ch) {
                if (!empty($ch->hidden) && !has_capability('mod/portafoliomauri:viewhiddenchapters', $context)) {
                    continue;
                }
                $html .= '<hr /><h2>' . format_string($ch->title, true, array('context' => $context)) . '</h2>';
                $html .= '<div>' . format_text($ch->content, $ch->contentformat, array('context' => $context)) . '</div>';

                if (!empty($this->contributions[$ch->id])) {
                    foreach ($this->contributions[$ch->id] as $contrib) {
                        if (!empty($contrib->hidden) && $contrib->userid != $USER->id) {
                            continue;
                        }
                        $html .= '<h3>' . format_string($contrib->title, true, array('context' => $context)) . '</h3>';
                        $html .= '<p><em>' . userdate($contrib->timemodified) . '</em></p>';
                        $html .= '<div>' . format_text($contrib->content, $contrib->contentformat, array('context' => $context)) . '</div>';
                    }
                }
            }
            $html .= '</body></html>';

            $filename = clean_filename('portfolio-' . $this->portafoliomauri->name . '-' . fullname($this->targetuser)) . '.html';
            $exporter->write_new_file($html, $filename, false);

            \mod_portafoliomauri\event\portfolio_exported::create_for_export(
                $this->portafoliomauri,
                $context,
                $this->userid,
                'moodleportfolio'
            )->trigger();
        }

        /**
         * Return unique SHA-1 hash for duplicate export detection.
         *
         * @return string
         */
        public function get_sha1() {
            global $DB;

            if (!empty($this->bulk)) {
                $maxcontrib = (int)$DB->get_field(
                    'portafoliomauri_contribs',
                    'MAX(timemodified)',
                    array('portafoliomauriid' => $this->portafoliomauri->id)
                );
                return sha1(implode('|', array(
                    'bulk',
                    $this->portafoliomauri->id,
                    $this->groupid,
                    $this->bulkstudentcount,
                    $maxcontrib,
                )));
            }

            $parts = array($this->portafoliomauri->id, $this->userid, $this->chapterid, $this->contributionid);
            foreach ($this->chapters as $ch) {
                $parts[] = $ch->id . ':' . $ch->timemodified;
            }
            foreach ($this->contributions as $chcontribs) {
                foreach ($chcontribs as $c) {
                    $parts[] = $c->id . ':' . $c->timemodified;
                }
            }
            foreach ($this->exportfiles as $file) {
                $parts[] = $file->get_contenthash();
            }
            return sha1(implode('|', $parts));
        }

        /**
         * Estimate export time.
         *
         * @return string
         */
        public function expected_time() {
            if (!empty($this->exportfiles)) {
                return $this->expected_time_file();
            }
            return PORTFOLIO_TIME_LOW;
        }

        /**
         * Return URL after export finishes or is cancelled.
         *
         * @return moodle_url
         */
        public function get_return_url() {
            global $USER;

            if (!empty($this->bulk)) {
                return new moodle_url('/mod/portafoliomauri/submissions.php', array('id' => $this->cm->id));
            }
            if ($this->userid && $this->userid !== (int)$USER->id) {
                return new moodle_url('/mod/portafoliomauri/viewcontribute.php', array(
                    'id' => $this->cm->id,
                    'userid' => $this->userid,
                    'chapterid' => $this->chapterid,
                ));
            }
            return new moodle_url('/mod/portafoliomauri/viewportafoliomauri.php', array(
                'id' => $this->cm->id,
                'chapterid' => $this->chapterid,
            ));
        }
    }
}

