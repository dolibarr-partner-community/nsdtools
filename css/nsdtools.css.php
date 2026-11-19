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
 * \brief   Styles of the module Nsdtools (loaded on all pages)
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

// Define css type
top_httphead('text/css');
// Important: Following code is to avoid page request by browser and PHP CPU at each Dolibarr page access.
if (empty($dolibarr_nocache)) {
	header('Cache-Control: max-age=10800, public, must-revalidate');
} else {
	header('Cache-Control: no-cache');
}

?>

/* Object picto (img/object_nsdtools.png is a large image): size it like the standard pictos */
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
/* Breadcrumb module: the picto is output without spacing class, add the space between the logo and the ref */
.breadCrumb img[src$="/nsdtools/img/object_nsdtools.png"] {
	margin-right: 4px;
}
/* Box of the module on the modules page (Setup > Modules): keep the size given by Dolibarr */
.info-box-icon img[src$="/nsdtools/img/object_nsdtools.png"] {
	width: auto;
	height: auto;
}

/* Column of the line numbers with the checkboxes (deletion of several lines) : checkboxes of the lines aligned with the "check all" one */
#tablelines .nsdtools-colnum {
	text-align: left !important;
	white-space: nowrap;
	width: 1%;
}
#tablelines .nsdtools-colnum input.nsdtools-check {
	margin: 0 6px 0 0;
	vertical-align: middle;
}
/* Part after the checkbox (bin in the header, number of the line) : same width, so that the numbers are under the bin */
#tablelines .nsdtools-colnum .nsdtools-col2 {
	display: inline-block;
	min-width: 20px;
	text-align: center;
	vertical-align: middle;
}

<?php if (getDolGlobalInt('NSDTOOLS_STICKYBUTTONS')) { ?>
/* Action buttons of all the cards of Dolibarr kept at the bottom of the screen while scrolling (general option of the module) */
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
/* Row of column titles of the table of lines of all the cards kept at the top of the screen while scrolling (general option of the module) */
/* The block around the table scrolls horizontally (overflow) : sticky works only if this block does not scroll */
div.div-table-responsive-no-min:has(> #tablelines), div.div-table-responsive:has(> #tablelines) {
	overflow: visible;
}
/* Under the top menu of the theme, itself sticky (height 50px) unless THEME_STICKY_TOPMENU is disabled ; under it in the stacking order */
/* Only on a table long enough (8 rows or more) : on a short table the sticky titles are held back by the end of the table, leave an empty band at their place and cover the last rows */
#tablelines:has(tr:nth-child(n+8)) tr.liste_titre:first-child > th, #tablelines:has(tr:nth-child(n+8)) tr.liste_titre:first-child > td {
	position: sticky;
	top: calc(<?php echo (getDolGlobalString('THEME_STICKY_TOPMENU') == 'disabled' ? 0 : 50); ?>px + var(--nsdtools-bc-h, 0px) + var(--nsdtools-tabs-h, 0px));	/* + height of the sticky breadcrumb and tabs (js/nsdtools.js.php) */
	z-index: 15;
	/* Opaque : title colour of the theme (may be translucent, e.g. dark mode or Saturne) over the body colour, else the rows scrolling under the titles show through */
	background: linear-gradient(var(--colorbacktitle1, #f0f0f0), var(--colorbacktitle1, #f0f0f0)), var(--colorbackbody, #fff) !important;
	opacity: 1 !important;	/* the theme gives the titles opacity 0.8 : the rows scrolling under them would show through */
	box-shadow: 0 2px 3px rgba(0, 0, 0, 0.08);
}
<?php } ?>

<?php if (getDolGlobalInt('NSDTOOLS_STICKYTABS')) { ?>
/* First block of tabs of the cards kept at the top of the screen, under the top menu of the theme (general option of the module ;
   class added by js/nsdtools.js.php) */
/* !important : the module Upbuttons (option "sticky tabs") sets its own top (inline style) and z-index on the same block */
div.tabs.nsdtools-stickytabs {
	position: sticky !important;
	top: calc(<?php echo (getDolGlobalString('THEME_STICKY_TOPMENU') == 'disabled' ? 0 : 50); ?>px + var(--nsdtools-bc-h, 0px)) !important;	/* + height of the sticky breadcrumb (js/nsdtools.js.php) */
	z-index: 16 !important;
	margin-top: 0;
	padding-top: 10px;
	background-color: var(--colorbackbody, #fff);
}
<?php } ?>

<?php if (getDolGlobalInt('NSDTOOLS_STICKYBREADCRUMB') && isModEnabled('breadcrumb')) { ?>
/* Breadcrumb of the module Breadcrumb (printed at the top of the page) kept at the top of the screen while scrolling (general option of
   the module), under the top menu of the theme and above the sticky tabs and column titles (class added by js/nsdtools.js.php) */
:root:has(div.breadCrumbHolder) {
	--nsdtools-bc-h: 33px;	/* height of the breadcrumb (21px + padding + borders) until js/nsdtools.js.php measures it : the tabs and the column titles never go under it */
}
div.breadCrumbHolder {
	position: sticky;
	top: <?php echo (getDolGlobalString('THEME_STICKY_TOPMENU') == 'disabled' ? 0 : 50); ?>px;
	z-index: 17;
	background-color: var(--colorbackbody, #fff);
}
div.breadCrumbHolder.md {
	margin-top: -12px;	/* replaces the relative position of the theme md (top: -12px), not usable with the sticky position */
}
<?php } ?>

<?php if (getDolGlobalInt('NSDTOOLS_STICKYLISTHEADER')) { ?>
/* Lists of objects : row of column titles kept at the top of the screen while scrolling (general option of the module). The row of
   search fields, printed before the titles, is not sticky : it goes away with the scroll. The block around the table scrolls
   horizontally (overflow, with a rule of the theme more specific) : sticky works only if this block does not scroll. */
/* (the table can be in a block inside the block that scrolls : div.div-table-responsive > div.div-table-responsive-inside > table) */
div.div-table-responsive:has(table.liste), div.div-table-responsive-no-min:has(table.liste), div.div-table-responsive-inside:has(> table.liste) {
	overflow: visible !important;
	max-height: none !important;	/* the theme Saturne caps the block (.bodyforlist .div-table-responsive : 100vh - 220px) : with overflow visible the table would go out of it and the page, the left menu column included, would be shorter than its content */
}
/* Only on a table long enough (8 rows or more), see above */
table.liste:has(tr:nth-child(n+8)) tr.liste_titre > th, table.liste:has(tr:nth-child(n+8)) tr.liste_titre > td {
	position: sticky;
	top: calc(<?php echo (getDolGlobalString('THEME_STICKY_TOPMENU') == 'disabled' ? 0 : 50); ?>px + var(--nsdtools-bc-h, 0px) + var(--nsdtools-tabs-h, 0px) + var(--nsdtools-filter-h, 0px));	/* + height of the sticky breadcrumb and tabs and of the row of filters (js/nsdtools.js.php) */
	z-index: 15;
	/* Opaque : title colour of the theme (may be translucent, e.g. dark mode or Saturne) over the body colour, else the rows scrolling under the titles show through */
	background: linear-gradient(var(--colorbacktitle1, #f0f0f0), var(--colorbacktitle1, #f0f0f0)), var(--colorbackbody, #fff) !important;
	opacity: 1 !important;	/* the theme gives the titles opacity 0.8 : the rows scrolling under them would show through */
	box-shadow: 0 2px 3px rgba(0, 0, 0, 0.08);
}
/* The rows themselves keep no background : the cells carry the (opaque) colour, so the slot left by the cells that stick does not show as a grey band */
table.liste:has(tr:nth-child(n+8)) tr.liste_titre, table.liste:has(tr:nth-child(n+8)) tr.liste_titre_filter {
	background: transparent !important;
}
/* The row of search fields sticks too, just above the titles : no empty band between the two when the page is scrolled */
table.liste:has(tr:nth-child(n+8)) tr.liste_titre_filter > td, table.liste:has(tr:nth-child(n+8)) tr.liste_titre_filter > th {
	position: sticky;
	top: calc(<?php echo (getDolGlobalString('THEME_STICKY_TOPMENU') == 'disabled' ? 0 : 50); ?>px + var(--nsdtools-bc-h, 0px) + var(--nsdtools-tabs-h, 0px));
	z-index: 15;
	background: linear-gradient(var(--colorbacktitle1, #f0f0f0), var(--colorbacktitle1, #f0f0f0)), var(--colorbackbody, #fff) !important;
	opacity: 1 !important;
}
<?php } ?>

<?php if (getDolGlobalInt('NSDTOOLS_LISTBOX')) { ?>
/* Lists in their own frame (general option of the module, class on the body and height in --nsdtools-box-h given by js/nsdtools.js.php) : the block around the list
   scrolls by itself in both directions, so its scrollbars are those of the central page (the horizontal one no longer runs under the left menu). The titles and the
   fixed columns stick to the edges of the frame, not of the window. More specific than the rules of the option "titles of the lists always visible" (overflow visible). */
/* Not the blocks of a card (files and events at the bottom, fichecenter) nor the table of generation of the documents (formdoc) : they are columns of the card, not a list that fills the window */
body.nsdtools-listbox div.div-table-responsive:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *), body.nsdtools-listbox div.div-table-responsive-no-min:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *) {
	overflow: auto !important;
	max-height: var(--nsdtools-box-h, 70vh) !important;
	width: var(--nsdtools-box-w, auto) !important;	/* the width left by the window (js/nsdtools.js.php) : the page does not grow with the list */
	max-width: var(--nsdtools-box-w, none) !important;
}
/* The vertical scrollbar of the frame starts at the row of the titles, not above the row of the search fields (that row stays at the top of the frame, it is not part of what scrolls) :
   the button "up" is as high as that row (--nsdtools-filter-h) and the row of the titles (--nsdtools-title-h) plus its arrow ; the horizontal one starts at the right edge of the fixed columns (--nsdtools-fix-w), drawn at its bottom, so the arrow and the track begin under the titles. Browsers of the Chrome
   family (the scrollbar is drawn by the module there : width, colours, arrows). */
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
body.nsdtools-listbox table.liste select.select2-hidden-accessible {	/* the hidden select of a filter (cell in direction rtl, class onrightofpage) was placed tens of thousands of pixels to the right : the frame scrolled far beyond the last column */
	left: 0 !important;
	right: auto !important;
}
/* No horizontal scroll needed (class set by js/nsdtools.js.php) : no horizontal scrollbar */
body.nsdtools-listbox div.div-table-responsive.nsdtools-noscrollx:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *), body.nsdtools-listbox div.div-table-responsive-no-min.nsdtools-noscrollx:has(table.liste):not(:has(table.formdoc)):not(.fichecenter *) {
	overflow-x: hidden !important;
}
body.nsdtools-listbox div.liste_titre_bydiv {	/* the band above the list (search, buttons) stays within the frame, whatever the width given to it by the script of the columns */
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

/* The list of choices of a search field (select2) opened in a cell of the filter row comes above the titles of the columns (sticky cells of the next row) */
table.liste tr.liste_titre_filter > td:has(.select2-container--open),
table.liste tr.liste_titre_filter > th:has(.select2-container--open) {
	z-index: 60 !important;
}
