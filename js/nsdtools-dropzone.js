/* Module Nsdtools (NS INFO) : zone de glisser-déposer des fichiers.
   Fichier statique mis en cache par le navigateur ; les réglages de la page sont dans window.nsdtoolsDropzone (pied de page, voir class/actions_nsdtools.class.php). */
jQuery(function($) {
	var texts = window.nsdtoolsDropzone;
	if (!texts) { return; }
	var form = $("form#formuserfile").first();
	var input = form.find("input[type=file]").first();
	if (!form.length || !input.length || input.prop("disabled") || $(".nsdtools-dropzone").length) {
		if (window.console && window.console.info) { window.console.info("nsdtools drop zone not shown : form " + form.length + ", file input " + input.length + ", disabled " + (input.length ? input.prop("disabled") : "-")); }
		return;
	}
	var zone = $("<div class=\"nsdtools-dropzone\"><i class=\"fas fa-cloud-upload-alt\"></i><span class=\"nsdtools-droptext\"></span><div class=\"nsdtools-dropbar\"><span></span></div></div>");
	var picker = $("<input type=\"file\" multiple style=\"display: none;\">");
	zone.find(".nsdtools-droptext").text(texts.text);
	zone.append(picker);
	// Juste sous le tableau des informations de la page (nombre et taille totale des fichiers liés), sinon juste au-dessus du titre
	// « Fichiers et documents joints » (liste des fichiers), sinon en haut du formulaire pour joindre un fichier
	var info = $("td, th").filter(function() { return $.trim($(this).text()) === texts.size; }).first().closest("table");
	if (!info.length) { info = $("table.tableforfield").filter(function() { return (this.compareDocumentPosition(form[0]) & 4) > 0; }).last(); }
	var title = $(".table-list-of-attached-files").first();
	var wrap = form.closest(".formattachnewfile");
	if (info.length) {
		var infoblock = info.parent(".fichecenter");
		zone.css({"margin-top": "12px", "clear": "both"});
		(infoblock.length ? infoblock : info).after(zone);
	} else if (title.length) { title.before(zone); } else if (wrap.length) { wrap.prepend(zone); } else { form.before(zone); }
	var busy = false;
	function send(files) {
		if (busy || !files.length) { return; }
		busy = true;
		zone.removeClass("nsdtools-failed").addClass("nsdtools-sending");
		zone.find(".nsdtools-droptext").text(texts.sending);
		var bar = zone.find(".nsdtools-dropbar span"), total = files.length, done = 0, name = input.attr("name");
		function fail() {
			busy = false;
			zone.removeClass("nsdtools-sending").addClass("nsdtools-failed");
			zone.find(".nsdtools-droptext").text(texts.error);
		}
		function next() {
			if (done >= total) { window.location.href = window.location.href.split("#")[0]; return; }
			var fd = new FormData(form[0]);
			fd.delete(name);
			fd.append(name, files[done], files[done].name);
			fd.append("sendit", form.find("[name=sendit]").val() || "Upload");
			var xhr = new XMLHttpRequest();
			xhr.open("POST", form.attr("action"));
			xhr.upload.onprogress = function(e) {
				if (e.lengthComputable) { bar.css("width", ((done + e.loaded / e.total) / total * 100) + "%"); }
			};
			xhr.onload = function() {
				if (xhr.status >= 200 && xhr.status < 400) { done++; bar.css("width", (done / total * 100) + "%"); next(); } else { fail(); }
			};
			xhr.onerror = fail;
			xhr.send(fd);
		}
		next();
	}
	zone.on("click", function(e) { if (!busy && !$(e.target).is("input")) { picker.val("").trigger("click"); } });
	picker.on("change", function() { send(Array.prototype.slice.call(this.files)); });
	zone.on("dragenter dragover", function(e) { e.preventDefault(); e.stopPropagation(); zone.addClass("nsdtools-dragover"); });
	zone.on("dragleave drop", function(e) { e.preventDefault(); e.stopPropagation(); zone.removeClass("nsdtools-dragover"); });
	zone.on("drop", function(e) {
		var dt = e.originalEvent.dataTransfer;
		if (dt && dt.files && dt.files.length) { send(Array.prototype.slice.call(dt.files)); }
	});
});
