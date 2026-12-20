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
 * \file    nsdtools/css/nsdtools.css.php
 * \ingroup nsdtools
 * \brief   Styles du module Nsdtools (chargés sur toutes les pages)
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

// Définir le type css
top_httphead('text/css');
// Important : le code suivant évite une requête du navigateur et une charge du CPU PHP à chaque accès à une page Dolibarr.
if (empty($dolibarr_nocache)) {
	header('Cache-Control: max-age=10800, public, must-revalidate');
} else {
	header('Cache-Control: no-cache');
}

?>

/* Objet picto (img/object_nsdtools.png est une grande image) : la dimensionner comme les pictos standard */
img[src$="/nsdtools/img/object_nsdtools.png"] {
	width: 16px;
	height: 16px;
	object-fit: contain;
}
img.pictotitle[src$="/nsdtools/img/object_nsdtools.png"] {
	width: 32px;
	height: 32px;
}
div.photoref img[src$="/nsdtools/img/object_nsdtools.png"] {
	width: 48px;
	height: 48px;
}
/* Module Fil d'Ariane : le picto est affiché sans classe d'espacement, ajouter l'espace entre le logo et la réf */
.breadCrumb img[src$="/nsdtools/img/object_nsdtools.png"] {
	margin-right: 4px;
}
/* Boîte du module sur la page des modules (Configuration > Modules) : garder la taille donnée par Dolibarr */
.info-box-icon img[src$="/nsdtools/img/object_nsdtools.png"] {
	width: auto;
	height: auto;
}

/* Colonne des numéros de ligne avec les cases à cocher (suppression de plusieurs lignes) : cases des lignes alignées sur celle de « tout cocher » */
#tablelines .nsdtools-colnum {
	text-align: left !important;
	white-space: nowrap;
	width: 1%;
}
#tablelines .nsdtools-colnum input.nsdtools-check {
	margin: 0 6px 0 0;
	vertical-align: middle;
}
/* Partie après la case à cocher (corbeille dans l'en-tête, numéro de la ligne) : même largeur, pour que les numéros soient sous la corbeille */
/* Picto de duplication des lignes cochées, après la corbeille dans l'en-tête */
#tablelines .nsdtools-colnum .nsdtools-col3 {
	display: inline-block;
	margin-left: 4px;
	vertical-align: middle;
}
#tablelines .nsdtools-colnum a.nsdtools-duplines:hover {
	opacity: .7;
}
/* Picto de copie des lignes cochées vers un autre document : seconde ligne de l'en-tête, sous la corbeille */
#tablelines .nsdtools-colnum .nsdtools-colrow2 {
	margin-top: 4px;
	padding-left: 19px;
}
#tablelines .nsdtools-colnum a.nsdtools-copylines:hover {
	opacity: .7;
}
/* Popup de copie : liste des documents brouillon trouvés */
#nsdtools_copypopup .nsdtools-copyresults {
	max-height: 260px;
	overflow-y: auto;
	margin: 8px 0;
	border: 1px solid var(--colortopbordertitle1, #ddd);
	padding: 4px;
}
#nsdtools_copypopup label.nsdtools-copyitem {
	display: block;
	padding: 4px 2px;
	cursor: pointer;
}
#nsdtools_copypopup label.nsdtools-copyitem:hover {
	background: var(--colorbacklinepairhover, #f0f0f0);
}
#nsdtools_copypopup .nsdtools-copymode {
	margin-top: 6px;
	line-height: 1.8;
}
#tablelines .nsdtools-colnum .nsdtools-col2 {
	display: inline-block;
	min-width: 20px;
	text-align: center;
	vertical-align: middle;
}

<?php if (getDolGlobalInt('NSDTOOLS_STICKYBUTTONS')) { ?>
/* Boutons d'action de toutes les fiches de Dolibarr maintenus en bas de l'écran pendant le défilement (option générale du module) */
div.tabsAction {
	position: sticky;
	bottom: 0;
	z-index: 20;
	margin-bottom: 0;
	padding: 8px 0 4px 0;
	background-color: var(--colorbackbody, #fff);
	border-top: 1px solid var(--colortopbordertitle1, #ddd);
	box-shadow: 0 -3px 6px rgba(0, 0, 0, 0.08);
}
<?php } ?>

<?php if (getDolGlobalInt('NSDTOOLS_STICKYHEADER')) { ?>
/* Ligne des titres de colonnes du tableau des lignes de toutes les fiches maintenue en haut de l'écran pendant le défilement (option générale du module) */
/* Le bloc autour du tableau défile horizontalement (débordement) : le collant ne fonctionne que si ce bloc ne défile pas */
div.div-table-responsive-no-min:has(> #tablelines), div.div-table-responsive:has(> #tablelines) {
	overflow: visible;
}
/* Sous le menu haut du thème, lui-même collant (hauteur 50px) sauf si THEME_STICKY_TOPMENU est désactivé ; dessous dans l'ordre d'empilement */
/* Tous les tableaux de lignes, même courts (demande de l'utilisateur : titres toujours visibles sur toutes les fiches) */
#tablelines tr.liste_titre:first-child > th, #tablelines tr.liste_titre:first-child > td {
	position: sticky;
	top: calc(<?php echo (getDolGlobalString('THEME_STICKY_TOPMENU') == 'disabled' ? 0 : 50); ?>px + var(--nsdtools-bc-h, 0px) + var(--nsdtools-tabs-h, 0px) + var(--nsdtools-pin-h, 0px));	/* + hauteur du fil d'Ariane et des onglets collants (js/nsdtools.js.php) */
	z-index: 15;
	/* Opaque : couleur de titre du thème (peut être translucide, par ex. en mode sombre ou Saturne) sur la couleur du corps, sinon les lignes qui défilent sous les titres transparaissent */
	background: linear-gradient(var(--colorbacktitle1, #f0f0f0), var(--colorbacktitle1, #f0f0f0)), var(--colorbackbody, #fff) !important;
	opacity: 1 !important;	/* le thème donne aux titres une opacité de 0.8 : les lignes qui défilent dessous transparaîtraient */
	box-shadow: 0 2px 3px rgba(0, 0, 0, 0.08);
}
<?php } ?>

<?php if (getDolGlobalInt('NSDTOOLS_STICKYTABS')) { ?>
/* Premier bloc d'onglets des fiches maintenu en haut de l'écran, sous le menu haut du thème (option générale du module ;
   classe ajoutée par js/nsdtools.js.php) */
/* !important : le module Upbuttons (option « onglets collants ») fixe son propre haut (style en ligne) et son z-index sur le même bloc */
div.tabs.nsdtools-stickytabs {
	position: sticky !important;
	top: calc(<?php echo (getDolGlobalString('THEME_STICKY_TOPMENU') == 'disabled' ? 0 : 50); ?>px + var(--nsdtools-bc-h, 0px)) !important;	/* + hauteur du fil d'Ariane collant (js/nsdtools.js.php) */
	z-index: 16 !important;
	margin-top: 0;
	padding-top: 10px;
	background-color: var(--colorbackbody, #fff);
}
<?php } ?>

<?php if (getDolGlobalInt('NSDTOOLS_STICKYBREADCRUMB') && isModEnabled('breadcrumb')) { ?>
/* Fil d'Ariane du module Breadcrumb (affiché en haut de la page) maintenu en haut de l'écran pendant le défilement (option générale du
   module), sous le menu haut du thème et au-dessus des onglets et des titres de colonnes collants (classe ajoutée par js/nsdtools.js.php) */
:root:has(div.breadCrumbHolder) {
	--nsdtools-bc-h: 33px;	/* hauteur du fil d'Ariane (21px + marges + bordures) tant que js/nsdtools.js.php ne la mesure pas : les onglets et les titres de colonnes ne passent jamais dessous */
}
div.breadCrumbHolder {
	position: sticky;
	top: <?php echo (getDolGlobalString('THEME_STICKY_TOPMENU') == 'disabled' ? 0 : 50); ?>px;
	z-index: 17;
	background-color: var(--colorbackbody, #fff);
}
div.breadCrumbHolder.md {
	margin-top: -12px;	/* remplace la position relative du thème md (top: -12px), inutilisable avec la position collante */
}
<?php } ?>

<?php if (getDolGlobalInt('NSDTOOLS_STICKYLISTHEADER')) { ?>
/* Listes d'objets : ligne des titres de colonnes maintenue en haut de l'écran pendant le défilement (option générale du module). La ligne des
   champs de recherche, affichée avant les titres, n'est pas collante : elle disparaît avec le défilement. Le bloc autour du tableau défile
   horizontalement (débordement, avec une règle du thème plus spécifique) : le collant ne fonctionne que si ce bloc ne défile pas. */
/* (le tableau peut être dans un bloc à l'intérieur du bloc qui défile : div.div-table-responsive > div.div-table-responsive-inside > table) */
div.div-table-responsive:has(table.liste), div.div-table-responsive-no-min:has(table.liste), div.div-table-responsive-inside:has(> table.liste) {
	overflow: visible !important;
	max-height: none !important;	/* le thème Saturne limite le bloc (.bodyforlist .div-table-responsive : 100vh - 220px) : avec un débordement visible, le tableau sortirait de lui et la page, colonne du menu de gauche comprise, serait plus courte que son contenu */
}
/* Seulement sur un tableau assez long (8 lignes ou plus), voir ci-dessus */
table.liste:has(tr:nth-child(n+8)) tr.liste_titre > th, table.liste:has(tr:nth-child(n+8)) tr.liste_titre > td {
	position: sticky;
	top: calc(<?php echo (getDolGlobalString('THEME_STICKY_TOPMENU') == 'disabled' ? 0 : 50); ?>px + var(--nsdtools-bc-h, 0px) + var(--nsdtools-tabs-h, 0px) + var(--nsdtools-pin-h, 0px) + var(--nsdtools-filter-h, 0px));	/* + hauteur du fil d'Ariane collant, des onglets et de la ligne des filtres (js/nsdtools.js.php) */
	z-index: 15;
	/* Opaque : couleur de titre du thème (peut être translucide, par ex. en mode sombre ou Saturne) sur la couleur du corps, sinon les lignes qui défilent sous les titres transparaissent */
	background: linear-gradient(var(--colorbacktitle1, #f0f0f0), var(--colorbacktitle1, #f0f0f0)), var(--colorbackbody, #fff) !important;
	opacity: 1 !important;	/* le thème donne aux titres une opacité de 0.8 : les lignes qui défilent dessous transparaîtraient */
	box-shadow: 0 2px 3px rgba(0, 0, 0, 0.08);
}
/* Les lignes elles-mêmes n'ont pas de fond : ce sont les cellules qui portent la couleur (opaque), pour que l'espace laissé par les cellules collantes n'apparaisse pas comme une bande grise */
table.liste:has(tr:nth-child(n+8)) tr.liste_titre, table.liste:has(tr:nth-child(n+8)) tr.liste_titre_filter {
	background: transparent !important;
}
/* La ligne des champs de recherche colle aussi, juste au-dessus des titres : pas de bande vide entre les deux lorsque la page défile */
table.liste:has(tr:nth-child(n+8)) tr.liste_titre_filter > td, table.liste:has(tr:nth-child(n+8)) tr.liste_titre_filter > th {
	position: sticky;
	top: calc(<?php echo (getDolGlobalString('THEME_STICKY_TOPMENU') == 'disabled' ? 0 : 50); ?>px + var(--nsdtools-bc-h, 0px) + var(--nsdtools-tabs-h, 0px) + var(--nsdtools-pin-h, 0px));
	z-index: 15;
	background: linear-gradient(var(--colorbacktitle1, #f0f0f0), var(--colorbacktitle1, #f0f0f0)), var(--colorbackbody, #fff) !important;
	opacity: 1 !important;
}
<?php } ?>

<?php if (getDolGlobalInt('NSDTOOLS_LISTBOX')) { ?>
/* Listes dans leur propre cadre (option générale du module, classe sur le corps et hauteur dans --nsdtools-box-h donnée par js/nsdtools.js.php) : le bloc autour de la liste
   défile tout seul dans les deux sens, donc ses barres de défilement sont celles de la page centrale (celle du bas ne passe plus sous le menu de gauche). Les titres et les
   colonnes fixes collent aux bords du cadre, et non à ceux de la fenêtre. Plus spécifique que les règles de l'option « titres des listes toujours visibles » (débordement visible). */
/* Pas les blocs d'une fiche (fichiers et événements en bas, fichecenter) ni le tableau de génération des documents (formdoc) : ce sont des colonnes de la fiche, pas une liste qui remplit la fenêtre */
body.nsdtools-listbox div.div-table-responsive:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *), body.nsdtools-listbox div.div-table-responsive-no-min:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *) {
	overflow: auto !important;
	max-height: var(--nsdtools-box-h, 70vh) !important;
	width: var(--nsdtools-box-w, auto) !important;	/* la largeur restante de la fenêtre (js/nsdtools.js.php) : la page ne s'élargit pas avec la liste */
	max-width: var(--nsdtools-box-w, none) !important;
}
/* La barre de défilement verticale du cadre commence à la ligne des titres, et non au-dessus de la ligne des champs de recherche (cette ligne reste en haut du cadre, elle ne fait pas partie de ce qui défile) :
   le bouton « haut » est aussi haut que cette ligne (--nsdtools-filter-h) et que la ligne des titres (--nsdtools-title-h) plus sa flèche ; la barre horizontale commence au bord droit des colonnes fixes (--nsdtools-fix-w), dessinée en bas, donc la flèche et la piste commencent sous les titres. Navigateurs de la famille Chrome
   (la barre de défilement est dessinée par le module à cet endroit : largeur, couleurs, flèches). */
body.nsdtools-listbox div.div-table-responsive:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *)::-webkit-scrollbar, body.nsdtools-listbox div.div-table-responsive-no-min:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *)::-webkit-scrollbar {
	width: 14px;
	height: 14px;
}
body.nsdtools-listbox div.div-table-responsive:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *)::-webkit-scrollbar-button:single-button, body.nsdtools-listbox div.div-table-responsive-no-min:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *)::-webkit-scrollbar-button:single-button {
	display: block;
	background-color: transparent;
	background-repeat: no-repeat;
	background-position: center;
}
body.nsdtools-listbox div.div-table-responsive:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *)::-webkit-scrollbar-button:single-button:vertical:start:decrement, body.nsdtools-listbox div.div-table-responsive-no-min:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *)::-webkit-scrollbar-button:single-button:vertical:start:decrement {
	height: calc(var(--nsdtools-filter-h, 0px) + var(--nsdtools-title-h, 0px) + 14px);
	width: 14px;
	background-position: center bottom;
	background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14'%3E%3Cpath d='M3 10l4-6 4 6z' fill='%238a8a8a'/%3E%3C/svg%3E");
}
body.nsdtools-listbox div.div-table-responsive:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *)::-webkit-scrollbar-button:single-button:vertical:end:increment, body.nsdtools-listbox div.div-table-responsive-no-min:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *)::-webkit-scrollbar-button:single-button:vertical:end:increment {
	height: 14px;
	width: 14px;
	background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14'%3E%3Cpath d='M3 4l4 6 4-6z' fill='%238a8a8a'/%3E%3C/svg%3E");
}
body.nsdtools-listbox div.div-table-responsive:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *)::-webkit-scrollbar-button:single-button:horizontal:start:decrement, body.nsdtools-listbox div.div-table-responsive-no-min:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *)::-webkit-scrollbar-button:single-button:horizontal:start:decrement {
	height: 14px;
	width: calc(var(--nsdtools-fix-w, 0px) + 14px);
	background-position: right center;
	background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14'%3E%3Cpath d='M10 3l-6 4 6 4z' fill='%238a8a8a'/%3E%3C/svg%3E");
}
body.nsdtools-listbox div.div-table-responsive:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *)::-webkit-scrollbar-button:single-button:horizontal:end:increment, body.nsdtools-listbox div.div-table-responsive-no-min:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *)::-webkit-scrollbar-button:single-button:horizontal:end:increment {
	height: 14px;
	width: 14px;
	background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14'%3E%3Cpath d='M4 3l6 4-6 4z' fill='%238a8a8a'/%3E%3C/svg%3E");
}
body.nsdtools-listbox div.div-table-responsive:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *)::-webkit-scrollbar-track, body.nsdtools-listbox div.div-table-responsive-no-min:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *)::-webkit-scrollbar-track {
	background: transparent;
}
body.nsdtools-listbox div.div-table-responsive:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *)::-webkit-scrollbar-thumb, body.nsdtools-listbox div.div-table-responsive-no-min:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *)::-webkit-scrollbar-thumb {
	background: #b4b4b4;
	border-radius: 7px;
	border: 3px solid transparent;
	background-clip: content-box;
}
body.nsdtools-listbox div.div-table-responsive:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *)::-webkit-scrollbar-thumb:hover, body.nsdtools-listbox div.div-table-responsive-no-min:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *)::-webkit-scrollbar-thumb:hover {
	background: #8a8a8a;
	background-clip: content-box;
}
body.nsdtools-listbox table.liste select.select2-hidden-accessible {	/* le select masqué d'un filtre (cellule en direction rtl, classe onrightofpage) était placé à des dizaines de milliers de pixels à droite : le cadre défilait bien au-delà de la dernière colonne */
	left: 0 !important;
	right: auto !important;
}
/* Pas de défilement horizontal nécessaire (classe posée par js/nsdtools.js.php) : pas de barre de défilement horizontale */
body.nsdtools-listbox div.div-table-responsive.nsdtools-noscrollx:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *), body.nsdtools-listbox div.div-table-responsive-no-min.nsdtools-noscrollx:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *) {
	overflow-x: hidden !important;
}
/* Une liste de choix (filtre d'un titre) s'ouvre au-delà du bord du cadre : le cadre ne la coupe pas pendant qu'elle est ouverte */
body.nsdtools-listbox div.div-table-responsive.nsdtools-noscrollx:has(.select2-container--open):has(table.liste):not(:has(table.formdoc)):not(.fichecenter *):not(.nsdtools-x), body.nsdtools-listbox div.div-table-responsive-no-min.nsdtools-noscrollx:has(.select2-container--open):has(table.liste):not(:has(table.formdoc)):not(.fichecenter *):not(.nsdtools-x) {
	overflow: visible !important;
}
body.nsdtools-listbox div.liste_titre_bydiv {	/* la bande au-dessus de la liste (recherche, boutons) reste dans le cadre, quelle que soit la largeur que lui donne le script des colonnes */
	max-width: calc(var(--nsdtools-box-w, 100%) - var(--nsdtools-sb-w, 0px)) !important;
	box-sizing: border-box;
}
body.nsdtools-listbox div.div-table-responsive-inside:has(> table.liste) {
	overflow: visible !important;
	max-height: none !important;
}
body.nsdtools-listbox table.liste tr.liste_titre > th, body.nsdtools-listbox table.liste tr.liste_titre > td {
	position: sticky;
	top: var(--nsdtools-filter-h, 0px) !important;
	z-index: 15;
	background: linear-gradient(var(--colorbacktitle1, #f0f0f0), var(--colorbacktitle1, #f0f0f0)), var(--colorbackbody, #fff) !important;
	opacity: 1 !important;
	box-shadow: 0 2px 3px rgba(0, 0, 0, 0.08);
}
body.nsdtools-listbox table.liste tr.liste_titre_filter > td, body.nsdtools-listbox table.liste tr.liste_titre_filter > th {
	position: sticky;
	top: 0 !important;
	z-index: 15;
	background: linear-gradient(var(--colorbacktitle1, #f0f0f0), var(--colorbacktitle1, #f0f0f0)), var(--colorbackbody, #fff) !important;
	opacity: 1 !important;
}
body.nsdtools-listbox table.liste tr.liste_titre, body.nsdtools-listbox table.liste tr.liste_titre_filter {
	background: transparent !important;
}
<?php } ?>

/* La liste des choix d'un champ de recherche (select2) ouverte dans une cellule de la ligne de filtres passe au-dessus des titres des colonnes (cellules collantes de la ligne suivante) */
table.liste tr.liste_titre_filter > td:has(.select2-container--open),
table.liste tr.liste_titre_filter > th:has(.select2-container--open) {
	z-index: 60 !important;
}
/* Liste de choix d'origine masquée par select2 (classe select2-hidden-accessible : 1 px, marge de -10000 px) dans une cellule collante : la cellule devient son bloc de
   référence ; dans une cellule de droite à gauche (parentonrightofpage, ex. filtre « État » des factures), la marge la plaçait 10000 px à droite et la page avait une
   immense zone blanche à droite. Elle reste invisible (découpée par select2), simplement posée dans le coin de sa cellule. */
table.liste .select2-hidden-accessible, table.nsdtools-colstable .select2-hidden-accessible {
	margin: 0 !important;
	top: 0 !important;
	left: 0 !important;
	right: auto !important;
	bottom: auto !important;
}
