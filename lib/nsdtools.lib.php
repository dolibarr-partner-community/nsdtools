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
 * \brief   Fichier de bibliothèque avec les fonctions communes de Nsdtools
 */

/**
 * Listes Dolibarr dont les colonnes peuvent être déplacées par les utilisateurs (option NSDTOOLS_LISTCOLS_<KEY> de chaque liste, ordre enregistré par
 * utilisateur dans le paramètre NSDTOOLS_COLS_<KEY>, voir ajax/listcolumns.php)
 *
 * Les listes des modules complémentaires (dossier custom) sont ajoutées : voir nsdtoolsCustomLists().
 *
 * @param	bool	$withcustom		Ajouter les listes des modules complémentaires (parcours du dossier custom, fait une seule fois)
 * @return array<string,array{file:string,label:string,picto:string,custom?:int}>	Listes par clé (file : fin du chemin de la page, label : clé de traduction)
 */
function nsdtoolsLists($withcustom = true)
{
	$lists = array(
		'PROPAL' => array('file' => '/comm/propal/list.php', 'label' => 'NSDTOOLS_LISTCOLS_PROPAL', 'picto' => 'propal'),
		'ORDER' => array('file' => '/commande/list.php', 'label' => 'NSDTOOLS_LISTCOLS_ORDER', 'picto' => 'order'),
		'ORDER_LINES' => array('file' => '/commande/list_det.php', 'label' => 'NSDTOOLS_LISTCOLS_ORDER_LINES', 'picto' => 'order'),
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
		'PROJECT_TASKS' => array('file' => '/projet/tasks.php', 'label' => 'NSDTOOLS_LISTCOLS_PROJECT_TASKS', 'picto' => 'projecttask'),
		'TIMESPENT' => array('file' => '/projet/tasks/time.php', 'label' => 'NSDTOOLS_LISTCOLS_TIMESPENT', 'picto' => 'clock'),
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
		'CUSTOMER_PRICE' => array('file' => '/societe/price.php', 'label' => 'NSDTOOLS_LISTCOLS_CUSTOMER_PRICE', 'picto' => 'product'),
		'STOCK' => array('file' => '/product/stock/list.php', 'label' => 'NSDTOOLS_LISTCOLS_STOCK', 'picto' => 'stock'),
		'STOCK_MOVEMENT' => array('file' => '/product/stock/movement_list.php', 'label' => 'NSDTOOLS_LISTCOLS_STOCK_MOVEMENT', 'picto' => 'movement'),
		'STOCK_REASSORT' => array('file' => '/product/reassort.php', 'label' => 'NSDTOOLS_LISTCOLS_STOCK_REASSORT', 'picto' => 'stock'),
		'INVENTORY' => array('file' => '/product/inventory/list.php', 'label' => 'NSDTOOLS_LISTCOLS_INVENTORY', 'picto' => 'inventory'),
		'SOCIAL_CHARGE_PAYMENT' => array('file' => '/compta/sociales/payments.php', 'label' => 'NSDTOOLS_LISTCOLS_SOCIAL_CHARGE_PAYMENT', 'picto' => 'payment'),
		'VAT' => array('file' => '/compta/tva/list.php', 'label' => 'NSDTOOLS_LISTCOLS_VAT', 'picto' => 'bill'),
		'VARIOUS_PAYMENT' => array('file' => '/compta/bank/various_payment/list.php', 'label' => 'NSDTOOLS_LISTCOLS_VARIOUS_PAYMENT', 'picto' => 'payment'),
		'CHEQUE_RECEIPT' => array('file' => '/compta/paiement/cheque/list.php', 'label' => 'NSDTOOLS_LISTCOLS_CHEQUE_RECEIPT', 'picto' => 'payment'),
		'EXPENSEREPORT_PAYMENT' => array('file' => '/expensereport/payment/list.php', 'label' => 'NSDTOOLS_LISTCOLS_EXPENSEREPORT_PAYMENT', 'picto' => 'payment'),
		'KNOWLEDGE_RECORD' => array('file' => '/knowledgemanagement/knowledgerecord_list.php', 'label' => 'NSDTOOLS_LISTCOLS_KNOWLEDGE_RECORD', 'picto' => 'knowledgemanagement'),
		'SOCIAL_CHARGE' => array('file' => '/compta/sociales/list.php', 'label' => 'NSDTOOLS_LISTCOLS_SOCIAL_CHARGE', 'picto' => 'bill'),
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
 * Clé de l'option d'une liste d'un module complémentaire (dossier custom) à partir du chemin de la page :
 * '/followathena/filerenew_list.php' donne 'CUSTOM_FOLLOWATHENA_FILERENEW_LIST'
 *
 * @param	string	$path	Chemin de la page depuis le dossier custom (commence par /)
 * @return	string			Clé (lettres, chiffres et _)
 */
function nsdtoolsCustomListKey($path)
{
	return 'CUSTOM_'.trim(preg_replace('/[^A-Z0-9]+/', '_', strtoupper(preg_replace('/\.php$/i', '', $path))), '_');
}

/**
 * Une liste d'un module complémentaire (dossier custom) a ses colonnes déplaçables sauf si cela a été désactivé dans la configuration
 * (constante NSDTOOLS_LISTCOLS_OFF_<KEY> : les listes sont trouvées à la volée, rien à créer à l'activation du module)
 *
 * @param	string	$key	Clé de la liste (voir nsdtoolsCustomListKey())
 * @return	bool
 */
function nsdtoolsCustomListEnabled($key)
{
	return !getDolGlobalInt('NSDTOOLS_LISTCOLS_OFF_'.$key);
}

/**
 * Un onglet d'un module complémentaire est-il une liste standard de Dolibarr : barre de liste (print_barre_liste) et titres de colonnes
 * (getTitleFieldOfList ou print_liste_field_titre) dans le même fichier
 *
 * @param	string	$file	Chemin complet du fichier
 * @return	bool
 */
function nsdtoolsIsCustomListTab($file)
{
	$content = (string) @file_get_contents($file);

	return strpos($content, 'print_barre_liste') !== false && preg_match('/getTitleFieldOfList|print_liste_field_titre/', $content);
}

/**
 * Listes des modules complémentaires (dossier custom) : pages list.php, xxx_list.php ou xxx_listall.php à la racine du module
 * ou dans core/<element>/, qui affichent un tableau de titres Dolibarr (liste_titre) ; aussi les onglets qui sont des listes standard de
 * Dolibarr (pages tab*.php, core/tab/*.php : barre de liste et titres de colonnes, voir nsdtoolsIsCustomListTab()) ; le parcours est fait une fois par requête
 *
 * @return array<string,array{file:string,label:string,picto:string,custom:int}>	Listes par clé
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
	$tabs = array_merge((array) glob($root.'/*/*tab*.php'), (array) glob($root.'/*/tab/*.php'), (array) glob($root.'/*/tabs/*.php'), (array) glob($root.'/*/core/*/*tab*.php'), (array) glob($root.'/*/core/tab/*.php'), (array) glob($root.'/*/core/tabs/*.php'));
	$files = array_unique(array_merge($files, $tabs));
	sort($files);
	foreach ($files as $file) {
		$rel = substr($file, strlen($root));
		// Onglet qui est une liste standard (ex. « Suivi des modules » d'un tiers) : même traitement que les pages de liste
		if (in_array($file, $tabs, true) && !preg_match('/(^|_|\/|[a-z])list(all|mod|copie|modcopie|fiche|om)?\.php$/i', $rel)) {
			if (!preg_match('#/(modules|boxes|triggers|class|lib|langs|sql|admin)/#', $rel) && nsdtoolsIsCustomListTab($file)) {
				$found[nsdtoolsCustomListKey($rel)] = array('file' => $rel, 'label' => 'NSDTOOLS_LISTCOLS_'.nsdtoolsCustomListKey($rel), 'picto' => 'generic', 'custom' => 1);
			}
			continue;
		}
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
 * Objets gérés par le module (fiches avec le bouton de masquage des descriptions des lignes, saisie et suppression des lignes)
 * - key : partie des noms des options de la configuration (NSDTOOLS_<KEY>_...)
 * - group : onglet de la configuration ('customer' ou 'supplier'), module : module Dolibarr de l'objet (colonne de la configuration affichée seulement si activée)
 * - context : contexte du hook de la fiche, class : classe de l'objet, table : table des extrafields
 * - rights : droits de modification de l'objet (un seul suffit), customer : document client (TVA de vente, marges, prix minimum)
 * - haslabel : le libellé de la ligne peut être modifié (enregistré par la méthode updateline() de l'objet, ou par le module si labelsql)
 * - labelsql : libellé de la ligne non géré par Dolibarr (non enregistré par updateline(), non chargé par fetch_lines()) : enregistré dans le
 *   champ label de la table des lignes par le module, chargé sur la fiche et avant la génération du PDF
 * - features : fonctions du module disponibles sur cet objet ('edit' : saisie des lignes, 'delete' : suppression de plusieurs lignes)
 * - recalc : totaux de l'objet recalculés par update_price() après une suppression de lignes (objets avec montants)
 * - buttons : 'hook' (hook addMoreActionsButtons de la fiche) ou 'footer' (fiche sans ce hook : boutons ajoutés en fin de page)
 * - label : clé de traduction du nom de l'objet, picto : picto de l'onglet
 *
 * @return array<string,array<string,mixed>>	Objets par élément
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
 * Documents dont les lignes cochées peuvent être copiées vers un autre document brouillon du même type (option NSDTOOLS_COPYLINES) :
 * table, colonne de la référence du tiers (réf. client ou réf. fournisseur, vide si aucune), élément pour getEntity(), fichier et classe de
 * l'objet, document fournisseur (prix d'achat du fournisseur au lieu du prix de vente)
 *
 * @return array<string,array{table:string,refcol:string,entity:string,file:string,class:string,supplier:bool}>	Par élément de l'objet
 */
function nsdtoolsCopyTargets()
{
	return array(
		'propal' => array('table' => 'propal', 'refcol' => 'ref_client', 'entity' => 'propal', 'file' => '/comm/propal/class/propal.class.php', 'class' => 'Propal', 'supplier' => false),
		'commande' => array('table' => 'commande', 'refcol' => 'ref_client', 'entity' => 'commande', 'file' => '/commande/class/commande.class.php', 'class' => 'Commande', 'supplier' => false),
		'facture' => array('table' => 'facture', 'refcol' => 'ref_client', 'entity' => 'invoice', 'file' => '/compta/facture/class/facture.class.php', 'class' => 'Facture', 'supplier' => false),
		'supplier_proposal' => array('table' => 'supplier_proposal', 'refcol' => '', 'entity' => 'supplier_proposal', 'file' => '/supplier_proposal/class/supplier_proposal.class.php', 'class' => 'SupplierProposal', 'supplier' => true),
		'order_supplier' => array('table' => 'commande_fournisseur', 'refcol' => 'ref_supplier', 'entity' => 'supplier_order', 'file' => '/fourn/class/fournisseur.commande.class.php', 'class' => 'CommandeFournisseur', 'supplier' => true),
		'invoice_supplier' => array('table' => 'facture_fourn', 'refcol' => 'ref_supplier', 'entity' => 'supplier_invoice', 'file' => '/fourn/class/fournisseur.facture.class.php', 'class' => 'FactureFournisseur', 'supplier' => true),
	);
}

/**
 * Indique si une option d'un objet est activée. Saisie des lignes (EDITLINES) : activée si l'option n'a jamais été définie (configuration de
 * les versions sans cette option, où les champs des lignes étaient activés un par un), désactivée seulement si définie à 0.
 *
 * @param	array<string,mixed>	$obj		Définition de l'objet (voir nsdtoolsObjects())
 * @param	string				$suffix		Suffixe de l'option (NSDTOOLS_<KEY>_<SUFFIX>)
 * @return	bool
 */
function nsdtoolsOptionEnabled($obj, $suffix)
{
	return (bool) (int) getDolGlobalString('NSDTOOLS_'.$obj['key'].'_'.$suffix, ($suffix == 'EDITLINES' ? '1' : '0'));
}

/**
 * Charge les libellés des lignes enregistrés par le module sur un objet dont le libellé de ligne n'est pas géré par Dolibarr
 * (labelsql, voir nsdtoolsObjects()) : un libellé non vide remplace le libellé du produit sur la fiche et dans le PDF
 *
 * @param	DoliDB			$db			Gestionnaire de base de données
 * @param	CommonObject	$object		Objet avec ses lignes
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
 * Crée l'extrafield masqué nsdtools_hidedesc d'un objet s'il n'existe pas (descriptions des lignes masquées)
 *
 * @param	DoliDB	$db			Gestionnaire de base de données
 * @param	string	$table		Table de l'objet (elementtype de l'extrafield)
 * @return	int					>0 si OK, <0 si KO
 */
function nsdtoolsCreateExtrafield($db, $table)
{
	include_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
	$extrafields = new ExtraFields($db);

	return $extrafields->addExtraField('nsdtools_hidedesc', 'NsdtoolsHideLinesDesc', 'boolean', 1000, '', $table, 0, 0, '', '', 0, '', '0', '', '', '', 'nsdtools@nsdtools', 'isModEnabled("nsdtools")');
}

/**
 * Options des boutons enregistrées par les premières versions pour les propales seulement (NSDTOOLS_PROPAL_<X>), déplacées vers les
 * options communes à tous les objets (NSDTOOLS_<X>) si celles-ci sont vides, puis supprimées
 *
 * @param	DoliDB	$db		Gestionnaire de base de données
 * @return	int				Nombre d'options déplacées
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
 * Picto Font Awesome 7 coloré (charte NS INFO) d'un objet ou d'un groupe de l'administration, à partir du nom de picto Dolibarr
 *
 * @param	string	$picto		Nom du picto Dolibarr (propal, order, bill, company, supplier…)
 * @param	string	$moreclass	Classes CSS ajoutées
 * @return	string				HTML du picto (picto Dolibarr si aucune correspondance)
 */
function nsdtoolsAdminObjectIcon($picto, $moreclass = 'pictofixedwidth')
{
	$map = array(
		'company' => array('building', '#3879B2'),
		'supplier' => array('truck', '#5A2D82'),
		'propal' => array('file-signature', '#3879B2'),
		'order' => array('file-invoice', '#22A7D8'),
		'dolly' => array('dolly', '#E67E22'),
		'bill' => array('file-invoice-dollar', '#2E9E5B'),
		'supplier_proposal' => array('file-signature', '#5A2D82'),
		'supplier_order' => array('cart-arrow-down', '#22A7D8'),
		'dollyrevert' => array('dolly', '#E67E22'),
		'supplier_invoice' => array('file-invoice-dollar', '#2E9E5B'),
		'refresh' => array('arrow-rotate-left', '#3879B2'),
	);
	if (!function_exists('nsdtoolsfw_nsinfoFaIcon')) {
		dol_include_once('/nsdtools/framework/lib/nsdtoolsfw.lib.php');
	}
	if (isset($map[$picto]) && function_exists('nsdtoolsfw_nsinfoFaIcon')) {
		return nsdtoolsfw_nsinfoFaIcon($map[$picto][0], $map[$picto][1], 'solid', $moreclass);
	}
	return img_picto('', $picto, 'class="'.$moreclass.'"');
}

/**
 * Prépare l'en-tête des pages d'administration
 *
 * @return array
 */
function nsdtoolsAdminPrepareHead()
{
	global $langs, $conf;

	$langs->loadLangs(array("nsdtoolsfw@nsdtools", "nsdtools@nsdtools"));
	if (!function_exists('nsdtoolsfw_nsinfoFaIcon')) {
		dol_include_once('/nsdtools/framework/lib/nsdtoolsfw.lib.php');
	}

	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath("/nsdtools/admin/setup.php", 1);
	$head[$h][1] = nsdtoolsfw_nsinfoFaIcon('cogs', '#5A2D82', 'solid', 'paddingright pictofixedwidth valignmiddle'). $langs->trans("Settings");
	$head[$h][2] = 'settings';
	$h++;

	// Un onglet pour les documents (objets clients et fournisseurs, tableau des options par objet, voir admin/objectsmatrix.inc.php),
	// affiché si le module d'un de leurs objets est activé
	$enabled = false;
	foreach (nsdtoolsObjects() as $obj) {
		if (isModEnabled($obj['module'])) {
			$enabled = true;
		}
	}
	if ($enabled) {
		$head[$h][0] = dol_buildpath("/nsdtools/admin/documents.php", 1);
		$head[$h][1] = nsdtoolsfw_nsinfoFaIcon('file-invoice', '#e67e22', 'solid', 'paddingright pictofixedwidth valignmiddle'). $langs->trans("NsdtoolsTabDocuments");
		$head[$h][2] = 'documents';
		$h++;
	}

	$head[$h][0] = dol_buildpath("/nsdtools/admin/lists.php", 1);
	$head[$h][1] = nsdtoolsfw_nsinfoFaIcon('columns', '#2e9e6b', 'solid', 'paddingright pictofixedwidth valignmiddle'). $langs->trans("NsdtoolsTabLists");
	$head[$h][2] = 'lists';
	$h++;

	$head[$h][0] = dol_buildpath("/nsdtools/admin/dropzone.php", 1);
	$head[$h][1] = nsdtoolsfw_nsinfoFaIcon('cloud-upload-alt', '#22A7D8', 'solid', 'paddingright pictofixedwidth valignmiddle'). $langs->trans("NsdtoolsTabDropzone");
	$head[$h][2] = 'dropzone';
	$h++;

	$head[$h][0] = dol_buildpath("/nsdtools/admin/dates.php", 1);
	$head[$h][1] = nsdtoolsfw_nsinfoFaIcon('calendar-alt', '#3879B2', 'solid', 'paddingright pictofixedwidth valignmiddle'). $langs->trans("NsdtoolsSectionDates");
	$head[$h][2] = 'dates';
	$h++;


	$head[$h][0] = dol_buildpath("/nsdtools/framework/admin/config_module.php?namemodule=nsdtools", 1);
	$head[$h][1] = nsdtoolsfw_nsinfoFaIcon('save', '#2E9E5B', 'solid', 'paddingright pictofixedwidth valignmiddle'). $langs->trans("NsinfoCfgTab");
	$head[$h][2] = 'configmodule';
	$h++;

	$head[$h][0] = dol_buildpath("/nsdtools/framework/admin/changelog_module.php?namemodule=nsdtools", 1);
	$head[$h][1] = nsdtoolsfw_nsinfoFaIcon('code-branch', '#3879B2', 'solid', 'paddingright pictofixedwidth valignmiddle'). $langs->trans("NSINFOChangeLog");
	$head[$h][2] = 'changelog';
	$h++;


	$head[$h][0] = dol_buildpath("/nsdtools/framework/admin/about_module.php?namemodule=nsdtools", 1);
	$head[$h][1] = nsdtoolsfw_nsinfoFaIcon('readme', '#14182B', 'brands', 'paddingright pictofixedwidth valignmiddle'). $langs->trans("About");
	$head[$h][2] = 'about';
	$h++;

	complete_head_from_modules($conf, $langs, null, $head, $h, 'nsdtools');

	return $head;
}


/**
 * Charge les fichiers de traduction d'un module complémentaire (dossier custom : tous les fichiers .lang de son dossier langs, dans la langue
 * de l'utilisateur, sinon en_US)
 *
 * @param	string	$module		Dossier du module dans custom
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
 * Titre d'une liste d'un module complémentaire, lu dans sa page et traduit avec ses fichiers de traduction : clé du titre
 * ($title = $langs->trans("Key"), print_barre_liste(), llxHeader()) ; le nom de la page si aucune traduction n'est trouvée
 *
 * @param	string	$file	Chemin de la page depuis le dossier custom (/module/page_list.php)
 * @return	string			Titre (sans HTML)
 */
function nsdtoolsCustomListTitle($file)
{
	global $langs;

	$parts = explode('/', trim($file, '/'));
	$module = $parts[0];
	nsdtoolsLoadModuleLangs($module);
	$source = (string) @file_get_contents(DOL_DOCUMENT_ROOT.'/custom'.$file);
	// Appel de $langs->trans("Key", arguments...) : clé, puis texte des arguments (les clés de leur propre traduction, par ex. "ListOf" et "Suivis")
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
				// Texte de la traduction tel qu'il est écrit dans le fichier (les %s sont conservés)
				$title = isset($langs->tab_translate[$match[1]]) ? (string) $langs->tab_translate[$match[1]] : '';
				if ($title === '' || $title === $match[1]) {
					continue;
				}
				if (strpos($title, '%s') !== false) {
					$args = array();
					if (preg_match_all('/trans(?:noentities(?:noconv)?)?\(\s*["\']([A-Za-z0-9_]+)["\']/', (string) $match[2], $argkeys)) {
						foreach ($argkeys[1] as $argkey) {
							$args[] = $langs->transnoentitiesnoconv($argkey);	// sans traduction : la clé elle-même (lisible : Suivis, Datas...)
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

	// Aucun titre trouvé : la page, avec son dossier (core/xxx) pour distinguer les pages de même nom
	$page = array_slice($parts, 1);
	if ($page && $page[0] === 'core') {
		array_shift($page);
	}

	return preg_replace('/\.php$/', '', implode(' / ', $page));
}

/**
 * Clé de l'option des dates d'un module complémentaire (dossier custom) : 'followathena' donne 'FOLLOWATHENA'
 *
 * @param	string	$module		Dossier du module dans custom
 * @return	string
 */
function nsdtoolsCustomDatesKey($module)
{
	return trim(preg_replace('/[^A-Z0-9]+/', '_', strtoupper($module)), '_');
}

/**
 * Les dates des pages d'un module complémentaire (dossier custom) reçoivent le calendrier et l'horloge sauf si cela a été désactivé dans la configuration
 * (constante NSDTOOLS_DATES_OFF_<KEY> : les pages sont trouvées à la volée, rien à créer à l'activation du module)
 *
 * @param	string	$module		Dossier du module dans custom
 * @return	bool
 */
function nsdtoolsCustomDatesEnabled($module)
{
	return !getDolGlobalInt('NSDTOOLS_DATES_OFF_'.nsdtoolsCustomDatesKey($module));
}

/**
 * Modules complémentaires installés (dossier custom, avec un descripteur de module), trouvés à la volée
 *
 * @return	string[]	Dossiers des modules, triés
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
 * Nom d'un module complémentaire : traduction de son descripteur (ModuleXXXName de ses fichiers de traduction, numéro lu dans
 * core/modules/modXxx.class.php), sinon le nom de son dossier
 *
 * @param	string	$module		Dossier du module dans custom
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
			// descripteur inutilisable : le nom du dossier est utilisé
		}
	}

	return $module;
}

/**
 * Pages Documents de Dolibarr (dossier de la page document.php) avec la zone de glisser-déposer : libellé (clé de traduction), fichier de
 * traduction, picto et couleur. La clé de l'option est NSDTOOLS_DROPZONE_OFF_N_<KEY> (voir nsdtoolsDropzoneKey()).
 *
 * @return	array<string,array{0:string,1:string,2:string,3:string}>	Pages par dossier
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
 * Clé d'une option de la zone de glisser-déposer (dossier d'une page native ou dossier d'un module complémentaire)
 *
 * @param	string	$name	Dossier (ex. comm/propal) ou module
 * @return	string
 */
function nsdtoolsDropzoneKey($name)
{
	return trim(preg_replace('/[^A-Z0-9]+/', '_', strtoupper($name)), '_');
}

/**
 * La zone de glisser-déposer est-elle activée pour une page native ou un module complémentaire (option activée par défaut, constante
 * NSDTOOLS_DROPZONE_OFF_N_<KEY> / NSDTOOLS_DROPZONE_OFF_C_<KEY> lorsqu'elle est désactivée)
 *
 * @param	string	$type	'native' ou 'custom'
 * @param	string	$name	Dossier de la page native (ex. comm/propal) ou dossier du module dans custom
 * @return	bool
 */
function nsdtoolsDropzoneEnabled($type, $name)
{
	return !getDolGlobalInt('NSDTOOLS_DROPZONE_OFF_'.($type == 'custom' ? 'C_' : 'N_').nsdtoolsDropzoneKey($name));
}

/**
 * Zone de glisser-déposer de la page affichée : est-elle activée sur cette page (option de la page native ou du module)
 *
 * @return	bool
 */
function nsdtoolsDropzoneOnPage()
{
	if (defined('NSDTOOLS_NO_DROPZONE')) {
		return false;	// Une page peut refuser la zone : define('NSDTOOLS_NO_DROPZONE', 1) avant main.inc.php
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

/**
 * Adresse d'un fichier statique du module (js/, css/) avec sa date de modification en paramètre : le navigateur le garde en cache
 * et le recharge dès que le fichier change (nouvelle version du module)
 *
 * @param	string	$path	Chemin dans le module (ex. js/nsdtools-lists.js)
 * @return	string			URL
 */
function nsdtoolsAssetUrl($path)
{
	$file = dol_buildpath('/nsdtools/'.$path, 0);

	return dol_buildpath('/nsdtools/'.$path, 1).'?v='.(is_file($file) ? filemtime($file) : '0');
}

/**
 * Balises d'une fonction du module en pied de page : les réglages de la page (window.<variable>, quelques lignes) puis le script statique
 * mis en cache par le navigateur, et sa feuille de style s'il y en a une
 *
 * @param	string	$js		Script dans le module (ex. js/nsdtools-lists.js)
 * @param	string	$var	Nom de la variable globale des réglages (ex. nsdtoolsListCols)
 * @param	mixed	$cfg	Réglages (encodés en JSON)
 * @param	string	$css	Feuille de style dans le module, vide si aucune
 * @return	string			HTML
 */
function nsdtoolsScriptTag($js, $var, $cfg, $css = '')
{
	$nonce = function_exists('getNonce') ? ' nonce="'.getNonce().'"' : '';
	$out = '';
	if ($css !== '') {
		$out .= '<link rel="stylesheet" href="'.dol_escape_htmltag(nsdtoolsAssetUrl($css)).'">'."\n";
	}
	$out .= '<script'.$nonce.'>window.'.$var.' = '.json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP).';</script>'."\n";
	$out .= '<script'.$nonce.' src="'.dol_escape_htmltag(nsdtoolsAssetUrl($js)).'"></script>'."\n";

	return $out;
}
