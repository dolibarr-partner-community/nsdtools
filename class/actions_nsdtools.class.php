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
	 * Objets dont les lignes peuvent être dupliquées (picto « Dupliquer la ligne », option NSDTOOLS_DUPLINE) : propales, commandes et factures
	 * clients et fournisseurs
	 *
	 * @var string[]
	 */
	public static $duplineelements = array('propal', 'commande', 'facture', 'supplier_proposal', 'order_supplier', 'invoice_supplier');



	/**
	 * Page affichée dans l'application installable du module nspwadolibarr (fonction nsdtoolsfw_nsinfoIsPwaApp() du framework NSINFO)
	 *
	 * @return bool
	 */
	private function nsinfoPwaApp()
	{
		if (!function_exists('nsdtoolsfw_nsinfoIsPwaApp')) {
			dol_include_once('/nsdtools/framework/lib/nsdtoolsfw.lib.php');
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
		if (!$this->isHideDescEnabled($obj) && !getDolGlobalInt('NSDTOOLS_DELETELINES') && !getDolGlobalInt('NSDTOOLS_DUPLINE', 1) && !getDolGlobalInt('NSDTOOLS_DUPLINES', 1) && !getDolGlobalInt('NSDTOOLS_COPYLINES', 1)) {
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
	 * Indique si les lignes peuvent être dupliquées (picto « Dupliquer la ligne » au-dessus du crayon) : option générale de la configuration
	 * (activée par défaut), propales, commandes et factures clients et fournisseurs (pas les modèles de factures récurrentes ni les
	 * expéditions / réceptions), objet brouillon (pas une facture de situation) et droit de modifier l'objet
	 *
	 * @param	array<string,mixed>	$obj		Définition de l'objet
	 * @param	CommonObject		$object		Objet
	 * @return	bool
	 */
	private function canDuplicateLine($obj, $object)
	{
		return getDolGlobalInt('NSDTOOLS_DUPLINE', 1) && in_array($object->element, self::$duplineelements) && $this->isDraft($object)
			&& empty($object->situation_cycle_ref) && $this->canModify($obj);
	}

	/**
	 * Indique si les lignes cochées peuvent être dupliquées toutes ensemble (picto dans l'en-tête de la colonne des cases à cocher) : option
	 * générale de la configuration (activée par défaut), mêmes objets et mêmes conditions que la duplication d'une ligne. Factures fournisseurs :
	 * pas quand le module nsaddeinvoicing fournit ses propres cases à cocher (comme la suppression groupée).
	 *
	 * @param	array<string,mixed>	$obj		Définition de l'objet
	 * @param	CommonObject		$object		Objet
	 * @return	bool
	 */
	private function canDuplicateLines($obj, $object)
	{
		if (isset($object->element) && $object->element == 'invoice_supplier' && isModEnabled('nsaddeinvoicing')) {
			return false;
		}

		return getDolGlobalInt('NSDTOOLS_DUPLINES', 1) && in_array($object->element, self::$duplineelements) && $this->isDraft($object)
			&& empty($object->situation_cycle_ref) && $this->canModify($obj);
	}

	/**
	 * Duplique UNE ligne de l'objet brouillon (sans transaction ni recalcul : voir duplicateLines()) : copie complète de la ligne (produit,
	 * libellé, description, prix, quantité, TVA, remise, dates, unité, prix d'achat, attributs supplémentaires, libellé enregistré par le module)
	 * placée juste sous la ligne d'origine, les lignes suivantes étant décalées d'une position. Les lignes de remise (remise fixe ou acompte
	 * imputé), que Dolibarr ne permet pas de modifier non plus, sont ignorées.
	 *
	 * @param	array<string,mixed>	$obj		Définition de l'objet
	 * @param	CommonObject		$object		Objet
	 * @param	int					$lineid		Identifiant de la ligne à copier (ligne de l'objet)
	 * @return	int								Identifiant de la nouvelle ligne, 0 si la ligne est ignorée (remise), <0 si erreur ($this->error)
	 */
	private function duplicateOneLine($obj, $object, $lineid)
	{
		global $langs, $user;

		$source = null;
		foreach ($object->lines as $l) {
			if ((int) $l->id == (int) $lineid) {
				$source = $l;
				break;
			}
		}
		if (!$source) {
			$this->error = $langs->trans('NsdtoolsDupLineNotFound');
			return -1;
		}
		if ((((int) $source->info_bits) & 2) == 2 || !empty($source->fk_remise_except)) {
			return 0;
		}

		// Ligne relue dans sa propre classe (tous les champs que insert() enregistre, rang à jour après les copies précédentes), avec ses
		// attributs supplémentaires
		$classname = get_class($source);
		$line = new $classname($this->db);
		if (!method_exists($line, 'fetch') || !method_exists($line, 'insert') || $line->fetch((int) $lineid) <= 0) {
			$this->error = $langs->trans('NsdtoolsDupLineNotFound');
			return -1;
		}
		$line->fetch_optionals();
		// Champs que insert() enregistre mais que fetch() de certaines lignes ne recharge pas (types des taxes locales des lignes clients, ligne
		// parente, code TVA et devise des lignes fournisseurs) : repris de la ligne chargée par la fiche
		foreach (array('localtax1_type', 'localtax2_type', 'fk_parent_line', 'vat_src_code', 'fk_multicurrency', 'multicurrency_code') as $field) {
			if (empty($line->$field) && !empty($source->$field)) {
				$line->$field = $source->$field;
			}
		}
		$rang = (int) $line->rang;

		// Lignes suivantes décalées d'une position : la copie prend la place juste sous la ligne d'origine
		if ($rang > 0) {
			$sql = "UPDATE ".MAIN_DB_PREFIX.$object->table_element_line." SET rang = rang + 1";
			$sql .= " WHERE ".$object->fk_element." = ".((int) $object->id)." AND rang > ".$rang;
			if (!$this->db->query($sql)) {
				$this->error = $this->db->lasterror();
				return -1;
			}
		}

		$line->id = 0;
		$line->rowid = 0;
		$line->{$object->fk_element} = $object->id;
		$line->rang = ($rang > 0 ? $rang + 1 : 0);
		$line->fk_remise_except = 0;
		$line->origin = '';
		$line->origin_id = 0;
		$line->fk_prev_id = 0;
		$line->context['createfromclone'] = 'createfromclone';
		$result = ($line instanceof OrderLine) ? $line->insert($user) : $line->insert();
		if ($result <= 0) {
			$this->error = $line->error.(!empty($line->errors) ? ' '.implode(', ', $line->errors) : '');
			return -1;
		}
		$newid = (int) $line->id;

		// Libellé de la ligne enregistré par le module (commandes et factures fournisseurs) : recopié
		if (!empty($obj['labelsql'])) {
			$resql = $this->db->query("SELECT label FROM ".MAIN_DB_PREFIX.$object->table_element_line." WHERE rowid = ".((int) $lineid));
			$row = $resql ? $this->db->fetch_object($resql) : null;
			if ($row && (string) $row->label !== '' && $this->saveLineLabel($object, $newid, (string) $row->label) < 0) {
				$this->error = $object->error;
				return -1;
			}
		}

		return $newid;
	}

	/**
	 * Duplique une ou plusieurs lignes de l'objet brouillon, chaque copie juste sous sa ligne d'origine, puis recalcule les totaux et
	 * régénère le document, tout ou rien (en cas d'erreur, aucune ligne n'est copiée). Seulement les lignes de cet objet.
	 *
	 * @param	array<string,mixed>	$obj		Définition de l'objet
	 * @param	CommonObject		$object		Objet
	 * @param	int[]				$lineids	Identifiants des lignes à copier
	 * @return	int								Identifiant de la première copie, 0 si rien n'est copié, <0 si erreur
	 */
	private function duplicateLines($obj, $object, $lineids)
	{
		global $langs;

		if (empty($object->fk_element) || empty($object->table_element_line)) {
			setEventMessages($langs->trans('NsdtoolsDupLineNotFound'), null, 'errors');
			return -1;
		}
		// Lignes de cet objet seulement, dans l'ordre de la fiche
		$wanted = array();
		foreach ($lineids as $lineid) {
			if ((int) $lineid > 0) {
				$wanted[(int) $lineid] = 1;
			}
		}
		$todo = array();
		foreach ($object->lines as $l) {
			if (isset($wanted[(int) $l->id])) {
				$todo[] = (int) $l->id;
			}
		}
		if (empty($todo)) {
			setEventMessages($langs->trans(count($wanted) ? 'NsdtoolsDupLineNotFound' : 'NsdtoolsNoLineSelected'), null, 'warnings');
			return 0;
		}

		$first = 0;
		$nbdone = 0;
		$nbskip = 0;
		$this->db->begin();
		foreach ($todo as $lineid) {
			$newid = $this->duplicateOneLine($obj, $object, $lineid);
			if ($newid < 0) {
				$this->db->rollback();
				setEventMessages($this->error, null, 'errors');
				return -1;
			}
			if ($newid == 0) {
				$nbskip++;
				continue;
			}
			$nbdone++;
			$first = ($first ? $first : $newid);
		}
		if ($nbdone && $object->update_price(1) < 0) {
			$this->db->rollback();
			setEventMessages($object->error, $object->errors, 'errors');
			return -1;
		}
		$this->db->commit();

		if ($nbskip) {
			setEventMessages($langs->trans('NsdtoolsDupLineDiscount'), null, 'warnings');
		}
		if ($nbdone) {
			$this->regenerateDocument($object);
			setEventMessages($nbdone > 1 ? $langs->trans('NsdtoolsDupLinesDone', $nbdone) : $langs->trans('NsdtoolsDupLineDone'), null, 'mesgs');
		}

		return $first;
	}

	/**
	 * Indique si les lignes cochées peuvent être copiées vers un autre document brouillon du même type (picto sous la corbeille, dans l'en-tête
	 * de la colonne des cases à cocher) : option générale de la configuration (activée par défaut), propales, commandes et factures clients et
	 * fournisseurs, quel que soit le statut du document d'origine, droit de modifier ce type de document. Factures fournisseurs : pas quand le
	 * module nsaddeinvoicing fournit ses propres cases à cocher.
	 *
	 * @param	array<string,mixed>	$obj		Définition de l'objet
	 * @param	CommonObject		$object		Objet
	 * @return	bool
	 */
	private function canCopyLines($obj, $object)
	{
		if (isset($object->element) && $object->element == 'invoice_supplier' && isModEnabled('nsaddeinvoicing')) {
			return false;
		}
		$targets = nsdtoolsCopyTargets();

		return getDolGlobalInt('NSDTOOLS_COPYLINES', 1) && isset($targets[$object->element]) && empty($object->situation_cycle_ref) && $this->canModify($obj);
	}

	/**
	 * Copie les lignes cochées vers un autre document brouillon du même type (choisi dans la popup), à la fin de ses lignes, par la méthode addline()
	 * de Dolibarr (totaux, taxes locales et devise du document cible calculés comme pour une ligne ajoutée sur sa fiche), tout ou rien.
	 * Prix : « keep » garde le prix unitaire, la remise et la TVA de chaque ligne ; « recalc » recalcule les lignes de produits selon le tiers du
	 * document cible (prix de vente : niveau de prix, prix client, TVA, remise du client ; document fournisseur : meilleur prix d'achat du
	 * fournisseur cible), en gardant le prix de la ligne quand aucun prix n'est trouvé ; les lignes libres gardent leur prix.
	 * Lignes de remise (remise fixe, acompte imputé) ignorées.
	 *
	 * @param	array<string,mixed>	$obj		Définition de l'objet
	 * @param	CommonObject		$object		Document d'origine
	 * @return	void
	 */
	private function copyLines($obj, $object)
	{
		global $langs, $mysoc, $user;

		$targets = nsdtoolsCopyTargets();
		$def = $targets[$object->element];
		$targetid = GETPOSTINT('nsdtools_targetid');
		$mode = (GETPOST('nsdtools_pricemode', 'aZ09') == 'recalc' ? 'recalc' : 'keep');

		// Document cible : même type, brouillon, même entité, autre que le document d'origine
		require_once DOL_DOCUMENT_ROOT.$def['file'];
		$classname = $def['class'];
		$target = new $classname($this->db);
		if ($targetid <= 0 || $targetid == (int) $object->id || $target->fetch($targetid) <= 0 || !$this->isDraft($target) || !empty($target->situation_cycle_ref)
			|| !in_array((int) $target->entity, array_map('intval', explode(',', getEntity($def['entity']))))
			|| (!empty($user->socid) && (int) $target->socid != (int) $user->socid)) {
			setEventMessages($langs->trans('NsdtoolsCopyLinesBadTarget'), null, 'errors');
			return;
		}
		$target->fetch_thirdparty();
		if (empty($target->thirdparty) || !is_object($target->thirdparty)) {
			setEventMessages($langs->trans('NsdtoolsCopyLinesBadTarget'), null, 'errors');		// Tiers du document cible nécessaire (TVA, prix)
			return;
		}

		// Lignes cochées de ce document seulement, dans l'ordre de la fiche
		$wanted = array();
		foreach (GETPOST('nsdtools_lineids', 'array') as $lineid) {
			if ((int) $lineid > 0) {
				$wanted[(int) $lineid] = 1;
			}
		}
		$sources = array();
		foreach ($object->lines as $l) {
			if (isset($wanted[(int) $l->id])) {
				$sources[] = $l;
			}
		}
		if (empty($sources)) {
			setEventMessages($langs->trans('NsdtoolsNoLineSelected'), null, 'warnings');
			return;
		}

		// Vendeur / acheteur du document cible (TVA, taxes locales, prix)
		$seller = $def['supplier'] ? $target->thirdparty : $mysoc;
		$buyer = $def['supplier'] ? $mysoc : $target->thirdparty;
		if ($mode == 'recalc') {
			require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
			if ($def['supplier']) {
				require_once DOL_DOCUMENT_ROOT.'/fourn/class/fournisseur.product.class.php';
			}
		}

		$nbdone = 0;
		$nbskip = 0;
		$this->db->begin();
		foreach ($sources as $source) {
			if ((((int) $source->info_bits) & 2) == 2 || !empty($source->fk_remise_except)) {
				$nbskip++;
				continue;
			}
			// Ligne relue dans sa propre classe, avec ses attributs supplémentaires
			$lineclass = get_class($source);
			$line = new $lineclass($this->db);
			if (!method_exists($line, 'fetch') || $line->fetch((int) $source->id) <= 0) {
				$line = $source;
			}
			$line->fetch_optionals();
			foreach (array('localtax1_type', 'localtax2_type', 'vat_src_code', 'ref_supplier', 'ref_fourn', 'fk_fournprice', 'pa_ht') as $field) {
				if (empty($line->$field) && !empty($source->$field)) {
					$line->$field = $source->$field;
				}
			}
			$label = isset($line->label) ? (string) $line->label : '';
			if (!empty($obj['labelsql'])) {
				$resql = $this->db->query("SELECT label FROM ".MAIN_DB_PREFIX.$object->table_element_line." WHERE rowid = ".((int) $source->id));
				$row = $resql ? $this->db->fetch_object($resql) : null;
				if ($row) {
					$label = (string) $row->label;
				}
			}

			// Prix : ceux de la ligne, puis recalcul éventuel selon le tiers du document cible
			$fk_product = (int) $line->fk_product;
			$qty = (float) $line->qty;
			$pu_ht = (float) $line->subprice;
			$pu_ttc = 0;
			$pbt = 'HT';
			$remise = (float) $line->remise_percent;
			$tva = (string) $line->tva_tx;
			$vatcode = (string) (isset($line->vat_src_code) ? $line->vat_src_code : '');
			$infobits = ((int) $line->info_bits) & 1;		// TVA non perçue récupérable (NPR)
			$refsupplier = (string) (!empty($line->ref_supplier) ? $line->ref_supplier : (!empty($line->ref_fourn) ? $line->ref_fourn : ''));
			$fkprodfournprice = 0;
			if ($mode == 'recalc' && $fk_product > 0) {
				if ($def['supplier']) {
					$pf = new ProductFournisseur($this->db);
					$pf->find_min_price_product_fournisseur($fk_product, $qty, (int) $target->socid);
					if (!empty($pf->product_fourn_price_id)) {
						$pu_ht = (float) $pf->fourn_unitprice;
						$remise = (float) $pf->fourn_remise_percent;
						$refsupplier = (string) $pf->ref_supplier;
						$fkprodfournprice = (int) $pf->product_fourn_price_id;
					}
					$tva = (string) get_default_tva($seller, $buyer, $fk_product);
					$vatcode = '';
					$infobits = get_default_npr($seller, $buyer, $fk_product) ? 1 : 0;
				} else {
					$prod = new Product($this->db);
					if ($prod->fetch($fk_product) > 0) {
						$prices = $prod->getSellPrice($seller, $buyer, 0);
						$pbt = (!empty($prices['price_base_type']) ? $prices['price_base_type'] : 'HT');
						$pu_ht = (float) $prices['pu_ht'];
						$pu_ttc = (float) $prices['pu_ttc'];
						$tva = (string) $prices['tva_tx'];
						$vatcode = '';
						$infobits = !empty($prices['tva_npr']) ? 1 : 0;
						$remise = (float) (!empty($target->thirdparty->remise_percent) ? $target->thirdparty->remise_percent : 0);
					}
				}
			}
			$txtva = $tva.($vatcode !== '' ? ' ('.$vatcode.')' : '');
			$lt1 = get_localtax($tva, 1, $buyer, $seller);
			$lt2 = get_localtax($tva, 2, $buyer, $seller);
			if ($def['supplier']) {
				$lt1 = get_localtax($tva, 1, $mysoc, $target->thirdparty);
				$lt2 = get_localtax($tva, 2, $mysoc, $target->thirdparty);
			}
			$desc = (string) $line->desc;
			$type = (int) $line->product_type;
			$special = (int) $line->special_code;
			$dstart = !empty($line->date_start) ? $line->date_start : '';
			$dend = !empty($line->date_end) ? $line->date_end : '';
			$fkunit = !empty($line->fk_unit) ? $line->fk_unit : null;
			$fkfournprice = !empty($line->fk_fournprice) ? (int) $line->fk_fournprice : 0;
			$paht = (float) (isset($line->pa_ht) ? $line->pa_ht : 0);
			$options = (isset($line->array_options) && is_array($line->array_options)) ? $line->array_options : array();

			switch ($object->element) {
				case 'propal':
					$res = $target->addline($desc, $pu_ht, $qty, $txtva, $lt1, $lt2, $fk_product, $remise, $pbt, $pu_ttc, $infobits, $type, -1, $special, 0, $fkfournprice, $paht, $label, $dstart, $dend, $options, $fkunit);
					break;
				case 'commande':
					$res = $target->addline($desc, $pu_ht, $qty, $txtva, $lt1, $lt2, $fk_product, $remise, $infobits, 0, $pbt, $pu_ttc, $dstart, $dend, $type, -1, $special, 0, $fkfournprice, $paht, $label, $options, $fkunit);
					break;
				case 'facture':
					$res = $target->addline($desc, $pu_ht, $qty, $txtva, $lt1, $lt2, $fk_product, $remise, $dstart, $dend, 0, $infobits, 0, $pbt, $pu_ttc, $type, -1, $special, '', 0, 0, $fkfournprice, $paht, $label, $options, 100, 0, $fkunit);
					break;
				case 'supplier_proposal':
					$res = $target->addline($desc, $pu_ht, $qty, $txtva, $lt1, $lt2, $fk_product, $remise, $pbt, $pu_ttc, $infobits, $type, -1, $special, 0, ($fkprodfournprice ? $fkprodfournprice : $fkfournprice), $paht, $label, $options, $refsupplier, $fkunit, '', 0, 0, ($dstart ? $dstart : 0), ($dend ? $dend : 0));
					break;
				case 'order_supplier':
					$res = $target->addline($desc, $pu_ht, $qty, $txtva, $lt1, $lt2, $fk_product, $fkprodfournprice, $refsupplier, $remise, $pbt, $pu_ttc, $type, $infobits, 0, ($dstart ? $dstart : null), ($dend ? $dend : null), $options, $fkunit);
					break;
				case 'invoice_supplier':
					$res = $target->addline($desc, ($pbt == 'TTC' ? $pu_ttc : $pu_ht), $txtva, $lt1, $lt2, $qty, $fk_product, $remise, ($dstart ? $dstart : 0), ($dend ? $dend : 0), 0, $infobits, $pbt, $type, -1, 0, $options, $fkunit, 0, 0, $refsupplier, $special);
					break;
				default:
					$res = -1;
			}
			if ($res <= 0) {
				$this->db->rollback();
				// Certaines classes renvoient l'échec sans message (document qui n'est plus brouillon)
				setEventMessages($target->error !== '' && $target->error !== null ? $target->error : $langs->trans('NsdtoolsCopyLinesBadTarget'), $target->errors, 'errors');
				return;
			}
			$newlineid = (!empty($target->line) && !empty($target->line->id)) ? (int) $target->line->id : (int) $res;
			// Libellé de la ligne enregistré par le module (commandes et factures fournisseurs) : recopié
			if (!empty($obj['labelsql']) && $label !== '' && $newlineid > 0 && $this->saveLineLabel($target, $newlineid, $label) < 0) {
				$this->db->rollback();
				setEventMessages($target->error, null, 'errors');
				return;
			}
			$nbdone++;
		}
		$this->db->commit();

		if ($nbskip) {
			setEventMessages($langs->trans('NsdtoolsDupLineDiscount'), null, 'warnings');
		}
		if ($nbdone) {
			$this->regenerateDocument($target);
			// Lien vers le document cible ajouté après la traduction (trans() échappe le HTML)
			setEventMessages(str_replace('__REF__', $target->getNomUrl(1), $langs->trans('NsdtoolsCopyLinesDone', $nbdone, '__REF__')), null, 'mesgs');
		}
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

		if ($action == 'nsdtools_dupline') {
			if (!$this->canDuplicateLine($obj, $object)) {
				accessforbidden();
			}
			$langs->load('nsdtools@nsdtools');
			$newid = 0;
			if (GETPOST('token', 'alpha') !== currentToken()) {
				$langs->load('errors');
				setEventMessages($langs->trans('ErrorBadValueForParameter', 'token', 'token'), null, 'errors');
			} else {
				$newid = $this->duplicateLines($obj, $object, array(GETPOSTINT('lineid')));
			}
			// Page rouverte à la même position de défilement (page_y, comme Dolibarr après la modification d'une ligne)
			header('Location: '.$url.(GETPOSTINT('page_y') > 0 ? '&page_y='.GETPOSTINT('page_y') : ''));
			exit;
		}

		// Lignes cochées dupliquées toutes ensemble (picto de l'en-tête de la colonne des cases à cocher)
		if ($action == 'nsdtools_duplines') {
			if (!$this->canDuplicateLines($obj, $object)) {
				accessforbidden();
			}
			$langs->load('nsdtools@nsdtools');
			$newid = 0;
			if (GETPOST('token', 'alpha') !== currentToken()) {
				$langs->load('errors');
				setEventMessages($langs->trans('ErrorBadValueForParameter', 'token', 'token'), null, 'errors');
			} else {
				$newid = $this->duplicateLines($obj, $object, array_map('intval', GETPOST('nsdtools_lineids', 'array')));
			}
			// Page rouverte à la même position de défilement (page_y, comme Dolibarr après la modification d'une ligne)
			header('Location: '.$url.(GETPOSTINT('page_y') > 0 ? '&page_y='.GETPOSTINT('page_y') : ''));
			exit;
		}

		// Lignes cochées copiées vers un autre document brouillon du même type (popup de choix du document)
		if ($action == 'nsdtools_copylines') {
			if (!$this->canCopyLines($obj, $object)) {
				accessforbidden();
			}
			$langs->loadLangs(array('nsdtools@nsdtools', 'errors'));
			if (GETPOST('token', 'alpha') !== currentToken()) {
				setEventMessages($langs->trans('ErrorBadValueForParameter', 'token', 'token'), null, 'errors');
			} else {
				$this->copyLines($obj, $object);
			}
			header('Location: '.$url.(GETPOSTINT('page_y') > 0 ? '&page_y='.GETPOSTINT('page_y') : ''));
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

		// Lignes supprimables et / ou duplicables toutes ensemble : première colonne avec le numéro et une case à cocher, dans son en-tête la
		// corbeille (suppression) et le picto de duplication des lignes cochées
		$candel = $this->canDeleteLines($obj, $object);
		$candup = $this->canDuplicateLines($obj, $object);
		$cancopy = $this->canCopyLines($obj, $object);
		if (($candel || $candup || $cancopy) && $action != 'selectlines') {
			print '<form id="nsdtools_delform" method="POST" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?id='.((int) $object->id).'" class="hideobject" style="display: none;">';
			print '<input type="hidden" name="token" value="'.newToken().'">';
			print '<input type="hidden" name="action" value="nsdtools_deletelines">';
			print '</form>';
			$delhtml = $candel ? '<a href="#" id="nsdtools_dellines_btn" class="nsdtools-dellines" title="'.dol_escape_htmltag($langs->trans('NsdtoolsDeleteLinesTooltip')).'">'.img_picto('', 'delete').'</a>' : '';
			$duphtml = '';
			if ($candup) {
				if (!function_exists('nsdtoolsfw_nsinfoFaIcon')) {
					dol_include_once('/nsdtools/framework/lib/nsdtoolsfw.lib.php');
				}
				$dupicon = function_exists('nsdtoolsfw_nsinfoFaIcon') ? nsdtoolsfw_nsinfoFaIcon('clone', '#2E9E5B', 'regular') : '<span class="fa fa-clone" style="color: #2E9E5B;"></span>';
				$duphtml = '<a href="#" id="nsdtools_duplines_btn" class="nsdtools-duplines" title="'.dol_escape_htmltag($langs->trans('NsdtoolsDupLinesTooltip')).'">'.$dupicon.'</a>';
			}
			// Corbeille à la place des numéros de ligne (alignés dessous) ; sans corbeille, le picto de duplication prend sa place
			$headhtml = '<input type="checkbox" id="nsdtools_checkall" class="nsdtools-check" title="'.dol_escape_htmltag($langs->trans('NsdtoolsCheckAll')).'">'
				.'<span class="nsdtools-col2">'.($candel ? $delhtml : $duphtml).'</span>'.($candel && $duphtml ? '<span class="nsdtools-col3">'.$duphtml.'</span>' : '');
			// Copie vers un autre document : picto sur une seconde ligne, sous la corbeille et la duplication, et popup de choix du document
			$copycfg = null;
			if ($cancopy) {
				if (!function_exists('nsdtoolsfw_nsinfoFaIcon')) {
					dol_include_once('/nsdtools/framework/lib/nsdtoolsfw.lib.php');
				}
				$copyicon = function_exists('nsdtoolsfw_nsinfoFaIcon') ? nsdtoolsfw_nsinfoFaIcon('file-export', '#22A7D8') : '<span class="fa fa-file-export" style="color: #22A7D8;"></span>';
				$headhtml .= '<div class="nsdtools-colrow2"><a href="#" id="nsdtools_copylines_btn" class="nsdtools-copylines" title="'.dol_escape_htmltag($langs->trans('NsdtoolsCopyLinesTooltip')).'">'.$copyicon.'</a></div>';
				print '<div id="nsdtools_copypopup" title="'.dol_escape_htmltag($langs->trans('NsdtoolsCopyLinesTooltip')).'" style="display: none;">';
				print '<input type="text" id="nsdtools_copysearch" class="minwidth300 maxwidth100onsmartphone" autocomplete="off" placeholder="'.dol_escape_htmltag($langs->trans('NsdtoolsCopyLinesSearch')).'">';
				print '<div id="nsdtools_copyresults" class="nsdtools-copyresults"></div>';
				print '<div class="nsdtools-copymode">';
				print '<label><input type="radio" name="nsdtools_copymode" value="keep" checked> '.dol_escape_htmltag($langs->trans('NsdtoolsCopyLinesKeepPrices')).'</label><br>';
				print '<label><input type="radio" name="nsdtools_copymode" value="recalc"> '.dol_escape_htmltag($langs->trans('NsdtoolsCopyLinesRecalcPrices')).'</label>';
				print '</div>';
				print '</div>';
				$copycfg = array(
					'url' => dol_buildpath('/nsdtools/ajax/copylines_targets.php', 1),
					'token' => newToken(),
					'element' => $object->element,
					'exclude' => (int) $object->id,
					'none' => $langs->transnoentitiesnoconv('NsdtoolsCopyLinesNoTarget'),
					'validate' => $langs->transnoentitiesnoconv('Validate'),
					'cancel' => $langs->transnoentitiesnoconv('Cancel'),
				);
			}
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
	// Corbeille et duplication affichées seulement si une ligne est cochée (leur place est gardée pour que les numéros restent alignés dessous)
	var nsdtoolsShowBin = function() {
		var nb = $("input.nsdtools-linecheck:checked").length;
		$("#nsdtools_dellines_btn, #nsdtools_duplines_btn, #nsdtools_copylines_btn").css("visibility", nb ? "visible" : "hidden");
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
			$("#nsdtools_delform input[name=action]").val("nsdtools_deletelines");
			$("#nsdtools_delform").submit();
		}
		return false;
	});
	// Duplication des lignes cochées, sans confirmation : chaque copie juste sous la ligne copiée
	$("#nsdtools_duplines_btn").on("click", function(e) {
		e.preventDefault();
		if (!$("input.nsdtools-linecheck:checked").length) {
			alert(nonemsg);
			return false;
		}
		$(this).css("pointer-events", "none");
		$("#nsdtools_delform input[name=page_y]").remove();
		$("<input type=\"hidden\" name=\"page_y\">").val(Math.round($(document).scrollTop())).appendTo("#nsdtools_delform");
		$("#nsdtools_delform input[name=action]").val("nsdtools_duplines");
		$("#nsdtools_delform").submit();
		return false;
	});
	// Copie des lignes cochées vers un autre document brouillon du même type : popup avec recherche du document et choix des prix
	var copycfg = '.json_encode($copycfg).';
	if (copycfg) {
		var copytimer = null, copyseq = 0;
		var copyload = function() {
			var box = $("#nsdtools_copyresults"), seq = ++copyseq;
			$.getJSON(copycfg.url, {element: copycfg.element, exclude: copycfg.exclude, search: $("#nsdtools_copysearch").val(), token: copycfg.token}, function(data) {
				if (seq !== copyseq) { return; }	/* réponse d une recherche plus ancienne : ignorée */
				box.empty();
				if (!data || !data.items || !data.items.length) {
					box.append($("<div class=\"opacitymedium\"></div>").text(copycfg.none));
				} else {
					$.each(data.items, function(i, it) {
						var lab = $("<label class=\"nsdtools-copyitem\"></label>");
						lab.append($("<input type=\"radio\" name=\"nsdtools_copytarget\">").val(it.id)).append(" ").append($("<strong></strong>").text(it.ref));
						var more = [it.refthird, it.thirdparty].filter(function(v) { return v; }).join(" - ");
						if (more) { lab.append(" ").append($("<span class=\"opacitymedium\"></span>").text(more)); }
						box.append(lab);
					});
				}
				copystate();
			}).fail(function() {
				if (seq !== copyseq) { return; }
				box.empty().append($("<div class=\"opacitymedium\"></div>").text(copycfg.none));
				copystate();
			});
		};
		var copystate = function() {
			$(".nsdtools-copyok").prop("disabled", !$("input[name=nsdtools_copytarget]:checked").length).toggleClass("ui-state-disabled", !$("input[name=nsdtools_copytarget]:checked").length);
		};
		$(document).on("change", "input[name=nsdtools_copytarget]", copystate);
		$("#nsdtools_copysearch").on("input", function() {
			clearTimeout(copytimer);
			copytimer = setTimeout(copyload, 300);
		});
		$("#nsdtools_copylines_btn").on("click", function(e) {
			e.preventDefault();
			if (!$("input.nsdtools-linecheck:checked").length) {
				alert(nonemsg);
				return false;
			}
			$("#nsdtools_copypopup").dialog({
				modal: true, width: 560, resizable: false,
				open: function() { copyload(); $("#nsdtools_copysearch").trigger("focus"); },
				buttons: [
					{text: copycfg.validate, "class": "nsdtools-copyok", click: function() {
						var target = $("input[name=nsdtools_copytarget]:checked").val();
						if (!target) { return; }
						var form = $("#nsdtools_delform");
						form.find("input[name=nsdtools_targetid], input[name=nsdtools_pricemode], input[name=page_y]").remove();
						$("<input type=\"hidden\" name=\"nsdtools_targetid\">").val(target).appendTo(form);
						$("<input type=\"hidden\" name=\"nsdtools_pricemode\">").val($("input[name=nsdtools_copymode]:checked").val()).appendTo(form);
						$("<input type=\"hidden\" name=\"page_y\">").val(Math.round($(document).scrollTop())).appendTo(form);
						form.find("input[name=action]").val("nsdtools_copylines");
						$(".nsdtools-copyok").prop("disabled", true);
						form.submit();
					}},
					{text: copycfg.cancel, click: function() { $(this).dialog("close"); }}
				]
			});
			return false;
		});
	}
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
	 * Carte de l'utilisateur (menu en haut à droite) : bouton d'accès direct à la page des modules, pour les
	 * administrateurs (option NSDTOOLS_ADMINMODULES_LINK, désactivée par défaut). Le picto (engrenage) est placé par
	 * script à gauche du nom de l'utilisateur ; sans script il reste dans le corps de la carte.
	 *
	 * @param	array			$parameters		Paramètres du hook
	 * @param	CommonObject	$object			Objet courant
	 * @param	string			$action			Action courante
	 * @param	HookManager		$hookmanager	Gestionnaire de hooks
	 * @return	int								0
	 */
	public function printTopRightMenuLoginDropdownBody($parameters, &$object, &$action, $hookmanager)
	{
		global $langs, $user;

		if (!getDolGlobalInt('NSDTOOLS_ADMINMODULES_LINK') || empty($user->admin)) {
			return 0;
		}
		dol_include_once('/nsdtools/framework/lib/nsdtoolsfw.lib.php');
		$langs->load('admin');
		$link = '<a id="nsdtools-adminmodules" href="'.DOL_URL_ROOT.'/admin/modules.php?mainmenu=home" class="classfortooltip paddingright" style="color: inherit;" title="'.dol_escape_htmltag($langs->trans('ModulesSetup')).'">'
			.nsdtoolsfw_nsinfoFaIcon('gear').'</a>';
		$this->resprints = '<div class="nsdtools-adminmodules-wrap">'.$link.'</div>'
			.'<script>document.addEventListener("DOMContentLoaded",function(){var a=document.getElementById("nsdtools-adminmodules");if(!a){return;}'
			.'var p=document.querySelector("#topmenu-login-dropdown .user-header p");if(!p){return;}'
			.'var w=a.parentNode;p.insertBefore(document.createTextNode(" "),p.firstChild);p.insertBefore(a,p.firstChild);'
			.'if(w&&!w.children.length){w.parentNode.removeChild(w);}});</script>';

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

		// Fiches : recherche par colonne dans les tableaux « Lier à… » (option NSDTOOLS_LINKTO_SEARCH, activée par défaut)
		print $this->linkToSearchScript();

		// Fiches avec lignes : position de la nouvelle ligne dans la colonne des numéros de ligne
		print $this->addLineRankScript();

		// Fiches avec lignes au statut brouillon : picto « Dupliquer la ligne » au-dessus du crayon de chaque ligne (option NSDTOOLS_DUPLINE)
		print $this->dupLineScript($parameters);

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
	 * Fiches : dans les tableaux « Lier à… » (choix des éléments à lier à la fiche), une ligne de recherche sous les titres, un champ par
	 * colonne (réf., réf. client, montant, société), et boutons Lier / Annuler flottants en bas de l'écran. Filtrage dans le navigateur, sans
	 * recharger la page. Option NSDTOOLS_LINKTO_SEARCH.
	 *
	 * @return	string	HTML (script mis en cache), vide si l'option est désactivée ou si la page n'est pas une fiche
	 */
	protected function linkToSearchScript()
	{
		global $langs;

		if (!getDolGlobalInt('NSDTOOLS_LINKTO_SEARCH', 1) || empty($GLOBALS['user']->id) || !isset($GLOBALS['object']) || !is_object($GLOBALS['object']) || empty($GLOBALS['object']->id)) {
			return '';
		}
		dol_include_once('/nsdtools/lib/nsdtools.lib.php');

		return nsdtoolsScriptTag('js/nsdtools-linkto.js', 'nsdtoolsLinkto', array('clear' => $langs->transnoentitiesnoconv('RemoveFilter')), 'css/nsdtools-linkto.css');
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
	 * Fiches des propales, commandes et factures clients et fournisseurs au statut brouillon : picto « Dupliquer la ligne » (Font Awesome 7, en
	 * couleur) ajouté au-dessus du crayon de chaque ligne modifiable ; un clic copie la ligne juste en dessous (action nsdtools_dupline, voir
	 * duplicateLines()). Pas de picto quand Dolibarr n'affiche pas le crayon (ligne de remise, ligne en cours de modification), ni pendant la
	 * modification d'une ligne. Option NSDTOOLS_DUPLINE (activée par défaut).
	 *
	 * @param	array<string,mixed>	$parameters		Métadonnées du hook (contexte, etc...)
	 * @return	string								HTML (script), vide si l'option est désactivée ou si la fiche ne le permet pas
	 */
	protected function dupLineScript($parameters)
	{
		global $langs;

		$card = (isset($GLOBALS['object']) && is_object($GLOBALS['object'])) ? $GLOBALS['object'] : null;
		$obj = $this->getManagedObject($parameters, $card);
		if (!$obj || !$this->canDuplicateLine($obj, $card) || (isset($GLOBALS['action']) && (string) $GLOBALS['action'] == 'editline')) {
			return '';
		}
		if (!function_exists('nsdtoolsfw_nsinfoFaIcon')) {
			dol_include_once('/nsdtools/framework/lib/nsdtoolsfw.lib.php');
		}
		$langs->load('nsdtools@nsdtools');
		$title = $langs->transnoentitiesnoconv('NsdtoolsDupLine');
		$icon = function_exists('nsdtoolsfw_nsinfoFaIcon') ? nsdtoolsfw_nsinfoFaIcon('clone', '#2E9E5B', 'regular') : '<span class="fa fa-clone" style="color: #2E9E5B;"></span>';
		$url = $_SERVER['PHP_SELF'].'?id='.((int) $card->id).'&action=nsdtools_dupline&token='.newToken().'&lineid=';

		return '<style>a.nsdtools-dupline { display: block; margin-bottom: 4px; } a.nsdtools-dupline:hover { opacity: .7; }</style>
<script>
jQuery(function() {
	var url = '.json_encode($url, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES).', title = "'.dol_escape_js($title).'", icon = "'.dol_escape_js($icon).'";
	jQuery("#tablelines tr[id^=row-] td.linecoledit").each(function() {
		var cell = jQuery(this), edit = cell.find("a.editfielda").first();
		if (!edit.length || cell.find("a.nsdtools-dupline").length) { return; }
		var m = /[?&]lineid=(\\d+)/.exec(edit.attr("href") || "");
		if (!m) { return; }
		jQuery("<a class=\"nsdtools-dupline reposition\"></a>").attr({href: url + m[1], title: title}).html(icon).insertBefore(edit).on("click", function() {
			var y = Math.round(jQuery(document).scrollTop());	/* position de défilement reprise au retour sur la fiche */
			this.href = this.href.replace(/&page_y=\\d+/, "") + (y > 0 ? "&page_y=" + y : "");
		});
	});
});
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
		dol_include_once('/nsdtools/framework/lib/nsdtoolsfw.lib.php');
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

		dol_include_once('/nsdtools/framework/lib/nsdtoolsfw.lib.php');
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
		dol_include_once('/nsdtools/framework/lib/nsdtoolsfw.lib.php');
		$grip = function_exists('nsdtoolsfw_nsinfoFaIcon') ? nsdtoolsfw_nsinfoFaIcon('grip-vertical') : '';
		// Picto du choix « ajuster à la largeur de la page » (Font Awesome 7 du socle NSINFO, sinon Font Awesome de Dolibarr)
		$fiticon = function_exists('nsdtoolsfw_nsinfoFaIcon') ? nsdtoolsfw_nsinfoFaIcon('arrows-left-right-to-line') : '<span class="fa fa-arrows-alt-h"></span>';
		// Cadenas au bout du titre de la liste : liste verrouillée par l'utilisateur (paramètre NSDTOOLS_COLLOCK_<KEY>), colonnes figées dans leur disposition
		$lock = !empty($user->conf->{'NSDTOOLS_COLLOCK_'.$key}) ? 1 : 0;
		$lockicon = function_exists('nsdtoolsfw_nsinfoFaIcon') ? nsdtoolsfw_nsinfoFaIcon($lock ? 'lock' : 'lock-open') : '<span class="fa fa-'.($lock ? 'lock' : 'unlock').'"></span>';
		$cfg = array('grip' => $grip, 'key' => $key, 'lock' => $lock, 'lockicon' => $lockicon, 'locktitle' => dol_escape_htmltag($langs->transnoentities($lock ? 'NsdtoolsColumnLockOn' : 'NsdtoolsColumnLockOff')), 'order' => is_array($saved) ? $saved : array(), 'selleft' => getDolGlobalInt('NSDTOOLS_LISTCOLS_SELLEFT') ? 1 : 0, 'autofit' => (getDolGlobalInt('NSDTOOLS_LISTCOLS_RESIZE') && getDolGlobalInt('NSDTOOLS_LISTCOLS_AUTOFIT')) ? 1 : 0, 'pin' => getDolGlobalInt('NSDTOOLS_LISTCOLS_PIN') ? 1 : 0, 'pinned' => is_array($savedpin) ? array_values($savedpin) : array(), 'hide' => getDolGlobalInt('NSDTOOLS_LISTCOLS_HIDE', 1) ? 1 : 0, 'hidetitle' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnHide')), 'pintitle' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnPin')), 'unpintitle' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnUnpin')), 'resize' => getDolGlobalInt('NSDTOOLS_LISTCOLS_RESIZE') ? 1 : 0, 'widths' => (is_array($savedw) && $savedw) ? $savedw : new stdClass(), 'resizetitle' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnResize')), 'url' => dol_buildpath('/nsdtools/ajax/listcolumns.php', 1), 'token' => newToken(), 'title' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnGrip')), 'reset' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnReset')), 'nofit' => $nofit, 'nofitsaved' => $savednofit, 'fiticon' => $fiticon, 'fittitleon' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnFitOn')), 'fittitleoff' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnFitOff')), 'phone' => $phone, 'phoneicon' => $phoneicon, 'phonetitle' => dol_escape_htmltag($langs->transnoentities($phone ? 'NsdtoolsColumnPhoneOn' : 'NsdtoolsColumnPhoneOff')));

		return nsdtoolsScriptTag('js/nsdtools-lists.js', 'nsdtoolsListCols', $cfg, 'css/nsdtools-lists.css').$toggle;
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

		return nsdtoolsScriptTag('js/nsdtools-dropzone.js', 'nsdtoolsDropzone', $texts, 'css/nsdtools-dropzone.css');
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

		dol_include_once('/nsdtools/framework/lib/nsdtoolsfw.lib.php');
		if (!function_exists('nsdtoolsfw_nsinfoTimePickerLoad') || !is_file(dol_buildpath('/nsdtools/framework/js/modules/timePicker.js', 0))) {
			return '';
		}
		$langs->load('nsdtools@nsdtools');
		$labels = array('ok' => $langs->transnoentities('NsdtoolsClockOk'), 'cancel' => $langs->transnoentities('NsdtoolsClockCancel'), 'now' => $langs->transnoentities('NsdtoolsClockNow'), 'clear' => $langs->transnoentities('NsdtoolsClockClear'));
		$version = trim((string) @file_get_contents(dol_buildpath('/nsdtools/framework/VERSION', 0)));

		$cfg = array('lang' => str_replace('_', '-', $langs->defaultlang), 'labels' => $labels, 'url' => dol_buildpath('/nsdtools/framework/js/modules/timePicker.js', 1).'?v='.urlencode($version));

		return nsdtoolsScriptTag('js/nsdtools-clock.js', 'nsdtoolsClock', $cfg);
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
		dol_include_once('/nsdtools/framework/lib/nsdtoolsfw.lib.php');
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

		dol_include_once('/nsdtools/framework/lib/nsdtoolsfw.lib.php');
		if (!function_exists('nsdtoolsfw_nsinfoRangePickerLoad')) {
			return '';
		}
		$langs->load('nsdtools@nsdtools');
		$labels = array('today' => $langs->transnoentities('NsdtoolsRangeToday'), 'clear' => $langs->transnoentities('NsdtoolsRangeClear'), 'days' => $langs->transnoentities('NsdtoolsRangeDays'), 'from' => $langs->transnoentities('NsdtoolsRangeFrom'), 'to' => $langs->transnoentities('NsdtoolsRangeTo'), 'pick' => $langs->transnoentities('NsdtoolsRangePick'), 'period' => $langs->transnoentities('NsdtoolsRangePeriod'), 'pickday' => $langs->transnoentities('NsdtoolsRangePickDay'));

		$clockloader = (getDolGlobalInt('NSDTOOLS_TIMECLOCK') && function_exists('nsdtoolsfw_nsinfoTimePickerLoad') && is_file(dol_buildpath('/nsdtools/framework/js/modules/timePicker.js', 0))) ? nsdtoolsfw_nsinfoTimePickerLoad() : '';
		$clocklabels = array('ok' => $langs->transnoentities('NsdtoolsClockOk'), 'cancel' => $langs->transnoentities('NsdtoolsClockCancel'), 'now' => $langs->transnoentities('NsdtoolsClockNow'), 'clear' => $langs->transnoentities('NsdtoolsClockClear'));

		$cfg = array('lang' => str_replace('_', '-', $langs->defaultlang), 'labels' => $labels, 'clockLabels' => $clocklabels, 'card' => $card ? 1 : 0, 'carddates' => ($carddates ?: array('pairs' => array(), 'days' => array(), 'submit' => 0)));

		return nsdtoolsfw_nsinfoRangePickerLoad().$clockloader.nsdtoolsScriptTag('js/nsdtools-dates.js', 'nsdtoolsDates', $cfg);
	}

}
