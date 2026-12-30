<?php
// This file is part of portafoliomauri plugin for Moodle - http://moodle.org/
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
 * HTML import lib
 *
 * @package    portafoliomauritool
 * @subpackage print
 * @copyright  2011 Petr Skoda  {@link http://skodak.org}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

require_once(dirname(__FILE__).'/lib.php');
global $CFG;
require_once($CFG->dirroot.'/mod/portafoliomauri/locallib.php');

/**
 * Generate toc structure and titles
 *
 * @param array $chapters
 * @param stdClass $portafoliomauri
 * @param stdClass $cm
 * @return array
 */
function portafoliomauritool_print_get_toc($chapters, $portafoliomauri, $cm) {
    $first = true;
    $titles = array();

    $context = context_module::instance($cm->id);

    $toc = ''; // Representation of toc (HTML).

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
            $toc .= '<div class="portafoliomauri_toc_indented">';
            break;
    }

    $toc .= '<a name="toc"></a>'; // Representation of toc (HTML).

    if ($portafoliomauri->customtitles) {
        $toc .= '<h1>'.get_string('toc', 'mod_portafoliomauri').'</h1>';
    } else {
        $toc .= '<p class="portafoliomauri_chapter_title">'.get_string('toc', 'mod_portafoliomauri').'</p>';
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
            $toc .= '<a title="'.s($title).'" href="#ch'.$ch->id.'">'.$title.'</a>';
            $toc .= (!$ch->subchapter) ? '<ul>' : '</li>';
            $first = false;
        }
    }
    $toc .= '</ul></li></ul>';
    $toc .= '</div>';
    $toc = str_replace('<ul></ul>', '', $toc); // Cleanup of invalid structures.

    return array($toc, $titles);
}
