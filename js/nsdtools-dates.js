/* Module Nsdtools (NS INFO) : calendrier de période ou d'un jour à la place des champs de date (listes, fiches, popups).
   Fichier statique mis en cache par le navigateur ; les réglages de la page sont dans window.nsdtoolsDates (pied de page, voir class/actions_nsdtools.class.php). */
jQuery(function() {
	if (typeof nsinfoRangePicker === "undefined") { return; }
	var dcfg = window.nsdtoolsDates;
	if (!dcfg) { return; }
	var lang = dcfg.lang, labels = dcfg.labels, clockLabels = dcfg.clockLabels;
	function pad(n) { return (n < 10 ? "0" : "") + n; }
	function read(id) {
		var y = jQuery("#" + id + "year").val(), m = jQuery("#" + id + "month").val(), d = jQuery("#" + id + "day").val();
		return (y && m && d) ? y + "-" + pad(+m) + "-" + pad(+d) : "";
	}
	function write(id, iso) {
		var d = iso ? new Date(iso + "T00:00:00") : null;
		if (jQuery.fn.datepicker && jQuery("#" + id).hasClass("hasDatepicker")) { jQuery("#" + id).datepicker("setDate", d); }
		jQuery("#" + id + "day").val(d ? d.getDate() : "");
		jQuery("#" + id + "month").val(d ? d.getMonth() + 1 : "");
		jQuery("#" + id + "year").val(d ? d.getFullYear() : "");
	}
	var card = !!dcfg.card, carddates = dcfg.carddates;
	function build(startid, endid, cell, form, endcell) {
		if (cell.data("nsdtoolsrange")) { return; }
		cell.data("nsdtoolsrange", 1);
		var chip = jQuery("<a href=\"#\" class=\"nsinfo-period-chip\"></a>");
		function text() {
			var s = read(startid), e = read(endid);
			if (!s && !e) { return "<span class=\"fa fa-calendar-alt\"></span> " + labels.pick; }
			return "<span class=\"fa fa-calendar-alt\"></span> " + (s ? new Date(s + "T00:00:00").toLocaleDateString(lang) : "\u2026") + " &rarr; " + (e ? new Date(e + "T00:00:00").toLocaleDateString(lang) : "\u2026");
		}
		var samecell = endcell && (endcell[0] === cell[0] || (cell.closest("tr").length > 0 && endcell.closest("tr")[0] === cell.closest("tr")[0]));
		if (samecell) {	/* les deux dates dans la même cellule avec d’autres champs : seuls les nœuds allant de la première date à la dernière sont masqués */
			var nodes = cell.contents();
			function holder(id) {	/* nœud de la cellule qui contient le champ (le champ lui-même ou un de ses parents) */
				var t = jQuery("#" + id);
				while (t.length && t.parent()[0] !== cell[0]) { t = t.parent(); }
				return t[0];
			}
			var first = nodes.index(holder(startid)), last = nodes.index(holder(endid + "year"));
			if (first < 0 || last < first) { nodes.wrapAll("<span style=\"display: none;\"></span>").parent().before(chip.html(text())); } else {
				var lead = "";
				var j = first - 1;
				while (j >= 0 && (nodes[j].nodeType === 8 || nodes[j].nodeName === "SCRIPT")) { j--; }	/* le script du sélecteur de date est avant le champ */
				if (j >= 0 && nodes[j].nodeType === 3 && /:\s*$/.test(nodes[j].nodeValue)) { first = j; lead = labels.period + ": "; }	/* libellé de la première date : remplacé par un seul libellé */
				var wrap = nodes.slice(first, last + 1).wrapAll("<span style=\"display: none;\"></span>").parent();
				wrap.before(chip.html(text()));
				if (lead) { chip.before(document.createTextNode(lead)); }
			}
		} else {
			cell.children().hide();
		}
		if (endcell && !samecell) {	/* dates sur deux lignes : une ligne suffit */
			endcell.closest("tr").hide();
			var label = cell.closest("tr").children("td").first(), target = label.find(".fieldrequired, .fieldrequired a").last();
			(target.length ? target : label).first().text(labels.period);
		}
		if (!chip.parent().length) { cell.append(chip.html(text())); }
		chip.on("click", function(ev) {
			ev.preventDefault();
			nsinfoRangePicker(chip[0], {start: read(startid), end: read(endid), workdays: [1, 2, 3, 4, 5, 6, 7], lang: lang, labels: labels, onChange: function(s, e) {
				write(startid, s);
				write(endid, e);
				chip.html(text());
				if (card && !carddates.submit) { return; }
				var button = form.find("[name=button_search], [name=button_search_x]").first();
				if (button.length) { button.trigger("click"); } else { form.trigger("submit"); }
			}});
		});
	}
	/* Vue d’une fiche : le crayon de chaque date est remplacé par le calendrier (une puce à la place de la date). Le formulaire du crayon est lu une fois
	   (page analysée sans exécuter ses scripts) pour connaître le champ et les autres valeurs ; il est envoyé dès qu’un jour est choisi. */
	function viewDates(days, auto) {
		/* le crayon est dans la cellule du libellé, souvent dans un petit tableau : la valeur est dans la cellule suivante du premier niveau qui en a une */
		function valueCell(pencil) {
			var td = pencil.closest("td");
			while (td.length && !td.next("td").length) { td = td.parent().closest("td"); }
			return td.next("td");
		}
		var pencils = jQuery("a.editfielda[href*=\"action=edit\"]").filter(function() {
			if (/[?&]action=editline/.test(this.href) || jQuery(this).closest("#tablelines").length) { return false; }	/* crayon d’une ligne du tableau : pas une date de la fiche (il chargerait toute la fiche une fois par ligne) */
			if (this.href.indexOf("attribute=digiloc_doc_") >= 0) { return false; }	/* période de location : une ligne avec son propre calendrier (module digilocplus) */
			var text = jQuery.trim(valueCell(jQuery(this)).text());	/* une date, ou rien encore (le formulaire indique si le champ est une date) */
			return text === "" || /\d{2}\/\d{2}\/\d{4}/.test(text);
		});
		pencils.each(function() {
			var pencil = jQuery(this), valuecell = valueCell(pencil), href = this.href;
			/* Le formulaire du crayon (la fiche entière) n’est plus téléchargé à l’ouverture de la page, une fois par date, mais seulement quand
			   la souris passe sur la date ou son crayon, ou au premier appui : l’affichage de la fiche ne coûte plus rien au serveur */
			var started = false, opening = false;
			function load(open) {
				if (open) { opening = true; }
				if (started) { return; }
				started = true;
				jQuery.get(href).done(prepare).fail(function() { started = false; if (opening) { window.location.href = href; } });	/* échec : nouvel essai au prochain survol ou clic */
			}
			valuecell.add(pencil.closest("td")).one("mouseenter touchstart", function() { load(false); });
			pencil.on("click.nsdtoolsdate", function(ev) { ev.preventDefault(); load(true); });	/* clic avant la fin du chargement : le calendrier s’ouvre ensuite */
			function prepare(html) {
				var doc = new DOMParser().parseFromString(html, "text/html"), found = null;
				if (auto) {	/* page d’un module complémentaire : la première date du formulaire */
					jQuery(doc).find("input[name$=\"day\"], select[name$=\"day\"]").each(function() {
						var base = this.name.replace(/day$/, "");
						if (base && base.indexOf("search_") !== 0 && jQuery(doc).find("[name=\"" + base + "month\"]").length && jQuery(doc).find("[name=\"" + base + "year\"]").length) { found = {id: base, form: jQuery(this).closest("form")}; return false; }
					});
				} else {
					jQuery.each(days, function(k, id) {
						var f = jQuery(doc).find("[name=\"" + id + "day\"]").first();
						if (f.length) { found = {id: id, form: f.closest("form")}; return false; }
					});
				}
				pencil.off("click.nsdtoolsdate");
				if (!found) {	/* pas une date : le crayon garde son lien (modification standard de Dolibarr) */
					if (opening) { window.location.href = href; }
					return;
				}
				var id = found.id, form = found.form;
				function val(suffix) { return form.find("[name=\"" + id + suffix + "\"]").first().val() || ""; }
				function text() {
					var y = val("year"), m = val("month"), d = val("day");
					return "<span class=\"fa fa-calendar-alt\"></span> " + ((y && m && d) ? new Date(y + "-" + pad(+m) + "-" + pad(+d) + "T00:00:00").toLocaleDateString(lang) : labels.pickday);
				}
				var chip = jQuery("<a href=\"#\" class=\"nsinfo-period-chip\"></a>").html(text());
				pencil.hide();
				valuecell.empty().append(chip);
				/* envoie le formulaire du crayon avec les valeurs à modifier */
				function send(set) {
					var params = form.serializeArray(), seen = {};
					jQuery.each(params, function(k, p) { if (set.hasOwnProperty(p.name)) { p.value = set[p.name]; seen[p.name] = 1; } });
					jQuery.each(set, function(name, value) { if (!seen[name]) { params.push({name: name, value: value}); } });
					var url = form.attr("action") ? new URL(form.attr("action"), href).href : href;
					jQuery.post(url, params).always(function() { window.location.reload(); });
				}
				chip.on("click", function(ev) {
					ev.preventDefault();
					var y = val("year"), m = val("month"), d = val("day");
					nsinfoRangePicker(chip[0], {single: true, start: (y && m && d) ? y + "-" + pad(+m) + "-" + pad(+d) : "", workdays: [1, 2, 3, 4, 5, 6, 7], lang: lang, labels: labels, onChange: function(iso) {
						var dt = new Date(iso + "T00:00:00"), set = {};
						set[id + "day"] = dt.getDate(); set[id + "month"] = dt.getMonth() + 1; set[id + "year"] = dt.getFullYear();
						if (/^options_digiloc_.*_end$/.test(id)) { set[id + "hour"] = 23; set[id + "min"] = 59; } else if (/^options_digiloc_/.test(id)) { set[id + "hour"] = 0; set[id + "min"] = 0; }
						chip.html("<span class=\"fa fa-calendar-alt\"></span> " + dt.toLocaleDateString(lang) + " \u2026");
						send(set);
					}});
				});
				/* une date avec heures : l’horloge des heures (pas pour la période des locations, dont les heures sont fixes) */
				if (form.find("[name=\"" + id + "hour\"]").length && !/^options_digiloc_/.test(id) && typeof nsinfoTimePicker !== "undefined") {
					function time() { var h = val("hour"), mi = val("min"); return (h === "" || h === "-1") ? "" : pad(+h) + ":" + pad(+(mi === "" || mi === "-1" ? 0 : mi)); }
					var clock = jQuery("<a href=\"#\" class=\"nsinfo-period-chip marginleftonly\"></a>").html("<span class=\"fa fa-clock\"></span> " + (time() || "--:--"));
					valuecell.append(clock);
					clock.on("click", function(ev) {
						ev.preventDefault();
						nsinfoTimePicker(clock[0], {value: time(), lang: lang, step: 1, labels: clockLabels, onChange: function(v) {
							var set = {};
							set[id + "hour"] = (v === "" ? "" : +v.substr(0, 2)); set[id + "min"] = (v === "" ? "" : +v.substr(3, 2));
							clock.html("<span class=\"fa fa-clock\"></span> " + (v || "--:--") + " \u2026");
							send(set);
						}});
					});
				}
				if (opening) { chip.trigger("click"); }
			}
		});
	}
	if (card) {
		// Fiches : couples de champs début / fin d’une période (salaires)
		if (carddates.auto) {	/* page d’un module complémentaire : toutes les dates de la page, trouvées à la volée */
			carddates.days = [];
			jQuery("input[id$=\"day\"], select[id$=\"day\"]").each(function() {
				var base = this.id.replace(/day$/, "");
				if (base && base.indexOf("search_") !== 0 && jQuery("#" + base + "month").length && jQuery("#" + base + "year").length) { carddates.days.push(base); }
			});
		}
		var inform = false;
		jQuery.each(carddates.days, function(k, id) { if (jQuery("#" + id + "day").length) { inform = true; } });
		if (!inform && (carddates.days.length || carddates.auto)) { viewDates(carddates.days, !!carddates.auto); }
		if (carddates.popup) {	/* popups de confirmation : les dates du popup (le contenu reste dans le div dialog-confirm) */
			jQuery("[id^=\"dialog-confirm\"]").find("input[id$=\"day\"], select[id$=\"day\"]").each(function() {
				var base = this.id.replace(/day$/, "");
				if (base && base.indexOf("search_") !== 0 && jQuery("#" + base + "month").length && jQuery("#" + base + "year").length && jQuery.inArray(base, carddates.days) < 0) { carddates.days.push(base); }
			});
		}
		jQuery.each(carddates.pairs, function(k, pair) {
			var start = jQuery("#" + pair[0] + "day"), end = jQuery("#" + pair[1] + "day");
			if (!start.length || !end.length) { return; }
			build(pair[0], pair[1], start.closest("td, div.divsearchfield"), start.closest("form"), end.closest("td, div.divsearchfield"));
		});
		// Fiches : champs d’une seule date (date de paiement, date de valeur des salaires) : un jour choisi avec le calendrier
		jQuery.each(carddates.days, function(k, id) {
			var field = jQuery("#" + id + "day");
			if (!field.length) { return; }
			/* seul le champ de la date est remplacé (les heures, l’horloge, les autres champs de la cellule restent) */
			var input = jQuery("#" + id), box = input.closest("div.divfordateinput");
			var widgets = box.length ? box : (input.is("input") ? input : jQuery("#" + id + "day, #" + id + "month, #" + id + "year").filter("select"));
			if (!widgets.length || widgets.first().data("nsdtoolsrange") || field.closest("td, div.divsearchfield").data("nsdtoolsrange")) { return; }	/* déjà dans un calendrier de période */
			widgets.first().data("nsdtoolsrange", 1);
			var chip = jQuery("<a href=\"#\" class=\"nsinfo-period-chip\"></a>");
			function text() {
				var d = read(id);
				return "<span class=\"fa fa-calendar-alt\"></span> " + (d ? new Date(d + "T00:00:00").toLocaleDateString(lang) : labels.pickday);
			}
			widgets.hide();
			widgets.first().before(chip.html(text()));
			/* liens de Dolibarr à côté de la date : « Maintenant » et les dates proposées (« Date facturation », « Date échéance » du paiement d’une facture) */
			var nowbtn = jQuery("#" + id + "ButtonNow"), links = (nowbtn.length ? nowbtn.parent() : widgets.first().parent()).find("button.datenowlink").add(nowbtn);
			links.on("click", function() { setTimeout(function() { chip.html(text()); }, 50); });
			chip.on("click", function(ev) {
				ev.preventDefault();
				nsinfoRangePicker(chip[0], {single: true, start: read(id), workdays: [1, 2, 3, 4, 5, 6, 7], lang: lang, labels: labels, onChange: function(d) {
					jQuery("#" + id).trigger("focus");	/* les pages gardent l’ancienne date au focus (pour déplacer la date de fin avec la date de début) */
					write(id, d);
					jQuery("#" + id).trigger("change");
					chip.html(text());
					if (/^(set|update_extras)/.test(field.closest("form").find("input[name=action]").val() || "")) { field.closest("form").trigger("submit"); }
				}});
			});
		});
		return;
	}
	jQuery("form [id^=\"search_\"][id$=\"startday\"], form [id^=\"search_\"][id$=\"start_day\"], form [id^=\"search_\"][id$=\"fromday\"], form [id^=\"search_\"][id$=\"from_day\"]").each(function() {
		var startid = this.id.replace(/day$/, ""), endid = startid.replace(/_dtstart(_?)$/, "_dtend$1").replace(/_start(_?)$/, "_end$1").replace(/_from(_?)$/, "_to$1");
		if (jQuery("#" + endid + "day").length === 0) { return; }
		build(startid, endid, jQuery(this).closest("td, div.divsearchfield"), jQuery(this).closest("form"), null);
	});
});
