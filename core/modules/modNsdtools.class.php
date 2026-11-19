<?php
/* Copyright (C) 2004-2018  Laurent Destailleur     <eldy@users.sourceforge.net>
 * Copyright (C) 2018-2019  Nicolas ZABOURI         <info@inovea-conseil.com>
 * Copyright (C) 2019-2024  Frédéric France         <frederic.france@free.fr>
 * Copyright (C) 2026       Nicolas Silobre         <contact@ns-info.fr>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 *  \defgroup   nsdtools     Module Nsdtools
 *  \brief      Nsdtools module descriptor.
 *
 *  \file       htdocs/nsdtools/core/modules/modNsdtools.class.php
 *  \ingroup    nsdtools
 *  \brief      Description and activation file for module Nsdtools
 */
include_once DOL_DOCUMENT_ROOT . '/core/modules/DolibarrModules.class.php';

/**
 *  Description and activation class for module Nsdtools
 */
class modNsdtools extends DolibarrModules
{
	/**
	 * Constructor. Define names, constants, directories, boxes, permissions
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		global $langs, $conf;
		$this->db = $db;
		$this->numero = 500000; // TODO Go on page https://wiki.dolibarr.org/index.php/List_of_modules_id to reserve an id number for your module
		$this->rights_class = 'nsdtools';
		$this->family = "NS INFO";
		$this->module_position = '90';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = "NsdtoolsDescription";
		$this->descriptionlong = "NsdtoolsDescription";

		// Author
		$this->editor_name = 'NS INFO';
		$this->editor_url = 'https://www.ns-info.fr';

		// Possible values for version are: 'development', 'experimental', 'dolibarr', 'dolibarr_deprecated', 'experimental_deprecated' or a version string like 'x.y.z'
		$this->version = trim(file_get_contents(__DIR__.'/../../VERSION'));
		$this->const_name = 'MAIN_MODULE_' . strtoupper($this->name);
		$this->picto = 'nsdtools@nsdtools';

		// Define some features supported by module (triggers, login, substitutions, menus, css, etc...)
		$this->module_parts = array(
			'triggers' => 0,
			'hooks' => array('main', 'productservicelist', 'propalcard', 'ordercard', 'expeditioncard', 'invoicecard', 'invoicereccard', 'supplier_proposalcard', 'ordersuppliercard', 'receptioncard', 'invoicesuppliercard', 'supplierinvoicereccard', 'pdfgeneration', 'mainloginpage'),
			'css' => array('/nsdtools/css/nsdtools.css.php'),
			'js' => array('/nsdtools/js/nsdtools.js.php'),
		);
		$this->dirs = array("/nsdtools/temp");
		$this->config_page_url = array("setup.php@nsdtools");
		$this->hidden = false;
		$this->depends = array('modNsinfo');	// NSINFO framework (checked in init() : activation refused if not enabled)
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array("nsdtools@nsdtools");

		// Prerequisites
		$this->phpmin = array(7, 4); // Minimum version of PHP required by module
		$this->need_dolibarr_version = array(19, -3); // Minimum version of Dolibarr required by module
		$this->max_dolibarr_version = array(24, 0); // Maximum version of Dolibarr supported by module
		$this->need_javascript_ajax = 0;

		// Messages at activation
		$this->warnings_activation = array(); // Warning to show when we activate module. array('always'='text') or array('FR'='textfr','MX'='textmx'...)
		$this->warnings_activation_ext = array(); // Warning to show when we activate an external module. array('always'='text') or array('FR'='textfr','MX'='textmx'...)

		// Option enabled at activation (a disabled option is a deleted constant)
		$this->const = array(
			array('NSDTOOLS_PRODDATEC', 'chaine', '1', 'List of the products : filter on the date of creation with the range calendar of the module NS INFO', 0, 'current', 0),
			array('NSDTOOLS_LISTRANGE', 'chaine', '1', 'Lists : start and end dates chosen with the range calendar of the module NS INFO (needs NS INFO 23.8.2)', 0, 'current', 0),
			array('NSDTOOLS_SALARY_PERIOD', 'chaine', '1', 'Card of a salary : start and end of the period chosen with the range calendar of the module NS INFO (needs NS INFO 23.8.2)', 0, 'current', 0),
			array('NSDTOOLS_SALARY_DAYS', 'chaine', '1', 'Card of a salary : payment date and value date chosen with the one day calendar of the module NS INFO (needs NS INFO 23.8.5)', 0, 'current', 0),
			array('NSDTOOLS_INVOICE_DAYS', 'chaine', '1', 'Card of a customer invoice : dates chosen with the one day calendar of the module NS INFO (needs NS INFO 23.8.5)', 0, 'current', 0),
			array('NSDTOOLS_SUPPLIERINVOICE_DAYS', 'chaine', '1', 'Card of a supplier invoice : dates chosen with the one day calendar of the module NS INFO (needs NS INFO 23.8.5)', 0, 'current', 0),
			array('NSDTOOLS_PROPAL_DAYS', 'chaine', '1', 'Card of a commercial proposal : the date of the proposal, the end of validity date and the delivery date with the one day calendar of the module NS INFO (needs NS INFO 23.8.5)', 0, 'current', 0),
			array('NSDTOOLS_ORDER_DAYS', 'chaine', '1', 'Card of a customer order : the date of the order with the one day calendar of the module NS INFO (needs NS INFO 23.8.5)', 0, 'current', 0),
			array('NSDTOOLS_SUPPLIERPROPOSAL_DAYS', 'chaine', '1', 'Card of a supplier price request : the wished delivery date with the one day calendar of the module NS INFO (needs NS INFO 23.8.5)', 0, 'current', 0),
			array('NSDTOOLS_CONTRACT_DAYS', 'chaine', '1', 'Card of a contract : the date of the contract with the one day calendar of the module NS INFO (needs NS INFO 23.8.5)', 0, 'current', 0),
			array('NSDTOOLS_EXPENSEREPORT_PERIOD', 'chaine', '1', 'Card of an expense report : the start and the end of the period (range calendar) with the range calendar of the module NS INFO (needs NS INFO 23.8.2)', 0, 'current', 0),
			array('NSDTOOLS_LOAN_PERIOD', 'chaine', '1', 'Card of a loan : the start and the end of the loan (range calendar) with the range calendar of the module NS INFO (needs NS INFO 23.8.2)', 0, 'current', 0),
			array('NSDTOOLS_PROJECT_PERIOD', 'chaine', '1', 'Card of a project : the start and the end of the project (range calendar) with the range calendar of the module NS INFO (needs NS INFO 23.8.2)', 0, 'current', 0),
			array('NSDTOOLS_SOCIALCONTRIB_DAYS', 'chaine', '1', 'Card of a social or fiscal contribution : the due date and the end of the period with the one day calendar of the module NS INFO (needs NS INFO 23.8.5)', 0, 'current', 0),
			array('NSDTOOLS_DONATION_DAYS', 'chaine', '1', 'Card of a donation : the date of the donation with the one day calendar of the module NS INFO (needs NS INFO 23.8.5)', 0, 'current', 0),
			array('NSDTOOLS_VAT_DAYS', 'chaine', '1', 'Card of a VAT or local tax payment : the payment date and the value date with the one day calendar of the module NS INFO (needs NS INFO 23.8.5)', 0, 'current', 0),
			array('NSDTOOLS_TRIP_DAYS', 'chaine', '1', 'Card of a trip : the date of the trip with the one day calendar of the module NS INFO (needs NS INFO 23.8.5)', 0, 'current', 0),
			array('NSDTOOLS_JOURNAL_PERIOD', 'chaine', '1', 'Accounting journals and balance : period chosen with the range calendar of the module NS INFO (needs NS INFO 23.8.2)', 0, 'current', 0),
			array('NSDTOOLS_LOGIN_WHITE', 'chaine', '1', 'Login page : the fields login and password stay white, even filled in by the browser', 0, 'current', 0),
			array('NSDTOOLS_ADDLINE_RANK', 'chaine', '1', 'Cards with lines : position of the new line chosen in the column of the numbers of the lines (the following lines are moved down)', 0, 'current', 0),
			array('NSDTOOLS_TIMECLOCK', 'chaine', '1', 'All the pages : time chosen with the clock of the module NS INFO instead of the selects hour and minute (needs NS INFO 23.8.5)', 0, 'current', 0),
			array('NSDTOOLS_POPUPDATES', 'chaine', '1', 'Popups of confirmation (clone of an invoice...) : dates chosen with the calendar of the module NS INFO (needs NS INFO 23.8.5)', 0, 'current', 0),
			array('NSDTOOLS_BOOKKEEPING_DAYS', 'chaine', '1', 'Card of an accounting entry : date of the document chosen with the one day calendar of the module NS INFO (needs NS INFO 23.8.5)', 0, 'current', 0),
			array('NSDTOOLS_FISCALYEAR_PERIOD', 'chaine', '1', 'Card of a fiscal year : start and end chosen with the range calendar of the module NS INFO (needs NS INFO 23.8.2)', 0, 'current', 0),
			array('NSDTOOLS_REPORT_PERIOD', 'chaine', '1', 'Accounting reports (result, turnover, VAT, local taxes, journals of the accounting) : period chosen with the range calendar of the module NS INFO (needs NS INFO 23.8.2)', 0, 'current', 0),
			array('NSDTOOLS_EVENT_DAYS', 'chaine', '1', 'Card of an event of the agenda : start and end dates chosen with the one day calendar of the module NS INFO, the hours keep the clock (needs NS INFO 23.8.5)', 0, 'current', 0),
			array('NSDTOOLS_PROPAL_HIDEDESC', 'chaine', '1', 'Button to hide the descriptions of the lines on the card of a proposal', 0, 'current', 0),
			array('NSDTOOLS_PROPAL_EDITQTY', 'chaine', '1', 'Quantities of the lines of the proposals modifiable all together when the descriptions are hidden (other fields and objects : NSDTOOLS_<KEY>_EDIT<FIELD>, disabled by default)', 0, 'current', 0),
		);
		$this->const[] = array('NSDTOOLS_LISTCOLS_RESIZE', 'chaine', '1', 'Lists : width of the columns changed by the users (handle at the right edge of the titles), widths saved by user', 0, 'current', 0);
		$this->const[] = array('NSDTOOLS_LISTCOLS_AUTOFIT', 'chaine', '1', 'Lists : double click on the right edge of a title fits all the columns to their content (titles excluded), widths saved by user', 0, 'current', 0);
		$this->const[] = array('NSDTOOLS_LISTCOLS_PIN', 'chaine', '1', 'Lists : columns fixed on the left by the users (pin icon under the handle of the titles), saved by user', 0, 'current', 0);
		$this->const[] = array('NSDTOOLS_LISTCOLS_HIDE', 'chaine', '1', 'Lists : eye icon under the handle of the titles, hides the column (as unchecking it in the selector of the fields), saved by user', 0, 'current', 0);
		$this->const[] = array('NSDTOOLS_LISTSELECT_SEARCH', 'chaine', '1', 'Lists : a choice in a select of the row of filters starts the search at once', 0, 'current', 0);
		// One option by list : columns moved by the users (order saved by user), enabled at activation
		dol_include_once('/nsdtools/lib/nsdtools.lib.php');
		foreach (nsdtoolsLists(false) as $listkey => $list) {
			$this->const[] = array('NSDTOOLS_LISTCOLS_'.$listkey, 'chaine', '1', 'List '.$listkey.' : columns moved by the users, order saved by user', 0, 'current', 0);
		}

		if (!isModEnabled("nsdtools")) {
			$conf->nsdtools = new stdClass();
			$conf->nsdtools->enabled = 0;
		}

		$this->tabs = array();
		$this->dictionaries = array();

		$this->boxes = array();
		$this->cronjobs = array();

		// Permissions provided by this module
		$this->rights = array();

		$this->menu = array();
	}

	/**
	 *  Function called when module is enabled.
	 *  The init function add constants, boxes, permissions and menus (defined in constructor) into Dolibarr database.
	 *  It also creates data directories
	 *
	 * @param string $options Options when enabling module ('', 'noboxes')
	 * @return     int                1 if OK, 0 if KO
	 */
	public function init($options = '')
	{
		global $langs;

		// NSINFO framework (module nsinfo) must be installed and enabled
		if (!isModEnabled('nsinfo')) {
			$langs->load('nsdtools@nsdtools');
			$this->error = $langs->trans('NsdtoolsErrorNsinfoRequired');
			dol_syslog(get_class($this).'::init '.$this->error, LOG_ERR);
			return 0;
		}

		$result = $this->_load_tables('/nsdtools/sql/');
		if ($result < 0) {
			return -1; // Do not activate module if error 'not allowed' returned when loading module SQL queries (the _load_table run sql with run_sql with the error allowed parameter set to 'default')
		}

		// Hidden extrafield of the objects whose module is enabled : descriptions of the lines hidden on the card of this object
		// (created later, at the first use of the button, for a module enabled after this one)
		dol_include_once('/nsdtools/lib/nsdtools.lib.php');
		nsdtoolsMigrateButtonOptions($this->db);	// Labels / colors of the buttons of the first versions (proposals only)
		foreach (nsdtoolsObjects() as $obj) {
			if (isModEnabled($obj['module']) && nsdtoolsCreateExtrafield($this->db, $obj['table']) < 0) {
				$this->error = 'Error when creating the extrafield nsdtools_hidedesc of '.$obj['table'];
				return -1;
			}
		}

		// Permissions
		$this->remove($options);

		$sql = array();

		return $this->_init($sql, $options);
	}

	/**
	 *  Function called when module is disabled.
	 *  Remove from database constants, boxes and permissions from Dolibarr database.
	 *  Data directories are not deleted
	 *
	 * @param string $options Options when enabling module ('', 'noboxes')
	 * @return     int                 1 if OK, 0 if KO
	 */
	public function remove($options = '')
	{
		$sql = array();
		return $this->_remove($sql, $options);
	}
}
