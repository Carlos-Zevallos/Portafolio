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
 * Toggleable contribution outline table module for mod_portafoliomauri.
 *
 * @module     mod_portafoliomauri/outline
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {
    'use strict';

    /**
     * Initialize outline table toggle behavior.
     */
    const init = function() {
        const toggle = document.getElementById('toggleoutline');
        const outline = document.getElementById('portafoliomauri_outline');
        const showLabel = document.getElementById('toggleshow');
        const hideLabel = document.getElementById('togglehide');

        if (!toggle || !outline || !showLabel || !hideLabel) {
            return;
        }

        showLabel.style.display = 'none';
        toggle.addEventListener('click', function() {
            const isHidden = outline.style.display === 'none';
            outline.style.display = isHidden ? '' : 'none';
            showLabel.style.display = isHidden ? 'none' : '';
            hideLabel.style.display = isHidden ? '' : 'none';
        });
    };

    return {
        init: init
    };
});
