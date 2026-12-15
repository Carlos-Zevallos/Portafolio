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
 * portafoliomauri module language strings
 *
 * @package    mod_portafoliomauri
 * @copyright 2012 Synergy Learning / Manolescu Dorel based on book module
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['addafter'] = 'Add new chapter';
$string['addcontent'] = 'Please enter your instructions to Students';
$string['addcontrib'] = 'Add Contribution';
$string['allusers'] = 'All students';
$string['attachment'] = 'Attachments';
$string['automaticgrading'] = 'Automatic grading';
$string['chapternumber'] = 'Number of Chapters:  ';
$string['chapternumberinit'] = 'Initial number of Chapters:  ';
$string['chapter'] = 'Chapter {$a}';
$string['chapters'] = 'Chapters';
$string['chapterscount'] = 'Chapters';
$string['chaptertitle'] = 'Chapter title';
$string['collapsesubchapters'] = 'Collapse subchapters';
$string['confchapterdelete'] = 'Do you really want to delete this chapter?';
$string['confchapterdeleteall'] = 'Do you really want to delete this chapter and all its subchapters?';
$string['confcontribdelete'] = 'Are you sure that you want to delete this contribution';
$string['content'] = 'Content';
$string['continuecontrib'] = 'Continue Contributing';
$string['contribadded'] = 'Contribution added';
$string['contribaddform'] = 'Add New Contribution ';
$string['contribcontent'] = 'Content';
$string['contribmodform'] = 'Update Contribution ';
$string['contribupdated'] = 'Contribution Updated';
$string['contribution'] = 'contribution';
$string['contributioncount'] = 'Show contribution count';
$string['contributioncount_desc'] = 'For users who can add contributions, this will be displayed on the course page, beside the activity name';
$string['contributions'] = 'Contributions';
$string['contributiontitle'] = 'Title';
$string['courseoverview'] = 'My Course Activity Report';
$string['customtitles'] = 'Custom titles';
$string['customtitles_help'] = 'Chapter titles are displayed automatically only in TOC.';
$string['deletecontribwarning'] = 'This chapter has {$a} contribution(s) - they will be permanently deleted if you continue';
$string['deletecontribwarningsub'] = 'This chapter and subchapters have {$a} contribution(s) - they will be permanently deleted if you continue';
$string['editingchapter'] = 'Editing chapter';
$string['editinguserchapter'] = 'Edit chapter';
$string['edityourchapters'] = 'Edit your chapters';
$string['emailmessagecourse'] = 'inside the course:  ';
$string['emailmessageuser'] = 'A portfolio has been published by the user:  ';
$string['emailsubject'] = 'Portfolio published on your course';
$string['errorchapter'] = 'Error reading portfolio chapter.';
$string['eventchaptercreated'] = 'Chapter created';
$string['eventchapterdeleted'] = 'Chapter deleted';
$string['eventchapterupdated'] = 'Chapter updated';
$string['eventchapterviewed'] = 'Chapter viewed';
$string['exportpdf'] = 'Export to PDF';
$string['exportzip'] = 'Export to ZIP';
$string['faq'] = 'Portfolio FAQ';
$string['faq_help'] = '
**
Please edit the chapter name and content of the default chapters.
Once a student has added contributions you can not add chapters / just modify the template text of existing chapters

Instructions on how to use Portfolio....
';
$string['feedbackupdated'] = '...Feedbacks updated...';
$string['filterlist'] = '<h3>Filter User List</h3>';
$string['portafoliomauri:addinstance'] = 'Add new Portfolio';
$string['portafoliomauri:edit'] = 'Edit portfolio chapters';
$string['portafoliomauri:editportafoliomauris'] = 'Add/edit structure';
$string['portafoliomauri:gradeportafoliomauris'] = 'Grade portfolios';
$string['portafoliomauri:printclassplan'] = 'Print class plans';
$string['portafoliomauri:submitportfolio'] = 'Submit portfolio';
$string['portafoliomauri:view'] = 'Read portfolio';
$string['portafoliomauri:viewportafoliomauris'] = 'View other portfolios';
$string['portafoliomauri:viewhiddenchapters'] = 'View hidden portfolio chapters';
$string['portafoliomauriof'] = 'Portfolio Of: ';
$string['gradesupdated'] = '...Grades updated...';
$string['gradeupdated'] = 'Grade Updated ';
$string['hide'] = 'Hide your contribution from everyone, including faculty';
$string['hideshared'] = 'Hide other students\' contributions';
$string['insertgrade'] = 'Grade Portfolio';
$string['klassenbuchtrainer'] = 'Klassenbuch trainer mode';
$string['klassenbuchtrainer_help'] = 'Enabling this will display the Klassenbuch \'class plan\' feature within each chapter of the portfolio.<br>
This feature can only be selected when the activity is first created.';
$string['lastgrade'] = 'Graded ';
$string['lastmodified'] = 'Last Modified:  ';
$string['lastupdated'] = 'Last Updated:  ';
$string['messageprovider:addentry'] = 'Notification of new Portfolio entries';
$string['modulename'] = 'Portfolio';
$string['modulename_help'] = '<p>The portfolio module allows students to create portfolio contributions, with a structure set by the teacher.</p>
<p>The course teacher(s) are able to create an overall structure for the students\' work via a series of chapters and subchapters, the same as the layout found in the book module.</p>
<p>The course students are then able to add their own contributions based on this structure, which can then be commented on and graded by the course teacher(s).</p>
';
$string['modulenameplural'] = 'Portfolios';
$string['myactivitylink'] = 'Show \'My activity report\'';
$string['name'] = 'Name: ';
$string['navexit'] = 'Exit portfolio';
$string['navnext'] = 'Next';
$string['navprev'] = 'Previous';
$string['nocomments'] = 'Without teacher comments';
$string['nosubmisson'] = 'No Submisson';
$string['notifyaddentry'] = 'Notify teachers of new entries';
$string['notifyaddentry_subject'] = 'New portfolio contribution from {$a}';
$string['notifyaddentry_body'] = 'Hi,

{$a->username} has added a new contribution to \'{$a->chapter}\' in portfolio \'{$a->portfolio}\' in course \'{$a->course}\'.

You can view this contribution at: {$a->link}';
$string['notstarted'] = 'Not started';
$string['notyourchapter'] = 'This user chapter does not belong to you';
$string['numbering'] = 'Chapter numbering';
$string['numbering_help'] = '* None - chapter and subchapter titles are not formatted at all, use if you want to define special numbering styles. For example letters: in chapter title type "A First Chapter", "A.1 Some Subchapter",...
* Numbers - chapters and subchapters are numbered (1, 1.1, 1.2, 2, ...)
* Bullets - subchapters are indented and displayed with bullets
* Indented - subchapters are indented';
$string['numbering0'] = 'None';
$string['numbering1'] = 'Numbers';
$string['numbering2'] = 'Bullets';
$string['numbering3'] = 'Indented';
$string['numberingoptions'] = 'Available numbering options';
$string['numberingoptions_help'] = 'Select numbering options that should be available when creating new portfolios.';
$string['optionalsettings'] = 'Optional settings';
$string['displayoutline'] = 'Display Chapter Outline';
$string['displayoutline_help'] = 'If enabled, an outline is displayed allowing for easy navigation to a specific contribution';
$string['outline'] = 'Outline';
$string['outline_show'] = 'Show';
$string['outline_hide'] = 'Hide';
$string['page-mod-portafoliomauri-x'] = 'Any portfolio module page';
$string['pagesize'] = 'Submissions shown per page';
$string['participantadd'] = 'Participants can add Chapters';
$string['peersharing'] = 'Participants can share contributions with other participants';
$string['peersharing_help'] = 'If enabled, participants can share contributions with others';
$string['pluginadministration'] = 'Portfolio administration';
$string['pluginname'] = 'Portfolio';
$string['printing'] = 'Disable Printing';
$string['printing_help'] = 'Disable Printing';
$string['private'] = 'Private';
$string['publish'] = 'Publish';
$string['publishnotification'] = 'Send Notification on Publish';
$string['publishupdated'] = 'Publish status updated';
$string['quickgrade'] = 'Allow quick grading';
$string['quickgrade_help'] = 'If enabled, multiple assignments can be graded on one page. Add grades and comments then click the "Save all my feedback" button to save all changes for that page.';
$string['saveallfeedback'] = 'Save all';
$string['share'] = 'Share with other students';
$string['show'] = 'Show your contribution to faculty only, not students';
$string['showshared'] = 'Show other students\' contributions';
$string['showtimeofday'] = 'Show time of day on dates';
$string['noshared'] = 'No contributions from other students';
$string['sincelastlogin'] = 'Updated since your last login';
$string['skipintro'] = 'Students skip intro page';
$string['startcontrib'] = 'Start Contributing  ';
$string['stopedit'] = 'Turn off editing';
$string['studentportafoliomauri'] = 'Student portfolios';
$string['studentportafoliomauris'] = '<h2>Student portfolios </h2>';
$string['subchapter'] = 'Subchapter';
$string['submitedporto'] = 'Submitted portfolios:  ';
$string['toc'] = 'Table of contents';
$string['top'] = 'top';
$string['unpublish'] = 'Unpublish';
$string['unshare'] = 'Stop sharing with other students';
$string['updatecontrib'] = 'Update Contribution';
$string['updatefailed'] = 'Update failed';
$string['updating'] = 'Updating...';
$string['upgrade'] = '(Update)';
$string['usergraded'] = 'You have been graded for this activity:  ';
$string['usergradefeedback'] = 'Feedback received:  ';
$string['usertoc'] = 'User table of contents';
$string['view'] = 'View';
$string['viewportafoliomauri'] = 'View Portfolio:  ';
$string['viewtemplate'] = 'View/Edit portfolio template';
$string['visibility'] = 'Visibility';
$string['visibilityexplain'] = 'setting visibility for the contribution';
$string['visibilityexplain_help'] = '
* Show - contribution is visible to non-students
* Hide - contribution is visible only to yourself
';

$string['completioncontributions'] = 'Student must create contributions:';
$string['completioncontributionsgroup'] = 'Require contributions';
$string['completiondetail:contributions'] = 'Make contributions: {$a}';
$string['err_positivenumber'] = 'You must enter a positive integer.';
$string['eventcontributioncreated'] = 'Contribution created';
$string['eventcontributiondeleted'] = 'Contribution deleted';
$string['eventcontributionupdated'] = 'Contribution updated';
$string['eventportfoliograded'] = 'Portfolio graded';
$string['invalidcontributionid'] = 'Invalid contribution ID.';

$string['privacy:metadata:core_comment'] = 'Comments added to portfolio contributions.';
$string['privacy:metadata:core_files'] = 'Files uploaded into portfolio chapters, contributions, and attachments.';
$string['privacy:metadata:portafoliomauri_chapters'] = 'User-created chapters in collaborative portfolios.';
$string['privacy:metadata:portafoliomauri_chapters:content'] = 'The content of the chapter created by the user.';
$string['privacy:metadata:portafoliomauri_chapters:timecreated'] = 'The timestamp when the chapter was created.';
$string['privacy:metadata:portafoliomauri_chapters:timemodified'] = 'The timestamp when the chapter was last modified.';
$string['privacy:metadata:portafoliomauri_chapters:title'] = 'The title of the chapter created by the user.';
$string['privacy:metadata:portafoliomauri_chapters:userid'] = 'The ID of the user who created the chapter.';
$string['privacy:metadata:portafoliomauri_contribs'] = 'Portfolio contributions created by students.';
$string['privacy:metadata:portafoliomauri_contribs:chapterid'] = 'The ID of the chapter the contribution belongs to.';
$string['privacy:metadata:portafoliomauri_contribs:content'] = 'The content of the contribution.';
$string['privacy:metadata:portafoliomauri_contribs:hidden'] = 'Whether the contribution is hidden.';
$string['privacy:metadata:portafoliomauri_contribs:shared'] = 'Whether the contribution is shared with peers.';
$string['privacy:metadata:portafoliomauri_contribs:timecreated'] = 'The timestamp when the contribution was created.';
$string['privacy:metadata:portafoliomauri_contribs:timemodified'] = 'The timestamp when the contribution was last modified.';
$string['privacy:metadata:portafoliomauri_contribs:title'] = 'The title of the contribution.';
$string['privacy:metadata:portafoliomauri_contribs:userid'] = 'The ID of the user who created the contribution.';
$string['privacy:metadata:portafoliomauri_status'] = 'Publish status records for student portfolios.';
$string['privacy:metadata:portafoliomauri_status:status'] = 'The publish status of the student portfolio.';
$string['privacy:metadata:portafoliomauri_status:timecreated'] = 'The timestamp when the status record was created.';
$string['privacy:metadata:portafoliomauri_status:timemodified'] = 'The timestamp when the status record was last modified.';
$string['privacy:metadata:portafoliomauri_status:userid'] = 'The ID of the user associated with the status record.';
$string['privacy:metadata:preference:filter'] = 'User filter preference on the submissions page.';
$string['privacy:metadata:preference:perpage'] = 'Number of submissions shown per page.';
$string['privacy:metadata:preference:quickgrade'] = 'Whether quick grading is enabled on the submissions page.';

$string['activeinstitutionalaccount'] = 'Active institutional account: <strong>{$a->email}</strong> ({$a->provider} - {$a->institution})';
$string['addinstitutionalaccount'] = 'Add or edit institutional account';
$string['allowedinstitutionaldomains'] = 'Allowed institutional domains';
$string['backtosubmissions'] = 'Back to student portfolios';
$string['blockfreemail'] = 'Accept institutional accounts only (block personal webmail)';
$string['blockfreemail_desc'] = 'When enabled, personal email domains (such as gmail.com, hotmail.com, outlook.com, yahoo.com) are rejected so teachers must register an institutional account.';
$string['configuremoodleportfolios'] = 'Configure my Moodle Portfolios (OAuth / Cloud)';
$string['defaultaccount'] = 'Default';
$string['errordomainnotallowed'] = 'The email domain is not in the list of allowed institutional domains: {$a}';
$string['errorfreemailnotallowed'] = 'Personal email domain ({$a}) is not accepted. Please enter an institutional email account.';
$string['eventportfolioexported'] = 'Portfolio exported';
$string['exportpdfshort'] = 'PDF';
$string['exportzipshort'] = 'ZIP';
$string['portafoliomauri:exporttoportfolio'] = 'Export portfolio to Moodle Portfolios';
$string['institutionalaccount'] = 'Institutional account';
$string['institutionalaccountdeleted'] = 'Institutional account deleted.';
$string['institutionalaccountintro'] = 'Register your institutional account to download student portfolios and connect Moodle Portfolios (Google Drive, Microsoft OneDrive, Nextcloud, Mahara, or File download) according to Moodle 5.3 Portfolios.';
$string['institutionalaccountname'] = 'Account holder name';
$string['institutionalaccountrequired'] = 'You must configure an institutional account before downloading or exporting student portfolios.';
$string['institutionalaccountsaved'] = 'Institutional account saved.';
$string['institutionaldomains'] = 'Allowed institutional domains';
$string['institutionaldomains_desc'] = 'Optional comma-separated list of allowed institutional domains or suffixes (for example: university.edu, edu.pe, .edu). Leave empty to accept any non-personal domain.';
$string['institutionalemail'] = 'Institutional email account';
$string['institutionalemail_help'] = 'Enter your institutional email address (e.g. teacher@university.edu). Personal free email domains are rejected when institutional-only mode is enabled.';
$string['institutionalprovider'] = 'Institutional cloud / portfolio service';
$string['institutionalprovider_help'] = 'Select the institutional service linked to your account for downloading and archiving portfolios.';
$string['institutionalsettings'] = 'Teacher institutional account & Portfolios';
$string['institutionalsettings_desc'] = 'Settings controlling institutional accounts required for teachers to download or export portfolios via Moodle Portfolios.';
$string['institutionname'] = 'Institution / Organization';
$string['makedefault'] = 'Set as default';
$string['manageinstitutionalaccount'] = 'Manage institutional account';
$string['moodleportfoliosdisabled_desc'] = 'Moodle core Portfolios are currently disabled on this site. An administrator can enable them in Site administration > Advanced features (enableportfolios) and Site administration > Plugins > Portfolios > Manage portfolios.';
$string['moodleportfoliosenabled_desc'] = 'Moodle Portfolios are enabled on this site. Configure which institutional portfolio destinations (Google Drive, Nextcloud, Mahara, File download) appear in your export options.';
$string['moodleportfoliosintegration'] = 'Moodle 5.3 Portfolios Integration';
$string['noinstitutionalaccount_optional'] = 'No institutional account configured yet. Add your institutional account to identify your downloads and link Moodle Portfolios.';
$string['noinstitutionalaccount_required'] = 'An institutional account is required before downloading student portfolios.';
$string['nomoodleportfoliosactive'] = 'Moodle Portfolios are enabled, but no portfolio plugins are currently active.';
$string['privacy:metadata:portafoliomauri_accounts'] = 'Institutional accounts configured by teachers for portfolio downloads and exports.';
$string['privacy:metadata:portafoliomauri_accounts:accountemail'] = 'The institutional email address of the teacher.';
$string['privacy:metadata:portafoliomauri_accounts:accountname'] = 'The display name of the institutional account holder.';
$string['privacy:metadata:portafoliomauri_accounts:institution'] = 'The institution or organization name.';
$string['privacy:metadata:portafoliomauri_accounts:provider'] = 'The cloud or portfolio provider identifier.';
$string['privacy:metadata:portafoliomauri_accounts:timecreated'] = 'The timestamp when the institutional account was added.';
$string['privacy:metadata:portafoliomauri_accounts:timemodified'] = 'The timestamp when the institutional account was last updated.';
$string['privacy:metadata:portafoliomauri_accounts:userid'] = 'The ID of the teacher who registered the institutional account.';
$string['provider_googledrive'] = 'Google Workspace / Google Drive (Institutional)';
$string['provider_institutional'] = 'Institutional Account / Direct Download';
$string['provider_mahara'] = 'Mahara ePortfolio (Institutional)';
$string['provider_nextcloud'] = 'Nextcloud (Institutional)';
$string['provider_onedrive'] = 'Microsoft 365 / OneDrive (Institutional)';
$string['requireinstitutional'] = 'Require institutional account for teacher downloads';
$string['requireinstitutional_desc'] = 'When enabled, teachers must register a valid institutional account before downloading or exporting student portfolios.';
$string['saveinstitutionalaccount'] = 'Save institutional account';
$string['secondaryaccount'] = 'Secondary';
$string['setdefaultaccount'] = 'Set as active default account';
$string['subplugintype_portafoliomauritool'] = 'Portfolio tool';
$string['subplugintype_portafoliomauritool_plural'] = 'Portfolio tools';
$string['viewportfoliologs'] = 'View portfolio transfer logs';
$string['editchapter'] = 'Edit chapter & instructions';
$string['addchapter'] = 'Add chapter';
$string['addsubchapter'] = 'Add subchapter';
$string['hidechapter'] = 'Hide chapter';
$string['showchapter'] = 'Show chapter';
$string['deletechapter'] = 'Delete chapter';
$string['bulkexportheading'] = 'Bulk export (all students)';
$string['bulkexportzip'] = 'Download all portfolios (Bulk ZIP)';
$string['bulkexportdrive'] = 'Send all directly to institutional Drive';
$string['openinstitutionaldrive'] = 'Open Google Drive ({$a})';
$string['openinstitutionalonedrive'] = 'Open OneDrive ({$a})';
$string['enabledriveintegration'] = 'Enable Moodle Portfolios / Google Drive';
$string['bulkexportdrivehint'] = 'To upload the consolidated ZIP straight into your institutional Drive from Moodle, enable Portfolios (enableportfolios) and the Google Drive portfolio plugin in Site administration, or download the bulk ZIP and open your institutional Drive.';
