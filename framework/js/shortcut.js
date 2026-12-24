/* Provenance : framework NSINFO (module nsinfo 24.1.3), repris par framework.py : ne pas modifier ici (modifier nsinfo puis relancer « framework ») */
/* Copyright (C) 2026 Nicolas Silobre <contact@ns-info.fr>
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

/*
 * Raccourcis clavier du framework NSINFO (ES5, jQuery) : combinaison d'un événement clavier, combinaisons réservées
 * par le navigateur, le système ou Dolibarr, combinaisons libres proposées.
 * Format : modificateurs dans l'ordre Ctrl, Alt, Shift puis la touche (ex. « Ctrl+Enter », « Alt+Shift+K ») ; Cmd (Mac) = Ctrl.
 *
 * window.nsinfoShortcut.combo(event)          combinaison de l'événement, vide pour une touche de modification seule
 * window.nsinfoShortcut.match(event, valeur)  l'événement correspond-il au raccourci enregistré ?
 * window.nsinfoShortcut.refusal(combinaison)  clé de langue du refus (NsinfoShortcutBrowser, ...), vide si libre
 * window.nsinfoShortcut.candidates            combinaisons proposées, dans l'ordre
 */
(function ($) {
	if (window.nsinfoShortcut) return;
	/* Combinaisons réservées : navigateurs (Chrome, Firefox, Edge), système (Windows, Linux, Mac) et Dolibarr (touches d'accès) */
	var reserved = {};
	function add(list, who, prefix) { $.each(list.split(" "), function (i, k) { reserved[(prefix || "") + k] = who; }); }
	add("A B C D E F G H I J K L M N O P Q R S T U V W X Y Z 0 1 2 3 4 5 6 7 8 9 Tab PageUp PageDown F4 F5 Plus Minus Insert Delete Home End ArrowLeft ArrowRight", "NsinfoShortcutBrowser", "Ctrl+");
	add("A B C D E G H I J K M N O P Q R S T U W X Y Z Tab Delete PageUp PageDown F5 Plus Minus", "NsinfoShortcutBrowser", "Ctrl+Shift+");
	add("D E F Home ArrowLeft ArrowRight ArrowUp ArrowDown Enter F4 Space Tab", "NsinfoShortcutBrowser", "Alt+");
	add("F1 F3 F5 F6 F7 F10 F11 F12 Escape Tab Backspace Space", "NsinfoShortcutBrowser", "");
	add("Shift+Tab Shift+F5 Shift+F10 Shift+Space Shift+Enter Shift+Delete Shift+Insert Ctrl+Space", "NsinfoShortcutBrowser", "");
	add("Ctrl+Alt+Delete Ctrl+Alt+T Ctrl+Alt+L Ctrl+Alt+D Ctrl+Alt+ArrowLeft Ctrl+Alt+ArrowRight Ctrl+Alt+ArrowUp Ctrl+Alt+ArrowDown Alt+F4 Alt+Tab Alt+Space Ctrl+Escape Ctrl+Shift+Escape", "NsinfoShortcutSystem", "");
	add("A B L N P S U", "NsinfoShortcutDolibarr", "Alt+");
	add("A B L N P S U", "NsinfoShortcutDolibarr", "Alt+Shift+");
	/* Combinaisons proposées, dans l'ordre */
	var candidates = ["Enter", "Ctrl+Enter", "Alt+Shift+Enter", "Alt+Shift+V", "Alt+Shift+K", "Alt+Shift+Y", "Alt+Shift+J", "Ctrl+Alt+V", "Ctrl+Alt+K", "Ctrl+Alt+Enter", "F9", "F8"];

	function keyName(e) {
		var c = e.code || "";
		/* Lettre tapée (AZERTY, QWERTZ...) ; touche physique seulement si Alt ou Ctrl modifie le caractère */
		if (e.key && e.key.length === 1 && /[a-z]/i.test(e.key)) return e.key.toUpperCase();
		if (/^Key[A-Z]$/.test(c)) return c.substr(3);
		if (/^(Digit|Numpad)[0-9]$/.test(c)) return c.slice(-1);
		if (c === "NumpadEnter") return "Enter";
		var k = e.key;
		if (k === " " || k === "Spacebar") return "Space";
		if (k === "+" || c === "NumpadAdd" || c === "Equal") return "Plus";
		if (k === "-" || c === "NumpadSubtract" || c === "Minus") return "Minus";
		if (k === "Esc") return "Escape";
		if (k && k.length === 1) return k.toUpperCase();
		return k || "";
	}
	/* Combinaison d'un événement clavier ; vide pour une touche de modification seule */
	function combo(e) {
		var k = keyName(e);
		if (!k || /^(Control|Alt|Shift|Meta|AltGraph|OS|CapsLock|Dead|Unidentified)$/.test(k)) return "";
		var m = [];
		if (e.ctrlKey || e.metaKey) m.push("Ctrl");
		if (e.altKey) m.push("Alt");
		if (e.shiftKey) m.push("Shift");
		m.push(k);
		return m.join("+");
	}
	/* Raison du refus d'une combinaison, vide si elle est libre */
	function refusal(c) {
		if (reserved[c]) return reserved[c];
		/* Lettre, chiffre ou signe sans Ctrl ni Alt : il s'écrirait dans le champ */
		if (!/(^|\+)(Ctrl|Alt)\+/.test(c) && !/^(Shift\+)?(Enter|F[0-9]{1,2}|Insert)$/.test(c)) return "NsinfoShortcutTyping";
		return "";
	}
	window.nsinfoShortcut = {
		combo: combo,
		match: function (e, value) { return !!value && combo(e) === value; },
		refusal: refusal,
		candidates: candidates
	};
})(jQuery);
