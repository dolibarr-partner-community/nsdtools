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
	'NSDTOOLS_GENERAL'			=> array('type' => 'titletab', 'title' => 'NSDTOOLS_GENERAL'),
	'TABDEB0'					=> array('type' => 'tabdeb'),
	'NSDTOOLS_DELETELINES'		=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_DELETELINES_NOCONFIRM'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_STICKYBUTTONS'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_STICKYHEADER'		=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_STICKYTABS'		=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_STICKYBREADCRUMB'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_STICKYLISTHEADER'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_TIMECLOCK'		=> array('type' => 'bool', 'Tooltip' => 1),
	'TABFIN0'					=> array('type' => 'tabfin'),
	'NSDTOOLS_DATES'			=> array('type' => 'titletab', 'title' => 'NSDTOOLS_DATES'),
	'TABDEB1'					=> array('type' => 'tabdeb'),
	'NSDTOOLS_LISTRANGE'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_PROPAL_DAYS'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_ORDER_DAYS'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_SUPPLIERPROPOSAL_DAYS'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_CONTRACT_DAYS'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_PROJECT_PERIOD'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_EVENT_DAYS'	=> array('type' => 'bool', 'Tooltip' => 1),
	'TABFIN1'					=> array('type' => 'tabfin'),
	'NSDTOOLS_DATES_ACCOUNTING'	=> array('type' => 'titletab', 'title' => 'NSDTOOLS_DATES_ACCOUNTING'),
	'TABDEB2'					=> array('type' => 'tabdeb'),
	'NSDTOOLS_INVOICE_DAYS'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_SUPPLIERINVOICE_DAYS'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_SALARY_PERIOD'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_SALARY_DAYS'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_SOCIALCONTRIB_DAYS'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_VAT_DAYS'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_LOAN_PERIOD'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_DONATION_DAYS'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_EXPENSEREPORT_PERIOD'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_TRIP_DAYS'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_JOURNAL_PERIOD'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_REPORT_PERIOD'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_BOOKKEEPING_DAYS'	=> array('type' => 'bool', 'Tooltip' => 1),
	'NSDTOOLS_FISCALYEAR_PERIOD'	=> array('type' => 'bool', 'Tooltip' => 1),
	'TABFIN2'					=> array('type' => 'tabfin'),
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

// One tab by section of options (the sections are the titles of the table above), each with its colored icon ; the tab chosen is kept
ob_start();
nsinfoSetup($arrayofparameters);
$html = ob_get_clean();
$sections = array(
	array('NsdtoolsSectionButtons', 'fa-palette', '#e67e22'),
	array('NsdtoolsSectionGeneral', 'fa-sliders-h', '#3879B2'),
	array('NsdtoolsSectionDates', 'fa-calendar-alt', '#2e9e6b'),
	array('NsdtoolsSectionAccounting', 'fa-calculator', '#8e44ad'),
);
$parts = preg_split('/(?=<table class="centpercent notopnoleftnoright table-fiche-title)/', $html, -1, PREG_SPLIT_NO_EMPTY);
$parts = array_values(array_filter($parts, function ($part) {
	return trim($part) !== '';
}));
if (count($parts) == count($sections)) {
	print '<div class="nsdtools-subtabs" role="tablist">';
	foreach ($sections as $i => $section) {
		print '<a href="#section'.$i.'" class="nsdtools-subtab" data-section="'.$i.'" role="tab"><i class="fas '.$section[1].' paddingright" style="color: '.$section[2].';"></i>'.$langs->trans($section[0]).'</a>';
	}
	print '</div>';
	foreach ($parts as $i => $part) {
		// The tab already gives the title of the section
		$part = preg_replace('#^\s*<table class="centpercent notopnoleftnoright table-fiche-title.*?</table>\s*#s', '', $part, 1);
		print '<div class="nsdtools-section" data-section="'.$i.'">'.$part.'</div>';
	}
	print '<style>
.nsdtools-subtabs { display: flex; flex-wrap: wrap; gap: 4px; border-bottom: 1px solid var(--colortopbordertitle1, #d5dbe3); margin: 0 0 14px; }
.nsdtools-subtab { padding: 8px 16px; border-radius: 10px 10px 0 0; color: inherit; text-decoration: none; border-bottom: 3px solid transparent; }
.nsdtools-subtab:hover { background: rgba(127, 127, 127, 0.12); }
.nsdtools-subtab.active { font-weight: 600; background: rgba(127, 127, 127, 0.1); border-bottom-color: var(--colortextlink, #3879B2); }
</style>
<script>
jQuery(function() {
	var tabs = jQuery(".nsdtools-subtab"), sections = jQuery(".nsdtools-section"), key = "nsdtools_section";
	function show(i) {
		i = +i;
		if (!sections.filter("[data-section=" + i + "]").length) { i = 0; }
		tabs.removeClass("active").filter("[data-section=" + i + "]").addClass("active");
		sections.hide().filter("[data-section=" + i + "]").show();
		try { window.localStorage.setItem(key, i); } catch (e) {}
	}
	var start = 0, m = /^#section(\\d+)$/.exec(window.location.hash || "");
	if (m) { start = +m[1]; } else { try { start = +(window.localStorage.getItem(key) || 0); } catch (e) {} }
	tabs.on("click", function(ev) { ev.preventDefault(); show(jQuery(this).data("section")); });
	show(start);
});
</script>';
} else {
	print $html;
}

// Page end
print dol_get_fiche_end();

llxFooter();
$db->close();
