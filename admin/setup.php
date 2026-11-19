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
 * \file    nsdtools/admin/setup.php
 * \ingroup nsdtools
 * \brief   Nsdtools setup page.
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
$backtopage = GETPOST('backtopage', 'alpha');
$var = GETPOST('var', 'alpha');
$vartxt = GETPOST('vartxt', 'alpha');
$value = GETPOST($var, 'alpha');
$valuetxt = GETPOST($vartxt, 'alpha');
$varcolor = GETPOST('varcolor', 'alpha');
$varround = GETPOST('varround', 'alpha');
$value = GETPOST('value', 'alpha');


// Buttons of the cards and general options, common to all the objects (options of each object : tabs Customers and Suppliers, see objectsmatrix.inc.php)
$arrayofparameters = array(
	'NSDTOOLS_BUTTONS'			=> array('type' => 'titletab', 'title' => 'NSDTOOLS_BUTTONS'),
	'TABDEB'					=> array('type' => 'tabdeb'),
	'NSDTOOLS_HIDEDESC_LABEL'	=> array('type' => 'text', 'size' => '40', 'default' => $langs->transnoentitiesnoconv('NsdtoolsHideLinesDesc'), 'Tooltip' => 1),
	'NSDTOOLS_HIDEDESC_COLOR'	=> array('type' => 'color', 'Tooltip' => 1),
	'NSDTOOLS_SHOWDESC_LABEL'	=> array('type' => 'text', 'size' => '40', 'default' => $langs->transnoentitiesnoconv('NsdtoolsShowLinesDesc'), 'Tooltip' => 1),
	'NSDTOOLS_SHOWDESC_COLOR'	=> array('type' => 'color', 'Tooltip' => 1),
	'NSDTOOLS_SAVELINES_LABEL'	=> array('type' => 'text', 'size' => '40', 'default' => $langs->transnoentitiesnoconv('NsdtoolsSaveLines'), 'Tooltip' => 1),
	'NSDTOOLS_SAVELINES_COLOR'	=> array('type' => 'color', 'Tooltip' => 1),
	'TABFIN'					=> array('type' => 'tabfin'),
	'NSDTOOLS_LISTSOPT'			=> array('type' => 'titletab', 'title' => 'NSDTOOLS_LISTSOPT'),
	'TABDEB1'					=> array('type' => 'tabdeb'),
	'NSDTOOLS_STICKYLISTHEADER'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_LISTBOX'			=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_LISTCOLS_RESIZE'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_LISTCOLS_AUTOFIT'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_LISTCOLS_PIN'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_LISTCOLS_HIDE'	=> array('type' => 'bool', 'Tooltip' => 1, 'default' => 1),
	'NSDTOOLS_LISTCOLS_SELLEFT'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_LISTSELECT_SEARCH'	=> array('type' => 'bool', 'Tooltip' => 1, 'default' => 1),
	'TABFIN1'					=> array('type' => 'tabfin'),
	'NSDTOOLS_PRODSEL'			=> array('type' => 'titletab', 'title' => 'NSDTOOLS_PRODSEL'),
	'TABDEB2'					=> array('type' => 'tabdeb'),
	'NSDTOOLS_PRODSEL_FULL'		=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_PRODSEL_WIDE'		=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_PRODSEL_MULTI'	=> array('type' => 'bool', 'Tooltip' => 1),
	'TABFIN2'					=> array('type' => 'tabfin'),
	'NSDTOOLS_GENERAL'			=> array('type' => 'titletab', 'title' => 'NSDTOOLS_GENERAL'),
	'TABDEB0'					=> array('type' => 'tabdeb'),
	'NSDTOOLS_DELETELINES'		=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_DELETELINES_NOCONFIRM'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_STICKYBUTTONS'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_STICKYHEADER'		=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_STICKYTABS'		=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_STICKYBREADCRUMB'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_PRODDATEC'		=> array('type' => 'bool', 'Tooltip' => 1, 'default' => 1),
	'NSDTOOLS_ADDLINE_RANK'		=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_HIDEZONE'			=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_SEP_LOGIN'		=> array('type' => 'sep', 'col' => 3, 'title' => $langs->trans('NsdtoolsSepLogin')),
	'NSDTOOLS_LOGIN_WHITE'		=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_LOGIN_COLOR'		=> array('type' => 'color', 'Tooltip' => 1),
	'TABFIN0'					=> array('type' => 'tabfin'),
);
// Breadcrumb always visible : only with the module Breadcrumb
if (!isModEnabled('breadcrumb')) {
	unset($arrayofparameters['NSDTOOLS_STICKYBREADCRUMB']);
}


// Labels / colors of the buttons saved by the first versions for the proposals only : moved to the common options
nsdtoolsMigrateButtonOptions($db);

$error = 0;
$setupnotempty = 0;
$defaultvalue = isset($arrayofparameters[$var]['default']) ? $arrayofparameters[$var]['default'] : '';
// Labels of the buttons : "Default value" empties the label, so that the standard label stays translated for each user
// (the default declared above only shows the button)
if ($action == 'reset' && in_array($var, array('NSDTOOLS_HIDEDESC_LABEL', 'NSDTOOLS_SHOWDESC_LABEL', 'NSDTOOLS_SAVELINES_LABEL'))) {
	$defaultvalue = '';
}

/*
 * Actions
 */

include DOL_DOCUMENT_ROOT.'/core/actions_setmoduleoptions.inc.php';

nsinfoAction($action, $var, $value, $vartxt, $varround, $valuetxt, $defaultvalue, $varcolor);

// Labels / colors of the buttons not set (default values) : show the values really used (translated label, color of the
// action buttons of the theme) instead of an empty field and a black color (display only, nothing saved)
$themebtncolor = implode(', ', array_slice(array_map('trim', explode(',', getDolGlobalString('THEME_ELDY_BTNACTION', '150, 110, 162'))), 0, 3));
foreach (array('HIDEDESC' => 'NsdtoolsHideLinesDesc', 'SHOWDESC' => 'NsdtoolsShowLinesDesc', 'SAVELINES' => 'NsdtoolsSaveLines') as $button => $langkey) {
	if (getDolGlobalString('NSDTOOLS_'.$button.'_LABEL') === '') {
		$conf->global->{'NSDTOOLS_'.$button.'_LABEL'} = $langs->transnoentitiesnoconv($langkey);
	}
	if (getDolGlobalString('NSDTOOLS_'.$button.'_COLOR') === '') {
		$conf->global->{'NSDTOOLS_'.$button.'_COLOR'} = $themebtncolor;
	}
}


/*
 * View
 */
$formother = new FormOther($db);
$form = new Form($db);


$page_name = "NsdtoolsSetup";
llxHeader('', $langs->trans($page_name));

// Subheader
$linkback = '<a href="'.($backtopage ? $backtopage : DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1').'">'.$langs->trans("BackToModuleList").'</a>';

print load_fiche_titre($langs->trans($page_name), $linkback, 'object_nsdtools@nsdtools');

// Configuration header
$head = nsdtoolsAdminPrepareHead();
print dol_get_fiche_head($head, 'settings', $langs->trans("Settings"), -1, "nsdtools@nsdtools");

// One vertical tab by section of options (the sections are the titles of the table above), each with its colored icon ; the tab chosen is kept
ob_start();
nsinfoSetup($arrayofparameters);
$html = ob_get_clean();
$sections = array(
	array('NsdtoolsSectionButtons', 'fa-palette', '#e67e22'),
	array('NsdtoolsSectionLists', 'fa-th-list', '#16a085'),
	array('NsdtoolsSectionProdSel', 'fa-cart-plus', '#E67E22'),
	array('NsdtoolsSectionGeneral', 'fa-sliders-h', '#3879B2'),
);
$parts = preg_split('/(?=<table class="centpercent notopnoleftnoright table-fiche-title)/', $html, -1, PREG_SPLIT_NO_EMPTY);
$parts = array_values(array_filter($parts, function ($part) {
	return trim($part) !== '';
}));
if (count($parts) == count($sections)) {
	// General options first, then the lists, then the buttons (the parameters are declared in the reverse order)
	$sections = array_reverse($sections);
	$parts = array_reverse($parts);
	// Vertical tabs (framework NSINFO), the last one opened is kept
	$vhead = array();
	foreach ($sections as $i => $section) {
		$vhead[] = array('#section'.$i, nsinfoFaIcon(preg_replace('/^fa-/', '', $section[1]), $section[2], 'solid', 'paddingright pictofixedwidth').dol_escape_htmltag($langs->trans($section[0])), 'section'.$i);
	}
	nsinfoVerticalTabsStart($vhead, '');
	foreach ($parts as $i => $part) {
		// The tab already gives the title of the section
		$part = preg_replace('#^\s*<table class="centpercent notopnoleftnoright table-fiche-title.*?</table>\s*#s', '', $part, 1);
		print '<div class="nsdtools-section" data-section="'.$i.'">'.$part.'</div>';
	}
	print '<script>
jQuery(function() {
	var tabs = jQuery(".nsinfo-vtabs-nav a"), sections = jQuery(".nsdtools-section"), key = "nsdtools_section";
	function show(i) {
		i = +i;
		if (!sections.filter("[data-section=" + i + "]").length) { i = 0; }
		tabs.removeClass("active").filter("[href=\\"#section" + i + "\\"]").addClass("active");
		sections.hide().filter("[data-section=" + i + "]").show();
		try { window.localStorage.setItem(key, i); } catch (e) {}
	}
	var start = 0, m = /^#section(\\d+)$/.exec(window.location.hash || "");
	if (m) { start = +m[1]; } else { try { start = +(window.localStorage.getItem(key) || 0); } catch (e) {} }
	tabs.on("click", function(ev) { ev.preventDefault(); show((jQuery(this).attr("href") || "").replace("#section", "")); });
	show(start);
});
</script>';
	nsinfoVerticalTabsEnd();
} else {
	print $html;
}

// Page end
print dol_get_fiche_end();

llxFooter();
$db->close();
