#!/usr/bin/env php -d memory_limit=256M
<?php
/**
 * buildzip.php
 *
 * Copyright (c) 2023-2025 Eric Seigne <eric.seigne@cap-rel.fr>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/*
   Le but de ce script PHP en ligne de commande est de créer un paquet zip de votre module
   comme alternative au « build zip » web ou au script perl makepack
*/

// ============================================= configuration

/**
 * liste des fichiers et dossiers de votre module
 *
 * @var string[]
 */
$listOfModuleContent = [
	'admin',
	'ajax',
	'backport',
	'class',
	'css',
	'COPYING',
	'core',
	'img',
	'js',
	'langs',
	'lib',
	'sql',
	'tpl',
	'*.md',
	'*.json',
	'*.php',
	'modulebuilder.txt',
];

/**
 * si vous voulez exclure certains fichiers de votre zip
 *
 * @var string[]
 */
$exclude_list = [
	'/^.git$/',
	'/.*js.map/',
	'/DEV.md/'
];

// ============================================= fin de la configuration

/**
 * détection automatique du nom et de la version du module à partir du nom du fichier
 *
 * @return  (string|string)[] nom du module et version du module
 */
function detectModule()
{
	$name  = $version = "";
	$tab = glob("core/modules/mod*.class.php");
	if (count($tab) == 0) {
		echo "[fail] Error on auto detect data : there is no mod*.class.php file into core/modules dir\n";
		exit(-1);
	}
	if (count($tab) == 1) {
		$file = $tab[0];
		$pattern = "/.*mod(?<mod>.*)\.class\.php/";
		if (preg_match_all($pattern, $file, $matches)) {
			$name = strtolower(reset($matches['mod']));
		}

		echo "extract data from $file\n";
		if (!file_exists($file) || $name == "") {
			echo "[fail] Error on auto detect data\n";
			exit(-2);
		}
	} else {
		echo "[fail] Error there is more than one mod*.class.php file into core/modules dir\n";
		exit(-3);
	}

	//extraire la version du fichier
	$contents = file_get_contents($file);
	$pattern = "/^.*this->version\s*=\s*'(?<version>.*)'\s*;.*\$/m";

	// rechercher et stocker toutes les occurrences trouvées dans $matches
	if (preg_match_all($pattern, $contents, $matches)) {
		$version = reset($matches['version']);
	}

	if (version_compare($version, '0.0.1', '>=') != 1) {
		echo "[fail] Error auto extract version fail\n";
		exit(-4);
	}

	echo "module name = $name, version = $version\n";
	return [(string) $name, (string) $version];
}

/**
 * supprimer récursivement un dossier
 *
 * @param   string  $dir  chemin du dossier à supprimer
 *
 * @return bool true en cas de succès, false en cas d'échec.
 */
function delTree($dir)
{
	$files = array_diff(scandir($dir), array('.', '..'));
	foreach ($files as $file) {
		(is_dir("$dir/$file")) ? delTree("$dir/$file") : secureUnlink("$dir/$file");
	}
	return rmdir($dir);
}


/**
 * supprimer de façon sûre un fichier ou un dossier, avec double contrôle
 * (ne pas se fier au retour de unlink)
 *
 * @param   string  $path  chemin complet à supprimer
 *
 * @return bool true en cas de succès ($path n'existe plus à la fin du traitement), sinon sortie
 */
function secureUnlink($path)
{
	if (file_exists($path)) {
		if (unlink($path)) {
			//vérifier ensuite que la suppression a bien eu lieu
			clearstatcache();
			if (file_exists($path)) {	// @phpstan-ignore-line
				echo "[fail] unlink of $path fail !\n";
				exit(-5);
			}
		} else {
			echo "[fail] unlink of $path fail !\n";
			exit(-6);
		}
	}
	return true;
}

/**
 * créer un dossier et vérifier qu'il existe
 *
 * @param   string  $path  chemin du dossier à créer
 *
 * @return bool true en cas de succès ($path existe à la fin du traitement), sinon sortie
 */
function mkdirAndCheck($path)
{
	if (mkdir($path)) {
		clearstatcache();
		if (is_dir($path)) {
			return true;
		}
	}
	echo "[fail] Error on $path (mkdir)\n";
	exit(7);
}

/**
 * vérifier si ce nom de fichier est concerné par le filtre d'exclusion
 *
 * @param   string  $filename  nom du fichier à vérifier
 *
 * @return bool true si le fichier est dans la liste d'exclusion
 */
function is_excluded($filename)
{
	global $exclude_list;
	$count = 0;
	$notused = preg_filter($exclude_list, '1', $filename, -1, $count);
	if ($count > 0) {
		echo " - exclude $filename\n";
		return true;
	}
	return false;
}

/**
 * copie récursive de fichiers et de dossiers
 *
 * @param   string  $src  dossier source
 * @param   string  $dst  dossier cible
 *
 * @return bool true en cas de succès, false en cas d'échec.
 */
function rcopy($src, $dst)
{
	if (is_dir($src)) {
		// Créer le dossier de destination s'il n'existe pas
		mkdirAndCheck($dst);
		// ouvrir le dossier source
		$dir = opendir($src);

		// Parcourir les fichiers du dossier source
		while ($file = readdir($dir)) {
			if (($file != '.') && ($file != '..')) {
				if (is_dir($src . '/' . $file)) {
					// Appel récursif de la fonction de copie
					// pour le sous-dossier
					if (!rcopy($src . '/' . $file, $dst . '/' . $file)) {
						return false;
					}
				} else {
					if (!is_excluded($file)) {
						if (!copy($src . '/' . $file, $dst . '/' . $file)) {
							return false;
						}
					}
				}
			}
		}
		closedir($dir);
	} elseif (is_file($src)) {
		if (!is_excluded($src)) {
			if (!copy($src, $dst)) {
				return false;
			}
		}
	}
	return true;
}

/**
 * créer un fichier zip contenant uniquement du code PHP, sans dépendances externes
 * sans appeler l'exécutable « zip » par exemple
 *
 * @param   string  	$folder  dossier à utiliser comme racine du zip
 * @param   ZipArchive  $zip     objet zip (ZipArchive)
 * @param   string  	$root    chemin racine relatif dans le zip
 *
 * @return bool true en cas de succès, false en cas d'échec.
 */
function zipDir($folder, &$zip, $root = "")
{
	foreach (new \DirectoryIterator($folder) as $f) {
		if ($f->isDot()) {
			continue;
		} //ignorer . ..
		$src = $folder . '/' . $f;
		$dst = substr($f->getPathname(), strlen($root));
		if ($f->isDir()) {
			if ($zip->addEmptyDir($dst)) {
				if (zipDir($src, $zip, $root)) {
					continue;
				} else {
					return false;
				}
			} else {
				return false;
			}
		}
		if ($f->isFile()) {
			if (! $zip->addFile($src, $dst)) {
				return false;
			}
		}
	}
	return true;
}

/**
 * partie principale du script
 */

list($mod, $version) = detectModule();
$outzip = sys_get_temp_dir() . "/module_" . $mod . "-" . $version . ".zip";
if (file_exists($outzip)) {
	secureUnlink($outzip);
}

//copier toutes les sources dans le dossier temporaire du système
$tmpdir = tempnam(sys_get_temp_dir(), $mod . "-module");
secureUnlink($tmpdir);
mkdirAndCheck($tmpdir);
$dst = $tmpdir . "/" . $mod;
mkdirAndCheck($dst);

foreach ($listOfModuleContent as $moduleContent) {
	foreach (glob($moduleContent) as $entry) {
		if (!rcopy($entry, $dst . '/' . $entry)) {
			echo "[fail]  Error on copy " . $entry . " to " . $dst . "/" . $entry . "\n";
			echo "Please take time to analyze the problem and fix the bug\n";
			exit(-8);
		}
	}
}

$z = new ZipArchive();
$z->open($outzip, ZIPARCHIVE::CREATE);
zipDir($tmpdir, $z, $tmpdir . '/');
$z->close();
delTree($tmpdir);
if (file_exists($outzip)) {
	echo "[success] module archive is ready : $outzip ...\n";
} else {
	echo "[fail] build zip error\n";
	exit(-9);
}
