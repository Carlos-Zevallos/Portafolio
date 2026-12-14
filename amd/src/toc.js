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
 * Collapsible TOC tree module for mod_portafoliomauri (replaces legacy yui2-treeview).
 *
 * @module     mod_portafoliomauri/toc
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {
    'use strict';

    /**
     * Initialize collapsible TOC tree.
     */
    const init = function() {
        const toc = document.getElementById('portafoliomauri-toc');
        if (!toc) {
            return;
        }

        const topList = toc.querySelector('ul');
        if (!topList) {
            return;
        }

        const items = topList.children;
        for (let i = 0; i < items.length; i++) {
            const li = items[i];
            const sublist = li.querySelector('ul');
            if (!sublist) {
                continue;
            }

            const isExpanded = li.classList.contains('expanded');
            sublist.style.display = isExpanded ? '' : 'none';

            const toggle = document.createElement('button');
            toggle.type = 'button';
            toggle.className = 'portafoliomauri-toc-toggle btn btn-link btn-sm p-0 mr-1';
            toggle.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
            toggle.setAttribute('aria-label', isExpanded ? 'Collapse' : 'Expand');
            toggle.textContent = isExpanded ? '▾' : '▸';

            toggle.addEventListener('click', function(e) {
                e.preventDefault();
                const expanded = toggle.getAttribute('aria-expanded') === 'true';
                const nextState = !expanded;
                toggle.setAttribute('aria-expanded', nextState ? 'true' : 'false');
                toggle.setAttribute('aria-label', nextState ? 'Collapse' : 'Expand');
                toggle.textContent = nextState ? '▾' : '▸';
                li.classList.toggle('expanded', nextState);
                sublist.style.display = nextState ? '' : 'none';
            });

            li.insertBefore(toggle, li.firstChild);
        }
    };

    return {
        init: init
    };
});
