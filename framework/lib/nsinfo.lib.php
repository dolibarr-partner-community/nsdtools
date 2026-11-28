<?php
// Copie générée par framework.py depuis nsinfo 24.0.8 : ne pas modifier ici (modifier nsinfo puis relancer « framework »)
/* Copyright (C) 2022-2024 Nicolas SILOBRE <contact@ns-info.fr>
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
 * \file    nsinfo/lib/nsinfo.lib.php
 * \ingroup nsinfo
 * \brief   Fichiers de bibliothèque avec les fonctions communes à Nsinfo
 */

/**
 * Préparation de l'en-tête des pages d'administration
 *
 * @return array
 */
function nsdtoolsfw_nsinfoAdminPrepareHead()
{
	global $langs, $conf;

	$langs->load("nsdtoolsfw@nsdtools");

	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath("/nsdtools/framework/admin/setup.php", 1);
	$head[$h][1] = nsdtoolsfw_nsinfoFaIcon('cogs', '#5A2D82', 'solid', 'paddingright pictofixedwidth valignmiddle') . $langs->trans("Settings");
	$head[$h][2] = 'settings';
	$h++;
	$head[$h][0] = dol_buildpath("/nsdtools/framework/admin/modules_nsinfo.php", 1);
	$head[$h][1] = nsdtoolsfw_nsinfoFaIcon('puzzle-piece', '#22A7D8', 'solid', 'paddingright pictofixedwidth valignmiddle') . $langs->trans("NsinfoModsTab");
	$head[$h][2] = 'modules';
	$h++;
    $head[$h][0] = dol_buildpath("/nsdtools/framework/admin/changelog_module.php?namemodule=nsinfo", 1);
    $head[$h][1] = nsdtoolsfw_nsinfoFaIcon('code-branch', '#3879B2', 'solid', 'paddingright pictofixedwidth valignmiddle') . $langs->trans("NSINFOChangeLog");
    $head[$h][2] = 'changelog';
    $h++;


    $head[$h][0] = dol_buildpath("/nsdtools/framework/admin/about_module.php?namemodule=nsinfo", 1);
    $head[$h][1] = nsdtoolsfw_nsinfoFaIcon('readme', '#14182B', 'brands', 'paddingright pictofixedwidth valignmiddle') . $langs->trans("About");
    $head[$h][2] = 'about';
    $h++;

	complete_head_from_modules($conf, $langs, null, $head, $h, 'nsinfo');

	return $head;
}



/**
 * Entrée de menu de gauche « Réduire le menu » (même technique que le module Saturne) : un clic réduit le menu
 * de gauche à ses icônes ou le rétablit ; le choix est mémorisé dans le navigateur (js/modules/menu.js).
 * À ajouter aux menus de gauche d'un module, dans le constructeur du descripteur :
 *     dol_include_once('/nsdtools/framework/lib/nsinfo.lib.php');
 *     if (function_exists('nsdtoolsfw_nsinfoMenuMinimize')) $this->menu[$r++] = nsdtoolsfw_nsinfoMenuMinimize('monmodule', 0, 'isModEnabled("monmodule")');
 * Position 0 (conseillé) : nsinfo la calcule (nsdtoolsfw_nsinfoMenuMinimizePosition()), toujours après les autres entrées du
 * module et sans collision avec l'entrée « Réduire le menu » d'un autre module (Dolibarr refuse deux entrées de même
 * position et de même url : « Menu entry (all,2012,) already exists »).
 *
 * @param	string	$mainmenu	Code du menu principal du module (ex : 'gmao')
 * @param	int		$position	Position de l'entrée, 0 = calculée par nsinfo (conseillé)
 * @param	string	$enabled	Condition d'affichage (dol_eval)
 * @return	array<string,mixed>	Entrée de menu pour $this->menu
 */
function nsdtoolsfw_nsinfoMenuMinimize($mainmenu, $position = 0, $enabled = '1')
{
	global $langs;

	if ((int) $position <= 0) {
		$position = nsdtoolsfw_nsinfoMenuMinimizePosition($mainmenu);
	}

	if (is_object($langs)) {
		$langs->load('nsdtoolsfw@nsdtools');
		$titleminimize = $langs->transnoentities('NSINFO_MinimizeMenu');
		$titlemaximize = $langs->transnoentities('NSINFO_MaximizeMenu');
	} else {
		$titleminimize = 'NSINFO_MinimizeMenu';
		$titlemaximize = 'NSINFO_MaximizeMenu';
	}

	return array(
		'fk_menu' => 'fk_mainmenu=' . $mainmenu,
		'type' => 'left',
		'titre' => 'NSINFO_MinimizeMenu',
		'prefix' => '<span class="fas fa-chevron-circle-left pictofixedwidth valignmiddle marginrightonlyshort nsinfo-toggle-menu" title="' . dol_escape_htmltag($titleminimize) . '" data-title-minimize="' . dol_escape_htmltag($titleminimize) . '" data-title-maximize="' . dol_escape_htmltag($titlemaximize) . '"></span>',
		'mainmenu' => $mainmenu,
		'leftmenu' => $mainmenu . '_nsinfominimizemenu',
		'url' => '',
		'langs' => 'nsdtoolsfw@nsdtools',
		'position' => (int) $position,
		'enabled' => $enabled,
		'perms' => '1',
		'target' => '',
		'user' => 2,
	);
}

/**
 * Position de l'entrée « Réduire le menu » d'un module : après les entrées du module (9000 et plus), stable d'une
 * activation à l'autre (calculée à partir du code du menu) et libre : une position déjà prise par une entrée sans url
 * d'un autre module (« Réduire le menu » de Saturne ou d'un autre module NS INFO) est sautée.
 *
 * @param	string	$mainmenu	Code du menu principal du module
 * @return	int					Position
 */
function nsdtoolsfw_nsinfoMenuMinimizePosition($mainmenu)
{
	global $db, $conf;

	$position = 9000 + (abs(crc32((string) $mainmenu)) % 900);
	if (!is_object($db)) {
		return $position;
	}

	// Positions déjà utilisées par une entrée sans URL d'un autre module (l'entrée propre au module est remplacée à l'activation)
	$used = array();
	$sql = "SELECT m.position FROM ".$db->prefix()."menu as m";
	$sql .= " WHERE (m.url = '' OR m.url IS NULL)";
	$sql .= " AND COALESCE(m.leftmenu, '') <> '".$db->escape($mainmenu.'_nsinfominimizemenu')."'";
	$sql .= " AND m.entity = ".((int) $conf->entity);
	$resql = $db->query($sql);
	if ($resql) {
		while ($obj = $db->fetch_object($resql)) {
			$used[(int) $obj->position] = 1;
		}
		$db->free($resql);
	}
	while (isset($used[$position])) {
		$position++;
	}

	return $position;
}

/**
 * Groupe de menus déroulant (js/modules/menu.js) : marqueur de l'entrée parente, à ajouter au « prefix » de l'entrée
 * de menu de gauche qui contiendra le groupe. Une flèche y est ajoutée pour déplier / replier ses propres sous-menus
 * et les entrées du groupe (seule, sans entrée du groupe, elle rend simplement ses sous-menus déroulants).
 *     'prefix' => img_picto('', 'monicone.png@monmodule', 'class="pictofixedwidth valignmiddle marginrightonlyshort"').nsdtoolsfw_nsinfoMenuGroupParent('monmodule_groupe'),
 *
 * @param	string	$group		Identifiant du groupe (lettres, chiffres, tiret, souligné), unique dans le menu
 * @param	int		$outside	1 = groupe affiché juste sous le bloc de l'entrée parente, hors de ce bloc (par exemple
 *								pour garder un cadre autour de l'entrée seule) ; 0 = dans le bloc de l'entrée parente
 * @return	string				HTML à ajouter au prefix
 */
function nsdtoolsfw_nsinfoMenuGroupParent($group, $outside = 0)
{
	// Marqueur court : le prefix est enregistré dans llx_menu.prefix (255 caractères), avec l'image de l'entrée
	return '<i class="nsinfo-mgp" data-mg="' . preg_replace('/[^a-zA-Z0-9_\-]/', '', $group) . '"' . ($outside ? ' data-mgout="1"' : '') . '></i>';
}

/**
 * Groupe de menus déroulant (js/modules/menu.js) : marqueur d'une entrée du groupe, à ajouter au « prefix » de chaque
 * entrée de menu de gauche (niveau 0) à ranger, avec ses sous-menus, sous l'entrée parente du même groupe.
 *     'prefix' => img_picto('', 'monicone.png@monmodule', 'class="pictofixedwidth valignmiddle marginrightonlyshort"').nsdtoolsfw_nsinfoMenuGroupChild('monmodule_groupe'),
 *
 * @param	string	$group	Identifiant du groupe, le même que pour nsdtoolsfw_nsinfoMenuGroupParent()
 * @return	string			HTML à ajouter au prefix
 */
function nsdtoolsfw_nsinfoMenuGroupChild($group)
{
	return '<i class="nsinfo-mgc" data-mg="' . preg_replace('/[^a-zA-Z0-9_\-]/', '', $group) . '"></i>';
}

/**
 * Calendrier de plage entre deux dates (js/modules/rangePicker.js) : sélection à la souris ou au doigt par glisser d'un
 * jour à l'autre (la plage donne les bornes début et fin) ou un clic sur le premier jour puis un clic sur le dernier,
 * deux mois côte à côte, feuille en bas d'écran sur mobile. Retourne la balise script (une seule fois par page) ;
 * ensuite, en JavaScript :
 *     nsinfoRangePicker(ancre, {start: 'AAAA-MM-JJ', end: 'AAAA-MM-JJ', workdays: [1,2,3,4,5], lang: 'fr-FR',
 *         labels: {today: '', clear: '', days: '', from: '', to: '', pick: ''}, onChange: function (start, end) {}});
 * Pastille cliquable conseillée pour afficher une date : <span class="nsinfo-period-chip">…</span>
 *
 * @return	string	HTML (balise script)
 */
function nsdtoolsfw_nsinfoRangePickerLoad()
{
	static $loaded = 0;

	if ($loaded) {
		return '';
	}
	$loaded = 1;
	$version = @file_get_contents(dol_buildpath('/nsdtools/framework/VERSION', 0));

	return '<script src="' . dol_buildpath('/nsdtools/framework/js/modules/rangePicker.js', 1) . '?v=' . urlencode(trim((string) $version)) . '"></script>' . "\n";
}

/**
 * Charge l'horloge de choix d'une heure (js/modules/timePicker.js, à la manière d'Android : l'heure sur le cadran, puis
 * les minutes), une seule fois par page. À appeler avant le JavaScript qui l'utilise :
 *     print nsdtoolsfw_nsinfoTimePickerLoad();
 * ensuite, en JavaScript :
 *     nsinfoTimePicker(ancre, {value: 'HH:MM', lang: 'fr-FR', step: 1,
 *         labels: {ok: '', cancel: '', now: '', clear: ''}, onChange: function (hhmm) {}});
 * Pastille cliquable conseillée pour afficher l'heure : <span class="nsinfo-period-chip">…</span>
 *
 * @return	string	HTML (balise script)
 */
function nsdtoolsfw_nsinfoTimePickerLoad()
{
	static $loaded = 0;

	if ($loaded) {
		return '';
	}
	$loaded = 1;
	$version = @file_get_contents(dol_buildpath('/nsdtools/framework/VERSION', 0));

	return '<script src="' . dol_buildpath('/nsdtools/framework/js/modules/timePicker.js', 1) . '?v=' . urlencode(trim((string) $version)) . '"></script>' . "\n";
}

/**
 * Zone de dépôt de fichiers (glisser-déposer ou clic), script js/modules/dropZone.js : les fichiers déposés ou choisis
 * sont envoyés aussitôt par un formulaire POST (multipart) vers $url, avec le jeton de sécurité, l'action $action et
 * les champs cachés $hiddens. Côté page, les fichiers arrivent dans $_FILES[$htmlname] (plusieurs fichiers), par
 * exemple pour dol_add_file_process($upload_dir, 0, 1, $htmlname).
 *     print nsdtoolsfw_nsinfoDropZone('monfichier', $_SERVER['PHP_SELF'], 'addmonfichier', array('id' => $object->id));
 *
 * @param	string					$htmlname	Nom du champ fichier (lettres, chiffres, souligné)
 * @param	string					$url		Adresse du formulaire
 * @param	string					$action		Valeur du champ caché « action »
 * @param	array<string,string>	$hiddens	Autres champs cachés (nom => valeur)
 * @param	string					$label		Texte de la zone (par défaut : « Déposez vos fichiers ici ou cliquez pour les choisir »)
 * @param	string					$accept		Types de fichiers proposés par le sélecteur (attribut accept, ex : '.pdf,image/*')
 * @param	int						$disabled	1 = zone affichée inactive (pas de droit d'ajout)
 * @return	string								HTML de la zone (et chargement du script, une seule fois par page)
 */
function nsdtoolsfw_nsinfoDropZone($htmlname, $url, $action, $hiddens = array(), $label = '', $accept = '', $disabled = 0)
{
	global $langs;
	static $scriptloaded = 0;

	$langs->load('nsdtoolsfw@nsdtools');
	$htmlname = preg_replace('/[^a-zA-Z0-9_]/', '', $htmlname);
	if ($label === '') {
		$label = $langs->trans('NSINFO_DropZoneLabel');
	}

	$out = '';
	if (!$scriptloaded) {
		$version = @file_get_contents(dol_buildpath('/nsdtools/framework/VERSION', 0));
		$out .= '<script src="' . dol_buildpath('/nsdtools/framework/js/modules/dropZone.js', 1) . '?v=' . urlencode(trim((string) $version)) . '"></script>' . "\n";
		$scriptloaded = 1;
	}

	$out .= '<form class="nsinfo-dropzone-form" method="POST" enctype="multipart/form-data" action="' . dol_escape_htmltag($url) . '">';
	$out .= '<input type="hidden" name="token" value="' . newToken() . '">';
	$out .= '<input type="hidden" name="action" value="' . dol_escape_htmltag($action) . '">';
	foreach ($hiddens as $key => $value) {
		$out .= '<input type="hidden" name="' . dol_escape_htmltag($key) . '" value="' . dol_escape_htmltag($value) . '">';
	}
	$out .= '<input type="file" class="nsinfo-dropzone-input hideobject" name="' . $htmlname . '[]" multiple' . ($accept ? ' accept="' . dol_escape_htmltag($accept) . '"' : '') . ($disabled ? ' disabled' : '') . '>';
	$out .= '<div class="nsinfo-dropzone' . ($disabled ? ' nsinfo-dropzone-disabled' : '') . '" role="button" tabindex="0" data-sending="' . dol_escape_htmltag($langs->trans('NSINFO_DropZoneSending')) . '">';
	$out .= '<span class="fas fa-cloud-upload-alt nsinfo-dropzone-icon"></span>';
	$out .= '<span class="nsinfo-dropzone-label">' . dol_escape_htmltag($label) . '</span>';
	$out .= '</div>';
	$out .= '</form>';

	return $out;
}

/**
 * Id (llx_rights_def) d'un droit de l'entité courante
 *
 * @param	string	$module		Module (classe des droits, par ex. 'produit')
 * @param	string	$perms		Droit (par ex. 'creer')
 * @param	string	$subperms	Sous-droit ('' si aucun)
 * @return	int					Id, 0 si le droit n'existe pas (module non activé)
 */
function nsdtoolsfw_nsinfoRightId($module, $perms, $subperms = '')
{
	global $db, $conf;

	$sql = "SELECT id FROM ".MAIN_DB_PREFIX."rights_def WHERE entity = ".((int) $conf->entity)." AND module = '".$db->escape($module)."'";
	$sql .= " AND perms = '".$db->escape($perms)."'";
	$sql .= $subperms === '' ? " AND (subperms IS NULL OR subperms = '')" : " AND subperms = '".$db->escape($subperms)."'";
	$resql = $db->query($sql);
	$obj = $resql ? $db->fetch_object($resql) : null;

	return $obj ? (int) $obj->id : 0;
}

/**
 * État d'une liste de droits pour un utilisateur (pour afficher ce dont a besoin un module)
 *
 * @param	User	$targetuser	Utilisateur (existant)
 * @param	array<int,array{0:string,1:string,2?:string}>	$rights	Droits demandés : module, droit, sous-droit (comme dans llx_rights_def)
 * @return	array<int,array{label:string,id:int,has:int}>	Une ligne par droit (id 0 = le droit n'existe pas : module non activé)
 */
function nsdtoolsfw_nsinfoRightsState($targetuser, $rights)
{
	$targetuser->loadRights();
	$ret = array();
	foreach ($rights as $r) {
		$sub = isset($r[2]) ? (string) $r[2] : '';
		$id = nsdtoolsfw_nsinfoRightId($r[0], $r[1], $sub);
		$has = 0;
		if ($id > 0) {
			$has = $sub === '' ? (!empty($targetuser->rights->{$r[0]}->{$r[1]}) ? 1 : 0) : (!empty($targetuser->rights->{$r[0]}->{$r[1]}->{$sub}) ? 1 : 0);
		}
		$ret[] = array('label' => $r[0].' / '.$r[1].($sub !== '' ? ' / '.$sub : ''), 'id' => $id, 'has' => $has);
	}

	return $ret;
}

/**
 * Accorde à un utilisateur les droits dont a besoin un module (générique : tout module, tout utilisateur existant)
 *
 * @param	User	$targetuser	Utilisateur (existant)
 * @param	array<int,array{0:string,1:string,2?:string}>	$rights	Droits demandés : module, droit, sous-droit
 * @return	array{added:string[],missing:string[]}	Droits ajoutés, droits inexistants (module non activé)
 */
function nsdtoolsfw_nsinfoGiveRights($targetuser, $rights)
{
	$res = array('added' => array(), 'missing' => array());
	foreach (nsdtoolsfw_nsinfoRightsState($targetuser, $rights) as $r) {
		if ($r['id'] <= 0) {
			$res['missing'][] = $r['label'];
		} elseif (!$r['has'] && $targetuser->addrights($r['id']) > 0) {
			$res['added'][] = $r['label'];
		}
	}

	return $res;
}


/**
 * Version (premier nombre) de Font Awesome fournie avec Dolibarr (dossier htdocs/theme/common/fontawesome-<N>)
 *
 * @return int	5 pour Dolibarr 20 à 23 ; 0 si non trouvé
 */
function nsdtoolsfw_nsinfoDolibarrFontAwesomeVersion()
{
	$found = 0;
	foreach (glob(DOL_DOCUMENT_ROOT.'/theme/common/fontawesome-*', GLOB_ONLYDIR) ?: array() as $dir) {
		if (preg_match('/fontawesome-(\d+)$/', $dir, $m)) {
			$found = max($found, (int) $m[1]);
		}
	}

	return $found;
}

/**
 * Indique si le Font Awesome Free 7 du framework NSINFO (classes nsfa-*, dossier nsinfo/fontawesome) est chargé :
 * seulement lorsque le Font Awesome de Dolibarr est plus ancien que la version 7 (5 pour Dolibarr 20 à 23), afin que Dolibarr garde ses propres
 * icônes. Les deux versions ne se gênent pas : les classes et noms de police de la copie NSINFO sont préfixés.
 *
 * @return bool
 */
function nsdtoolsfw_nsinfoFontAwesomeLoaded()
{
	return nsdtoolsfw_nsinfoDolibarrFontAwesomeVersion() < 7;
}

/**
 * Page affichée dans l'application installable (PWA) du module nspwadolibarr
 *
 * @return bool
 */
function nsdtoolsfw_nsinfoIsPwaApp()
{
	// Page affichée dans l'application installable du module nspwadolibarr (témoin nspwa_app posé par son script) : les modules
	// NS INFO y coupent leurs fonctions de bureau sans être désactivés (ils restent actifs dans le navigateur normal)
	// ou ouverture de l'application (page d'ouverture du manifeste marquée « nspwa=1 », avant que le témoin soit posé)
	if (!isModEnabled('nspwadolibarr')) {
		return false;
	}

	return (!empty($_COOKIE['nspwa_app']) && $_COOKIE['nspwa_app'] === '1') || GETPOST('nspwa', 'aZ09') === '1';
}

/**
 * Accès aux réglages d'un module : administrateur de Dolibarr, ou droit « Réglages du module » du module
 * (droit setup / write déclaré par le module, qui ouvre ses pages de réglages sans être administrateur)
 *
 * @param	string	$module	Nom du module en minuscules (ex : digilocplus)
 * @return	bool
 */
function nsdtoolsfw_nsinfoCanSetup($module)
{
	global $user;

	if (!is_object($user)) {
		return false;
	}
	if (!empty($user->admin)) {
		return true;
	}
	$module = preg_replace('/[^a-z0-9_]/', '', strtolower((string) $module));

	return $module !== '' && isModEnabled($module) && $user->hasRight($module, 'setup', 'write');
}

/**
 * Icône de Font Awesome Free 7 : les classes nsfa-* lorsque la copie du framework NSINFO est chargée, sinon les classes fa-* de Dolibarr
 * (Dolibarr 7 ou plus)
 *
 * @param	string	$name		Nom de l'icône sans préfixe (ex : table-list)
 * @param	string	$color		Couleur (ex : #16a085), facultative
 * @param	string	$style		Style : solid, regular ou brands
 * @param	string	$moreclass	Classes supplémentaires (ex : paddingright pictofixedwidth)
 * @return	string				HTML
 */
function nsdtoolsfw_nsinfoFaIcon($name, $color = '', $style = 'solid', $moreclass = '')
{
	$name = preg_replace('/[^a-z0-9-]/', '', strtolower($name));
	$style = in_array($style, array('regular', 'brands'), true) ? $style : 'solid';
	if (nsdtoolsfw_nsinfoFontAwesomeLoaded()) {
		$class = 'nsfa nsfa-'.$style.' nsfa-'.$name;
	} else {
		$class = 'fa-'.$style.' fa-'.$name;
	}
	$class .= ($moreclass ? ' '.dol_escape_htmltag($moreclass) : '');

	return '<i class="'.$class.'"'.($color ? ' style="color: '.dol_escape_htmltag($color).';"' : '').'></i>';
}
