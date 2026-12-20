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
 * \file    nsdtools/ajax/copylines_targets.php
 * \ingroup nsdtools
 * \brief   Documents brouillon du même type proposés dans la popup « Copier les lignes cochées vers un autre document » (option
 *          NSDTOOLS_COPYLINES) : recherche sur la référence, la référence du tiers et le nom du tiers, 30 résultats au plus, en JSON.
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

dol_include_once('/nsdtools/lib/nsdtools.lib.php');

top_httphead('application/json');

$element = GETPOST('element', 'aZ09');
$exclude = GETPOSTINT('exclude');
$search = trim(GETPOST('search', 'alphanohtml'));

$targets = nsdtoolsCopyTargets();
$objects = nsdtoolsObjects();
// Droit de modifier un document de ce type (un des droits de l'objet suffit), comme pour copier les lignes
$canwrite = false;
if (isset($objects[$element]) && isModEnabled($objects[$element]['module'])) {
	foreach ($objects[$element]['rights'] as $right) {
		if (call_user_func_array(array($user, 'hasRight'), $right)) {
			$canwrite = true;
		}
	}
}
// Jeton vérifié ici aussi : main.inc.php ne le contrôle que si MAIN_SECURITY_CSRF_WITH_TOKEN est active
$tokenok = (GETPOST('token', 'alpha') !== '' && GETPOST('token', 'alpha') === currentToken());
if (empty($user->id) || !getDolGlobalInt('NSDTOOLS_COPYLINES', 1) || !isset($targets[$element]) || !$canwrite || !$tokenok) {
	http_response_code(403);
	print json_encode(array('ok' => 0));
	exit;
}
$t = $targets[$element];

$sql = "SELECT t.rowid, t.ref, ".($t['refcol'] ? "t.".$t['refcol'] : "''")." as refthird, s.nom as thirdparty";
$sql .= " FROM ".MAIN_DB_PREFIX.$t['table']." as t";
$sql .= " LEFT JOIN ".MAIN_DB_PREFIX."societe as s ON s.rowid = t.fk_soc";
$sql .= " WHERE t.entity IN (".getEntity($t['entity']).")";
$sql .= " AND t.fk_statut = 0";
if ($exclude > 0) {
	$sql .= " AND t.rowid <> ".((int) $exclude);
}
if (!empty($user->socid)) {
	$sql .= " AND t.fk_soc = ".((int) $user->socid);	// Utilisateur externe : seulement les documents de son tiers
}
if ($search !== '') {
	$like = "'%".$db->escape($db->escapeforlike($search))."%'";
	$sql .= " AND (t.ref LIKE ".$like.($t['refcol'] ? " OR t.".$t['refcol']." LIKE ".$like : "")." OR s.nom LIKE ".$like.")";
}
$sql .= " ORDER BY t.rowid DESC";
$sql .= $db->plimit(30);

$out = array();
$resql = $db->query($sql);
if ($resql) {
	while ($o = $db->fetch_object($resql)) {
		$out[] = array('id' => (int) $o->rowid, 'ref' => (string) $o->ref, 'refthird' => (string) $o->refthird, 'thirdparty' => (string) $o->thirdparty);
	}
}
print json_encode(array('ok' => 1, 'items' => $out));
$db->close();
