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
 * The mod_portafoliomauri portfolio exported event.
 *
 * @package    mod_portafoliomauri
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_portafoliomauri\event;

defined('MOODLE_INTERNAL') || die();

/**
 * Event triggered when a user or teacher exports/downloads a portfolio.
 */
class portfolio_exported extends \core\event\base {

    /**
     * Create instance of event for a portfolio export.
     *
     * @param \stdClass $portafoliomauri
     * @param \context_module $context
     * @param int $relateduserid Owner of the exported portfolio
     * @param string $format Export format (zip, pdf, print, moodleportfolio)
     * @return portfolio_exported
     */
    public static function create_for_export(
        \stdClass $portafoliomauri,
        \context_module $context,
        int $relateduserid,
        string $format = 'zip'
    ): self {
        $data = array(
            'context' => $context,
            'objectid' => $portafoliomauri->id,
            'relateduserid' => $relateduserid,
            'other' => array('format' => $format),
        );
        return self::create($data);
    }

    public function get_description(): string {
        $format = $this->other['format'] ?? 'unknown';
        return "The user with id '$this->userid' exported the portfolio of user '$this->relateduserid' " .
            "(format: '$format') for course module id '$this->contextinstanceid'.";
    }

    public static function get_name(): string {
        return get_string('eventportfolioexported', 'mod_portafoliomauri');
    }

    public function get_url(): \moodle_url {
        return new \moodle_url('/mod/portafoliomauri/view.php', array('id' => $this->contextinstanceid));
    }

    protected function init(): void {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'portafoliomauri';
    }
}
