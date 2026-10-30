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
 * \file    nsdtools/admin/objectsmatrix.inc.php
 * \ingroup nsdtools
 * \brief   Setup of the objects of the documents (tab Documents) : for each group (customers, suppliers), table with a row by option and a column
 *          by object whose module is enabled (included by admin/documents.php, $nsdtoolsgroup = 'documents' defined before).
 *
 * Each cell switches the option NSDTOOLS_<KEY>_<SUFFIX> of one object ; the column "All" switches the option for all the
 * objects of the group where it is available (a disabled option is a deleted constant, as with nsinfoSetup, except the input of
 * the lines EDITLINES : enabled if never set, set to 0 when disabled, see nsdtoolsOptionEnabled()).
 */

if (empty($nsdtoolsgroup) || !in_array($nsdtoolsgroup, array('customer', 'supplier', 'documents'))) {
	die('Group not defined');
}

global $langs, $user, $conf, $db;

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
dol_include_once('/nsdtools/lib/nsdtools.lib.php');

$langs->loadLangs(array("admin", "nsinfo@nsinfo", "nsdtools@nsdtools"));

if (!$user->admin) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');

// Objects of the group whose module is enabled
$objects = array();
foreach (nsdtoolsObjects() as $element => $obj) {
	if (($nsdtoolsgroup == 'documents' || $obj['group'] == $nsdtoolsgroup) && isModEnabled($obj['module'])) {
		$objects[$element] = $obj;
	}
}

// Options : suffix => array(label key, section) ; tooltip key = label key + _Tooltip if it exists
$options = array(
	'ALLOPTIONS' => 0, 'HIDEDESC' => 1, 'EDITLINES' => 2, 'EDITLABEL' => 2, 'EDITREFSUPPLIER' => 2, 'EDITVAT' => 2, 'EDITPUHT' => 2, 'EDITPUTTC' => 2, 'EDITQTY' => 2, 'EDITUNIT' => 2,
	'EDITDISCOUNT' => 2, 'EDITBUYPRICE' => 2, 'SAVELINES_NORMAL' => 2,
);
// Options switched together by the first row ALLOPTIONS (all the options of an object, or of all the objects with the column All)
$alloptions = array_diff(array_keys($options), array('ALLOPTIONS'));

/**
 * Return the state of an option of an object : 1 enabled, 0 disabled, -1 partly enabled (row ALLOPTIONS : some options only)
 *
 * @param	array<string,mixed>	$obj			Definition of the object
 * @param	string				$suffix			Suffix of the option
 * @param	string[]			$alloptions		Options of the objects (row ALLOPTIONS)
 * @return	int
 */
function nsdtoolsOptionState($obj, $suffix, $alloptions)
{
	if ($suffix != 'ALLOPTIONS') {
		return nsdtoolsOptionEnabled($obj, $suffix) ? 1 : 0;
	}
	$nb = 0;
	$nbon = 0;
	foreach ($alloptions as $field) {
		if (nsdtoolsOptionAvailable($obj, $field)) {
			$nb++;
			$nbon += (nsdtoolsOptionEnabled($obj, $field) ? 1 : 0);
		}
	}

	return ($nb && $nbon == $nb) ? 1 : ($nbon ? -1 : 0);
}

/**
 * Return if an option is available for an object (functions of the object)
 *
 * @param	array<string,mixed>	$obj		Definition of the object
 * @param	string				$suffix		Suffix of the option
 * @return	bool
 */
function nsdtoolsOptionAvailable($obj, $suffix)
{
	if ($suffix == 'HIDEDESC') {
		return true;
	}
	if (!in_array('edit', $obj['features'])) {
		return false;		// Fields of the lines : only on the objects with input of the lines
	}
	if ($suffix == 'EDITLABEL' && empty($obj['haslabel'])) {
		return false;
	}
	if ($suffix == 'EDITREFSUPPLIER' && !empty($obj['customer'])) {
		return false;		// Supplier reference : supplier documents only
	}
	if ($suffix == 'EDITBUYPRICE' && (empty($obj['customer']) || !isModEnabled('margin'))) {
		return false;		// No margins on the supplier documents, or margins module disabled
	}
	if ($suffix == 'EDITUNIT' && !getDolGlobalString('PRODUCT_USE_UNITS')) {
		return false;		// Units not used on the products (setup of products)
	}

	return true;
}

/**
 * Enable (constant set to 1) or disable (constant deleted) an option
 *
 * @param	DoliDB	$db		Database handler
 * @param	string	$name	Name of the constant
 * @param	int		$value	1 to enable, 0 to disable
 * @return	int				>0 if OK, <0 if KO
 */
function nsdtoolsSetOption($db, $name, $value)
{
	global $conf;

	if (!$value && preg_match('/_EDITLINES$/', $name)) {
		return dolibarr_set_const($db, $name, '0', 'chaine', 0, '', $conf->entity);	// Enabled if never set
	}

	return $value ? dolibarr_set_const($db, $name, '1', 'chaine', 0, '', $conf->entity) : dolibarr_del_const($db, $name, $conf->entity);
}

/*
 * Actions
 */

if (($action == 'nsdtools_set' || $action == 'nsdtools_setall') && GETPOST('token', 'alpha') !== currentToken()) {
	$langs->load('errors');
	setEventMessages($langs->trans('ErrorBadValueForParameter', 'token', 'token'), null, 'errors');
	$action = '';
}
if ($action == 'nsdtools_set' || $action == 'nsdtools_setall') {
	$suffix = GETPOST('suffix', 'aZ09');
	$value = GETPOSTINT('value') ? 1 : 0;
	$error = 0;
	if (isset($options[$suffix])) {
		$targets = array();
		if ($action == 'nsdtools_set') {
			$element = GETPOST('element', 'aZ09');
			if (isset($objects[$element])) {
				$targets[] = $objects[$element];
			}
		} else {
			// All the objects of the group of the table
			$group = GETPOST('group', 'aZ09');
			foreach ($objects as $obj) {
				if ($group == '' || $obj['group'] == $group) {
					$targets[] = $obj;
				}
			}
		}
		foreach ($targets as $obj) {
			if (!nsdtoolsOptionAvailable($obj, $suffix)) {
				continue;
			}
			// All the options of the object : each option available for the object
			$names = array($suffix);
			if ($suffix == 'ALLOPTIONS') {
				$names = array_filter($alloptions, function ($name) use ($obj) {
					return nsdtoolsOptionAvailable($obj, $name);
				});
			}
			foreach ($names as $name) {
				if (nsdtoolsSetOption($db, 'NSDTOOLS_'.$obj['key'].'_'.$name, $value) < 0) {
					$error++;
				}
			}
		}
	}
	if ($error) {
		setEventMessages($langs->trans('Error'), null, 'errors');
	} else {
		setEventMessages($langs->trans('SetupSaved'), null, 'mesgs');
	}
	header('Location: '.$_SERVER['PHP_SELF'].(GETPOST('sub', 'aZ09') ? '?sub='.GETPOST('sub', 'aZ09') : ''));
	exit;
}

/*
 * View
 */

$form = new Form($db);

$page_name = "NsdtoolsSetup";
llxHeader('', $langs->trans($page_name).' - '.$langs->trans('NsdtoolsTabDocuments'));

$linkback = '<a href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.$langs->trans("BackToModuleList").'</a>';
print load_fiche_titre($langs->trans($page_name), $linkback, 'object_nsdtools@nsdtools');

$head = nsdtoolsAdminPrepareHead();
print dol_get_fiche_head($head, 'documents', $langs->trans("Settings"), -1, "nsdtools@nsdtools");

if (empty($objects)) {
	print '<span class="opacitymedium">'.$langs->trans('NsdtoolsNoObjectEnabled').'</span>';
} else {
	print '<span class="opacitymedium">'.$langs->trans('NsdtoolsMatrixHelp').'</span><br><br>';

	$allobjects = $objects;
	$groups = array('customer' => array('NsdtoolsTabCustomer', 'company'), 'supplier' => array('NsdtoolsTabSupplier', 'supplier'));
	// Sub-tabs : one by group (customers, suppliers) that has an object
	$subtabs = array();
	foreach ($groups as $group => $groupinfo) {
		foreach ($allobjects as $obj) {
			if ($obj['group'] == $group) {
				$subtabs[$group] = $groupinfo;
				break;
			}
		}
	}
	$sub = GETPOST('sub', 'aZ09');
	if (!isset($subtabs[$sub])) {
		$sub = key($subtabs);
	}
	print '<style>
.nsdtools-subtabs { display: flex; flex-wrap: wrap; gap: 4px; border-bottom: 1px solid var(--colortopbordertitle1, #d5dbe3); margin: 0 0 14px; }
.nsdtools-subtab { padding: 8px 16px; border-radius: 10px 10px 0 0; color: inherit; text-decoration: none; border-bottom: 3px solid transparent; }
.nsdtools-subtab:hover { background: rgba(127, 127, 127, 0.12); }
.nsdtools-subtab.active { font-weight: 600; background: rgba(127, 127, 127, 0.1); border-bottom-color: var(--colortextlink, #3879B2); }
</style>';
	print '<div class="nsdtools-subtabs" role="tablist">';
	foreach ($subtabs as $group => $groupinfo) {
		print '<a href="'.$_SERVER['PHP_SELF'].'?sub='.$group.'" class="nsdtools-subtab'.($sub == $group ? ' active' : '').'" role="tab">'.img_picto('', $groupinfo[1], 'class="pictofixedwidth"').$langs->trans($groupinfo[0]).'</a>';
	}
	print '</div>';

	foreach ($groups as $group => $groupinfo) {
	if ($group != $sub) {
		continue;
	}
	// Objects of the group shown
	$objects = array_filter($allobjects, function ($obj) use ($group) {
		return $obj['group'] == $group;
	});
	if (empty($objects)) {
		continue;
	}

	$url = $_SERVER['PHP_SELF'].'?token='.newToken().'&sub='.$group;
	$nbcol = count($objects) + 2;

	print '<div class="div-table-responsive-no-min">';
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre">';
	print '<th>'.$langs->trans('Parameter').'</th>';
	print '<th class="center">'.$langs->trans('NsdtoolsAll').'</th>';
	foreach ($objects as $obj) {
		print '<th class="center">'.img_picto('', $obj['picto'], 'class="pictofixedwidth"').$langs->trans($obj['label']).'</th>';
	}
	print '</tr>';

	$section = 0;
	foreach ($options as $suffix => $sec) {
		// Option available on at least one object of the group
		$available = array();
		foreach ($objects as $element => $obj) {
			if (nsdtoolsOptionAvailable($obj, $suffix)) {
				$available[$element] = $obj;
			}
		}
		if (empty($available)) {
			continue;
		}
		if ($sec != $section) {
			$section = $sec;
			print '<tr class="liste_titre"><td colspan="'.$nbcol.'">'.$langs->trans('NsdtoolsMatrixSection'.$sec).'</td></tr>';
		}

		$label = $langs->trans('NsdtoolsSet_'.$suffix);
		$tooltipkey = 'NsdtoolsSet_'.$suffix.'_Tooltip';
		$tooltip = $langs->trans($tooltipkey);
		print '<tr class="oddeven">';
		print '<td>'.($tooltip != $tooltipkey ? $form->textwithpicto($label, $tooltip) : $label).'</td>';

		// All : enabled on all, disabled on all, or mixed (a click enables on all)
		$nbon = 0;
		$nbpart = 0;
		foreach ($available as $obj) {
			$state = nsdtoolsOptionState($obj, $suffix, $alloptions);
			if ($state == 1) {
				$nbon++;
			} elseif ($state == -1) {
				$nbpart++;
			}
		}
		$allon = ($nbon == count($available));
		$nbon += $nbpart;
		$picto = $allon ? img_picto($langs->trans('NsdtoolsAllEnabled'), 'switch_on') : ($nbon ? img_picto($langs->trans('NsdtoolsMixed'), 'switch_on', 'class="opacitymedium"') : img_picto($langs->trans('NsdtoolsAllDisabled'), 'switch_off'));
		print '<td class="center"><a href="'.$url.'&action=nsdtools_setall&group='.urlencode($group).'&suffix='.urlencode($suffix).'&value='.($allon ? 0 : 1).'">'.$picto.'</a></td>';

		foreach ($objects as $element => $obj) {
			if (!isset($available[$element])) {
				print '<td class="center opacitymedium" title="'.dol_escape_htmltag($langs->trans('NsdtoolsNotAvailable')).'">—</td>';
				continue;
			}
			// Partly enabled (all the options : some options only) : pale switch, a click enables all
			$state = nsdtoolsOptionState($obj, $suffix, $alloptions);
			$picto = ($state == 1) ? img_picto($langs->trans('Enabled'), 'switch_on') : ($state == -1 ? img_picto($langs->trans('NsdtoolsMixedOptions'), 'switch_on', 'class="opacitymedium"') : img_picto($langs->trans('Disabled'), 'switch_off'));
			print '<td class="center"><a href="'.$url.'&action=nsdtools_set&element='.urlencode($element).'&suffix='.urlencode($suffix).'&value='.($state == 1 ? 0 : 1).'">'.$picto.'</a></td>';
		}
		print '</tr>';
	}
	print '</table>';
	print '</div>';
	print '<br>';
	}
}

print dol_get_fiche_end();

llxFooter();
$db->close();
