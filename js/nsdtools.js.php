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
 * \brief   JavaScript du module Nsdtools (chargé sur toutes les pages)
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

// Charger l'environnement Dolibarr
$res = 0;
// Essayer main.inc.php dans la racine web définie dans CONTEXT_DOCUMENT_ROOT (pas toujours définie)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
}
// Essayer main.inc.php dans la racine web détectée à partir de SCRIPT_FILENAME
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
// Essayer main.inc.php avec un chemin relatif
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}

// Définir le type js
top_httphead('text/javascript; charset=UTF-8');
// Important : le code suivant évite une requête du navigateur et une charge du CPU PHP à chaque accès à une page Dolibarr.
if (empty($dolibarr_nocache)) {
	header('Cache-Control: max-age=10800, public, must-revalidate');
} else {
	header('Cache-Control: no-cache');
}

// Rien à faire si le fil d'Ariane, les onglets et les titres de colonnes collants ne sont pas activés (options générales du module)
if (!getDolGlobalInt('NSDTOOLS_STICKYBREADCRUMB') && !getDolGlobalInt('NSDTOOLS_STICKYTABS') && !getDolGlobalInt('NSDTOOLS_STICKYHEADER') && !getDolGlobalInt('NSDTOOLS_STICKYLISTHEADER') && !getDolGlobalInt('NSDTOOLS_LISTBOX')) {
	exit;
}
?>
/* Premier bloc d'onglets de la page maintenu en haut de l'écran (option NSDTOOLS_STICKYTABS, voir css/nsdtools.css.php) et
   hauteur réelle de ce bloc transmise au CSS (--nsdtools-tabs-h), pour que les titres de colonnes des lignes passent dessous.
   Fil d'Ariane du module Breadcrumb maintenu en haut lui aussi, au-dessus des onglets (option NSDTOOLS_STICKYBREADCRUMB, hauteur dans --nsdtools-bc-h). */
(function () {
	/* Application installable (nspwadolibarr, témoin nspwa_app) : fonctions de bureau coupées et feuille de style du module désactivée,
	   le module reste actif dans le navigateur normal */
	if (<?php echo isModEnabled('nspwadolibarr') ? 'true' : 'false'; ?> && (/(?:^|;\s*)nspwa_app=1(?:;|$)/.test(document.cookie) || /[?&]nspwa=1(?:&|$)/.test(window.location.search))) {	/* seulement si le module nspwadolibarr est actif */
		var off = function () { var l = document.querySelectorAll('link[href*="/nsdtools/css/"]'); for (var i = 0; i < l.length; i++) { l[i].disabled = true; } };
		off(); document.addEventListener('DOMContentLoaded', off);
		return;
	}
	var stickytabs = <?php echo getDolGlobalInt('NSDTOOLS_STICKYTABS') ? 'true' : 'false'; ?>;
	var stickybc = <?php echo (getDolGlobalInt('NSDTOOLS_STICKYBREADCRUMB') && isModEnabled('breadcrumb')) ? 'true' : 'false'; ?>;
	/* Pages où les onglets doivent rester libres : ModuleBuilder (modulebuilder/index.php a ses propres blocs d'onglets) */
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
		var nsdbc = document.getElementById('nsd-bc');	/* fil d'Ariane du module Nsdashboard (collant par lui-même, il donne sa hauteur) */
		if (bc) {
			document.documentElement.style.setProperty('--nsdtools-bc-h', bc.offsetHeight + 'px');
		} else if (nsdbc) {
			document.documentElement.style.setProperty('--nsdtools-bc-h', (nsdbc.offsetHeight + (parseFloat(getComputedStyle(nsdbc).marginTop) || 0)) + 'px');
		} else {
			document.documentElement.style.removeProperty('--nsdtools-bc-h');	/* (le CSS donne une hauteur lorsqu'un fil d'Ariane est présent dans la page, 0 sinon) */
		}
		/* Onglets en colonne à gauche (onglets verticaux du module Nsdashboard) : ils ne prennent aucune hauteur en haut de la page */
		document.documentElement.style.setProperty('--nsdtools-tabs-h', (tabs && window.getComputedStyle(tabs).flexDirection !== 'column' ? tabs.offsetHeight : 0) + 'px');
		/* Ligne des champs de recherche des listes : elle aussi collante, les titres passent dessous (--nsdtools-filter-h) */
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
		/* Hauteur de la ligne des titres de colonnes (--nsdtools-title-h) : la barre de défilement du cadre commence dessous */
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
	/* Listes dans leur propre cadre (option NSDTOOLS_LISTBOX, voir css/nsdtools.css.php) : le bloc autour de la liste défile tout seul, ses barres de défilement
	   (horizontale et verticale) sont celles de la page centrale, et non celles de toute la fenêtre sous le menu de gauche. Hauteur du cadre transmise au CSS (--nsdtools-box-h) :
	   de son haut jusqu'au bas de la fenêtre. */
	var listbox = <?php echo getDolGlobalInt('NSDTOOLS_LISTBOX') ? 'true' : 'false'; ?>;
	function nsdtoolsListBox() {
		if (!listbox) {
			return;
		}
		/* La première vraie liste de la page : ni un bloc d'une fiche (fichiers, événements, objets liés : fichecenter) ni le tableau de génération des documents (formdoc) */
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
		var top = wrap.getBoundingClientRect().top;	/* depuis le haut du cadre tel qu'il est affiché maintenant jusqu'au bas de la fenêtre */
		document.documentElement.style.setProperty('--nsdtools-box-h', Math.max(260, window.innerHeight - top - 36) + 'px');
		/* Largeur de la barre de défilement verticale du cadre (--nsdtools-sb-w) : la bande au-dessus de la liste s'arrête où commence la barre, qui est en dehors */
		document.documentElement.style.setProperty('--nsdtools-sb-w', Math.max(0, wrap.offsetWidth - wrap.clientWidth) + 'px');
		/* Largeur du cadre transmise aussi (--nsdtools-box-w) : la page centrale de Dolibarr est une cellule de tableau, qui grandit avec la largeur de son contenu, donc une liste plus large que la page
		   élargirait toute la page (deuxième barre de défilement horizontale sous le menu de gauche). Le cadre prend la largeur restante de la fenêtre, les marges qui l'entourent étant celles de la page. */
		var right = document.getElementById('id-right');
		if (right) {
			var rb = right.getBoundingClientRect(), wb = wrap.getBoundingClientRect();
			/* La marge de gauche est mesurée depuis la colonne de la page qui porte la liste : lorsque la page met ses onglets en colonne à gauche (grille de nsdashboard), cette colonne
			   n'est pas une marge de la page et n'est pas retirée une seconde fois à droite */
			var colLeft = rb.left, fiche = wrap.closest('.fiche');
			if (fiche && window.getComputedStyle(fiche).display === 'grid') {
				var item = wrap;
				while (item.parentElement && item.parentElement !== fiche) { item = item.parentElement; }
				if (item.parentElement === fiche) { colLeft = item.getBoundingClientRect().left; }
			}
			var margin = Math.max(0, Math.min(rb.right - wb.right, wb.left - colLeft));
			var avail = Math.floor(document.documentElement.clientWidth - wb.left - margin);
			if (avail > 200) {
				document.documentElement.style.setProperty('--nsdtools-box-w', avail + 'px');
			}
		}
		/* Pas de défilement horizontal nécessaire (la liste tient, à quelques pixels près) : la barre de défilement horizontale n'est pas affichée */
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
	/* La largeur de la fenêtre change lorsque la barre de défilement verticale de la page apparaît ou disparaît (après la hauteur du cadre définie, ou quand la liste est plus courte ou plus longue) : le cadre est mesuré à nouveau,
	   sinon il garde une largeur trop grande et dépasse le bord droit du menu haut */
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
	setTimeout(nsdtoolsSticky, 800);	/* après les scripts de la page (sélecteur de période...) */	/* fil d'Ariane ajouté par le module Breadcrumb lorsque la page est prête */
	window.addEventListener('resize', nsdtoolsSticky);
	/* Le fil d'Ariane est ajouté à la page par le module Breadcrumb, éventuellement après les événements ci-dessus : mesuré à nouveau lorsqu'il apparaît */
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
