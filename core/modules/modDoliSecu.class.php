<?php
/* Copyright (C) 2022-2024 EVARISK <technique@evarisk.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \defgrou dolisecu Module DoliSecu
 * \brief   DoliSecu module descriptor
 *
 * \file    core/modules/modDoliSecu.class.php
 * \ingroup dolisecu
 * \brief   Description and activation file for module DoliSecu
 */

// Load Dolibarr libraries
require_once DOL_DOCUMENT_ROOT . '/core/modules/DolibarrModules.class.php';

/**
 *  Description and activation class for module DoliSecu
 */
class modDoliSecu extends DolibarrModules
{
    /**
     * Constructor. Define names, constants, directories, boxes, permissions
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        global $langs, $conf;
        $this->db = $db;

        $langs->load('dolisecu@dolisecu');

        // Id for module (must be unique)
        $this->numero = 436311;

        // Key text used to identify module (for permissions, menus, etc...)
        $this->rights_class = 'dolisecu';

        // Family can be 'base' (core modules),'crm','financial','hr','projects','products','ecm','technic' (transverse modules),'interface' (link with external tools),'other','...'
        // It is used to group modules by family in module setup page
        $this->family = '';

        // Module position in the family on 2 digits ('01', '10', '20', ...)
        $this->module_position = '';

        // Gives the possibility for the module, to provide his own family info and position of this family (Overwrite $this->family and $this->module_position. Avoid this)
        $this->familyinfo = ['Evarisk' => ['position' => '01', 'label' => $langs->trans('Evarisk')]];
        // Module label (no space allowed), used if translation string 'ModuleDoliSecuName' not found (DoliSecu is name of module)
        $this->name = preg_replace('/^mod/i', '', get_class($this));

        // Module description, used if translation string 'ModuleDoliSecuDesc' not found (DoliSecu is name of module)
        $this->description = $langs->transnoentities('DoliSecuDescription');
        // Used only if file README.md and README-LL.md not found
        $this->descriptionlong = $langs->transnoentities('DoliSecuDescriptionLong');

        // Author
        $this->editor_name = 'Evarisk';
        $this->editor_url  = 'https://evarisk.com/';

        // Possible values for version are: 'development', 'experimental', 'dolibarr', 'dolibarr_deprecated' or a version string like 'x.y.z'
        $this->version = '23.1.0';

        // Url to the file with your last numberversion of this module
        //$this->url_last_version = 'http://www.example.com/versionmodule.txt';

        // Key used in llx_const table to save module status enabled/disabled (where DoliSecu is value of property name of module in uppercase)
        $this->const_name = 'MAIN_MODULE_' . strtoupper($this->name);

        // Name of image file used for this module
        // If file is in theme/yourtheme/img directory under name object_pictovalue.png, use this->picto='pictovalue'
        // If file is in module/img directory under name object_pictovalue.png, use this->picto='pictovalue@module'
        // To use a supported fa-xxx css style of font awesome, use this->picto='xxx'
        $this->picto = 'dolisecu_color@dolisecu';

        // Define some features supported by module (triggers, login, substitutions, menus, css, etc...)
        $this->module_parts = [
            // Set this to 1 if module has its own trigger directory (core/triggers)
            'triggers' => 0,
            // Set this to 1 if module has its own login method file (core/login)
            'login' => 0,
            // Set this to 1 if module has its own substitution function file (core/substitutions)
            'substitutions' => 0,
            // Set this to 1 if module has its own menus handler directory (core/menus)
            'menus' => 0,
            // Set this to 1 if module overwrite template dir (core/tpl)
            'tpl' => 0,
            // Set this to 1 if module has its own barcode directory (core/modules/barcode)
            'barcode' => 0,
            // Set this to 1 if module has its own models directory (core/modules/xxx)
            'models' => 0,
            // Set this to 1 if module has its own printing directory (core/modules/printing)
            'printing' => 0,
            // Set this to 1 if module has its own theme directory (theme)
            'theme' => 0,
            // Set this to relative path of css file if module has its own css file
            'css' => [],
            // Set this to relative path of js file if module must load a js on all pages
            'js' => [],
            // Set here all hooks context managed by module. To find available hook context, make a "grep -r '>initHooks(' *" on source code). You can also set hook context to 'all'
            // login : beforeLoginAuthentication (blocage temporaire, formulaire impose avec le captcha),
            // afterLoginFailed (enregistre l'echec), afterLogin (efface les echecs du compte)
            // adminmodules : doActions (ouvre l'installation de modules a une personne nommee)
            // main : updateSession (le generateur de modules suit le verrou d'installation)
            'hooks' => ['login', 'main', 'adminmodules'],
            // Set this to 1 if features of module are opened to external users
            'moduleforexternal' => 0,
        ];

        // Data directories to create when module is enabled
        // Example: this->dirs = array("/dolisecu/temp","/dolisecu/subdir");
        $this->dirs = ['/dolisecu/temp'];

        // Config pages. Put here list of php page, stored into dolisecu/admin directory, to use to set up module
        $this->config_page_url = ['setup.php@dolisecu'];

        // Dependencies
        // A condition to hide module
        $this->hidden = false;

        // List of module class names as string that must be enabled if this module is enabled. Example: array('always1'=>'modModuleToEnable1','always2'=>'modModuleToEnable2', 'FR1'=>'modModuleToEnableFR'...)
        $this->depends      = [];
        $this->requiredby   = []; // List of module class names as string to disable if this one is disabled. Example: array('modModuleToDisable1', ...)
        $this->conflictwith = []; // List of module class names as string this module is in conflict with. Example: array('modModuleToDisable1', ...)

        // The language file dedicated to your module
        $this->langfiles = ['dolisecu@dolisecu'];

        // Prerequisites
        $this->phpmin                = [7, 4];  // Minimum version of PHP required by module
        $this->need_dolibarr_version = [23, 0]; // Minimum version of Dolibarr required by module
        $this->max_dolibarr_version = [24, 0]; // Maximum version of Dolibarr supported by module

        // Messages at activation
        $this->warnings_activation     = []; // Warning to show when we activate module. array('always'='text') or array('FR'='textfr','MX'='textmx'...)
        $this->warnings_activation_ext = []; // Warning to show when we activate an external module. array('always'='text') or array('FR'='textfr','MX'='textmx'...)
        //$this->automatic_activation = array('FR'=>'DigiBoardWasAutomaticallyActivatedBecauseOfYourCountryChoice');
        //$this->always_enabled = true; // If true, can't be disabled

        // Constants
        // List of particular constants to add when module is enabled (key, 'chaine', value, desc, visible, 'current' or 'allentities', deleteonunactive)
        // Example: $this->const=array(1 => array('DIGIBOARD_MYNEWCONST1', 'chaine', 'myvalue', 'This is a constant to add', 1),
        //                             2 => array('DIGIBOARD_MYNEWCONST2', 'chaine', 'myvalue', 'This is another constant to add', 0, 'current', 1)
        // );
        $i = 0;
        $this->const = [
            // CONST MODULE
            $i++ => ['DOLISECU_VERSION', 'chaine', $this->version, '', 0, 'current'],
            $i++ => ['DOLISECU_DB_VERSION', 'chaine', $this->version, '', 0, 'current'],
            $i++ => ['DOLISECU_SHOW_PATCH_NOTE', 'integer', 1, '', 0, 'current'],
            // Login lock: read before login, when the entity is not known yet, hence all entities.
            $i++ => ['DOLISECU_LOGIN_MAX_ATTEMPTS', 'integer', 5, 'Failed logins allowed per login before a temporary lock (0 = no lock)', 0, 'allentities'],
            $i++ => ['DOLISECU_LOGIN_LOCK_MINUTES', 'integer', 15, 'Duration of the lock after too many failed logins', 0, 'allentities'],
            // URL login allowlist: read before login, when the entity is not known yet, hence all entities. Empty = nobody allowed.
            $i   => ['DOLISECU_URL_LOGIN_ALLOWED_LOGINS', 'chaine', '', 'Logins allowed to authenticate via URL parameters even when captcha is on (comma separated)', 0, 'allentities'],
        ];

        if (!isset($conf->dolisecu) || !isset($conf->dolisecu->enabled)) {
            $conf->dolisecu          = new stdClass();
            $conf->dolisecu->enabled = 0;
        }

        // Array to add new pages in new tabs
        $this->tabs = [];

        // Dictionaries
        $this->dictionaries = [];

        // Boxes/Widgets
        // Add here list of php file(s) stored in dolisecu/core/boxes that contains a class to show a widget
        $this->boxes = [];

        // Cronjobs (List of cron jobs entries to add when module is enabled)
        // unit_frequency must be 60 for minute, 3600 for hour, 86400 for day, 604800 for week
        $this->cronjobs = [];

        // Permissions provided by this module
        $this->rights = [];
        $r = 0;

        /* DOLISECU PERMISSIONS */
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->trans('LireDoliSecu');
        $this->rights[$r][4] = 'lire';
        $this->rights[$r][5] = 1;
        $r++;
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->trans('ReadDoliSecu');
        $this->rights[$r][4] = 'read';
        $this->rights[$r][5] = 1;
        $r++;

        /* ADMINPAGE PANEL ACCESS PERMISSIONS */
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->trans('ReadAdminPageDoliSecu');
        $this->rights[$r][4] = 'adminpage';
        $this->rights[$r][5] = 'read';

        // Main menu entries to add
        $this->menu = [];
        $r          = 0;

        // Add here entries to declare new menus
        $this->menu[$r++] = [
            'fk_menu'  => 'fk_mainmenu=dolisecu',                       // '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
            'type'     => 'top',                                        // This is a Top menu entry
            'titre'    => $langs->trans('DoliSecu'),
            'prefix'   => '<i class="fas fa-home pictofixedwidth"></i>',
            'mainmenu' => 'dolisecu',
            'leftmenu' => '',
            'url'      => '/dolisecu/dolisecuindex.php',
            'langs'    => 'dolisecu@dolisecu',                           // Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
            'position' => 1000 + $r,
            'enabled'  => '$conf->dolisecu->enabled',                    // Define condition to show or hide menu entry. Use '$conf->dolisecu->enabled' if entry must be visible if module is enabled.
            'perms'    => '$user->rights->dolisecu->read',               // Use 'perms'=>'$user->rights->dolisecu->myobject->read' if you want your menu with a permission rules
            'target'   => '',
            'user'     => 0,                                             // 0=Menu for internal users, 1=external users, 2=both
        ];
    }

    /**
     * Function called when module is enabled
     * The init function add constants, boxes, permissions and menus (defined in constructor) into Dolibarr database
     * It also creates data directories
     *
     * @param  string $options Options when enabling module ('', 'noboxes')
     * @return int             1 if OK, 0 if KO
     */
    public function init($options = ''): int
    {
        global $conf;

        // Permissions
        $this->remove($options);

        $result = $this->_load_tables('/dolisecu/sql/');
        if ($result < 0) {
            return 0;
        }

        $sql = [];

        dolibarr_set_const($this->db, 'DOLISECU_VERSION', $this->version, 'chaine', 0, '', $conf->entity);
        dolibarr_set_const($this->db, 'DOLISECU_DB_VERSION', $this->version, 'chaine', 0, '', $conf->entity);

        return $this->_init($sql, $options);
    }

    /**
     * Function called when module is disabled.
     * Remove from database constants, boxes and permissions from Dolibarr database
     * Data directories are not deleted
     *
     * @param  string $options Options when enabling module ('', 'noboxes')
     * @return int             1 if OK, 0 if KO
     */
    public function remove($options = ''): int
    {
        $sql = [];
        return $this->_remove($sql, $options);
    }
}
