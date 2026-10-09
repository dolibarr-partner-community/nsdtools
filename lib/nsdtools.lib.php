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
 * Objects managed by the module (cards with the button to hide the descriptions of the lines, input and deletion of the lines)
 * - key : part of the names of the options of the setup (NSDTOOLS_<KEY>_...)
 * - group : tab of the setup ('customer' or 'supplier'), module : Dolibarr module of the object (column of the setup shown only if enabled)
 * - context : hook context of the card, class : class of the object, table : table of the extrafields
 * - rights : permissions to modify the object (one is enough), customer : customer document (sale VAT, margins, minimum price)
 * - haslabel : the method updateline() of the object saves the label of the line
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
			'rights' => array(array('fournisseur', 'commande', 'creer'), array('supplier_order', 'creer')), 'customer' => false, 'haslabel' => false, 'label' => 'NsdtoolsObjOrderSupplier', 'picto' => 'supplier_order'),
		'reception' => array('key' => 'RECEPTION', 'group' => 'supplier', 'module' => 'reception', 'context' => 'receptioncard', 'class' => 'Reception', 'table' => 'reception',
			'rights' => array(array('reception', 'creer')), 'customer' => false, 'haslabel' => false, 'label' => 'NsdtoolsObjReception', 'picto' => 'dollyrevert',
			'features' => array('delete'), 'recalc' => false, 'buttons' => 'hook'),
		'invoice_supplier' => $doc + array('key' => 'INVOICE_SUPPLIER', 'group' => 'supplier', 'module' => 'supplier_invoice', 'context' => 'invoicesuppliercard', 'class' => 'FactureFournisseur', 'table' => 'facture_fourn',
			'rights' => array(array('fournisseur', 'facture', 'creer'), array('supplier_invoice', 'creer')), 'customer' => false, 'haslabel' => false, 'label' => 'NsdtoolsObjInvoiceSupplier', 'picto' => 'supplier_invoice'),
		'invoice_supplier_rec' => array('key' => 'INVOICE_SUPPLIER_REC', 'group' => 'supplier', 'module' => 'supplier_invoice', 'context' => 'supplierinvoicereccard', 'class' => 'FactureFournisseurRec', 'table' => 'facture_fourn_rec',
			'rights' => array(array('fournisseur', 'facture', 'creer'), array('supplier_invoice', 'creer')), 'customer' => false, 'haslabel' => true, 'label' => 'NsdtoolsObjInvoiceSupplierRec', 'picto' => 'supplier_invoice',
			'features' => array('edit', 'delete'), 'recalc' => true, 'buttons' => 'footer'),
	);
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

	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath("/nsdtools/admin/setup.php", 1);
	$head[$h][1] = '<i class="fas fa-cogs paddingright pictofixedwidth valignmiddle"></i>' . $langs->trans("Settings");
	$head[$h][2] = 'settings';
	$h++;

	// One tab for the customer objects and one for the supplier objects (table of the options by object, see
	// admin/objectsmatrix.inc.php), shown if the module of one of their objects is enabled
	foreach (array('customer' => array('NsdtoolsTabCustomer', 'company'), 'supplier' => array('NsdtoolsTabSupplier', 'supplier')) as $group => $tab) {
		$enabled = false;
		foreach (nsdtoolsObjects() as $obj) {
			if ($obj['group'] == $group && isModEnabled($obj['module'])) {
				$enabled = true;
			}
		}
		if (!$enabled) {
			continue;
		}
		$head[$h][0] = dol_buildpath("/nsdtools/admin/".$group.".php", 1);
		$head[$h][1] = img_picto('', $tab[1], 'class="pictofixedwidth"').$langs->trans($tab[0]);
		$head[$h][2] = $group;
		$h++;
	}

	$head[$h][0] = dol_buildpath("/nsinfo/admin/changelog_module.php?namemodule=nsdtools", 1);
	$head[$h][1] = '<i class="fas fa-code-branch paddingright pictofixedwidth valignmiddle"></i>' . $langs->trans("NSINFOChangeLog");
	$head[$h][2] = 'changelog';
	$h++;


	$head[$h][0] = dol_buildpath("/nsinfo/admin/about_module.php?namemodule=nsdtools", 1);
	$head[$h][1] = '<i class="fab fa-readme paddingright pictofixedwidth valignmiddle"></i>' . $langs->trans("About");
	$head[$h][2] = 'about';
	$h++;

	complete_head_from_modules($conf, $langs, null, $head, $h, 'nsdtools');

	return $head;
}

