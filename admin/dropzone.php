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
 * \file    nsdtools/admin/dropzone.php
 * \ingroup nsdtools
 * \brief   Page de configuration Nsdtools : zone de glisser-déposer des zones de documents (pages natives de Dolibarr et modules complémentaires).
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
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
dol_include_once('/nsdtools/lib/nsdtools.lib.php');

// Traductions
$langs->loadLangs(array("admin", "nsdtoolsfw@nsdtools", "nsdtools@nsdtools"));

// Contrôle d'accès
if (!$user->admin) accessforbidden();

// Paramètres
$action = GETPOST('action', 'alpha');
$backtopage = GETPOST('backtopage', 'alpha');

// Sous-onglets : les pages de Dolibarr (natives), les modules complémentaires (externes, trouvés à la volée)
$subtabs = array(
	'native' => array('NsdtoolsDropNative', 'fa-file-alt', '#3879B2'),
	'custom' => array('NsdtoolsDropCustom', 'fa-puzzle-piece', '#14182B'),
);
$sub = GETPOST('sub', 'aZ09');
if (!isset($subtabs[$sub])) {
	$sub = 'native';
}

$natives = nsdtoolsDropzoneNative();
$customs = nsdtoolsCustomDatesModules();

/*
 * Actions : un interrupteur par page / module, et un interrupteur pour tout le sous-onglet (la zone est activée par défaut)
 */
if (in_array($action, array('dropoff', 'dropon', 'dropalloff', 'dropallon')) && hash_equals((string) currentToken(), (string) GETPOST('token', 'alphanohtml'))) {
	$type = ($sub == 'custom' ? 'custom' : 'native');
	$names = ($type == 'custom' ? $customs : array_keys($natives));
	$targets = in_array($action, array('dropalloff', 'dropallon')) ? $names : array(GETPOST('name', 'alphanohtml'));
	foreach ($targets as $name) {
		if (in_array($name, $names, true)) {
			$constname = 'NSDTOOLS_DROPZONE_OFF_'.($type == 'custom' ? 'C_' : 'N_').nsdtoolsDropzoneKey($name);
			if ($action == 'dropoff' || $action == 'dropalloff') {
				dolibarr_set_const($db, $constname, '1', 'chaine', 0, '', $conf->entity);
			} else {
				dolibarr_del_const($db, $constname, $conf->entity);
			}
		}
	}
	header('Location: '.$_SERVER['PHP_SELF'].'?sub='.$sub);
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
print dol_get_fiche_head($head, 'dropzone', $langs->trans("NsdtoolsTabDropzone"), -1, "nsdtools@nsdtools");

print '<div class="nsinfo-subtabs" role="tablist">';
foreach ($subtabs as $key => $subtab) {
	print '<a href="'.$_SERVER['PHP_SELF'].'?sub='.$key.'" class="nsinfo-subtab'.($sub == $key ? ' active' : '').'" role="tab">'.nsdtoolsfw_nsinfoFaIcon(preg_replace('/^fa-/', '', $subtab[1]), $subtab[2], 'solid', 'paddingright').$langs->trans($subtab[0]).'</a>';
}
print '</div>';

print '<div class="opacitymedium">'.$langs->trans($sub == 'custom' ? 'NsdtoolsDropCustomHelp' : 'NsdtoolsDropNativeHelp').'</div><br>';

$switch = function ($on, $actionon, $actionoff, $name = '', $titleon = '', $titleoff = '') use ($langs) {
	$url = $_SERVER['PHP_SELF'].'?sub='.GETPOST('sub', 'aZ09').'&action='.($on ? $actionoff : $actionon).($name !== '' ? '&name='.urlencode($name) : '').'&token='.newToken();
	return '<a href="'.dol_escape_htmltag($url).'">'.img_picto($on ? ($titleon ?: $langs->trans('Enabled')) : ($titleoff ?: $langs->trans('Disabled')), $on ? 'switch_on' : 'switch_off').'</a>';
};

$rows = array();
if ($sub == 'custom') {
	foreach ($customs as $module) {
		$rows[] = array(
			'label' => nsdtoolsfw_nsinfoFaIcon('puzzle-piece', '#8e44ad', 'solid', 'paddingright').dol_escape_htmltag(nsdtoolsCustomModuleName($module)),
			'name' => $module,
			'info' => dol_escape_htmltag($module),
			'on' => nsdtoolsDropzoneEnabled('custom', $module),
		);
	}
} else {
	foreach ($natives as $dir => $def) {
		$langs->load($def[1]);
		$rows[] = array(
			'label' => nsdtoolsfw_nsinfoFaIcon(preg_replace('/^fa-/', '', $def[2]), $def[3], 'solid', 'paddingright').dol_escape_htmltag($langs->trans($def[0])),
			'name' => $dir,
			'info' => dol_escape_htmltag('/'.$dir.'/document.php'),
			'on' => nsdtoolsDropzoneEnabled('native', $dir),
		);
	}
}
$nbon = 0;
foreach ($rows as $row) {
	$nbon += $row['on'] ? 1 : 0;
}
$allon = (count($rows) > 0 && $nbon == count($rows));

print '<table class="tablens noborder" width="100%">';
print '<tr class="nstabletitle"><td>'.$langs->trans('Parameter').'</td><td>'.$langs->trans('Value').'</td><td> </td></tr>';
print '<tr class="liste_titre"><td>'.nsdtoolsfw_nsinfoFaIcon('cloud-upload-alt', '#22A7D8', 'solid', 'paddingright').'<strong>'.$langs->trans($sub == 'custom' ? 'NsdtoolsDropCustomTitle' : 'NsdtoolsDropNativeTitle').'</strong></td><td>';
print $switch($allon, 'dropallon', 'dropalloff', '', $langs->trans('NsdtoolsDropAllOn'), $langs->trans('NsdtoolsDropAllOff'));
print '</td><td class="opacitymedium small">'.count($rows).'</td></tr>';
foreach ($rows as $row) {
	print '<tr class="oddeven"><td class="paddingleft" style="padding-left: 28px;">'.$row['label'].'</td><td>';
	print $switch($row['on'], 'dropon', 'dropoff', $row['name']);
	print '</td><td class="opacitymedium small">'.$row['info'].'</td></tr>';
}
print '</table>';

print dol_get_fiche_end();

llxFooter();
$db->close();
