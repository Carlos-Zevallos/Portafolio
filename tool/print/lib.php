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
 * Print lib
 *
 * @package    portafoliomauritool_print
 * @copyright  2004-2011 Petr Skoda  {@link http://skodak.org}
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Extend settings / secondary navigation with print links.
 *
 * @param settings_navigation $settingsnav
 * @param navigation_node $portafoliomaurinode
 * @return void
 */
function portafoliomauritool_print_extend_settings_navigation(settings_navigation $settingsnav, navigation_node $portafoliomaurinode): void {
    global $PAGE, $DB;

    if (empty($PAGE->cm) || $PAGE->cm->modname !== 'portafoliomauri') {
        return;
    }

    $cmid = $PAGE->cm->id;
    $context = context_module::instance($cmid);
    $params = $PAGE->url->params();
    $chapterid = !empty($params['chapterid']) ? (int)$params['chapterid'] : 0;

    $portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $PAGE->cm->instance), '*', MUST_EXIST);
    if (!empty($portafoliomauri->klassenbuchtrainer)) {
        return;
    }
    if (!empty($portafoliomauri->printing) && !has_capability('mod/portafoliomauri:edit', $context)) {
        return;
    }

    if (has_capability('portafoliomauritool/print:print', $context)) {
        $url1 = new moodle_url('/mod/portafoliomauri/tool/print/index.php', array('id' => $cmid));
        $portafoliomaurinode->add(
            get_string('printportafoliomauri', 'portafoliomauritool_print'),
            $url1,
            navigation_node::TYPE_SETTING,
            null,
            'portafoliomauriprintall',
            new pix_icon('portafoliomauri', '', 'portafoliomauritool_print', array('class' => 'icon'))
        );

        if ($chapterid) {
            $url2 = new moodle_url('/mod/portafoliomauri/tool/print/index.php', array('id' => $cmid, 'chapterid' => $chapterid));
            $portafoliomaurinode->add(
                get_string('printchapter', 'portafoliomauritool_print'),
                $url2,
                navigation_node::TYPE_SETTING,
                null,
                'portafoliomauriprintchapter',
                new pix_icon('chapter', '', 'portafoliomauritool_print', array('class' => 'icon'))
            );
        }
    }
}

/**
 * Return read actions.
 * @return array
 */
function portafoliomauritool_print_get_view_actions(): array {
    return array('print');
}
