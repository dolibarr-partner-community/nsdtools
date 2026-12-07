/* Module nsdtools : recherche dans les tableaux « Lier à… » des fiches (choix des éléments à lier)
 * Une ligne de filtres sous les titres, un champ par colonne : les lignes qui ne contiennent pas le texte saisi sont masquées
 * (sans tenir compte des majuscules ni des accents, plusieurs colonnes combinées). Colonne des montants : > ou < suivi d'un nombre
 * pour comparer. Les lignes cochées restent toujours visibles. Boutons Lier / Annuler flottants en bas de l'écran. Réglages : window.nsdtoolsLinkto (textes). */
(function () {
	"use strict";
	var cfg = window.nsdtoolsLinkto || {};

	// Texte comparable : minuscules, sans accents, espaces fusionnées
	function norm(s) {
		s = String(s || "").toLowerCase();
		if (s.normalize) { s = s.normalize("NFD").replace(/[̀-ͯ]/g, ""); }
		return s.replace(/[\s  ]+/g, " ").trim();
	}
	// Nombre d'un montant affiché (1 234,56 ou 1,234.56)
	function num(s) {
		s = String(s || "").replace(/[^\d,.\-]/g, "");
		if (s.indexOf(",") >= 0 && s.indexOf(".") >= 0) {
			s = (s.lastIndexOf(",") > s.lastIndexOf(".")) ? s.replace(/\./g, "").replace(",", ".") : s.replace(/,/g, "");
		} else {
			s = s.replace(",", ".");
		}
		var n = parseFloat(s);
		return isNaN(n) ? null : n;
	}
	// Une cellule correspond-elle au filtre ?
	function match(cell, filter, numeric) {
		if (filter === "") { return true; }
		var m = numeric ? /^\s*(>=|<=|>|<|=)\s*(.+)$/.exec(filter) : null;
		if (m) {
			var v = num(cell), f = num(m[2]);
			if (v === null || f === null) { return false; }
			switch (m[1]) {
				case ">": return v > f;
				case "<": return v < f;
				case ">=": return v >= f;
				case "<=": return v <= f;
				default: return v === f;
			}
		}
		var words = norm(filter).split(" "), text = norm(cell), plain = text.replace(/ /g, "");
		for (var i = 0; i < words.length; i++) {
			if (words[i] !== "" && text.indexOf(words[i]) < 0 && plain.indexOf(words[i]) < 0) { return false; }
		}
		return true;
	}

	function setup(form) {
		var table = form.querySelector("table");
		if (!table || table.getAttribute("data-nsdtools-linkto")) { return; }
		var rows = table.rows, head = null, i;
		for (i = 0; i < rows.length; i++) {
			if (/\bliste_titre\b/.test(rows[i].className)) { head = rows[i]; break; }
		}
		if (!head) { return; }
		// Boutons Lier / Annuler sous le tableau : flottants en bas de l'écran (feuille css/nsdtools-linkto.css)
		var actions = table.nextElementSibling;
		if (actions && actions.tagName === "DIV" && actions.querySelector("input[type=submit], button")) {
			actions.classList.add("nsdtools-linkto-actions");
		}
		var data = [];
		for (i = head.rowIndex + 1; i < rows.length; i++) { data.push(rows[i]); }
		if (data.length < 2) { return; }
		table.setAttribute("data-nsdtools-linkto", "1");

		var tr = document.createElement("tr"), inputs = [], count = null;
		tr.className = "liste_titre liste_titre_filter nsdtools-linkto-filter";
		for (i = 0; i < head.cells.length; i++) {
			var hc = head.cells[i], td = document.createElement("td"), label = (hc.textContent || "").trim();
			td.className = hc.className;
			if (label === "") {
				// Colonne des cases à cocher : nombre de lignes affichées et bouton pour vider les filtres
				td.className += " nowraponall";
				count = document.createElement("span");
				count.className = "opacitymedium small";
				var clear = document.createElement("a");
				clear.href = "#";
				clear.className = "marginleftonlyshort";
				clear.title = cfg.clear || "";
				clear.innerHTML = '<span class="fa fa-times"></span>';
				clear.addEventListener("click", function (e) {
					e.preventDefault();
					inputs.forEach(function (o) { o.input.value = ""; });
					apply();
				});
				td.appendChild(count);
				td.appendChild(clear);
			} else {
				var inp = document.createElement("input");
				inp.type = "text";
				inp.className = "flat maxwidth150 widthcentpercentminusx";
				inp.placeholder = label;
				inp.autocomplete = "off";
				td.appendChild(inp);
				inputs.push({input: inp, col: i, numeric: /\bright\b/.test(hc.className)});
			}
			tr.appendChild(td);
		}
		head.parentNode.insertBefore(tr, head.nextSibling);

		function apply() {
			var shown = 0;
			data.forEach(function (row) {
				var cb = row.querySelector("input[type=checkbox], input[type=radio]"), ok = !!(cb && cb.checked);
				if (!ok) {
					ok = inputs.every(function (o) {
						var cell = row.cells[o.col];
						return match(cell ? cell.textContent : "", o.input.value.trim(), o.numeric);
					});
				}
				row.style.display = ok ? "" : "none";
				if (ok) { shown++; }
			});
			if (count) { count.textContent = shown + " / " + data.length; }
		}
		inputs.forEach(function (o) {
			o.input.addEventListener("input", apply);
			// Entrée : ne pas envoyer le formulaire (il lierait les éléments cochés)
			o.input.addEventListener("keydown", function (e) { if (e.key === "Enter") { e.preventDefault(); } });
		});
		apply();
	}

	function init() {
		var forms = document.querySelectorAll('form[name^="formlinked"]:not([name^="formlinkedbyref"])');
		for (var i = 0; i < forms.length; i++) { setup(forms[i]); }
		// Ouverture d'une liste par le menu « Lier à… » : curseur dans le premier champ de recherche
		document.addEventListener("click", function (e) {
			var a = e.target && e.target.closest ? e.target.closest("a.linkto") : null;
			if (!a) { return; }
			setTimeout(function () {
				var box = document.getElementById((a.getAttribute("rel") || "") + "list");
				var first = box ? box.querySelector(".nsdtools-linkto-filter input") : null;
				if (first && first.offsetParent !== null) { first.focus(); }
			}, 50);
		});
	}
	if (document.readyState === "loading") { document.addEventListener("DOMContentLoaded", init); } else { init(); }
})();
