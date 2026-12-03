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
 * \brief   Configuration Nsdtools des colonnes des listes de Dolibarr (natives) : une option par liste (colonnes que les utilisateurs déplacent, ordre enregistré par l'utilisateur)
 */

// Charger l'environnement Dolibarr
$res = 0;
// Essayer main.inc.php dans la racine web définie dans CONTEXT_DOCUMENT_ROOT (pas toujours définie)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) $res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
// Essayer main.inc.php dans la racine web détectée à partir de SCRIPT_FILENAME
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME']; $tmp2 = realpath(__FILE__); $i = strlen($tmp) - 1; $j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) { $i--; $j--; }
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) $res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) $res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
// Essayer main.inc.php avec un chemin relatif
if (!$res && file_exists("../../main.inc.php")) $res = @include "../../main.inc.php";
if (!$res && file_exists("../../../main.inc.php")) $res = @include "../../../main.inc.php";
if (!$res) die("Include of main fails");

global $langs, $user, $conf, $db;

// Bibliothèques
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formother.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
dol_include_once('/nsdtools/lib/nsdtools.lib.php');
dol_include_once('/nsdtools/framework/lib/nsdtoolsfw.lib.php');

// Traductions
$langs->loadLangs(array("admin", "nsdtoolsfw@nsdtools", "nsdtools@nsdtools"));

// Contrôle d'accès
if (!$user->admin) accessforbidden();

// Paramètres
$action = GETPOST('action', 'alpha');
$sub = GETPOST('sub', 'aZ09') == 'custom' ? 'custom' : 'native';	// Sous-onglet : listes natives de Dolibarr, ou listes des modules complémentaires
$backtopage = GETPOST('backtopage', 'alpha');
$var = GETPOST('var', 'alpha');
$vartxt = GETPOST('vartxt', 'alpha');
$varcolor = GETPOST('varcolor', 'alpha');
$varround = GETPOST('varround', 'alpha');
$value = GETPOST('value', 'alpha');
$valuetxt = GETPOST($vartxt, 'alpha');

// Une option par liste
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

nsdtoolsfw_nsinfoAction($action, $var, $value, $vartxt, $varround, $valuetxt, $defaultvalue, $varcolor);

// Listes des modules complémentaires (dossier custom), trouvées à la volée : déplaçables sauf désactivation ici (constante NSDTOOLS_LISTCOLS_OFF_<KEY>)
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

// Toutes les listes d'un module complémentaire ensemble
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

// Ordre des colonnes de l'utilisateur connecté : retour à l'ordre par défaut pour toutes les listes
if ($action == 'resetmine' && GETPOST('token', 'alpha') == newToken()) {
	$tab = array();
	foreach (nsdtoolsLists() as $key => $list) {
		$tab['NSDTOOLS_COLS_'.$key] = '';
		$tab['NSDTOOLS_COLW_'.$key] = '';
	}
	dol_set_user_param($db, $conf, $user, $tab);
	setEventMessages($langs->trans('NsdtoolsListsReset'), null, 'mesgs');
}


/*
 * Vue
 */
$form = new Form($db);

$page_name = "NsdtoolsSetup";
llxHeader('', $langs->trans($page_name));

// En-tête secondaire
$linkback = '<a href="'.($backtopage ? $backtopage : DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1').'">'.$langs->trans("BackToModuleList").'</a>';

print load_fiche_titre($langs->trans($page_name), $linkback, 'object_nsdtools@nsdtools');

// En-tête de configuration
$head = nsdtoolsAdminPrepareHead();
print dol_get_fiche_head($head, 'lists', $langs->trans("Settings"), -1, "nsdtools@nsdtools");

// Sous-onglets : listes de Dolibarr (natives) et listes des modules complémentaires (dossier custom)
print '<style>
</style>';
print '<div class="nsinfo-subtabs" role="tablist">';
foreach (array('native' => array('NsdtoolsSubNative', 'fa-columns', '#2e9e6b'), 'custom' => array('NsdtoolsSubCustom', 'fa-puzzle-piece', '#8e44ad')) as $subkey => $subtab) {
	print '<a href="'.$_SERVER['PHP_SELF'].'?sub='.$subkey.'" class="nsinfo-subtab'.($sub == $subkey ? ' active' : '').'" role="tab">'.nsdtoolsfw_nsinfoFaIcon(preg_replace('/^fa-/', '', $subtab[1]), $subtab[2], 'solid', 'paddingright').$langs->trans($subtab[0]).'</a>';
}
print '</div>';

if ($sub == 'native') {
	print '<div class="opacitymedium">'.$langs->trans('NsdtoolsListsHelp').'</div><br>';

	// Titre de la section : l'onglet le dit déjà
	ob_start();
	nsdtoolsfw_nsinfoSetup($arrayofparameters);
	print preg_replace('#^\s*<table class="centpercent notopnoleftnoright table-fiche-title.*?</table>\s*#s', '', ob_get_clean(), 1);
} else {
	print '<div class="opacitymedium">'.$langs->trans('NsdtoolsListsCustomHelp').'</div><br>';

	// Listes des modules complémentaires : trouvées à la volée (dossier custom de cette installation), regroupées par module, un interrupteur par module et un par liste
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
		// En-tête du module : son nom, ses listes, un interrupteur pour toutes ses listes
		print '<tr class="liste_titre"><td>'.nsdtoolsfw_nsinfoFaIcon('puzzle-piece', '#8e44ad', 'solid', 'paddingright').'<strong>'.dol_escape_htmltag(nsdtoolsCustomModuleName($module)).'</strong> <span class="opacitymedium small">'.dol_escape_htmltag($module).'</span></td><td>';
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

print '<div class="tabsAction"><a class="butAction" href="'.$_SERVER['PHP_SELF'].'?sub='.$sub.'&action=resetmine&token='.newToken().'">'.nsdtoolsAdminObjectIcon('refresh').$langs->trans('NsdtoolsListsResetMine').'</a></div>';

// Fin de page
print dol_get_fiche_end();

llxFooter();
$db->close();
