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
 * The mod_portafoliomauri contribution created event.
 *
 * @package    mod_portafoliomauri
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_portafoliomauri\event;

defined('MOODLE_INTERNAL') || die();

/**
 * Contribution created event class.
 */
class contribution_created extends \core\event\base {

    /**
     * Create instance of event from a contribution record.
     *
     * @param \stdClass $portafoliomauri
     * @param \context_module $context
     * @param \stdClass $contribution
     * @return contribution_created
     */
    public static function create_from_contribution(\stdClass $portafoliomauri, \context_module $context, \stdClass $contribution): self {
        $data = array(
            'context' => $context,
            'objectid' => $contribution->id,
            'other' => array(
                'chapterid' => $contribution->chapterid,
                'portafoliomauriid' => $portafoliomauri->id,
            ),
        );
        /** @var contribution_created $event */
        $event = self::create($data);
        $event->add_record_snapshot('portafoliomauri_contribs', $contribution);
        return $event;
    }

    public function get_description(): string {
        return "The user with id '$this->userid' created contribution '$this->objectid' in portafoliomauri with " .
            "course module id '$this->contextinstanceid'.";
    }

    public static function get_name(): string {
        return get_string('eventcontributioncreated', 'mod_portafoliomauri');
    }

    public function get_url(): \moodle_url {
        return new \moodle_url('/mod/portafoliomauri/viewportafoliomauri.php', array(
            'id' => $this->contextinstanceid,
            'chapterid' => $this->other['chapterid'] ?? 0,
        ));
    }

    protected function init(): void {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'portafoliomauri_contribs';
    }
}
