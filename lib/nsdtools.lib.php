<?php
/* Copyright (C) 2026		Nicolas Silobre					<contact@ns-info.fr>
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
 * \file    nsdtools/lib/nsdtools.lib.php
 * \ingroup nsdtools
 * \brief   Library files with common functions for Nsdtools
 */

/**
 * Lists of Dolibarr whose columns can be moved by the users (option NSDTOOLS_LISTCOLS_<KEY> of each list, order saved by
 * user in the parameter NSDTOOLS_COLS_<KEY>, see ajax/listcolumns.php)
 *
 * Lists of the complementary modules (folder custom) are added : see nsdtoolsCustomLists().
 *
 * @param	bool	$withcustom		Add the lists of the complementary modules (scan of the folder custom, done once)
 * @return array<string,array{file:string,label:string,picto:string,custom?:int}>	Lists by key (file : end of the path of the page, label : translation key)
 */
function nsdtoolsLists($withcustom = true)
{
	$lists = array(
		'PROPAL' => array('file' => '/comm/propal/list.php', 'label' => 'NSDTOOLS_LISTCOLS_PROPAL', 'picto' => 'propal'),
		'ORDER' => array('file' => '/commande/list.php', 'label' => 'NSDTOOLS_LISTCOLS_ORDER', 'picto' => 'order'),
		'SHIPPING' => array('file' => '/expedition/list.php', 'label' => 'NSDTOOLS_LISTCOLS_SHIPPING', 'picto' => 'dolly'),
		'INVOICE' => array('file' => '/compta/facture/list.php', 'label' => 'NSDTOOLS_LISTCOLS_INVOICE', 'picto' => 'bill'),
		'SUPPLIER_PROPOSAL' => array('file' => '/supplier_proposal/list.php', 'label' => 'NSDTOOLS_LISTCOLS_SUPPLIER_PROPOSAL', 'picto' => 'supplier_proposal'),
		'SUPPLIER_ORDER' => array('file' => '/fourn/commande/list.php', 'label' => 'NSDTOOLS_LISTCOLS_SUPPLIER_ORDER', 'picto' => 'supplier_order'),
		'RECEPTION' => array('file' => '/reception/list.php', 'label' => 'NSDTOOLS_LISTCOLS_RECEPTION', 'picto' => 'dolly'),
		'SUPPLIER_INVOICE' => array('file' => '/fourn/facture/list.php', 'label' => 'NSDTOOLS_LISTCOLS_SUPPLIER_INVOICE', 'picto' => 'supplier_invoice'),
		'SUPPLIER_PAYMENT' => array('file' => '/fourn/paiement/list.php', 'label' => 'NSDTOOLS_LISTCOLS_SUPPLIER_PAYMENT', 'picto' => 'payment'),
		'PAYMENT' => array('file' => '/compta/paiement/list.php', 'label' => 'NSDTOOLS_LISTCOLS_PAYMENT', 'picto' => 'payment'),
		'CONTRACT' => array('file' => '/contrat/list.php', 'label' => 'NSDTOOLS_LISTCOLS_CONTRACT', 'picto' => 'contract'),
		'INTERVENTION' => array('file' => '/fichinter/list.php', 'label' => 'NSDTOOLS_LISTCOLS_INTERVENTION', 'picto' => 'intervention'),
		'PRODUCT' => array('file' => '/product/list.php', 'label' => 'NSDTOOLS_LISTCOLS_PRODUCT', 'picto' => 'product'),
		'THIRDPARTY' => array('file' => '/societe/list.php', 'label' => 'NSDTOOLS_LISTCOLS_THIRDPARTY', 'picto' => 'company'),
		'CONTACT' => array('file' => '/contact/list.php', 'label' => 'NSDTOOLS_LISTCOLS_CONTACT', 'picto' => 'contact'),
		'PROJECT' => array('file' => '/projet/list.php', 'label' => 'NSDTOOLS_LISTCOLS_PROJECT', 'picto' => 'project'),
		'TASK' => array('file' => '/projet/tasks/list.php', 'label' => 'NSDTOOLS_LISTCOLS_TASK', 'picto' => 'projecttask'),
		'EVENT' => array('file' => '/comm/action/list.php', 'label' => 'NSDTOOLS_LISTCOLS_EVENT', 'picto' => 'action'),
		'TICKET' => array('file' => '/ticket/list.php', 'label' => 'NSDTOOLS_LISTCOLS_TICKET', 'picto' => 'ticket'),
		'USER' => array('file' => '/user/list.php', 'label' => 'NSDTOOLS_LISTCOLS_USER', 'picto' => 'user'),
		'DONATION' => array('file' => '/don/list.php', 'label' => 'NSDTOOLS_LISTCOLS_DONATION', 'picto' => 'donation'),
		'SALARY' => array('file' => '/salaries/list.php', 'label' => 'NSDTOOLS_LISTCOLS_SALARY', 'picto' => 'salary'),
		'HOLIDAY' => array('file' => '/holiday/list.php', 'label' => 'NSDTOOLS_LISTCOLS_HOLIDAY', 'picto' => 'holiday'),
		'EXPENSEREPORT' => array('file' => '/expensereport/list.php', 'label' => 'NSDTOOLS_LISTCOLS_EXPENSEREPORT', 'picto' => 'trip'),
		'BOOKKEEPING' => array('file' => '/accountancy/bookkeeping/list.php', 'label' => 'NSDTOOLS_LISTCOLS_BOOKKEEPING', 'picto' => 'accountancy'),
		'MEMBER' => array('file' => '/adherents/list.php', 'label' => 'NSDTOOLS_LISTCOLS_MEMBER', 'picto' => 'member'),
		'BANKENTRY' => array('file' => '/compta/bank/bankentries_list.php', 'label' => 'NSDTOOLS_LISTCOLS_BANKENTRY', 'picto' => 'bank_account'),
		'BANKACCOUNT' => array('file' => '/compta/bank/list.php', 'label' => 'NSDTOOLS_LISTCOLS_BANKACCOUNT', 'picto' => 'bank_account'),
		'DIRECTDEBIT_ORDER' => array('file' => '/compta/prelevement/orders_list.php', 'label' => 'NSDTOOLS_LISTCOLS_DIRECTDEBIT_ORDER', 'picto' => 'payment'),
		'DIRECTDEBIT_LINE' => array('file' => '/compta/prelevement/list.php', 'label' => 'NSDTOOLS_LISTCOLS_DIRECTDEBIT_LINE', 'picto' => 'payment'),
		'DIRECTDEBIT_REQUEST' => array('file' => '/compta/prelevement/demandes.php', 'label' => 'NSDTOOLS_LISTCOLS_DIRECTDEBIT_REQUEST', 'picto' => 'payment'),
		'DIRECTDEBIT_REJECT' => array('file' => '/compta/prelevement/rejets.php', 'label' => 'NSDTOOLS_LISTCOLS_DIRECTDEBIT_REJECT', 'picto' => 'payment'),
		'DIRECTDEBIT_INVOICE' => array('file' => '/compta/prelevement/factures.php', 'label' => 'NSDTOOLS_LISTCOLS_DIRECTDEBIT_INVOICE', 'picto' => 'payment'),
		'PARTNERSHIP' => array('file' => '/partnership/partnership_list.php', 'label' => 'NSDTOOLS_LISTCOLS_PARTNERSHIP', 'picto' => 'partnership'),
	);
	foreach ($lists as $key => $list) {
		if (!is_file(DOL_DOCUMENT_ROOT.$list['file'])) {
			unset($lists[$key]);
		}
	}
	if ($withcustom) {
		$lists += nsdtoolsCustomLists();
	}

	return $lists;
}

/**
 * Key of the option of a list of a complementary module (folder custom) from the path of the page :
 * '/followathena/filerenew_list.php' gives 'CUSTOM_FOLLOWATHENA_FILERENEW_LIST'
 *
 * @param	string	$path	Path of the page from the folder custom (starts with /)
 * @return	string			Key (letters, digits and _)
 */
function nsdtoolsCustomListKey($path)
{
	return 'CUSTOM_'.trim(preg_replace('/[^A-Z0-9]+/', '_', strtoupper(preg_replace('/\.php$/i', '', $path))), '_');
}

/**
 * A list of a complementary module (folder custom) has its columns movable unless it was disabled in the setup
 * (constant NSDTOOLS_LISTCOLS_OFF_<KEY> : the lists are found on the fly, nothing to create at the activation of the module)
 *
 * @param	string	$key	Key of the list (see nsdtoolsCustomListKey())
 * @return	bool
 */
function nsdtoolsCustomListEnabled($key)
{
	return !getDolGlobalInt('NSDTOOLS_LISTCOLS_OFF_'.$key);
}

/**
 * Lists of the complementary modules (folder custom) : pages list.php, xxx_list.php or xxx_listall.php at the root of the module
 * or in core/<element>/, that print a table of titles of Dolibarr (liste_titre) ; the scan is done once by request
 *
 * @return array<string,array{file:string,label:string,picto:string,custom:int}>	Lists by key
 */
function nsdtoolsCustomLists()
{
	static $found = null;

	if ($found !== null) {
		return $found;
	}
	$found = array();
	$root = DOL_DOCUMENT_ROOT.'/custom';
	$files = array_merge((array) glob($root.'/*/*list*.php'), (array) glob($root.'/*/core/*/*list*.php'));
	sort($files);
	foreach ($files as $file) {
		$rel = substr($file, strlen($root));
		if (!preg_match('/(^|_|\/|[a-z])list(all|mod|copie|modcopie|fiche|om)?\.php$/i', $rel) || preg_match('#/(modules|boxes|triggers)/#', $rel) || strpos(basename($rel), 'class') !== false) {
			continue;
		}
		if (!preg_match('/liste_titre|getTitleFieldOfList/', (string) @file_get_contents($file))) {
			continue;
		}
		$found[nsdtoolsCustomListKey($rel)] = array('file' => $rel, 'label' => 'NSDTOOLS_LISTCOLS_'.nsdtoolsCustomListKey($rel), 'picto' => 'generic', 'custom' => 1);
	}

	return $found;
}

/**
 * Objects managed by the module (cards with the button to hide the descriptions of the lines, input and deletion of the lines)
 * - key : part of the names of the options of the setup (NSDTOOLS_<KEY>_...)
 * - group : tab of the setup ('customer' or 'supplier'), module : Dolibarr module of the object (column of the setup shown only if enabled)
 * - context : hook context of the card, class : class of the object, table : table of the extrafields
 * - rights : permissions to modify the object (one is enough), customer : customer document (sale VAT, margins, minimum price)
 * - haslabel : the label of the line can be modified (saved by the method updateline() of the object, or by the module if labelsql)
 * - labelsql : label of the line not managed by Dolibarr (not saved by updateline(), not loaded by fetch_lines()) : saved in the
 *   column label of the table of the lines by the module, loaded on the card and before the generation of the PDF
 * - features : functions of the module available on this object ('edit' : input of the lines, 'delete' : deletion of several lines)
 * - recalc : totals of the object recalculated by update_price() after a deletion of lines (objects with amounts)
 * - buttons : 'hook' (hook addMoreActionsButtons of the card) or 'footer' (card without this hook : buttons added at the end of the page)
 * - label : translation key of the name of the object, picto : picto of the tab
 *
 * @return array<string,array<string,mixed>>	Objects by element
 */
function nsdtoolsObjects()
{
	$doc = array('features' => array('edit', 'delete'), 'recalc' => true, 'buttons' => 'hook');

	return array(
		'propal' => $doc + array('key' => 'PROPAL', 'group' => 'customer', 'module' => 'propal', 'context' => 'propalcard', 'class' => 'Propal', 'table' => 'propal',
			'rights' => array(array('propal', 'creer')), 'customer' => true, 'haslabel' => true, 'label' => 'NsdtoolsObjPropal', 'picto' => 'propal'),
		'commande' => $doc + array('key' => 'COMMANDE', 'group' => 'customer', 'module' => 'order', 'context' => 'ordercard', 'class' => 'Commande', 'table' => 'commande',
			'rights' => array(array('commande', 'creer')), 'customer' => true, 'haslabel' => true, 'label' => 'NsdtoolsObjCommande', 'picto' => 'order'),
		'shipping' => array('key' => 'SHIPPING', 'group' => 'customer', 'module' => 'shipping', 'context' => 'expeditioncard', 'class' => 'Expedition', 'table' => 'expedition',
			'rights' => array(array('expedition', 'creer')), 'customer' => true, 'haslabel' => false, 'label' => 'NsdtoolsObjShipping', 'picto' => 'dolly',
			'features' => array('delete'), 'recalc' => false, 'buttons' => 'hook'),
		'facture' => $doc + array('key' => 'FACTURE', 'group' => 'customer', 'module' => 'invoice', 'context' => 'invoicecard', 'class' => 'Facture', 'table' => 'facture',
			'rights' => array(array('facture', 'creer')), 'customer' => true, 'haslabel' => true, 'label' => 'NsdtoolsObjFacture', 'picto' => 'bill'),
		'facturerec' => $doc + array('key' => 'FACTUREREC', 'group' => 'customer', 'module' => 'invoice', 'context' => 'invoicereccard', 'class' => 'FactureRec', 'table' => 'facture_rec',
			'rights' => array(array('facture', 'creer')), 'customer' => true, 'haslabel' => true, 'label' => 'NsdtoolsObjFactureRec', 'picto' => 'bill'),
		'supplier_proposal' => $doc + array('key' => 'SUPPLIER_PROPOSAL', 'group' => 'supplier', 'module' => 'supplier_proposal', 'context' => 'supplier_proposalcard', 'class' => 'SupplierProposal', 'table' => 'supplier_proposal',
			'rights' => array(array('supplier_proposal', 'creer')), 'customer' => false, 'haslabel' => true, 'label' => 'NsdtoolsObjSupplierProposal', 'picto' => 'supplier_proposal'),
		'order_supplier' => $doc + array('key' => 'ORDER_SUPPLIER', 'group' => 'supplier', 'module' => 'supplier_order', 'context' => 'ordersuppliercard', 'class' => 'CommandeFournisseur', 'table' => 'commande_fournisseur',
			'rights' => array(array('fournisseur', 'commande', 'creer'), array('supplier_order', 'creer')), 'customer' => false, 'haslabel' => true, 'labelsql' => true, 'label' => 'NsdtoolsObjOrderSupplier', 'picto' => 'supplier_order'),
		'reception' => array('key' => 'RECEPTION', 'group' => 'supplier', 'module' => 'reception', 'context' => 'receptioncard', 'class' => 'Reception', 'table' => 'reception',
			'rights' => array(array('reception', 'creer')), 'customer' => false, 'haslabel' => false, 'label' => 'NsdtoolsObjReception', 'picto' => 'dollyrevert',
			'features' => array('delete'), 'recalc' => false, 'buttons' => 'hook'),
		'invoice_supplier' => $doc + array('key' => 'INVOICE_SUPPLIER', 'group' => 'supplier', 'module' => 'supplier_invoice', 'context' => 'invoicesuppliercard', 'class' => 'FactureFournisseur', 'table' => 'facture_fourn',
			'rights' => array(array('fournisseur', 'facture', 'creer'), array('supplier_invoice', 'creer')), 'customer' => false, 'haslabel' => true, 'labelsql' => true, 'label' => 'NsdtoolsObjInvoiceSupplier', 'picto' => 'supplier_invoice'),
		'invoice_supplier_rec' => array('key' => 'INVOICE_SUPPLIER_REC', 'group' => 'supplier', 'module' => 'supplier_invoice', 'context' => 'supplierinvoicereccard', 'class' => 'FactureFournisseurRec', 'table' => 'facture_fourn_rec',
			'rights' => array(array('fournisseur', 'facture', 'creer'), array('supplier_invoice', 'creer')), 'customer' => false, 'haslabel' => true, 'label' => 'NsdtoolsObjInvoiceSupplierRec', 'picto' => 'supplier_invoice',
			'features' => array('edit', 'delete'), 'recalc' => true, 'buttons' => 'footer'),
	);
}

/**
 * Return if an option of an object is enabled. Input of the lines (EDITLINES) : enabled if the option was never set (setup of
 * the versions without this option, where the fields of the lines were enabled one by one), disabled only if set to 0.
 *
 * @param	array<string,mixed>	$obj		Definition of the object (see nsdtoolsObjects())
 * @param	string				$suffix		Suffix of the option (NSDTOOLS_<KEY>_<SUFFIX>)
 * @return	bool
 */
function nsdtoolsOptionEnabled($obj, $suffix)
{
	return (bool) (int) getDolGlobalString('NSDTOOLS_'.$obj['key'].'_'.$suffix, ($suffix == 'EDITLINES' ? '1' : '0'));
}

/**
 * Load the labels of the lines saved by the module on an object whose label of the line is not managed by Dolibarr
 * (labelsql, see nsdtoolsObjects()) : a non empty label replaces the label of the product on the card and in the PDF
 *
 * @param	DoliDB			$db			Database handler
 * @param	CommonObject	$object		Object with its lines
 * @return	void
 */
function nsdtoolsLoadLineLabels($db, $object)
{
	$objects = nsdtoolsObjects();
	if (!is_object($object) || empty($object->element) || empty($objects[$object->element]['labelsql']) || empty($object->lines)
		|| empty($object->table_element_line) || !isModEnabled($objects[$object->element]['module'])) {
		return;
	}
	$ids = array();
	foreach ($object->lines as $line) {
		if (!empty($line->id)) {
			$ids[] = (int) $line->id;
		}
	}
	if (empty($ids)) {
		return;
	}
	$labels = array();
	$sql = "SELECT rowid, label FROM ".MAIN_DB_PREFIX.$object->table_element_line." WHERE rowid IN (".$db->sanitize(implode(',', $ids)).")";
	$resql = $db->query($sql);
	if ($resql) {
		while ($objp = $db->fetch_object($resql)) {
			if ((string) $objp->label !== '') {
				$labels[(int) $objp->rowid] = $objp->label;
			}
		}
		$db->free($resql);
	}
	foreach ($object->lines as $line) {
		if (isset($labels[(int) $line->id])) {
			$line->label = $labels[(int) $line->id];
		}
	}
}

/**
 * Create the hidden extrafield nsdtools_hidedesc of an object if it does not exist (descriptions of the lines hidden)
 *
 * @param	DoliDB	$db			Database handler
 * @param	string	$table		Table of the object (elementtype of the extrafield)
 * @return	int					>0 if OK, <0 if KO
 */
function nsdtoolsCreateExtrafield($db, $table)
{
	include_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
	$extrafields = new ExtraFields($db);

	return $extrafields->addExtraField('nsdtools_hidedesc', 'NsdtoolsHideLinesDesc', 'boolean', 1000, '', $table, 0, 0, '', '', 0, '', '0', '', '', '', 'nsdtools@nsdtools', 'isModEnabled("nsdtools")');
}

/**
 * Options of the buttons saved by the first versions for the proposals only (NSDTOOLS_PROPAL_<X>), moved to the
 * options common to all the objects (NSDTOOLS_<X>) if these ones are empty, then deleted
 *
 * @param	DoliDB	$db		Database handler
 * @return	int				Number of options moved
 */
function nsdtoolsMigrateButtonOptions($db)
{
	global $conf;

	require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
	$nb = 0;
	foreach (array('HIDEDESC_LABEL', 'HIDEDESC_COLOR', 'SHOWDESC_LABEL', 'SHOWDESC_COLOR', 'SAVELINES_LABEL', 'SAVELINES_COLOR') as $suffix) {
		$old = 'NSDTOOLS_PROPAL_'.$suffix;
		if (getDolGlobalString($old) === '') {
			continue;
		}
		if (getDolGlobalString('NSDTOOLS_'.$suffix) === '') {
			dolibarr_set_const($db, 'NSDTOOLS_'.$suffix, getDolGlobalString($old), 'chaine', 0, '', $conf->entity);
			$nb++;
		}
		dolibarr_del_const($db, $old, $conf->entity);
	}

	return $nb;
}

/**
 * Prepare admin pages header
 *
 * @return array
 */
function nsdtoolsAdminPrepareHead()
{
	global $langs, $conf;

	$langs->loadLangs(array("nsinfo@nsinfo", "nsdtools@nsdtools"));
	if (!function_exists('nsinfoFaIcon')) {
		dol_include_once('/nsinfo/lib/nsinfo.lib.php');
	}

	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath("/nsdtools/admin/setup.php", 1);
	$head[$h][1] = nsinfoFaIcon('cogs', '#5A2D82', 'solid', 'paddingright pictofixedwidth valignmiddle'). $langs->trans("Settings");
	$head[$h][2] = 'settings';
	$h++;

	// One tab for the documents (customers and suppliers objects, table of the options by object, see admin/objectsmatrix.inc.php),
	// shown if the module of one of their objects is enabled
	$enabled = false;
	foreach (nsdtoolsObjects() as $obj) {
		if (isModEnabled($obj['module'])) {
			$enabled = true;
		}
	}
	if ($enabled) {
		$head[$h][0] = dol_buildpath("/nsdtools/admin/documents.php", 1);
		$head[$h][1] = nsinfoFaIcon('file-invoice', '#e67e22', 'solid', 'paddingright pictofixedwidth valignmiddle'). $langs->trans("NsdtoolsTabDocuments");
		$head[$h][2] = 'documents';
		$h++;
	}

	$head[$h][0] = dol_buildpath("/nsdtools/admin/lists.php", 1);
	$head[$h][1] = nsinfoFaIcon('columns', '#2e9e6b', 'solid', 'paddingright pictofixedwidth valignmiddle'). $langs->trans("NsdtoolsTabLists");
	$head[$h][2] = 'lists';
	$h++;

	$head[$h][0] = dol_buildpath("/nsdtools/admin/dropzone.php", 1);
	$head[$h][1] = nsinfoFaIcon('cloud-upload-alt', '#22A7D8', 'solid', 'paddingright pictofixedwidth valignmiddle'). $langs->trans("NsdtoolsTabDropzone");
	$head[$h][2] = 'dropzone';
	$h++;

	$head[$h][0] = dol_buildpath("/nsdtools/admin/dates.php", 1);
	$head[$h][1] = nsinfoFaIcon('calendar-alt', '#3879B2', 'solid', 'paddingright pictofixedwidth valignmiddle'). $langs->trans("NsdtoolsSectionDates");
	$head[$h][2] = 'dates';
	$h++;


	$head[$h][0] = dol_buildpath("/nsinfo/admin/config_module.php?namemodule=nsdtools", 1);
	$head[$h][1] = nsinfoFaIcon('save', '#2E9E5B', 'solid', 'paddingright pictofixedwidth valignmiddle'). $langs->trans("NsinfoCfgTab");
	$head[$h][2] = 'configmodule';
	$h++;

	$head[$h][0] = dol_buildpath("/nsinfo/admin/changelog_module.php?namemodule=nsdtools", 1);
	$head[$h][1] = nsinfoFaIcon('code-branch', '#3879B2', 'solid', 'paddingright pictofixedwidth valignmiddle'). $langs->trans("NSINFOChangeLog");
	$head[$h][2] = 'changelog';
	$h++;


	$head[$h][0] = dol_buildpath("/nsinfo/admin/about_module.php?namemodule=nsdtools", 1);
	$head[$h][1] = nsinfoFaIcon('readme', '#14182B', 'brands', 'paddingright pictofixedwidth valignmiddle'). $langs->trans("About");
	$head[$h][2] = 'about';
	$h++;

	complete_head_from_modules($conf, $langs, null, $head, $h, 'nsdtools');

	return $head;
}


/**
 * Load the translation files of a complementary module (folder custom : all the files .lang of its folder langs, in the language
 * of the user, else en_US)
 *
 * @param	string	$module		Folder of the module in custom
 * @return	void
 */
function nsdtoolsLoadModuleLangs($module)
{
	global $langs;

	static $done = array();

	if (isset($done[$module])) {
		return;
	}
	$done[$module] = 1;
	$dir = DOL_DOCUMENT_ROOT.'/custom/'.$module.'/langs/';
	foreach (array($langs->defaultlang, 'en_US') as $code) {
		foreach ((array) glob($dir.$code.'/*.lang') as $file) {
			$langs->load(basename($file, '.lang').'@'.$module);
		}
	}
}

/**
 * Title of a list of a complementary module, read in its page and translated with its translation files : key of the title
 * ($title = $langs->trans("Key"), print_barre_liste(), llxHeader()) ; the name of the page if no translation is found
 *
 * @param	string	$file	Path of the page from the folder custom (/module/page_list.php)
 * @return	string			Title (without HTML)
 */
function nsdtoolsCustomListTitle($file)
{
	global $langs;

	$parts = explode('/', trim($file, '/'));
	$module = $parts[0];
	nsdtoolsLoadModuleLangs($module);
	$source = (string) @file_get_contents(DOL_DOCUMENT_ROOT.'/custom'.$file);
	// Calls $langs->trans("Key", arguments...) : key, then text of the arguments (the keys of their own translation, e.g. "ListOf" and "Suivis")
	$patterns = array(
		'/\$title\s*=\s*\$langs->trans\(\s*["\']([A-Za-z0-9_]+)["\']([^;]*?)\)\s*;/',
		'/print_barre_liste\(\s*\$langs->trans\(\s*["\']([A-Za-z0-9_]+)["\']([^;,]*?)\)\s*,/',
		'/llxHeader\([^;]*?\$langs->trans\(\s*["\']([A-Za-z0-9_]+)["\']([^;,]*?)\)\s*,/',
		'/\$langs->trans\(\s*["\'](ListOf[A-Za-z0-9_]*|List[A-Za-z0-9_]+)["\']([^;]*?)\)/',
		'/\$title\s*=\s*["\']([A-Za-z0-9_]+)["\']\s*;()/',
	);
	foreach ($patterns as $pattern) {
		if (preg_match_all($pattern, $source, $matches, PREG_SET_ORDER)) {
			foreach ($matches as $match) {
				// Text of the translation as it is written in the file (the %s are kept)
				$title = isset($langs->tab_translate[$match[1]]) ? (string) $langs->tab_translate[$match[1]] : '';
				if ($title === '' || $title === $match[1]) {
					continue;
				}
				if (strpos($title, '%s') !== false) {
					$args = array();
					if (preg_match_all('/trans(?:noentities(?:noconv)?)?\(\s*["\']([A-Za-z0-9_]+)["\']/', (string) $match[2], $argkeys)) {
						foreach ($argkeys[1] as $argkey) {
							$args[] = $langs->transnoentitiesnoconv($argkey);	// without translation : the key itself (readable : Suivis, Datas...)
						}
					}
					if (!$args) {
						continue;
					}
					$title = @vsprintf(str_replace('%s', '%s', $title), array_pad($args, substr_count($title, '%s'), end($args)));
				}
				return dol_string_nohtmltag($title);
			}
		}
	}

	// No title found : the page, with its folder (core/xxx) to tell apart the pages of the same name
	$page = array_slice($parts, 1);
	if ($page && $page[0] === 'core') {
		array_shift($page);
	}

	return preg_replace('/\.php$/', '', implode(' / ', $page));
}

/**
 * Key of the option of the dates of a complementary module (folder custom) : 'followathena' gives 'FOLLOWATHENA'
 *
 * @param	string	$module		Folder of the module in custom
 * @return	string
 */
function nsdtoolsCustomDatesKey($module)
{
	return trim(preg_replace('/[^A-Z0-9]+/', '_', strtoupper($module)), '_');
}

/**
 * The dates of the pages of a complementary module (folder custom) get the calendar and the clock unless it was disabled in the setup
 * (constant NSDTOOLS_DATES_OFF_<KEY> : the pages are found on the fly, nothing to create at the activation of the module)
 *
 * @param	string	$module		Folder of the module in custom
 * @return	bool
 */
function nsdtoolsCustomDatesEnabled($module)
{
	return !getDolGlobalInt('NSDTOOLS_DATES_OFF_'.nsdtoolsCustomDatesKey($module));
}

/**
 * Complementary modules installed (folder custom, with a descriptor of module), found on the fly
 *
 * @return	string[]	Folders of the modules, sorted
 */
function nsdtoolsCustomDatesModules()
{
	$modules = array();
	foreach ((array) glob(DOL_DOCUMENT_ROOT.'/custom/*/core/modules/mod*.class.php') as $descriptor) {
		$module = basename(dirname(dirname(dirname($descriptor))));
		if (!in_array($module, array('nsdtools', 'nsinfo'))) {
			$modules[$module] = $module;
		}
	}
	ksort($modules);

	return array_values($modules);
}

/**
 * Name of a complementary module : translation of its descriptor (ModuleXXXName of its translation files, number read in
 * core/modules/modXxx.class.php), else the name of its folder
 *
 * @param	string	$module		Folder of the module in custom
 * @return	string
 */
function nsdtoolsCustomModuleName($module)
{
	global $langs, $db;

	nsdtoolsLoadModuleLangs($module);
	foreach ((array) glob(DOL_DOCUMENT_ROOT.'/custom/'.$module.'/core/modules/mod*.class.php') as $descriptor) {
		$source = (string) @file_get_contents($descriptor);
		$class = basename($descriptor, '.class.php');
		if (!preg_match('/class\s+'.preg_quote($class, '/').'\s+extends\s+DolibarrModules/i', $source)) {
			continue;
		}
		try {
			require_once $descriptor;
			if (class_exists($class)) {
				$mod = new $class($db);
				$name = dol_string_nohtmltag((string) $mod->getName());
				if ($name !== '' && strtolower($name) !== strtolower($module)) {
					return $name;
				}
			}
		} catch (Throwable $e) {
			// descriptor not usable : the folder name is used
		}
	}

	return $module;
}

/**
 * Pages Documents of Dolibarr (folder of the page document.php) with the drag and drop zone : label (translation key), translation
 * file, picto and color. The key of the option is NSDTOOLS_DROPZONE_OFF_N_<KEY> (see nsdtoolsDropzoneKey()).
 *
 * @return	array<string,array{0:string,1:string,2:string,3:string}>	Pages by folder
 */
function nsdtoolsDropzoneNative()
{
	return array(
		'societe' => array('ThirdParties', 'companies', 'fa-building', '#3879B2'),
		'contact' => array('Contacts', 'companies', 'fa-address-book', '#3879B2'),
		'user' => array('Users', 'main', 'fa-user', '#14182B'),
		'adherents' => array('Members', 'members', 'fa-id-badge', '#22A7D8'),
		'product' => array('ProductsAndServices', 'products', 'fa-cube', '#5A2D82'),
		'comm/propal' => array('Proposals', 'propal', 'fa-file-signature', '#22A7D8'),
		'commande' => array('Orders', 'orders', 'fa-file-invoice', '#3879B2'),
		'compta/facture' => array('Bills', 'bills', 'fa-file-invoice-dollar', '#5A2D82'),
		'contrat' => array('Contracts', 'contracts', 'fa-file-contract', '#22A7D8'),
		'fichinter' => array('Interventions', 'interventions', 'fa-ambulance', '#3879B2'),
		'expedition' => array('Shipments', 'sendings', 'fa-dolly', '#5A2D82'),
		'reception' => array('Receptions', 'receptions', 'fa-dolly-flatbed', '#22A7D8'),
		'supplier_proposal' => array('SupplierProposals', 'supplier_proposal', 'fa-file-signature', '#14182B'),
		'fourn/commande' => array('SuppliersOrders', 'orders', 'fa-file-invoice', '#14182B'),
		'fourn/facture' => array('SuppliersInvoices', 'bills', 'fa-file-invoice-dollar', '#14182B'),
		'projet' => array('Projects', 'main', 'fa-project-diagram', '#3879B2'),
		'projet/tasks' => array('Tasks', 'projects', 'fa-tasks', '#3879B2'),
		'ticket' => array('Ticket', 'ticket', 'fa-ticket-alt', '#22A7D8'),
		'holiday' => array('Holidays', 'holiday', 'fa-umbrella-beach', '#5A2D82'),
		'expensereport' => array('ExpenseReports', 'main', 'fa-wallet', '#3879B2'),
		'compta/deplacement' => array('Trips', 'trips', 'fa-plane', '#22A7D8'),
		'salaries' => array('Salaries', 'bills', 'fa-money-check-alt', '#5A2D82'),
		'loan' => array('Loans', 'loan', 'fa-hand-holding-usd', '#3879B2'),
		'don' => array('Donations', 'donations', 'fa-gift', '#22A7D8'),
		'compta/sociales' => array('SocialContributions', 'compta', 'fa-balance-scale', '#5A2D82'),
		'compta/tva' => array('VAT', 'main', 'fa-percent', '#14182B'),
		'compta/bank' => array('BankAccounts', 'banks', 'fa-university', '#3879B2'),
		'compta/bank/various_payment' => array('Payments', 'bills', 'fa-credit-card', '#3879B2'),
		'compta/paiement' => array('Payments', 'bills', 'fa-credit-card', '#5A2D82'),
		'fourn/paiement' => array('SupplierPayments', 'bills', 'fa-credit-card', '#14182B'),
		'comm/action' => array('Agenda', 'agenda', 'fa-calendar-alt', '#22A7D8'),
		'asset' => array('Assets', 'assets', 'fa-cubes', '#5A2D82'),
		'resource' => array('Resources', 'main', 'fa-laptop', '#3879B2'),
	);
}

/**
 * Key of an option of the drag and drop zone (folder of a native page or folder of a complementary module)
 *
 * @param	string	$name	Folder (ex. comm/propal) or module
 * @return	string
 */
function nsdtoolsDropzoneKey($name)
{
	return trim(preg_replace('/[^A-Z0-9]+/', '_', strtoupper($name)), '_');
}

/**
 * Is the drag and drop zone enabled for a native page or a complementary module (option on by default, constant
 * NSDTOOLS_DROPZONE_OFF_N_<KEY> / NSDTOOLS_DROPZONE_OFF_C_<KEY> when it is disabled)
 *
 * @param	string	$type	'native' or 'custom'
 * @param	string	$name	Folder of the native page (ex. comm/propal) or folder of the module in custom
 * @return	bool
 */
function nsdtoolsDropzoneEnabled($type, $name)
{
	return !getDolGlobalInt('NSDTOOLS_DROPZONE_OFF_'.($type == 'custom' ? 'C_' : 'N_').nsdtoolsDropzoneKey($name));
}

/**
 * Drag and drop zone of the page being displayed : is it enabled on this page (option of the native page or of the module)
 *
 * @return	bool
 */
function nsdtoolsDropzoneOnPage()
{
	if (defined('NSDTOOLS_NO_DROPZONE')) {
		return false;	// A page can refuse the zone : define('NSDTOOLS_NO_DROPZONE', 1) before main.inc.php
	}
	$self = (string) (isset($_SERVER['PHP_SELF']) ? $_SERVER['PHP_SELF'] : '');
	if (preg_match('#/custom/([^/]+)/#', $self, $reg)) {
		return !in_array($reg[1], array('nsinfo')) && nsdtoolsDropzoneEnabled('custom', $reg[1]);
	}
	if (defined('DOL_URL_ROOT') && DOL_URL_ROOT !== '' && strpos($self, DOL_URL_ROOT.'/') === 0) {
		$self = substr($self, strlen(DOL_URL_ROOT));
	}
	$natives = nsdtoolsDropzoneNative();
	if (preg_match('#^/(.+)/document\.php$#', $self, $reg) && isset($natives[$reg[1]])) {
		return nsdtoolsDropzoneEnabled('native', $reg[1]);
	}

	return true;
}
