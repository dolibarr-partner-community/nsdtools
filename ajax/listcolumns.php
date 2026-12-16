<?php
/* Copyright (C) 2026      Nicolas Silobre      <contact@ns-info.fr>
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
 * \file    nsdtools/ajax/listcolumns.php
 * \ingroup nsdtools
 * \brief   Enregistre l'ordre des colonnes d'une liste pour l'utilisateur connecté (paramètre NSDTOOLS_COLS_<KEY> de l'utilisateur).
 *          POST : key (liste, voir nsdtoolsLists()), order (tableau JSON des signatures des colonnes, vide = ordre par défaut),
 *          widths (objet JSON), pinned (tableau JSON des signatures des colonnes fixées à gauche),
 *          lock (1 = liste verrouillée, 0 = déverrouillée : paramètre NSDTOOLS_COLLOCK_<KEY>)
 */

if (!defined('NOTOKENRENEWAL')) {
	define('NOTOKENRENEWAL', 1);
}
if (!defined('NOREQUIREMENU')) {
	define('NOREQUIREMENU', 1);
}
if (!defined('NOREQUIREHTML')) {
	define('NOREQUIREHTML', 1);
}
if (!defined('NOREQUIREAJAX')) {
	define('NOREQUIREAJAX', 1);
}

// Charger l'environnement Dolibarr
$res = 0;
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) $res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME']; $tmp2 = realpath(__FILE__); $i = strlen($tmp) - 1; $j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) { $i--; $j--; }
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) $res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) $res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
if (!$res && file_exists("../../main.inc.php")) $res = @include "../../main.inc.php";
if (!$res && file_exists("../../../main.inc.php")) $res = @include "../../../main.inc.php";
if (!$res) die("Include of main fails");

require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
dol_include_once('/nsdtools/lib/nsdtools.lib.php');

top_httphead('application/json');

$key = GETPOST('key', 'aZ09');
// Listes Dolibarr : option de la liste ; listes des modules complémentaires : trouvées à la volée, activées sauf désactivation dans la configuration
$allowed = false;
if (strpos($key, 'CUSTOM_') === 0) {
	$allowed = (bool) preg_match('/^CUSTOM_[A-Z0-9_]+$/', $key) && nsdtoolsCustomListEnabled($key);
} else {
	$lists = nsdtoolsLists(false);
	$allowed = isset($lists[$key]) && getDolGlobalInt('NSDTOOLS_LISTCOLS_'.$key);
}
// Jeton vérifié ici aussi : main.inc.php ne le contrôle que si MAIN_SECURITY_CSRF_WITH_TOKEN est active
$tokenok = (GETPOST('token', 'alpha') !== '' && GETPOST('token', 'alpha') === currentToken());
if (empty($user->id) || !$allowed || !$tokenok) {
	http_response_code(403);
	print json_encode(array('ok' => 0));
	exit;
}

// Liste verrouillée (cadenas au bout du titre de la liste) : « 1 » verrouillée, paramètre supprimé = déverrouillée
if (GETPOSTISSET('lock')) {
	$res = dol_set_user_param($db, $conf, $user, array('NSDTOOLS_COLLOCK_'.$key => (GETPOSTINT('lock') ? '1' : '')));
	print json_encode(array('ok' => ($res > 0 ? 1 : 0)));
	$db->close();
	exit;
}
// Liste verrouillée : ordre, largeurs, colonnes fixées, ajustement et colonnage ne changent plus tant que le cadenas est fermé
if (!empty($user->conf->{'NSDTOOLS_COLLOCK_'.$key}) && (GETPOSTISSET('order') || GETPOSTISSET('widths') || GETPOSTISSET('pinned') || GETPOSTISSET('nofit') || GETPOSTISSET('off'))) {
	print json_encode(array('ok' => 0, 'locked' => 1));
	$db->close();
	exit;
}

// Colonnage de cette liste désactivé (« 1 ») ou réactivé (paramètre supprimé) par l'utilisateur (picto au bout du titre de la liste)
if (GETPOSTISSET('off')) {
	$res = dol_set_user_param($db, $conf, $user, array('NSDTOOLS_COLOFF_'.$key => (GETPOSTINT('off') ? '1' : '')));
	print json_encode(array('ok' => ($res > 0 ? 1 : 0)));
	$db->close();
	exit;
}

// Mode téléphone des listes (picto au bout du titre de la liste) : « 1 » activé, « 2 » désactivé, pour toutes les listes de l'utilisateur
if (GETPOSTISSET('phone')) {
	$res = dol_set_user_param($db, $conf, $user, array('NSDTOOLS_COLPHONE' => (GETPOSTINT('phone') == 1 ? '1' : '2')));
	print json_encode(array('ok' => ($res > 0 ? 1 : 0)));
	$db->close();
	exit;
}

// Ajustement de la liste à la largeur de la page centrale (picto de la liste) : « 1 » = non ajustée, « 2 » = ajustée (une valeur « 0 » serait effacée
// par dol_set_user_param et l'option par défaut reprendrait la main) ; largeurs remises à zéro en même temps
if (GETPOSTISSET('nofit')) {
	$res = dol_set_user_param($db, $conf, $user, array('NSDTOOLS_COLNF_'.$key => (GETPOSTINT('nofit') ? '1' : '2')));
	if ($res > 0 && GETPOSTISSET('widths')) {
		$res = dol_set_user_param($db, $conf, $user, array('NSDTOOLS_COLW_'.$key => ''));
	}
	print json_encode(array('ok' => ($res > 0 ? 1 : 0)));
	$db->close();
	exit;
}

// Largeurs des colonnes (px par signature de la colonne) : enregistrées seules lorsque le paramètre est fourni
if (GETPOSTISSET('widths')) {
	$widths = array();
	$decoded = json_decode((string) GETPOST('widths', 'none'), true);
	if (is_array($decoded)) {
		foreach (array_slice($decoded, 0, 80, true) as $signature => $w) {
			if (is_string($signature) && $signature !== '' && dol_strlen($signature) <= 120 && is_numeric($w)) {
				$widths[$signature] = max(24, min(2000, (int) $w));
			}
		}
	}
	$res = dol_set_user_param($db, $conf, $user, array('NSDTOOLS_COLW_'.$key => $widths ? json_encode($widths) : ''));
	if (!GETPOSTISSET('order')) {
		print json_encode(array('ok' => ($res > 0 ? 1 : 0)));
		$db->close();
		exit;
	}
}

// Colonnes fixées à gauche (option NSDTOOLS_LISTCOLS_PIN) : signatures dans l'ordre du bloc fixe, enregistrées avec l'ordre ou seules
if (GETPOSTISSET('pinned')) {
	$pinned = array();
	$decoded = json_decode((string) GETPOST('pinned', 'none'), true);
	if (is_array($decoded)) {
		foreach (array_slice($decoded, 0, 80) as $signature) {
			if (is_string($signature) && $signature !== '' && dol_strlen($signature) <= 120) {
				$pinned[] = $signature;
			}
		}
	}
	$res = dol_set_user_param($db, $conf, $user, array('NSDTOOLS_COLF_'.$key => $pinned ? json_encode($pinned) : ''));
	if (!GETPOSTISSET('order')) {
		print json_encode(array('ok' => ($res > 0 ? 1 : 0)));
		$db->close();
		exit;
	}
}

// Ordre : liste des signatures des colonnes (textes courts), 80 au maximum
$order = array();
$decoded = json_decode((string) GETPOST('order', 'none'), true);
if (is_array($decoded)) {
	foreach (array_slice($decoded, 0, 80) as $signature) {
		if (is_string($signature) && $signature !== '' && dol_strlen($signature) <= 120) {
			$order[] = $signature;
		}
	}
}

$res = dol_set_user_param($db, $conf, $user, array('NSDTOOLS_COLS_'.$key => $order ? json_encode($order) : ''));
print json_encode(array('ok' => ($res > 0 ? 1 : 0)));
$db->close();
