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
 *  \brief      Descripteur du module Nsdtools.
 *
 *  \file       htdocs/nsdtools/core/modules/modNsdtools.class.php
 *  \ingroup    nsdtools
 *  \brief      Fichier de description et d'activation du module Nsdtools
 */
include_once DOL_DOCUMENT_ROOT . '/core/modules/DolibarrModules.class.php';

/**
 *  Classe de description et d'activation du module Nsdtools
 */
class modNsdtools extends DolibarrModules
{
	/**
	 * Constructeur. Définit les noms, constantes, répertoires, boîtes, permissions
	 *
	 * @param DoliDB $db Gestionnaire de base de données
	 */
	public function __construct($db)
	{
		global $langs, $conf;
		$this->db = $db;
		$this->numero = 136510;
		$this->rights_class = 'nsdtools';
		$this->family = "NS INFO";
		$this->module_position = '90';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = "NsdtoolsDescription";
		$this->descriptionlong = "NsdtoolsDescription";

		// Auteur
		$this->editor_name = 'NS INFO';
		$this->editor_url = 'https://www.ns-info.fr';

		// Valeurs possibles pour la version : 'development', 'experimental', 'dolibarr', 'dolibarr_deprecated', 'experimental_deprecated' ou une chaîne de version comme 'x.y.z'
		$this->version = trim(file_get_contents(__DIR__.'/../../VERSION'));
		$this->const_name = 'MAIN_MODULE_' . strtoupper($this->name);
		$this->picto = 'nsdtools@nsdtools';

		// Définir quelques fonctionnalités supportées par le module (triggers, login, substitutions, menus, css, etc...)
		$this->module_parts = array(
			'triggers' => 0,
			'hooks' => array('main', 'productservicelist', 'propalcard', 'ordercard', 'expeditioncard', 'invoicecard', 'invoicereccard', 'supplier_proposalcard', 'ordersuppliercard', 'receptioncard', 'invoicesuppliercard', 'supplierinvoicereccard', 'pdfgeneration', 'mainloginpage'),
			'css' => array('/nsdtools/css/nsdtools.css.php', '/nsdtools/framework/css/nsinfo.css.php', '/nsdtools/framework/css/nsfa.css.php'),	// framework NSINFO embarqué (commande « framework »)
			'js' => array('/nsdtools/js/nsdtools.js.php'),
		);
		$this->dirs = array("/nsdtools/temp");
		$this->config_page_url = array("setup.php@nsdtools");
		$this->hidden = false;
		$this->depends = array();	// Framework NSINFO embarqué dans framework/ : le module nsinfo n'est plus nécessaire
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array("nsdtools@nsdtools");

		// Prérequis
		$this->phpmin = array(7, 4); // Version minimale de PHP requise par le module
		$this->need_dolibarr_version = array(19, -3); // Version minimale de Dolibarr requise par le module
		$this->max_dolibarr_version = array(24, 0); // Version maximale de Dolibarr supportée par le module
		$this->need_javascript_ajax = 0;

		// Messages à l'activation
		$this->warnings_activation = array(); // Avertissement à afficher lors de l'activation du module. array('always'='text') ou array('FR'='textfr','MX'='textmx'...)
		$this->warnings_activation_ext = array(); // Avertissement à afficher lors de l'activation d'un module externe. array('always'='text') ou array('FR'='textfr','MX'='textmx'...)

		// Option activée à l'activation (une option désactivée est une constante supprimée)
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
		$this->const[] = array('NSDTOOLS_LISTCOLS_PHONE', 'chaine', '0', 'Lists : phone mode (screen narrower than 768 px) : lists not fitted to the width of the page and no pinned columns, by default for all users (each user can change it with the picto at the end of the title of the lists)', 0, 'current', 0);
		$this->const[] = array('NSDTOOLS_LISTCOLS_NOFIT', 'chaine', '0', 'Lists : the lists are not fitted to the width of the central page by default (each user can change it for each list)', 0, 'current', 0);
		$this->const[] = array('NSDTOOLS_LISTSELECT_SEARCH', 'chaine', '1', 'Lists : a choice in a select of the row of filters starts the search at once', 0, 'current', 0);
		$this->const[] = array('NSDTOOLS_LINKTO_SEARCH', 'chaine', '1', 'Cards : search by column in the tables of Link to...', 0, 'current', 0);
		$this->const[] = array('NSDTOOLS_DUPLINE', 'chaine', '1', 'Draft documents : duplicate line picto above the pencil of each line', 0, 'current', 0);
		$this->const[] = array('NSDTOOLS_DUPLINES', 'chaine', '1', 'Draft documents : duplicate the checked lines (picto in the header of the checkbox column)', 0, 'current', 0);
		$this->const[] = array('NSDTOOLS_COPYLINES', 'chaine', '1', 'Documents : copy the checked lines to another draft document of the same type (popup)', 0, 'current', 0);
		$this->const[] = array('NSDTOOLS_ADMINMODULES_LINK', 'chaine', '0', 'User card : direct access to the modules page for administrators', 0, 'current', 0);
		// Une option par liste : colonnes déplacées par les utilisateurs (ordre enregistré par l'utilisateur), activée à l'activation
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

		// Permissions fournies par ce module
		$this->rights = array();

		$this->menu = array();
	}

	/**
	 *  Fonction appelée lorsque le module est activé.
	 *  La fonction init ajoute dans la base de données Dolibarr les constantes, boîtes, permissions et menus (définis dans le constructeur).
	 *  Elle crée aussi les répertoires de données
	 *
	 * @param string $options Options à l'activation du module ('', 'noboxes')
	 * @return     int                1 si OK, 0 si KO
	 */
	public function init($options = '')
	{
		global $langs;

		$result = $this->_load_tables('/nsdtools/sql/');
		if ($result < 0) {
			return -1; // Ne pas activer le module si l'erreur 'not allowed' est renvoyée lors du chargement des requêtes SQL du module (le _load_table exécute le SQL avec run_sql, paramètre d'erreur autorisée défini à 'default')
		}

		// Extrafield masqué des objets dont le module est activé : descriptions des lignes masquées sur la fiche de cet objet
		// (créé plus tard, à la première utilisation du bouton, pour un module activé après celui-ci)
		dol_include_once('/nsdtools/lib/nsdtools.lib.php');
		nsdtoolsMigrateButtonOptions($this->db);	// Libellés / couleurs des boutons des premières versions (propales seulement)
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
	 *  Fonction appelée lorsque le module est désactivé.
	 *  Supprime de la base de données Dolibarr les constantes, boîtes et permissions.
	 *  Les répertoires de données ne sont pas supprimés
	 *
	 * @param string $options Options à l'activation du module ('', 'noboxes')
	 * @return     int                 1 si OK, 0 si KO
	 */
	public function remove($options = '')
	{
		$sql = array();
		return $this->_remove($sql, $options);
	}
}
