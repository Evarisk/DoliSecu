<?php
/* Copyright (C) 2026 EVARISK <technique@evarisk.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    class/dolisecumoduledeployment.class.php
 * \ingroup dolisecu
 * \brief   Temporary opening of the module installation, for named people
 */

require_once __DIR__ . '/dolisecutotp.class.php';

/**
 * Class DoliSecuModuleDeployment
 *
 * Dolibarr refuses to install a module while installmodules.lock is in the documents directory. That
 * file stays where it is: this class only tells whether the current session is allowed to go through,
 * for one hour, once its user gave a one-time code.
 *
 * Who is allowed is read in conf.php, out of reach of somebody who only got an administrator account:
 *     $dolisecu_module_deployers   = ['login' => 'KEY IN BASE32'];
 *     $dolisecu_module_alert_email = 'security@example.com';
 */
class DoliSecuModuleDeployment
{
    /**
     * Duration of an opening, in seconds
     */
    const WINDOW_SECONDS = 3600;

    /**
     * Wrong codes accepted from a user before a pause
     */
    const MAX_WRONG_CODES = 5;

    /**
     * Duration of that pause, in seconds
     */
    const PAUSE_SECONDS = 900;

    /**
     * Former versions kept for each module
     */
    const KEPT_ARCHIVES = 5;

    /**
     * Session key holding the id of the opening
     */
    const SESSION_KEY = 'dolisecu_module_deployment';

    /**
     * @var DoliDB Database handler
     */
    public $db;

    /**
     * @var string Error message, translated
     */
    public $error = '';

    /**
     * @var string Table of the openings, refusals and installations
     */
    private $table;

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct(DoliDB $db)
    {
        $this->db    = $db;
        $this->table = $db->prefix() . 'dolisecu_module_deployment';
    }

    /**
     * Is the module installation closed on this Dolibarr?
     *
     * @return bool
     */
    public static function isLocked(): bool
    {
        return file_exists(DOL_DATA_ROOT . '/installmodules.lock');
    }

    /**
     * Key of a user allowed to open the module installation
     *
     * @param  User   $user User
     * @return string       Key in base32, empty when the user is not allowed
     */
    public static function getKey(User $user): string
    {
        global $dolisecu_module_deployers;

        if (empty($user->admin) || empty($user->login) || !is_array($dolisecu_module_deployers)) {
            return '';
        }

        $keys = array_change_key_case($dolisecu_module_deployers);
        $key  = (string) ($keys[strtolower($user->login)] ?? '');
        if ($key !== '' && DoliSecuTotp::decodeKey($key) === '') {
            dol_syslog(__METHOD__ . ' key of ' . $user->login . ' in conf.php is too short, ignored', LOG_ERR);
            return '';
        }

        return $key;
    }

    /**
     * End of the opening granted to the current session
     *
     * @param  User $user Current user
     * @return int        Unix timestamp, 0 when the installation is closed
     */
    public function getWindowEnd(User $user): int
    {
        if (empty($_SESSION[self::SESSION_KEY]) || self::getKey($user) === '') {
            return 0;
        }

        $sql  = 'SELECT date_end FROM ' . $this->table;
        $sql .= ' WHERE rowid = ' . ((int) $_SESSION[self::SESSION_KEY]);
        $sql .= " AND login = '" . $this->db->escape($user->login) . "'";
        $sql .= " AND status = 'open' AND date_end > '" . $this->db->idate(dol_now()) . "'";
        $resql = $this->db->query($sql);
        $obj   = $resql ? $this->db->fetch_object($resql) : null;

        return $obj ? (int) $this->db->jdate($obj->date_end) : 0;
    }

    /**
     * Open the installation for the current session
     *
     * @param  User   $user Current user
     * @param  string $code One-time code received
     * @return int          1 if opened, -1 if refused
     */
    public function open(User $user, string $code): int
    {
        global $langs;

        $key = self::getKey($user);
        if ($key === '') {
            $this->error = $langs->transnoentitiesnoconv('DoliSecuModuleDeploymentNotAllowed');
            return -1;
        }

        $wrongCodes = $this->countWrongCodes($user);
        if ($wrongCodes >= self::MAX_WRONG_CODES) {
            $this->error = $langs->transnoentitiesnoconv('DoliSecuModuleDeploymentTooManyCodes', self::PAUSE_SECONDS / 60);
            return -1;
        }

        // A code is good once: an older one, or the same again, is refused.
        $step = DoliSecuTotp::findStep($key, $code, time());
        if ($step > $this->getLastStep($user)) {
            $id = $this->record($user, 'open', '', $step);
            if ($id > 0) {
                $_SESSION[self::SESSION_KEY] = $id;
                $this->alert($user, 'DoliSecuModuleDeploymentAlertOpen');
                return 1;
            }
        }

        $this->record($user, 'code');
        if ($wrongCodes + 1 >= self::MAX_WRONG_CODES) {
            $this->alert($user, 'DoliSecuModuleDeploymentAlertCodes');
        }
        $this->error = $langs->transnoentitiesnoconv('DoliSecuModuleDeploymentWrongCode');

        return -1;
    }

    /**
     * Close the installation before the end of the hour
     *
     * @param  User $user Current user
     * @return void
     */
    public function close(User $user): void
    {
        if ($this->getWindowEnd($user) > 0) {
            $this->db->query('UPDATE ' . $this->table . " SET date_end = '" . $this->db->idate(dol_now()) . "' WHERE rowid = " . ((int) $_SESSION[self::SESSION_KEY]));
            $this->record($user, 'close');
        }
        unset($_SESSION[self::SESSION_KEY]);
    }

    /**
     * Check the package received, and keep the version in place, before Dolibarr installs it
     *
     * Dolibarr deletes the directory of the module before copying the new one, without a copy.
     *
     * @param  User                $user Current user
     * @param  array<string,mixed> $file Package received, entry of $_FILES
     * @return int                       1 if Dolibarr can go on, -1 if the installation is refused
     */
    public function prepareInstall(User $user, array $file): int
    {
        global $langs;

        $package = (string) preg_replace('/\s*\(\d+\)\.zip$/i', '.zip', basename((string) ($file['name'] ?? '')));
        $path    = (string) ($file['tmp_name'] ?? '');
        if ($package === '' || $path === '') {
            // Nothing received: Dolibarr has its own message.
            return 1;
        }

        // Same rule as Dolibarr to get the directory from the name of the package.
        $module    = (string) preg_replace('/-[0-9][0-9.]*\.zip$/i', '', str_replace('module_', '', $package));
        $directory = DOL_DOCUMENT_ROOT . '/custom/' . $module;

        if (!preg_match('/^\w+$/', $module)) {
            $this->error = $langs->transnoentitiesnoconv('DoliSecuModuleDeploymentBadName', $package);
        } elseif (strtolower($module) == 'dolisecu' || is_link($directory) || file_exists($directory . '/.git')) {
            $this->error = $langs->transnoentitiesnoconv('DoliSecuModuleDeploymentManaged', $module);
        } elseif (!self::isSinglePackage($path)) {
            $this->error = $langs->transnoentitiesnoconv('DoliSecuModuleDeploymentBadPackage', $package);
        } elseif (is_dir($directory) && $this->archive($module, $directory) < 0) {
            $this->error = $langs->transnoentitiesnoconv('DoliSecuModuleDeploymentNoArchive', $module);
        }

        if ($this->error !== '') {
            $this->record($user, 'refused', $this->error);
            return -1;
        }

        $this->record($user, 'install', $package . ' sha256:' . hash_file('sha256', $path));
        $this->alert($user, 'DoliSecuModuleDeploymentAlertInstall', $package);

        return 1;
    }

    /**
     * Last openings, refusals and installations
     *
     * @param  int           $limit Number of lines
     * @return array<object>
     */
    public function fetchLast(int $limit): array
    {
        $lines = [];
        $resql = $this->db->query('SELECT login, ip, datec, status, note FROM ' . $this->table . ' ORDER BY rowid DESC' . $this->db->plimit($limit));
        while ($resql && ($obj = $this->db->fetch_object($resql))) {
            $lines[] = $obj;
        }

        return $lines;
    }

    /**
     * Can the package be read, and does it hold one module only?
     *
     * A metapackage makes Dolibarr replace several modules, out of sight of the checks above.
     *
     * @param  string $path Package
     * @return bool
     */
    private static function isSinglePackage(string $path): bool
    {
        if (!class_exists('ZipArchive')) {
            return false;
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return false;
        }

        $single = $zip->locateName('metapackage.conf', ZipArchive::FL_NOCASE | ZipArchive::FL_NODIR) === false;
        $zip->close();

        return $single;
    }

    /**
     * Keep the version in place of a module, out of the directory served by the web
     *
     * @param  string $module    Module
     * @param  string $directory Its directory
     * @return int               1 if OK, -1 if KO
     */
    private function archive(string $module, string $directory): int
    {
        global $conf;

        require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';

        // Under the documents of the administrators, the only ones Dolibarr lets download from there.
        $archives = $conf->admin->dir_output . '/dolisecu_modules';
        $archive  = $archives . '/' . $module . '-' . dol_print_date(dol_now(), '%Y%m%d%H%M%S') . '.zip';
        dol_mkdir($archives);
        if (dol_compress_dir($directory, $archive, 'zip', '', $module) <= 0 || !is_file($archive)) {
            dol_syslog(__METHOD__ . ' unable to write ' . $archive, LOG_ERR);
            return -1;
        }

        // The date is in the name: sorted by name, the oldest come first.
        $former = preg_grep('/\/' . preg_quote($module, '/') . '-\d{14}\.zip$/', (array) glob($archives . '/*.zip'));
        foreach (array_slice((array) $former, 0, -self::KEPT_ARCHIVES) as $old) {
            dol_delete_file((string) $old, 1);
        }

        return 1;
    }

    /**
     * Wrong codes given by a user during the last minutes
     *
     * @param  User $user Current user
     * @return int
     */
    private function countWrongCodes(User $user): int
    {
        $sql  = 'SELECT COUNT(*) AS nb FROM ' . $this->table;
        $sql .= " WHERE login = '" . $this->db->escape($user->login) . "' AND status = 'code'";
        $sql .= " AND datec > '" . $this->db->idate(dol_now() - self::PAUSE_SECONDS) . "'";
        $resql = $this->db->query($sql);
        $obj   = $resql ? $this->db->fetch_object($resql) : null;

        // The table cannot be read: no code is accepted.
        return $obj ? (int) $obj->nb : self::MAX_WRONG_CODES;
    }

    /**
     * Step of the last code used by a user
     *
     * @param  User $user Current user
     * @return int
     */
    private function getLastStep(User $user): int
    {
        $resql = $this->db->query('SELECT MAX(totp_step) AS step FROM ' . $this->table . " WHERE login = '" . $this->db->escape($user->login) . "'");
        $obj   = $resql ? $this->db->fetch_object($resql) : null;

        return $obj ? (int) $obj->step : 0;
    }

    /**
     * Record an opening, a refusal or an installation
     *
     * @param  User   $user   Current user
     * @param  string $status 'open', 'close', 'code' (wrong code), 'refused' or 'install'
     * @param  string $note   Detail
     * @param  int    $step   Step of the code used, for an opening
     * @return int            Id of the line, -1 if KO
     */
    private function record(User $user, string $status, string $note = '', int $step = 0): int
    {
        $now  = dol_now();
        $sql  = 'INSERT INTO ' . $this->table . ' (login, ip, datec, date_end, status, totp_step, note) VALUES (';
        $sql .= "'" . $this->db->escape($user->login) . "', ";
        $sql .= "'" . $this->db->escape(dol_trunc(getUserRemoteIP(), 250, 'right', 'UTF-8', 1)) . "', ";
        $sql .= "'" . $this->db->idate($now) . "', ";
        $sql .= $status == 'open' ? "'" . $this->db->idate($now + self::WINDOW_SECONDS) . "', " : 'NULL, ';
        $sql .= "'" . $this->db->escape($status) . "', ";
        $sql .= $step > 0 ? $step . ', ' : 'NULL, ';
        $sql .= "'" . $this->db->escape(dol_trunc($note, 255, 'right', 'UTF-8', 1)) . "')";

        dol_syslog('--- Security: module installation, ' . $status . ' by ' . $user->login . ' ' . $note, LOG_NOTICE);
        if (!$this->db->query($sql)) {
            dol_syslog(__METHOD__ . ' ' . $this->db->lasterror(), LOG_ERR);
            return -1;
        }

        return (int) $this->db->last_insert_id($this->table);
    }

    /**
     * Send a mail to the address set in conf.php, if any
     *
     * @param  User   $user   Current user
     * @param  string $key    Translation key of the event
     * @param  string $detail Detail
     * @return void
     */
    private function alert(User $user, string $key, string $detail = ''): void
    {
        global $dolisecu_module_alert_email, $langs;

        if (empty($dolisecu_module_alert_email)) {
            return;
        }

        require_once DOL_DOCUMENT_ROOT . '/core/class/CMailFile.class.php';

        $event   = $langs->transnoentitiesnoconv($key, $detail);
        $message = $langs->transnoentitiesnoconv('DoliSecuModuleDeploymentAlertMessage', $event, $user->login, getUserRemoteIP(), DOL_MAIN_URL_ROOT);
        $from    = getDolGlobalString('MAIN_MAIL_EMAIL_FROM', $dolisecu_module_alert_email);
        $mail    = new CMailFile('[' . getDolGlobalString('MAIN_INFO_SOCIETE_NOM') . '] ' . $event, $dolisecu_module_alert_email, $from, $message);
        if (!$mail->sendfile()) {
            // Never a reason to refuse: the line recorded in the table is the reference.
            dol_syslog(__METHOD__ . ' ' . $mail->error, LOG_ERR);
        }
    }
}
