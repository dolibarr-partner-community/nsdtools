<?php
/* Copyright (C) 2004-2017 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) 2026      Nicolas Silobre      <contact@ns-info.fr>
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
 * \file    nsdtools/admin/lists.php
 * \ingroup nsdtools
 * \brief   Nsdtools setup of the columns of the lists of Dolibarr (native) : one option by list (columns that the users move, order saved by user)
 */

// Load Dolibarr environment
$res = 0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) $res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME']; $tmp2 = realpath(__FILE__); $i = strlen($tmp) - 1; $j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) { $i--; $j--; }
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) $res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) $res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
// Try main.inc.php using relative path
if (!$res && file_exists("../../main.inc.php")) $res = @include "../../main.inc.php";
if (!$res && file_exists("../../../main.inc.php")) $res = @include "../../../main.inc.php";
if (!$res) die("Include of main fails");

global $langs, $user, $conf, $db;

// Libraries
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formother.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
dol_include_once('/nsdtools/lib/nsdtools.lib.php');
dol_include_once('/nsinfo/lib/setup.lib.php');

// Translations
$langs->loadLangs(array("admin", "nsinfo@nsinfo", "nsdtools@nsdtools"));

// Access control
if (!$user->admin) accessforbidden();

// Parameters
$action = GETPOST('action', 'alpha');
$sub = GETPOST('sub', 'aZ09') == 'custom' ? 'custom' : 'native';	// Sub-tab : native lists of Dolibarr, or lists of the complementary modules
$backtopage = GETPOST('backtopage', 'alpha');
$var = GETPOST('var', 'alpha');
$vartxt = GETPOST('vartxt', 'alpha');
$varcolor = GETPOST('varcolor', 'alpha');
$varround = GETPOST('varround', 'alpha');
$value = GETPOST('value', 'alpha');
$valuetxt = GETPOST($vartxt, 'alpha');

// One option by list
$lists = nsdtoolsLists(false);
$arrayofparameters = array(
	'NSDTOOLS_LISTS'			=> array('type' => 'titletab', 'title' => 'NSDTOOLS_LISTS'),
	'TABDEB'					=> array('type' => 'tabdeb'),
);
foreach ($lists as $key => $list) {
	$arrayofparameters['NSDTOOLS_LISTCOLS_'.$key] = array('type' => 'bool', 'Tooltip' => 1);
}
$arrayofparameters['TABFIN'] = array('type' => 'tabfin');

$defaultvalue = '';

/*
 * Actions
 */

include DOL_DOCUMENT_ROOT.'/core/actions_setmoduleoptions.inc.php';

nsinfoAction($action, $var, $value, $vartxt, $varround, $valuetxt, $defaultvalue, $varcolor);

// Lists of the complementary modules (folder custom), found on the fly : movable unless disabled here (constant NSDTOOLS_LISTCOLS_OFF_<KEY>)
if (in_array($action, array('customoff', 'customon')) && GETPOST('token', 'alpha') == newToken()) {
	$customkey = GETPOST('key', 'aZ09');
	if (preg_match('/^CUSTOM_[A-Z0-9_]+$/', $customkey)) {
		if ($action == 'customoff') {
			dolibarr_set_const($db, 'NSDTOOLS_LISTCOLS_OFF_'.$customkey, '1', 'chaine', 0, '', $conf->entity);
		} else {
			dolibarr_del_const($db, 'NSDTOOLS_LISTCOLS_OFF_'.$customkey, $conf->entity);
		}
	}
	header('Location: '.$_SERVER['PHP_SELF'].'?sub=custom');
	exit;
}

// All the lists of a complementary module together
if (in_array($action, array('modoff', 'modon')) && GETPOST('token', 'alpha') == newToken()) {
	$module = GETPOST('module', 'aZ09');
	foreach (nsdtoolsCustomLists() as $key => $list) {
		if (explode('/', trim($list['file'], '/'))[0] === $module) {
			if ($action == 'modoff') {
				dolibarr_set_const($db, 'NSDTOOLS_LISTCOLS_OFF_'.$key, '1', 'chaine', 0, '', $conf->entity);
			} else {
				dolibarr_del_const($db, 'NSDTOOLS_LISTCOLS_OFF_'.$key, $conf->entity);
			}
		}
	}
	header('Location: '.$_SERVER['PHP_SELF'].'?sub=custom');
	exit;
}

// Order of the columns of the user logged : back to the default order for all the lists
if ($action == 'resetmine' && GETPOST('token', 'alpha') == newToken()) {
	$tab = array();
	foreach (nsdtoolsLists() as $key => $list) {
		$tab['NSDTOOLS_COLS_'.$key] = '';
	}
	dol_set_user_param($db, $conf, $user, $tab);
	setEventMessages($langs->trans('NsdtoolsListsReset'), null, 'mesgs');
}


/*
 * View
 */
$form = new Form($db);

$page_name = "NsdtoolsSetup";
llxHeader('', $langs->trans($page_name));

// Subheader
$linkback = '<a href="'.($backtopage ? $backtopage : DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1').'">'.$langs->trans("BackToModuleList").'</a>';

print load_fiche_titre($langs->trans($page_name), $linkback, 'object_nsdtools@nsdtools');

// Configuration header
$head = nsdtoolsAdminPrepareHead();
print dol_get_fiche_head($head, 'lists', $langs->trans("Settings"), -1, "nsdtools@nsdtools");

// Sub-tabs : lists of Dolibarr (native) and lists of the complementary modules (folder custom)
print '<style>
.nsdtools-subtabs { display: flex; flex-wrap: wrap; gap: 4px; border-bottom: 1px solid var(--colortopbordertitle1, #d5dbe3); margin: 0 0 14px; }
.nsdtools-subtab { padding: 8px 16px; border-radius: 10px 10px 0 0; color: inherit; text-decoration: none; border-bottom: 3px solid transparent; }
.nsdtools-subtab:hover { background: rgba(127, 127, 127, 0.12); }
.nsdtools-subtab.active { font-weight: 600; background: rgba(127, 127, 127, 0.1); border-bottom-color: var(--colortextlink, #3879B2); }
</style>';
print '<div class="nsdtools-subtabs" role="tablist">';
foreach (array('native' => array('NsdtoolsSubNative', 'fa-columns', '#2e9e6b'), 'custom' => array('NsdtoolsSubCustom', 'fa-puzzle-piece', '#8e44ad')) as $subkey => $subtab) {
	print '<a href="'.$_SERVER['PHP_SELF'].'?sub='.$subkey.'" class="nsdtools-subtab'.($sub == $subkey ? ' active' : '').'" role="tab"><i class="fas '.$subtab[1].' paddingright" style="color: '.$subtab[2].';"></i>'.$langs->trans($subtab[0]).'</a>';
}
print '</div>';

if ($sub == 'native') {
	print '<div class="opacitymedium">'.$langs->trans('NsdtoolsListsHelp').'</div><br>';

	// Title of the section : the tab already says it
	ob_start();
	nsinfoSetup($arrayofparameters);
	print preg_replace('#^\s*<table class="centpercent notopnoleftnoright table-fiche-title.*?</table>\s*#s', '', ob_get_clean(), 1);
} else {
	print '<div class="opacitymedium">'.$langs->trans('NsdtoolsListsCustomHelp').'</div><br>';

	// Lists of the complementary modules : found on the fly (folder custom of this installation), grouped by module, one switch by module and one by list
	$bymodule = array();
	foreach (nsdtoolsCustomLists() as $key => $list) {
		$bymodule[explode('/', trim($list['file'], '/'))[0]][$key] = $list;
	}
	ksort($bymodule);
	print '<table class="tablens noborder" width="100%">';
	print '<tr class="nstabletitle"><td>'.$langs->trans('Parameter').'</td><td>'.$langs->trans('Value').'</td><td> </td></tr>';
	foreach ($bymodule as $module => $modlists) {
		$nbon = 0;
		foreach ($modlists as $key => $list) {
			$nbon += nsdtoolsCustomListEnabled($key) ? 1 : 0;
		}
		$allon = ($nbon == count($modlists));
		$picto = $allon ? img_picto($langs->trans('NsdtoolsModAllOn'), 'switch_on') : ($nbon ? img_picto($langs->trans('NsdtoolsModMixed'), 'switch_on', 'class="opacitymedium"') : img_picto($langs->trans('NsdtoolsModAllOff'), 'switch_off'));
		// Header of the module : its name, its lists, a switch for all its lists
		print '<tr class="liste_titre"><td><i class="fas fa-puzzle-piece paddingright" style="color: #8e44ad;"></i><strong>'.dol_escape_htmltag(nsdtoolsCustomModuleName($module)).'</strong> <span class="opacitymedium small">'.dol_escape_htmltag($module).'</span></td><td>';
		print '<a href="'.$_SERVER['PHP_SELF'].'?action='.($allon ? 'modoff' : 'modon').'&module='.urlencode($module).'&token='.newToken().'">'.$picto.'</a>';
		print '</td><td class="opacitymedium small">'.$langs->trans('NsdtoolsListsOfModule', count($modlists)).'</td></tr>';
		foreach ($modlists as $key => $list) {
			$parts = explode('/', $list['file'] === '' ? '' : trim($list['file'], '/'));
			$on = nsdtoolsCustomListEnabled($key);
			print '<tr class="oddeven"><td class="paddingleft" style="padding-left: 28px;">'.dol_escape_htmltag(nsdtoolsCustomListTitle($list['file'])).'</td><td>';
			print '<a href="'.$_SERVER['PHP_SELF'].'?action='.($on ? 'customoff' : 'customon').'&key='.urlencode($key).'&token='.newToken().'">'.img_picto($on ? $langs->trans('Enabled') : $langs->trans('Disabled'), $on ? 'switch_on' : 'switch_off').'</a>';
			print '</td><td class="opacitymedium small">'.dol_escape_htmltag($list['file']).'</td></tr>';
		}
	}
	print '</table><br>';
}

print '<div class="tabsAction"><a class="butAction" href="'.$_SERVER['PHP_SELF'].'?sub='.$sub.'&action=resetmine&token='.newToken().'">'.img_picto('', 'refresh', 'class="pictofixedwidth"').$langs->trans('NsdtoolsListsResetMine').'</a></div>';

// Page end
print dol_get_fiche_end();

llxFooter();
$db->close();
