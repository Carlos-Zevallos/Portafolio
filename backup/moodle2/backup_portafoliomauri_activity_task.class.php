<?php
// This file is part of Moodle - http://moodle.org/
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
 * Description of portafoliomauri backup task
 *
 * @package    mod_portafoliomauri
 * @copyright  2010-2011 Petr Skoda  {@link http://skodak.org}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

require_once($CFG->dirroot.'/mod/portafoliomauri/backup/moodle2/backup_portafoliomauri_stepslib.php');    // Because it exists (must).
require_once($CFG->dirroot.'/mod/portafoliomauri/backup/moodle2/backup_portafoliomauri_settingslib.php'); // Because it exists (optional).

/**
 * portafoliomauri backup task that provides all the settings and steps to perform one
 * complete backup of the activity
 */
class backup_portafoliomauri_activity_task extends backup_activity_task {

    /**
     * Define (add) particular settings this activity can have
     *
     * @return void
     */
    protected function define_my_settings() {
        // No particular settings for this activity.
    }

    /**
     * Define (add) particular steps this activity can have
     *
     * @return void
     */
    protected function define_my_steps() {
        // Portafoliomauri only has one structure step.
        $this->add_step(new backup_portafoliomauri_activity_structure_step('portafoliomauri_structure', 'portafoliomauri.xml'));
    }

    /**
     * Code the transformations to perform in the activity in
     * order to get transportable (encoded) links
     *
     * @param string $content
     * @return string encoded content
     */
    static public function encode_content_links($content) {
        global $CFG;

        $base = preg_quote($CFG->wwwroot, "/");

        // Link to the list of portafoliomauris.
        $search  = "/($base\/mod\/portafoliomauri\/index.php\?id=)([0-9]+)/";
        $content = preg_replace($search, '$@PORTAFOLIOMAURIINDEX*$2@$', $content);

        // Link to portafoliomauri view by moduleid.
        $search  = "/($base\/mod\/portafoliomauri\/viewportafoliomauri.php\?id=)([0-9]+)(&|&amp;)chapterid=([0-9]+)/";
        $content = preg_replace($search, '$@PORTAFOLIOMAURIVIEWBYIDCH*$2*$4@$', $content);

        $search  = "/($base\/mod\/portafoliomauri\/viewportafoliomauri.php\?id=)([0-9]+)/";
        $content = preg_replace($search, '$@PORTAFOLIOMAURIVIEWBYID*$2@$', $content);

        // Link to portafoliomauri view by portafoliomauriid.
        $search  = "/($base\/mod\/portafoliomauri\/viewportafoliomauri.php\?b=)([0-9]+)(&|&amp;)chapterid=([0-9]+)/";
        $content = preg_replace($search, '$@PORTAFOLIOMAURIVIEWBYBCH*$2*$4@$', $content);

        $search  = "/($base\/mod\/portafoliomauri\/viewportafoliomauri.php\?b=)([0-9]+)/";
        $content = preg_replace($search, '$@PORTAFOLIOMAURIVIEWBYB*$2@$', $content);

        // View base portafoliomauri.
        $search  = "/($base\/mod\/portafoliomauri\/view.php\?id=)([0-9]+)/";
        $content = preg_replace($search, '$@PORTAFOLIOMAURIVIEWBASEBYID*$2@$', $content);

        return $content;
    }
}
