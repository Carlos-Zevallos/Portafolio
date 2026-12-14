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
 * Events tests.
 *
 * @package    portafoliomauritool_print
 * @category   test
 * @copyright  2013 Frédéric Massart
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace portafoliomauritool_print;

/**
 * Events tests class.
 */
final class events_test extends \advanced_testcase {

    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    public function test_portafoliomauri_printed(): void {
        $course = $this->getDataGenerator()->create_course();
        $portafoliomauri = $this->getDataGenerator()->create_module('portafoliomauri', array('course' => $course->id));
        $context = \context_module::instance($portafoliomauri->cmid);

        $event = \portafoliomauritool_print\event\portafoliomauri_printed::create_from_portafoliomauri($portafoliomauri, $context);

        $sink = $this->redirectEvents();
        $event->trigger();
        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $event = reset($events);

        $this->assertInstanceOf(\portafoliomauritool_print\event\portafoliomauri_printed::class, $event);
        $this->assertEquals($context, $event->get_context());
        $this->assertEquals($portafoliomauri->id, $event->objectid);
        $this->assertEventContextNotUsed($event);
    }

    public function test_chapter_printed(): void {
        $course = $this->getDataGenerator()->create_course();
        $portafoliomauri = $this->getDataGenerator()->create_module('portafoliomauri', array('course' => $course->id));
        $portafoliomaurigenerator = $this->getDataGenerator()->get_plugin_generator('mod_portafoliomauri');
        $chapter = $portafoliomaurigenerator->create_chapter(array('portafoliomauriid' => $portafoliomauri->id));
        $context = \context_module::instance($portafoliomauri->cmid);

        $event = \portafoliomauritool_print\event\chapter_printed::create_from_chapter($portafoliomauri, $context, $chapter);

        $sink = $this->redirectEvents();
        $event->trigger();
        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $event = reset($events);

        $this->assertInstanceOf(\portafoliomauritool_print\event\chapter_printed::class, $event);
        $this->assertEquals($context, $event->get_context());
        $this->assertEquals($chapter->id, $event->objectid);
        $this->assertEventContextNotUsed($event);
    }
}
