<?php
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
 * Institutional account management and Moodle Portfolios status helper.
 *
 * @package    mod_portafoliomauri
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_portafoliomauri;

defined('MOODLE_INTERNAL') || die();

/**
 * Helper class for teacher institutional accounts and Moodle 5.3 Portfolio integration.
 */
class institutional_account {

    /** @var string[] Personal/freemail domains rejected when institutional-only mode is enabled. */
    private const FREEMAIL_DOMAINS = array(
        'gmail.com',
        'googlemail.com',
        'hotmail.com',
        'hotmail.es',
        'hotmail.co.uk',
        'outlook.com',
        'outlook.es',
        'live.com',
        'msn.com',
        'yahoo.com',
        'yahoo.es',
        'yahoo.co.uk',
        'icloud.com',
        'me.com',
        'mac.com',
        'proton.me',
        'protonmail.com',
        'gmx.com',
        'gmx.net',
        'aol.com',
        'mail.com',
        'yandex.com',
        'zoho.com',
    );

    /**
     * Returns supported institutional provider options.
     *
     * @return array
     */
    public static function get_providers(): array {
        return array(
            'institutional' => get_string('provider_institutional', 'mod_portafoliomauri'),
            'googledrive' => get_string('provider_googledrive', 'mod_portafoliomauri'),
            'onedrive' => get_string('provider_onedrive', 'mod_portafoliomauri'),
            'nextcloud' => get_string('provider_nextcloud', 'mod_portafoliomauri'),
            'mahara' => get_string('provider_mahara', 'mod_portafoliomauri'),
        );
    }

    /**
     * Validates that an email address is a valid institutional account.
     *
     * @param string $email
     * @return array{0: bool, 1: string|null, 2: string|null} [isvalid, errorstringkey, extra]
     */
    public static function validate_email(string $email): array {
        $email = trim(strtolower($email));
        if ($email === '' || !validate_email($email)) {
            return array(false, 'invalidemail', null);
        }

        $atpos = strrpos($email, '@');
        if ($atpos === false) {
            return array(false, 'invalidemail', null);
        }
        $domain = substr($email, $atpos + 1);

        $blockfreemail = get_config('portafoliomauri', 'blockfreemail');
        if ($blockfreemail === false || !empty($blockfreemail)) {
            if (in_array($domain, self::FREEMAIL_DOMAINS, true)) {
                return array(false, 'errorfreemailnotallowed', $domain);
            }
        }

        $allowedraw = trim((string)get_config('portafoliomauri', 'institutionaldomains'));
        if ($allowedraw !== '') {
            $patterns = preg_split('/[\s,;]+/', strtolower($allowedraw), -1, PREG_SPLIT_NO_EMPTY);
            $matched = false;
            foreach ($patterns as $pattern) {
                $pattern = ltrim($pattern, '@*.');
                if ($pattern === '') {
                    continue;
                }
                if ($domain === $pattern || str_ends_with($domain, '.' . $pattern)) {
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                return array(false, 'errordomainnotallowed', $allowedraw);
            }
        }

        return array(true, null, null);
    }

    /**
     * Detects whether an institutional email uses Microsoft 365 (OneDrive/Outlook) or Google Workspace (Google Drive).
     *
     * @param string $email
     * @param string $selectedprovider
     * @return string 'onedrive', 'googledrive', or 'both'
     */
    public static function detect_cloud_provider(string $email, string $selectedprovider = 'institutional'): string {
        if ($selectedprovider === 'onedrive' || $selectedprovider === 'googledrive') {
            return $selectedprovider;
        }

        $email = trim(strtolower($email));
        $atpos = strrpos($email, '@');
        if ($atpos === false) {
            return 'both';
        }
        $domain = substr($email, $atpos + 1);
        if ($domain === '') {
            return 'both';
        }

        if (preg_match('/^(outlook|office|live|hotmail|msn)\./', $domain) || str_contains($domain, 'microsoft')) {
            return 'onedrive';
        }
        if (preg_match('/^(gmail|googlemail|google)\./', $domain)) {
            return 'googledrive';
        }

        if (function_exists('getmxrr')) {
            $mxhosts = array();
            if (@getmxrr($domain, $mxhosts) && !empty($mxhosts)) {
                $mxjoined = strtolower(implode(' ', $mxhosts));
                if (str_contains($mxjoined, 'outlook.com') || str_contains($mxjoined, 'microsoft') || str_contains($mxjoined, 'hotmail.com')) {
                    return 'onedrive';
                }
                if (str_contains($mxjoined, 'google.com') || str_contains($mxjoined, 'googlemail.com')) {
                    return 'googledrive';
                }
            }
        }

        return 'both';
    }

    /**
     * Returns the direct cloud destination URL tailored to the teacher's institutional account.
     *
     * @param string $provider 'onedrive' or 'googledrive'
     * @param string $email
     * @return string
     */
    public static function get_cloud_destination_url(string $provider, string $email): string {
        $encoded = rawurlencode(trim($email));
        if ($provider === 'onedrive') {
            return 'https://www.office.com/launch/onedrive?login_hint=' . $encoded;
        }
        return 'https://drive.google.com/drive/u/?authuser=' . $encoded;
    }

    /**
     * Returns prefill defaults for the institutional account form from the user's Moodle profile and site record.
     *
     * @param int $userid
     * @return array{accountemail: string, accountname: string, institution: string}
     */
    public static function get_user_system_defaults(int $userid): array {
        global $SITE, $USER;

        $userrecord = \core_user::get_user(
            $userid,
            'id, email, firstname, lastname, firstnamephonetic, lastnamephonetic, middlename, alternatename, institution',
            IGNORE_MISSING
        );
        if (!$userrecord && !empty($USER->id) && (int)$USER->id === $userid) {
            $userrecord = $USER;
        }

        $email = $userrecord ? trim((string)($userrecord->email ?? '')) : '';
        $name = $userrecord ? trim(fullname($userrecord)) : trim(fullname($USER));
        $institution = $userrecord ? trim((string)($userrecord->institution ?? '')) : '';

        if ($institution === '' && !empty($SITE->fullname)) {
            $institution = trim(format_string($SITE->fullname, true, array('context' => \context_system::instance())));
        }

        return array(
            'accountemail' => $email,
            'accountname' => $name,
            'institution' => $institution,
        );
    }

    /**
     * Returns all institutional accounts configured by a user.
     *
     * @param int $userid
     * @return \stdClass[]
     */
    public static function get_accounts(int $userid): array {
        global $DB;

        return $DB->get_records(
            'portafoliomauri_accounts',
            array('userid' => $userid),
            'isdefault DESC, timemodified DESC, id DESC'
        );
    }

    /**
     * Returns the user's active/default institutional account, or null if none exists.
     *
     * @param int $userid
     * @return \stdClass|null
     */
    public static function get_default_account(int $userid): ?\stdClass {
        global $DB;

        $records = $DB->get_records(
            'portafoliomauri_accounts',
            array('userid' => $userid),
            'isdefault DESC, timemodified DESC, id DESC',
            '*',
            0,
            1
        );
        if (!$records) {
            return null;
        }
        return reset($records);
    }

    /**
     * Saves (creates or updates) an institutional account for a user.
     *
     * @param int $userid
     * @param \stdClass $data
     * @return \stdClass
     */
    public static function save_account(int $userid, \stdClass $data): \stdClass {
        global $DB;

        $email = trim(strtolower((string)$data->accountemail));
        list($valid, $errkey, $errdata) = self::validate_email($email);
        if (!$valid) {
            $component = ($errkey === 'invalidemail') ? 'moodle' : 'mod_portafoliomauri';
            throw new \moodle_exception($errkey, $component, '', $errdata);
        }

        $providers = self::get_providers();
        $provider = (!empty($data->provider) && isset($providers[$data->provider])) ? $data->provider : 'institutional';
        $now = time();
        $hasany = $DB->record_exists('portafoliomauri_accounts', array('userid' => $userid));
        $isdefault = !empty($data->isdefault) || !$hasany ? 1 : 0;

        if ($isdefault) {
            $DB->set_field('portafoliomauri_accounts', 'isdefault', 0, array('userid' => $userid));
        }

        if (!empty($data->id)) {
            $record = $DB->get_record('portafoliomauri_accounts', array(
                'id' => (int)$data->id,
                'userid' => $userid,
            ), '*', MUST_EXIST);
            $record->accountemail = $email;
            $record->accountname = trim((string)($data->accountname ?? ''));
            $record->provider = $provider;
            $record->institution = trim((string)($data->institution ?? ''));
            $record->isdefault = $isdefault;
            $record->timemodified = $now;
            $DB->update_record('portafoliomauri_accounts', $record);
        } else {
            $record = (object)array(
                'userid' => $userid,
                'accountemail' => $email,
                'accountname' => trim((string)($data->accountname ?? '')),
                'provider' => $provider,
                'institution' => trim((string)($data->institution ?? '')),
                'isdefault' => $isdefault,
                'timecreated' => $now,
                'timemodified' => $now,
            );
            $record->id = $DB->insert_record('portafoliomauri_accounts', $record);
        }

        return $record;
    }

    /**
     * Marks an institutional account as the active default for the user.
     *
     * @param int $userid
     * @param int $accountid
     * @return void
     */
    public static function set_default(int $userid, int $accountid): void {
        global $DB;

        $DB->get_record('portafoliomauri_accounts', array('id' => $accountid, 'userid' => $userid), 'id', MUST_EXIST);
        $DB->set_field('portafoliomauri_accounts', 'isdefault', 0, array('userid' => $userid));
        $DB->set_field('portafoliomauri_accounts', 'isdefault', 1, array('id' => $accountid, 'userid' => $userid));
    }

    /**
     * Deletes a user's institutional account and promotes another account to default if needed.
     *
     * @param int $userid
     * @param int $accountid
     * @return void
     */
    public static function delete_account(int $userid, int $accountid): void {
        global $DB;

        $record = $DB->get_record('portafoliomauri_accounts', array('id' => $accountid, 'userid' => $userid), '*', MUST_EXIST);
        $DB->delete_records('portafoliomauri_accounts', array('id' => $record->id, 'userid' => $userid));

        if (!empty($record->isdefault)) {
            $next = self::get_default_account($userid);
            if ($next) {
                $DB->set_field('portafoliomauri_accounts', 'isdefault', 1, array('id' => $next->id));
            }
        }
    }

    /**
     * Enforces institutional account requirement for teacher exports when configured by site admin.
     *
     * @param int $userid
     * @param int $cmid
     * @param bool $redirectonmissing
     * @return \stdClass|null
     */
    public static function enforce_if_required(int $userid, int $cmid, bool $redirectonmissing = false): ?\stdClass {
        $account = self::get_default_account($userid);
        if (!empty(get_config('portafoliomauri', 'requireinstitutional')) && !$account) {
            $url = new \moodle_url('/mod/portafoliomauri/institutionalaccount.php', array('id' => $cmid));
            if ($redirectonmissing) {
                redirect($url, get_string('institutionalaccountrequired', 'mod_portafoliomauri'), null, \core\output\notification::NOTIFY_WARNING);
            }
            throw new \moodle_exception('institutionalaccountrequired', 'mod_portafoliomauri', $url);
        }
        return $account;
    }

    /**
     * Inspects Moodle core Portfolios subsystem status and user-visible instances (Moodle 5.3 Portfolios API).
     *
     * @param int $userid
     * @return array{enabled: bool, instances: array}
     */
    public static function get_moodle_portfolios_status(int $userid): array {
        global $CFG;

        $enabled = !empty($CFG->enableportfolios);
        $instancesinfo = array();

        if ($enabled) {
            require_once($CFG->libdir . '/portfoliolib.php');
            $instances = portfolio_instances(true, false);
            foreach ($instances as $instance) {
                $hidden = (bool)$instance->get_user_config('visible', $userid) === false
                    && $instance->get_user_config('visible', $userid) !== null;
                $instancesinfo[] = array(
                    'id' => (int)$instance->get('id'),
                    'name' => $instance->get('name'),
                    'plugin' => $instance->get('plugin'),
                    'visibletouser' => !$hidden,
                );
            }
        }

        return array(
            'enabled' => $enabled,
            'instances' => $instancesinfo,
        );
    }
}
