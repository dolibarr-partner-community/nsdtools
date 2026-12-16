/* Module Nsdtools (NS INFO) : listes aux colonnes déplaçables, redimensionnables et épinglées.
   Fichier statique mis en cache par le navigateur ; les réglages de la page sont dans window.nsdtoolsListCols (pied de page, voir class/actions_nsdtools.class.php). */
jQuery(function() {
	var cfg = window.nsdtoolsListCols;
	if (!cfg) { return; }
	/* Mode téléphone des listes (écran de moins de 768 px) : liste jamais ajustée à la largeur de la page (picto ⟷ masqué), pas d’épinglage des colonnes, et rien n’est
	   enregistré (largeurs, ajustement) : de retour sur un écran d’ordinateur, la liste retrouve son état d’avant */
	var narrow = !!(window.matchMedia && window.matchMedia("(max-width: 767px)").matches);	/* écran de téléphone */
	cfg.phonemode = !!(cfg.phone && narrow);
	if (cfg.phonemode) {
		cfg.nofit = 1;
		cfg.pin = 0;
		cfg.pinned = [];
	}
	var table = null, best = 0;
	/* Ligne des titres des colonnes : la première ligne « liste_titre » sans champ de recherche (dans les listes de certains modules, la ligne des filtres est aussi une ligne « liste_titre », avant les titres ; la colonne des actions est ignorée, son menu des champs a un champ de recherche) */
	function titleRow(t) {
		var rows = jQuery(t.rows).filter(".liste_titre"), found = rows.filter(function() {
			return jQuery(this).children("th, td").length >= 3 && jQuery(this).children("th, td").not(".maxwidthsearch").find("input:not([type=hidden]):not([type=checkbox]), select, textarea").length === 0;
		}).first();
		return found.length ? found : rows.first();
	}
	jQuery("table.liste").each(function() {
		var n = titleRow(this).children("th, td").length;
		if (n >= 3 && this.rows.length > best) { table = jQuery(this); best = this.rows.length; }
	});
	/* Liste dont le tableau n’a pas la classe « liste » (paiements des charges sociales…) : le tableau de la zone centrale qui a une ligne de titres « liste_titre » */
	if (!table) {
		jQuery("#id-right table.noborder, #id-right table.tagtable").each(function() {
			if (jQuery(this).parents("table").length || !jQuery(this.rows).filter(".liste_titre").length) { return; }
			var n = titleRow(this).children("th, td").length;
			if (n >= 3 && this.rows.length > best) { table = jQuery(this); best = this.rows.length; }
		});
	}
	if (!table) { return; }
	var head = titleRow(table[0]), n = head.children("th, td").length;
	if (head.children("th, td").filter(function() { return (this.colSpan || 1) > 1; }).length) { return; }
	table.addClass("nsdtools-colstable");
	/* Ligne des champs de recherche au-dessus des titres, comme dans les listes standard de Dolibarr (les listes de certaines pages, comme les prix spécifiques d’un client, l’affichent sous les titres) */
	(function() {
		var hr = head[0], rows = table[0].rows, i = Array.prototype.indexOf.call(rows, hr), next = i >= 0 ? rows[i + 1] : null;
		if (next && next.cells.length === hr.cells.length && jQuery(next).hasClass("liste_titre") && jQuery(next).children("td, th").not(".maxwidthsearch").find("input:not([type=hidden]):not([type=checkbox]), select").length) {
			jQuery(next).addClass("liste_titre_filter");
			hr.parentNode.insertBefore(next, hr);
		}
	})();
	/* Colonne des actions (boutons de recherche) repérée dans la ligne des filtres : certaines listes (stocks des produits…) ne donnent pas la classe « maxwidthsearch » à son
	   titre ; le titre reçoit alors la classe nsdtools-colaction : la colonne reste à sa place, sans poignée, et porte les boutons ↺ et ⟷ (au lieu d’une ligne au-dessus de la liste) */
	(function() {
		var fr = jQuery(table[0].rows).filter(".liste_titre_filter").first()[0];
		if (!fr) {	/* ligne des filtres sans la classe liste_titre_filter (paiements des charges sociales…) : la ligne de titres qui porte le bouton de recherche */
			fr = jQuery(table[0].rows).filter(".liste_titre").not(head).filter(function() { return jQuery(this).find("[name=button_search], [name=button_search_x], .button_search").length > 0; }).first()[0];
		}
		if (!fr) { return; }
		var col = 0, at = [];	/* position de chaque cellule en colonnes (une cellule de filtre peut couvrir plusieurs colonnes) */
		jQuery(fr.cells).each(function() {
			if (this.colSpan === 1 && (jQuery(this).is(".maxwidthsearch") || jQuery(this).find("[name=button_search], [name=button_search_x], .button_search").length)) { at.push(col); }
			col += this.colSpan || 1;
		});
		if (col !== n) { return; }
		at.forEach(function(k) { jQuery(head[0].cells[k]).addClass("nsdtools-colaction"); });
	})();

	function cells(row) { return Array.prototype.slice.call(row.cells); }
	var rowsCache = null;
	function dataRows() {	/* lignes avec une cellule par colonne (les lignes avec colspan, totaux, groupes, restent telles quelles) ; calculées une fois : les lignes ne changent pas, seules leurs cellules sont déplacées */
		if (!rowsCache) {
			rowsCache = jQuery(table[0].rows).filter(function() {
				return this.cells.length === n && !cells(this).some(function(c) { return c.colSpan > 1; });
			});
		}
		return rowsCache;
	}
	function titles() { return head.children("th, td"); }
	function fixed(cell) { return jQuery(cell).is(".maxwidthsearch, .nsdtools-colaction") || jQuery(cell).find("input[type=checkbox]").length > 0; }
	function signature(cell, i, seen) {
		var link = jQuery(cell).find("a[href*=\"sortfield=\"]").first().attr("href") || "", m = /[?&]sortfield=([^&]+)/.exec(link);
		var sig = m ? decodeURIComponent(m[1]) : (jQuery.trim(jQuery(cell).attr("title") || jQuery(cell).text()).toLowerCase() || "col" + i);
		sig = sig.substr(0, 100);
		while (seen[sig]) { sig += "+"; }
		seen[sig] = 1;
		return sig;
	}
	var sigNodes = null, sigCache = [];
	function signatures() {	/* recalculées seulement quand l’ordre des titres a changé (déplacement, colonne fixée) */
		var nodes = titles().get();
		if (!sigNodes || sigNodes.length !== nodes.length || !nodes.every(function(el, k) { return el === sigNodes[k]; })) {
			var seen = {};
			sigCache = nodes.map(function(el, i) { return signature(el, i, seen); });
			sigNodes = nodes;
		}
		return sigCache.slice();
	}

	var pinned = cfg.pin && cfg.pinned ? cfg.pinned.slice() : [];
	/* Ordre naturel des colonnes, comme si aucune n’était fixée (enregistré comme ordre) : une colonne libérée retrouve sa place */
	var base = [];
	/* Met les colonnes dans l’ordre donné (signatures) : les colonnes fixes gardent leur place, les autres suivent l’ordre, les inconnues après */
	function applyOrder(order) {
		var sigs = signatures(), movable = [], perm = [], i;
		titles().each(function(k) { if (!fixed(this)) { movable.push(k); } });
		var sorted = movable.slice().sort(function(a, b) {
			var pa = order.indexOf(sigs[a]), pb = order.indexOf(sigs[b]);
			pa = pa < 0 ? 100000 + a : pa; pb = pb < 0 ? 100000 + b : pb;
			return pa - pb;
		});
		var next = 0;
		for (i = 0; i < n; i++) { perm.push(movable.indexOf(i) < 0 ? i : sorted[next++]); }
		if (perm.every(function(v, k) { return v === k; })) { return; }
		dataRows().each(function() {
			var row = this, c = cells(row);
			perm.forEach(function(from) { row.appendChild(c[from]); });
		});
		mark();
	}

	/* Les titres des colonnes déplaçables ont une poignée (grille de six carrés) : seule la poignée lance le glisser, le titre trie toujours la liste */
	function mark() {
		sigNodes = null;
		titles().each(function() {
			if (!cfg.lock && !fixed(this) && !jQuery(this).children(".nsdtools-colctl").length) {	/* liste verrouillée : ni poignée, ni œil, ni punaise */
				var pin = cfg.pin ? "<span class=\"nsdtools-colpin\"><span class=\"fa fa-thumbtack\"></span></span>" : "";
				var hide = cfg.hide ? "<span class=\"nsdtools-colhide\" title=\"" + cfg.hidetitle + "\"><span class=\"fa fa-eye\"></span></span>" : "";
				jQuery(this).prepend("<span class=\"nsdtools-colctl\">" + hide + "<span class=\"nsdtools-colgrip" + (cfg.grip ? " nsdtools-colgrip-fa" : "") + "\" title=\"" + cfg.title + "\">" + (cfg.grip || "<i></i><i></i><i></i><i></i><i></i><i></i>") + "</span>" + pin + "</span>");
			}
		});
		refreshPins();
	}

	/* Colonnes fixées à gauche (option NSDTOOLS_LISTCOLS_PIN) : les colonnes fixes forment un bloc à gauche de la liste, dans l’ordre où elles ont été fixées ; une colonne fixée
	   plus tard se place à droite de la dernière fixée. Les cellules du bloc collent à gauche (position sticky) quand la liste défile horizontalement. */
	function refreshPins() {
		if (!cfg.pin) { return; }
		var sigs = signatures();
		titles().each(function(i) {
			var p = pinned.indexOf(sigs[i]) >= 0;
			jQuery(this).find(".nsdtools-colpin").toggleClass("nsdtools-colpinned", p).attr("title", p ? cfg.unpintitle : cfg.pintitle);
		});
	}
	function parseColor(s) {
		var m = /rgba?\(([^)]+)\)/.exec(s || "");
		if (!m) { return null; }
		var p = m[1].split(",").map(parseFloat);
		return {r: p[0], g: p[1], b: p[2], a: p.length > 3 ? p[3] : 1};
	}
	function rgb(c) { return "rgb(" + Math.round(c.r) + "," + Math.round(c.g) + "," + Math.round(c.b) + ")"; }
	function blend(under, c) { return {r: under.r * (1 - c.a) + c.r * c.a, g: under.g * (1 - c.a) + c.g * c.a, b: under.b * (1 - c.a) + c.b * c.a}; }
	/* Couleur d’une cellule sur la couleur opaque de sa ligne (calculée une fois par ligne) : un seul calcul de style par cellule au lieu d’une remontée jusqu’à la page */
	function cellBg(cell, under) {
		var c = parseColor(window.getComputedStyle(cell).backgroundColor);
		if (!c || c.a <= 0) { return rgb(under); }
		return rgb(c.a >= 1 ? c : blend(under, c));
	}
	function opaqueBg(el) { return rgb(opaqueColor(el)); }
	function opaqueColor(el) {	/* couleur de fond d’un élément telle qu’affichée (l’élément, sa ligne, le tableau, la page : couleurs translucides mélangées), opaque : les cellules qui défilent sous une cellule fixe ne doivent pas transparaître */
		var layers = [], node = el, out = {r: 255, g: 255, b: 255};
		while (node && node.nodeType === 1) {
			var c = parseColor(window.getComputedStyle(node).backgroundColor);
			if (c && c.a > 0) { layers.push(c); if (c.a >= 1) { break; } }
			node = node.parentElement;
		}
		for (var i = layers.length - 1; i >= 0; i--) { out = blend(out, layers[i]); }
		return out;
	}
	function baseLeft() {	/* bord gauche où collent les colonnes fixes : le bord du bloc qui défile horizontalement, sinon le bord droit du menu de gauche quand il reste fixe */
		var el = table[0].parentElement;
		while (el && el !== document.body && el !== document.documentElement) {
			var ox = window.getComputedStyle(el).overflowX;
			if (ox === "auto" || ox === "scroll" || (ox === "hidden" && el.classList.contains("nsdtools-noscrollx"))) { return Math.round((parseFloat(window.getComputedStyle(table[0]).borderLeftWidth) || 0) * 100) / 100; }	/* les cellules commencent après la bordure gauche du tableau : la colonne fixe colle au même endroit, elle ne bouge pas quand la liste commence à défiler */
			el = el.parentElement;
		}
		var idl = document.getElementById("id-left");
		if (idl) {
			var pos = window.getComputedStyle(idl).position;
			if (pos === "fixed" || pos === "sticky") { return Math.round(idl.getBoundingClientRect().right); }
		}
		return 0;
	}
	/* Largeur du bloc des colonnes fixes (--nsdtools-fix-w) : la barre de défilement horizontal du cadre commence à son bord droit (voir css/nsdtools.css.php) */
	function setFixW(w) { document.documentElement.style.setProperty("--nsdtools-fix-w", Math.max(0, Math.round(w)) + "px"); }
	function applySticky(onlyLeft) {	/* onlyLeft : seuls les décalages sont recalculés (largeur d’une colonne en cours de changement), les couleurs restent */
		if (!cfg.pin) { return; }
		if (onlyLeft === true && table.find(".nsdtools-colfix").length) {
			var lastIdx = -1, acc0 = baseLeft(), lefts = [];
			titles().each(function(k) { if (jQuery(this).hasClass("nsdtools-colfix")) { lastIdx = k; } });
			titles().each(function(k) { if (k <= lastIdx) { lefts.push(acc0); acc0 += this.getBoundingClientRect().width; } });
			dataRows().each(function() { var c = cells(this); for (var q = 0; q <= lastIdx; q++) { c[q].style.left = lefts[q] + "px"; } });
			setFixW(acc0 - baseLeft());
			return;
		}
		table.find(".nsdtools-colfix").each(function() { this.style.left = ""; this.style.backgroundColor = ""; }).removeClass("nsdtools-colfix nsdtools-colfixlast nsdtools-colfixfirst");
		var sigs = signatures(), last = -1, i;
		sigs.forEach(function(s, k) { if (pinned.indexOf(s) >= 0) { last = k; } });
		if (cfg.selleft && last < 0 && titles().first().is(".maxwidthsearch, .nsdtools-colaction")) { last = 0; }	/* la colonne de sélection à gauche reste visible quand la liste défile */
		if (last < 0) { setFixW(0); return; }
		var left = [], acc = baseLeft();
		titles().each(function(k) { if (k <= last) { left.push(acc); acc += this.getBoundingClientRect().width; } });
		var colors = [];
		dataRows().each(function() {
			var c = cells(this), row = [], under = opaqueColor(this);
			for (i = 0; i <= last; i++) { row.push(cellBg(c[i], under)); }
			colors.push(row);
		});
		setFixW(acc - baseLeft());
		dataRows().each(function(r) {
			var c = cells(this);
			for (i = 0; i <= last; i++) {
				c[i].style.left = left[i] + "px";
				c[i].style.backgroundColor = colors[r][i];
				jQuery(c[i]).addClass("nsdtools-colfix" + (i === last ? " nsdtools-colfixlast" : "") + (i === 0 ? " nsdtools-colfixfirst" : ""));
			}
		});
	}
	var scrollBox;	/* bloc qui fait défiler la liste horizontalement (cherché une fois), null : la page */
	function updateScrolled() {	/* liste défilée horizontalement : la bordure gauche du tableau est hors de vue (voir le CSS nsdtools-scrolled) */
		if (scrollBox === undefined) {
			var el = table[0].parentElement;
			scrollBox = null;
			while (el && el !== document.body && el !== document.documentElement) {
				var ox = window.getComputedStyle(el).overflowX;
				if (ox === "auto" || ox === "scroll") { scrollBox = el; break; }
				el = el.parentElement;
			}
		}
		table.toggleClass("nsdtools-scrolled", (scrollBox ? scrollBox.scrollLeft : window.pageXOffset) > 1);
	}
	var scrollQueued = false;
	document.addEventListener("scroll", function() {
		if (drag) { drag.rects = null; }	/* les titres ont bougé : positions mesurées à nouveau pendant un glisser */
		if (cfg.pin && !scrollQueued) { scrollQueued = true; window.requestAnimationFrame(function() { scrollQueued = false; updateScrolled(); }); }
	}, {capture: true, passive: true});
	function placePinned() {	/* les colonnes fixes d’abord, dans leur ordre, puis les autres dans leur ordre naturel */
		applyOrder(pinned.concat(base.filter(function(s) { return pinned.indexOf(s) < 0; })));
		if (frozen) { titles().each(function() { setWidth(this, parseInt(this.style.width, 10) || Math.round(this.getBoundingClientRect().width)); }); }	/* les largeurs du colgroup suivent les colonnes */
		refreshPins();
		applySticky();
	}
	function togglePin(cell) {
		var sig = signatures()[titles().get().indexOf(cell)], k = pinned.indexOf(sig);
		if (k >= 0) { pinned.splice(k, 1); } else { pinned.push(sig); }
		placePinned();
		save(base);
	}

	function save(order) {
		var data = {token: cfg.token, key: cfg.key, order: JSON.stringify(order)};
		if (cfg.pin) { data.pinned = JSON.stringify(pinned); }
		jQuery.post(cfg.url, data);
	}

	/* Largeur des colonnes (option NSDTOOLS_LISTCOLS_RESIZE) : poignée au bord droit de chaque titre, largeurs enregistrées par utilisateur et par signature de la colonne */
	var widths = cfg.widths || {}, frozen = false;
	/* La mise en page fixe lit les largeurs dans la PREMIÈRE ligne du tableau, souvent la ligne des filtres et non les titres : les largeurs sont données par un colgroup, qui est prioritaire */
	function setWidth(cell, w) {
		var idx = titles().get().indexOf(cell), cols = table.children("colgroup.nsdtools-cols");
		if (!cols.length) {
			cols = jQuery("<colgroup class=\"nsdtools-cols\"></colgroup>");
			for (var k = 0; k < n; k++) { cols.append("<col>"); }
			table.prepend(cols);
		}
		var col = cols.children().get(idx);
		if (col) { col.style.width = w + "px"; col.style.minWidth = w + "px"; }
		cell.style.width = w + "px"; cell.style.minWidth = w + "px"; cell.style.maxWidth = w + "px";
	}
	function freeze() {	/* chaque colonne reçoit sa largeur actuelle, le tableau reçoit une mise en page fixe : une colonne peut alors changer sans déplacer les autres */
		if (frozen) { return; }
		frozen = true;
		var sigs = signatures(), total = 0, ws = [];
		titles().each(function(i) {
			var w = widths[sigs[i]] ? Math.max(24, parseInt(widths[sigs[i]], 10)) : Math.round(this.getBoundingClientRect().width);
			ws.push(w); total += w;
		});
		titles().each(function(i) { setWidth(this, ws[i]); });
		table.css("table-layout", "fixed").addClass("nsdtools-fixedcols");
		setTableWidth(total);
	}
	function setTableWidth(w) {	/* !important : le style des listes donne width 100% et max-width 100%, ce qui écrasait les autres colonnes */
		table[0].style.setProperty("width", w + "px", "important");
		table[0].style.setProperty("min-width", w + "px", "important");
		table[0].style.setProperty("max-width", "none", "important");
		syncBand();
	}
	/* Le bandeau au-dessus de la liste (champs de recherche, boutons : .liste_titre_bydiv) suit la largeur donnée au tableau, sinon il garde la largeur de la page quand les colonnes sont rétrécies ou élargies */
	function syncBand() {
		var band = table.closest("div[class*=div-table-responsive]").prevAll(".liste_titre_bydiv").first();
		/* Largeur extérieure du bandeau (bordures et marges incluses : border-box) = largeur réelle du tableau affiché, mesurée après application de la largeur */
		if (band.length) {
			var wrap = table.closest("div[class*=div-table-responsive]"), w = table[0].getBoundingClientRect().width;
			/* Tableau dans un bloc qui défile (cadre propre) : le bandeau ne dépasse pas ce bloc, sinon sa largeur fixe élargit la page et une seconde barre de défilement horizontale apparaît sous le menu de gauche */
			if (wrap.length && (/auto|scroll/.test(window.getComputedStyle(wrap[0]).overflowX) || wrap.hasClass("nsdtools-noscrollx"))) { w = Math.min(w, wrap[0].clientWidth); }	/* clientWidth : sans la barre de défilement verticale du cadre */
			/* Liste non ajustée à la largeur de la page centrale : le bandeau suit la liste au-delà de la page (sinon il s’arrête au bord de la page) */
			band.css({boxSizing: "border-box", width: w + "px"});
			/* Liste plus large que la page, sans cadre qui défile : le bandeau suit la liste au-delà de la page (« important » : l’option NSDTOOLS_LISTBOX le plafonne à la largeur du cadre) */
			if (wrap.length && !/auto|scroll/.test(window.getComputedStyle(wrap[0]).overflowX)) { band[0].style.setProperty("max-width", "none", "important"); } else { band[0].style.setProperty("max-width", "100%"); }
		}
	}
	/* La hauteur de la ligne des filtres change avec les largeurs (champs qui passent à la ligne ou non) : le décalage des titres collants est mesuré à nouveau (js/nsdtools.js.php écoute le redimensionnement de la fenêtre) */
	function refreshStickyHeights() {
		window.requestAnimationFrame(function() { window.dispatchEvent(new Event("resize")); });
	}
	function totalWidth() { var t = 0; titles().each(function() { t += this.getBoundingClientRect().width; }); return Math.round(t); }
	function markResize() {
		if (!cfg.resize || cfg.lock) { return; }	/* liste verrouillée : pas de poignée de largeur */
		var todo = titles().filter(function() { return !fixed(this) && !jQuery(this).children(".nsdtools-colresize").length; }).get();
		var statics = todo.map(function(el) { return window.getComputedStyle(el).position === "static"; });	/* toutes les lectures, puis toutes les écritures */
		todo.forEach(function(el, k) {
			if (statics[k]) { el.style.position = "relative"; }
			jQuery(el).append("<span class=\"nsdtools-colresize\" title=\"" + cfg.resizetitle + "\"></span>");
		});
		sigNodes = null;
	}
	function saveWidths() {
		var sigs = signatures(), out = {};
		titles().each(function(i) { if (!fixed(this)) { out[sigs[i]] = Math.round(this.getBoundingClientRect().width); } });
		widths = out;
		if (cfg.phonemode) { return; }	/* mode téléphone : largeurs non enregistrées, celles de l’ordinateur sont gardées */
		jQuery.post(cfg.url, {token: cfg.token, key: cfg.key, widths: JSON.stringify(out)});
	}

	/* Colonne de sélection (boutons de recherche, sélecteur de champs, case des lignes) à gauche (option NSDTOOLS_LISTCOLS_SELLEFT, listes seulement) : la dernière colonne d’actions passe en premier */
	if (cfg.selleft) {
		var actionIdx = -1;
		titles().each(function(k) { if (jQuery(this).is(".maxwidthsearch, .nsdtools-colaction")) { actionIdx = k; } });
		if (actionIdx > 0) {
			table.addClass("nsdtools-selleft");
			dataRows().each(function() { var c = cells(this); if (c[actionIdx]) { this.insertBefore(c[actionIdx], c[0]); } });
		}
	}
	var existing = signatures();
	if (cfg.pin) { pinned = pinned.filter(function(sg) { return existing.indexOf(sg) >= 0; }); }
	base = cfg.order.filter(function(sg) { return existing.indexOf(sg) >= 0; });	/* l’ordre enregistré, puis les colonnes qu’il ne connaît pas, dans leur ordre d’origine */
	existing.forEach(function(sg) { if (base.indexOf(sg) < 0) { base.push(sg); } });
	if (cfg.order.length || pinned.length) { applyOrder(pinned.concat(base.filter(function(sg) { return pinned.indexOf(sg) < 0; }))); }
	mark();
	if (cfg.resize) {
		if (Object.keys(widths).length) { freeze(); }
		markResize();
	}
	applySticky();
	updateScrolled();
	syncBand();	/* liste plus large que la page sans largeurs enregistrées : le bandeau la suit aussi */
	var layoutQueued = false;
	function scheduleLayout() {	/* redimensionnement de la fenêtre (de nombreux événements par seconde) : colonnes fixes et bandeau recalculés une fois par image */
		if (layoutQueued) { return; }
		layoutQueued = true;
		window.requestAnimationFrame(function() { layoutQueued = false; applySticky(); syncBand(); });
	}
	jQuery(window).on("resize.nsdtoolspin load.nsdtoolspin", scheduleLayout);

	/* Bouton pour remettre les colonnes dans l’ordre de Dolibarr (dans la colonne d’actions des titres, sinon au-dessus de la liste) : l’ordre enregistré est supprimé, la liste est réaffichée */
	var reset = jQuery("<a href=\"#\" class=\"nsdtools-colreset\" title=\"" + cfg.reset + "\"><span class=\"fa fa-undo\"></span></a>");
	var actions = titles().filter(function() { return fixed(this); }).first();
	var listtitle = jQuery("table.table-fiche-title .titre").first();
	if (cfg.lock) { /* liste verrouillée : pas de remise en place */ } else if (actions.length) { actions.prepend(reset); } else if (listtitle.length) { listtitle.append(reset); reset.addClass("nsdtools-colreset-title"); } else { table.before(jQuery("<div class=\"right\"></div>").append(reset)); }	/* liste sans colonne d’actions : au bout du titre de la liste */
	/* Picto au bout du titre de la liste (après le nombre) : mode téléphone des listes de l’utilisateur, pour toutes ses listes ; seulement sur un écran de téléphone */
	var ptitle = jQuery("table.table-fiche-title .titre").first();
	if (narrow && ptitle.length && !jQuery(".nsdtools-colphone").length) {
		var ph = jQuery("<a href=\"#\" class=\"nsdtools-colphone" + (cfg.phone ? " nsdtools-colphone-on" : "") + "\" title=\"" + cfg.phonetitle + "\"></a>").append(cfg.phoneicon);
		/* juste après le nombre de lignes de la liste (avant les badges ajoutés par d’autres modules, « Export »…) */
		var pcount = ptitle.children(".totalnboflines").first();
		if (pcount.length) { pcount.after(ph); } else { ptitle.append(ph); }
		ph.on("click", function(ev) {
			ev.preventDefault();
			jQuery.post(cfg.url, {token: cfg.token, key: cfg.key, phone: cfg.phone ? "2" : "1"}).always(function() { window.location.reload(); });
		});
	}
	/* Picto à côté de la remise en place : ajuster ou non la liste à la largeur de la page centrale, choix enregistré pour l’utilisateur et cette liste */
	if (cfg.resize && !cfg.phonemode && !cfg.lock) {
		var fit = jQuery("<a href=\"#\" class=\"nsdtools-colfit" + (cfg.nofit ? "" : " nsdtools-colfit-on") + "\" title=\"" + (cfg.nofit ? cfg.fittitleoff : cfg.fittitleon) + "\"></a>").append(cfg.fiticon);
		/* ↺ et ce picto sur une même ligne, au-dessus du sélecteur de champs */
		reset.wrap("<span class=\"nsdtools-colbtns\"></span>").after(fit);
		fit.on("click", function(ev) {
			ev.preventDefault();
			jQuery.post(cfg.url, {token: cfg.token, key: cfg.key, nofit: cfg.nofit ? "0" : "1", widths: "{}"}).always(function() { window.location.reload(); });
		});
	}
	/* Cadenas au bout du titre de la liste (après les autres pictos et badges) : verrouille la liste dans la disposition choisie (ordre, largeurs, colonnes fixées,
	   ajustement) ; fermé, les poignées, l’œil, la punaise, la remise en place et l’ajustement disparaissent. Choix enregistré pour l’utilisateur et cette liste. */
	if (cfg.lock) {
		table.addClass("nsdtools-collocked");
		jQuery("body").addClass("nsdtools-listlocked");	/* le picto du colonnage (activer / désactiver) est masqué aussi */
	}
	if (!jQuery(".nsdtools-collock").length) {
		var lk = jQuery("<a href=\"#\" class=\"nsdtools-collock" + (cfg.lock ? " nsdtools-collock-on" : "") + "\" title=\"" + cfg.locktitle + "\"></a>").append(cfg.lockicon);
		var ltitle = jQuery("table.table-fiche-title .titre").first();
		if (ltitle.length) { ltitle.append(lk); } else if (actions.length) { actions.prepend(lk); } else { table.before(jQuery("<div class=\"right\"></div>").append(lk)); }
		lk.on("click", function(ev) {
			ev.preventDefault();
			jQuery.post(cfg.url, {token: cfg.token, key: cfg.key, lock: cfg.lock ? "0" : "1"}).always(function() { window.location.reload(); });
		});
	}
	reset.on("click", function(ev) {
		ev.preventDefault();
		jQuery.post(cfg.url, {token: cfg.token, key: cfg.key, order: "[]", widths: "{}", pinned: "[]"}).always(function() { window.location.reload(); });
	});

	var drag = null, suppress = false;
	function titleAt(x) {	/* titre sous la souris, d’après les positions mesurées au début du glisser (ou après un défilement) */
		if (!drag.rects) {
			drag.rects = titles().get().map(function(el) { var r = el.getBoundingClientRect(); return {el: el, left: r.left, right: r.right, width: r.width, fixed: fixed(el)}; });
		}
		var found = null;
		drag.rects.forEach(function(r) { if (x >= r.left && x <= r.right) { found = r; } });
		return found;
	}
	function clearMarks() { titles().removeClass("nsdtools-coltarget-before nsdtools-coltarget-after"); }
	/* Redimensionnement d’une colonne : appui sur la poignée, glisser, relâcher (la largeur est enregistrée au relâchement) */
	var rz = null;
	table.on("pointerdown", ".nsdtools-colresize", function(ev) {
		if (ev.button > 0) { return; }
		ev.preventDefault();
		ev.stopPropagation();
		freeze();
		var cell = jQuery(this).closest("th, td")[0];
		rz = {cell: cell, x: ev.clientX, w: cell.getBoundingClientRect().width, others: totalWidth() - cell.getBoundingClientRect().width, moved: false};
		jQuery("body").addClass("nsdtools-colresizing");
	});
	var rzQueued = false;
	function rzApply() {	/* largeur de la colonne pour la dernière position de la souris */
		if (!rz || rz.lastX === undefined) { return; }
		var w = Math.max(24, Math.round(rz.w + rz.lastX - rz.x));
		rz.lastX = undefined;
		if (w !== Math.round(rz.w)) { rz.moved = true; }
		setWidth(rz.cell, w);
		setTableWidth(rz.others + w);
		if (cfg.pin && pinned.length) { applySticky(true); }
	}
	jQuery(document).on("pointermove.nsdtoolsresize", function(ev) {
		if (!rz) { return; }
		rz.lastX = ev.clientX;	/* plusieurs mouvements par image : seul le dernier est appliqué */
		if (rzQueued) { return; }
		rzQueued = true;
		window.requestAnimationFrame(function() { rzQueued = false; rzApply(); });
	});
	jQuery(document).on("pointerup.nsdtoolsresize pointercancel.nsdtoolsresize", function() {
		if (!rz) { return; }
		rzApply();	/* dernier mouvement pas encore appliqué */
		var d = rz;
		rz = null;
		jQuery("body").removeClass("nsdtools-colresizing");
		if (!d.moved) { return; }
		suppress = true;
		setTimeout(function() { suppress = false; }, 0);
		saveWidths();
		applySticky();
		refreshStickyHeights();
	});
	table.on("click", ".nsdtools-colresize", function(ev) { ev.stopPropagation(); ev.preventDefault(); });
	/* Double-clic sur le bord d’un titre (option NSDTOOLS_LISTCOLS_AUTOFIT) : chaque colonne prend la largeur de son contenu, titres exclus (plus large ou plus étroite qu’avant) */
	function autoFit() {
		freeze();
		var rows = dataRows().not(".liste_titre, .liste_titre_filter").get(), ws = [], total = 0;	/* les lignes de titres et de filtres ne sont pas mesurées : leurs champs (listes, calendriers) prennent la largeur de la colonne */
		var rowcells = rows.map(cells), capcols = [];	/* cellules de chaque ligne lues une fois */
		table.addClass("nsdtools-measure");
		titles().each(function(i) {
			var w = 0;
			if (fixed(this)) { ws.push(Math.round(this.getBoundingClientRect().width)); return; }
			rowcells.forEach(function(rc) {
				var cell = rc[i];
				if (!cell) { return; }
				var cs = window.getComputedStyle(cell), range = document.createRange();
				range.selectNodeContents(cell);
				var cw = range.getBoundingClientRect().width;
				jQuery(cell).find("input:not([type=hidden]), select, textarea").each(function() { cw = Math.max(cw, this.getBoundingClientRect().width); });
				w = Math.max(w, cw + (parseFloat(cs.paddingLeft) || 0) + (parseFloat(cs.paddingRight) || 0) + (parseFloat(cs.borderLeftWidth) || 0) + (parseFloat(cs.borderRightWidth) || 0));
			});
			capcols[i] = Math.ceil(w) + 2 > 420;
			ws.push(Math.min(420, Math.max(40, Math.ceil(w) + 2)));	/* 420 px au plus : un texte long (note, description) ferait sinon une colonne immense */
		});
		/* Écritures après toutes les mesures (une écriture entre deux mesures forcerait le navigateur à recalculer la mise en page à chaque colonne) */
		titles().each(function(i) {
			if (capcols[i] === undefined) { return; }
			var css = capcols[i] ? {overflow: "hidden", textOverflow: "ellipsis", whiteSpace: "nowrap"} : {overflow: "", textOverflow: "", whiteSpace: ""};
			rowcells.forEach(function(rc) {	/* colonne coupée au maximum : son texte se termine par des points de suspension au lieu de déborder sur la colonne suivante */
				if (rc[i]) { jQuery(rc[i]).css(css); }
			});
		});
		table.removeClass("nsdtools-measure");
		titles().each(function(i) { total += ws[i]; });
		/* Plus étroit que l’affichage en cours (le cadre de la liste, sinon le bloc qui l’entoure) : les colonnes libres se partagent le reste, au prorata de leur largeur, la liste remplit la largeur */
		var holder = table.closest("div[class*=div-table-responsive]"), avail = holder.length ? Math.floor(holder[0].clientWidth) - 2 : 0, free = 0, last = -1;
		/* Le bloc autour de la liste peut lui-même être plus large que la fenêtre (la page grandit avec la liste) : la largeur disponible est aussi limitée par la fenêtre, à partir du bord gauche de la liste */
		if (holder.length) { avail = Math.min(avail, availWidth()); }
		if (cfg.nofit) { avail = 0; }	/* liste non ajustée à la largeur de la page centrale : chaque colonne garde la largeur de son contenu, la liste peut déborder (défilement horizontal) */
		titles().each(function(i) { if (!fixed(this)) { free += ws[i]; last = i; } });
		if (avail > total && free > 0) {
			var extra = avail - total, given = 0;
			titles().each(function(i) {
				if (fixed(this)) { return; }
				var add = (i === last) ? extra - given : Math.floor(extra * ws[i] / free);
				ws[i] += add; given += add;
			});
			total = avail;
		} else if (avail > 0 && total > avail && free > 0) {
			/* Plus large que le cadre : les colonnes libres sont rétrécies au prorata (40 px au minimum, le texte se termine alors par des points de suspension) pour que la liste ne déborde pas */
			var over = total - avail, fixedw = total - free, room = Math.max(avail - fixedw, 40 * titles().length), k = room / free, tot2 = fixedw;
			titles().each(function(i) {
				if (fixed(this)) { return; }
				var nw = Math.max(40, Math.floor(ws[i] * k));
				if (nw < ws[i]) { rowcells.forEach(function(rc) { if (rc[i]) { jQuery(rc[i]).css({overflow: "hidden", textOverflow: "ellipsis", whiteSpace: "nowrap"}); } }); }
				ws[i] = nw;
			});
			titles().each(function(i) { if (!fixed(this)) { tot2 += ws[i]; } });
			total = tot2;
		}
		titles().each(function(i) { if (!fixed(this)) { setWidth(this, ws[i]); } });
		setTableWidth(total);
		saveWidths();
		applySticky();
		refreshStickyHeights();
		lastAvail = availWidth();
	}
	/* La largeur de la zone de page change (menu de gauche réduit ou agrandi, fenêtre redimensionnée) : une liste dont les largeurs sont fixées la suit. Ajustée à la largeur (ou plus large qu’elle) : les colonnes libres sont
	   mises à l’échelle de la nouvelle largeur, au prorata ; sinon les largeurs choisies sont laissées telles quelles */
	function availWidth() {
		var holder = table.closest("div[class*=div-table-responsive]");
		if (!holder.length) { return 0; }
		/* 56 px : ce que la page garde à droite de la liste (marge de la fiche et du cadre) ; fixe, une mesure serait modifiée par la largeur de la liste elle-même */
		return Math.floor(document.documentElement.clientWidth - holder[0].getBoundingClientRect().left - 56);
	}
	var lastAvail = 0, refitTimer = null;
	function refit() {
		if (!frozen) { return; }
		var avail = availWidth(), cur = Math.round(table[0].getBoundingClientRect().width);
		if (avail <= 0) { return; }
		if (cfg.nofit) { return; }	/* liste non ajustée à la largeur de la page centrale : les largeurs choisies restent telles quelles */
		var wasFitted = lastAvail > 0 && cur >= lastAvail - 8;
		lastAvail = avail;
		if (Math.abs(avail - cur) < 4 || (cur < avail && !wasFitted)) { return; }
		var ws = [], free = 0, fixedw = 0;
		titles().each(function() { var w = Math.round(this.getBoundingClientRect().width); ws.push(w); if (fixed(this)) { fixedw += w; } else { free += w; } });
		if (free <= 0) { return; }
		var k = Math.max(0.2, (avail - fixedw) / free), total = fixedw;
		titles().each(function(i) { if (fixed(this)) { return; } ws[i] = Math.max(40, Math.floor(ws[i] * k)); total += ws[i]; setWidth(this, ws[i]); });
		setTableWidth(total);
		applySticky();
		refreshStickyHeights();
	}
	function scheduleRefit() { window.clearTimeout(refitTimer); refitTimer = window.setTimeout(refit, 180); }
	if (cfg.autofit || Object.keys(widths).length) {
		window.setTimeout(function() { lastAvail = availWidth(); }, 600);
		window.addEventListener("resize", scheduleRefit);
		new MutationObserver(scheduleRefit).observe(document.documentElement, {attributes: true, attributeFilter: ["class"]});
		var sideEl = document.querySelector("#id-left, .side-nav");
		if (sideEl && window.ResizeObserver) { new ResizeObserver(scheduleRefit).observe(sideEl); }
	}
	if (cfg.autofit) {
		table.on("dblclick", ".nsdtools-colresize", function(ev) {	/* (liste verrouillée : aucune poignée, donc pas d’ajustement) */ ev.stopPropagation(); ev.preventDefault(); autoFit(); });
	}
	/* Colonne masquée par l’œil (page rechargée) : avec des largeurs enregistrées, la liste ne tient plus sur la largeur de la page (vide à droite ou débordement) :
	   les colonnes sont ajustées automatiquement, comme par un double clic sur la poignée d’un titre */
	var refitAfterHide = false;	/* (nom distinct de la fonction refit(), qu’une variable du même nom remplaçait : le recalage à la largeur de la page ne se faisait plus) */
	try { refitAfterHide = window.sessionStorage.getItem("nsdtools_refit_" + cfg.key) === "1"; window.sessionStorage.removeItem("nsdtools_refit_" + cfg.key); } catch (e) {}
	var scrollpos = null;
	try { scrollpos = JSON.parse(window.sessionStorage.getItem("nsdtools_scroll_" + cfg.key) || "null"); window.sessionStorage.removeItem("nsdtools_scroll_" + cfg.key); } catch (e) {}
	if ((refitAfterHide && cfg.resize && Object.keys(widths).length) || scrollpos) {
		window.setTimeout(function() {
			if (refitAfterHide && cfg.resize && Object.keys(widths).length) {
				var avail = availWidth(), cur = Math.round(table[0].getBoundingClientRect().width);
				if (avail > 0 && Math.abs(avail - cur) > 8) { autoFit(); }
			}
			/* Retour à la position d’avant le rechargement (page et cadre de la liste) */
			if (scrollpos) {
				var wb = table.closest("div[class*=div-table-responsive]")[0];
				if (wb) { wb.scrollLeft = scrollpos.lx || 0; wb.scrollTop = scrollpos.ly || 0; }
				window.scrollTo(scrollpos.x || 0, scrollpos.y || 0);
			}
		}, 300);
	}
	/* Œil (option NSDTOOLS_LISTCOLS_HIDE) : la colonne disparaît comme lorsque sa case est décochée dans le sélecteur des champs de la liste (le sélecteur standard de Dolibarr :
	   même case, même enregistrement par utilisateur), la page est ensuite envoyée. La case est trouvée par le champ du tri du titre, sinon par son texte. */
	function fieldBox(cell) {
		var boxes = jQuery("div[class^=multiselectcheckbox] input[type=checkbox]"), link = jQuery(cell).find("a[href*=\"sortfield=\"]").first().attr("href") || "", m = /[?&]sortfield=([^&]+)/.exec(link), found = null;
		if (m) {
			var sf = decodeURIComponent(m[1]).split(",")[0];
			boxes.each(function() { if (this.value === sf || this.value === sf.replace(/^[a-z0-9_]+\./i, "")) { found = this; return false; } });
		}
		if (!found) {
			var txt = jQuery.trim(jQuery(cell).clone().children().remove().end().text()).toLowerCase() || jQuery.trim(jQuery(cell).text()).toLowerCase();
			if (txt) { boxes.each(function() { if (jQuery.trim(jQuery(this).next("label").text()).toLowerCase() === txt) { found = this; return false; } }); }
		}
		return found;
	}
	table.on("pointerdown", ".nsdtools-colhide", function(ev) { ev.preventDefault(); ev.stopPropagation(); });
	table.on("click", ".nsdtools-colhide", function(ev) {
		ev.preventDefault(); ev.stopPropagation();
		var box = fieldBox(jQuery(this).closest("th, td")[0]);
		if (!box) { jQuery(this).hide(); return; }
		if (box.checked) { jQuery(box).trigger("click"); }
		var form = jQuery(box).closest("form")[0] || table.closest("form")[0];
		/* Après le rechargement : colonnes ajustées automatiquement si la liste ne tient plus sur la largeur de la page (voir plus haut) */
		/* Position dans la page et dans la liste (cadre qui défile) gardée pour le rechargement */
		var wrapbox = table.closest("div[class*=div-table-responsive]")[0];
		try {
			window.sessionStorage.setItem("nsdtools_refit_" + cfg.key, "1");
			window.sessionStorage.setItem("nsdtools_scroll_" + cfg.key, JSON.stringify({x: window.scrollX, y: window.scrollY, lx: wrapbox ? wrapbox.scrollLeft : 0, ly: wrapbox ? wrapbox.scrollTop : 0}));
		} catch (e) {}
		if (form) { form.submit(); }
	});
	table.on("pointerdown", ".nsdtools-colpin", function(ev) { ev.preventDefault(); ev.stopPropagation(); });
	table.on("click", ".nsdtools-colpin", function(ev) { ev.preventDefault(); ev.stopPropagation(); togglePin(jQuery(this).closest("th, td")[0]); });
	table.on("pointerdown", ".nsdtools-colgrip", function(ev) {
		if (ev.button > 0) { return; }
		ev.preventDefault();
		drag = {cell: jQuery(this).closest("th, td")[0], x: ev.clientX, y: ev.clientY, on: false, ghost: null, target: null, after: false};
	});
	jQuery(document).on("pointermove.nsdtoolscols", function(ev) {
		if (!drag) { return; }
		if (!drag.on) {
			if (Math.abs(ev.clientX - drag.x) < 7 && Math.abs(ev.clientY - drag.y) < 7) { return; }
			drag.on = true;
			jQuery(drag.cell).addClass("nsdtools-colsrc");
			jQuery("body").addClass("nsdtools-coldragging");
			drag.ghost = jQuery("<div class=\"nsdtools-colghost\"></div>").text(jQuery.trim(jQuery(drag.cell).text())).appendTo(document.body);
		}
		var over = titleAt(ev.clientX), target = null, after = drag.after;
		if (over && over.el !== drag.cell && !over.fixed) {
			after = ev.clientX > over.left + over.width / 2;
			target = over.el;
		}
		if (target !== drag.target || (target && after !== drag.after)) {	/* repère de dépôt changé seulement quand la cible change */
			clearMarks();
			if (target) { jQuery(target).addClass(after ? "nsdtools-coltarget-after" : "nsdtools-coltarget-before"); }
		}
		drag.target = target;
		drag.after = after;
		drag.ghost.css({left: ev.clientX + 12, top: ev.clientY + 12});
	});
	jQuery(document).on("pointerup.nsdtoolscols pointercancel.nsdtoolscols", function() {
		if (!drag) { return; }
		var d = drag;
		drag = null;
		if (!d.on) { return; }
		suppress = true;
		setTimeout(function() { suppress = false; }, 0);
		jQuery(d.cell).removeClass("nsdtools-colsrc");
		jQuery("body").removeClass("nsdtools-coldragging");
		d.ghost.remove();
		clearMarks();
		if (!d.target) { return; }
		var sigs = signatures(), all = titles().get(), from = all.indexOf(d.cell), to = all.indexOf(d.target), moved = sigs.splice(from, 1)[0], targetsig = signatures()[all.indexOf(d.target)];
		to = all.indexOf(d.target) > from ? to - 1 : to;
		sigs.splice(d.after ? to + 1 : to, 0, moved);
		if (pinned.indexOf(moved) >= 0) {
			applyOrder(sigs);
			pinned = signatures().filter(function(sg) { return pinned.indexOf(sg) >= 0; });	/* les colonnes fixes gardent leur bloc, dans l’ordre du dépôt */
		} else {	/* colonne libre : sa place change dans l’ordre naturel (déposée sur une colonne fixe : première des libres) */
			base.splice(base.indexOf(moved), 1);
			var at = pinned.indexOf(targetsig) >= 0 ? 0 : base.indexOf(targetsig) + (d.after ? 1 : 0);
			if (pinned.indexOf(targetsig) >= 0) { base.some(function(sg, k) { if (pinned.indexOf(sg) < 0) { at = k; return true; } return false; }); }
			base.splice(at, 0, moved);
		}
		placePinned();
		save(base);
	});
	document.addEventListener("click", function(ev) {	/* le glisser d’un titre ne doit pas trier la liste */
		if (suppress) { ev.stopPropagation(); ev.preventDefault(); }
	}, true);
});
