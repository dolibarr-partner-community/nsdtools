<?php
/* Copyright (C) 2023		Laurent Destailleur			<eldy@users.sourceforge.net>
 * Copyright (C) 2026		Nicolas Silobre				<contact@ns-info.fr>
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
 * \file    nsdtools/class/actions_nsdtools.class.php
 * \ingroup nsdtools
 * \brief   Hooks du module Nsdtools.
 *
 * Fiches des propales / commandes / factures clients et des propales / commandes / factures fournisseurs (voir nsdtoolsObjects()),
 * chacune avec ses propres options de la configuration (NSDTOOLS_<KEY>_...), libellés et couleurs des boutons communs à tous les objets :
 * - bouton pour masquer / afficher les descriptions des lignes de produits pour cet objet seulement. Le choix est enregistré dans l'extrafield
 *   masqué nsdtools_hidedesc de l'objet. Lorsqu'il est défini, les options PRODUIT_DESC_IN_FORM /
 *   PRODUIT_DESC_IN_FORM_ACCORDING_TO_DEVICE ("ViewProductDescInFormAbility", configuration des produits) sont forcées à 0 pour la
 *   page en cours seulement : la description est alors affichée dans l'infobulle du produit. Les documents PDF ne sont pas modifiés.
 *   Tant que les descriptions sont masquées, les boutons Valider, Cloner et Supprimer sont désactivés (et les actions refusées).
 * - lorsque les descriptions sont masquées sur un objet brouillon, les colonnes après la description activées dans la configuration (TVA, prix
 *   unitaires, quantité, unité, remise, prix d'achat) deviennent des champs de saisie, enregistrés tous ensemble par un bouton (un updateline()
 *   par ligne modifiée, comme lorsqu'une ligne est modifiée sur la fiche). Option EDITLINES de l'objet : saisie des lignes activée.
 * - commandes et factures fournisseurs (labelsql) : libellé de la ligne enregistré par le module et chargé sur la fiche et avant le PDF.
 */

require_once DOL_DOCUMENT_ROOT.'/core/class/commonhookactions.class.php';
dol_include_once('/nsdtools/lib/nsdtools.lib.php');

/**
 * Classe ActionsNsdtools
 */
class ActionsNsdtools extends CommonHookActions
{
	/**
	 * @var DoliDB Gestionnaire de base de données.
	 */
	public $db;

	/**
	 * @var string Code d'erreur (ou message)
	 */
	public $error = '';

	/**
	 * @var string[] Erreurs
	 */
	public $errors = array();

	/**
	 * @var mixed[] Résultats du hook. Propagés vers $hookmanager->resArray pour réutilisation ultérieure
	 */
	public $results = array();

	/**
	 * @var ?string Chaîne affichée par executeHook() juste après le retour
	 */
	public $resprints;

	/**
	 * @var int		Priorité du hook (50 utilisée si la valeur n'est pas définie)
	 */
	public $priority;

	/**
	 * Champs des lignes modifiables : suffixe de l'option de la configuration (NSDTOOLS_<KEY>_<suffix>), classe de la
	 * colonne de la ligne (objectline_view.tpl.php), libellé de la colonne (pour les messages d'erreur), append : champ de saisie ajouté
	 * en fin de cellule (au lieu de remplacer son contenu)
	 *
	 * @var array<string,array{const:string,class:string,label:string,append?:bool}>
	 */
	public static $editfields = array(
		'label' => array('const' => 'EDITLABEL', 'class' => 'linecoldescription', 'label' => 'Label', 'append' => true),
		'refsupplier' => array('const' => 'EDITREFSUPPLIER', 'class' => 'linecolrefsupplier', 'label' => 'SupplierRef'),
		'vat' => array('const' => 'EDITVAT', 'class' => 'linecolvat', 'label' => 'VAT'),
		'puht' => array('const' => 'EDITPUHT', 'class' => 'linecoluht', 'label' => 'PriceUHT'),
		'puttc' => array('const' => 'EDITPUTTC', 'class' => 'linecoluttc', 'label' => 'PriceUTTC'),
		'qty' => array('const' => 'EDITQTY', 'class' => 'linecolqty', 'label' => 'Qty'),
		'unit' => array('const' => 'EDITUNIT', 'class' => 'linecoluseunit', 'label' => 'Unit'),
		'discount' => array('const' => 'EDITDISCOUNT', 'class' => 'linecoldiscount', 'label' => 'ReductionShort'),
		'buyprice' => array('const' => 'EDITBUYPRICE', 'class' => 'linecolmargin1', 'label' => 'BuyingPrice'),
	);

	/**
	 * Actions des fiches refusées tant que les descriptions sont masquées (boutons Valider, Cloner, Supprimer)
	 *
	 * @var string[]
	 */
	public static $blockedactions = array('validate', 'confirm_validate', 'valid', 'confirm_valid', 'clone', 'confirm_clone', 'delete', 'confirm_delete', 'ask_deleteinvoice', 'confirm_deleteinvoice');



	/**
	 * Page affichée dans l'application installable du module nspwadolibarr (fonction nsdtoolsfw_nsinfoIsPwaApp() du framework NSINFO)
	 *
	 * @return bool
	 */
	private function nsinfoPwaApp()
	{
		if (!function_exists('nsdtoolsfw_nsinfoIsPwaApp')) {
			dol_include_once('/nsdtools/framework/lib/nsinfo.lib.php');
		}

		return function_exists('nsdtoolsfw_nsinfoIsPwaApp') && nsdtoolsfw_nsinfoIsPwaApp();
	}
	/**
	 * Constructeur
	 *
	 *  @param	DoliDB	$db      Gestionnaire de base de données
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Objet de la fiche géré par le module : module de l'objet activé, contexte de la fiche, bouton pour masquer les
	 * descriptions activé pour l'objet, ou suppression de plusieurs lignes activée (option générale)
	 *
	 * @param	array<string,mixed>	$parameters		Métadonnées du hook (contexte, etc...)
	 * @param	CommonObject		$object			Objet de la fiche
	 * @return	array<string,mixed>|null			Définition de l'objet (voir nsdtoolsObjects()), null si non géré
	 */
	private function getManagedObject($parameters, $object)
	{
		if (!is_object($object) || empty($object->id) || empty($object->element)) {
			return null;
		}
		$objects = nsdtoolsObjects();
		if (empty($objects[$object->element])) {
			return null;
		}
		$obj = $objects[$object->element];
		if (!isModEnabled($obj['module']) || !in_array($obj['context'], explode(':', $parameters['context']))) {
			return null;
		}
		if (!$this->isHideDescEnabled($obj) && !getDolGlobalInt('NSDTOOLS_DELETELINES')) {
			return null;
		}

		return $obj;
	}

	/**
	 * Indique si l'utilisateur peut modifier l'objet (un des droits de l'objet suffit)
	 *
	 * @param	array<string,mixed>	$obj	Définition de l'objet
	 * @return	bool
	 */
	private function canModify($obj)
	{
		global $user;

		foreach ($obj['rights'] as $right) {
			if (call_user_func_array(array($user, 'hasRight'), $right)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Indique si l'objet est un brouillon (aussi un objet remis en brouillon par le bouton Modifier)
	 *
	 * @param	CommonObject	$object		Objet
	 * @return	bool
	 */
	private function isDraft($object)
	{
		$status = isset($object->status) ? $object->status : $object->statut;

		return ((int) $status == 0);
	}

	/**
	 * Indique si le bouton pour masquer les descriptions des lignes est activé pour l'objet (option de l'objet)
	 *
	 * @param	array<string,mixed>	$obj	Définition de l'objet
	 * @return	bool
	 */
	private function isHideDescEnabled($obj)
	{
		return (bool) getDolGlobalInt('NSDTOOLS_'.$obj['key'].'_HIDEDESC');
	}

	/**
	 * Indique si les descriptions des lignes sont masquées pour cet objet (option de l'objet activée et choix de l'objet)
	 *
	 * @param	array<string,mixed>	$obj		Définition de l'objet
	 * @param	CommonObject		$object		Objet
	 * @return	bool
	 */
	private function isDescHidden($obj, $object)
	{
		return $this->isHideDescEnabled($obj) && !empty($object->array_options['options_nsdtools_hidedesc']);
	}

	/**
	 * Champs des lignes modifiables : options de la configuration de l'objet activées et champs disponibles
	 * (unité : unités des produits utilisées, prix d'achat : document client, module des marges et droit de modifier les marges)
	 *
	 * @param	array<string,mixed>	$obj	Définition de l'objet
	 * @return	string[]					Codes des champs (clés de $editfields)
	 */
	private function getEditFields($obj)
	{
		global $user;

		$fields = array();
		if (!in_array('edit', $obj['features']) || !nsdtoolsOptionEnabled($obj, 'EDITLINES')) {
			return $fields;		// Saisie des lignes non disponible sur cet objet, ou désactivée pour cet objet
		}
		foreach (self::$editfields as $code => $field) {
			if (!getDolGlobalInt('NSDTOOLS_'.$obj['key'].'_'.$field['const'])) {
				continue;
			}
			if ($code == 'label' && empty($obj['haslabel'])) {
				continue;	// Libellé de la ligne non disponible sur cet objet
			}
			if ($code == 'refsupplier' && $obj['customer']) {
				continue;	// Référence fournisseur : documents fournisseurs seulement
			}
			if ($code == 'unit' && !getDolGlobalString('PRODUCT_USE_UNITS')) {
				continue;
			}
			if ($code == 'buyprice' && (!$obj['customer'] || !isModEnabled('margin') || !$user->hasRight('margins', 'creer'))) {
				continue;
			}
			$fields[] = $code;
		}

		return $fields;
	}

	/**
	 * Indique si les lignes peuvent être modifiées tous ensemble : un champ activé, descriptions masquées, objet brouillon
	 * (pas une facture de situation) et droit de modifier l'objet
	 *
	 * @param	array<string,mixed>	$obj		Définition de l'objet
	 * @param	CommonObject		$object		Objet
	 * @return	bool
	 */
	private function canEditLines($obj, $object)
	{
		return count($this->getEditFields($obj)) > 0 && $this->isDescHidden($obj, $object) && $this->isDraft($object)
			&& empty($object->situation_cycle_ref) && $this->canModify($obj);
	}

	/**
	 * Indique si les lignes peuvent être supprimées tous ensemble (quel que soit l'affichage des descriptions) : option générale de la configuration, objet brouillon
	 * (pas une facture de situation) et droit de modifier l'objet
	 *
	 * @param	array<string,mixed>	$obj		Définition de l'objet
	 * @param	CommonObject		$object		Objet
	 * @return	bool
	 */
	private function canDeleteLines($obj, $object)
	{
		// Factures fournisseurs brouillon : les actions de masse sur les lignes (cases à cocher, suppression, changement de produit) sont fournies par le module nsaddeinvoicing lorsqu'il est activé
		if (isset($object->element) && $object->element == 'invoice_supplier' && isModEnabled('nsaddeinvoicing')) {
			return false;
		}

		return getDolGlobalInt('NSDTOOLS_DELETELINES') && in_array('delete', $obj['features']) && $this->isDraft($object)
			&& empty($object->situation_cycle_ref) && $this->canModify($obj);
	}

	/**
	 * Indique si le produit d'une ligne peut être remplacé (option de la configuration, facture fournisseur brouillon dont les lignes peuvent être vérifiées)
	 *
	 * @param	array<string,mixed>	$obj		Définition de l'objet
	 * @param	CommonObject		$object		Objet
	 * @return	bool
	 */
	private function canChangeProduct($obj, $object)
	{
		return getDolGlobalInt('NSDTOOLS_CHANGEPRODUCT') && $object->element == 'invoice_supplier' && $this->canDeleteLines($obj, $object);
	}

	/**
	 * Remplace le produit d'UNE ligne d'une facture fournisseur brouillon : seul le champ fk_product de la ligne est modifié (rien d'autre : libellé,
	 * description, prix, quantité, TVA, totaux restent tels quels)
	 *
	 * @param	CommonObject	$object		Facture fournisseur
	 * @return	void
	 */
	private function changeLineProduct($object)
	{
		global $langs;

		$lineid = GETPOSTINT('nsdtools_lineid');
		$prodid = GETPOSTINT('nsdtools_prodid');
		$found = false;
		foreach ($object->lines as $line) {
			if ((int) $line->id == $lineid) {
				$found = true;
			}
		}
		if (!$found || $prodid <= 0) {
			setEventMessages($langs->trans('NsdtoolsChangeProductNone'), null, 'errors');
			return;
		}
		$res = $this->db->query("SELECT rowid FROM ".MAIN_DB_PREFIX."product WHERE rowid = ".((int) $prodid)." AND entity IN (".getEntity('product').")");
		if (!$res || !$this->db->fetch_object($res)) {
			setEventMessages($langs->trans('NsdtoolsChangeProductNone'), null, 'errors');
			return;
		}
		$sql = "UPDATE ".MAIN_DB_PREFIX."facture_fourn_det SET fk_product = ".((int) $prodid)." WHERE rowid = ".((int) $lineid)." AND fk_facture_fourn = ".((int) $object->id);
		if ($this->db->query($sql)) {
			setEventMessages($langs->trans('NsdtoolsChangeProductDone'), null, 'mesgs');
		} else {
			setEventMessages($this->db->lasterror(), null, 'errors');
		}
	}

	/**
	 * Supprime une ligne avec la méthode deleteLine() de l'objet (les paramètres diffèrent selon l'objet).
	 * La méthode de Dolibarr recalcule les totaux de l'objet.
	 *
	 * @param	CommonObject	$object		Objet
	 * @param	int				$lineid		Id de la ligne
	 * @return	int							<0 si KO, >0 si OK
	 */
	private function deleteObjectLine($object, $lineid)
	{
		global $user;

		switch ($object->element) {
			case 'commande':
			case 'shipping':
				return $object->deleteLine($user, $lineid);
			case 'reception':
			case 'facturerec':
			case 'invoice_supplier_rec':
				// Pas de méthode deleteLine() : suppression de l'objet ligne (brouillon vérifié par canDeleteLines())
				foreach ($object->lines as $line) {
					if ((int) $line->id == (int) $lineid) {
						return $line->delete($user);
					}
				}
				return -1;
		}

		return $object->deleteLine($lineid);
	}

	/**
	 * Régénère le document de l'objet, comme lorsqu'une ligne est modifiée sur la fiche
	 *
	 * @param	CommonObject	$object		Objet
	 * @return	void
	 */
	private function regenerateDocument($object)
	{
		global $conf, $langs, $hidedetails, $hidedesc, $hideref;

		// Modèles de factures : pas de document (pas de méthode generateDocument())
		if (getDolGlobalString('MAIN_DISABLE_PDF_AUTOUPDATE') || empty($object->model_pdf) || !method_exists($object, 'generateDocument')) {
			return;
		}
		if ($object->fetch($object->id) > 0) {
			$object->fetch_thirdparty();
		}
		nsdtoolsLoadLineLabels($this->db, $object);		// Libellés enregistrés par le module (commandes et factures fournisseurs)
		$outputlangs = $langs;
		if (getDolGlobalInt('MAIN_MULTILANGS') && !empty($object->thirdparty->default_lang)) {
			$outputlangs = new Translate('', $conf);
			$outputlangs->setDefaultLang($object->thirdparty->default_lang);
		}
		$object->generateDocument($object->model_pdf, $outputlangs, (int) $hidedetails, (int) $hidedesc, (int) $hideref);
	}

	/**
	 * Supprime les lignes de l'objet cochées dans la colonne des numéros de ligne, puis recalcule l'objet, tout ou rien
	 *
	 * @param	array<string,mixed>	$obj		Définition de l'objet
	 * @param	CommonObject		$object		Objet
	 * @return	void
	 */
	private function deleteLines($obj, $object)
	{
		global $langs;

		$ids = array();
		foreach ($object->lines as $line) {
			$ids[(int) $line->id] = (int) $line->id;
		}
		$todelete = array();
		foreach (GETPOST('nsdtools_lineids', 'array') as $lineid) {
			if (isset($ids[(int) $lineid])) {
				$todelete[(int) $lineid] = (int) $lineid;	// Seulement les lignes de cet objet
			}
		}
		if (empty($todelete)) {
			setEventMessages($langs->trans('NsdtoolsNoLineSelected'), null, 'warnings');
			return;
		}

		$error = 0;
		$this->db->begin();
		foreach ($todelete as $lineid) {
			if ($this->deleteObjectLine($object, $lineid) < 0) {
				$error++;
				break;
			}
		}
		// Totaux de l'objet recalculés une fois toutes les lignes supprimées (objets avec montants)
		if (!$error && $obj['recalc'] && $object->fetch($object->id) > 0 && $object->update_price(1) < 0) {
			$error++;
		}
		if ($error) {
			$this->db->rollback();
			setEventMessages($langs->trans('NsdtoolsErrorLinesNotDeleted'), array_merge(array($object->error), (array) $object->errors), 'errors');
			return;
		}
		$this->db->commit();
		setEventMessages($langs->trans($obj['recalc'] ? 'NsdtoolsLinesDeleted' : 'NsdtoolsLinesDeletedNoRecalc', count($todelete)), null, 'mesgs');

		$this->regenerateDocument($object);
	}

	/**
	 * Lignes de l'objet modifiables : produits / services, ni remises, ni lignes d'option ou spéciales
	 *
	 * @param	CommonObject	$object		Objet
	 * @return	array<int,CommonObjectLine>	Lignes par id
	 */
	private function getEditLines($object)
	{
		$lines = array();
		foreach ($object->lines as $line) {
			// Lignes des modèles de factures fournisseurs : prix unitaire chargé dans pu_ht seulement (subprice défini par la fiche à l'impression)
			if (!isset($line->subprice) && isset($line->pu_ht)) {
				$line->subprice = $line->pu_ht;
			}
			if (in_array((int) $line->product_type, array(0, 1)) && (((int) $line->info_bits & 2) != 2) && empty($line->special_code)) {
				$lines[(int) $line->id] = $line;
			}
		}

		return $lines;
	}

	/**
	 * Taux de TVA d'une ligne sous forme de valeur de la liste des taux de TVA ("20" ou "20 (CODE)", "*" pour NPR)
	 *
	 * @param	CommonObjectLine	$line	Ligne
	 * @return	string
	 */
	private function getLineVat($line)
	{
		return price2num($line->tva_tx).(!empty($line->vat_src_code) ? ' ('.$line->vat_src_code.')' : '').(((int) $line->info_bits & 1) ? '*' : '');
	}

	/**
	 * Taux de TVA de la liste des taux de TVA découpé en taux, code et indicateur NPR, pour comparer deux valeurs
	 *
	 * @param	string	$value	Valeur ("20", "20*", "20 (CODE)", "20* (CODE)")
	 * @return	string
	 */
	private function normalizeVat($value)
	{
		$reg = array();
		$code = preg_match('/\((.*)\)/', $value, $reg) ? $reg[1] : '';
		$rate = price2num(trim(preg_replace('/\s*\(.*\)/', '', str_replace('*', '', $value))));

		return $rate.'|'.$code.'|'.(strpos($value, '*') !== false ? 1 : 0);
	}

	/**
	 * Prix unitaire TTC d'une ligne, tel qu'affiché dans la colonne de la ligne
	 *
	 * @param	CommonObjectLine	$line	Ligne
	 * @return	float
	 */
	private function getLinePuTtc($line)
	{
		$upinctax = isset($line->pu_ttc) ? $line->pu_ttc : null;
		if (getDolGlobalInt('MAIN_UNIT_PRICE_WITH_TAX_IS_FOR_ALL_TAXES') && (float) $line->qty) {
			$upinctax = price2num($line->total_ttc / (float) $line->qty, 'MU');
		}

		return (float) (isset($upinctax) ? $upinctax : $line->subprice);
	}

	/**
	 * Valeurs des champs de saisie d'une ligne, telles qu'affichées dans le formulaire (une valeur inchangée conserve la valeur de la ligne)
	 *
	 * @param	CommonObjectLine	$line	Ligne
	 * @return	array<string,string>		Valeur par code de champ
	 */
	private function getLineValues($line)
	{
		return array(
			'vat' => $this->getLineVat($line),
			'puht' => price($line->subprice, 0, '', 0),
			'puttc' => price($this->getLinePuTtc($line), 0, '', 0),
			'qty' => price($line->qty, 0, '', 0, 0),
			'unit' => (string) ((int) $line->fk_unit),
			'discount' => price($line->remise_percent, 0, '', 0, 0),
			'buyprice' => price(isset($line->pa_ht) ? $line->pa_ht : 0, 0, '', 0),
			// Libellé personnalisé de la ligne, sinon libellé du produit (tel qu'affiché sur la ligne)
			'label' => (string) (!empty($line->label) ? $line->label : (isset($line->product_label) ? $line->product_label : '')),
			// Référence fournisseur, telle qu'affichée dans sa colonne
			'refsupplier' => (string) (!empty($line->ref_fourn) ? $line->ref_fourn : (isset($line->ref_supplier) ? $line->ref_supplier : '')),
		);
	}

	/**
	 * Longueur maximale de la référence fournisseur d'une ligne (taille de la colonne du tableau des lignes)
	 *
	 * @param	CommonObject	$object		Objet
	 * @return	int
	 */
	private function getRefSupplierMaxLength($object)
	{
		return ($object->element == 'invoice_supplier_rec' ? 50 : 128);
	}

	/**
	 * Enregistre le libellé d'une ligne d'un objet dont le libellé de la ligne n'est pas enregistré par Dolibarr (labelsql, voir nsdtoolsObjects()) :
	 * libellé vide : libellé du produit affiché
	 *
	 * @param	CommonObject	$object		Objet
	 * @param	int				$lineid		Id de la ligne
	 * @param	string			$label		Libellé
	 * @return	int							<0 si KO, >0 si OK
	 */
	private function saveLineLabel($object, $lineid, $label)
	{
		$sql = "UPDATE ".MAIN_DB_PREFIX.$object->table_element_line;
		$sql .= " SET label = ".($label !== '' ? "'".$this->db->escape($label)."'" : "NULL");
		$sql .= " WHERE rowid = ".((int) $lineid);
		if (!$this->db->query($sql)) {
			$object->error = $this->db->lasterror();
			return -1;
		}

		return 1;
	}

	/**
	 * Vendeur et acheteur de l'objet (document client : notre société vend, document fournisseur : le tiers vend)
	 *
	 * @param	array<string,mixed>	$obj		Définition de l'objet
	 * @param	CommonObject		$object		Objet
	 * @return	array{0:Societe,1:Societe}		Vendeur, acheteur
	 */
	private function getSellerBuyer($obj, $object)
	{
		global $mysoc;

		if (empty($object->thirdparty) && method_exists($object, 'fetch_thirdparty')) {
			$object->fetch_thirdparty();
		}

		return $obj['customer'] ? array($mysoc, $object->thirdparty) : array($object->thirdparty, $mysoc);
	}

	/**
	 * HTML du champ de saisie d'un champ d'une ligne
	 *
	 * @param	array<string,mixed>	$obj		Définition de l'objet
	 * @param	string				$code		Code du champ
	 * @param	CommonObjectLine	$line		Ligne
	 * @param	string				$value		Valeur du champ
	 * @param	CommonObject		$object		Objet
	 * @return	string
	 */
	private function getFieldInput($obj, $code, $line, $value, $object)
	{
		$name = 'nsdtools_'.$code.'['.((int) $line->id).']';
		if ($code == 'vat') {
			list($seller, $buyer) = $this->getSellerBuyer($obj, $object);
			$form = new Form($this->db);
			$html = $form->load_tva($name, $line->tva_tx.($line->vat_src_code ? ' ('.$line->vat_src_code.')' : ''), $seller, $buyer, 0, $line->info_bits, $line->product_type, false, 1, ($obj['customer'] ? 1 : 2));
			if (strpos($html, ' selected') === false) {
				// Taux de la ligne n'existant plus dans la liste : conservé comme premier choix, pour que la ligne ne soit pas modifiée sans intention
				$html = preg_replace('/(<select[^>]*>)/', '$1<option value="'.dol_escape_htmltag($value).'" selected>'.vatrate(str_replace('*', '', preg_replace('/\s*\(.*\)/', '', $value)), true, $line->info_bits).'</option>', $html, 1);
			}
			return $html;
		}
		if ($code == 'unit') {
			// Identifiant sans crochets (utilisé par la liste déroulante), nom du tableau posté défini ensuite
			$htmlid = 'nsdtools_'.$code.'_'.((int) $line->id);
			$form = new Form($this->db);
			return str_replace('name="'.$htmlid.'"', 'name="'.$name.'"', $form->selectUnits($line->fk_unit, $htmlid, 1));
		}

		if ($code == 'refsupplier') {
			global $langs;
			return '<input type="text" class="flat minwidth50 maxwidth100" maxlength="'.$this->getRefSupplierMaxLength($object).'" name="'.$name.'" value="'.dol_escape_htmltag($value).'" placeholder="'.dol_escape_htmltag($langs->trans('SupplierRef')).'">';
		}
		if ($code == 'label') {
			global $langs;
			return '<div class="nsdtools-label"><input type="text" class="flat minwidth300 maxwidth500 widthcentpercentminusx" maxlength="255" name="'.$name.'" value="'.dol_escape_htmltag($value).'" placeholder="'.dol_escape_htmltag($langs->trans('Label')).'"></div>';
		}

		return '<input type="text" class="flat right '.($code == 'discount' ? 'width40' : 'width75').'" name="'.$name.'" value="'.dol_escape_htmltag($value).'">';
	}

	/**
	 * Vérifie le prix minimum du produit d'une ligne d'un document client (même contrôle que la fiche de la propale)
	 *
	 * @param	CommonObjectLine	$line			Ligne
	 * @param	float				$pu				Prix unitaire
	 * @param	string				$pricebase		'HT' ou 'TTC'
	 * @param	float				$remisepercent	Remise
	 * @param	CommonObject		$object			Objet
	 * @return	string								Message d'erreur, '' si OK
	 */
	private function checkPriceMin($line, $pu, $pricebase, $remisepercent, $object)
	{
		global $conf, $langs, $user;

		$mustrespect = ((getDolGlobalString('MAIN_USE_ADVANCED_PERMS') && !$user->hasRight('produit', 'ignore_price_min_advance')) || !getDolGlobalString('MAIN_USE_ADVANCED_PERMS'));
		if (!$mustrespect || empty($line->fk_product)) {
			return '';
		}
		require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
		$product = new Product($this->db);
		if ($product->fetch($line->fk_product) <= 0) {
			return '';
		}
		$multiprices = ((getDolGlobalString('PRODUIT_MULTIPRICES') || getDolGlobalString('PRODUIT_CUSTOMER_PRICES_AND_MULTIPRICES')) && !empty($object->thirdparty->price_level));
		if ($pricebase == 'HT') {
			$pricemin = $multiprices ? $product->multiprices_min[$object->thirdparty->price_level] : $product->price_min;
			if ($pricemin && ($pu * (1 - $remisepercent / 100)) < (float) price2num($pricemin)) {
				return $langs->trans('CantBeLessThanMinPrice', price(price2num($pricemin, 'MU'), 0, $langs, 0, 0, -1, $conf->currency));
			}
		} else {
			$pricemin = $multiprices ? $product->multiprices_min_ttc[$object->thirdparty->price_level] : $product->price_min_ttc;
			if ($pricemin && ($pu * (1 - $remisepercent / 100)) < (float) price2num($pricemin)) {
				return $langs->trans('CantBeLessThanMinPriceInclTax', price(price2num($pricemin, 'MU'), 0, $langs, 0, 0, -1, $conf->currency));
			}
		}

		return '';
	}

	/**
	 * Met à jour une ligne avec la méthode updateline() de l'objet (les paramètres diffèrent selon l'objet)
	 *
	 * @param	CommonObject		$object		Objet
	 * @param	CommonObjectLine	$line		Ligne (valeurs actuelles)
	 * @param	array<string,mixed>	$v			Nouvelles valeurs : pu, qty, remise, vat, lt1, lt2, pricebase, info_bits, fournprice, buyprice, unit, pudevise, label, refsupplier
	 * @return	int								<0 si KO, >=0 si OK
	 */
	private function updateObjectLine($object, $line, $v)
	{
		$id = (int) $line->id;
		$desc = isset($line->desc) ? $line->desc : (isset($line->description) ? $line->description : '');
		$label = $v['label'];
		$refext = isset($line->ref_ext) ? $line->ref_ext : '';
		$refsupplier = $v['refsupplier'];

		switch ($object->element) {
			case 'propal':
				return $object->updateline($id, $v['pu'], $v['qty'], $v['remise'], $v['vat'], $v['lt1'], $v['lt2'], $desc, $v['pricebase'], $v['info_bits'], $line->special_code, $line->fk_parent_line, 0, $v['fournprice'], $v['buyprice'], $label, $line->product_type, $line->date_start, $line->date_end, array(), $v['unit'], $v['pudevise'], 0, $line->rang);
			case 'commande':
				return $object->updateline($id, $desc, $v['pu'], $v['qty'], $v['remise'], $v['vat'], $v['lt1'], $v['lt2'], $v['pricebase'], $v['info_bits'], $line->date_start, $line->date_end, $line->product_type, $line->fk_parent_line, 0, $v['fournprice'], $v['buyprice'], $label, $line->special_code, array(), $v['unit'], $v['pudevise'], 0, $refext, $line->rang);
			case 'facture':
				return $object->updateline($id, $desc, $v['pu'], $v['qty'], $v['remise'], $line->date_start, $line->date_end, $v['vat'], $v['lt1'], $v['lt2'], $v['pricebase'], $v['info_bits'], $line->product_type, $line->fk_parent_line, 0, $v['fournprice'], $v['buyprice'], $label, $line->special_code, array(), (isset($line->situation_percent) ? $line->situation_percent : 100), $v['unit'], $v['pudevise'], 0, $refext, $line->rang);
			case 'supplier_proposal':
				return $object->updateline($id, $v['pu'], $v['qty'], $v['remise'], $v['vat'], $v['lt1'], $v['lt2'], $desc, $v['pricebase'], $v['info_bits'], $line->special_code, $line->fk_parent_line, 0, $v['fournprice'], $v['buyprice'], $label, $line->product_type, array(), $refsupplier, $v['unit'], $v['pudevise']);
			case 'order_supplier':
				return $object->updateline($id, $desc, $v['pu'], $v['qty'], $v['remise'], $v['vat'], $v['lt1'], $v['lt2'], $v['pricebase'], $v['info_bits'], $line->product_type, 0, $line->date_start, $line->date_end, array(), $v['unit'], $v['pudevise'], $refsupplier);
			case 'facturerec':
				// Prix hors ou TTC donné dans son propre paramètre ; valeurs de la ligne repassées (sinon effacées)
				return $object->updateline($id, $desc, ($v['pricebase'] == 'HT' ? $v['pu'] : 0), $v['qty'], $v['vat'], $v['lt1'], $v['lt2'], (int) $line->fk_product, $v['remise'], $v['pricebase'], $v['info_bits'], (int) (isset($line->fk_remise_except) ? $line->fk_remise_except : 0), ($v['pricebase'] == 'TTC' ? $v['pu'] : 0), $line->product_type, $line->rang, $line->special_code, $label, $v['unit'], $v['pudevise'], 0, (isset($line->date_start_fill) ? $line->date_start_fill : 0), (isset($line->date_end_fill) ? $line->date_end_fill : 0), $v['fournprice'], $v['buyprice'], (int) $line->fk_parent_line);
			case 'invoice_supplier_rec':
				// FactureFournisseurRec::updateline() de Dolibarr 22 n'enregistre la ligne que si $this->status vaut "suspended", et
				// cette propriété n'est jamais chargée : définie pour l'appel seulement. Référence fournisseur de la ligne dans ref_supplier.
				$status = $object->status;
				$object->status = FactureFournisseurRec::STATUS_SUSPENDED;
				$result = $object->updateline($id, (int) $line->fk_product, $refsupplier, $label, $desc, ($v['pricebase'] == 'HT' ? $v['pu'] : 0), $v['qty'], $v['remise'], $v['vat'], $v['lt1'], $v['lt2'], $v['pricebase'], $line->product_type, (int) $line->date_start, (int) $line->date_end, $v['info_bits'], $line->special_code, $line->rang, $v['unit'], $v['pudevise'], ($v['pricebase'] == 'TTC' ? $v['pu'] : 0));
				$object->status = $status;
				return $result;
			case 'invoice_supplier':
				return $object->updateline($id, $desc, $v['pu'], $v['vat'], $v['lt1'], $v['lt2'], $v['qty'], (int) $line->fk_product, $v['pricebase'], $v['info_bits'], $line->product_type, $v['remise'], 0, $line->date_start, $line->date_end, array(), $v['unit'], $v['pudevise'], $refsupplier, $line->rang);
		}

		return -1;
	}

	/**
	 * Enregistre les champs des lignes postés par le formulaire de la fiche (seulement les lignes modifiées), tout ou rien
	 *
	 * @param	array<string,mixed>	$obj		Définition de l'objet
	 * @param	CommonObject		$object		Objet
	 * @return	void
	 */
	private function saveLines($obj, $object)
	{
		global $langs;

		nsdtoolsLoadLineLabels($this->db, $object);		// Libellés enregistrés par le module (commandes et factures fournisseurs)
		$fields = $this->getEditFields($obj);
		$lines = $this->getEditLines($object);
		list($seller, $buyer) = $this->getSellerBuyer($obj, $object);
		$posted = array();
		foreach ($fields as $code) {
			$posted[$code] = GETPOST('nsdtools_'.$code, 'array');
		}
		$numeric = array('puht', 'puttc', 'qty', 'discount', 'buyprice');

		$toupdate = array();
		$errors = array();
		foreach ($lines as $lineid => $line) {
			$init = $this->getLineValues($line);
			$values = array();
			foreach ($fields as $code) {
				if (!isset($posted[$code][$lineid])) {
					continue;
				}
				$value = trim((string) $posted[$code][$lineid]);
				$fieldlabel = $langs->transnoentitiesnoconv(self::$editfields[$code]['label']);
				if (in_array($code, $numeric)) {
					$num = price2num($value, ($code == 'qty' ? 'MS' : 'MU'));
					if ($code == 'discount' && $value === '') {
						$num = 0;
					}
					// price2num() renvoie '0' pour un texte : seuls les chiffres, signes, séparateurs et espaces sont autorisés
					$isnumber = (bool) preg_match('/^[-+]?[0-9.,\s\x{00A0}\x{202F}\']*[0-9][0-9.,\s\x{00A0}\x{202F}\']*$/u', $value);
					if (($value === '' && $code != 'discount') || ($value !== '' && !$isnumber) || !is_numeric($num)) {
						$errors[] = $langs->trans('NsdtoolsErrorBadValue', (int) $line->rang, $fieldlabel);
						continue;
					}
					if ($code == 'discount' && ((float) $num < 0 || (float) $num > 100)) {
						$errors[] = $langs->trans('NsdtoolsErrorBadValue', (int) $line->rang, $fieldlabel);
						continue;
					}
					// Commandes fournisseurs : une quantité 0 serait enregistrée à 1 par CommandeFournisseur::updateline()
					if ($code == 'qty' && $object->element == 'order_supplier' && (float) $num == 0) {
						$errors[] = $langs->trans('NsdtoolsErrorQtyZero', (int) $line->rang);
						continue;
					}
					if ((float) $num != (float) price2num($init[$code], ($code == 'qty' ? 'MS' : 'MU'))) {
						$values[$code] = (float) $num;
					}
				} elseif ($code == 'unit') {
					$unit = max(0, (int) $value);	// -1 : choix vide
					if ($unit != (int) $init[$code]) {
						$values[$code] = ($unit > 0 ? $unit : null);
					}
				} elseif ($code == 'label') {
					if ($value !== trim($init[$code])) {
						$values[$code] = dol_trunc($value, 255, 'right', 'UTF-8', 1);
					}
				} elseif ($code == 'refsupplier') {
					if ($value !== trim($init[$code])) {
						$values[$code] = dol_trunc($value, $this->getRefSupplierMaxLength($object), 'right', 'UTF-8', 1);
					}
				} elseif ($code == 'vat') {
					if ($value === '') {
						$errors[] = $langs->trans('NsdtoolsErrorBadValue', (int) $line->rang, $fieldlabel);
						continue;
					}
					if ($this->normalizeVat($value) != $this->normalizeVat($init[$code])) {
						$values[$code] = $value;
					}
				}
			}
			if (empty($values)) {
				continue;
			}

			// Valeurs de la ligne, remplacées par les champs modifiés
			$v = array(
				'qty' => isset($values['qty']) ? $values['qty'] : (float) $line->qty,
				'remise' => isset($values['discount']) ? $values['discount'] : (float) $line->remise_percent,
				'info_bits' => (int) $line->info_bits,
				'vat' => $line->tva_tx.(!empty($line->vat_src_code) ? ' ('.$line->vat_src_code.')' : ''),
				'lt1' => $line->localtax1_tx,
				'lt2' => $line->localtax2_tx,
				'pu' => (float) $line->subprice,
				'pricebase' => 'HT',
				'pudevise' => (float) $line->multicurrency_subprice,
				'fournprice' => isset($line->fk_fournprice) ? (int) $line->fk_fournprice : 0,
				'buyprice' => isset($line->pa_ht) ? $line->pa_ht : 0,
				'unit' => array_key_exists('unit', $values) ? $values['unit'] : $line->fk_unit,
				'label' => isset($values['label']) ? $values['label'] : (isset($line->label) ? $line->label : ''),
				'refsupplier' => isset($values['refsupplier']) ? $values['refsupplier'] : $init['refsupplier'],
				'labelchanged' => isset($values['label']),
			);
			if (isset($values['vat'])) {
				$v['info_bits'] = ($v['info_bits'] & ~1) | (strpos($values['vat'], '*') !== false ? 1 : 0);
				$v['vat'] = str_replace('*', '', $values['vat']);
				$v['lt1'] = get_localtax($v['vat'], 1, $buyer, $seller);
				$v['lt2'] = get_localtax($v['vat'], 2, $buyer, $seller);
			}
			// Prix unitaire : hors taxes si modifié, sinon TTC si modifié, sinon le prix de la ligne
			if (isset($values['puht'])) {
				$v['pu'] = $values['puht'];
				$v['pudevise'] = 0;		// Recalculé à partir du prix unitaire
			} elseif (isset($values['puttc'])) {
				$v['pu'] = $values['puttc'];
				$v['pricebase'] = 'TTC';
				$v['pudevise'] = 0;
			}
			if ($obj['customer'] && (isset($values['puht']) || isset($values['puttc']) || isset($values['discount']))) {
				$msg = $this->checkPriceMin($line, $v['pu'], $v['pricebase'], $v['remise'], $object);
				if ($msg) {
					$errors[] = $langs->trans('NsdtoolsLineNb', (int) $line->rang).' : '.$msg;
					continue;
				}
			}
			if (isset($values['buyprice'])) {
				$v['fournprice'] = 0;	// Prix saisi : plus lié à un prix fournisseur
				$v['buyprice'] = $values['buyprice'];
			}

			$toupdate[$lineid] = $v;
		}

		if (!empty($errors)) {
			setEventMessages($langs->trans('NsdtoolsErrorNothingSaved'), $errors, 'errors');
			return;
		}
		if (empty($toupdate)) {
			setEventMessages($langs->trans('NsdtoolsNoLineChanged'), null, 'warnings');
			return;
		}

		$error = 0;
		$this->db->begin();
		foreach ($toupdate as $lineid => $v) {
			if ($this->updateObjectLine($object, $lines[$lineid], $v) < 0) {
				$error++;
				break;
			}
			// Libellé non enregistré par updateline() de Dolibarr (commandes et factures fournisseurs) : enregistré par le module
			if (!empty($obj['labelsql']) && $v['labelchanged'] && $this->saveLineLabel($object, $lineid, $v['label']) < 0) {
				$error++;
				break;
			}
		}
		if ($error) {
			$this->db->rollback();
			setEventMessages($object->error, $object->errors, 'errors');
			return;
		}
		$this->db->commit();
		setEventMessages($langs->trans('NsdtoolsLinesSaved', count($toupdate)), null, 'mesgs');

		// Retour à l'affichage normal de l'objet après l'enregistrement (option de la configuration)
		if (getDolGlobalInt('NSDTOOLS_'.$obj['key'].'_SAVELINES_NORMAL')) {
			$object->array_options['options_nsdtools_hidedesc'] = 0;
			if ($object->updateExtraField('nsdtools_hidedesc') < 0) {
				setEventMessages($object->error, $object->errors, 'errors');
			}
		}

		// Document régénéré comme lorsqu'une ligne est modifiée sur la fiche
		$this->regenerateDocument($object);
	}

	/**
	 * Affiche le bouton de la fiche avec le libellé et la couleur de la configuration du module
	 * (libellé vide : libellé traduit, couleur vide : couleur du thème)
	 *
	 * @param	string	$prefix		Préfixe des options communes de la configuration (NSDTOOLS_HIDEDESC, NSDTOOLS_SHOWDESC, NSDTOOLS_SAVELINES)
	 * @param	string	$langkey	Clé du libellé par défaut (infobulle : même clé avec le suffixe Tooltip)
	 * @param	string	$url		URL du bouton
	 * @param	bool	$perm		L'utilisateur peut utiliser le bouton
	 * @param	string	$id			Id du bouton
	 * @param	string	$icon		Icône Font Awesome affichée avant le libellé (fa-eye...), '' pour aucune
	 * @return	void
	 */
	private function printButton($prefix, $langkey, $url, $perm, $id = '', $icon = '')
	{
		global $langs;

		$label = getDolGlobalString($prefix.'_LABEL') !== '' ? getDolGlobalString($prefix.'_LABEL') : $langs->trans($langkey);
		$params = array();
		if ($perm && getDolGlobalString($prefix.'_COLOR') !== '') {
			require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
			$color = colorArrayToHex(explode(',', getDolGlobalString($prefix.'_COLOR')), '');
			if ($color !== '') {
				$textcolor = colorIsLight($color) ? '000000' : 'ffffff';
				$params['attr'] = array('style' => 'background-color: #'.$color.' !important; border-color: #'.$color.' !important; color: #'.$textcolor.' !important;');
			}
		}

		$text = ($icon ? '<span class="fa '.$icon.' paddingright"></span>' : '').dol_escape_htmltag($label);
		print dolGetButtonAction($langs->trans($langkey.'Tooltip'), $text, 'default', $url, $id, $perm, $params);
	}

	/**
	 * Actions de la fiche : masquer / afficher les descriptions des lignes, enregistrer les lignes, refuser valider / cloner / supprimer
	 * tant que les descriptions sont masquées, puis forcer les options d'affichage pour cette page
	 *
	 * @param	array<string,mixed>	$parameters		Métadonnées du hook (contexte, etc...)
	 * @param	CommonObject		$object			Objet de la fiche
	 * @param	?string				$action			Action en cours
	 * @param	HookManager			$hookmanager	Gestionnaire de hooks
	 * @return	int									0 (le code de Dolibarr continue)
	 */
	public function doActions($parameters, &$object, &$action, $hookmanager)
	{
		global $conf, $langs;

		$obj = $this->getManagedObject($parameters, $object);
		if (!$obj) {
			return 0;
		}
		$url = $_SERVER['PHP_SELF'].'?id='.((int) $object->id);

		// Choix des produits : le libellé n'est plus coupé dans la liste (Dolibarr le coupe après PRODUCT_MAX_LENGTH_COMBO caractères, 48 par défaut)
		if (getDolGlobalInt('NSDTOOLS_PRODSEL_FULL')) {
			$conf->global->PRODUCT_MAX_LENGTH_COMBO = 255;
		}

		if ($action == 'nsdtools_hidedesc' || $action == 'nsdtools_showdesc') {
			// Masquer : seulement sur un objet brouillon ; afficher (affichage normal) : toujours possible
			if (!$this->isHideDescEnabled($obj) || !$this->canModify($obj) || ($action == 'nsdtools_hidedesc' && !$this->isDraft($object))) {
				accessforbidden();
			}
			if (GETPOST('token', 'alpha') !== currentToken()) {
				$langs->load('errors');
				setEventMessages($langs->trans('ErrorBadValueForParameter', 'token', 'token'), null, 'errors');
			} else {
				// Extrafield créé si le module de l'objet a été activé après le module
				nsdtoolsCreateExtrafield($this->db, $obj['table']);
				$object->array_options['options_nsdtools_hidedesc'] = ($action == 'nsdtools_hidedesc' ? 1 : 0);
				if ($object->updateExtraField('nsdtools_hidedesc') < 0) {
					setEventMessages($object->error, $object->errors, 'errors');
				}
			}
			header('Location: '.$url);
			exit;
		}

		if ($action == 'nsdtools_savelines') {
			if (!$this->canEditLines($obj, $object)) {
				accessforbidden();
			}
			$langs->loadLangs(array('nsdtools@nsdtools', 'products', 'margins'));
			if (GETPOST('token', 'alpha') !== currentToken()) {
				$langs->load('errors');
				setEventMessages($langs->trans('ErrorBadValueForParameter', 'token', 'token'), null, 'errors');
			} else {
				$this->saveLines($obj, $object);
			}
			header('Location: '.$url);
			exit;
		}

		if ($action == 'nsdtools_deletelines') {
			if (!$this->canDeleteLines($obj, $object)) {
				accessforbidden();
			}
			$langs->load('nsdtools@nsdtools');
			if (GETPOST('token', 'alpha') !== currentToken()) {
				$langs->load('errors');
				setEventMessages($langs->trans('ErrorBadValueForParameter', 'token', 'token'), null, 'errors');
			} else {
				$this->deleteLines($obj, $object);
			}
			header('Location: '.$url);
			exit;
		}

		if ($action == 'nsdtools_changeproduct') {
			if (!$this->canChangeProduct($obj, $object)) {
				accessforbidden();
			}
			$langs->load('nsdtools@nsdtools');
			if (GETPOST('token', 'alpha') !== currentToken()) {
				$langs->load('errors');
				setEventMessages($langs->trans('ErrorBadValueForParameter', 'token', 'token'), null, 'errors');
			} else {
				$this->changeLineProduct($object);
			}
			header('Location: '.$url);
			exit;
		}

		// Descriptions masquées : ajout de lignes refusé (le formulaire n'est pas affiché, voir formAddObjectLine())
		if ($this->isDescHidden($obj, $object) && $action == 'addline') {
			$langs->load('nsdtools@nsdtools');
			setEventMessages($langs->trans('NsdtoolsAddLineRefusedDescHidden'), null, 'warnings');
			$action = '';
		}

		// Descriptions masquées : valider, cloner et supprimer refusés (retour à l'affichage normal d'abord)
		if ($this->isDescHidden($obj, $object) && in_array($action, self::$blockedactions)) {
			$langs->load('nsdtools@nsdtools');
			setEventMessages($langs->trans('NsdtoolsActionRefusedDescHidden'), null, 'warnings');
			$action = '';
		}

		// Descriptions masquées pour cet objet : options de la configuration des produits forcées à 0 pour cette page seulement
		if ($this->isDescHidden($obj, $object)) {
			$conf->global->PRODUIT_DESC_IN_FORM = 0;
			$conf->global->PRODUIT_DESC_IN_FORM_ACCORDING_TO_DEVICE = 0;
		}

		return 0;
	}

	/**
	 * Hook appelé sur la fiche après le chargement de l'objet, avant l'affichage de ses lignes (de Dolibarr 19 à 24) : libellés des lignes
	 * enregistrés par le module chargés (commandes et factures fournisseurs), quelles que soient les options de la configuration
	 *
	 * @param	array<string,mixed>	$parameters		Métadonnées du hook (contexte, etc...)
	 * @param	CommonObject		$object			Objet de la fiche
	 * @param	?string				$action			Action en cours
	 * @param	HookManager			$hookmanager	Gestionnaire de hooks
	 * @return	int									0 (le code de Dolibarr continue)
	 */
	public function formConfirm($parameters, &$object, &$action, $hookmanager)
	{
		nsdtoolsLoadLineLabels($this->db, $object);

		return 0;
	}

	/**
	 * Page de connexion : les champs de l'identifiant et du mot de passe restent blancs lorsque le navigateur les remplit (le thème de Dolibarr
	 * les peint en jaune pâle avec :-webkit-autofill)
	 *
	 * @param	array<string,mixed>	$parameters		Métadonnées du hook (contexte, etc...)
	 * @param	CommonObject		$object			Objet (vide sur la page de connexion)
	 * @param	?string				$action			Action en cours
	 * @param	HookManager			$hookmanager	Gestionnaire de hooks
	 * @return	int									0 (le code de Dolibarr continue)
	 */
	public function getLoginPageExtraContent($parameters, &$object, &$action, $hookmanager)
	{
		if (!getDolGlobalInt('NSDTOOLS_LOGIN_WHITE')) {
			return 0;
		}
		// Couleur enregistrée par la configuration sous la forme « R, G, B » (ou en hexadécimal) ; blanc si vide ou invalide
		$white = '#ffffff';
		$saved = trim((string) getDolGlobalString('NSDTOOLS_LOGIN_COLOR'));
		if (preg_match('/^#?([0-9a-fA-F]{6})$/', $saved, $reg)) {
			$white = '#'.strtolower($reg[1]);
		} elseif (preg_match('/^(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})$/', $saved, $reg)) {
			$white = sprintf('#%02x%02x%02x', min(255, (int) $reg[1]), min(255, (int) $reg[2]), min(255, (int) $reg[3]));
		}
		$hookmanager->resPrint .= '<style>
.login_table input:-webkit-autofill, .login_table input:-webkit-autofill:hover, .login_table input:-webkit-autofill:focus,
.login_table input:autofill {
	background-color: '.$white.' !important;
	-webkit-box-shadow: 0 0 0 50px '.$white.' inset !important;
	box-shadow: 0 0 0 50px '.$white.' inset !important;
}
.login_table input#username, .login_table input#password, .login_table input#securitycode { background-color: '.$white.'; }
</style>'."\n";

		return 0;
	}

	/**
	 * Génération d'un PDF : libellés des lignes enregistrés par le module chargés (commandes et factures fournisseurs), pour que les
	 * modèles les impriment à la place du libellé du produit
	 *
	 * @param	array<string,mixed>	$parameters		Métadonnées du hook (contexte, etc...)
	 * @param	CommonObject		$object			Objet du document
	 * @param	?string				$action			Action en cours
	 * @param	HookManager			$hookmanager	Gestionnaire de hooks
	 * @return	int									0 (le code de Dolibarr continue)
	 */
	public function beforePDFCreation($parameters, &$object, &$action, $hookmanager)
	{
		nsdtoolsLoadLineLabels($this->db, $object);

		return 0;
	}

	/**
	 * Formulaire d'ajout d'une ligne de la fiche : non affiché tant que les descriptions sont masquées
	 *
	 * @param	array<string,mixed>	$parameters		Métadonnées du hook (contexte, etc...)
	 * @param	CommonObject		$object			Objet de la fiche
	 * @param	?string				$action			Action en cours
	 * @param	HookManager			$hookmanager	Gestionnaire de hooks
	 * @return	int									1 pour remplacer le formulaire de Dolibarr (rien d'affiché), 0 sinon
	 */
	public function formAddObjectLine($parameters, &$object, &$action, $hookmanager)
	{
		// Application installable (nspwadolibarr) : fonctions de bureau coupées, le module reste actif dans le navigateur normal
		if ($this->nsinfoPwaApp()) {
			return 0;
		}
		$obj = $this->getManagedObject($parameters, $object);
		if (!$obj || !$this->isDescHidden($obj, $object)) {
			return 0;
		}

		return 1;
	}

	/**
	 * Boutons de la fiche : « Masquer les descriptions des lignes » / « Affichage normal », « Enregistrer les lignes » (avec les champs de saisie
	 * des lignes) ; boutons Valider, Cloner et Supprimer désactivés tant que les descriptions sont masquées
	 *
	 * @param	array<string,mixed>	$parameters		Métadonnées du hook (contexte, etc...)
	 * @param	CommonObject		$object			Objet de la fiche
	 * @param	?string				$action			Action en cours
	 * @param	HookManager			$hookmanager	Gestionnaire de hooks
	 * @return	int									0 (les boutons de Dolibarr sont aussi affichés)
	 */
	public function addMoreActionsButtons($parameters, &$object, &$action, $hookmanager)
	{
		// Application installable (nspwadolibarr) : fonctions de bureau coupées, le module reste actif dans le navigateur normal
		if ($this->nsinfoPwaApp()) {
			return 0;
		}
		global $langs;

		$obj = $this->getManagedObject($parameters, $object);
		if (!$obj || ($obj['buttons'] == 'footer' && empty($parameters['nsdtoolsfooter']))) {
			return 0;
		}

		if (empty($object->lines) || $action == 'editline') {
			return 0;
		}

		$langs->loadLangs(array('nsdtools@nsdtools', 'products'));
		$url = $_SERVER['PHP_SELF'].'?id='.((int) $object->id).'&token='.newToken();
		$perm = $this->canModify($obj);

		// Champs des lignes modifiables tous ensemble : champs de saisie dans les colonnes des lignes, enregistrés par un seul bouton
		if ($this->canEditLines($obj, $object)) {
			$inputs = array();
			$fields = $this->getEditFields($obj);
			foreach ($this->getEditLines($object) as $lineid => $line) {
				$values = $this->getLineValues($line);
				foreach ($fields as $code) {
					$inputs[$lineid][self::$editfields[$code]['class']] = $this->getFieldInput($obj, $code, $line, $values[$code], $object);
				}
			}
			if (!empty($inputs)) {
				// Jeton et action aussi dans l'URL : toujours reçus, même si les champs postés dépassent max_input_vars
				$token = newToken();
				print '<form id="nsdtools_linesform" method="POST" action="'.dol_escape_htmltag($_SERVER['PHP_SELF'].'?id='.((int) $object->id).'&action=nsdtools_savelines&token='.urlencode($token)).'" class="hideobject" style="display: none;">';
				print '<input type="hidden" name="token" value="'.dol_escape_htmltag($token).'">';
				print '<input type="hidden" name="action" value="nsdtools_savelines">';
				print '</form>';
				$this->printButton('NSDTOOLS_SAVELINES', 'NsdtoolsSaveLines', '#', true, 'nsdtools_savelines_btn', 'fa-save');
				print '<script>
$(document).ready(function() {
	if (window.nsdtoolsLinesDone) {
		return;		// Déjà fait (hook appelé deux fois)
	}
	window.nsdtoolsLinesDone = true;
	var nsdtoolsinputs = '.json_encode($inputs).';
	var nsdtoolsappend = '.json_encode(array_keys(array_filter(array_column(self::$editfields, 'append', 'class')))).';
	$.each(nsdtoolsinputs, function(lineid, cells) {
		$.each(cells, function(cellclass, html) {
			var cell = $("#row-" + lineid + " td." + cellclass);
			if (cell.length) {
				if (nsdtoolsappend.indexOf(cellclass) >= 0) {
					cell.append(html);
				} else {
					cell.html(html);
				}
				cell.find("input, select").attr("form", "nsdtools_linesform").addClass("nsdtools-input");
			}
		});
	});
	// Seuls les champs modifiés sont envoyés (les autres sont désactivés), pour qu’un document avec beaucoup de lignes ne dépasse pas
	// max_input_vars de PHP (les champs au-delà de la limite, puis le jeton, seraient perdus)
	var nsdtoolsmaxvars = '.((int) ini_get('max_input_vars') > 0 ? (int) ini_get('max_input_vars') : 1000).';
	var nsdtoolstoomany = '.json_encode($langs->transnoentitiesnoconv('NsdtoolsErrorTooManyFields')).';
	var nsdtoolsSubmitLines = function() {
		$(".nsdtools-input").each(function() {
			var changed = false;
			if (this.tagName === "SELECT") {
				$.each(this.options, function() {
					if (this.selected !== this.defaultSelected) {
						changed = true;
					}
				});
			} else {
				changed = (this.value !== this.defaultValue);
			}
			$(this).prop("disabled", !changed);
		});
		// Au-delà de la limite du serveur, les derniers champs seraient perdus sans erreur : rien n’est enregistré, enregistrer en plusieurs fois
		var nb = $(".nsdtools-input:enabled").length;
		if (nb + 2 > nsdtoolsmaxvars) {
			$(".nsdtools-input").prop("disabled", false);
			alert(nsdtoolstoomany.replace("%s", nb).replace("%s", nsdtoolsmaxvars - 2));
			return;
		}
		$("#nsdtools_linesform").submit();
	};
	$(window).on("pageshow", function() {
		$(".nsdtools-input").prop("disabled", false);		// Retour dans l’historique du navigateur : champs de nouveau utilisables
	});
	$("#nsdtools_savelines_btn").on("click", function(e) {
		e.preventDefault();
		nsdtoolsSubmitLines();
	});
	$(document).on("keydown", "input.nsdtools-input", function(e) {
		if (e.key === "Enter") {
			e.preventDefault();
			nsdtoolsSubmitLines();
		}
	});
});
</script>';
			}
		}

		// Lignes supprimables tous ensemble : première colonne avec le numéro et une case à cocher, bouton Supprimer dans son en-tête
		if ($this->canDeleteLines($obj, $object) && $action != 'selectlines') {
			print '<form id="nsdtools_delform" method="POST" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?id='.((int) $object->id).'" class="hideobject" style="display: none;">';
			print '<input type="hidden" name="token" value="'.newToken().'">';
			print '<input type="hidden" name="action" value="nsdtools_deletelines">';
			print '</form>';
			$headhtml = '<input type="checkbox" id="nsdtools_checkall" class="nsdtools-check" title="'.dol_escape_htmltag($langs->trans('NsdtoolsCheckAll')).'">'
				.'<span class="nsdtools-col2"><a href="#" id="nsdtools_dellines_btn" class="nsdtools-dellines" title="'.dol_escape_htmltag($langs->trans('NsdtoolsDeleteLinesTooltip')).'">'.img_picto('', 'delete').'</a></span>';
			print '<script>
$(document).ready(function() {
	var table = $("#tablelines");
	if (!table.length || table.data("nsdtoolsdelinit")) {
		return;		// Pas de tableau de lignes, ou déjà fait (hook appelé deux fois)
	}
	table.data("nsdtoolsdelinit", 1);
	var headhtml = '.json_encode($headhtml).';
	var confirmmsg = '.json_encode(getDolGlobalInt('NSDTOOLS_DELETELINES_NOCONFIRM') ? '' : $langs->transnoentitiesnoconv($obj['recalc'] ? 'NsdtoolsConfirmDeleteLines' : 'NsdtoolsConfirmDeleteLinesNoRecalc')).';
	var nonemsg = '.json_encode($langs->transnoentitiesnoconv('NsdtoolsNoLineSelected')).';
	var hasnum = table.find("tr.liste_titre:first .linecolnum").length > 0;
	var num = 0;
	// Chaque cellule : case à cocher, puis une partie de largeur fixe (corbeille dans l’en-tête, numéro de la ligne dans les lignes), pour que les
	// cases soient alignées et les numéros sous la corbeille
	table.find("> thead > tr, > tbody > tr, > tr").each(function() {
		var tr = $(this);
		var lineid = (tr.attr("id") || "").match(/^row-(\d+)$/);
		var ishead = (tr.is(".liste_titre") && !tr.data("nsdtoolsdone") && !table.data("nsdtoolshead"));
		var check = "";
		if (ishead) {
			table.data("nsdtoolshead", 1);
		} else if (lineid) {
			num++;
			check = "<input type=\"checkbox\" class=\"nsdtools-linecheck nsdtools-check\" name=\"nsdtools_lineids[]\" value=\"" + lineid[1] + "\" form=\"nsdtools_delform\">";
		}
		if (hasnum) {
			var cell = tr.children(".linecolnum:first");
			if (cell.length && ishead) {
				cell.removeClass("center").addClass("nowraponall nsdtools-colnum").html(headhtml);
			} else if (cell.length && lineid) {
				cell.removeClass("center").addClass("nowraponall nsdtools-colnum");
				cell.wrapInner("<span class=\"nsdtools-col2\"></span>").prepend(check);
			}
		} else {
			var tag = tr.children("th").length ? "th" : "td";
			var html = ishead ? headhtml : (lineid ? check + "<span class=\"nsdtools-col2 opacitymedium\">" + num + "</span>" : "");
			tr.prepend("<" + tag + " class=\"nowraponall nsdtools-colnum\">" + html + "</" + tag + ">");
		}
		tr.data("nsdtoolsdone", 1);
	});
	// Corbeille affichée seulement si une ligne est cochée (sa place est gardée pour que les numéros restent alignés dessous)
	var nsdtoolsShowBin = function() {
		var nb = $("input.nsdtools-linecheck:checked").length;
		$("#nsdtools_dellines_btn").css("visibility", nb ? "visible" : "hidden");
		$("#nsdtools_checkall").prop("checked", nb > 0 && nb == $("input.nsdtools-linecheck").length);
	};
	$("#nsdtools_checkall").on("change", function() {
		$("input.nsdtools-linecheck").prop("checked", $(this).prop("checked"));
		nsdtoolsShowBin();
	});
	$(document).on("change", "input.nsdtools-linecheck", nsdtoolsShowBin);
	nsdtoolsShowBin();
	$("#nsdtools_dellines_btn").on("click", function(e) {
		e.preventDefault();
		var nb = $("input.nsdtools-linecheck:checked").length;
		if (!nb) {
			alert(nonemsg);
			return false;
		}
		if (!confirmmsg || confirm(confirmmsg.replace("%s", nb))) {		// Pas de confirmation si elle est désactivée dans la configuration
			$("#nsdtools_delform").submit();
		}
		return false;
	});
});
</script>';
		}

		// Facture fournisseur en brouillon, UNE ligne cochée : liste d'actions (comme les actions de masse des listes) pour remplacer le produit de la ligne, choisie dans une popup
		if ($this->canChangeProduct($obj, $object)) {
			require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
			$formp = new Form($this->db);
			$langs->load('products');
			$selhtml = $formp->select_produits(0, 'nsdtools_prodid', '', 0, 0, 1, 2, '', 0, array(), 0, '1', 0, 'minwidth300', 0, '', null, 1);
			print '<form id="nsdtools_prodform" method="POST" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?id='.((int) $object->id).'" style="display: none;">';
			print '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="action" value="nsdtools_changeproduct"><input type="hidden" name="nsdtools_lineid" id="nsdtools_lineid" value="">';
			print '<div id="nsdtools_prodpopup" title="'.dol_escape_htmltag($langs->trans('NsdtoolsChangeProduct')).'"><p class="opacitymedium">'.dol_escape_htmltag($langs->trans('NsdtoolsChangeProductHelp')).'</p>'.$selhtml.'</div>';
			print '</form>';
			print '<script>
jQuery(function($) {
	var table = $("#tablelines");
	if (!table.length) { return; }
	var bar = $("<div id=\"nsdtools_prodbar\" class=\"nsdtools-prodbar\" style=\"display: none; margin: 4px 0 8px 0;\"></div>");
	var sel = $("<select class=\"flat massaction massactionselect\" id=\"nsdtools_prodaction\"></select>").append($("<option></option>").val("").text("- " + '.json_encode($langs->transnoentitiesnoconv('Action')).' + " -")).append($("<option></option>").val("changeproduct").text('.json_encode($langs->transnoentitiesnoconv('NsdtoolsChangeProduct')).'));
	var btn = $("<input type=\"button\" class=\"button smallpaddingimp reposition\" id=\"nsdtools_prodgo\" disabled>").val('.json_encode($langs->transnoentitiesnoconv('Confirm')).');
	bar.append(sel).append(" ").append(btn);
	table.before(bar);
	// Affiché seulement pour UNE ligne cochée
	var refresh = function() {
		var boxes = $("input.nsdtools-linecheck:checked");
		bar.toggle(boxes.length === 1);
		if (boxes.length !== 1) { sel.val(""); }
		btn.prop("disabled", sel.val() === "");
	};
	$(document).on("change", "input.nsdtools-linecheck, #nsdtools_checkall", refresh);
	sel.on("change", refresh);
	btn.on("click", function() {
		var boxes = $("input.nsdtools-linecheck:checked");
		if (boxes.length !== 1 || sel.val() !== "changeproduct") { return; }
		$("#nsdtools_lineid").val(boxes.first().val());
		$("#nsdtools_prodpopup").dialog({
			modal: true, width: 520, resizable: false,
			buttons: [
				{text: '.json_encode($langs->transnoentitiesnoconv('Modify')).', click: function() { var v = $("#nsdtools_prodpopup [name=nsdtools_prodid]").val(); if (!v || v <= 0) { return; } $("#nsdtools_prodform input[name=nsdtools_prodid]").remove(); $("<input type=\"hidden\" name=\"nsdtools_prodid\">").val(v).appendTo("#nsdtools_prodform"); $("#nsdtools_prodform").submit(); }},
				{text: '.json_encode($langs->transnoentitiesnoconv('Cancel')).', click: function() { $(this).dialog("close"); }}
			]
		});
	});
	refresh();
});
</script>';
		}

		if ($this->isDescHidden($obj, $object)) {
			// Boutons Valider, Cloner et Supprimer de Dolibarr (affichés après ce hook) désactivés
			print '<script>
$(document).ready(function() {
	var nsdtoolsmsg = '.json_encode($langs->transnoentitiesnoconv('NsdtoolsActionRefusedDescHidden')).';
	$(".tabsAction a").filter(function() {
		var href = $(this).attr("href") || "";
		var url = $(this).attr("data-confirm-url") || "";
		return /[?&]action=(validate|valid|clone|delete|ask_deleteinvoice)(&|$)/.test(href) || /[?&]action=(validate|valid|clone|delete|confirm_validate|confirm_valid|confirm_clone|confirm_delete|ask_deleteinvoice|confirm_deleteinvoice)(&|$)/.test(url);
	}).each(function() {
		$(this).off("click").removeClass("butAction butActionDelete butActionConfirm").addClass("butActionRefused classfortooltip")
			.removeAttr("data-confirm-url").attr("href", "#").attr("title", nsdtoolsmsg)
			.on("click", function(e) { e.preventDefault(); e.stopImmediatePropagation(); return false; });
	});
});
</script>';
			$this->printButton('NSDTOOLS_SHOWDESC', 'NsdtoolsShowLinesDesc', $url.'&action=nsdtools_showdesc', $perm, '', 'fa-eye');
		} elseif ($this->isHideDescEnabled($obj) && $this->isDraft($object)) {
			// Bouton sur un objet brouillon, quel que soit l'affichage des descriptions dans la configuration des produits (il active aussi la saisie des lignes)
			$this->printButton('NSDTOOLS_HIDEDESC', 'NsdtoolsHideLinesDesc', $url.'&action=nsdtools_hidedesc', $perm, '', 'fa-edit');
		}

		return 0;
	}

	/**
	 * Fin de page : boutons des fiches sans le hook addMoreActionsButtons (modèles de factures fournisseurs), affichés
	 * ici puis déplacés par javascript dans le bloc des boutons d'action ; formulaire d'ajout d'une ligne masqué tant que les descriptions sont
	 * masquées (le hook formAddObjectLine de cette fiche ne remplace pas le formulaire)
	 *
	 * @param	array<string,mixed>	$parameters		Métadonnées du hook (contexte, etc...)
	 * @param	?CommonObject		$object			Non fourni par printCommonFooter() : objet de la fiche lu dans les globales
	 * @param	?string				$action			Non fourni par printCommonFooter() : action lue dans les globales
	 * @param	HookManager			$hookmanager	Gestionnaire de hooks
	 * @return	int									0 (le pied de page de Dolibarr est aussi affiché)
	 */
	public function printCommonFooter($parameters, &$object, &$action, $hookmanager)
	{
		// Application installable (nspwadolibarr) : fonctions de bureau coupées, le module reste actif dans le navigateur normal
		if ($this->nsinfoPwaApp()) {
			return 0;
		}
		// Pages avec le formulaire standard pour joindre un fichier : zone de dépôt de fichiers en haut de la zone des documents
		print $this->dropzoneScript();

		// Toutes les pages : horloge (module NS INFO) à la place des listes de sélection heure / minute
		if (getDolGlobalInt('NSDTOOLS_TIMECLOCK')) {
			print $this->clockScript();
		}

		// Liste des produits : filtre sur la date de création (période)
		print $this->productDateScript();

		// Listes dont les colonnes peuvent être déplacées par l'utilisateur (option de la liste, ordre enregistré par l'utilisateur)
		print $this->listColumnsScript();

		// Listes : un choix dans un filtre (liste) lance la recherche aussitôt (option NSDTOOLS_LISTSELECT_SEARCH, activée par défaut)
		print $this->listSelectSearchScript();

		// Fiches avec lignes : position de la nouvelle ligne dans la colonne des numéros de ligne
		print $this->addLineRankScript();

		// Fiches avec lignes : liste de choix des produits large et / ou avec plusieurs produits sélectionnés à la fois
		print $this->prodSelectScript();

		// Fiches avec lignes : bouton pour masquer la zone des détails du document (option NSDTOOLS_HIDEZONE)
		print $this->hideZoneScript();

		// Pages avec leurs propres champs de date (fiches, journaux, bilan) : voir plus bas
		$carddates = $this->getCardDates();

		// Listes de Dolibarr : un calendrier de période (module NS INFO) à la place des deux filtres de date « du » et « au »
		if (!$carddates && getDolGlobalInt('NSDTOOLS_LISTRANGE') && (strpos((string) ($parameters['context'] ?? ''), 'list') !== false || strpos((string) basename($_SERVER['PHP_SELF'] ?? ''), 'list') !== false || strpos((string) ($_SERVER['PHP_SELF'] ?? ''), '/accountancy/') !== false)) {
			print $this->listRangeScript();
			return 0;
		}

		// Fiches avec champs de date (salaires, factures clients) : calendrier de période ou d'un jour à la place des champs jour / mois / année
		if ($carddates) {
			// Pas de return : les boutons de la fiche (factures) sont gérés plus bas
			print $this->listRangeScript(true, $carddates);
		}

		$card = (isset($GLOBALS['object']) && is_object($GLOBALS['object'])) ? $GLOBALS['object'] : null;
		$cardaction = isset($GLOBALS['action']) ? (string) $GLOBALS['action'] : '';
		$obj = $this->getManagedObject($parameters, $card);
		if (!$obj || $obj['buttons'] != 'footer') {
			return 0;
		}

		$parameters['nsdtoolsfooter'] = 1;
		ob_start();
		$this->addMoreActionsButtons($parameters, $card, $cardaction, $hookmanager);
		$html = ob_get_clean();
		if ($this->isDescHidden($obj, $card)) {
			// Formulaire d'ajout d'une ligne : lignes depuis le titre du formulaire jusqu'à la fin du tableau des lignes
			$html .= '<script>
$(document).ready(function() {
	var nsdtoolsadd = $("#tablelines tr.liste_titre_add_").first();
	if (!nsdtoolsadd.length) {
		nsdtoolsadd = $("#tablelines tr.liste_titre_create").first();
	}
	nsdtoolsadd.nextAll().addBack().hide();
});
</script>';
		}
		if ($html === '') {
			return 0;
		}

		print '<div id="nsdtools_footerbuttons" class="hideobject" style="display: none;">'.$html.'</div>';
		print '<script>
$(document).ready(function() {
	var nsdtoolsbuttons = $("#nsdtools_footerbuttons");
	var nsdtoolstabs = $("div.tabsAction").first();
	if (nsdtoolstabs.length) {
		nsdtoolstabs.prepend(nsdtoolsbuttons.children());
	}
	nsdtoolsbuttons.remove();
});
</script>';

		return 0;
	}

	/**
	 * Listes de Dolibarr : choisir une valeur dans une liste de la ligne des filtres lance la recherche aussitôt (comme le bouton de recherche,
	 * donc la page revient à la première page). Pas pour les listes multiples (plusieurs choix), ni pour les parties d'une date
	 * (jour, mois, année, heure, minute : le calendrier de période ou la date n'est pas encore complet). Option NSDTOOLS_LISTSELECT_SEARCH.
	 *
	 * @return	string	HTML (script), vide si l'option est désactivée
	 */
	protected function listSelectSearchScript()
	{
		if (!getDolGlobalInt('NSDTOOLS_LISTSELECT_SEARCH', 1) || empty($GLOBALS['user']->id)) {
			return '';
		}

		return '<script>
jQuery(function() {
	if (!jQuery("tr.liste_titre_filter").length) { return; }
	var busy = false;
	jQuery(document).on("change", "tr.liste_titre_filter select", function() {
		var sel = this, form = sel.form || jQuery(sel).closest("form")[0];
		if (busy || !form || sel.multiple || sel.disabled || !jQuery(sel).closest("table.liste").length) { return; }
		var name = sel.name || "";
		if (name === "" || /(day|month|year|hour|min|sec)$/i.test(name) || /^(massaction|toselect|limit|page|sortfield|sortorder)/.test(name)) { return; }
		busy = true;
		if (!form.querySelector("input[name=button_search]")) {
			var hid = document.createElement("input");
			hid.type = "hidden"; hid.name = "button_search"; hid.value = "1";
			form.appendChild(hid);
		}
		form.submit();
	});
});
</script>';
	}

	/**
	 * Fiches de documents avec lignes (propales, commandes, factures, clients et fournisseurs) : dans la ligne d'ajout d'un produit, la colonne
	 * des numéros de ligne reçoit un champ « position » (paramètre rank des fiches standard : la nouvelle ligne prend cette
	 * place et Dolibarr décale les lignes suivantes d'une position). Vide = à la fin, comme avant. Option NSDTOOLS_ADDLINE_RANK.
	 *
	 * @return	string	HTML (script), vide si l'option est désactivée ou si la page n'est pas une de ces fiches
	 */
	protected function addLineRankScript()
	{
		global $langs;

		if (!getDolGlobalInt('NSDTOOLS_ADDLINE_RANK') || getDolGlobalString('MAIN_ADD_LINE_AT_POSITION')) {
			return '';
		}
		$self = str_replace('\\', '/', (string) ($_SERVER['PHP_SELF'] ?? ''));
		$found = false;
		foreach (array('/comm/propal/card.php', '/commande/card.php', '/compta/facture/card.php', '/supplier_proposal/card.php', '/fourn/commande/card.php', '/fourn/facture/card.php') as $file) {
			if (substr($self, -strlen($file)) == $file) {
				$found = true;
			}
		}
		if (!$found) {
			return '';
		}
		$langs->load('nsdtools@nsdtools');

		return '<script>
jQuery(function() { setTimeout(function() {	/* après le script de la colonne des cases (il ajoute une colonne nsdtools-colnum quand les numéros ne sont pas affichés) */
	var row = jQuery("#tablelines tr.liste_titre_create, #tablelines tr.liste_titre_add_").filter(function() { return jQuery(this).find("#idprod, #dp_desc, #product_desc, [name=addline]").length > 0; }).first();
	if (!row.length || row.find("input[name=rank]").length) { return; }
	var cell = row.children("td.linecolnum, td.nsdtools-colnum").first();
	if (!cell.length) { return; }	/* colonne des numéros désactivée dans la configuration de Dolibarr */
	var count = jQuery("#tablelines tr.drag.drop[id^=row-]").length;
	var input = jQuery("<input type=\"number\" name=\"rank\" min=\"1\" step=\"1\" class=\"nsdtools-addrank\">").attr("placeholder", count ? count + 1 : "").attr("title", "'.dol_escape_js($langs->transnoentitiesnoconv('NsdtoolsAddLineRankTitle')).'");
	input.css({width: "3.6em", maxWidth: "100%", textAlign: "center", padding: "2px"});
	cell.append(input);
}, 0); });
</script>';
	}

	/**
	 * Fiches de documents avec lignes : liste de choix des produits (select2 de la ligne « Ajouter une ligne ») pouvant être large (options NSDTOOLS_PRODSEL_WIDE : la
	 * partie déroulante s'étend sur la largeur de la fenêtre centrale) et / ou avec une case à cocher sur chaque produit pour en ajouter plusieurs à la fois
	 * (option NSDTOOLS_PRODSEL_MULTI : le formulaire standard de la ligne est envoyé une fois par produit, puis la page est rechargée).
	 * Le libellé complet (option NSDTOOLS_PRODSEL_FULL) est traité dans doActions().
	 *
	 * @return	string	HTML (style et script), vide si les options sont désactivées ou si la page n'est pas une de ces fiches
	 */
	protected function prodSelectScript()
	{
		global $langs;

		$wide = getDolGlobalInt('NSDTOOLS_PRODSEL_WIDE') ? 1 : 0;
		$multi = getDolGlobalInt('NSDTOOLS_PRODSEL_MULTI') ? 1 : 0;
		if (!$wide && !$multi) {
			return '';
		}
		$self = str_replace('\\', '/', (string) ($_SERVER['PHP_SELF'] ?? ''));
		$found = false;
		foreach (array('/comm/propal/card.php', '/commande/card.php', '/compta/facture/card.php', '/supplier_proposal/card.php', '/fourn/commande/card.php', '/fourn/facture/card.php') as $file) {
			if (substr($self, -strlen($file)) == $file) {
				$found = true;
			}
		}
		if (!$found) {
			return '';
		}
		$langs->load('nsdtools@nsdtools');
		$cfg = array('wide' => $wide, 'multi' => $multi, 't' => array(
			'add' => $langs->transnoentitiesnoconv('NsdtoolsProdSelAdd'),
			'clear' => $langs->transnoentitiesnoconv('NsdtoolsProdSelClear'),
			'adding' => $langs->transnoentitiesnoconv('NsdtoolsProdSelAdding'),
		));
		$nonce = getNonce();
		$css = <<<'CSS'
.nsdtools-psel { margin: 0 8px 0 0; vertical-align: middle; cursor: pointer; }
.nsdtools-pbar { position: sticky; bottom: 0; display: flex; align-items: center; gap: 14px; padding: 8px 10px; background: #fff; border-top: 1px solid #ccc; }
.nsdtools-pbar .nsdtools-pclear { font-size: 90%; }
.nsdtools-pbar .nsdtools-padd[disabled] { opacity: .5; cursor: default; }
CSS;
		$js = <<<'JS'
jQuery(function () {
	var C = window.nsdtoolsPsel, sel = jQuery("select[name=idprod], select[name=idprodfournprice]").first();
	if (!sel.length) { return; }
	var field = sel.attr("name"), picked = {}, busy = false;
	// Large : la partie déroulante commence à gauche du champ et va jusqu’à la colonne du bouton « Ajouter » de la ligne (sinon jusqu’au bord droit de la page centrale)
	function widen(drop) {
		var box = sel.next(".select2-container")[0];
		if (!box) { return; }
		var fb = box.getBoundingClientRect(), btn = document.querySelector("input[name=addline], #addline"), cell = btn ? (btn.closest("td") || btn) : null, right;
		if (cell && cell.getBoundingClientRect().left > fb.left + 200) { right = cell.getBoundingClientRect().left - 8; }
		else { var rt = document.getElementById("id-right"); right = rt ? rt.getBoundingClientRect().right - 12 : window.innerWidth - 12; }
		var w = Math.max(Math.floor(fb.width), Math.floor(right - fb.left));
		drop.css({width: w + "px", minWidth: w + "px", marginLeft: "0px"});
		drop.css("margin-left", Math.round(fb.left - drop[0].getBoundingClientRect().left) + "px");
	}
	function count() { return Object.keys(picked).length; }
	function bar(drop) {
		var b = drop.find(".nsdtools-pbar");
		if (!b.length) {
			b = jQuery("<div class=\"nsdtools-pbar\"><button type=\"button\" class=\"button smallpaddingimp nsdtools-padd\"></button><a href=\"#\" class=\"nsdtools-pclear\"></a></div>");
			b.find(".nsdtools-pclear").text(C.t.clear);
			drop.append(b);
			b.on("mousedown mouseup", function (e) { e.stopPropagation(); });
			b.find(".nsdtools-pclear").on("click", function (e) { e.preventDefault(); picked = {}; drop.find(".nsdtools-psel").prop("checked", false); bar(drop); });
			b.find(".nsdtools-padd").on("click", function (e) { e.preventDefault(); if (!busy && count()) { addAll(Object.keys(picked)); } });
		}
		var n = count();
		b.find(".nsdtools-padd").text(C.t.add.replace("%s", n)).prop("disabled", n === 0);
		b.find(".nsdtools-pclear").toggle(n > 0);
	}
	// Cases à cocher devant les produits (la valeur de l’option est la fin de l’id de la ligne de la liste)
	function mark(drop) {
		drop.find(".select2-results__options > li.select2-results__option").each(function () {
			var li = jQuery(this), m = /-([^-]+)$/.exec(this.id || "");
			if (li.children(".nsdtools-psel").length || !m || !/^[1-9]\d*$/.test(m[1])) { return; }
			var cb = jQuery("<input type=\"checkbox\" class=\"nsdtools-psel\">").prop("checked", !!picked[m[1]]);
			cb.on("mousedown mouseup click", function (e) { e.stopPropagation(); });
			cb.on("change", function () { if (this.checked) { picked[m[1]] = 1; } else { delete picked[m[1]]; } bar(drop); });
			li.prepend(cb);
		});
	}
	// Le formulaire standard de la ligne est envoyé une fois par produit (quantité 1, prix du produit), puis la fiche est rechargée
	function addAll(ids) {
		var form = sel.closest("form"), tok = form.find("input[name=token]").val(), url = form.attr("action") || window.location.href, i = 0, total = ids.length;
		busy = true;
		function next() {
			if (i >= total) { window.location.href = window.location.pathname + window.location.search; return; }
			jQuery(".nsdtools-padd").text(C.t.adding.replace("%s", i + 1).replace("%s", total)).prop("disabled", true);
			var fd = new FormData(form[0]);
			fd.set(field, ids[i]); fd.set("qty", "1"); fd.set("price_ht", ""); fd.set("price_ttc", ""); fd.set("product_desc", ""); fd.set("dp_desc", ""); fd.set("prod_entry_mode", "predef"); fd.set("action", "addline"); fd.set("token", tok);
			fetch(url, {method: "POST", body: fd, credentials: "same-origin"}).then(function (r) { return r.text(); }).then(function (html) {
				var m = /name="token"\s+value="([a-zA-Z0-9]+)"/.exec(html) || /name="token"[^>]*value="([a-zA-Z0-9]+)"/.exec(html);
				if (m) { tok = m[1]; }
				i++; next();
			}).catch(function () { busy = false; window.location.reload(); });
		}
		next();
	}
	sel.on("select2:open", function () {
		setTimeout(function () {
			var drop = jQuery(".select2-container--open .select2-dropdown").last();
			if (!drop.length) { return; }
			if (C.wide) { widen(drop); }
			if (C.multi) {
				mark(drop); bar(drop);
				var res = drop.find(".select2-results")[0];
				if (res && window.MutationObserver) { new MutationObserver(function () { mark(drop); }).observe(res, {childList: true, subtree: true}); }
			}
		}, 0);
	});
});
JS;

		return '<style nonce="'.$nonce.'">'.$css.'</style><script nonce="'.$nonce.'">window.nsdtoolsPsel='.json_encode($cfg).';'.$js.'</script>';
	}

	/**
	 * Fiches de documents avec lignes : avec l'option NSDTOOLS_HIDEZONE, un bouton au-dessus de la zone des détails (à gauche : conditions, dates, étiquettes... ; à droite :
	 * montants et marges) la masque entièrement, ou l'affiche à nouveau, pour que les lignes remontent ; le choix de chaque utilisateur est enregistré dans les paramètres de l'utilisateur
	 * (ajax/hidezone.php).
	 *
	 * @return	string	HTML (style et script), vide si l'option est désactivée ou si la page n'est pas une de ces fiches
	 */
	protected function hideZoneScript()
	{
		global $langs, $user;

		if (!getDolGlobalInt('NSDTOOLS_HIDEZONE') || empty($user->id)) {
			return '';
		}
		$self = str_replace('\\', '/', (string) ($_SERVER['PHP_SELF'] ?? ''));
		$found = false;
		foreach (array('/comm/propal/card.php', '/commande/card.php', '/compta/facture/card.php', '/supplier_proposal/card.php', '/fourn/commande/card.php', '/fourn/facture/card.php') as $file) {
			if (substr($self, -strlen($file)) == $file) {
				$found = true;
			}
		}
		if (!$found) {
			return '';
		}
		$langs->load('nsdtools@nsdtools');
		dol_include_once('/nsdtools/framework/lib/nsinfo.lib.php');
		$cfg = array(
			'hidden' => empty($user->conf->NSDTOOLS_HIDEZONE) ? 0 : 1,
			'url' => dol_buildpath('/nsdtools/ajax/hidezone.php', 1),
			'tok' => newToken(),
			't' => array('hide' => $langs->transnoentitiesnoconv('NsdtoolsZoneHide'), 'show' => $langs->transnoentitiesnoconv('NsdtoolsZoneShow')),
			'iconHide' => function_exists('nsdtoolsfw_nsinfoFaIcon') ? nsdtoolsfw_nsinfoFaIcon('angles-up', '#5A2D82') : '',
			'iconShow' => function_exists('nsdtoolsfw_nsinfoFaIcon') ? nsdtoolsfw_nsinfoFaIcon('angles-down', '#5A2D82') : '',
		);
		$nonce = getNonce();
		$css = <<<'CSS'
.nsdtools-zonebar { text-align: right; margin: 2px 0 4px; }
.nsdtools-zonebtn { display: inline-block; padding: 3px 10px; border-radius: 999px; background: rgba(90, 45, 130, .08); color: #5A2D82; text-decoration: none; font-size: 90%; cursor: pointer; }
.nsdtools-zonebtn:hover { background: rgba(90, 45, 130, .16); }
.nsdtools-zonebtn i { margin-right: 6px; }
CSS;
		$js = <<<'JS'
jQuery(function () {
	var C = window.nsdtoolsZone, zone = null;
	jQuery("#id-right div.fichecenter").each(function () {
		if (!zone && jQuery(this).children("div.fichehalfleft").length && jQuery(this).find("table.tableforfield").length) { zone = jQuery(this); }
	});
	if (!zone) { return; }
	var bar = jQuery("<div class=\"nsdtools-zonebar\"><a href=\"#\" class=\"nsdtools-zonebtn\"></a></div>"), btn = bar.children("a"), hidden = C.hidden;
	zone.before(bar);
	function apply() {
		zone.toggle(!hidden);
		btn.html((hidden ? C.iconShow : C.iconHide) + jQuery("<span>").text(hidden ? C.t.show : C.t.hide).html());
	}
	btn.on("click", function (e) {
		e.preventDefault();
		hidden = hidden ? 0 : 1; apply();
		var x = new XMLHttpRequest(); x.open("POST", C.url); x.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
		x.send("token=" + encodeURIComponent(C.tok) + "&hidden=" + hidden);
	});
	apply();
});
JS;

		return '<style nonce="'.$nonce.'">'.$css.'</style><script nonce="'.$nonce.'">window.nsdtoolsZone='.json_encode($cfg).';'.$js.'</script>';
	}

	/**
	 * Picto au bout du titre d'une liste à colonnage (après le nombre de lignes) : un clic désactive le colonnage de cette liste pour l'utilisateur connecté,
	 * un autre clic le réactive (paramètre NSDTOOLS_COLOFF_<KEY>, enregistré par ajax/listcolumns.php), puis la page est rechargée
	 *
	 * @param	string	$key	Clé de la liste
	 * @param	bool	$off	Colonnage désactivé par l'utilisateur
	 * @return	string			Style et script
	 */
	protected function listColumnsToggleScript($key, $off)
	{
		global $langs;

		dol_include_once('/nsdtools/framework/lib/nsinfo.lib.php');
		$icon = function_exists('nsdtoolsfw_nsinfoFaIcon') ? nsdtoolsfw_nsinfoFaIcon('table-columns', '#3879B2') : '<span class="fa fa-columns"></span>';
		$cfg = array('key' => $key, 'off' => $off ? 1 : 0, 'icon' => $icon, 'url' => dol_buildpath('/nsdtools/ajax/listcolumns.php', 1), 'token' => newToken(), 'title' => dol_escape_htmltag($langs->transnoentities($off ? 'NsdtoolsColumnsOffTitle' : 'NsdtoolsColumnsOnTitle')));

		return '<style>
.nsdtools-coloff { display: inline-block; margin-left: 8px; font-size: 0.85em; opacity: 0.6; position: relative; vertical-align: middle; }
.nsdtools-coloff:hover { opacity: 1; }
.nsdtools-coloff.nsdtools-coloff-off { opacity: 0.45; }
.nsdtools-coloff.nsdtools-coloff-off::after { content: ""; position: absolute; left: -2px; right: -2px; top: 50%; height: 2px; margin-top: -1px; background: #1f3a6b; transform: rotate(-35deg); pointer-events: none; }	/* barré : colonnage désactivé pour cette liste */
</style>
<script>
jQuery(function() {
	var c = '.json_encode($cfg).', t = jQuery("table.table-fiche-title .titre").first();
	if (!t.length || jQuery(".nsdtools-coloff").length) { return; }
	var a = jQuery("<a href=\"#\" class=\"nsdtools-coloff" + (c.off ? " nsdtools-coloff-off" : "") + "\" title=\"" + c.title + "\"></a>").append(c.icon);
	/* juste après le nombre de lignes de la liste (avant les badges ajoutés par d’autres modules, « Export »…) */
	var n = t.children(".totalnboflines").first();
	if (n.length) { n.after(a); } else { t.append(a); }
	a.on("click", function(ev) {
		ev.preventDefault();
		jQuery.post(c.url, {token: c.token, key: c.key, off: c.off ? "0" : "1"}).always(function() { window.location.reload(); });
	});
});
</script>';
	}

	/**
	 * Script des listes dont l'option NSDTOOLS_LISTCOLS_<KEY> est activée (voir nsdtoolsLists()) : les titres des colonnes sont
	 * déplacés à la souris ou au doigt (appui, glisser, relâcher) ; les cellules de toutes les lignes suivent ; l'ordre est enregistré pour l'utilisateur
	 * connecté (ajax/listcolumns.php, paramètre NSDTOOLS_COLS_<KEY>) et appliqué à chaque affichage de la liste. Les colonnes des
	 * actions (recherche / sélection) restent à leur place.
	 *
	 * @return	string	HTML (script), vide si la page n'est pas une des listes ou si son option est désactivée
	 */
	protected function listColumnsScript()
	{
		global $user, $langs;

		dol_include_once('/nsdtools/lib/nsdtools.lib.php');
		$langs->load('nsdtools@nsdtools');
		$self = str_replace('\\', '/', (string) ($_SERVER['PHP_SELF'] ?? ''));
		$key = '';
		foreach (nsdtoolsLists(false) as $listkey => $list) {
			if (substr($self, -strlen($list['file'])) == $list['file'] && getDolGlobalInt('NSDTOOLS_LISTCOLS_'.$listkey)) {
				$key = $listkey;
			}
		}
		// Listes des modules complémentaires (dossier custom) : clé construite à partir du chemin, pas de parcours des modules à chaque page
		if ($key === '' && ($pos = strpos($self, '/custom/')) !== false && preg_match('/(^|_|\/|[a-z])list(all|mod|copie|modcopie|fiche|om)?\.php$/i', $self)) {
			$customkey = nsdtoolsCustomListKey(substr($self, $pos + 7));
			if (nsdtoolsCustomListEnabled($customkey)) {
				$key = $customkey;
			}
		}
		// Onglets des modules complémentaires qui sont des listes standard de Dolibarr (ex. core/tab/tab_module.php) : seul le fichier de la page est lu
		if ($key === '' && ($pos = strpos($self, '/custom/')) !== false && preg_match('#(^|/)(tabs?/[a-z0-9_]+|[a-z0-9_]*tab[a-z0-9_]*)\.php$#i', $self) && !empty($_SERVER['SCRIPT_FILENAME']) && nsdtoolsIsCustomListTab((string) $_SERVER['SCRIPT_FILENAME'])) {
			$customkey = nsdtoolsCustomListKey(substr($self, $pos + 7));
			if (nsdtoolsCustomListEnabled($customkey)) {
				$key = $customkey;
			}
		}
		if ($key === '' || empty($user->id)) {
			return '';
		}
		// Picto au bout du titre de la liste : chaque utilisateur désactive ou réactive le colonnage de cette liste pour lui (paramètre NSDTOOLS_COLOFF_<KEY>)
		$off = !empty($user->conf->{'NSDTOOLS_COLOFF_'.$key});
		$toggle = $this->listColumnsToggleScript($key, $off);
		if ($off) {
			return $toggle;
		}
		$saved = json_decode((string) ($user->conf->{'NSDTOOLS_COLS_'.$key} ?? ''), true);
		$savedw = json_decode((string) ($user->conf->{'NSDTOOLS_COLW_'.$key} ?? ''), true);
		$savedpin = json_decode((string) ($user->conf->{'NSDTOOLS_COLF_'.$key} ?? ''), true);
		// Ajustement à la largeur de la page centrale : choix de l'utilisateur pour cette liste (picto de la liste), sinon option NSDTOOLS_LISTCOLS_NOFIT
		$savednofit = (string) ($user->conf->{'NSDTOOLS_COLNF_'.$key} ?? '');
		$nofit = ($savednofit === '1' || ($savednofit !== '2' && getDolGlobalInt('NSDTOOLS_LISTCOLS_NOFIT'))) ? 1 : 0;	// « 1 » non ajustée, « 2 » ajustée (« 0 » serait effacé par Dolibarr)
		// Mode téléphone des listes : choix de l'utilisateur pour toutes ses listes (picto au bout du titre de la liste, « 1 » activé, « 2 » désactivé), sinon option NSDTOOLS_LISTCOLS_PHONE
		$savedphone = (string) ($user->conf->NSDTOOLS_COLPHONE ?? '');
		$phone = ($savedphone === '1' || ($savedphone !== '2' && getDolGlobalInt('NSDTOOLS_LISTCOLS_PHONE'))) ? 1 : 0;
		$phoneicon = function_exists('nsdtoolsfw_nsinfoFaIcon') ? nsdtoolsfw_nsinfoFaIcon('mobile-screen-button') : '<span class="fa fa-mobile-alt"></span>';
		// Poignée des titres : picto grip-vertical de Font Awesome 7 (socle NSINFO), sinon les six petits carrés du CSS
		dol_include_once('/nsdtools/framework/lib/nsinfo.lib.php');
		$grip = function_exists('nsdtoolsfw_nsinfoFaIcon') ? nsdtoolsfw_nsinfoFaIcon('grip-vertical') : '';
		// Picto du choix « ajuster à la largeur de la page » (Font Awesome 7 du socle NSINFO, sinon Font Awesome de Dolibarr)
		$fiticon = function_exists('nsdtoolsfw_nsinfoFaIcon') ? nsdtoolsfw_nsinfoFaIcon('arrows-left-right-to-line') : '<span class="fa fa-arrows-alt-h"></span>';
		$cfg = array('grip' => $grip, 'key' => $key, 'order' => is_array($saved) ? $saved : array(), 'selleft' => getDolGlobalInt('NSDTOOLS_LISTCOLS_SELLEFT') ? 1 : 0, 'autofit' => (getDolGlobalInt('NSDTOOLS_LISTCOLS_RESIZE') && getDolGlobalInt('NSDTOOLS_LISTCOLS_AUTOFIT')) ? 1 : 0, 'pin' => getDolGlobalInt('NSDTOOLS_LISTCOLS_PIN') ? 1 : 0, 'pinned' => is_array($savedpin) ? array_values($savedpin) : array(), 'hide' => getDolGlobalInt('NSDTOOLS_LISTCOLS_HIDE', 1) ? 1 : 0, 'hidetitle' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnHide')), 'pintitle' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnPin')), 'unpintitle' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnUnpin')), 'resize' => getDolGlobalInt('NSDTOOLS_LISTCOLS_RESIZE') ? 1 : 0, 'widths' => (is_array($savedw) && $savedw) ? $savedw : new stdClass(), 'resizetitle' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnResize')), 'url' => dol_buildpath('/nsdtools/ajax/listcolumns.php', 1), 'token' => newToken(), 'title' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnGrip')), 'reset' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnReset')), 'nofit' => $nofit, 'nofitsaved' => $savednofit, 'fiticon' => $fiticon, 'fittitleon' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnFitOn')), 'fittitleoff' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnFitOff')), 'phone' => $phone, 'phoneicon' => $phoneicon, 'phonetitle' => dol_escape_htmltag($langs->transnoentities($phone ? 'NsdtoolsColumnPhoneOn' : 'NsdtoolsColumnPhoneOff')));

		return '<style>
.nsdtools-colgrip { display: inline-grid; grid-template-columns: repeat(2, 4px); gap: 2px; margin-right: 6px; padding: 3px 2px; vertical-align: middle; cursor: grab; touch-action: none; opacity: 0.55; }
.nsdtools-colgrip:not(.nsdtools-colgrip-fa) i { display: block; width: 4px; height: 4px; border-radius: 1px; background: #1f3a6b; }
.nsdtools-colgrip.nsdtools-colgrip-fa { display: inline-block; margin-right: 6px; padding: 2px; font-size: 14px; line-height: 1; color: #1f3a6b; }
.nsdtools-colgrip:hover { opacity: 1; }
.nsdtools-colbtns { display: inline-flex; align-items: center; gap: 0; white-space: nowrap; vertical-align: middle; }	/* picto calé dans la colonne de la croix et de la case à cocher */
.nsdtools-colbtns > a { display: inline-flex; align-items: center; line-height: 1; }
.nsdtools-colfit { color: #1f3a6b; opacity: 0.45; font-size: 13px; margin-right: 4px; }
.nsdtools-colfit.nsdtools-colfit-on { color: #3879B2; opacity: 1; }
.nsdtools-colfit:not(.nsdtools-colfit-on) { position: relative; }
.nsdtools-colfit:not(.nsdtools-colfit-on)::after { content: ""; position: absolute; left: -1px; right: -1px; top: 50%; height: 2px; margin-top: -1px; background: currentColor; transform: rotate(-35deg); pointer-events: none; }	/* barré : liste non ajustée à la largeur de la page */
.nsdtools-colfit:hover { opacity: 1; }
.nsdtools-colphone { display: inline-block; margin-left: 8px; font-size: 0.85em; color: #1f3a6b; opacity: 0.45; position: relative; vertical-align: middle; }
.nsdtools-colphone.nsdtools-colphone-on { color: #3879B2; opacity: 1; }
.nsdtools-colphone:hover { opacity: 1; }
.nsdtools-colphone:not(.nsdtools-colphone-on)::after { content: ""; position: absolute; left: -2px; right: -2px; top: 50%; height: 2px; margin-top: -1px; background: currentColor; transform: rotate(-35deg); pointer-events: none; }	/* barré : mode téléphone désactivé */
.nsdtools-colctl { display: inline-flex; flex-direction: column; align-items: center; margin-right: 6px; vertical-align: middle; }
.nsdtools-colctl .nsdtools-colgrip { margin-right: 0; }
.nsdtools-colpin { display: block; line-height: 1; margin-top: 2px; font-size: 11px; color: #1f3a6b; opacity: 0.45; cursor: pointer; transform: rotate(45deg); }
.nsdtools-colpin:hover { opacity: 1; }
/* Le champ de recherche d’une colonne (liste déroulante) ne dépasse jamais la largeur de sa colonne, quelle que soit la largeur donnée par la page : le tableau ne grandit pas avec lui. Le texte des choix peut être plus large (liste ouverte). */
table.nsdtools-colstable tr.liste_titre_filter > td select, table.nsdtools-colstable tr.liste_titre_filter > th select, table.nsdtools-colstable tr.liste_titre_filter .select2-container { box-sizing: border-box; width: 100% !important; min-width: 0 !important; max-width: 100% !important; }
table.nsdtools-colstable tr.liste_titre_filter .select2-container .select2-selection__rendered { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.nsdtools-colhide { display: block; line-height: 1; margin-bottom: 2px; font-size: 11px; color: #1f3a6b; opacity: 0.45; cursor: pointer; }
.nsdtools-colhide:hover { opacity: 1; color: #C0392B; }
@media (pointer: coarse) { .nsdtools-colhide { font-size: 15px; padding: 3px; } }
.nsdtools-colpin.nsdtools-colpinned { opacity: 1; color: #3879B2; transform: rotate(0deg); }
@media (pointer: coarse) { .nsdtools-colpin { font-size: 15px; padding: 3px; } }
.nsdtools-colfix { position: sticky !important; z-index: 12 !important; }
tr.liste_titre > .nsdtools-colfix, tr.liste_titre_filter > .nsdtools-colfix { z-index: 17 !important; }
table.nsdtools-selleft tr.liste_titre > .maxwidthsearch, table.nsdtools-selleft tr.liste_titre_filter > .maxwidthsearch { z-index: 30 !important; }	/* au-dessus des cellules grises des autres colonnes fixes : la liste des champs reste au premier plan */
table.nsdtools-selleft .maxwidthsearch .dropdown dd ul { right: auto !important; left: 0 !important; }	/* la liste des champs de la colonne étroite à gauche s’ouvre vers la droite */
table.nsdtools-scrolled .nsdtools-colfixfirst::before { content: ""; position: absolute; left: -1px; top: 0; bottom: 0; width: 1px; background: #d7d7d7; pointer-events: none; }	/* la bordure gauche du tableau s’éloigne avec la liste : la première colonne fixe la porte, seulement une fois la liste défilée (sinon elle doublerait la bordure du tableau) */
.nsdtools-colfix { box-shadow: inset -1px 0 0 rgba(0, 0, 0, 0.13) !important; }	/* le trait au bord droit de chaque colonne fixe : les bordures des cellules ne sont pas gardées par les cellules qui collent quand la liste défile */
tr.liste_titre > .nsdtools-colfix, tr.liste_titre_filter > .nsdtools-colfix { box-shadow: inset -1px 0 0 rgba(0, 0, 0, 0.13), 0 2px 3px rgba(0, 0, 0, 0.08) !important; }
.nsdtools-colfixlast, tr.liste_titre > .nsdtools-colfixlast, tr.liste_titre_filter > .nsdtools-colfixlast { box-shadow: inset -1px 0 0 rgba(0, 0, 0, 0.13), 2px 0 3px rgba(0, 0, 0, 0.15), 0 2px 3px rgba(0, 0, 0, 0.08) !important; }
table.nsdtools-measure td { white-space: nowrap !important; }
/* Colonnes de largeur fixe : le contenu d’une cellule ne déborde jamais sur la colonne suivante (il se termine par des points de suspension) ; les lignes de titres et de filtres ne sont pas concernées (listes de choix) */
table.nsdtools-fixedcols > tbody > tr:not(.liste_titre):not(.liste_titre_filter) > td:not(.maxwidthsearch) { overflow: hidden; text-overflow: ellipsis; }
/* Une liste de choix (filtre d’un titre) s’ouvre au-delà du bord du cadre de la liste : le cadre ne la coupe pas pendant qu’elle est ouverte */
div[class*=div-table-responsive]:has(.select2-container--open), div[class*=div-table-responsive]:has(.select2-container--open) .nsdtools-noscrollx { overflow: visible !important; }
.nsdtools-colresize { position: absolute; top: 0; right: -4px; bottom: 0; width: 9px; z-index: 5; cursor: col-resize; touch-action: none; }
.nsdtools-colresize:hover, .nsdtools-colresizing .nsdtools-colresize { background: linear-gradient(to right, transparent 3px, #3879B2 3px, #3879B2 6px, transparent 6px); }
@media (pointer: coarse) { .nsdtools-colresize { width: 18px; right: -9px; } }
.nsdtools-colresizing, .nsdtools-colresizing * { user-select: none; -webkit-user-select: none; cursor: col-resize !important; }
.nsdtools-colreset { display: inline-block; margin: 0 4px; padding: 2px 5px; border-radius: 6px; color: #1f3a6b; cursor: pointer; opacity: 0.6; }
.nsdtools-colreset:hover { opacity: 1; background: rgba(127, 127, 127, 0.15); }
@media (pointer: coarse) { .nsdtools-colgrip:not(.nsdtools-colgrip-fa) { gap: 3px; padding: 8px 6px; grid-template-columns: repeat(2, 5px); } .nsdtools-colgrip:not(.nsdtools-colgrip-fa) i { width: 5px; height: 5px; } .nsdtools-colgrip.nsdtools-colgrip-fa { font-size: 18px; padding: 6px; } }
.nsdtools-coldragging, .nsdtools-coldragging * { user-select: none; -webkit-user-select: none; cursor: grabbing !important; }
.nsdtools-colsrc { opacity: 0.45; }
.nsdtools-coltarget-before { box-shadow: inset 3px 0 0 #3879B2; }
.nsdtools-coltarget-after { box-shadow: inset -3px 0 0 #3879B2; }
.nsdtools-colghost { position: fixed; z-index: 3000; pointer-events: none; padding: 4px 12px; border-radius: 8px; background: #3879B2; color: #fff; box-shadow: 0 6px 18px rgba(15, 23, 42, 0.3); font-size: 0.9em; }
</style>
<script>
jQuery(function() {
	var cfg = '.json_encode($cfg).';
	/* Mode téléphone des listes (écran de moins de 768 px) : liste jamais ajustée à la largeur de la page (picto ⟷ masqué), pas d’épinglage des colonnes, et rien n’est
	   enregistré (largeurs, ajustement) : de retour sur un écran d’ordinateur, la liste retrouve son état d’avant */
	var narrow = !!(window.matchMedia && window.matchMedia("(max-width: 767px)").matches);	/* écran de téléphone */
	cfg.phonemode = !!(cfg.phone && narrow);
	if (cfg.phonemode) {
		cfg.nofit = 1;
		cfg.pin = 0;
		cfg.pinned = [];
	}
	var table = null, best = 0;
	/* Ligne des titres des colonnes : la première ligne « liste_titre » sans champ de recherche (dans les listes de certains modules, la ligne des filtres est aussi une ligne « liste_titre », avant les titres ; la colonne des actions est ignorée, son menu des champs a un champ de recherche) */
	function titleRow(t) {
		var rows = jQuery(t.rows).filter(".liste_titre"), found = rows.filter(function() {
			return jQuery(this).children("th, td").length >= 3 && jQuery(this).children("th, td").not(".maxwidthsearch").find("input:not([type=hidden]):not([type=checkbox]), select, textarea").length === 0;
		}).first();
		return found.length ? found : rows.first();
	}
	jQuery("table.liste").each(function() {
		var n = titleRow(this).children("th, td").length;
		if (n >= 3 && this.rows.length > best) { table = jQuery(this); best = this.rows.length; }
	});
	/* Liste dont le tableau n’a pas la classe « liste » (paiements des charges sociales…) : le tableau de la zone centrale qui a une ligne de titres « liste_titre » */
	if (!table) {
		jQuery("#id-right table.noborder, #id-right table.tagtable").each(function() {
			if (jQuery(this).parents("table").length || !jQuery(this.rows).filter(".liste_titre").length) { return; }
			var n = titleRow(this).children("th, td").length;
			if (n >= 3 && this.rows.length > best) { table = jQuery(this); best = this.rows.length; }
		});
	}
	if (!table) { return; }
	var head = titleRow(table[0]), n = head.children("th, td").length;
	if (head.children("th, td").filter(function() { return (this.colSpan || 1) > 1; }).length) { return; }
	table.addClass("nsdtools-colstable");
	/* Ligne des champs de recherche au-dessus des titres, comme dans les listes standard de Dolibarr (les listes de certaines pages, comme les prix spécifiques d’un client, l’affichent sous les titres) */
	(function() {
		var hr = head[0], rows = table[0].rows, i = Array.prototype.indexOf.call(rows, hr), next = i >= 0 ? rows[i + 1] : null;
		if (next && next.cells.length === hr.cells.length && jQuery(next).hasClass("liste_titre") && jQuery(next).children("td, th").not(".maxwidthsearch").find("input:not([type=hidden]):not([type=checkbox]), select").length) {
			jQuery(next).addClass("liste_titre_filter");
			hr.parentNode.insertBefore(next, hr);
		}
	})();

	function cells(row) { return Array.prototype.slice.call(row.cells); }
	function dataRows() {	/* lignes avec une cellule par colonne (les lignes avec colspan, totaux, groupes, restent telles quelles) */
		return jQuery(table[0].rows).filter(function() {
			return this.cells.length === n && !cells(this).some(function(c) { return c.colSpan > 1; });
		});
	}
	function titles() { return head.children("th, td"); }
	function fixed(cell) { return jQuery(cell).is(".maxwidthsearch") || jQuery(cell).find("input[type=checkbox]").length > 0; }
	function signature(cell, i, seen) {
		var link = jQuery(cell).find("a[href*=\"sortfield=\"]").first().attr("href") || "", m = /[?&]sortfield=([^&]+)/.exec(link);
		var sig = m ? decodeURIComponent(m[1]) : (jQuery.trim(jQuery(cell).attr("title") || jQuery(cell).text()).toLowerCase() || "col" + i);
		sig = sig.substr(0, 100);
		while (seen[sig]) { sig += "+"; }
		seen[sig] = 1;
		return sig;
	}
	function signatures() {
		var seen = {}, out = [];
		titles().each(function(i) { out.push(signature(this, i, seen)); });
		return out;
	}

	var pinned = cfg.pin && cfg.pinned ? cfg.pinned.slice() : [];
	/* Ordre naturel des colonnes, comme si aucune n’était fixée (enregistré comme ordre) : une colonne libérée retrouve sa place */
	var base = [];
	/* Met les colonnes dans l’ordre donné (signatures) : les colonnes fixes gardent leur place, les autres suivent l’ordre, les inconnues après */
	function applyOrder(order) {
		var sigs = signatures(), movable = [], perm = [], i;
		titles().each(function(k) { if (!fixed(this)) { movable.push(k); } });
		var sorted = movable.slice().sort(function(a, b) {
			var pa = order.indexOf(sigs[a]), pb = order.indexOf(sigs[b]);
			pa = pa < 0 ? 100000 + a : pa; pb = pb < 0 ? 100000 + b : pb;
			return pa - pb;
		});
		var next = 0;
		for (i = 0; i < n; i++) { perm.push(movable.indexOf(i) < 0 ? i : sorted[next++]); }
		if (perm.every(function(v, k) { return v === k; })) { return; }
		dataRows().each(function() {
			var row = this, c = cells(row);
			perm.forEach(function(from) { row.appendChild(c[from]); });
		});
		mark();
	}

	/* Les titres des colonnes déplaçables ont une poignée (grille de six carrés) : seule la poignée lance le glisser, le titre trie toujours la liste */
	function mark() {
		titles().each(function() {
			if (!fixed(this) && !jQuery(this).children(".nsdtools-colctl").length) {
				var pin = cfg.pin ? "<span class=\"nsdtools-colpin\"><span class=\"fa fa-thumbtack\"></span></span>" : "";
				var hide = cfg.hide ? "<span class=\"nsdtools-colhide\" title=\"" + cfg.hidetitle + "\"><span class=\"fa fa-eye\"></span></span>" : "";
				jQuery(this).prepend("<span class=\"nsdtools-colctl\">" + hide + "<span class=\"nsdtools-colgrip" + (cfg.grip ? " nsdtools-colgrip-fa" : "") + "\" title=\"" + cfg.title + "\">" + (cfg.grip || "<i></i><i></i><i></i><i></i><i></i><i></i>") + "</span>" + pin + "</span>");
			}
		});
		refreshPins();
	}

	/* Colonnes fixées à gauche (option NSDTOOLS_LISTCOLS_PIN) : les colonnes fixes forment un bloc à gauche de la liste, dans l’ordre où elles ont été fixées ; une colonne fixée
	   plus tard se place à droite de la dernière fixée. Les cellules du bloc collent à gauche (position sticky) quand la liste défile horizontalement. */
	function refreshPins() {
		if (!cfg.pin) { return; }
		var sigs = signatures();
		titles().each(function(i) {
			var p = pinned.indexOf(sigs[i]) >= 0;
			jQuery(this).find(".nsdtools-colpin").toggleClass("nsdtools-colpinned", p).attr("title", p ? cfg.unpintitle : cfg.pintitle);
		});
	}
	function parseColor(s) {
		var m = /rgba?\(([^)]+)\)/.exec(s || "");
		if (!m) { return null; }
		var p = m[1].split(",").map(parseFloat);
		return {r: p[0], g: p[1], b: p[2], a: p.length > 3 ? p[3] : 1};
	}
	function opaqueBg(el) {	/* couleur de fond d’une cellule telle qu’affichée (la cellule, sa ligne, le tableau, la page : couleurs translucides mélangées), opaque : les cellules qui défilent sous une cellule fixe ne doivent pas transparaître */
		var layers = [], node = el, out = {r: 255, g: 255, b: 255};
		while (node && node.nodeType === 1) {
			var c = parseColor(window.getComputedStyle(node).backgroundColor);
			if (c && c.a > 0) { layers.push(c); if (c.a >= 1) { break; } }
			node = node.parentElement;
		}
		for (var i = layers.length - 1; i >= 0; i--) {
			var l = layers[i];
			out = {r: out.r * (1 - l.a) + l.r * l.a, g: out.g * (1 - l.a) + l.g * l.a, b: out.b * (1 - l.a) + l.b * l.a};
		}
		return "rgb(" + Math.round(out.r) + "," + Math.round(out.g) + "," + Math.round(out.b) + ")";
	}
	function baseLeft() {	/* bord gauche où collent les colonnes fixes : le bord du bloc qui défile horizontalement, sinon le bord droit du menu de gauche quand il reste fixe */
		var el = table[0].parentElement;
		while (el && el !== document.body && el !== document.documentElement) {
			var ox = window.getComputedStyle(el).overflowX;
			if (ox === "auto" || ox === "scroll" || (ox === "hidden" && el.classList.contains("nsdtools-noscrollx"))) { return Math.round((parseFloat(window.getComputedStyle(table[0]).borderLeftWidth) || 0) * 100) / 100; }	/* les cellules commencent après la bordure gauche du tableau : la colonne fixe colle au même endroit, elle ne bouge pas quand la liste commence à défiler */
			el = el.parentElement;
		}
		var idl = document.getElementById("id-left");
		if (idl) {
			var pos = window.getComputedStyle(idl).position;
			if (pos === "fixed" || pos === "sticky") { return Math.round(idl.getBoundingClientRect().right); }
		}
		return 0;
	}
	/* Largeur du bloc des colonnes fixes (--nsdtools-fix-w) : la barre de défilement horizontal du cadre commence à son bord droit (voir css/nsdtools.css.php) */
	function setFixW(w) { document.documentElement.style.setProperty("--nsdtools-fix-w", Math.max(0, Math.round(w)) + "px"); }
	function applySticky(onlyLeft) {	/* onlyLeft : seuls les décalages sont recalculés (largeur d’une colonne en cours de changement), les couleurs restent */
		if (!cfg.pin) { return; }
		if (onlyLeft === true && table.find(".nsdtools-colfix").length) {
			var lastIdx = -1, acc0 = baseLeft(), lefts = [];
			titles().each(function(k) { if (jQuery(this).hasClass("nsdtools-colfix")) { lastIdx = k; } });
			titles().each(function(k) { if (k <= lastIdx) { lefts.push(acc0); acc0 += this.getBoundingClientRect().width; } });
			dataRows().each(function() { var c = cells(this); for (var q = 0; q <= lastIdx; q++) { c[q].style.left = lefts[q] + "px"; } });
			setFixW(acc0 - baseLeft());
			return;
		}
		table.find(".nsdtools-colfix").each(function() { this.style.left = ""; this.style.backgroundColor = ""; }).removeClass("nsdtools-colfix nsdtools-colfixlast nsdtools-colfixfirst");
		var sigs = signatures(), last = -1, i;
		sigs.forEach(function(s, k) { if (pinned.indexOf(s) >= 0) { last = k; } });
		if (cfg.selleft && last < 0 && titles().first().is(".maxwidthsearch")) { last = 0; }	/* la colonne de sélection à gauche reste visible quand la liste défile */
		if (last < 0) { setFixW(0); return; }
		var left = [], acc = baseLeft();
		titles().each(function(k) { if (k <= last) { left.push(acc); acc += this.getBoundingClientRect().width; } });
		var colors = [];
		dataRows().each(function() {
			var c = cells(this), row = [];
			for (i = 0; i <= last; i++) { row.push(opaqueBg(c[i])); }
			colors.push(row);
		});
		setFixW(acc - baseLeft());
		dataRows().each(function(r) {
			var c = cells(this);
			for (i = 0; i <= last; i++) {
				c[i].style.left = left[i] + "px";
				c[i].style.backgroundColor = colors[r][i];
				jQuery(c[i]).addClass("nsdtools-colfix" + (i === last ? " nsdtools-colfixlast" : "") + (i === 0 ? " nsdtools-colfixfirst" : ""));
			}
		});
	}
	function updateScrolled() {	/* liste défilée horizontalement : la bordure gauche du tableau est hors de vue (voir le CSS nsdtools-scrolled) */
		var el = table[0].parentElement, sc = null;
		while (el && el !== document.body && el !== document.documentElement) {
			var ox = window.getComputedStyle(el).overflowX;
			if (ox === "auto" || ox === "scroll") { sc = el; break; }
			el = el.parentElement;
		}
		table.toggleClass("nsdtools-scrolled", (sc ? sc.scrollLeft : window.pageXOffset) > 1);
	}
	document.addEventListener("scroll", function() { if (cfg.pin) { window.requestAnimationFrame(updateScrolled); } }, true);
	function placePinned() {	/* les colonnes fixes d’abord, dans leur ordre, puis les autres dans leur ordre naturel */
		applyOrder(pinned.concat(base.filter(function(s) { return pinned.indexOf(s) < 0; })));
		if (frozen) { titles().each(function() { setWidth(this, parseInt(this.style.width, 10) || Math.round(this.getBoundingClientRect().width)); }); }	/* les largeurs du colgroup suivent les colonnes */
		refreshPins();
		applySticky();
	}
	function togglePin(cell) {
		var sig = signatures()[titles().get().indexOf(cell)], k = pinned.indexOf(sig);
		if (k >= 0) { pinned.splice(k, 1); } else { pinned.push(sig); }
		placePinned();
		save(base);
	}

	function save(order) {
		var data = {token: cfg.token, key: cfg.key, order: JSON.stringify(order)};
		if (cfg.pin) { data.pinned = JSON.stringify(pinned); }
		jQuery.post(cfg.url, data);
	}

	/* Largeur des colonnes (option NSDTOOLS_LISTCOLS_RESIZE) : poignée au bord droit de chaque titre, largeurs enregistrées par utilisateur et par signature de la colonne */
	var widths = cfg.widths || {}, frozen = false;
	/* La mise en page fixe lit les largeurs dans la PREMIÈRE ligne du tableau, souvent la ligne des filtres et non les titres : les largeurs sont données par un colgroup, qui est prioritaire */
	function setWidth(cell, w) {
		var idx = titles().get().indexOf(cell), cols = table.children("colgroup.nsdtools-cols");
		if (!cols.length) {
			cols = jQuery("<colgroup class=\"nsdtools-cols\"></colgroup>");
			for (var k = 0; k < n; k++) { cols.append("<col>"); }
			table.prepend(cols);
		}
		var col = cols.children().get(idx);
		if (col) { col.style.width = w + "px"; col.style.minWidth = w + "px"; }
		cell.style.width = w + "px"; cell.style.minWidth = w + "px"; cell.style.maxWidth = w + "px";
	}
	function freeze() {	/* chaque colonne reçoit sa largeur actuelle, le tableau reçoit une mise en page fixe : une colonne peut alors changer sans déplacer les autres */
		if (frozen) { return; }
		frozen = true;
		var sigs = signatures(), total = 0, ws = [];
		titles().each(function(i) {
			var w = widths[sigs[i]] ? Math.max(24, parseInt(widths[sigs[i]], 10)) : Math.round(this.getBoundingClientRect().width);
			ws.push(w); total += w;
		});
		titles().each(function(i) { setWidth(this, ws[i]); });
		table.css("table-layout", "fixed").addClass("nsdtools-fixedcols");
		setTableWidth(total);
	}
	function setTableWidth(w) {	/* !important : le style des listes donne width 100% et max-width 100%, ce qui écrasait les autres colonnes */
		table[0].style.setProperty("width", w + "px", "important");
		table[0].style.setProperty("min-width", w + "px", "important");
		table[0].style.setProperty("max-width", "none", "important");
		syncBand();
	}
	/* Le bandeau au-dessus de la liste (champs de recherche, boutons : .liste_titre_bydiv) suit la largeur donnée au tableau, sinon il garde la largeur de la page quand les colonnes sont rétrécies ou élargies */
	function syncBand() {
		var band = table.closest("div[class*=div-table-responsive]").prevAll(".liste_titre_bydiv").first();
		/* Largeur extérieure du bandeau (bordures et marges incluses : border-box) = largeur réelle du tableau affiché, mesurée après application de la largeur */
		if (band.length) {
			var wrap = table.closest("div[class*=div-table-responsive]"), w = table[0].getBoundingClientRect().width;
			/* Tableau dans un bloc qui défile (cadre propre) : le bandeau ne dépasse pas ce bloc, sinon sa largeur fixe élargit la page et une seconde barre de défilement horizontale apparaît sous le menu de gauche */
			if (wrap.length && (/auto|scroll/.test(window.getComputedStyle(wrap[0]).overflowX) || wrap.hasClass("nsdtools-noscrollx"))) { w = Math.min(w, wrap[0].clientWidth); }	/* clientWidth : sans la barre de défilement verticale du cadre */
			/* Liste non ajustée à la largeur de la page centrale : le bandeau suit la liste au-delà de la page (sinon il s’arrête au bord de la page) */
			band.css({boxSizing: "border-box", width: w + "px"});
			/* Liste plus large que la page, sans cadre qui défile : le bandeau suit la liste au-delà de la page (« important » : l’option NSDTOOLS_LISTBOX le plafonne à la largeur du cadre) */
			if (wrap.length && !/auto|scroll/.test(window.getComputedStyle(wrap[0]).overflowX)) { band[0].style.setProperty("max-width", "none", "important"); } else { band[0].style.setProperty("max-width", "100%"); }
		}
	}
	/* La hauteur de la ligne des filtres change avec les largeurs (champs qui passent à la ligne ou non) : le décalage des titres collants est mesuré à nouveau (js/nsdtools.js.php écoute le redimensionnement de la fenêtre) */
	function refreshStickyHeights() {
		window.requestAnimationFrame(function() { window.dispatchEvent(new Event("resize")); });
	}
	function totalWidth() { var t = 0; titles().each(function() { t += this.getBoundingClientRect().width; }); return Math.round(t); }
	function markResize() {
		if (!cfg.resize) { return; }
		titles().each(function() {
			if (!fixed(this) && !jQuery(this).children(".nsdtools-colresize").length) {
				(window.getComputedStyle(this).position === "static" ? jQuery(this).css("position", "relative") : jQuery(this)).append("<span class=\"nsdtools-colresize\" title=\"" + cfg.resizetitle + "\"></span>");
			}
		});
	}
	function saveWidths() {
		var sigs = signatures(), out = {};
		titles().each(function(i) { if (!fixed(this)) { out[sigs[i]] = Math.round(this.getBoundingClientRect().width); } });
		widths = out;
		if (cfg.phonemode) { return; }	/* mode téléphone : largeurs non enregistrées, celles de l’ordinateur sont gardées */
		jQuery.post(cfg.url, {token: cfg.token, key: cfg.key, widths: JSON.stringify(out)});
	}

	/* Colonne de sélection (boutons de recherche, sélecteur de champs, case des lignes) à gauche (option NSDTOOLS_LISTCOLS_SELLEFT, listes seulement) : la dernière colonne d’actions passe en premier */
	if (cfg.selleft) {
		var actionIdx = -1;
		titles().each(function(k) { if (jQuery(this).is(".maxwidthsearch")) { actionIdx = k; } });
		if (actionIdx > 0) {
			table.addClass("nsdtools-selleft");
			dataRows().each(function() { var c = cells(this); if (c[actionIdx]) { this.insertBefore(c[actionIdx], c[0]); } });
		}
	}
	var existing = signatures();
	if (cfg.pin) { pinned = pinned.filter(function(sg) { return existing.indexOf(sg) >= 0; }); }
	base = cfg.order.filter(function(sg) { return existing.indexOf(sg) >= 0; });	/* l’ordre enregistré, puis les colonnes qu’il ne connaît pas, dans leur ordre d’origine */
	existing.forEach(function(sg) { if (base.indexOf(sg) < 0) { base.push(sg); } });
	if (cfg.order.length || pinned.length) { applyOrder(pinned.concat(base.filter(function(sg) { return pinned.indexOf(sg) < 0; }))); }
	mark();
	if (cfg.resize) {
		if (Object.keys(widths).length) { freeze(); }
		markResize();
	}
	applySticky();
	updateScrolled();
	syncBand();	/* liste plus large que la page sans largeurs enregistrées : le bandeau la suit aussi */
	jQuery(window).on("resize.nsdtoolspin load.nsdtoolspin", applySticky);
	jQuery(window).on("resize.nsdtoolsband load.nsdtoolsband", syncBand);

	/* Bouton pour remettre les colonnes dans l’ordre de Dolibarr (dans la colonne d’actions des titres, sinon au-dessus de la liste) : l’ordre enregistré est supprimé, la liste est réaffichée */
	var reset = jQuery("<a href=\"#\" class=\"nsdtools-colreset\" title=\"" + cfg.reset + "\"><span class=\"fa fa-undo\"></span></a>");
	var actions = titles().filter(function() { return fixed(this); }).first();
	if (actions.length) { actions.prepend(reset); } else { table.before(jQuery("<div class=\"right\"></div>").append(reset)); }
	/* Picto au bout du titre de la liste (après le nombre) : mode téléphone des listes de l’utilisateur, pour toutes ses listes ; seulement sur un écran de téléphone */
	var ptitle = jQuery("table.table-fiche-title .titre").first();
	if (narrow && ptitle.length && !jQuery(".nsdtools-colphone").length) {
		var ph = jQuery("<a href=\"#\" class=\"nsdtools-colphone" + (cfg.phone ? " nsdtools-colphone-on" : "") + "\" title=\"" + cfg.phonetitle + "\"></a>").append(cfg.phoneicon);
		/* juste après le nombre de lignes de la liste (avant les badges ajoutés par d’autres modules, « Export »…) */
		var pcount = ptitle.children(".totalnboflines").first();
		if (pcount.length) { pcount.after(ph); } else { ptitle.append(ph); }
		ph.on("click", function(ev) {
			ev.preventDefault();
			jQuery.post(cfg.url, {token: cfg.token, key: cfg.key, phone: cfg.phone ? "2" : "1"}).always(function() { window.location.reload(); });
		});
	}
	/* Picto à côté de la remise en place : ajuster ou non la liste à la largeur de la page centrale, choix enregistré pour l’utilisateur et cette liste */
	if (cfg.resize && !cfg.phonemode) {
		var fit = jQuery("<a href=\"#\" class=\"nsdtools-colfit" + (cfg.nofit ? "" : " nsdtools-colfit-on") + "\" title=\"" + (cfg.nofit ? cfg.fittitleoff : cfg.fittitleon) + "\"></a>").append(cfg.fiticon);
		/* ↺ et ce picto sur une même ligne, au-dessus du sélecteur de champs */
		reset.wrap("<span class=\"nsdtools-colbtns\"></span>").after(fit);
		fit.on("click", function(ev) {
			ev.preventDefault();
			jQuery.post(cfg.url, {token: cfg.token, key: cfg.key, nofit: cfg.nofit ? "0" : "1", widths: "{}"}).always(function() { window.location.reload(); });
		});
	}
	reset.on("click", function(ev) {
		ev.preventDefault();
		jQuery.post(cfg.url, {token: cfg.token, key: cfg.key, order: "[]", widths: "{}", pinned: "[]"}).always(function() { window.location.reload(); });
	});

	var drag = null, suppress = false;
	function titleAt(x) {
		var found = null;
		titles().each(function() {
			var r = this.getBoundingClientRect();
			if (x >= r.left && x <= r.right) { found = this; }
		});
		return found;
	}
	function clearMarks() { titles().removeClass("nsdtools-coltarget-before nsdtools-coltarget-after"); }
	/* Redimensionnement d’une colonne : appui sur la poignée, glisser, relâcher (la largeur est enregistrée au relâchement) */
	var rz = null;
	table.on("pointerdown", ".nsdtools-colresize", function(ev) {
		if (ev.button > 0) { return; }
		ev.preventDefault();
		ev.stopPropagation();
		freeze();
		var cell = jQuery(this).closest("th, td")[0];
		rz = {cell: cell, x: ev.clientX, w: cell.getBoundingClientRect().width, others: totalWidth() - cell.getBoundingClientRect().width, moved: false};
		jQuery("body").addClass("nsdtools-colresizing");
	});
	jQuery(document).on("pointermove.nsdtoolsresize", function(ev) {
		if (!rz) { return; }
		var w = Math.max(24, Math.round(rz.w + ev.clientX - rz.x));
		if (w !== Math.round(rz.w)) { rz.moved = true; }
		setWidth(rz.cell, w);
		setTableWidth(rz.others + w);
		if (cfg.pin && pinned.length) { window.requestAnimationFrame(function() { applySticky(true); }); }
	});
	jQuery(document).on("pointerup.nsdtoolsresize pointercancel.nsdtoolsresize", function() {
		if (!rz) { return; }
		var d = rz;
		rz = null;
		jQuery("body").removeClass("nsdtools-colresizing");
		if (!d.moved) { return; }
		suppress = true;
		setTimeout(function() { suppress = false; }, 0);
		saveWidths();
		applySticky();
		refreshStickyHeights();
	});
	table.on("click", ".nsdtools-colresize", function(ev) { ev.stopPropagation(); ev.preventDefault(); });
	/* Double-clic sur le bord d’un titre (option NSDTOOLS_LISTCOLS_AUTOFIT) : chaque colonne prend la largeur de son contenu, titres exclus (plus large ou plus étroite qu’avant) */
	function autoFit() {
		freeze();
		var rows = dataRows().not(".liste_titre, .liste_titre_filter").get(), ws = [], total = 0;	/* les lignes de titres et de filtres ne sont pas mesurées : leurs champs (listes, calendriers) prennent la largeur de la colonne */
		table.addClass("nsdtools-measure");
		titles().each(function(i) {
			var w = 0;
			if (fixed(this)) { ws.push(Math.round(this.getBoundingClientRect().width)); return; }
			rows.forEach(function(row) {
				var cell = cells(row)[i];
				if (!cell) { return; }
				var cs = window.getComputedStyle(cell), range = document.createRange();
				range.selectNodeContents(cell);
				var cw = range.getBoundingClientRect().width;
				jQuery(cell).find("input:not([type=hidden]), select, textarea").each(function() { cw = Math.max(cw, this.getBoundingClientRect().width); });
				w = Math.max(w, cw + (parseFloat(cs.paddingLeft) || 0) + (parseFloat(cs.paddingRight) || 0) + (parseFloat(cs.borderLeftWidth) || 0) + (parseFloat(cs.borderRightWidth) || 0));
			});
			var capped = Math.ceil(w) + 2 > 420;
			ws.push(Math.min(420, Math.max(40, Math.ceil(w) + 2)));	/* 420 px au maximum : un texte long (note, description) ferait sinon une colonne énorme */
			rows.forEach(function(row) {	/* colonne coupée au maximum : son texte se termine par des points de suspension au lieu de déborder sur la colonne suivante */
				var cell = cells(row)[i];
				if (cell) { jQuery(cell).css(capped ? {overflow: "hidden", textOverflow: "ellipsis", whiteSpace: "nowrap"} : {overflow: "", textOverflow: "", whiteSpace: ""}); }
			});
		});
		table.removeClass("nsdtools-measure");
		titles().each(function(i) { total += ws[i]; });
		/* Plus étroit que l’affichage en cours (le cadre de la liste, sinon le bloc qui l’entoure) : les colonnes libres se partagent le reste, au prorata de leur largeur, la liste remplit la largeur */
		var holder = table.closest("div[class*=div-table-responsive]"), avail = holder.length ? Math.floor(holder[0].clientWidth) - 2 : 0, free = 0, last = -1;
		/* Le bloc autour de la liste peut lui-même être plus large que la fenêtre (la page grandit avec la liste) : la largeur disponible est aussi limitée par la fenêtre, à partir du bord gauche de la liste */
		if (holder.length) { avail = Math.min(avail, availWidth()); }
		if (cfg.nofit) { avail = 0; }	/* liste non ajustée à la largeur de la page centrale : chaque colonne garde la largeur de son contenu, la liste peut déborder (défilement horizontal) */
		titles().each(function(i) { if (!fixed(this)) { free += ws[i]; last = i; } });
		if (avail > total && free > 0) {
			var extra = avail - total, given = 0;
			titles().each(function(i) {
				if (fixed(this)) { return; }
				var add = (i === last) ? extra - given : Math.floor(extra * ws[i] / free);
				ws[i] += add; given += add;
			});
			total = avail;
		} else if (avail > 0 && total > avail && free > 0) {
			/* Plus large que le cadre : les colonnes libres sont rétrécies au prorata (40 px au minimum, le texte se termine alors par des points de suspension) pour que la liste ne déborde pas */
			var over = total - avail, fixedw = total - free, room = Math.max(avail - fixedw, 40 * titles().length), k = room / free, tot2 = fixedw;
			titles().each(function(i) {
				if (fixed(this)) { return; }
				var nw = Math.max(40, Math.floor(ws[i] * k));
				if (nw < ws[i]) { rows.forEach(function(row) { var cell = cells(row)[i]; if (cell) { jQuery(cell).css({overflow: "hidden", textOverflow: "ellipsis", whiteSpace: "nowrap"}); } }); }
				ws[i] = nw;
			});
			titles().each(function(i) { if (!fixed(this)) { tot2 += ws[i]; } });
			total = tot2;
		}
		titles().each(function(i) { if (!fixed(this)) { setWidth(this, ws[i]); } });
		setTableWidth(total);
		saveWidths();
		applySticky();
		refreshStickyHeights();
		lastAvail = availWidth();
	}
	/* La largeur de la zone de page change (menu de gauche réduit ou agrandi, fenêtre redimensionnée) : une liste dont les largeurs sont fixées la suit. Ajustée à la largeur (ou plus large qu’elle) : les colonnes libres sont
	   mises à l’échelle de la nouvelle largeur, au prorata ; sinon les largeurs choisies sont laissées telles quelles */
	function availWidth() {
		var holder = table.closest("div[class*=div-table-responsive]");
		if (!holder.length) { return 0; }
		/* 56 px : ce que la page garde à droite de la liste (marge de la fiche et du cadre) ; fixe, une mesure serait modifiée par la largeur de la liste elle-même */
		return Math.floor(document.documentElement.clientWidth - holder[0].getBoundingClientRect().left - 56);
	}
	var lastAvail = 0, refitTimer = null;
	function refit() {
		if (!frozen) { return; }
		var avail = availWidth(), cur = Math.round(table[0].getBoundingClientRect().width);
		if (avail <= 0) { return; }
		if (cfg.nofit) { return; }	/* liste non ajustée à la largeur de la page centrale : les largeurs choisies restent telles quelles */
		var wasFitted = lastAvail > 0 && cur >= lastAvail - 8;
		lastAvail = avail;
		if (Math.abs(avail - cur) < 4 || (cur < avail && !wasFitted)) { return; }
		var ws = [], free = 0, fixedw = 0;
		titles().each(function() { var w = Math.round(this.getBoundingClientRect().width); ws.push(w); if (fixed(this)) { fixedw += w; } else { free += w; } });
		if (free <= 0) { return; }
		var k = Math.max(0.2, (avail - fixedw) / free), total = fixedw;
		titles().each(function(i) { if (fixed(this)) { return; } ws[i] = Math.max(40, Math.floor(ws[i] * k)); total += ws[i]; setWidth(this, ws[i]); });
		setTableWidth(total);
		applySticky();
		refreshStickyHeights();
	}
	function scheduleRefit() { window.clearTimeout(refitTimer); refitTimer = window.setTimeout(refit, 180); }
	if (cfg.autofit || Object.keys(widths).length) {
		window.setTimeout(function() { lastAvail = availWidth(); }, 600);
		window.addEventListener("resize", scheduleRefit);
		new MutationObserver(scheduleRefit).observe(document.documentElement, {attributes: true, attributeFilter: ["class"]});
		var sideEl = document.querySelector("#id-left, .side-nav");
		if (sideEl && window.ResizeObserver) { new ResizeObserver(scheduleRefit).observe(sideEl); }
	}
	if (cfg.autofit) {
		table.on("dblclick", ".nsdtools-colresize", function(ev) { ev.stopPropagation(); ev.preventDefault(); autoFit(); });
	}
	/* Colonne masquée par l’œil (page rechargée) : avec des largeurs enregistrées, la liste ne tient plus sur la largeur de la page (vide à droite ou débordement) :
	   les colonnes sont ajustées automatiquement, comme par un double clic sur la poignée d’un titre */
	var refit = false;
	try { refit = window.sessionStorage.getItem("nsdtools_refit_" + cfg.key) === "1"; window.sessionStorage.removeItem("nsdtools_refit_" + cfg.key); } catch (e) {}
	var scrollpos = null;
	try { scrollpos = JSON.parse(window.sessionStorage.getItem("nsdtools_scroll_" + cfg.key) || "null"); window.sessionStorage.removeItem("nsdtools_scroll_" + cfg.key); } catch (e) {}
	if ((refit && cfg.resize && Object.keys(widths).length) || scrollpos) {
		window.setTimeout(function() {
			if (refit && cfg.resize && Object.keys(widths).length) {
				var avail = availWidth(), cur = Math.round(table[0].getBoundingClientRect().width);
				if (avail > 0 && Math.abs(avail - cur) > 8) { autoFit(); }
			}
			/* Retour à la position d’avant le rechargement (page et cadre de la liste) */
			if (scrollpos) {
				var wb = table.closest("div[class*=div-table-responsive]")[0];
				if (wb) { wb.scrollLeft = scrollpos.lx || 0; wb.scrollTop = scrollpos.ly || 0; }
				window.scrollTo(scrollpos.x || 0, scrollpos.y || 0);
			}
		}, 300);
	}
	/* Œil (option NSDTOOLS_LISTCOLS_HIDE) : la colonne disparaît comme lorsque sa case est décochée dans le sélecteur des champs de la liste (le sélecteur standard de Dolibarr :
	   même case, même enregistrement par utilisateur), la page est ensuite envoyée. La case est trouvée par le champ du tri du titre, sinon par son texte. */
	function fieldBox(cell) {
		var boxes = jQuery("div[class^=multiselectcheckbox] input[type=checkbox]"), link = jQuery(cell).find("a[href*=\"sortfield=\"]").first().attr("href") || "", m = /[?&]sortfield=([^&]+)/.exec(link), found = null;
		if (m) {
			var sf = decodeURIComponent(m[1]).split(",")[0];
			boxes.each(function() { if (this.value === sf || this.value === sf.replace(/^[a-z0-9_]+\./i, "")) { found = this; return false; } });
		}
		if (!found) {
			var txt = jQuery.trim(jQuery(cell).clone().children().remove().end().text()).toLowerCase() || jQuery.trim(jQuery(cell).text()).toLowerCase();
			if (txt) { boxes.each(function() { if (jQuery.trim(jQuery(this).next("label").text()).toLowerCase() === txt) { found = this; return false; } }); }
		}
		return found;
	}
	table.on("pointerdown", ".nsdtools-colhide", function(ev) { ev.preventDefault(); ev.stopPropagation(); });
	table.on("click", ".nsdtools-colhide", function(ev) {
		ev.preventDefault(); ev.stopPropagation();
		var box = fieldBox(jQuery(this).closest("th, td")[0]);
		if (!box) { jQuery(this).hide(); return; }
		if (box.checked) { jQuery(box).trigger("click"); }
		var form = jQuery(box).closest("form")[0] || table.closest("form")[0];
		/* Après le rechargement : colonnes ajustées automatiquement si la liste ne tient plus sur la largeur de la page (voir plus haut) */
		/* Position dans la page et dans la liste (cadre qui défile) gardée pour le rechargement */
		var wrapbox = table.closest("div[class*=div-table-responsive]")[0];
		try {
			window.sessionStorage.setItem("nsdtools_refit_" + cfg.key, "1");
			window.sessionStorage.setItem("nsdtools_scroll_" + cfg.key, JSON.stringify({x: window.scrollX, y: window.scrollY, lx: wrapbox ? wrapbox.scrollLeft : 0, ly: wrapbox ? wrapbox.scrollTop : 0}));
		} catch (e) {}
		if (form) { form.submit(); }
	});
	table.on("pointerdown", ".nsdtools-colpin", function(ev) { ev.preventDefault(); ev.stopPropagation(); });
	table.on("click", ".nsdtools-colpin", function(ev) { ev.preventDefault(); ev.stopPropagation(); togglePin(jQuery(this).closest("th, td")[0]); });
	table.on("pointerdown", ".nsdtools-colgrip", function(ev) {
		if (ev.button > 0) { return; }
		ev.preventDefault();
		drag = {cell: jQuery(this).closest("th, td")[0], x: ev.clientX, y: ev.clientY, on: false, ghost: null, target: null, after: false};
	});
	jQuery(document).on("pointermove.nsdtoolscols", function(ev) {
		if (!drag) { return; }
		if (!drag.on) {
			if (Math.abs(ev.clientX - drag.x) < 7 && Math.abs(ev.clientY - drag.y) < 7) { return; }
			drag.on = true;
			jQuery(drag.cell).addClass("nsdtools-colsrc");
			jQuery("body").addClass("nsdtools-coldragging");
			drag.ghost = jQuery("<div class=\"nsdtools-colghost\"></div>").text(jQuery.trim(jQuery(drag.cell).text())).appendTo(document.body);
		}
		drag.ghost.css({left: ev.clientX + 12, top: ev.clientY + 12});
		clearMarks();
		var over = titleAt(ev.clientX);
		drag.target = null;
		if (over && over !== drag.cell && !fixed(over)) {
			var r = over.getBoundingClientRect();
			drag.after = ev.clientX > r.left + r.width / 2;
			drag.target = over;
			jQuery(over).addClass(drag.after ? "nsdtools-coltarget-after" : "nsdtools-coltarget-before");
		}
	});
	jQuery(document).on("pointerup.nsdtoolscols pointercancel.nsdtoolscols", function() {
		if (!drag) { return; }
		var d = drag;
		drag = null;
		if (!d.on) { return; }
		suppress = true;
		setTimeout(function() { suppress = false; }, 0);
		jQuery(d.cell).removeClass("nsdtools-colsrc");
		jQuery("body").removeClass("nsdtools-coldragging");
		d.ghost.remove();
		clearMarks();
		if (!d.target) { return; }
		var sigs = signatures(), all = titles().get(), from = all.indexOf(d.cell), to = all.indexOf(d.target), moved = sigs.splice(from, 1)[0], targetsig = signatures()[all.indexOf(d.target)];
		to = all.indexOf(d.target) > from ? to - 1 : to;
		sigs.splice(d.after ? to + 1 : to, 0, moved);
		if (pinned.indexOf(moved) >= 0) {
			applyOrder(sigs);
			pinned = signatures().filter(function(sg) { return pinned.indexOf(sg) >= 0; });	/* les colonnes fixes gardent leur bloc, dans l’ordre du dépôt */
		} else {	/* colonne libre : sa place change dans l’ordre naturel (déposée sur une colonne fixe : première des libres) */
			base.splice(base.indexOf(moved), 1);
			var at = pinned.indexOf(targetsig) >= 0 ? 0 : base.indexOf(targetsig) + (d.after ? 1 : 0);
			if (pinned.indexOf(targetsig) >= 0) { base.some(function(sg, k) { if (pinned.indexOf(sg) < 0) { at = k; return true; } return false; }); }
			base.splice(at, 0, moved);
		}
		placePinned();
		save(base);
	});
	document.addEventListener("click", function(ev) {	/* le glisser d’un titre ne doit pas trier la liste */
		if (suppress) { ev.stopPropagation(); ev.preventDefault(); }
	}, true);
});
</script>'.$toggle;
	}

	/**
	 * Zone de glisser-déposer en haut de la zone des documents (page avec le formulaire standard pour joindre un fichier) : les fichiers déposés sont envoyés
	 * un par un avec les champs du formulaire standard (jeton, droits et contrôles de la page), puis la page est rechargée.
	 *
	 * @return	string	Script (vide si l'option est désactivée pour cette page)
	 */
	protected function dropzoneScript()
	{
		global $langs;

		if (!nsdtoolsDropzoneOnPage()) {
			return '<!-- nsdtools zone de glisser-déposer : désactivée pour cette page dans la configuration -->';
		}
		if (!getDolGlobalString('MAIN_UPLOAD_DOC')) {
			return '<!-- nsdtools zone de glisser-déposer : envoi de documents désactivé (MAIN_UPLOAD_DOC) -->';
		}
		$langs->load('nsdtools@nsdtools');
		$langs->load('other');
		$texts = array(
			'size' => $langs->transnoentitiesnoconv('TotalSizeOfAttachedFiles'),
			'text' => $langs->transnoentitiesnoconv('NsdtoolsDropzoneText'),
			'sending' => $langs->transnoentitiesnoconv('NsdtoolsDropzoneSending'),
			'error' => $langs->transnoentitiesnoconv('NsdtoolsDropzoneError'),
		);

		return '<style>
.nsdtools-dropzone { position: relative; margin: 0 0 12px 0; padding: 16px 12px; border: 2px dashed #3879B2; border-radius: 8px; text-align: center; color: #3879B2; background: rgba(56, 121, 178, 0.05); cursor: pointer; transition: background 0.15s, border-color 0.15s; }
.nsdtools-dropzone:hover, .nsdtools-dropzone.nsdtools-dragover { background: rgba(34, 167, 216, 0.14); border-color: #22A7D8; }
.nsdtools-dropzone i { font-size: 1.6em; margin-right: 8px; vertical-align: middle; }
.nsdtools-dropzone .nsdtools-dropbar { display: none; height: 6px; margin-top: 10px; background: #dde6ee; border-radius: 3px; overflow: hidden; }
.nsdtools-dropzone .nsdtools-dropbar span { display: block; height: 100%; width: 0; background: #22A7D8; }
.nsdtools-dropzone.nsdtools-sending { cursor: progress; }
.nsdtools-dropzone.nsdtools-sending .nsdtools-dropbar { display: block; }
.nsdtools-dropzone.nsdtools-failed { border-color: #c0392b; color: #c0392b; }
</style>
<script>
jQuery(function($) {
	var texts = '.json_encode($texts).';
	var form = $("form#formuserfile").first();
	var input = form.find("input[type=file]").first();
	if (!form.length || !input.length || input.prop("disabled") || $(".nsdtools-dropzone").length) {
		if (window.console && window.console.info) { window.console.info("nsdtools drop zone not shown : form " + form.length + ", file input " + input.length + ", disabled " + (input.length ? input.prop("disabled") : "-")); }
		return;
	}
	var zone = $("<div class=\"nsdtools-dropzone\"><i class=\"fas fa-cloud-upload-alt\"></i><span class=\"nsdtools-droptext\"></span><div class=\"nsdtools-dropbar\"><span></span></div></div>");
	var picker = $("<input type=\"file\" multiple style=\"display: none;\">");
	zone.find(".nsdtools-droptext").text(texts.text);
	zone.append(picker);
	// Juste sous le tableau des informations de la page (nombre et taille totale des fichiers liés), sinon juste au-dessus du titre
	// « Fichiers et documents joints » (liste des fichiers), sinon en haut du formulaire pour joindre un fichier
	var info = $("td, th").filter(function() { return $.trim($(this).text()) === texts.size; }).first().closest("table");
	if (!info.length) { info = $("table.tableforfield").filter(function() { return (this.compareDocumentPosition(form[0]) & 4) > 0; }).last(); }
	var title = $(".table-list-of-attached-files").first();
	var wrap = form.closest(".formattachnewfile");
	if (info.length) {
		var infoblock = info.parent(".fichecenter");
		zone.css({"margin-top": "12px", "clear": "both"});
		(infoblock.length ? infoblock : info).after(zone);
	} else if (title.length) { title.before(zone); } else if (wrap.length) { wrap.prepend(zone); } else { form.before(zone); }
	var busy = false;
	function send(files) {
		if (busy || !files.length) { return; }
		busy = true;
		zone.removeClass("nsdtools-failed").addClass("nsdtools-sending");
		zone.find(".nsdtools-droptext").text(texts.sending);
		var bar = zone.find(".nsdtools-dropbar span"), total = files.length, done = 0, name = input.attr("name");
		function fail() {
			busy = false;
			zone.removeClass("nsdtools-sending").addClass("nsdtools-failed");
			zone.find(".nsdtools-droptext").text(texts.error);
		}
		function next() {
			if (done >= total) { window.location.href = window.location.href.split("#")[0]; return; }
			var fd = new FormData(form[0]);
			fd.delete(name);
			fd.append(name, files[done], files[done].name);
			fd.append("sendit", form.find("[name=sendit]").val() || "Upload");
			var xhr = new XMLHttpRequest();
			xhr.open("POST", form.attr("action"));
			xhr.upload.onprogress = function(e) {
				if (e.lengthComputable) { bar.css("width", ((done + e.loaded / e.total) / total * 100) + "%"); }
			};
			xhr.onload = function() {
				if (xhr.status >= 200 && xhr.status < 400) { done++; bar.css("width", (done / total * 100) + "%"); next(); } else { fail(); }
			};
			xhr.onerror = fail;
			xhr.send(fd);
		}
		next();
	}
	zone.on("click", function(e) { if (!busy && !$(e.target).is("input")) { picker.val("").trigger("click"); } });
	picker.on("change", function() { send(Array.prototype.slice.call(this.files)); });
	zone.on("dragenter dragover", function(e) { e.preventDefault(); e.stopPropagation(); zone.addClass("nsdtools-dragover"); });
	zone.on("dragleave drop", function(e) { e.preventDefault(); e.stopPropagation(); zone.removeClass("nsdtools-dragover"); });
	zone.on("drop", function(e) {
		var dt = e.originalEvent.dataTransfer;
		if (dt && dt.files && dt.files.length) { send(Array.prototype.slice.call(dt.files)); }
	});
});
</script>';
	}

	/**
	 * Script de toutes les pages : les paires de listes heure / minute de Dolibarr (id xxxhour et xxxmin) sont remplacées par une
	 * puce qui ouvre l'horloge du module NS INFO (l'heure sur un cadran, puis les minutes, comme sur Android) ; les listes
	 * sont conservées (masquées) et remplies avec l'heure choisie. Le script de l'horloge n'est chargé que si une paire est trouvée.
	 *
	 * @return	string	HTML (script), vide si le module NS INFO est trop ancien
	 */
	protected function clockScript()
	{
		global $langs;

		dol_include_once('/nsdtools/framework/lib/nsinfo.lib.php');
		if (!function_exists('nsdtoolsfw_nsinfoTimePickerLoad') || !is_file(dol_buildpath('/nsdtools/framework/js/modules/timePicker.js', 0))) {
			return '';
		}
		$langs->load('nsdtools@nsdtools');
		$labels = array('ok' => $langs->transnoentities('NsdtoolsClockOk'), 'cancel' => $langs->transnoentities('NsdtoolsClockCancel'), 'now' => $langs->transnoentities('NsdtoolsClockNow'), 'clear' => $langs->transnoentities('NsdtoolsClockClear'));
		$version = trim((string) @file_get_contents(dol_buildpath('/nsdtools/framework/VERSION', 0)));

		return '<script>
jQuery(function() {
	var pairs = [];
	jQuery("select[id$=\\"hour\\"]").each(function() {
		var prefix = this.id.replace(/hour$/, ""), minute = jQuery("#" + prefix + "min");
		if (minute.length && !this.disabled && jQuery(this).is(":visible") && !jQuery(this).data("nsdtoolsclock")) { pairs.push([jQuery(this), minute]); }
	});
	if (!pairs.length) { return; }
	var lang = '.json_encode(str_replace('_', '-', $langs->defaultlang)).', labels = '.json_encode($labels).';
	function pad(n) { return (n < 10 ? "0" : "") + n; }
	function build(hs, ms) {
		hs.data("nsdtoolsclock", 1);
		var nodes = hs.parent().contents(), first = nodes.index(hs[0]), last = nodes.index(ms[0]);
		if (first < 0 || last < first) { return; }
		var step = 1, opts = ms.find("option").map(function() { return jQuery(this).val() === "" ? null : +jQuery(this).val(); }).get();
		if (opts.length > 1 && opts[1] - opts[0] > 0) { step = opts[1] - opts[0]; }
		function read() {
			var h = hs.val(), m = ms.val();
			return (h === null || h === "" || h === "-1") ? "" : pad(+h) + ":" + pad(+(m === null || m === "" || m === "-1" ? 0 : m));
		}
		function set(sel, v) {
			if (sel.find("option").filter(function() { return jQuery(this).val() === String(v); }).length === 0) { sel.append("<option value=\\"" + v + "\\">" + pad(+v) + "</option>"); }
			sel.val(String(v)).trigger("change");
		}
		function text() {
			var v = read();
			return "<span class=\\"fa fa-clock\\"></span> " + (v ? v : "--:--");
		}
		var chip = jQuery("<a href=\\"#\\" class=\\"nsinfo-period-chip\\"></a>").html(text());
		nodes.slice(first, last + 1).wrapAll("<span style=\\"display: none;\\"></span>").parent().before(chip);
		chip.on("click", function(ev) {
			ev.preventDefault();
			nsinfoTimePicker(chip[0], {value: read(), lang: lang, step: step, labels: labels, onChange: function(v) {
				if (v === "") {
					var empty = hs.find("option").filter(function() { return jQuery(this).val() === "" || jQuery(this).val() === "-1"; }).first().val();
					hs.val(empty === undefined ? hs.val() : empty).trigger("change");
					if (empty !== undefined) { ms.val(ms.find("option").first().val()).trigger("change"); }
				} else {
					set(hs, +v.substr(0, 2));
					set(ms, +v.substr(3, 2));
				}
				chip.html(text());
			}});
		});
	}
	jQuery.getScript('.json_encode(dol_buildpath('/nsdtools/framework/js/modules/timePicker.js', 1).'?v='.urlencode($version)).').done(function() {
		jQuery.each(pairs, function(k, pair) { build(pair[0], pair[1]); });
	});
});
</script>';
	}

	/**
	 * Fiches avec champs de date remplacés par les calendriers du module NS INFO : fichier de la fiche, option de la configuration,
	 * paires de champs début / fin (calendrier de période) et champs d'une date (calendrier d'un jour). Seuls les champs d'un
	 * jour (sans heure) sont listés, ids des champs tels que construits par selectDate() / form_date() / editfieldval() de Dolibarr
	 * ('' comme préfixe donne « re »).
	 *
	 * @return	array<int,array{file:string,option:string,pairs:array<int,array<int,string>>,days:string[],submit?:int}>
	 */
	public static function getCardDatesList()
	{
		return array(
			array('file' => '/accountancy/journal/variousjournal.php', 'option' => 'NSDTOOLS_JOURNAL_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/accountancy/journal/sellsjournal.php', 'option' => 'NSDTOOLS_JOURNAL_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/accountancy/journal/purchasesjournal.php', 'option' => 'NSDTOOLS_JOURNAL_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/accountancy/journal/bankjournal.php', 'option' => 'NSDTOOLS_JOURNAL_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/accountancy/journal/treasuryjournal.php', 'option' => 'NSDTOOLS_JOURNAL_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/accountancy/journal/expensereportsjournal.php', 'option' => 'NSDTOOLS_JOURNAL_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/accountancy/bookkeeping/balance.php', 'option' => 'NSDTOOLS_JOURNAL_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/resultat/index.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/resultat/result.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/resultat/clientfourn.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/resultat/projects.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/stats/index.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/stats/cabyuser.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/stats/casoc.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/stats/cabyprodserv.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/stats/byratecountry.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/stats/supplier_turnover.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/stats/supplier_turnover_by_thirdparty.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/stats/supplier_turnover_by_prodserv.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/tva/index.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/tva/clients.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/tva/quadri_detail.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/localtax/index.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/localtax/clients.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/localtax/quadri_detail.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/journal/sellsjournal.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/compta/journal/purchasesjournal.php', 'option' => 'NSDTOOLS_REPORT_PERIOD', 'submit' => 1, 'pairs' => array(array('date_start', 'date_end')), 'days' => array()),
			array('file' => '/accountancy/bookkeeping/card.php', 'option' => 'NSDTOOLS_BOOKKEEPING_DAYS', 'pairs' => array(), 'days' => array('doc_date')),
			array('file' => '/accountancy/admin/fiscalyear_card.php', 'option' => 'NSDTOOLS_FISCALYEAR_PERIOD', 'pairs' => array(array('fiscalyear', 'fiscalyearend')), 'days' => array()),
			array('file' => '/comm/action/card.php', 'option' => 'NSDTOOLS_EVENT_DAYS', 'pairs' => array(), 'days' => array('ap', 'p2', 'limit')),
			array('file' => '/salaries/card.php', 'option' => 'NSDTOOLS_SALARY_PERIOD', 'pairs' => array(array('datesp', 'dateep')), 'days' => array()),
			array('file' => '/salaries/card.php', 'option' => 'NSDTOOLS_SALARY_DAYS', 'pairs' => array(), 'days' => array('datep', 'datev')),
			// Date de la facture (création : re), date du point de taxe, date d'échéance (paymentterm), fin de la garantie retenue
			array('file' => '/compta/facture/card.php', 'option' => 'NSDTOOLS_INVOICE_DAYS', 'pairs' => array(), 'days' => array('re', 'invoicedate', 'date_pointoftax', 'paymentterm', 'retained_warranty_date_limit')),
			// Paiement des factures clients : date du paiement (re)
			array('file' => '/compta/paiement.php', 'option' => 'NSDTOOLS_INVOICE_DAYS', 'pairs' => array(), 'days' => array('re')),
			// Modèle de facture récurrente : date de la prochaine génération (création : re, fiche : date_when)
			array('file' => '/compta/facture/card-rec.php', 'option' => 'NSDTOOLS_INVOICE_DAYS', 'pairs' => array(), 'days' => array('re', 'date_when')),
			array('file' => '/fourn/facture/card.php', 'option' => 'NSDTOOLS_SUPPLIERINVOICE_DAYS', 'pairs' => array(), 'days' => array('re', 'ech', 'datef', 'date_lim_reglement')),
			// Paiement des factures fournisseurs : date du paiement (re)
			array('file' => '/fourn/facture/paiement.php', 'option' => 'NSDTOOLS_SUPPLIERINVOICE_DAYS', 'pairs' => array(), 'days' => array('re')),
			array('file' => '/comm/propal/card.php', 'option' => 'NSDTOOLS_PROPAL_DAYS', 'pairs' => array(array('options_digiloc_doc_start', 'options_digiloc_doc_end')), 'days' => array('re', 'ech', 'date_livraison', 'options_digiloc_doc_start', 'options_digiloc_doc_end')),
			array('file' => '/commande/card.php', 'option' => 'NSDTOOLS_ORDER_DAYS', 'pairs' => array(array('options_digiloc_doc_start', 'options_digiloc_doc_end')), 'days' => array('re', 'order_', 'options_digiloc_doc_start', 'options_digiloc_doc_end')),
			array('file' => '/supplier_proposal/card.php', 'option' => 'NSDTOOLS_SUPPLIERPROPOSAL_DAYS', 'pairs' => array(), 'days' => array('liv_')),
			array('file' => '/contrat/card.php', 'option' => 'NSDTOOLS_CONTRACT_DAYS', 'pairs' => array(), 'days' => array('re')),
			array('file' => '/expensereport/card.php', 'option' => 'NSDTOOLS_EXPENSEREPORT_PERIOD', 'pairs' => array(array('date_debut', 'date_fin')), 'days' => array()),
			array('file' => '/loan/card.php', 'option' => 'NSDTOOLS_LOAN_PERIOD', 'pairs' => array(array('start', 'end')), 'days' => array()),
			array('file' => '/projet/card.php', 'option' => 'NSDTOOLS_PROJECT_PERIOD', 'pairs' => array(array('projectstart', 'projectend')), 'days' => array()),
			array('file' => '/compta/sociales/card.php', 'option' => 'NSDTOOLS_SOCIALCONTRIB_DAYS', 'pairs' => array(), 'days' => array('ech', 'period')),
			array('file' => '/don/card.php', 'option' => 'NSDTOOLS_DONATION_DAYS', 'pairs' => array(), 'days' => array('re')),
			array('file' => '/compta/tva/card.php', 'option' => 'NSDTOOLS_VAT_DAYS', 'pairs' => array(), 'days' => array('datev', 'datep')),
			array('file' => '/compta/localtax/card.php', 'option' => 'NSDTOOLS_VAT_DAYS', 'pairs' => array(), 'days' => array('datev', 'datep')),
			array('file' => '/compta/deplacement/card.php', 'option' => 'NSDTOOLS_TRIP_DAYS', 'pairs' => array(), 'days' => array('re', 'dated')),
		);
	}

	/**
	 * Champs de date de la fiche affichée, remplacés par les calendriers du module NS INFO (options de la configuration)
	 *
	 * @return	array{pairs:array<int,array<int,string>>,days:string[],submit:int}|array{}	Paires de champs début / fin (calendrier de période), champs d'une date et 1 si le formulaire est soumis aussitôt (pages de recherche), vide sinon
	 */
	protected function getCardDates()
	{
		$self = str_replace('\\', '/', (string) ($_SERVER['PHP_SELF'] ?? ''));
		$res = array('pairs' => array(), 'days' => array(), 'submit' => 0);
		foreach (self::getCardDatesList() as $card) {
			if (substr($self, -strlen($card['file'])) == $card['file'] && getDolGlobalInt($card['option'])) {
				$res['pairs'] = array_merge($res['pairs'], $card['pairs']);
				$res['days'] = array_merge($res['days'], $card['days']);
				$res['submit'] = empty($card['submit']) ? $res['submit'] : 1;
			}
		}

		// Pages des modules complémentaires (dossier custom), trouvées à la volée : toutes les dates de la page (pas les listes), sauf si le module est désactivé
		if (!$res['pairs'] && !$res['days'] && preg_match('#/custom/([^/]+)/#', $self, $reg) && !preg_match('/list/i', basename($self)) && !in_array($reg[1], array('nsdtools', 'nsinfo')) && nsdtoolsCustomDatesEnabled($reg[1])) {
			return array('pairs' => array(), 'days' => array(), 'submit' => 0, 'auto' => 1);
		}

		// Popups de confirmation (clonage d'une facture, activation d'un service...) : les dates du popup reçoivent le calendrier, sur les fiches (pas les listes)
		if (getDolGlobalInt('NSDTOOLS_POPUPDATES') && !preg_match('/list/i', basename($self)) && !preg_match('#/custom/nsdtools/#', $self)) {
			$res['popup'] = 1;
			return $res;
		}

		return ($res['pairs'] || $res['days']) ? $res : array();
	}

	/**
	 * Période choisie pour le filtre sur la date de création de la liste des produits (search_datec_start / search_datec_end, AAAA-MM-JJ)
	 *
	 * @return	array{start:string,end:string}	Dates (vide si aucune ou si le filtre est supprimé)
	 */
	protected function productDateRange()
	{
		if (!getDolGlobalInt('NSDTOOLS_PRODDATEC') || GETPOST('button_removefilter_x', 'alpha') || GETPOST('button_removefilter.x', 'alpha') || GETPOST('button_removefilter', 'alpha')) {
			return array('start' => '', 'end' => '');
		}
		$res = array();
		foreach (array('start', 'end') as $bound) {
			$value = (string) GETPOST('search_datec_'.$bound, 'alphanohtml');
			$res[$bound] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
		}
		return $res;
	}

	/**
	 * Le hook est-il appelé par la liste des produits et services elle-même (product/list.php) ? Les mêmes hooks sont aussi appelés par les
	 * requêtes de statistiques des produits (classe Product : ventes du produit...), dans le même contexte mais sans l'alias « p ».
	 *
	 * @return	bool
	 */
	protected function calledByProductList()
	{
		foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 8) as $frame) {
			if (isset($frame['function']) && $frame['function'] === 'executeHooks' && isset($frame['file'])) {
				return substr(str_replace('\\', '/', $frame['file']), -strlen('/product/list.php')) === '/product/list.php';
			}
		}
		return false;
	}

	/**
	 * Hook printFieldListWhere de la liste des produits et services : filtre sur la date de création (période)
	 *
	 * @param	array<string,mixed>	$parameters		Paramètres du hook
	 * @param	CommonObject		$object			Objet
	 * @param	string				$action			Action
	 * @param	HookManager			$hookmanager	Gestionnaire de hooks
	 * @return	int									0
	 */
	public function printFieldListWhere($parameters, &$object, &$action, $hookmanager)
	{
		if (strpos((string) (isset($parameters['context']) ? $parameters['context'] : ''), 'productservicelist') === false || !$this->calledByProductList()) {
			return 0;
		}
		$range = $this->productDateRange();
		$sql = '';
		if ($range['start'] !== '') {
			$d = explode('-', $range['start']);
			$sql .= " AND p.datec >= '".$this->db->idate(dol_mktime(0, 0, 0, (int) $d[1], (int) $d[2], (int) $d[0], 'tzuserrel'))."'";
		}
		if ($range['end'] !== '') {
			$d = explode('-', $range['end']);
			$sql .= " AND p.datec <= '".$this->db->idate(dol_mktime(23, 59, 59, (int) $d[1], (int) $d[2], (int) $d[0], 'tzuserrel'))."'";
		}
		$this->resprints = $sql;
		return 0;
	}

	/**
	 * Hook printFieldListSearchParam de la liste des produits et services : la période est conservée dans les liens (tri, pages)
	 *
	 * @param	array<string,mixed>	$parameters		Paramètres du hook
	 * @param	CommonObject		$object			Objet
	 * @param	string				$action			Action
	 * @param	HookManager			$hookmanager	Gestionnaire de hooks
	 * @return	int									0
	 */
	public function printFieldListSearchParam($parameters, &$object, &$action, $hookmanager)
	{
		if (strpos((string) (isset($parameters['context']) ? $parameters['context'] : ''), 'productservicelist') === false || !$this->calledByProductList()) {
			return 0;
		}
		$range = $this->productDateRange();
		$param = '';
		foreach ($range as $bound => $value) {
			if ($value !== '') {
				$param .= '&search_datec_'.$bound.'='.urlencode($value);
			}
		}
		$this->resprints = $param;
		return 0;
	}

	/**
	 * Script de la liste des produits et services : sous la colonne « Date de création », une puce ouvre le calendrier de période
	 * (module NS INFO) ; la période choisie est envoyée avec les filtres (search_datec_start / search_datec_end) et la recherche est lancée aussitôt.
	 * Le filtre est affiché lorsque la colonne est affichée.
	 *
	 * @return	string	HTML (script), vide si l'on n'est pas sur la liste des produits ou si le module NS INFO est trop ancien
	 */
	protected function productDateScript()
	{
		global $langs;

		if (!getDolGlobalInt('NSDTOOLS_PRODDATEC') || strpos((string) (isset($_SERVER['PHP_SELF']) ? $_SERVER['PHP_SELF'] : ''), '/product/list.php') === false) {
			return '';
		}
		dol_include_once('/nsdtools/framework/lib/nsinfo.lib.php');
		if (!function_exists('nsdtoolsfw_nsinfoRangePickerLoad')) {
			return '';
		}
		$langs->load('nsdtools@nsdtools');
		$labels = array('today' => $langs->transnoentities('NsdtoolsRangeToday'), 'clear' => $langs->transnoentities('NsdtoolsRangeClear'), 'days' => $langs->transnoentities('NsdtoolsRangeDays'), 'from' => $langs->transnoentities('NsdtoolsRangeFrom'), 'to' => $langs->transnoentities('NsdtoolsRangeTo'), 'pick' => $langs->transnoentities('NsdtoolsRangePick'));
		$range = $this->productDateRange();

		return nsdtoolsfw_nsinfoRangePickerLoad().'<script'.(function_exists('getNonce') ? ' nonce="'.getNonce().'"' : '').'>
jQuery(function() {
	if (typeof nsinfoRangePicker === "undefined") { return; }
	var lang = '.json_encode(str_replace('_', '-', $langs->defaultlang)).', labels = '.json_encode($labels).';
	/* Cellule de la ligne des filtres sous le titre de la colonne « Date de création » (même position que son titre) */
	var title = jQuery("tr.liste_titre").has("th a[href*=\"sortfield=p.datec\"], td a[href*=\"sortfield=p.datec\"]").first().children().filter(function() { return jQuery(this).find("a[href*=\"sortfield=p.datec\"]").length > 0; }).first();
	var filterRow = jQuery("tr.liste_titre_filter").first();
	if (!title.length || !filterRow.length) { return; }
	var cell = filterRow.children().eq(title.parent().children().index(title));
	if (!cell.length) { return; }
	var form = cell.closest("form");
	var start = jQuery("<input type=\"hidden\" name=\"search_datec_start\">").val('.json_encode($range['start']).').appendTo(cell);
	var end = jQuery("<input type=\"hidden\" name=\"search_datec_end\">").val('.json_encode($range['end']).').appendTo(cell);
	var chip = jQuery("<a href=\"#\" class=\"nsinfo-period-chip\"></a>").appendTo(cell);
	function show(iso) { return iso ? new Date(iso + "T00:00:00").toLocaleDateString(lang) : "\u2026"; }
	function text() {
		if (!start.val() && !end.val()) { return "<span class=\"fa fa-calendar-alt\"></span> " + labels.pick; }
		return "<span class=\"fa fa-calendar-alt\"></span> " + show(start.val()) + " &rarr; " + show(end.val());
	}
	chip.html(text()).on("click", function(ev) {
		ev.preventDefault();
		nsinfoRangePicker(chip[0], {start: start.val(), end: end.val(), workdays: [1, 2, 3, 4, 5, 6, 7], lang: lang, labels: labels, onChange: function(s, e) {
			start.val(s);
			end.val(e);
			chip.html(text());
			var button = form.find("[name=button_search], [name=button_search_x]").first();
			if (button.length) { button.trigger("click"); } else { form.trigger("submit"); }
		}});
	});
});
</script>';
	}

	/**
	 * Script des listes : les paires de filtres de date search_xxx_start / search_xxx_end, search_xxx_dtstart / search_xxx_dtend ou search_xxx_from / search_xxx_to, avec ou sans « _ » final (champ texte du sélecteur de date ou
	 * listes jour / mois / année) sont remplacées par une puce qui ouvre le calendrier de période du module NS INFO ; les
	 * dates choisies sont recopiées dans les champs des filtres (conservés, masqués) et la recherche est lancée aussitôt.
	 *
	 * @param	bool	$card		Vrai sur les fiches (paires de champs d'une période, pas de recherche lancée)
	 * @param	array{pairs:array<int,array<int,string>>,days:string[],submit:int}	$carddates	Champs de la fiche (voir getCardDates())
	 * @return	string	HTML (scripts), vide si le module NS INFO est trop ancien
	 */
	protected function listRangeScript($card = false, $carddates = array())
	{
		global $langs;

		dol_include_once('/nsdtools/framework/lib/nsinfo.lib.php');
		if (!function_exists('nsdtoolsfw_nsinfoRangePickerLoad')) {
			return '';
		}
		$langs->load('nsdtools@nsdtools');
		$labels = array('today' => $langs->transnoentities('NsdtoolsRangeToday'), 'clear' => $langs->transnoentities('NsdtoolsRangeClear'), 'days' => $langs->transnoentities('NsdtoolsRangeDays'), 'from' => $langs->transnoentities('NsdtoolsRangeFrom'), 'to' => $langs->transnoentities('NsdtoolsRangeTo'), 'pick' => $langs->transnoentities('NsdtoolsRangePick'), 'period' => $langs->transnoentities('NsdtoolsRangePeriod'), 'pickday' => $langs->transnoentities('NsdtoolsRangePickDay'));

		$clockloader = (getDolGlobalInt('NSDTOOLS_TIMECLOCK') && function_exists('nsdtoolsfw_nsinfoTimePickerLoad') && is_file(dol_buildpath('/nsdtools/framework/js/modules/timePicker.js', 0))) ? nsdtoolsfw_nsinfoTimePickerLoad() : '';
		$clocklabels = array('ok' => $langs->transnoentities('NsdtoolsClockOk'), 'cancel' => $langs->transnoentities('NsdtoolsClockCancel'), 'now' => $langs->transnoentities('NsdtoolsClockNow'), 'clear' => $langs->transnoentities('NsdtoolsClockClear'));

		return nsdtoolsfw_nsinfoRangePickerLoad().$clockloader.'<script>
jQuery(function() {
	if (typeof nsinfoRangePicker === "undefined") { return; }
	var lang = '.json_encode(str_replace('_', '-', $langs->defaultlang)).', labels = '.json_encode($labels).', clockLabels = '.json_encode($clocklabels).';
	function pad(n) { return (n < 10 ? "0" : "") + n; }
	function read(id) {
		var y = jQuery("#" + id + "year").val(), m = jQuery("#" + id + "month").val(), d = jQuery("#" + id + "day").val();
		return (y && m && d) ? y + "-" + pad(+m) + "-" + pad(+d) : "";
	}
	function write(id, iso) {
		var d = iso ? new Date(iso + "T00:00:00") : null;
		if (jQuery.fn.datepicker && jQuery("#" + id).hasClass("hasDatepicker")) { jQuery("#" + id).datepicker("setDate", d); }
		jQuery("#" + id + "day").val(d ? d.getDate() : "");
		jQuery("#" + id + "month").val(d ? d.getMonth() + 1 : "");
		jQuery("#" + id + "year").val(d ? d.getFullYear() : "");
	}
	var card = '.($card ? 'true' : 'false').', carddates = '.json_encode($carddates ?: array('pairs' => array(), 'days' => array(), 'submit' => 0)).';
	function build(startid, endid, cell, form, endcell) {
		if (cell.data("nsdtoolsrange")) { return; }
		cell.data("nsdtoolsrange", 1);
		var chip = jQuery("<a href=\\"#\\" class=\\"nsinfo-period-chip\\"></a>");
		function text() {
			var s = read(startid), e = read(endid);
			if (!s && !e) { return "<span class=\\"fa fa-calendar-alt\\"></span> " + labels.pick; }
			return "<span class=\\"fa fa-calendar-alt\\"></span> " + (s ? new Date(s + "T00:00:00").toLocaleDateString(lang) : "\\u2026") + " &rarr; " + (e ? new Date(e + "T00:00:00").toLocaleDateString(lang) : "\\u2026");
		}
		var samecell = endcell && (endcell[0] === cell[0] || (cell.closest("tr").length > 0 && endcell.closest("tr")[0] === cell.closest("tr")[0]));
		if (samecell) {	/* les deux dates dans la même cellule avec d’autres champs : seuls les nœuds allant de la première date à la dernière sont masqués */
			var nodes = cell.contents();
			function holder(id) {	/* nœud de la cellule qui contient le champ (le champ lui-même ou un de ses parents) */
				var t = jQuery("#" + id);
				while (t.length && t.parent()[0] !== cell[0]) { t = t.parent(); }
				return t[0];
			}
			var first = nodes.index(holder(startid)), last = nodes.index(holder(endid + "year"));
			if (first < 0 || last < first) { nodes.wrapAll("<span style=\\"display: none;\\"></span>").parent().before(chip.html(text())); } else {
				var lead = "";
				var j = first - 1;
				while (j >= 0 && (nodes[j].nodeType === 8 || nodes[j].nodeName === "SCRIPT")) { j--; }	/* le script du sélecteur de date est avant le champ */
				if (j >= 0 && nodes[j].nodeType === 3 && /:\\s*$/.test(nodes[j].nodeValue)) { first = j; lead = labels.period + ": "; }	/* libellé de la première date : remplacé par un seul libellé */
				var wrap = nodes.slice(first, last + 1).wrapAll("<span style=\\"display: none;\\"></span>").parent();
				wrap.before(chip.html(text()));
				if (lead) { chip.before(document.createTextNode(lead)); }
			}
		} else {
			cell.children().hide();
		}
		if (endcell && !samecell) {	/* dates sur deux lignes : une ligne suffit */
			endcell.closest("tr").hide();
			var label = cell.closest("tr").children("td").first(), target = label.find(".fieldrequired, .fieldrequired a").last();
			(target.length ? target : label).first().text(labels.period);
		}
		if (!chip.parent().length) { cell.append(chip.html(text())); }
		chip.on("click", function(ev) {
			ev.preventDefault();
			nsinfoRangePicker(chip[0], {start: read(startid), end: read(endid), workdays: [1, 2, 3, 4, 5, 6, 7], lang: lang, labels: labels, onChange: function(s, e) {
				write(startid, s);
				write(endid, e);
				chip.html(text());
				if (card && !carddates.submit) { return; }
				var button = form.find("[name=button_search], [name=button_search_x]").first();
				if (button.length) { button.trigger("click"); } else { form.trigger("submit"); }
			}});
		});
	}
	/* Vue d’une fiche : le crayon de chaque date est remplacé par le calendrier (une puce à la place de la date). Le formulaire du crayon est lu une fois
	   (page analysée sans exécuter ses scripts) pour connaître le champ et les autres valeurs ; il est envoyé dès qu’un jour est choisi. */
	function viewDates(days, auto) {
		/* le crayon est dans la cellule du libellé, souvent dans un petit tableau : la valeur est dans la cellule suivante du premier niveau qui en a une */
		function valueCell(pencil) {
			var td = pencil.closest("td");
			while (td.length && !td.next("td").length) { td = td.parent().closest("td"); }
			return td.next("td");
		}
		var pencils = jQuery("a.editfielda[href*=\\"action=edit\\"]").filter(function() {
			if (/[?&]action=editline/.test(this.href) || jQuery(this).closest("#tablelines").length) { return false; }	/* crayon d’une ligne du tableau : pas une date de la fiche (il chargerait toute la fiche une fois par ligne) */
			if (this.href.indexOf("attribute=digiloc_doc_") >= 0) { return false; }	/* période de location : une ligne avec son propre calendrier (module digilocplus) */
			var text = jQuery.trim(valueCell(jQuery(this)).text());	/* une date, ou rien encore (le formulaire indique si le champ est une date) */
			return text === "" || /\\d{2}\\/\\d{2}\\/\\d{4}/.test(text);
		});
		pencils.each(function() {
			var pencil = jQuery(this), valuecell = valueCell(pencil), href = this.href;
			jQuery.get(href).done(function(html) {
				var doc = new DOMParser().parseFromString(html, "text/html"), found = null;
				if (auto) {	/* page d’un module complémentaire : la première date du formulaire */
					jQuery(doc).find("input[name$=\\"day\\"], select[name$=\\"day\\"]").each(function() {
						var base = this.name.replace(/day$/, "");
						if (base && base.indexOf("search_") !== 0 && jQuery(doc).find("[name=\\"" + base + "month\\"]").length && jQuery(doc).find("[name=\\"" + base + "year\\"]").length) { found = {id: base, form: jQuery(this).closest("form")}; return false; }
					});
				} else {
					jQuery.each(days, function(k, id) {
						var f = jQuery(doc).find("[name=\\"" + id + "day\\"]").first();
						if (f.length) { found = {id: id, form: f.closest("form")}; return false; }
					});
				}
				if (!found) { return; }
				var id = found.id, form = found.form;
				function val(suffix) { return form.find("[name=\\"" + id + suffix + "\\"]").first().val() || ""; }
				function text() {
					var y = val("year"), m = val("month"), d = val("day");
					return "<span class=\\"fa fa-calendar-alt\\"></span> " + ((y && m && d) ? new Date(y + "-" + pad(+m) + "-" + pad(+d) + "T00:00:00").toLocaleDateString(lang) : labels.pickday);
				}
				var chip = jQuery("<a href=\\"#\\" class=\\"nsinfo-period-chip\\"></a>").html(text());
				pencil.hide();
				valuecell.empty().append(chip);
				/* envoie le formulaire du crayon avec les valeurs à modifier */
				function send(set) {
					var params = form.serializeArray(), seen = {};
					jQuery.each(params, function(k, p) { if (set.hasOwnProperty(p.name)) { p.value = set[p.name]; seen[p.name] = 1; } });
					jQuery.each(set, function(name, value) { if (!seen[name]) { params.push({name: name, value: value}); } });
					var url = form.attr("action") ? new URL(form.attr("action"), href).href : href;
					jQuery.post(url, params).always(function() { window.location.reload(); });
				}
				chip.on("click", function(ev) {
					ev.preventDefault();
					var y = val("year"), m = val("month"), d = val("day");
					nsinfoRangePicker(chip[0], {single: true, start: (y && m && d) ? y + "-" + pad(+m) + "-" + pad(+d) : "", workdays: [1, 2, 3, 4, 5, 6, 7], lang: lang, labels: labels, onChange: function(iso) {
						var dt = new Date(iso + "T00:00:00"), set = {};
						set[id + "day"] = dt.getDate(); set[id + "month"] = dt.getMonth() + 1; set[id + "year"] = dt.getFullYear();
						if (/^options_digiloc_.*_end$/.test(id)) { set[id + "hour"] = 23; set[id + "min"] = 59; } else if (/^options_digiloc_/.test(id)) { set[id + "hour"] = 0; set[id + "min"] = 0; }
						chip.html("<span class=\\"fa fa-calendar-alt\\"></span> " + dt.toLocaleDateString(lang) + " \\u2026");
						send(set);
					}});
				});
				/* une date avec heures : l’horloge des heures (pas pour la période des locations, dont les heures sont fixes) */
				if (form.find("[name=\\"" + id + "hour\\"]").length && !/^options_digiloc_/.test(id) && typeof nsinfoTimePicker !== "undefined") {
					function time() { var h = val("hour"), mi = val("min"); return (h === "" || h === "-1") ? "" : pad(+h) + ":" + pad(+(mi === "" || mi === "-1" ? 0 : mi)); }
					var clock = jQuery("<a href=\\"#\\" class=\\"nsinfo-period-chip marginleftonly\\"></a>").html("<span class=\\"fa fa-clock\\"></span> " + (time() || "--:--"));
					valuecell.append(clock);
					clock.on("click", function(ev) {
						ev.preventDefault();
						nsinfoTimePicker(clock[0], {value: time(), lang: lang, step: 1, labels: clockLabels, onChange: function(v) {
							var set = {};
							set[id + "hour"] = (v === "" ? "" : +v.substr(0, 2)); set[id + "min"] = (v === "" ? "" : +v.substr(3, 2));
							clock.html("<span class=\\"fa fa-clock\\"></span> " + (v || "--:--") + " \\u2026");
							send(set);
						}});
					});
				}
			});
		});
	}
	if (card) {
		// Fiches : couples de champs début / fin d’une période (salaires)
		if (carddates.auto) {	/* page d’un module complémentaire : toutes les dates de la page, trouvées à la volée */
			carddates.days = [];
			jQuery("input[id$=\\"day\\"], select[id$=\\"day\\"]").each(function() {
				var base = this.id.replace(/day$/, "");
				if (base && base.indexOf("search_") !== 0 && jQuery("#" + base + "month").length && jQuery("#" + base + "year").length) { carddates.days.push(base); }
			});
		}
		var inform = false;
		jQuery.each(carddates.days, function(k, id) { if (jQuery("#" + id + "day").length) { inform = true; } });
		if (!inform && (carddates.days.length || carddates.auto)) { viewDates(carddates.days, !!carddates.auto); }
		if (carddates.popup) {	/* popups de confirmation : les dates du popup (le contenu reste dans le div dialog-confirm) */
			jQuery("[id^=\\"dialog-confirm\\"]").find("input[id$=\\"day\\"], select[id$=\\"day\\"]").each(function() {
				var base = this.id.replace(/day$/, "");
				if (base && base.indexOf("search_") !== 0 && jQuery("#" + base + "month").length && jQuery("#" + base + "year").length && jQuery.inArray(base, carddates.days) < 0) { carddates.days.push(base); }
			});
		}
		jQuery.each(carddates.pairs, function(k, pair) {
			var start = jQuery("#" + pair[0] + "day"), end = jQuery("#" + pair[1] + "day");
			if (!start.length || !end.length) { return; }
			build(pair[0], pair[1], start.closest("td, div.divsearchfield"), start.closest("form"), end.closest("td, div.divsearchfield"));
		});
		// Fiches : champs d’une seule date (date de paiement, date de valeur des salaires) : un jour choisi avec le calendrier
		jQuery.each(carddates.days, function(k, id) {
			var field = jQuery("#" + id + "day");
			if (!field.length) { return; }
			/* seul le champ de la date est remplacé (les heures, l’horloge, les autres champs de la cellule restent) */
			var input = jQuery("#" + id), box = input.closest("div.divfordateinput");
			var widgets = box.length ? box : (input.is("input") ? input : jQuery("#" + id + "day, #" + id + "month, #" + id + "year").filter("select"));
			if (!widgets.length || widgets.first().data("nsdtoolsrange") || field.closest("td, div.divsearchfield").data("nsdtoolsrange")) { return; }	/* déjà dans un calendrier de période */
			widgets.first().data("nsdtoolsrange", 1);
			var chip = jQuery("<a href=\\"#\\" class=\\"nsinfo-period-chip\\"></a>");
			function text() {
				var d = read(id);
				return "<span class=\\"fa fa-calendar-alt\\"></span> " + (d ? new Date(d + "T00:00:00").toLocaleDateString(lang) : labels.pickday);
			}
			widgets.hide();
			widgets.first().before(chip.html(text()));
			jQuery("#" + id + "ButtonNow").on("click", function() { setTimeout(function() { chip.html(text()); }, 50); });	/* lien « Maintenant » de Dolibarr */
			chip.on("click", function(ev) {
				ev.preventDefault();
				nsinfoRangePicker(chip[0], {single: true, start: read(id), workdays: [1, 2, 3, 4, 5, 6, 7], lang: lang, labels: labels, onChange: function(d) {
					jQuery("#" + id).trigger("focus");	/* les pages gardent l’ancienne date au focus (pour déplacer la date de fin avec la date de début) */
					write(id, d);
					jQuery("#" + id).trigger("change");
					chip.html(text());
					if (/^(set|update_extras)/.test(field.closest("form").find("input[name=action]").val() || "")) { field.closest("form").trigger("submit"); }
				}});
			});
		});
		return;
	}
	jQuery("form [id^=\\"search_\\"][id$=\\"startday\\"], form [id^=\\"search_\\"][id$=\\"start_day\\"], form [id^=\\"search_\\"][id$=\\"fromday\\"], form [id^=\\"search_\\"][id$=\\"from_day\\"]").each(function() {
		var startid = this.id.replace(/day$/, ""), endid = startid.replace(/_dtstart(_?)$/, "_dtend$1").replace(/_start(_?)$/, "_end$1").replace(/_from(_?)$/, "_to$1");
		if (jQuery("#" + endid + "day").length === 0) { return; }
		build(startid, endid, jQuery(this).closest("td, div.divsearchfield"), jQuery(this).closest("form"), null);
	});
});
</script>';
	}

}
