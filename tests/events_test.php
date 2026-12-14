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
 * @package    mod_portafoliomauri
 * @category   test
 * @copyright  2013 Frédéric Massart
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_portafoliomauri;

/**
 * Events tests class.
 */
final class events_test extends \advanced_testcase {

    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    public function test_chapter_created(): void {
        $course = $this->getDataGenerator()->create_course();
        $portafoliomauri = $this->getDataGenerator()->create_module('portafoliomauri', array('course' => $course->id));
        $portafoliomaurigenerator = $this->getDataGenerator()->get_plugin_generator('mod_portafoliomauri');
        $context = \context_module::instance($portafoliomauri->cmid);

        $chapter = $portafoliomaurigenerator->create_chapter(array('portafoliomauriid' => $portafoliomauri->id));
        $event = \mod_portafoliomauri\event\chapter_created::create_from_chapter($portafoliomauri, $context, $chapter);

        $sink = $this->redirectEvents();
        $event->trigger();
        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $event = reset($events);

        $this->assertInstanceOf(\mod_portafoliomauri\event\chapter_created::class, $event);
        $this->assertEquals($context, $event->get_context());
        $this->assertEquals($chapter->id, $event->objectid);
        $this->assertEventContextNotUsed($event);
    }

    public function test_chapter_updated(): void {
        $course = $this->getDataGenerator()->create_course();
        $portafoliomauri = $this->getDataGenerator()->create_module('portafoliomauri', array('course' => $course->id));
        $portafoliomaurigenerator = $this->getDataGenerator()->get_plugin_generator('mod_portafoliomauri');
        $context = \context_module::instance($portafoliomauri->cmid);

        $chapter = $portafoliomaurigenerator->create_chapter(array('portafoliomauriid' => $portafoliomauri->id));
        $event = \mod_portafoliomauri\event\chapter_updated::create_from_chapter($portafoliomauri, $context, $chapter);

        $sink = $this->redirectEvents();
        $event->trigger();
        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $event = reset($events);

        $this->assertInstanceOf(\mod_portafoliomauri\event\chapter_updated::class, $event);
        $this->assertEquals($context, $event->get_context());
        $this->assertEquals($chapter->id, $event->objectid);
        $this->assertEventContextNotUsed($event);
    }

    public function test_chapter_deleted(): void {
        $course = $this->getDataGenerator()->create_course();
        $portafoliomauri = $this->getDataGenerator()->create_module('portafoliomauri', array('course' => $course->id));
        $portafoliomaurigenerator = $this->getDataGenerator()->get_plugin_generator('mod_portafoliomauri');
        $context = \context_module::instance($portafoliomauri->cmid);

        $chapter = $portafoliomaurigenerator->create_chapter(array('portafoliomauriid' => $portafoliomauri->id));
        $event = \mod_portafoliomauri\event\chapter_deleted::create_from_chapter($portafoliomauri, $context, $chapter);

        $sink = $this->redirectEvents();
        $event->trigger();
        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $event = reset($events);

        $this->assertInstanceOf(\mod_portafoliomauri\event\chapter_deleted::class, $event);
        $this->assertEquals($context, $event->get_context());
        $this->assertEquals($chapter->id, $event->objectid);
        $this->assertEventContextNotUsed($event);
    }

    public function test_course_module_instance_list_viewed(): void {
        $course = $this->getDataGenerator()->create_course();
        $params = array('context' => \context_course::instance($course->id));
        $event = \mod_portafoliomauri\event\course_module_instance_list_viewed::create($params);

        $sink = $this->redirectEvents();
        $event->trigger();
        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $event = reset($events);

        $this->assertInstanceOf(\mod_portafoliomauri\event\course_module_instance_list_viewed::class, $event);
        $this->assertEquals(\context_course::instance($course->id), $event->get_context());
        $this->assertEventContextNotUsed($event);
    }

    public function test_course_module_viewed(): void {
        $course = $this->getDataGenerator()->create_course();
        $portafoliomauri = $this->getDataGenerator()->create_module('portafoliomauri', array('course' => $course->id));
        $context = \context_module::instance($portafoliomauri->cmid);

        $event = \mod_portafoliomauri\event\course_module_viewed::create_from_portafoliomauri($portafoliomauri, $context);

        $sink = $this->redirectEvents();
        $event->trigger();
        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $event = reset($events);

        $this->assertInstanceOf(\mod_portafoliomauri\event\course_module_viewed::class, $event);
        $this->assertEquals($context, $event->get_context());
        $this->assertEquals($portafoliomauri->id, $event->objectid);
        $this->assertEventContextNotUsed($event);
    }

    public function test_chapter_viewed(): void {
        $course = $this->getDataGenerator()->create_course();
        $portafoliomauri = $this->getDataGenerator()->create_module('portafoliomauri', array('course' => $course->id));
        $portafoliomaurigenerator = $this->getDataGenerator()->get_plugin_generator('mod_portafoliomauri');
        $context = \context_module::instance($portafoliomauri->cmid);

        $chapter = $portafoliomaurigenerator->create_chapter(array('portafoliomauriid' => $portafoliomauri->id));
        $event = \mod_portafoliomauri\event\chapter_viewed::create_from_chapter($portafoliomauri, $context, $chapter);

        $sink = $this->redirectEvents();
        $event->trigger();
        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $event = reset($events);

        $this->assertInstanceOf(\mod_portafoliomauri\event\chapter_viewed::class, $event);
        $this->assertEquals($context, $event->get_context());
        $this->assertEquals($chapter->id, $event->objectid);
        $this->assertEventContextNotUsed($event);
    }

    public function test_contribution_events(): void {
        $course = $this->getDataGenerator()->create_course();
        $portafoliomauri = $this->getDataGenerator()->create_module('portafoliomauri', array('course' => $course->id));
        $portafoliomaurigenerator = $this->getDataGenerator()->get_plugin_generator('mod_portafoliomauri');
        $context = \context_module::instance($portafoliomauri->cmid);

        $chapter = $portafoliomaurigenerator->create_chapter(array('portafoliomauriid' => $portafoliomauri->id));
        $contrib = $portafoliomaurigenerator->create_contribution(array(
            'portafoliomauriid' => $portafoliomauri->id,
            'chapterid' => $chapter->id,
        ));

        $created = \mod_portafoliomauri\event\contribution_created::create_from_contribution($portafoliomauri, $context, $contrib);
        $updated = \mod_portafoliomauri\event\contribution_updated::create_from_contribution($portafoliomauri, $context, $contrib);
        $deleted = \mod_portafoliomauri\event\contribution_deleted::create_from_contribution($portafoliomauri, $context, $contrib);

        $sink = $this->redirectEvents();
        $created->trigger();
        $updated->trigger();
        $deleted->trigger();
        $events = $sink->get_events();

        $this->assertCount(3, $events);
        $this->assertInstanceOf(\mod_portafoliomauri\event\contribution_created::class, $events[0]);
        $this->assertInstanceOf(\mod_portafoliomauri\event\contribution_updated::class, $events[1]);
        $this->assertInstanceOf(\mod_portafoliomauri\event\contribution_deleted::class, $events[2]);
    }
}
