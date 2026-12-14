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
 * Move portafoliomauri user chapter
 *
 * @package    mod_portafoliomauri
 * @copyright  2012 Synergy Learning / Manolescu Dorel based on book module
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/locallib.php');
global $DB, $USER;

$id = required_param('id', PARAM_INT); // Course Module ID.
$chapterid = required_param('chapterid', PARAM_INT); // Chapter ID.
$up = optional_param('up', 0, PARAM_BOOL);

$cm = get_coursemodule_from_id('portafoliomauri', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $cm->instance), '*', MUST_EXIST);

require_login($course, false, $cm);
require_sesskey();

$context = context_module::instance($cm->id);
require_capability('mod/portafoliomauri:view', $context);

$chapter = $DB->get_record('portafoliomauri_chapters', array(
    'id' => $chapterid,
    'portafoliomauriid' => $portafoliomauri->id,
    'userid' => $USER->id,
), '*', MUST_EXIST);

$oldchapters = $DB->get_records(
    'portafoliomauri_chapters',
    array('portafoliomauriid' => $portafoliomauri->id, 'userid' => $USER->id),
    'pagenum',
    'id, pagenum, subchapter'
);

$lastpage = portafoliomauri_get_last_chapter($portafoliomauri->id);
$basepagenum = $lastpage ? (int)$lastpage->pagenum : 0;

$nothing = 0;
$chapters = array();
$chs = 0;
$che = 0;
$ts = 0;
$te = 0;

// Create 1-based ordered array of user chapters.
$i = 1;
$found = 0;
foreach ($oldchapters as $ch) {
    $chapters[$i] = $ch;
    if ($chapter->id == $ch->id) {
        $chs = $i;
        $che = $chs;
        if ($ch->subchapter) {
            $found = 1;
        }
    } else if ($chs && !$found) {
        if ($ch->subchapter) {
            $che = $i;
        } else {
            $found = 1;
        }
    }
    $i++;
}

$total = count($chapters);
if ($chs === 0) {
    $nothing = 1;
} else if ($chapters[$chs]->subchapter) {
    if ($up) {
        if ($chs <= 2) {
            $nothing = 1;
        } else {
            $ts = $chs - 1;
            $te = $ts;
        }
    } else {
        if ($che == $total) {
            $nothing = 1;
        } else {
            $ts = $che + 1;
            $te = $ts;
        }
    }
} else {
    if ($up) {
        if ($chs == 1) {
            $nothing = 1;
        } else {
            $te = $chs - 1;
            for ($idx = $chs - 1; $idx >= 1; $idx--) {
                $ts = $idx;
                if (!$chapters[$idx]->subchapter) {
                    break;
                }
            }
        }
    } else {
        if ($che == $total) {
            $nothing = 1;
        } else {
            $ts = $che + 1;
            $foundtarget = 0;
            for ($idx = $che + 1; $idx <= $total; $idx++) {
                if ($chapters[$idx]->subchapter) {
                    $te = $idx;
                } else if ($foundtarget) {
                    break;
                } else {
                    $te = $idx;
                    $foundtarget = 1;
                }
            }
        }
    }
}

if (!$nothing) {
    $newchapters = array();

    if ($up) {
        for ($idx = 1; $idx < $ts; $idx++) {
            $newchapters[] = $chapters[$idx];
        }
        for ($idx = $chs; $idx <= $che; $idx++) {
            $newchapters[] = $chapters[$idx];
        }
        for ($idx = $ts; $idx <= $te; $idx++) {
            $newchapters[] = $chapters[$idx];
        }
        for ($idx = $che + 1; $idx <= $total; $idx++) {
            $newchapters[] = $chapters[$idx];
        }
    } else {
        for ($idx = 1; $idx < $chs; $idx++) {
            $newchapters[] = $chapters[$idx];
        }
        for ($idx = $ts; $idx <= $te; $idx++) {
            $newchapters[] = $chapters[$idx];
        }
        for ($idx = $chs; $idx <= $che; $idx++) {
            $newchapters[] = $chapters[$idx];
        }
        for ($idx = $te + 1; $idx <= $total; $idx++) {
            $newchapters[] = $chapters[$idx];
        }
    }

    $pagenum = $basepagenum + 1;
    foreach ($newchapters as $ch) {
        $ch->pagenum = $pagenum;
        $DB->update_record('portafoliomauri_chapters', $ch);
        $pagenum++;
    }
}

portafoliomauri_preload_userchapters($portafoliomauri);

redirect(new moodle_url('/mod/portafoliomauri/viewportafoliomauri.php', array(
    'id' => $cm->id,
    'chapterid' => $chapter->id,
    'useredit' => 1,
)));
