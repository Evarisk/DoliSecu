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
 * \file    admin/moduledeployment.php
 * \ingroup dolisecu
 * \brief   Page to open the module installation for one hour
 */

// Load DoliSecu environment
if (file_exists('../dolisecu.main.inc.php')) {
    require_once __DIR__ . '/../dolisecu.main.inc.php';
} elseif (file_exists('../../dolisecu.main.inc.php')) {
    require_once __DIR__ . '/../../dolisecu.main.inc.php';
} else {
    die('Include of dolisecu main fails');
}

// Load DoliSecu libraries
require_once __DIR__ . '/../lib/dolisecu.lib.php';
require_once __DIR__ . '/../class/dolisecumoduledeployment.class.php';

// Global variables definitions
global $conf, $db, $langs, $user;

// Load translation files required by the page
$langs->loadLangs(['admin', 'dolisecu@dolisecu']);

// Get parameters
$action = GETPOST('action', 'aZ09');

// Initialize technical objects
$deployment = new DoliSecuModuleDeployment($db);

// Security check - Administrators only, as the page of Dolibarr that installs the modules
if (isModEnabled('dolisecu') < 1 || !$user->admin) {
    accessforbidden();
}

/*
 * Actions
 */

if ($action == 'open_deployment') {
    if ($deployment->open($user, GETPOST('code', 'alphanohtml', 2)) > 0) {
        setEventMessages($langs->trans('DoliSecuModuleDeploymentOpened'), []);
    } else {
        setEventMessages($deployment->error, [], 'errors');
    }
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

if ($action == 'close_deployment') {
    $deployment->close($user);
    setEventMessages($langs->trans('DoliSecuModuleDeploymentClosed'), []);
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

/*
 * View
 */

$title   = $langs->trans('DoliSecuModuleDeployment');
$helpUrl = 'FR:Module_DoliSecu';

llxHeader('', $title, $helpUrl);

// Subheader
$linkBack = '<a href="' . DOL_URL_ROOT . '/admin/modules.php' . '">' . $langs->trans('BackToModuleList') . '</a>';
print load_fiche_titre($title, $linkBack, 'title_setup');

// Configuration header
$head = dolisecuAdminPrepareHead();
print dol_get_fiche_head($head, 'moduledeployment', $title, 0, 'dolisecu_color@dolisecu');

if (!DoliSecuModuleDeployment::isLocked()) {
    print '<div class="info">' . $langs->trans('DoliSecuModuleDeploymentNotLocked') . '</div>';
} elseif (DoliSecuModuleDeployment::getKey($user) === '') {
    print '<div class="warning">' . $langs->trans('DoliSecuModuleDeploymentNotAllowed') . '</div>';
} else {
    $windowEnd = $deployment->getWindowEnd($user);

    print '<form method="POST" action="' . $_SERVER['PHP_SELF'] . '" class="center">';
    print '<input type="hidden" name="token" value="' . newToken() . '">';
    if ($windowEnd > 0) {
        print '<input type="hidden" name="action" value="close_deployment">';
        print '<div class="info">' . $langs->trans('DoliSecuModuleDeploymentOpenUntil', dol_print_date($windowEnd, 'hour', 'tzuserrel')) . '</div>';
        print '<a class="butAction" href="' . DOL_URL_ROOT . '/admin/modules.php?mode=deploy">' . $langs->trans('DoliSecuModuleDeploymentInstall') . '</a>';
        print '<input type="submit" class="button button-cancel" value="' . $langs->trans('DoliSecuModuleDeploymentClose') . '">';
    } else {
        print '<input type="hidden" name="action" value="open_deployment">';
        print '<div class="opacitymedium marginbottomonly">' . $langs->trans('DoliSecuModuleDeploymentDesc') . '</div>';
        print '<label for="code">' . $langs->trans('DoliSecuModuleDeploymentCode') . '</label> ';
        print '<input type="text" id="code" name="code" class="maxwidth100" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required autofocus> ';
        print '<input type="submit" class="button" value="' . $langs->trans('DoliSecuModuleDeploymentOpen') . '">';
    }
    print '</form>';
}

// History
$lines = $deployment->fetchLast(20);
if (!empty($lines)) {
    print load_fiche_titre($langs->trans('DoliSecuModuleDeploymentHistory'), '', '');
    print '<div class="div-table-responsive-no-min">';
    print '<table class="noborder centpercent">';
    print '<tr class="liste_titre"><td>' . $langs->trans('Date') . '</td><td>' . $langs->trans('User') . '</td><td>' . $langs->trans('IP') . '</td><td>' . $langs->trans('Event') . '</td><td>' . $langs->trans('Comment') . '</td></tr>';
    foreach ($lines as $line) {
        print '<tr class="oddeven">';
        print '<td class="nowraponall">' . dol_print_date($db->jdate($line->datec), 'dayhour', 'tzuserrel') . '</td>';
        print '<td>' . dol_escape_htmltag($line->login) . '</td>';
        print '<td>' . dol_escape_htmltag($line->ip) . '</td>';
        print '<td class="nowraponall">' . $langs->trans('DoliSecuModuleDeploymentStatus' . ucfirst($line->status)) . '</td>';
        print '<td class="wordbreak">' . dol_escape_htmltag((string) $line->note) . '</td>';
        print '</tr>';
    }
    print '</table>';
    print '</div>';
}

// Page end
print dol_get_fiche_end();
llxFooter();
$db->close();
