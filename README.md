Portfolio Mauri (`mod_portafoliomauri`) for Moodle 4.5 LTS – 5.3 LTS
=====================================================================

Based on `mod_giportfolio` (Synergy Learning / Davo Smith / Manolescu Dorel) and the Book module for Moodle - Copyright (C) 2004-2011 Petr Skoda (http://skodak.org/).
Modernized, extended, and maintained for Moodle 4.5 LTS – 5.3 LTS (PHP 8.2–8.4): Copyright (C) 2026-2036 Ing. Carlos Zevallos.

This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details: http://www.gnu.org/copyleft/gpl.html

Overview
--------

`mod_portafoliomauri` allows students to build structured portfolios across chapters and subchapters defined by the teacher, upload attachments, share entries with peers (optional), and receive teacher feedback and grades.

Key Features & Improvements
---------------------------

* **Moodle 4.5 LTS – 5.3 LTS & PHP 8.2–8.4 compatibility**:
  * Clean Frankenstyle component `mod_portafoliomauri` (`portafoliomauri/`) with subplugin type `portafoliomauritool` (`export`, `print`).
  * Uses `\core_user\fields`, `\core_external\external_api`, `FEATURE_MOD_PURPOSE => MOD_PURPOSE_ASSESSMENT`, `FEATURE_SHOW_DESCRIPTION`, `pix/monologo.svg`, and Boost secondary navigation.
  * Native ES6/AMD modules (`mod_portafoliomauri/toc`, `mod_portafoliomauri/outline`) replacing legacy YUI2 TreeView and raw jQuery.
* **Teacher Institutional Account & Moodle 5.3 Portfolios Integration**:
  * Teachers can register institutional accounts (`institutionalaccount.php`) with automatic prefill of email, full name, and institution from their Moodle user profile / site record (`institutional_account::get_user_system_defaults`) plus strict domain validation (`blockfreemail`, `institutionaldomains`, `requireinstitutional`).
  * Implements `portafoliomauri_portfolio_caller extends portfolio_module_caller_base` and `portfolio_add_button` for exporting individual or bulk all-student portfolios directly to Moodle Portfolios (Google Drive, OneDrive, Nextcloud, Mahara, File download), alongside single-student and consolidated multi-student ZIP downloads (`submissions.php`, `tool/export/zipportafoliomauri.php`) and institutional Drive shortcuts.
* **Always-Visible Boost Teacher Editing UI**:
  * Persistent teacher chapter editing toolbar on `viewportafoliomauri.php` (Edit chapter & instructions, Add chapter, Add subchapter, Show/Hide, Delete), compact 16px Flexbox TOC action icons (`locallib.php`, `styles.css`), and clean drawer rendering without "+ Add a block" clutter.
* **Web Services / External API (`db/services.php`, `classes/external/`)**:
  * 10 external functions covering portfolios, chapters, contributions, grading, and institutional accounts.
* **Privacy API (GDPR) & Custom Activity Completion**:
  * Full `classes/privacy/provider.php` (`core_userlist_provider`) and `classes/completion/custom_completion.php` (`completioncontributions`).
* **Multilingual**:
  * Complete English (`en`) and Spanish (`es`) language packs.
