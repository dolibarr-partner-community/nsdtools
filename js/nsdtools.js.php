<?php
/* Copyright (C) 2026		Nicolas SILOBRE				<contact@ns-info.fr>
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
 * \file    nsdtools/js/nsdtools.js.php
 * \ingroup nsdtools
 * \brief   Javascript of the module Nsdtools (loaded on all pages)
 */

if (!defined('NOREQUIRESOC')) {
	define('NOREQUIRESOC', '1');
}
if (!defined('NOCSRFCHECK')) {
	define('NOCSRFCHECK', 1);
}
if (!defined('NOTOKENRENEWAL')) {
	define('NOTOKENRENEWAL', 1);
}
if (!defined('NOLOGIN')) {
	define('NOLOGIN', 1);
}
if (!defined('NOREQUIREHTML')) {
	define('NOREQUIREHTML', 1);
}
if (!defined('NOREQUIREAJAX')) {
	define('NOREQUIREAJAX', '1');
}

// Load Dolibarr environment
$res = 0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
}
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];
$tmp2 = realpath(__FILE__);
$i = strlen($tmp) - 1;
$j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) {
	$res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/../main.inc.php")) {
	$res = @include substr($tmp, 0, ($i + 1))."/../main.inc.php";
}
// Try main.inc.php using relative path
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}

// Define js type
top_httphead('text/javascript; charset=UTF-8');
// Important: Following code is to avoid page request by browser and PHP CPU at each Dolibarr page access.
if (empty($dolibarr_nocache)) {
	header('Cache-Control: max-age=10800, public, must-revalidate');
} else {
	header('Cache-Control: no-cache');
}

// Nothing to do if the sticky breadcrumb, tabs and column titles are not enabled (general options of the module)
if (!getDolGlobalInt('NSDTOOLS_STICKYBREADCRUMB') && !getDolGlobalInt('NSDTOOLS_STICKYTABS') && !getDolGlobalInt('NSDTOOLS_STICKYHEADER') && !getDolGlobalInt('NSDTOOLS_STICKYLISTHEADER') && !getDolGlobalInt('NSDTOOLS_LISTBOX')) {
	exit;
}
?>
/* First block of tabs of the page kept at the top of the screen (option NSDTOOLS_STICKYTABS, see css/nsdtools.css.php) and
   real height of this block given to the CSS (--nsdtools-tabs-h), so that the column titles of the lines are under it.
   Breadcrumb of the module Breadcrumb kept at the top too, above the tabs (option NSDTOOLS_STICKYBREADCRUMB, height in --nsdtools-bc-h). */
(function () {
	var stickytabs = <?php echo getDolGlobalInt('NSDTOOLS_STICKYTABS') ? 'true' : 'false'; ?>;
	var stickybc = <?php echo (getDolGlobalInt('NSDTOOLS_STICKYBREADCRUMB') && isModEnabled('breadcrumb')) ? 'true' : 'false'; ?>;
	/* Pages where the tabs must stay free: ModuleBuilder (modulebuilder/index.php has its own blocks of tabs) */
	if (/\/modulebuilder\//.test(window.location.pathname)) {
		stickytabs = false;
	}
	function nsdtoolsSticky() {
		var tabs = stickytabs ? document.querySelector('div.tabs') : null;
		if (tabs) {
			tabs.classList.add('nsdtools-stickytabs');
		}
		var bc = stickybc ? document.querySelector('div.breadCrumbHolder') : null;
		if (bc) {
			bc.classList.add('nsdtools-stickybc');
		}
		var nsdbc = document.getElementById('nsd-bc');	/* breadcrumb of the module Nsdashboard (sticky by itself, it gives its height) */
		if (bc) {
			document.documentElement.style.setProperty('--nsdtools-bc-h', bc.offsetHeight + 'px');
		} else if (nsdbc) {
			document.documentElement.style.setProperty('--nsdtools-bc-h', (nsdbc.offsetHeight + (parseFloat(getComputedStyle(nsdbc).marginTop) || 0)) + 'px');
		} else {
			document.documentElement.style.removeProperty('--nsdtools-bc-h');	/* (the CSS gives a height when a breadcrumb is in the page, 0 otherwise) */
		}
		document.documentElement.style.setProperty('--nsdtools-tabs-h', (tabs ? tabs.offsetHeight : 0) + 'px');
		/* Row of search fields of the lists : sticky too, the titles are under it (--nsdtools-filter-h) */
		var filterrow = document.querySelector('table.liste tr.liste_titre_filter');
		var filterh = filterrow ? filterrow.offsetHeight : 0;
		if (filterrow) {
			/* Distance réelle entre le haut de la ligne de filtres et celle des titres (offsetTop des lignes, que le sticky des cellules ne
			   déplace pas) : Firefox mesure la hauteur d'une ligne autrement que Chrome (espacement des cellules, bordures), d'où des titres
			   décalés qui cachaient la première ligne de la liste */
			var nextrow = filterrow.nextElementSibling;
			while (nextrow && !nextrow.classList.contains('liste_titre')) {
				nextrow = nextrow.nextElementSibling;
			}
			if (nextrow && nextrow.offsetTop > filterrow.offsetTop) {
				filterh = nextrow.offsetTop - filterrow.offsetTop;
			}
		}
		document.documentElement.style.setProperty('--nsdtools-filter-h', filterh + 'px');
		/* Height of the row of the column titles (--nsdtools-title-h) : the scrollbar of the frame starts under it */
		var titlerow = null, trs = document.querySelectorAll('table.liste tr.liste_titre');
		for (var ti = 0; ti < trs.length; ti++) {
			if (!trs[ti].classList.contains('liste_titre_filter') && trs[ti].querySelector('th')) { titlerow = trs[ti]; break; }
		}
		document.documentElement.style.setProperty('--nsdtools-title-h', (titlerow ? titlerow.offsetHeight : 0) + 'px');
		/* La ligne de filtres change de hauteur après coup (sélecteur de période, select2, polices chargées : surtout sous Firefox) : remesurée à chaque
		   changement, sinon les titres collants gardent un décalage et recouvrent le haut de la première ligne */
		if (filterrow && typeof ResizeObserver === 'function' && !filterrow.nsdtoolsObserved) {
			filterrow.nsdtoolsObserved = true;
			var fr = new ResizeObserver(function () { window.requestAnimationFrame(nsdtoolsSticky); });
			fr.observe(filterrow);
			if (filterrow.nextElementSibling) { fr.observe(filterrow.nextElementSibling); }
		}
		nsdtoolsListBox();
	}
	/* Lists in their own frame (option NSDTOOLS_LISTBOX, see css/nsdtools.css.php) : the block around the list scrolls by itself, its scrollbars
	   (horizontal and vertical) are those of the central page, not of the whole window under the left menu. Height of the frame given to the CSS (--nsdtools-box-h) :
	   from its top to the bottom of the window. */
	var listbox = <?php echo getDolGlobalInt('NSDTOOLS_LISTBOX') ? 'true' : 'false'; ?>;
	function nsdtoolsListBox() {
		if (!listbox) {
			return;
		}
		/* The first real list of the page : not a block of a card (files, events, linked objects : fichecenter) nor the table of generation of the documents (formdoc) */
		var tbl = null, cands = document.querySelectorAll('table.liste');
		for (var ci = 0; ci < cands.length; ci++) {
			if (!cands[ci].classList.contains('formdoc') && !cands[ci].closest('div.fichecenter')) {
				tbl = cands[ci];
				break;
			}
		}
		var wrap = tbl ? tbl.closest('div.div-table-responsive, div.div-table-responsive-no-min') : null;
		if (!wrap) {
			return;
		}
		document.body.classList.add('nsdtools-listbox');
		var top = wrap.getBoundingClientRect().top;	/* from the top of the frame as displayed now to the bottom of the window */
		document.documentElement.style.setProperty('--nsdtools-box-h', Math.max(260, window.innerHeight - top - 36) + 'px');
		/* Width of the vertical scrollbar of the frame (--nsdtools-sb-w) : the band above the list stops where the scrollbar starts, the scrollbar is outside of it */
		document.documentElement.style.setProperty('--nsdtools-sb-w', Math.max(0, wrap.offsetWidth - wrap.clientWidth) + 'px');
		/* Width of the frame given too (--nsdtools-box-w) : the central page of Dolibarr is a table cell, which grows with the width of its content, so a list wider than the page
		   would widen the whole page (second horizontal scrollbar under the left menu). The frame gets the width left by the window, the margins around it being those of the page. */
		var right = document.getElementById('id-right');
		if (right) {
			var rb = right.getBoundingClientRect(), wb = wrap.getBoundingClientRect();
			var margin = Math.max(0, Math.min(rb.right - wb.right, wb.left - rb.left));
			var avail = Math.floor(document.documentElement.clientWidth - wb.left - margin);
			if (avail > 200) {
				document.documentElement.style.setProperty('--nsdtools-box-w', avail + 'px');
			}
		}
		/* No horizontal scroll needed (the list fits, within a few pixels) : the horizontal scrollbar is not shown */
		wrap.classList.remove('nsdtools-noscrollx');
		if (wrap.scrollWidth - wrap.clientWidth <= 4) {
			wrap.classList.add('nsdtools-noscrollx');
		}
		if (typeof ResizeObserver === 'function' && !wrap.nsdtoolsObservedX) {
			wrap.nsdtoolsObservedX = true;
			var xo = new ResizeObserver(function () { window.requestAnimationFrame(nsdtoolsListBox); });
			xo.observe(tbl);
		}
	}
	/* The width of the window changes when the vertical scrollbar of the page appears or goes away (after the height of the frame is set, or when the list is shorter or longer) : the frame is measured again,
	   else it keeps a width too large and goes past the right edge of the top menu */
	if (listbox && typeof ResizeObserver === 'function') {
		var nsdtoolsLastWidth = 0;
		new ResizeObserver(function () {
			var cw = document.documentElement.clientWidth;
			if (cw !== nsdtoolsLastWidth) {
				nsdtoolsLastWidth = cw;
				nsdtoolsListBox();
				window.dispatchEvent(new Event('resize'));
			}
		}).observe(document.documentElement);
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', nsdtoolsSticky);
	} else {
		nsdtoolsSticky();
	}
	window.addEventListener('load', nsdtoolsSticky);
	setTimeout(nsdtoolsSticky, 800);	/* après les scripts de la page (sélecteur de période...) */	/* breadcrumb added by the module Breadcrumb when the page is ready */
	window.addEventListener('resize', nsdtoolsSticky);
	/* The breadcrumb is added to the page by the module Breadcrumb, possibly after the events above : measured again when it appears */
	if (stickybc && typeof MutationObserver === 'function' && !document.querySelector('div.breadCrumbHolder')) {
		var nsdtoolsObserver = new MutationObserver(function () {
			if (document.querySelector('div.breadCrumbHolder')) {
				nsdtoolsObserver.disconnect();
				nsdtoolsSticky();
			}
		});
		nsdtoolsObserver.observe(document.documentElement, {childList: true, subtree: true});
	}
})();
