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
 * \brief   Hooks of module Nsdtools.
 *
 * Cards of the customer proposals / orders / invoices and supplier proposals / orders / invoices (see nsdtoolsObjects()),
 * each one with its own options of the setup (NSDTOOLS_<KEY>_...), labels and colors of the buttons common to all the objects :
 * - button to hide / show the descriptions of the product lines for this object only. The choice is stored in the hidden
 *   extrafield nsdtools_hidedesc of the object. When it is set, the options PRODUIT_DESC_IN_FORM /
 *   PRODUIT_DESC_IN_FORM_ACCORDING_TO_DEVICE ("ViewProductDescInFormAbility", setup of products) are forced to 0 for the
 *   current page only : the description is then shown in the tooltip of the product. PDF documents are not changed.
 *   While the descriptions are hidden, the buttons Validate, Clone and Delete are disabled (and the actions refused).
 * - when the descriptions are hidden on a draft object, the columns after the description enabled in the setup (VAT, unit
 *   prices, quantity, unit, discount, buying price) become input fields, saved all together by one button (one updateline()
 *   per modified line, as when a line is modified on the card). Option EDITLINES of the object : input of the lines enabled.
 * - supplier orders and invoices (labelsql) : label of the line saved by the module and loaded on the card and before the PDF.
 */

require_once DOL_DOCUMENT_ROOT.'/core/class/commonhookactions.class.php';
dol_include_once('/nsdtools/lib/nsdtools.lib.php');

/**
 * Class ActionsNsdtools
 */
class ActionsNsdtools extends CommonHookActions
{
	/**
	 * @var DoliDB Database handler.
	 */
	public $db;

	/**
	 * @var string Error code (or message)
	 */
	public $error = '';

	/**
	 * @var string[] Errors
	 */
	public $errors = array();

	/**
	 * @var mixed[] Hook results. Propagated to $hookmanager->resArray for later reuse
	 */
	public $results = array();

	/**
	 * @var ?string String displayed by executeHook() immediately after return
	 */
	public $resprints;

	/**
	 * @var int		Priority of hook (50 is used if value is not defined)
	 */
	public $priority;

	/**
	 * Fields of the lines that can be modified : suffix of the option of the setup (NSDTOOLS_<KEY>_<suffix>), class of the
	 * column of the line (objectline_view.tpl.php), label of the column (for the error messages), append : input field added
	 * at the end of the cell (instead of replacing its content)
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
	 * Actions of the cards refused while the descriptions are hidden (buttons Validate, Clone, Delete)
	 *
	 * @var string[]
	 */
	public static $blockedactions = array('validate', 'confirm_validate', 'valid', 'confirm_valid', 'clone', 'confirm_clone', 'delete', 'confirm_delete', 'ask_deleteinvoice', 'confirm_deleteinvoice');


	/**
	 * Constructor
	 *
	 *  @param	DoliDB	$db      Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Object of the card managed by the module : module of the object enabled, context of the card, button to hide the
	 * descriptions enabled for the object, or deletion of several lines enabled (general option)
	 *
	 * @param	array<string,mixed>	$parameters		Hook metadata (context, etc...)
	 * @param	CommonObject		$object			Object of the card
	 * @return	array<string,mixed>|null			Definition of the object (see nsdtoolsObjects()), null if not managed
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
	 * Return if the user can modify the object (one of the permissions of the object is enough)
	 *
	 * @param	array<string,mixed>	$obj	Definition of the object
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
	 * Return if the object is a draft (also an object back to draft by the button Modify)
	 *
	 * @param	CommonObject	$object		Object
	 * @return	bool
	 */
	private function isDraft($object)
	{
		$status = isset($object->status) ? $object->status : $object->statut;

		return ((int) $status == 0);
	}

	/**
	 * Return if the button to hide the descriptions of the lines is enabled for the object (option of the object)
	 *
	 * @param	array<string,mixed>	$obj	Definition of the object
	 * @return	bool
	 */
	private function isHideDescEnabled($obj)
	{
		return (bool) getDolGlobalInt('NSDTOOLS_'.$obj['key'].'_HIDEDESC');
	}

	/**
	 * Return if the descriptions of the lines are hidden for this object (option of the object enabled and choice of the object)
	 *
	 * @param	array<string,mixed>	$obj		Definition of the object
	 * @param	CommonObject		$object		Object
	 * @return	bool
	 */
	private function isDescHidden($obj, $object)
	{
		return $this->isHideDescEnabled($obj) && !empty($object->array_options['options_nsdtools_hidedesc']);
	}

	/**
	 * Fields of the lines that can be modified : options of the setup of the object enabled and fields available
	 * (unit : units of products used, buying price : customer document, margins module and permission to modify the margins)
	 *
	 * @param	array<string,mixed>	$obj	Definition of the object
	 * @return	string[]					Codes of the fields (keys of $editfields)
	 */
	private function getEditFields($obj)
	{
		global $user;

		$fields = array();
		if (!in_array('edit', $obj['features']) || !nsdtoolsOptionEnabled($obj, 'EDITLINES')) {
			return $fields;		// Input of the lines not available on this object, or disabled for this object
		}
		foreach (self::$editfields as $code => $field) {
			if (!getDolGlobalInt('NSDTOOLS_'.$obj['key'].'_'.$field['const'])) {
				continue;
			}
			if ($code == 'label' && empty($obj['haslabel'])) {
				continue;	// Label of the line not available on this object
			}
			if ($code == 'refsupplier' && $obj['customer']) {
				continue;	// Supplier reference : supplier documents only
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
	 * Return if the lines can be modified all together : a field enabled, descriptions hidden, draft object
	 * (not a situation invoice) and permission to modify the object
	 *
	 * @param	array<string,mixed>	$obj		Definition of the object
	 * @param	CommonObject		$object		Object
	 * @return	bool
	 */
	private function canEditLines($obj, $object)
	{
		return count($this->getEditFields($obj)) > 0 && $this->isDescHidden($obj, $object) && $this->isDraft($object)
			&& empty($object->situation_cycle_ref) && $this->canModify($obj);
	}

	/**
	 * Return if the lines can be deleted all together (whatever the display of the descriptions) : general option of the setup, draft object
	 * (not a situation invoice) and permission to modify the object
	 *
	 * @param	array<string,mixed>	$obj		Definition of the object
	 * @param	CommonObject		$object		Object
	 * @return	bool
	 */
	private function canDeleteLines($obj, $object)
	{
		return getDolGlobalInt('NSDTOOLS_DELETELINES') && in_array('delete', $obj['features']) && $this->isDraft($object)
			&& empty($object->situation_cycle_ref) && $this->canModify($obj);
	}

	/**
	 * Delete a line with the method deleteLine() of the object (the parameters differ for each object).
	 * The method of Dolibarr recalculates the totals of the object.
	 *
	 * @param	CommonObject	$object		Object
	 * @param	int				$lineid		Id of the line
	 * @return	int							<0 if KO, >0 if OK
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
				// No method deleteLine() : deletion of the line object (draft checked by canDeleteLines())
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
	 * Regenerate the document of the object, as when a line is modified on the card
	 *
	 * @param	CommonObject	$object		Object
	 * @return	void
	 */
	private function regenerateDocument($object)
	{
		global $conf, $langs, $hidedetails, $hidedesc, $hideref;

		// Templates of invoices : no document (no method generateDocument())
		if (getDolGlobalString('MAIN_DISABLE_PDF_AUTOUPDATE') || empty($object->model_pdf) || !method_exists($object, 'generateDocument')) {
			return;
		}
		if ($object->fetch($object->id) > 0) {
			$object->fetch_thirdparty();
		}
		nsdtoolsLoadLineLabels($this->db, $object);		// Labels saved by the module (supplier orders and invoices)
		$outputlangs = $langs;
		if (getDolGlobalInt('MAIN_MULTILANGS') && !empty($object->thirdparty->default_lang)) {
			$outputlangs = new Translate('', $conf);
			$outputlangs->setDefaultLang($object->thirdparty->default_lang);
		}
		$object->generateDocument($object->model_pdf, $outputlangs, (int) $hidedetails, (int) $hidedesc, (int) $hideref);
	}

	/**
	 * Delete the lines of the object checked in the column of the line numbers, then recalculate the object, all or nothing
	 *
	 * @param	array<string,mixed>	$obj		Definition of the object
	 * @param	CommonObject		$object		Object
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
				$todelete[(int) $lineid] = (int) $lineid;	// Only lines of this object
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
		// Totals of the object recalculated once all the lines are deleted (objects with amounts)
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
	 * Lines of the object that can be modified : products / services, not discounts, not option or special lines
	 *
	 * @param	CommonObject	$object		Object
	 * @return	array<int,CommonObjectLine>	Lines by id
	 */
	private function getEditLines($object)
	{
		$lines = array();
		foreach ($object->lines as $line) {
			// Lines of supplier invoice templates : unit price loaded in pu_ht only (subprice set by the card when printed)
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
	 * VAT rate of a line as a value of the list of VAT rates ("20" or "20 (CODE)", "*" for NPR)
	 *
	 * @param	CommonObjectLine	$line	Line
	 * @return	string
	 */
	private function getLineVat($line)
	{
		return price2num($line->tva_tx).(!empty($line->vat_src_code) ? ' ('.$line->vat_src_code.')' : '').(((int) $line->info_bits & 1) ? '*' : '');
	}

	/**
	 * VAT rate of the list of VAT rates split into rate, code and NPR flag, to compare two values
	 *
	 * @param	string	$value	Value ("20", "20*", "20 (CODE)", "20* (CODE)")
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
	 * Unit price including tax of a line, as shown in the column of the line
	 *
	 * @param	CommonObjectLine	$line	Line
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
	 * Values of the input fields of a line, as shown in the form (an unchanged value keeps the value of the line)
	 *
	 * @param	CommonObjectLine	$line	Line
	 * @return	array<string,string>		Value by code of field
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
			// Custom label of the line, else label of the product (as shown on the line)
			'label' => (string) (!empty($line->label) ? $line->label : (isset($line->product_label) ? $line->product_label : '')),
			// Supplier reference, as shown in its column
			'refsupplier' => (string) (!empty($line->ref_fourn) ? $line->ref_fourn : (isset($line->ref_supplier) ? $line->ref_supplier : '')),
		);
	}

	/**
	 * Maximum length of the supplier reference of a line (size of the column of the table of the lines)
	 *
	 * @param	CommonObject	$object		Object
	 * @return	int
	 */
	private function getRefSupplierMaxLength($object)
	{
		return ($object->element == 'invoice_supplier_rec' ? 50 : 128);
	}

	/**
	 * Save the label of a line of an object whose label of the line is not saved by Dolibarr (labelsql, see nsdtoolsObjects()) :
	 * empty label : label of the product shown
	 *
	 * @param	CommonObject	$object		Object
	 * @param	int				$lineid		Id of the line
	 * @param	string			$label		Label
	 * @return	int							<0 if KO, >0 if OK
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
	 * Seller and buyer of the object (customer document : our company sells, supplier document : the thirdparty sells)
	 *
	 * @param	array<string,mixed>	$obj		Definition of the object
	 * @param	CommonObject		$object		Object
	 * @return	array{0:Societe,1:Societe}		Seller, buyer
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
	 * HTML of the input field of a field of a line
	 *
	 * @param	array<string,mixed>	$obj		Definition of the object
	 * @param	string				$code		Code of the field
	 * @param	CommonObjectLine	$line		Line
	 * @param	string				$value		Value of the field
	 * @param	CommonObject		$object		Object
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
				// Rate of the line no more in the list : kept as first choice, so that the line is not modified without intent
				$html = preg_replace('/(<select[^>]*>)/', '$1<option value="'.dol_escape_htmltag($value).'" selected>'.vatrate(str_replace('*', '', preg_replace('/\s*\(.*\)/', '', $value)), true, $line->info_bits).'</option>', $html, 1);
			}
			return $html;
		}
		if ($code == 'unit') {
			// Id without brackets (used by the combobox), name of the posted array set after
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
	 * Check the minimum price of the product of a line of a customer document (same check as the card of the proposal)
	 *
	 * @param	CommonObjectLine	$line			Line
	 * @param	float				$pu				Unit price
	 * @param	string				$pricebase		'HT' or 'TTC'
	 * @param	float				$remisepercent	Discount
	 * @param	CommonObject		$object			Object
	 * @return	string								Error message, '' if OK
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
	 * Update a line with the method updateline() of the object (the parameters differ for each object)
	 *
	 * @param	CommonObject		$object		Object
	 * @param	CommonObjectLine	$line		Line (current values)
	 * @param	array<string,mixed>	$v			New values : pu, qty, remise, vat, lt1, lt2, pricebase, info_bits, fournprice, buyprice, unit, pudevise, label, refsupplier
	 * @return	int								<0 if KO, >=0 if OK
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
				// Price excluding or including tax given in its own parameter ; values of the line passed again (else cleared)
				return $object->updateline($id, $desc, ($v['pricebase'] == 'HT' ? $v['pu'] : 0), $v['qty'], $v['vat'], $v['lt1'], $v['lt2'], (int) $line->fk_product, $v['remise'], $v['pricebase'], $v['info_bits'], (int) (isset($line->fk_remise_except) ? $line->fk_remise_except : 0), ($v['pricebase'] == 'TTC' ? $v['pu'] : 0), $line->product_type, $line->rang, $line->special_code, $label, $v['unit'], $v['pudevise'], 0, (isset($line->date_start_fill) ? $line->date_start_fill : 0), (isset($line->date_end_fill) ? $line->date_end_fill : 0), $v['fournprice'], $v['buyprice'], (int) $line->fk_parent_line);
			case 'invoice_supplier_rec':
				// FactureFournisseurRec::updateline() of Dolibarr 22 saves the line only if $this->status is "suspended", and
				// this property is never loaded : set for the call only. Supplier reference of the line in ref_supplier.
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
	 * Save the fields of the lines posted by the form of the card (only the modified lines), all or nothing
	 *
	 * @param	array<string,mixed>	$obj		Definition of the object
	 * @param	CommonObject		$object		Object
	 * @return	void
	 */
	private function saveLines($obj, $object)
	{
		global $langs;

		nsdtoolsLoadLineLabels($this->db, $object);		// Labels saved by the module (supplier orders and invoices)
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
					// price2num() returns '0' for a text : only digits, signs, separators and spaces are allowed
					$isnumber = (bool) preg_match('/^[-+]?[0-9.,\s\x{00A0}\x{202F}\']*[0-9][0-9.,\s\x{00A0}\x{202F}\']*$/u', $value);
					if (($value === '' && $code != 'discount') || ($value !== '' && !$isnumber) || !is_numeric($num)) {
						$errors[] = $langs->trans('NsdtoolsErrorBadValue', (int) $line->rang, $fieldlabel);
						continue;
					}
					if ($code == 'discount' && ((float) $num < 0 || (float) $num > 100)) {
						$errors[] = $langs->trans('NsdtoolsErrorBadValue', (int) $line->rang, $fieldlabel);
						continue;
					}
					// Supplier orders : a quantity 0 would be saved 1 by CommandeFournisseur::updateline()
					if ($code == 'qty' && $object->element == 'order_supplier' && (float) $num == 0) {
						$errors[] = $langs->trans('NsdtoolsErrorQtyZero', (int) $line->rang);
						continue;
					}
					if ((float) $num != (float) price2num($init[$code], ($code == 'qty' ? 'MS' : 'MU'))) {
						$values[$code] = (float) $num;
					}
				} elseif ($code == 'unit') {
					$unit = max(0, (int) $value);	// -1 : empty choice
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

			// Values of the line, replaced by the modified fields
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
			// Unit price : excluding tax if modified, else including tax if modified, else the price of the line
			if (isset($values['puht'])) {
				$v['pu'] = $values['puht'];
				$v['pudevise'] = 0;		// Recalculated from the unit price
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
				$v['fournprice'] = 0;	// Price typed : no more linked to a supplier price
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
			// Label not saved by updateline() of Dolibarr (supplier orders and invoices) : saved by the module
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

		// Back to the normal display of the object after the save (option of the setup)
		if (getDolGlobalInt('NSDTOOLS_'.$obj['key'].'_SAVELINES_NORMAL')) {
			$object->array_options['options_nsdtools_hidedesc'] = 0;
			if ($object->updateExtraField('nsdtools_hidedesc') < 0) {
				setEventMessages($object->error, $object->errors, 'errors');
			}
		}

		// Document regenerated as when a line is modified on the card
		$this->regenerateDocument($object);
	}

	/**
	 * Print the button of the card with the label and the color of the setup of the module
	 * (empty label : translated label, empty color : color of the theme)
	 *
	 * @param	string	$prefix		Prefix of the common options of the setup (NSDTOOLS_HIDEDESC, NSDTOOLS_SHOWDESC, NSDTOOLS_SAVELINES)
	 * @param	string	$langkey	Key of the default label (tooltip : same key with suffix Tooltip)
	 * @param	string	$url		Url of the button
	 * @param	bool	$perm		User can use the button
	 * @param	string	$id			Id of the button
	 * @param	string	$icon		Font Awesome icon shown before the label (fa-eye...), '' for none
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
	 * Actions of the card : hide / show the descriptions of the lines, save the lines, refuse validate / clone / delete
	 * while the descriptions are hidden, then force the display options for this page
	 *
	 * @param	array<string,mixed>	$parameters		Hook metadata (context, etc...)
	 * @param	CommonObject		$object			Object of the card
	 * @param	?string				$action			Current action
	 * @param	HookManager			$hookmanager	Hook manager
	 * @return	int									0 (Dolibarr code continues)
	 */
	public function doActions($parameters, &$object, &$action, $hookmanager)
	{
		global $conf, $langs;

		$obj = $this->getManagedObject($parameters, $object);
		if (!$obj) {
			return 0;
		}
		$url = $_SERVER['PHP_SELF'].'?id='.((int) $object->id);

		// Choice of the products : the label is no longer cut in the list (Dolibarr cuts it after PRODUCT_MAX_LENGTH_COMBO characters, 48 by default)
		if (getDolGlobalInt('NSDTOOLS_PRODSEL_FULL')) {
			$conf->global->PRODUCT_MAX_LENGTH_COMBO = 255;
		}

		if ($action == 'nsdtools_hidedesc' || $action == 'nsdtools_showdesc') {
			// Hide : only on a draft object ; show (normal display) : always possible
			if (!$this->isHideDescEnabled($obj) || !$this->canModify($obj) || ($action == 'nsdtools_hidedesc' && !$this->isDraft($object))) {
				accessforbidden();
			}
			if (GETPOST('token', 'alpha') !== currentToken()) {
				$langs->load('errors');
				setEventMessages($langs->trans('ErrorBadValueForParameter', 'token', 'token'), null, 'errors');
			} else {
				// Extrafield created if the module of the object was enabled after the module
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

		// Descriptions hidden : add of lines refused (the form is not shown, see formAddObjectLine())
		if ($this->isDescHidden($obj, $object) && $action == 'addline') {
			$langs->load('nsdtools@nsdtools');
			setEventMessages($langs->trans('NsdtoolsAddLineRefusedDescHidden'), null, 'warnings');
			$action = '';
		}

		// Descriptions hidden : validate, clone and delete refused (back to the normal display first)
		if ($this->isDescHidden($obj, $object) && in_array($action, self::$blockedactions)) {
			$langs->load('nsdtools@nsdtools');
			setEventMessages($langs->trans('NsdtoolsActionRefusedDescHidden'), null, 'warnings');
			$action = '';
		}

		// Descriptions hidden for this object : options of the setup of products forced to 0 for this page only
		if ($this->isDescHidden($obj, $object)) {
			$conf->global->PRODUIT_DESC_IN_FORM = 0;
			$conf->global->PRODUIT_DESC_IN_FORM_ACCORDING_TO_DEVICE = 0;
		}

		return 0;
	}

	/**
	 * Hook called on the card after the object is loaded, before its lines are shown (in Dolibarr 19 to 24) : labels of the lines
	 * saved by the module loaded (supplier orders and invoices), whatever the options of the setup
	 *
	 * @param	array<string,mixed>	$parameters		Hook metadata (context, etc...)
	 * @param	CommonObject		$object			Object of the card
	 * @param	?string				$action			Current action
	 * @param	HookManager			$hookmanager	Hook manager
	 * @return	int									0 (Dolibarr code continues)
	 */
	public function formConfirm($parameters, &$object, &$action, $hookmanager)
	{
		nsdtoolsLoadLineLabels($this->db, $object);

		return 0;
	}

	/**
	 * Login page : the fields of the login and of the password stay white when the browser fills them in (the theme of Dolibarr
	 * paints them in pale yellow with :-webkit-autofill)
	 *
	 * @param	array<string,mixed>	$parameters		Hook metadata (context, etc...)
	 * @param	CommonObject		$object			Object (empty on the login page)
	 * @param	?string				$action			Current action
	 * @param	HookManager			$hookmanager	Hook manager
	 * @return	int									0 (Dolibarr code continues)
	 */
	public function getLoginPageExtraContent($parameters, &$object, &$action, $hookmanager)
	{
		if (!getDolGlobalInt('NSDTOOLS_LOGIN_WHITE')) {
			return 0;
		}
		// Color saved by the setup as "R, G, B" (or as hexadecimal) ; white if empty or invalid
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
	 * Generation of a PDF : labels of the lines saved by the module loaded (supplier orders and invoices), so that the
	 * templates print them instead of the label of the product
	 *
	 * @param	array<string,mixed>	$parameters		Hook metadata (context, etc...)
	 * @param	CommonObject		$object			Object of the document
	 * @param	?string				$action			Current action
	 * @param	HookManager			$hookmanager	Hook manager
	 * @return	int									0 (Dolibarr code continues)
	 */
	public function beforePDFCreation($parameters, &$object, &$action, $hookmanager)
	{
		nsdtoolsLoadLineLabels($this->db, $object);

		return 0;
	}

	/**
	 * Form to add a line of the card : not shown while the descriptions are hidden
	 *
	 * @param	array<string,mixed>	$parameters		Hook metadata (context, etc...)
	 * @param	CommonObject		$object			Object of the card
	 * @param	?string				$action			Current action
	 * @param	HookManager			$hookmanager	Hook manager
	 * @return	int									1 to replace the form of Dolibarr (nothing shown), 0 otherwise
	 */
	public function formAddObjectLine($parameters, &$object, &$action, $hookmanager)
	{
		$obj = $this->getManagedObject($parameters, $object);
		if (!$obj || !$this->isDescHidden($obj, $object)) {
			return 0;
		}

		return 1;
	}

	/**
	 * Buttons of the card : "Hide the descriptions of the lines" / "Normal display", "Save the lines" (with the input
	 * fields of the lines) ; buttons Validate, Clone and Delete disabled while the descriptions are hidden
	 *
	 * @param	array<string,mixed>	$parameters		Hook metadata (context, etc...)
	 * @param	CommonObject		$object			Object of the card
	 * @param	?string				$action			Current action
	 * @param	HookManager			$hookmanager	Hook manager
	 * @return	int									0 (buttons of Dolibarr are also shown)
	 */
	public function addMoreActionsButtons($parameters, &$object, &$action, $hookmanager)
	{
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

		// Fields of the lines modifiable all together : input fields in the columns of the lines, saved by one button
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
				// Token and action also in the url : always received, even if the posted fields exceed max_input_vars
				$token = newToken();
				print '<form id="nsdtools_linesform" method="POST" action="'.dol_escape_htmltag($_SERVER['PHP_SELF'].'?id='.((int) $object->id).'&action=nsdtools_savelines&token='.urlencode($token)).'" class="hideobject" style="display: none;">';
				print '<input type="hidden" name="token" value="'.dol_escape_htmltag($token).'">';
				print '<input type="hidden" name="action" value="nsdtools_savelines">';
				print '</form>';
				$this->printButton('NSDTOOLS_SAVELINES', 'NsdtoolsSaveLines', '#', true, 'nsdtools_savelines_btn', 'fa-save');
				print '<script>
$(document).ready(function() {
	if (window.nsdtoolsLinesDone) {
		return;		// Already done (hook called twice)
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
	// Only the modified fields are posted (the others are disabled), so that a document with many lines does not exceed
	// max_input_vars of PHP (fields beyond the limit, then the token, would be lost)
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
		// Beyond the limit of the server, the last fields would be lost without error : nothing saved, save in several times
		var nb = $(".nsdtools-input:enabled").length;
		if (nb + 2 > nsdtoolsmaxvars) {
			$(".nsdtools-input").prop("disabled", false);
			alert(nsdtoolstoomany.replace("%s", nb).replace("%s", nsdtoolsmaxvars - 2));
			return;
		}
		$("#nsdtools_linesform").submit();
	};
	$(window).on("pageshow", function() {
		$(".nsdtools-input").prop("disabled", false);		// Back in the history of the browser : fields usable again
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

		// Lines deletable all together : first column with the number and a checkbox, button Delete in its header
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
		return;		// No table of lines, or already done (hook called twice)
	}
	table.data("nsdtoolsdelinit", 1);
	var headhtml = '.json_encode($headhtml).';
	var confirmmsg = '.json_encode(getDolGlobalInt('NSDTOOLS_DELETELINES_NOCONFIRM') ? '' : $langs->transnoentitiesnoconv($obj['recalc'] ? 'NsdtoolsConfirmDeleteLines' : 'NsdtoolsConfirmDeleteLinesNoRecalc')).';
	var nonemsg = '.json_encode($langs->transnoentitiesnoconv('NsdtoolsNoLineSelected')).';
	var hasnum = table.find("tr.liste_titre:first .linecolnum").length > 0;
	var num = 0;
	// Each cell : checkbox, then a part of fixed width (bin in the header, number of the line in the lines), so that the
	// checkboxes are aligned and the numbers are under the bin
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
	// Bin shown only if a line is checked (its place is kept so that the numbers stay aligned under it)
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
		if (!confirmmsg || confirm(confirmmsg.replace("%s", nb))) {		// No confirmation if disabled in the setup
			$("#nsdtools_delform").submit();
		}
		return false;
	});
});
</script>';
		}

		if ($this->isDescHidden($obj, $object)) {
			// Buttons Validate, Clone and Delete of Dolibarr (printed after this hook) disabled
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
			// Button on a draft object, whatever the display of the descriptions in the setup of products (it also enables the input of the lines)
			$this->printButton('NSDTOOLS_HIDEDESC', 'NsdtoolsHideLinesDesc', $url.'&action=nsdtools_hidedesc', $perm, '', 'fa-edit');
		}

		return 0;
	}

	/**
	 * End of the page : buttons of the cards without the hook addMoreActionsButtons (supplier invoice templates), printed
	 * here then moved by javascript into the block of action buttons ; form to add a line hidden while the descriptions are
	 * hidden (the hook formAddObjectLine of this card does not replace the form)
	 *
	 * @param	array<string,mixed>	$parameters		Hook metadata (context, etc...)
	 * @param	?CommonObject		$object			Not given by printCommonFooter() : object of the card read in the globals
	 * @param	?string				$action			Not given by printCommonFooter() : action read in the globals
	 * @param	HookManager			$hookmanager	Hook manager
	 * @return	int									0 (footer of Dolibarr also printed)
	 */
	public function printCommonFooter($parameters, &$object, &$action, $hookmanager)
	{
		// Pages with the standard form to attach a file : zone to drop files at the top of the documents area
		print $this->dropzoneScript();

		// All the pages : clock (module NS INFO) instead of the selects hour / minute
		if (getDolGlobalInt('NSDTOOLS_TIMECLOCK')) {
			print $this->clockScript();
		}

		// List of the products : filter on the date of creation (period)
		print $this->productDateScript();

		// Lists whose columns can be moved by the user (option of the list, order saved by user)
		print $this->listColumnsScript();

		// Lists : a choice in a filter (select) starts the search at once (option NSDTOOLS_LISTSELECT_SEARCH, enabled by default)
		print $this->listSelectSearchScript();

		// Cards with lines : position of the new line in the column of the numbers of the lines
		print $this->addLineRankScript();

		// Cards with lines : list of choice of the products wide and / or with several products selected at once
		print $this->prodSelectScript();

		// Cards with lines : button to hide the zone of the details of the document (option NSDTOOLS_HIDEZONE)
		print $this->hideZoneScript();

		// Pages with their own fields of date (cards, journals, balance) : see below
		$carddates = $this->getCardDates();

		// Lists of Dolibarr : one calendar of range (module NS INFO) instead of the two filters of date "from" and "to"
		if (!$carddates && getDolGlobalInt('NSDTOOLS_LISTRANGE') && (strpos((string) ($parameters['context'] ?? ''), 'list') !== false || strpos((string) basename($_SERVER['PHP_SELF'] ?? ''), 'list') !== false || strpos((string) ($_SERVER['PHP_SELF'] ?? ''), '/accountancy/') !== false)) {
			print $this->listRangeScript();
			return 0;
		}

		// Cards with fields of date (salaries, customer invoices) : calendar of range or of one day instead of the fields day / month / year
		if ($carddates) {
			// No return : the buttons of the card (invoices) are managed below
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
			// Form to add a line : rows from the title of the form to the end of the table of lines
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
	 * Lists of Dolibarr : choosing a value in a select of the row of filters starts the search at once (as the button of search,
	 * so the page goes back to the first page). Not for the multiple selects (several choices), nor for the parts of a date
	 * (day, month, year, hour, minute : the calendar of range or the date is not complete yet). Option NSDTOOLS_LISTSELECT_SEARCH.
	 *
	 * @return	string	HTML (script), empty if the option is disabled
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
	 * Cards of documents with lines (proposals, orders, invoices, customer and supplier) : in the row to add a product, the column
	 * of the numbers of the lines receives a field "position" (parameter rank of the standard cards : the new line takes this
	 * place and Dolibarr moves the following lines down by one). Empty = at the end, as before. Option NSDTOOLS_ADDLINE_RANK.
	 *
	 * @return	string	HTML (script), empty if the option is disabled or if the page is not one of these cards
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
jQuery(function() { setTimeout(function() {	/* after the script of the checkboxes column (it adds a column nsdtools-colnum when the numbers are not displayed) */
	var row = jQuery("#tablelines tr.liste_titre_create, #tablelines tr.liste_titre_add_").filter(function() { return jQuery(this).find("#idprod, #dp_desc, #product_desc, [name=addline]").length > 0; }).first();
	if (!row.length || row.find("input[name=rank]").length) { return; }
	var cell = row.children("td.linecolnum, td.nsdtools-colnum").first();
	if (!cell.length) { return; }	/* column of the numbers disabled in the setup of Dolibarr */
	var count = jQuery("#tablelines tr.drag.drop[id^=row-]").length;
	var input = jQuery("<input type=\"number\" name=\"rank\" min=\"1\" step=\"1\" class=\"nsdtools-addrank\">").attr("placeholder", count ? count + 1 : "").attr("title", "'.dol_escape_js($langs->transnoentitiesnoconv('NsdtoolsAddLineRankTitle')).'");
	input.css({width: "3.6em", maxWidth: "100%", textAlign: "center", padding: "2px"});
	cell.append(input);
}, 0); });
</script>';
	}

	/**
	 * Cards of documents with lines : list of choice of the products (select2 of the row "Add a line") that can be wide (options NSDTOOLS_PRODSEL_WIDE : the
	 * drop-down part spreads over the width of the central window) and / or with a check box on each product to add several products at once
	 * (option NSDTOOLS_PRODSEL_MULTI : the standard form of the row is sent once by product, then the page is loaded again).
	 * The full label (option NSDTOOLS_PRODSEL_FULL) is done in doActions().
	 *
	 * @return	string	HTML (style and script), empty if the options are disabled or if the page is not one of these cards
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
	// Wide : the drop-down part starts at the left of the field and goes up to the column of the button "Add" of the row (else to the right edge of the central window)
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
	// Check boxes in front of the products (the value of the option is the end of the id of the line of the list)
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
	// The standard form of the row is sent once by product (quantity 1, price of the product), then the card is loaded again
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
	 * Cards of documents with lines : with the option NSDTOOLS_HIDEZONE, a button above the zone of the details (left : conditions, dates, tags... ; right :
	 * amounts and margins) hides it entirely, or shows it again, so that the lines come up ; the choice of each user is saved in the parameters of the user
	 * (ajax/hidezone.php).
	 *
	 * @return	string	HTML (style and script), empty if the option is disabled or if the page is not one of these cards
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
		dol_include_once('/nsinfo/lib/nsinfo.lib.php');
		$cfg = array(
			'hidden' => empty($user->conf->NSDTOOLS_HIDEZONE) ? 0 : 1,
			'url' => dol_buildpath('/nsdtools/ajax/hidezone.php', 1),
			'tok' => newToken(),
			't' => array('hide' => $langs->transnoentitiesnoconv('NsdtoolsZoneHide'), 'show' => $langs->transnoentitiesnoconv('NsdtoolsZoneShow')),
			'iconHide' => function_exists('nsinfoFaIcon') ? nsinfoFaIcon('angles-up', '#5A2D82') : '',
			'iconShow' => function_exists('nsinfoFaIcon') ? nsinfoFaIcon('angles-down', '#5A2D82') : '',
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
	 * Script of the lists whose option NSDTOOLS_LISTCOLS_<KEY> is enabled (see nsdtoolsLists()) : the titles of the columns are
	 * moved with the mouse or the finger (press, drag, release) ; the cells of all the rows follow ; the order is saved for the user
	 * logged (ajax/listcolumns.php, parameter NSDTOOLS_COLS_<KEY>) and applied at each display of the list. The columns of the
	 * actions (search / selection) stay at their place.
	 *
	 * @return	string	HTML (script), empty if the page is not one of the lists or if its option is disabled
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
		// Lists of the complementary modules (folder custom) : key built from the path, no scan of the modules at each page
		if ($key === '' && ($pos = strpos($self, '/custom/')) !== false && preg_match('/(^|_|\/|[a-z])list(all|mod|copie|modcopie|fiche|om)?\.php$/i', $self)) {
			$customkey = nsdtoolsCustomListKey(substr($self, $pos + 7));
			if (nsdtoolsCustomListEnabled($customkey)) {
				$key = $customkey;
			}
		}
		if ($key === '' || empty($user->id)) {
			return '';
		}
		$saved = json_decode((string) ($user->conf->{'NSDTOOLS_COLS_'.$key} ?? ''), true);
		$savedw = json_decode((string) ($user->conf->{'NSDTOOLS_COLW_'.$key} ?? ''), true);
		$savedpin = json_decode((string) ($user->conf->{'NSDTOOLS_COLF_'.$key} ?? ''), true);
		// Handle of the titles : picto grip-vertical of Font Awesome 7 (framework NSINFO), else the six small squares of the CSS
		dol_include_once('/nsinfo/lib/nsinfo.lib.php');
		$grip = function_exists('nsinfoFaIcon') ? nsinfoFaIcon('grip-vertical') : '';
		$cfg = array('grip' => $grip, 'key' => $key, 'order' => is_array($saved) ? $saved : array(), 'selleft' => getDolGlobalInt('NSDTOOLS_LISTCOLS_SELLEFT') ? 1 : 0, 'autofit' => (getDolGlobalInt('NSDTOOLS_LISTCOLS_RESIZE') && getDolGlobalInt('NSDTOOLS_LISTCOLS_AUTOFIT')) ? 1 : 0, 'pin' => getDolGlobalInt('NSDTOOLS_LISTCOLS_PIN') ? 1 : 0, 'pinned' => is_array($savedpin) ? array_values($savedpin) : array(), 'hide' => getDolGlobalInt('NSDTOOLS_LISTCOLS_HIDE', 1) ? 1 : 0, 'hidetitle' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnHide')), 'pintitle' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnPin')), 'unpintitle' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnUnpin')), 'resize' => getDolGlobalInt('NSDTOOLS_LISTCOLS_RESIZE') ? 1 : 0, 'widths' => (is_array($savedw) && $savedw) ? $savedw : new stdClass(), 'resizetitle' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnResize')), 'url' => dol_buildpath('/nsdtools/ajax/listcolumns.php', 1), 'token' => newToken(), 'title' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnGrip')), 'reset' => dol_escape_htmltag($langs->transnoentities('NsdtoolsColumnReset')));

		return '<style>
.nsdtools-colgrip { display: inline-grid; grid-template-columns: repeat(2, 4px); gap: 2px; margin-right: 6px; padding: 3px 2px; vertical-align: middle; cursor: grab; touch-action: none; opacity: 0.55; }
.nsdtools-colgrip:not(.nsdtools-colgrip-fa) i { display: block; width: 4px; height: 4px; border-radius: 1px; background: #1f3a6b; }
.nsdtools-colgrip.nsdtools-colgrip-fa { display: inline-block; margin-right: 6px; padding: 2px; font-size: 14px; line-height: 1; color: #1f3a6b; }
.nsdtools-colgrip:hover { opacity: 1; }
.nsdtools-colctl { display: inline-flex; flex-direction: column; align-items: center; margin-right: 6px; vertical-align: middle; }
.nsdtools-colctl .nsdtools-colgrip { margin-right: 0; }
.nsdtools-colpin { display: block; line-height: 1; margin-top: 2px; font-size: 11px; color: #1f3a6b; opacity: 0.45; cursor: pointer; transform: rotate(45deg); }
.nsdtools-colpin:hover { opacity: 1; }
/* The search field of a column (drop-down list) never goes past the width of its column, whatever the width given by the page : the table does not grow with it. The text of the choices can be wider (list opened). */
table.nsdtools-colstable tr.liste_titre_filter > td select, table.nsdtools-colstable tr.liste_titre_filter > th select, table.nsdtools-colstable tr.liste_titre_filter .select2-container { box-sizing: border-box; width: 100% !important; min-width: 0 !important; max-width: 100% !important; }
table.nsdtools-colstable tr.liste_titre_filter .select2-container .select2-selection__rendered { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.nsdtools-colhide { display: block; line-height: 1; margin-bottom: 2px; font-size: 11px; color: #1f3a6b; opacity: 0.45; cursor: pointer; }
.nsdtools-colhide:hover { opacity: 1; color: #C0392B; }
@media (pointer: coarse) { .nsdtools-colhide { font-size: 15px; padding: 3px; } }
.nsdtools-colpin.nsdtools-colpinned { opacity: 1; color: #3879B2; transform: rotate(0deg); }
@media (pointer: coarse) { .nsdtools-colpin { font-size: 15px; padding: 3px; } }
.nsdtools-colfix { position: sticky !important; z-index: 12 !important; }
tr.liste_titre > .nsdtools-colfix, tr.liste_titre_filter > .nsdtools-colfix { z-index: 17 !important; }
table.nsdtools-selleft tr.liste_titre > .maxwidthsearch, table.nsdtools-selleft tr.liste_titre_filter > .maxwidthsearch { z-index: 30 !important; }	/* above the grey cells of the other fixed columns : the list of the fields stays on top */
table.nsdtools-selleft .maxwidthsearch .dropdown dd ul { right: auto !important; left: 0 !important; }	/* the list of the fields of the narrow column on the left opens towards the right */
table.nsdtools-scrolled .nsdtools-colfixfirst::before { content: ""; position: absolute; left: -1px; top: 0; bottom: 0; width: 1px; background: #d7d7d7; pointer-events: none; }	/* the left border of the table scrolls away with the list : the first fixed column carries it, only once the list is scrolled (else it would double the border of the table) */
.nsdtools-colfix { box-shadow: inset -1px 0 0 rgba(0, 0, 0, 0.13) !important; }	/* the line at the right edge of each fixed column : the borders of the cells are not kept by the cells that stick when the list scrolls */
tr.liste_titre > .nsdtools-colfix, tr.liste_titre_filter > .nsdtools-colfix { box-shadow: inset -1px 0 0 rgba(0, 0, 0, 0.13), 0 2px 3px rgba(0, 0, 0, 0.08) !important; }
.nsdtools-colfixlast, tr.liste_titre > .nsdtools-colfixlast, tr.liste_titre_filter > .nsdtools-colfixlast { box-shadow: inset -1px 0 0 rgba(0, 0, 0, 0.13), 2px 0 3px rgba(0, 0, 0, 0.15), 0 2px 3px rgba(0, 0, 0, 0.08) !important; }
table.nsdtools-measure td { white-space: nowrap !important; }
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
	var table = null, best = 0;
	/* Row of the titles of the columns : the first row "liste_titre" without field of search (in the lists of some modules the row of the filters is a row "liste_titre" too, before the titles ; the column of actions is ignored, its menu of the fields has a search field) */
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
	if (!table) { return; }
	var head = titleRow(table[0]), n = head.children("th, td").length;
	if (head.children("th, td").filter(function() { return (this.colSpan || 1) > 1; }).length) { return; }
	table.addClass("nsdtools-colstable");

	function cells(row) { return Array.prototype.slice.call(row.cells); }
	function dataRows() {	/* rows with one cell by column (the rows with colspan, totals, groups, stay as they are) */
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
	/* Natural order of the columns, as if none was fixed (saved as the order) : a column that is released goes back to its place in it */
	var base = [];
	/* Puts the columns in the order given (signatures) : the fixed columns stay at their place, the others follow the order, the unknown ones after */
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

	/* The titles of the columns that can be moved get a handle (grid of six squares) : only the handle starts the drag, the title still sorts the list */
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

	/* Columns fixed on the left (option NSDTOOLS_LISTCOLS_PIN) : the fixed columns form a block at the left of the list, in the order they were fixed ; a column fixed
	   later goes at the right of the last fixed one. The cells of the block stick on the left (position sticky) when the list scrolls horizontally. */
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
	function opaqueBg(el) {	/* background colour of a cell as displayed (the cell, its row, the table, the page : translucent colours blended), opaque : the cells that scroll under a fixed cell must not show through */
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
	function baseLeft() {	/* left edge where the fixed columns stick : the edge of the block that scrolls horizontally, else the right edge of the left menu when it stays fixed */
		var el = table[0].parentElement;
		while (el && el !== document.body && el !== document.documentElement) {
			var ox = window.getComputedStyle(el).overflowX;
			if (ox === "auto" || ox === "scroll" || (ox === "hidden" && el.classList.contains("nsdtools-noscrollx"))) { return Math.round((parseFloat(window.getComputedStyle(table[0]).borderLeftWidth) || 0) * 100) / 100; }	/* the cells start after the left border of the table : the fixed column sticks at the same place, it does not move when the list starts to scroll */
			el = el.parentElement;
		}
		var idl = document.getElementById("id-left");
		if (idl) {
			var pos = window.getComputedStyle(idl).position;
			if (pos === "fixed" || pos === "sticky") { return Math.round(idl.getBoundingClientRect().right); }
		}
		return 0;
	}
	/* Width of the block of the fixed columns (--nsdtools-fix-w) : the horizontal scrollbar of the frame starts at its right edge (see css/nsdtools.css.php) */
	function setFixW(w) { document.documentElement.style.setProperty("--nsdtools-fix-w", Math.max(0, Math.round(w)) + "px"); }
	function applySticky(onlyLeft) {	/* onlyLeft : only the offsets are computed again (width of a column being changed), the colours stay */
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
		if (cfg.selleft && last < 0 && titles().first().is(".maxwidthsearch")) { last = 0; }	/* the column of selection on the left stays visible when the list scrolls */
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
	function updateScrolled() {	/* list scrolled horizontally : the left border of the table is out of sight (see the CSS nsdtools-scrolled) */
		var el = table[0].parentElement, sc = null;
		while (el && el !== document.body && el !== document.documentElement) {
			var ox = window.getComputedStyle(el).overflowX;
			if (ox === "auto" || ox === "scroll") { sc = el; break; }
			el = el.parentElement;
		}
		table.toggleClass("nsdtools-scrolled", (sc ? sc.scrollLeft : window.pageXOffset) > 1);
	}
	document.addEventListener("scroll", function() { if (cfg.pin) { window.requestAnimationFrame(updateScrolled); } }, true);
	function placePinned() {	/* the fixed columns first, in their order, then the others in their natural order */
		applyOrder(pinned.concat(base.filter(function(s) { return pinned.indexOf(s) < 0; })));
		if (frozen) { titles().each(function() { setWidth(this, parseInt(this.style.width, 10) || Math.round(this.getBoundingClientRect().width)); }); }	/* the widths of the colgroup follow the columns */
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

	/* Width of the columns (option NSDTOOLS_LISTCOLS_RESIZE) : handle at the right edge of each title, widths saved by user by signature of the column */
	var widths = cfg.widths || {}, frozen = false;
	/* The fixed layout reads the widths in the FIRST row of the table, which is often the row of the filters, not the titles : the widths are given by a colgroup, which takes precedence */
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
	function freeze() {	/* every column gets its current width, the table gets a fixed layout : one column can then change without moving the others */
		if (frozen) { return; }
		frozen = true;
		var sigs = signatures(), total = 0, ws = [];
		titles().each(function(i) {
			var w = widths[sigs[i]] ? Math.max(24, parseInt(widths[sigs[i]], 10)) : Math.round(this.getBoundingClientRect().width);
			ws.push(w); total += w;
		});
		titles().each(function(i) { setWidth(this, ws[i]); });
		table.css("table-layout", "fixed");
		setTableWidth(total);
	}
	function setTableWidth(w) {	/* !important : the style of the lists gives width 100% and max-width 100%, which squeezed the other columns */
		table[0].style.setProperty("width", w + "px", "important");
		table[0].style.setProperty("min-width", w + "px", "important");
		table[0].style.setProperty("max-width", "none", "important");
		syncBand();
	}
	/* The band above the list (search fields, buttons : .liste_titre_bydiv) follows the width given to the table, else it keeps the width of the page when the columns are narrowed or widened */
	function syncBand() {
		var band = table.closest("div[class*=div-table-responsive]").prevAll(".liste_titre_bydiv").first();
		/* Outer width of the band (borders and padding included : border-box) = real width of the table as displayed, measured after the width is applied */
		if (band.length) {
			var wrap = table.closest("div[class*=div-table-responsive]"), w = table[0].getBoundingClientRect().width;
			/* A table inside a block that scrolls (own frame) : the band does not go beyond that block, else its fixed width widens the page and a second horizontal scrollbar appears under the left menu */
			if (wrap.length && (/auto|scroll/.test(window.getComputedStyle(wrap[0]).overflowX) || wrap.hasClass("nsdtools-noscrollx"))) { w = Math.min(w, wrap[0].clientWidth); }	/* clientWidth : without the vertical scrollbar of the frame */
			band.css({boxSizing: "border-box", width: w + "px", maxWidth: "100%"});
		}
	}
	/* The height of the row of filters changes with the widths (fields that wrap or not) : the offset of the sticky titles is measured again (js/nsdtools.js.php listens to the resize of the window) */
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
		jQuery.post(cfg.url, {token: cfg.token, key: cfg.key, widths: JSON.stringify(out)});
	}

	/* Column of selection (search buttons, field selector, checkbox of the lines) on the left (option NSDTOOLS_LISTCOLS_SELLEFT, lists only) : the last column of actions goes first */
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
	base = cfg.order.filter(function(sg) { return existing.indexOf(sg) >= 0; });	/* the saved order, then the columns it does not know in their original order */
	existing.forEach(function(sg) { if (base.indexOf(sg) < 0) { base.push(sg); } });
	if (cfg.order.length || pinned.length) { applyOrder(pinned.concat(base.filter(function(sg) { return pinned.indexOf(sg) < 0; }))); }
	mark();
	if (cfg.resize) {
		if (Object.keys(widths).length) { freeze(); }
		markResize();
	}
	applySticky();
	updateScrolled();
	jQuery(window).on("resize.nsdtoolspin load.nsdtoolspin", applySticky);

	/* Button to put the columns back in the order of Dolibarr (in the column of actions of the titles, else above the list) : the order saved is deleted, the list is displayed again */
	var reset = jQuery("<a href=\"#\" class=\"nsdtools-colreset\" title=\"" + cfg.reset + "\"><span class=\"fa fa-undo\"></span></a>");
	var actions = titles().filter(function() { return fixed(this); }).first();
	if (actions.length) { actions.prepend(reset); } else { table.before(jQuery("<div class=\"right\"></div>").append(reset)); }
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
	/* Resize of a column : press on the handle, drag, release (the width is saved at the release) */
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
	/* Double click on the edge of a title (option NSDTOOLS_LISTCOLS_AUTOFIT) : every column takes the width of its content, titles excluded (wider or narrower than before) */
	function autoFit() {
		freeze();
		var rows = dataRows().not(".liste_titre, .liste_titre_filter").get(), ws = [], total = 0;	/* the rows of titles and of filters are not measured : their fields (select, calendars) take the width of the column */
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
			ws.push(Math.min(420, Math.max(40, Math.ceil(w) + 2)));	/* 420 px at most : a long text (note, description) would else make a huge column */
			rows.forEach(function(row) {	/* a column cut at the maximum : its text ends with an ellipsis instead of running over the next column */
				var cell = cells(row)[i];
				if (cell) { jQuery(cell).css(capped ? {overflow: "hidden", textOverflow: "ellipsis", whiteSpace: "nowrap"} : {overflow: "", textOverflow: "", whiteSpace: ""}); }
			});
		});
		table.removeClass("nsdtools-measure");
		titles().each(function(i) { total += ws[i]; });
		/* Narrower than the display in progress (the frame of the list, else the block around it) : the free columns share what is left, in proportion to their width, the list fills the width */
		var holder = table.closest("div[class*=div-table-responsive]"), avail = holder.length ? Math.floor(holder[0].clientWidth) - 2 : 0, free = 0, last = -1;
		titles().each(function(i) { if (!fixed(this)) { free += ws[i]; last = i; } });
		if (avail > total && free > 0) {
			var extra = avail - total, given = 0;
			titles().each(function(i) {
				if (fixed(this)) { return; }
				var add = (i === last) ? extra - given : Math.floor(extra * ws[i] / free);
				ws[i] += add; given += add;
			});
			total = avail;
		}
		titles().each(function(i) { if (!fixed(this)) { setWidth(this, ws[i]); } });
		setTableWidth(total);
		saveWidths();
		applySticky();
		refreshStickyHeights();
	}
	if (cfg.autofit) {
		table.on("dblclick", ".nsdtools-colresize", function(ev) { ev.stopPropagation(); ev.preventDefault(); autoFit(); });
	}
	/* Eye (option NSDTOOLS_LISTCOLS_HIDE) : the column disappears as when its box is unchecked in the selector of the fields of the list (the standard picker of Dolibarr :
	   same box, same saving by user), the page is then submitted. The box is found by the field of the sort of the title, else by its text. */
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
			pinned = signatures().filter(function(sg) { return pinned.indexOf(sg) >= 0; });	/* the fixed columns keep their block, in the order of the drop */
		} else {	/* a free column : its place is changed in the natural order (dropped on a fixed column : first of the free ones) */
			base.splice(base.indexOf(moved), 1);
			var at = pinned.indexOf(targetsig) >= 0 ? 0 : base.indexOf(targetsig) + (d.after ? 1 : 0);
			if (pinned.indexOf(targetsig) >= 0) { base.some(function(sg, k) { if (pinned.indexOf(sg) < 0) { at = k; return true; } return false; }); }
			base.splice(at, 0, moved);
		}
		placePinned();
		save(base);
	});
	document.addEventListener("click", function(ev) {	/* the drag of a title must not sort the list */
		if (suppress) { ev.stopPropagation(); ev.preventDefault(); }
	}, true);
});
</script>';
	}

	/**
	 * Drag and drop zone at the top of the documents area (page with the standard form to attach a file) : the dropped files are sent
	 * one by one with the fields of the standard form (token, rights and controls of the page), then the page is reloaded.
	 *
	 * @return	string	Script (empty if the option is off for this page)
	 */
	protected function dropzoneScript()
	{
		global $langs;

		if (!nsdtoolsDropzoneOnPage()) {
			return '<!-- nsdtools drop zone : disabled for this page in the setup -->';
		}
		if (!getDolGlobalString('MAIN_UPLOAD_DOC')) {
			return '<!-- nsdtools drop zone : upload of documents disabled (MAIN_UPLOAD_DOC) -->';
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
	// Just under the table of the information of the page (number and total size of the linked files), else just above the title
	// "Fichiers et documents joints" (list of the files), else at the top of the form to attach a file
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
	 * Script of all the pages : the pairs of selects hour / minute of Dolibarr (id xxxhour and xxxmin) are replaced by a
	 * chip that opens the clock of the module NS INFO (the hour on a dial, then the minutes, like Android) ; the selects
	 * are kept (hidden) and filled with the time chosen. The script of the clock is loaded only if a pair is found.
	 *
	 * @return	string	HTML (script), empty if the module NS INFO is too old
	 */
	protected function clockScript()
	{
		global $langs;

		dol_include_once('/nsinfo/lib/nsinfo.lib.php');
		if (!function_exists('nsinfoTimePickerLoad') || !is_file(dol_buildpath('/nsinfo/js/modules/timePicker.js', 0))) {
			return '';
		}
		$langs->load('nsdtools@nsdtools');
		$labels = array('ok' => $langs->transnoentities('NsdtoolsClockOk'), 'cancel' => $langs->transnoentities('NsdtoolsClockCancel'), 'now' => $langs->transnoentities('NsdtoolsClockNow'), 'clear' => $langs->transnoentities('NsdtoolsClockClear'));
		$version = trim((string) @file_get_contents(dol_buildpath('/nsinfo/VERSION', 0)));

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
	jQuery.getScript('.json_encode(dol_buildpath('/nsinfo/js/modules/timePicker.js', 1).'?v='.urlencode($version)).').done(function() {
		jQuery.each(pairs, function(k, pair) { build(pair[0], pair[1]); });
	});
});
</script>';
	}

	/**
	 * Cards with fields of date replaced by the calendars of the module NS INFO : file of the card, option of the setup,
	 * pairs of fields start / end (calendar of range) and fields of one date (calendar of one day). Only the fields of
	 * a day (without hour) are listed, ids of the fields as built by selectDate() / form_date() / editfieldval() of Dolibarr
	 * ('' as prefix gives "re").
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
			// Date of the invoice (creation: re), date of the point of tax, due date (paymentterm), end of the retained warranty
			array('file' => '/compta/facture/card.php', 'option' => 'NSDTOOLS_INVOICE_DAYS', 'pairs' => array(), 'days' => array('re', 'invoicedate', 'date_pointoftax', 'paymentterm', 'retained_warranty_date_limit')),
			// Payment of customer invoices : date of the payment (re)
			array('file' => '/compta/paiement.php', 'option' => 'NSDTOOLS_INVOICE_DAYS', 'pairs' => array(), 'days' => array('re')),
			// Template of recurring invoice : date of the next generation (creation: re, card: date_when)
			array('file' => '/compta/facture/card-rec.php', 'option' => 'NSDTOOLS_INVOICE_DAYS', 'pairs' => array(), 'days' => array('re', 'date_when')),
			array('file' => '/fourn/facture/card.php', 'option' => 'NSDTOOLS_SUPPLIERINVOICE_DAYS', 'pairs' => array(), 'days' => array('re', 'ech', 'datef', 'date_lim_reglement')),
			// Payment of supplier invoices : date of the payment (re)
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
	 * Fields of date of the card displayed, replaced by the calendars of the module NS INFO (options of the setup)
	 *
	 * @return	array{pairs:array<int,array<int,string>>,days:string[],submit:int}|array{}	Pairs of fields start / end (calendar of range), fields of one date and 1 if the form is submitted at once (pages of search), empty if none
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

		// Pages of the complementary modules (folder custom), found on the fly : all the dates of the page (not the lists), unless the module is disabled
		if (!$res['pairs'] && !$res['days'] && preg_match('#/custom/([^/]+)/#', $self, $reg) && !preg_match('/list/i', basename($self)) && !in_array($reg[1], array('nsdtools', 'nsinfo')) && nsdtoolsCustomDatesEnabled($reg[1])) {
			return array('pairs' => array(), 'days' => array(), 'submit' => 0, 'auto' => 1);
		}

		// Popups of confirmation (clone of an invoice, activation of a service...) : the dates of the popup get the calendar, on the cards (not the lists)
		if (getDolGlobalInt('NSDTOOLS_POPUPDATES') && !preg_match('/list/i', basename($self)) && !preg_match('#/custom/nsdtools/#', $self)) {
			$res['popup'] = 1;
			return $res;
		}

		return ($res['pairs'] || $res['days']) ? $res : array();
	}

	/**
	 * Period chosen for the filter on the date of creation of the list of the products (search_datec_start / search_datec_end, YYYY-MM-DD)
	 *
	 * @return	array{start:string,end:string}	Dates (empty if none or if the filter is removed)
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
	 * Is the hook called by the list of the products and services itself (product/list.php) ? The same hooks are also called by the
	 * queries of statistics of the products (class Product : sales of the product...), in the same context but without the alias "p".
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
	 * Hook printFieldListWhere of the list of the products and services : filter on the date of creation (period)
	 *
	 * @param	array<string,mixed>	$parameters		Hook parameters
	 * @param	CommonObject		$object			Object
	 * @param	string				$action			Action
	 * @param	HookManager			$hookmanager	Hook manager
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
	 * Hook printFieldListSearchParam of the list of the products and services : the period is kept in the links (sort, pages)
	 *
	 * @param	array<string,mixed>	$parameters		Hook parameters
	 * @param	CommonObject		$object			Object
	 * @param	string				$action			Action
	 * @param	HookManager			$hookmanager	Hook manager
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
	 * Script of the list of the products and services : under the column "Date de création", a chip opens the calendar of range
	 * (module NS INFO) ; the period chosen is sent with the filters (search_datec_start / search_datec_end) and the search is launched at once.
	 * The filter is shown when the column is displayed.
	 *
	 * @return	string	HTML (script), empty if not on the list of the products or if the module NS INFO is too old
	 */
	protected function productDateScript()
	{
		global $langs;

		if (!getDolGlobalInt('NSDTOOLS_PRODDATEC') || strpos((string) (isset($_SERVER['PHP_SELF']) ? $_SERVER['PHP_SELF'] : ''), '/product/list.php') === false) {
			return '';
		}
		dol_include_once('/nsinfo/lib/nsinfo.lib.php');
		if (!function_exists('nsinfoRangePickerLoad')) {
			return '';
		}
		$langs->load('nsdtools@nsdtools');
		$labels = array('today' => $langs->transnoentities('NsdtoolsRangeToday'), 'clear' => $langs->transnoentities('NsdtoolsRangeClear'), 'days' => $langs->transnoentities('NsdtoolsRangeDays'), 'from' => $langs->transnoentities('NsdtoolsRangeFrom'), 'to' => $langs->transnoentities('NsdtoolsRangeTo'), 'pick' => $langs->transnoentities('NsdtoolsRangePick'));
		$range = $this->productDateRange();

		return nsinfoRangePickerLoad().'<script'.(function_exists('getNonce') ? ' nonce="'.getNonce().'"' : '').'>
jQuery(function() {
	if (typeof nsinfoRangePicker === "undefined") { return; }
	var lang = '.json_encode(str_replace('_', '-', $langs->defaultlang)).', labels = '.json_encode($labels).';
	/* Cell of the filter row under the title of the column "Date de création" (same position as its title) */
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
	 * Script of the lists : the pairs of filters of date search_xxx_start / search_xxx_end, search_xxx_dtstart / search_xxx_dtend or search_xxx_from / search_xxx_to, with or without a final "_" (text field of the date picker or
	 * selects day / month / year) are replaced by a chip that opens the calendar of range of the module NS INFO ; the
	 * dates chosen are copied into the fields of the filters (kept, hidden) and the search is launched at once.
	 *
	 * @param	bool	$card		True on the cards (pairs of fields of a period, no search launched)
	 * @param	array{pairs:array<int,array<int,string>>,days:string[],submit:int}	$carddates	Fields of the card (see getCardDates())
	 * @return	string	HTML (scripts), empty if the module NS INFO is too old
	 */
	protected function listRangeScript($card = false, $carddates = array())
	{
		global $langs;

		dol_include_once('/nsinfo/lib/nsinfo.lib.php');
		if (!function_exists('nsinfoRangePickerLoad')) {
			return '';
		}
		$langs->load('nsdtools@nsdtools');
		$labels = array('today' => $langs->transnoentities('NsdtoolsRangeToday'), 'clear' => $langs->transnoentities('NsdtoolsRangeClear'), 'days' => $langs->transnoentities('NsdtoolsRangeDays'), 'from' => $langs->transnoentities('NsdtoolsRangeFrom'), 'to' => $langs->transnoentities('NsdtoolsRangeTo'), 'pick' => $langs->transnoentities('NsdtoolsRangePick'), 'period' => $langs->transnoentities('NsdtoolsRangePeriod'), 'pickday' => $langs->transnoentities('NsdtoolsRangePickDay'));

		$clockloader = (getDolGlobalInt('NSDTOOLS_TIMECLOCK') && function_exists('nsinfoTimePickerLoad') && is_file(dol_buildpath('/nsinfo/js/modules/timePicker.js', 0))) ? nsinfoTimePickerLoad() : '';
		$clocklabels = array('ok' => $langs->transnoentities('NsdtoolsClockOk'), 'cancel' => $langs->transnoentities('NsdtoolsClockCancel'), 'now' => $langs->transnoentities('NsdtoolsClockNow'), 'clear' => $langs->transnoentities('NsdtoolsClockClear'));

		return nsinfoRangePickerLoad().$clockloader.'<script>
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
		if (samecell) {	/* both dates in the same cell with other fields : only the nodes from the first date to the last one are hidden */
			var nodes = cell.contents();
			function holder(id) {	/* node of the cell that holds the field (the field itself or one of its parents) */
				var t = jQuery("#" + id);
				while (t.length && t.parent()[0] !== cell[0]) { t = t.parent(); }
				return t[0];
			}
			var first = nodes.index(holder(startid)), last = nodes.index(holder(endid + "year"));
			if (first < 0 || last < first) { nodes.wrapAll("<span style=\\"display: none;\\"></span>").parent().before(chip.html(text())); } else {
				var lead = "";
				var j = first - 1;
				while (j >= 0 && (nodes[j].nodeType === 8 || nodes[j].nodeName === "SCRIPT")) { j--; }	/* the script of the date picker is before the field */
				if (j >= 0 && nodes[j].nodeType === 3 && /:\\s*$/.test(nodes[j].nodeValue)) { first = j; lead = labels.period + ": "; }	/* label of the first date : replaced by one label */
				var wrap = nodes.slice(first, last + 1).wrapAll("<span style=\\"display: none;\\"></span>").parent();
				wrap.before(chip.html(text()));
				if (lead) { chip.before(document.createTextNode(lead)); }
			}
		} else {
			cell.children().hide();
		}
		if (endcell && !samecell) {	/* dates in two rows : one row is enough */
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
	/* View of a card : the pencil of each date is replaced by the calendar (a chip in place of the date). The form of the pencil is read once
	   (page parsed without running its scripts) to know the field and the other values ; it is posted as soon as a day is chosen. */
	function viewDates(days, auto) {
		/* the pencil is in the cell of the label, often inside a small table : the value is in the next cell of the first level that has one */
		function valueCell(pencil) {
			var td = pencil.closest("td");
			while (td.length && !td.next("td").length) { td = td.parent().closest("td"); }
			return td.next("td");
		}
		var pencils = jQuery("a.editfielda[href*=\\"action=edit\\"]").filter(function() {
			if (/[?&]action=editline/.test(this.href) || jQuery(this).closest("#tablelines").length) { return false; }	/* pencil of a line of the table : not a date of the card (it would load the whole card once per line) */
			if (this.href.indexOf("attribute=digiloc_doc_") >= 0) { return false; }	/* rental period : one line with its own calendar (module digilocplus) */
			var text = jQuery.trim(valueCell(jQuery(this)).text());	/* a date, or nothing yet (the form tells if the field is a date) */
			return text === "" || /\\d{2}\\/\\d{2}\\/\\d{4}/.test(text);
		});
		pencils.each(function() {
			var pencil = jQuery(this), valuecell = valueCell(pencil), href = this.href;
			jQuery.get(href).done(function(html) {
				var doc = new DOMParser().parseFromString(html, "text/html"), found = null;
				if (auto) {	/* page of a complementary module : the first date of the form */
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
				/* posts the form of the pencil with the values to change */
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
				/* a date with hours : the clock of the hours (not for the period of the rentals, whose hours are fixed) */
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
		// Cards : pairs of fields start / end of a period (salaries)
		if (carddates.auto) {	/* page of a complementary module : all the dates of the page, found on the fly */
			carddates.days = [];
			jQuery("input[id$=\\"day\\"], select[id$=\\"day\\"]").each(function() {
				var base = this.id.replace(/day$/, "");
				if (base && base.indexOf("search_") !== 0 && jQuery("#" + base + "month").length && jQuery("#" + base + "year").length) { carddates.days.push(base); }
			});
		}
		var inform = false;
		jQuery.each(carddates.days, function(k, id) { if (jQuery("#" + id + "day").length) { inform = true; } });
		if (!inform && (carddates.days.length || carddates.auto)) { viewDates(carddates.days, !!carddates.auto); }
		if (carddates.popup) {	/* popups of confirmation : the dates of the popup (the content stays in the div dialog-confirm) */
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
		// Cards : fields of one date (payment date, value date of the salaries) : one day chosen with the calendar
		jQuery.each(carddates.days, function(k, id) {
			var field = jQuery("#" + id + "day");
			if (!field.length) { return; }
			/* only the field of the date is replaced (the hours, the clock, the other fields of the cell stay) */
			var input = jQuery("#" + id), box = input.closest("div.divfordateinput");
			var widgets = box.length ? box : (input.is("input") ? input : jQuery("#" + id + "day, #" + id + "month, #" + id + "year").filter("select"));
			if (!widgets.length || widgets.first().data("nsdtoolsrange") || field.closest("td, div.divsearchfield").data("nsdtoolsrange")) { return; }	/* already in a calendar of range */
			widgets.first().data("nsdtoolsrange", 1);
			var chip = jQuery("<a href=\\"#\\" class=\\"nsinfo-period-chip\\"></a>");
			function text() {
				var d = read(id);
				return "<span class=\\"fa fa-calendar-alt\\"></span> " + (d ? new Date(d + "T00:00:00").toLocaleDateString(lang) : labels.pickday);
			}
			widgets.hide();
			widgets.first().before(chip.html(text()));
			jQuery("#" + id + "ButtonNow").on("click", function() { setTimeout(function() { chip.html(text()); }, 50); });	/* link "Now" of Dolibarr */
			chip.on("click", function(ev) {
				ev.preventDefault();
				nsinfoRangePicker(chip[0], {single: true, start: read(id), workdays: [1, 2, 3, 4, 5, 6, 7], lang: lang, labels: labels, onChange: function(d) {
					jQuery("#" + id).trigger("focus");	/* the pages keep the old date on focus (to move the end date with the start date) */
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
