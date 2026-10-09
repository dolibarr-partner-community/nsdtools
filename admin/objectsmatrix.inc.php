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
 * \brief   Setup of the objects of a group (tab Customers or Suppliers) : table with a row by option and a column by object
 *          whose module is enabled (included by admin/customer.php or admin/supplier.php, $nsdtoolsgroup defined before).
 *
 * Each cell switches the option NSDTOOLS_<KEY>_<SUFFIX> of one object ; the column "All" switches the option for all the
 * objects of the group where it is available (a disabled option is a deleted constant, as with nsinfoSetup).
 */

if (empty($nsdtoolsgroup) || !in_array($nsdtoolsgroup, array('customer', 'supplier'))) {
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
	if ($obj['group'] == $nsdtoolsgroup && isModEnabled($obj['module'])) {
		$objects[$element] = $obj;
	}
}

// Options : suffix => array(label key, section) ; tooltip key = label key + _Tooltip if it exists
$options = array(
	'HIDEDESC' => 1, 'EDITLABEL' => 2, 'EDITVAT' => 2, 'EDITPUHT' => 2, 'EDITPUTTC' => 2, 'EDITQTY' => 2, 'EDITUNIT' => 2,
	'EDITDISCOUNT' => 2, 'EDITBUYPRICE' => 2, 'SAVELINES_NORMAL' => 2,
);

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
			$targets = $objects;
		}
		foreach ($targets as $obj) {
			if (nsdtoolsOptionAvailable($obj, $suffix) && nsdtoolsSetOption($db, 'NSDTOOLS_'.$obj['key'].'_'.$suffix, $value) < 0) {
				$error++;
			}
		}
	}
	if ($error) {
		setEventMessages($langs->trans('Error'), null, 'errors');
	} else {
		setEventMessages($langs->trans('SetupSaved'), null, 'mesgs');
	}
	header('Location: '.$_SERVER['PHP_SELF']);
	exit;
}

/*
 * View
 */

$form = new Form($db);

$page_name = "NsdtoolsSetup";
llxHeader('', $langs->trans($page_name).' - '.$langs->trans($nsdtoolsgroup == 'customer' ? 'NsdtoolsTabCustomer' : 'NsdtoolsTabSupplier'));

$linkback = '<a href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.$langs->trans("BackToModuleList").'</a>';
print load_fiche_titre($langs->trans($page_name), $linkback, 'object_nsdtools@nsdtools');

$head = nsdtoolsAdminPrepareHead();
print dol_get_fiche_head($head, $nsdtoolsgroup, $langs->trans("Settings"), -1, "nsdtools@nsdtools");

if (empty($objects)) {
	print '<span class="opacitymedium">'.$langs->trans('NsdtoolsNoObjectEnabled').'</span>';
} else {
	print '<span class="opacitymedium">'.$langs->trans('NsdtoolsMatrixHelp').'</span><br><br>';

	$url = $_SERVER['PHP_SELF'].'?token='.newToken();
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
		foreach ($available as $obj) {
			if (getDolGlobalInt('NSDTOOLS_'.$obj['key'].'_'.$suffix)) {
				$nbon++;
			}
		}
		$allon = ($nbon == count($available));
		$picto = $allon ? img_picto($langs->trans('NsdtoolsAllEnabled'), 'switch_on') : ($nbon ? img_picto($langs->trans('NsdtoolsMixed'), 'switch_on', 'class="opacitymedium"') : img_picto($langs->trans('NsdtoolsAllDisabled'), 'switch_off'));
		print '<td class="center"><a href="'.$url.'&action=nsdtools_setall&suffix='.urlencode($suffix).'&value='.($allon ? 0 : 1).'">'.$picto.'</a></td>';

		foreach ($objects as $element => $obj) {
			if (!isset($available[$element])) {
				print '<td class="center opacitymedium" title="'.dol_escape_htmltag($langs->trans('NsdtoolsNotAvailable')).'">—</td>';
				continue;
			}
			$on = getDolGlobalInt('NSDTOOLS_'.$obj['key'].'_'.$suffix);
			print '<td class="center"><a href="'.$url.'&action=nsdtools_set&element='.urlencode($element).'&suffix='.urlencode($suffix).'&value='.($on ? 0 : 1).'">'.img_picto($langs->trans($on ? 'Enabled' : 'Disabled'), $on ? 'switch_on' : 'switch_off').'</a></td>';
		}
		print '</tr>';
	}
	print '</table>';
	print '</div>';
}

print dol_get_fiche_end();

llxFooter();
$db->close();
