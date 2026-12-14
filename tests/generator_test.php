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
 * Genarator tests.
 *
 * @package    mod_portafoliomauri
 * @copyright  2013 Frédéric Massart
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Genarator tests class.
 *
 * @package    mod_portafoliomauri
 * @copyright  2013 Frédéric Massart
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_portafoliomauri_generator_testcase extends advanced_testcase {

    public function test_create_instance() {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();

        $this->assertFalse($DB->record_exists('portafoliomauri', array('course' => $course->id)));
        $portafoliomauri = $this->getDataGenerator()->create_module('portafoliomauri', array('course' => $course->id));
        $this->assertEquals(1, $DB->count_records('portafoliomauri', array('course' => $course->id)));
        $this->assertTrue($DB->record_exists('portafoliomauri', array('course' => $course->id, 'id' => $portafoliomauri->id)));

        $params = array('course' => $course->id, 'name' => 'One more portafoliomauri');
        $portafoliomauri = $this->getDataGenerator()->create_module('portafoliomauri', $params);
        $this->assertEquals(2, $DB->count_records('portafoliomauri', array('course' => $course->id)));
        $this->assertEquals('One more portafoliomauri', $DB->get_field_select('portafoliomauri', 'name', 'id = :id', array('id' => $portafoliomauri->id)));
    }

    public function test_create_chapter() {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $portafoliomauri = $this->getDataGenerator()->create_module('portafoliomauri', array('course' => $course->id));
        /** @var mod_portafoliomauri_generator $portafoliomaurigenerator */
        $portafoliomaurigenerator = $this->getDataGenerator()->get_plugin_generator('mod_portafoliomauri');

        $this->assertEquals(1, $DB->count_records('portafoliomauri_chapters', array('portafoliomauriid' => $portafoliomauri->id)));
        $portafoliomaurigenerator->create_chapter(array('portafoliomauriid' => $portafoliomauri->id));
        $this->assertEquals(2, $DB->count_records('portafoliomauri_chapters', array('portafoliomauriid' => $portafoliomauri->id)));

        $chapter = $portafoliomaurigenerator->create_chapter(array('portafoliomauriid' => $portafoliomauri->id, 'content' => 'Yay!', 'title' => 'Oops'));
        $this->assertEquals(3, $DB->count_records('portafoliomauri_chapters', array('portafoliomauriid' => $portafoliomauri->id)));
        $this->assertEquals('Oops', $DB->get_field_select('portafoliomauri_chapters', 'title', 'id = :id', array('id' => $chapter->id)));
        $this->assertEquals('Yay!', $DB->get_field_select('portafoliomauri_chapters', 'content', 'id = :id', array('id' => $chapter->id)));

        $chapter = $portafoliomaurigenerator->create_content($portafoliomauri);
        $this->assertEquals(4, $DB->count_records('portafoliomauri_chapters', array('portafoliomauriid' => $portafoliomauri->id)));
    }

}
