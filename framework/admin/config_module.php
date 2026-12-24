<?php
// Provenance : framework NSINFO (module nsinfo 24.1.3), repris par framework.py : ne pas modifier ici (modifier nsinfo puis relancer « framework »)
/* Copyright (C) 2026 Nicolas Silobre <contact@ns-info.fr>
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
 * \file    nsinfo/admin/config_module.php
 * \ingroup nsinfo
 * \brief   Sauvegarde des réglages d'un module NS INFO dans un fichier JSON, pour les transférer vers un autre Dolibarr : page appelée avec ?namemodule=<module>, comme changelog_module.php
 */

// Chargement de l’environnement Dolibarr
$res = 0;
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
dol_include_once('/nsdtools/framework/lib/nsdtoolsfw.lib.php');

/**
 * @var Societe $mysoc
 * @var Conf $conf
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 */

$action = GETPOST('action', 'aZ09');
$namemodule = preg_replace('/[^a-z0-9_]/', '', strtolower(GETPOST('namemodule', 'alpha')));
if ($namemodule === '' || !is_dir(dol_buildpath('/'.$namemodule, 0))) {
	$namemodule = 'nsdtools';
}
// En-tête du module qui affiche l'onglet (même principe que changelog_module.php)
if ($namemodule == 'factory') {
	dol_include_once('/'.$namemodule.'/core/lib/'.$namemodule.'.lib.php');
	$namehead = 'factory_admin_prepare_head';
} else {
	dol_include_once('/'.$namemodule.'/lib/'.$namemodule.'.lib.php');
	$namehead = $namemodule.'AdminPrepareHead';
}
$langs->loadLangs(array("admin", "nsdtoolsfw@nsdtools", $namemodule.'@'.$namemodule));

if (!nsdtoolsfw_nsinfoCanSetup($namemodule)) {	// administrateur ou droit « Réglages du module »
	accessforbidden();
}

$prefix = strtoupper($namemodule).'_';
$token = newToken();
$subtab = GETPOST('subtab', 'aZ09') == 'import' ? 'import' : 'export';

/**
 * Constantes du module (entité utilisée) : nom => array(valeur, type)
 *
 * @param	DoliDB	$db			Base de données
 * @param	string	$prefix		Préfixe des constantes (MODULE_)
 * @return	array<string,array{0:string,1:string}>
 */
function nsdtoolsfw_nsinfoCfgConstants($db, $prefix)
{
	global $conf;
	$out = array();
	$sql = "SELECT name, value, type FROM ".MAIN_DB_PREFIX."const WHERE entity = ".((int) $conf->entity)." AND name LIKE '".$db->escape(str_replace(array('_', '%'), array('\\_', '\\%'), $prefix))."%' ORDER BY name";
	$resql = $db->query($sql);
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$out[$obj->name] = array((string) $obj->value, (string) $obj->type);
	}
	return $out;
}

/**
 * Indique si une constante ressemble à un secret (mot de passe, clé, jeton) : non exportée sauf demande
 *
 * @param	string	$name	Nom de la constante
 * @return	bool
 */
function nsdtoolsfw_nsinfoCfgIsSecret($name)
{
	return (bool) preg_match('/(PASS|PWD|SECRET|TOKEN|APIKEY|API_KEY|_KEY)/i', $name);
}

$all = nsdtoolsfw_nsinfoCfgConstants($db, $prefix);

// Données propres au module (tables) : le module peut fournir <module>CfgExportData($db) qui renvoie
// array(nom => lignes) et <module>CfgImportData($db, $user, $données) qui renvoie le nombre d'enregistrements importés (< 0 en cas d'erreur)
$dataexport = $namemodule.'CfgExportData';
$dataimport = $namemodule.'CfgImportData';
$hasdata = function_exists($dataexport);

/*
 * Actions
 */

$tokenok = (GETPOST('token', 'alpha') == currentToken());

// Téléchargement du fichier JSON des constantes sélectionnées
if ($action == 'download' && $tokenok) {
	$selected = GETPOST('sel', 'array:aZ09');
	$withsecrets = GETPOSTINT('withsecrets');
	$constants = array();
	foreach ($all as $name => $info) {
		if (!in_array($name, $selected, true) || (nsdtoolsfw_nsinfoCfgIsSecret($name) && !$withsecrets)) {
			continue;
		}
		$constants[$name] = array('value' => $info[0], 'type' => $info[1]);
	}
	$data = array(
		'format' => 'nsinfo-module-config',
		'module' => $namemodule,
		'module_version' => trim((string) @file_get_contents(dol_buildpath('/'.$namemodule.'/VERSION', 0))),
		'company' => (string) $mysoc->name,
		'dolibarr' => DOL_VERSION,
		'date' => dol_print_date(dol_now(), '%Y-%m-%d %H:%M:%S'),
		'secrets' => $withsecrets ? 1 : 0,
		'constants' => $constants,
	);
	if ($hasdata && GETPOSTINT('withdata')) {
		$data['data'] = $dataexport($db);
	}
	header('Content-Type: application/json; charset=utf-8');
	// Le nom du fichier contient le nom du module, celui de la société et la date de création
	$company = trim(preg_replace('/[^A-Za-z0-9]+/', '_', dol_string_unaccent((string) $mysoc->name)), '_');
	header('Content-Disposition: attachment; filename="'.$namemodule.'_parametres'.($company !== '' ? '_'.$company : '').'_'.dol_print_date(dol_now(), '%Y-%m-%d_%H%M').'.json"');
	print json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
	exit;
}

// Import d'un fichier JSON (fichier déposé ou texte collé)
if ($action == 'import' && $tokenok) {
	$text = '';
	$dropped = (!empty($_FILES['nsinfo_cfg']['tmp_name'][0]) && is_uploaded_file($_FILES['nsinfo_cfg']['tmp_name'][0])) ? $_FILES['nsinfo_cfg']['tmp_name'][0] : '';
	if ($dropped !== '') {
		$text = (string) file_get_contents($dropped);
	} else {
		$text = (string) GETPOST('jsontext', 'restricthtml');
	}
	$data = json_decode($text, true);
	if (!is_array($data) || ($data['format'] ?? '') !== 'nsinfo-module-config' || !isset($data['constants']) || !is_array($data['constants'])) {
		setEventMessages($langs->trans('NsinfoCfgInvalid'), null, 'errors');
	} elseif (($data['module'] ?? '') !== $namemodule) {
		setEventMessages($langs->trans('NsinfoCfgOtherModule', dol_escape_htmltag((string) ($data['module'] ?? '?')), $namemodule), null, 'errors');
	} else {
		$nb = 0;
		$skipped = 0;
		$db->begin();
		foreach ($data['constants'] as $name => $info) {
			// Uniquement les constantes du module, jamais celles du noyau ou d'un autre module
			if (!is_string($name) || strpos($name, $prefix) !== 0 || !preg_match('/^[A-Z0-9_]+$/', $name) || !is_array($info) || !isset($info['value']) || !is_scalar($info['value'])) {
				$skipped++;
				continue;
			}
			$type = in_array(($info['type'] ?? ''), array('chaine', 'yesno', 'int'), true) ? $info['type'] : 'chaine';
			if (dolibarr_set_const($db, $name, (string) $info['value'], $type, 0, '', $conf->entity) > 0) {
				$nb++;
			} else {
				$skipped++;
			}
		}
		// Un réglage du module absent du fichier revient à zéro (constante supprimée : le module utilise sa valeur par défaut).
		// Conservés : les marqueurs de première activation (*_INIT) et les réglages sensibles lorsque le fichier a été créé sans eux
		$reset = 0;
		foreach ($all as $name => $info) {
			if (array_key_exists($name, $data['constants']) || substr($name, -5) === '_INIT' || (nsdtoolsfw_nsinfoCfgIsSecret($name) && empty($data['secrets']))) {
				continue;
			}
			if (dolibarr_del_const($db, $name, $conf->entity) > 0) {
				$reset++;
			}
		}
		$nbdata = 0;
		if (isset($data['data']) && is_array($data['data'])) {
			$nbdata = function_exists($dataimport) ? (int) $dataimport($db, $user, $data['data']) : -1;
		}
		if ($nbdata < 0) {
			$db->rollback();
			setEventMessages($langs->trans('NsinfoCfgDataError'), null, 'errors');
			$reset = $skipped = 0;
		} else {
			$db->commit();
			setEventMessages($langs->trans('NsinfoCfgImported', $nb), null, 'mesgs');
		}
		if ($nbdata > 0) {
			setEventMessages($langs->trans('NsinfoCfgDataImported', $nbdata), null, 'mesgs');
		}
		if ($reset > 0) {
			setEventMessages($langs->trans('NsinfoCfgReset', $reset), null, 'mesgs');
		}
		if ($skipped > 0) {
			setEventMessages($langs->trans('NsinfoCfgSkipped', $skipped), null, 'warnings');
		}
		$all = nsdtoolsfw_nsinfoCfgConstants($db, $prefix);
	}
}

/*
 * Affichage
 */

$form = new Form($db);
$module = $langs->trans("Module".ucfirst($namemodule)."Name");
$page_name = $module.' - '.$langs->trans('NsinfoCfgTab');
llxHeader('', $page_name, '', '', 0, 0, '', '', '', 'mod-'.$namemodule.' page-admin');

$linkback = '<a href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.$langs->trans("BackToModuleList").'</a>';
print load_fiche_titre($page_name, $linkback, "object_{$namemodule}@{$namemodule}");

$head = $namehead();
$picto = ($namemodule == 'nsinfo') ? "object_nsinfo.png@nsinfo" : "{$namemodule}@{$namemodule}";
print dol_get_fiche_head($head, 'configmodule', $langs->trans('NsinfoCfgTab'), -1, $picto);

// Sous-onglets horizontaux : export / import
$self = $_SERVER['PHP_SELF'].'?namemodule='.urlencode($namemodule);
$subhead = array(
	array($self.'&subtab=export', nsdtoolsfw_nsinfoFaIcon('file-export', '#E67E22', 'solid', 'pictofixedwidth').$langs->trans('NsinfoCfgExport'), 'export'),
	array($self.'&subtab=import', nsdtoolsfw_nsinfoFaIcon('file-import', '#3879B2', 'solid', 'pictofixedwidth').$langs->trans('NsinfoCfgImport'), 'import'),
);
print dol_get_fiche_head($subhead, $subtab, '', -1, '');
print '<style nonce="'.getNonce().'">.nsinfo-cfgbtn { display: inline-block; min-width: 170px; text-align: center; margin: 0 !important; box-sizing: border-box; }</style>';
print '<span class="opacitymedium">'.$langs->trans('NsinfoCfgIntro').'</span><br><br>';

if ($subtab == 'export') {
	print '<form method="POST" action="'.dol_escape_htmltag($self).'&subtab=export">';
	print '<input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="download">';
	$nbsecret = 0;
	foreach ($all as $n => $i) {
		$nbsecret += nsdtoolsfw_nsinfoCfgIsSecret($n) ? 1 : 0;
	}
	print '<p>'.$langs->trans('NsinfoCfgCount', count($all), $nbsecret).'</p>';
	print '<label><input type="checkbox" id="nsinfocfgdetail"> '.$langs->trans('NsinfoCfgShowDetail').'</label><br><br>';
	print '<div id="nsinfocfglist" class="div-table-responsive-no-min" style="display: none"><table class="noborder centpercent">';
	print '<tr class="liste_titre"><td class="titlefield"><input type="checkbox" id="nsinfocfgall" checked> '.$langs->trans('Parameter').'</td><td>'.$langs->trans('Value').'</td></tr>';
	if (empty($all)) {
		print '<tr class="oddeven"><td colspan="2" class="opacitymedium">'.$langs->trans('NsinfoCfgNone').'</td></tr>';
	}
	foreach ($all as $name => $info) {
		$secret = nsdtoolsfw_nsinfoCfgIsSecret($name);
		$val = $secret ? str_repeat('•', 8) : dol_escape_htmltag(dol_trunc($info[0], 120));
		print '<tr class="oddeven"><td><input type="checkbox" class="nsinfocfgsel" name="sel[]" value="'.dol_escape_htmltag($name).'"'.($secret ? '' : ' checked').'> <code>'.dol_escape_htmltag($name).'</code>';
		if ($secret) {
			print ' <span class="fas fa-lock opacitymedium" title="'.dol_escape_htmltag($langs->trans('NsinfoCfgSecret')).'"></span>';
		}
		print '</td><td class="small">'.$val.'</td></tr>';
	}
	print '</table></div><br>';
	print '<label><input type="checkbox" name="withsecrets" value="1"> '.$langs->trans('NsinfoCfgWithSecrets').'</label><br><br>';
	$nbdata = 0;
	if ($hasdata) {
		foreach ((array) $dataexport($db) as $rows) {
			$nbdata += is_array($rows) ? count($rows) : 0;
		}
		print '<label><input type="checkbox" name="withdata" value="1" checked> '.$langs->trans('NsinfoCfgWithData', $nbdata).'</label><br><br>';
	}
	print '<div class="center"><button type="submit" class="butAction nsinfo-cfgbtn"'.(empty($all) && empty($nbdata) ? ' disabled' : '').'>'.nsdtoolsfw_nsinfoFaIcon('download', '', 'solid', 'paddingright').$langs->trans('Download').'</button></div>';
	print '</form>';
	print '<script nonce="'.getNonce().'">document.getElementById("nsinfocfgdetail").addEventListener("change",function(){document.getElementById("nsinfocfglist").style.display=this.checked?"":"none";});document.getElementById("nsinfocfgall").addEventListener("change",function(){var c=this.checked;document.querySelectorAll(".nsinfocfgsel").forEach(function(e){e.checked=c;});});</script>';
}

if ($subtab == 'import') {
	print nsdtoolsfw_nsinfoDropZone('nsinfo_cfg', $self, 'import', array('subtab' => 'import'), $langs->trans('NsinfoCfgDrop'), '.json,application/json');
	print '<br>';
	print '<form method="POST" action="'.dol_escape_htmltag($self).'&subtab=import"><input type="hidden" name="token" value="'.$token.'">';
	print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
	print '<tr class="liste_titre"><td class="titlefield">'.$langs->trans('Parameter').'</td><td>'.$langs->trans('Value').'</td><td class="center width200">'.$langs->trans('Action').'</td></tr>';
	print '<tr class="oddeven"><td>'.$langs->trans('NsinfoCfgOrPaste').'</td><td><textarea name="jsontext" class="flat" rows="6" style="font-family: monospace; width: 100%; box-sizing: border-box"></textarea></td>';
	print '<td class="center"><button type="submit" name="action" value="import" class="butAction smallpaddingimp nsinfo-cfgbtn">'.$langs->trans('NsinfoCfgImport').'</button></td></tr>';
	print '</table></div></form>';
	print '<br><div class="info">'.$langs->trans('NsinfoCfgImportHelp', $prefix).'</div>';
}

print dol_get_fiche_end();
print dol_get_fiche_end();
llxFooter();
$db->close();
