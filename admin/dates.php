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
 * \file    nsdtools/admin/dates.php
 * \ingroup nsdtools
 * \brief   Page de configuration Nsdtools : dates et heures (calendrier et horloge de NS INFO).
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
$backtopage = GETPOST('backtopage', 'alpha');
$var = GETPOST('var', 'alpha');
$vartxt = GETPOST('vartxt', 'alpha');
$value = GETPOST($var, 'alpha');
$valuetxt = GETPOST($vartxt, 'alpha');
$varcolor = GETPOST('varcolor', 'alpha');
$varround = GETPOST('varround', 'alpha');
$value = GETPOST('value', 'alpha');

// Sous-onglets : général (horloge, listes), les éléments de Dolibarr, la comptabilité, les modules complémentaires (trouvés à la volée)
$subtabs = array(
	'general' => array('NsdtoolsSectionGeneral', 'fa-sliders-h', '#3879B2'),
	'elements' => array('NsdtoolsSubDatesElements', 'fa-file-alt', '#22A7D8'),
	'accounting' => array('NsdtoolsSectionAccounting', 'fa-calculator', '#5A2D82'),
	'custom' => array('NsdtoolsSubCustom', 'fa-puzzle-piece', '#14182B'),
);
$sub = GETPOST('sub', 'aZ09');
if (!isset($subtabs[$sub])) {
	$sub = 'general';
}
$bool = array('type' => 'bool', 'Tooltip' => 1);
$options = array(
	'general' => array('NSDTOOLS_TIMECLOCK', 'NSDTOOLS_LISTRANGE', 'NSDTOOLS_POPUPDATES'),
	'elements' => array('NSDTOOLS_PROPAL_DAYS', 'NSDTOOLS_ORDER_DAYS', 'NSDTOOLS_SUPPLIERPROPOSAL_DAYS', 'NSDTOOLS_CONTRACT_DAYS', 'NSDTOOLS_PROJECT_PERIOD', 'NSDTOOLS_EVENT_DAYS'),
	'accounting' => array('NSDTOOLS_INVOICE_DAYS', 'NSDTOOLS_SUPPLIERINVOICE_DAYS', 'NSDTOOLS_SALARY_PERIOD', 'NSDTOOLS_SALARY_DAYS', 'NSDTOOLS_SOCIALCONTRIB_DAYS', 'NSDTOOLS_VAT_DAYS', 'NSDTOOLS_LOAN_PERIOD', 'NSDTOOLS_DONATION_DAYS', 'NSDTOOLS_EXPENSEREPORT_PERIOD', 'NSDTOOLS_TRIP_DAYS', 'NSDTOOLS_JOURNAL_PERIOD', 'NSDTOOLS_REPORT_PERIOD', 'NSDTOOLS_BOOKKEEPING_DAYS', 'NSDTOOLS_FISCALYEAR_PERIOD'),
	'custom' => array(),
);
$arrayofparameters = array();
if ($options[$sub]) {
	$arrayofparameters['NSDTOOLS_DATES'] = array('type' => 'titletab', 'title' => 'NSDTOOLS_DATES');
	$arrayofparameters['TABDEB'] = array('type' => 'tabdeb');
	foreach ($options[$sub] as $option) {
		$arrayofparameters[$option] = $bool;
	}
	$arrayofparameters['TABFIN'] = array('type' => 'tabfin');
}

$error = 0;
$defaultvalue = isset($arrayofparameters[$var]['default']) ? $arrayofparameters[$var]['default'] : '';

/*
 * Actions
 */

include DOL_DOCUMENT_ROOT.'/core/actions_setmoduleoptions.inc.php';

nsdtoolsfw_nsinfoAction($action, $var, $value, $vartxt, $varround, $valuetxt, $defaultvalue, $varcolor, '', '', '', $arrayofparameters);

// Dates des pages des modules complémentaires (dossier custom), trouvées à la volée : calendrier et horloge sauf désactivation ici (constante NSDTOOLS_DATES_OFF_<KEY>)
if (in_array($action, array('datesoff', 'dateson', 'datesalloff', 'datesallon')) && GETPOST('token', 'alpha') == newToken()) {
	$datesmodules = in_array($action, array('datesalloff', 'datesallon')) ? nsdtoolsCustomDatesModules() : array(GETPOST('module', 'aZ09'));
	foreach ($datesmodules as $datesmodule) {
		if (in_array($datesmodule, nsdtoolsCustomDatesModules())) {
			if ($action == 'datesoff' || $action == 'datesalloff') {
				dolibarr_set_const($db, 'NSDTOOLS_DATES_OFF_'.nsdtoolsCustomDatesKey($datesmodule), '1', 'chaine', 0, '', $conf->entity);
			} else {
				dolibarr_del_const($db, 'NSDTOOLS_DATES_OFF_'.nsdtoolsCustomDatesKey($datesmodule), $conf->entity);
			}
		}
	}
	header('Location: '.$_SERVER['PHP_SELF'].'?sub=custom');
	exit;
}


/*
 * Vue
 */
$form = new Form($db);

$page_name = "NsdtoolsSetup";
llxHeader('', $langs->trans($page_name));

$linkback = '<a href="'.($backtopage ? $backtopage : DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1').'">'.$langs->trans("BackToModuleList").'</a>';
print load_fiche_titre($langs->trans($page_name), $linkback, 'object_nsdtools@nsdtools');

$head = nsdtoolsAdminPrepareHead();
print dol_get_fiche_head($head, 'dates', $langs->trans("NsdtoolsSectionDates"), -1, "nsdtools@nsdtools");

print '<div class="nsinfo-subtabs" role="tablist">';
foreach ($subtabs as $key => $subtab) {
	print '<a href="'.$_SERVER['PHP_SELF'].'?sub='.$key.'" class="nsinfo-subtab'.($sub == $key ? ' active' : '').'" role="tab">'.nsdtoolsfw_nsinfoFaIcon(preg_replace('/^fa-/', '', $subtab[1]), $subtab[2], 'solid', 'paddingright').$langs->trans($subtab[0]).'</a>';
}
print '</div>';

if ($sub == 'custom') {
	// Modules complémentaires : un interrupteur par module pour le calendrier et l'horloge sur toutes les dates de ses pages
	$modules = nsdtoolsCustomDatesModules();
	$nbon = 0;
	foreach ($modules as $datesmodule) {
		$nbon += nsdtoolsCustomDatesEnabled($datesmodule) ? 1 : 0;
	}
	$allon = (count($modules) > 0 && $nbon == count($modules));
	print '<div class="opacitymedium">'.$langs->trans('NsdtoolsDatesCustomHelp').'</div><br>';
	print '<table class="tablens noborder" width="100%">';
	print '<tr class="nstabletitle"><td>'.$langs->trans('Parameter').'</td><td>'.$langs->trans('Value').'</td><td> </td></tr>';
	print '<tr class="liste_titre"><td>'.nsdtoolsfw_nsinfoFaIcon('puzzle-piece', '#8e44ad', 'solid', 'paddingright').'<strong>'.$langs->trans('NsdtoolsDatesCustomTitle').'</strong></td><td>';
	print '<a href="'.$_SERVER['PHP_SELF'].'?action='.($allon ? 'datesalloff' : 'datesallon').'&token='.newToken().'">'.img_picto($langs->trans($allon ? 'NsdtoolsModAllOn' : 'NsdtoolsModAllOff'), $allon ? 'switch_on' : 'switch_off').'</a>';
	print '</td><td class="opacitymedium small">'.count($modules).'</td></tr>';
	foreach ($modules as $datesmodule) {
		$on = nsdtoolsCustomDatesEnabled($datesmodule);
		print '<tr class="oddeven"><td class="paddingleft" style="padding-left: 28px;">'.dol_escape_htmltag(nsdtoolsCustomModuleName($datesmodule)).'</td><td>';
		print '<a href="'.$_SERVER['PHP_SELF'].'?action='.($on ? 'datesoff' : 'dateson').'&module='.urlencode($datesmodule).'&token='.newToken().'">'.img_picto($on ? $langs->trans('Enabled') : $langs->trans('Disabled'), $on ? 'switch_on' : 'switch_off').'</a>';
		print '</td><td class="opacitymedium small">'.dol_escape_htmltag($datesmodule).'</td></tr>';
	}
	print '</table>';
} else {
	// Le sous-onglet donne déjà le titre du tableau
	ob_start();
	nsdtoolsfw_nsinfoSetup($arrayofparameters);
	print preg_replace('#^\s*<table class="centpercent notopnoleftnoright table-fiche-title.*?</table>\s*#s', '', ob_get_clean(), 1);
}

print dol_get_fiche_end();

llxFooter();
$db->close();
