/* Module Nsdtools (NS INFO) : horloge à la place des listes heure / minute.
   Fichier statique mis en cache par le navigateur ; les réglages de la page sont dans window.nsdtoolsClock (pied de page, voir class/actions_nsdtools.class.php). */
jQuery(function() {
	var pairs = [];
	jQuery("select[id$=\"hour\"]").each(function() {
		var prefix = this.id.replace(/hour$/, ""), minute = jQuery("#" + prefix + "min");
		if (minute.length && !this.disabled && jQuery(this).is(":visible") && !jQuery(this).data("nsdtoolsclock")) { pairs.push([jQuery(this), minute]); }
	});
	if (!pairs.length) { return; }
	var ccfg = window.nsdtoolsClock;
	if (!ccfg) { return; }
	var lang = ccfg.lang, labels = ccfg.labels;
	function pad(n) { return (n < 10 ? "0" : "") + n; }
	function build(hs, ms) {
		hs.data("nsdtoolsclock", 1);
		var nodes = hs.parent().contents(), first = nodes.index(hs[0]), last = nodes.index(ms[0]);
		if (first < 0 || last < first) { return; }
		var step = 1, opts = ms.find("option").map(function() { return jQuery(this).val() === "" ? null : +jQuery(this).val(); }).get();
		if (opts.length > 1 && opts[1] - opts[0] > 0) { step = opts[1] - opts[0]; }
		function read() {
			var h = hs.val(), m = ms.val();
			return (h === null || h === "" || h === "-1") ? "" : pad(+h) + ":" + pad(+(m === null || m === "" || m === "-1" ? 0 : m));
		}
		function set(sel, v) {
			if (sel.find("option").filter(function() { return jQuery(this).val() === String(v); }).length === 0) { sel.append("<option value=\"" + v + "\">" + pad(+v) + "</option>"); }
			sel.val(String(v)).trigger("change");
		}
		function text() {
			var v = read();
			return "<span class=\"fa fa-clock\"></span> " + (v ? v : "--:--");
		}
		var chip = jQuery("<a href=\"#\" class=\"nsinfo-period-chip\"></a>").html(text());
		nodes.slice(first, last + 1).wrapAll("<span style=\"display: none;\"></span>").parent().before(chip);
		chip.on("click", function(ev) {
			ev.preventDefault();
			nsinfoTimePicker(chip[0], {value: read(), lang: lang, step: step, labels: labels, onChange: function(v) {
				if (v === "") {
					var empty = hs.find("option").filter(function() { return jQuery(this).val() === "" || jQuery(this).val() === "-1"; }).first().val();
					hs.val(empty === undefined ? hs.val() : empty).trigger("change");
					if (empty !== undefined) { ms.val(ms.find("option").first().val()).trigger("change"); }
				} else {
					set(hs, +v.substr(0, 2));
					set(ms, +v.substr(3, 2));
				}
				chip.html(text());
			}});
		});
	}
	jQuery.getScript(ccfg.url).done(function() {
		jQuery.each(pairs, function(k, pair) { build(pair[0], pair[1]); });
	});
});
