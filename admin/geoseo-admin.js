/* GEOSEO admin JS — bağımlılıksız vanilla. Üç iş: denetim tick döngüsü,
 * sihirbaz adım akışı, ayar formlarının AJAX gönderimi. Grafikler saf DOM
 * (div bar) ya da inline SVG; dış kütüphane bilinçli olarak yok (wp.org
 * incelemesi + sıfır bağımlılık ilkesi).
 *
 * Kaynak elle yazılır ve pakete AYNEN girer (bundle yok): incelemeci okusun. */
(function () {
	"use strict";
	if (typeof window.GEOSEO === "undefined") return;

	var ayar = window.GEOSEO;

	function post(action, veri, tamam, hata) {
		var body = new URLSearchParams();
		body.set("action", action);
		body.set("_ajax_nonce", ayar.nonce);
		Object.keys(veri || {}).forEach(function (k) {
			var v = veri[k];
			if (typeof v === "object" && v !== null) {
				Object.keys(v).forEach(function (ic) { body.set(k + "[" + ic + "]", v[ic]); });
			} else {
				body.set(k, v);
			}
		});
		fetch(ayar.ajax, { method: "POST", credentials: "same-origin", body: body })
			.then(function (r) { return r.json(); })
			.then(function (j) {
				if (j && j.success) { tamam(j.data); } else { (hata || konsol)(j); }
			})
			.catch(hata || konsol);
	}
	function konsol(e) { if (window.console) console.error("GEOSEO", e); }
	function metin(sablon, degisken) {
		return Object.keys(degisken).reduce(function (s, k) {
			return s.split("{" + k + "}").join(String(degisken[k]));
		}, sablon);
	}

	/* ── Denetim tick döngüsü (sihirbaz + denetim sayfası ortak) ── */
	function dongu(ilerleme, bitti) {
		post("geoseo_audit_tick", {}, function (d) {
			if (d.state === "running") {
				ilerleme(d);
				setTimeout(function () { dongu(ilerleme, bitti); }, 150);
			} else {
				bitti(d);
			}
		});
	}

	document.querySelectorAll("[data-gs-audit]").forEach(function (dugme) {
		dugme.addEventListener("click", function () {
			dugme.setAttribute("disabled", "disabled");
			var durum = document.querySelector("[data-gs-audit-status]");
			var canli = document.querySelector("[data-gs-live]");
			var cip = canli ? canli.querySelector(".cip") : null;
			if (canli) canli.style.display = "";
			if (cip) { cip.className = "cip kos"; cip.textContent = ""; }
			dongu(
				function (d) {
					if (durum) durum.textContent = metin(ayar.copy.progress, { done: d.done, total: d.total });
				},
				function (d) {
					if (durum) durum.textContent = metin(ayar.copy.mini, { grade: d.grade || "?" });
					if (cip) { cip.className = "cip ok"; cip.textContent = "✓"; }
					dugme.removeAttribute("disabled");
					var yenile = dugme.getAttribute("data-gs-reload");
					if (yenile) window.location.reload();
				}
			);
		});
	});

	/* ── Ayar formu: [data-gs-settings] içindeki alanlar toplanıp gönderilir ── */
	document.querySelectorAll("[data-gs-settings]").forEach(function (form) {
		form.addEventListener("submit", function (e) {
			e.preventDefault();
			var veri = {};
			form.querySelectorAll("input, select").forEach(function (alan) {
				if (!alan.name) return;
				veri[alan.name] = alan.type === "checkbox" ? (alan.checked ? 1 : 0) : alan.value;
			});
			post("geoseo_save_settings", veri, function () { bildir(form, ayar.copy.saved); });
		});
	});

	/* ── llms.txt kaydet/yayınla ── */
	var llmsForm = document.querySelector("[data-gs-llms]");
	if (llmsForm) {
		llmsForm.querySelectorAll("[data-gs-llms-action]").forEach(function (dugme) {
			dugme.addEventListener("click", function () {
				var alan = llmsForm.querySelector("textarea[name=body]");
				post(
					"geoseo_llms_save",
					{ body: alan ? alan.value : "", publish: dugme.getAttribute("data-gs-llms-action") === "publish" ? 1 : "" },
					function () { window.location.reload(); }
				);
			});
		});
	}

	/* ── Bot matrisi kaydet ── */
	var matris = document.querySelector("[data-gs-matrix]");
	if (matris) {
		matris.addEventListener("submit", function (e) {
			e.preventDefault();
			var kurallar = {};
			matris.querySelectorAll("select[data-bot]").forEach(function (secim) {
				if (secim.value !== "default") kurallar[secim.getAttribute("data-bot")] = secim.value;
			});
			post("geoseo_robots_save", { rules: kurallar }, function () { bildir(matris, ayar.copy.saved); });
		});
	}

	function bildir(kok, mesaj) {
		var kutu = kok.querySelector("[data-gs-notice]");
		if (!kutu) return;
		kutu.textContent = mesaj;
		kutu.style.display = "block";
		setTimeout(function () { kutu.style.display = "none"; }, 2500);
	}

	/* ── Sihirbaz: adım rayı + ileri/geri ── */
	var sihirbaz = document.querySelector("[data-gs-wizard]");
	if (sihirbaz) {
		var adimlar = Array.prototype.slice.call(sihirbaz.querySelectorAll(".gs-step"));
		var ray = Array.prototype.slice.call(sihirbaz.querySelectorAll(".gs-ray span"));
		var simdiki = 0;
		function goster(n) {
			simdiki = Math.max(0, Math.min(adimlar.length - 1, n));
			adimlar.forEach(function (a, i) { a.classList.toggle("acik", i === simdiki); });
			ray.forEach(function (r, i) {
				r.classList.toggle("bitti", i < simdiki);
				r.classList.toggle("aktif", i === simdiki);
			});
		}
		sihirbaz.addEventListener("click", function (e) {
			var hedef = e.target.closest("[data-gs-step]");
			if (!hedef) return;
			var yon = hedef.getAttribute("data-gs-step");
			if (yon === "finish") {
				post("geoseo_wizard_done", {}, function () {
					window.location.href = hedef.getAttribute("data-gs-href") || "admin.php?page=geoseo";
				});
				return;
			}
			goster(yon === "next" ? simdiki + 1 : simdiki - 1);
		});
		goster(0);
	}

	/* ── İçerik Zekası: yazı başına değerlendirme (toplu koşu bilerek YOK:
	      anahtar kullanıcının, faturayı arka planda yakmak olmaz) ── */
	document.querySelectorAll("[data-gs-brain]").forEach(function (kart) {
		var dugme = kart.querySelector("[data-gs-brain-calistir]");
		var durum = kart.querySelector("[data-gs-brain-durum]");
		if (!dugme) return;
		dugme.addEventListener("click", function () {
			dugme.setAttribute("disabled", "disabled");
			if (durum) durum.textContent = ayar.copy.analyzing;
			post(
				"geoseo_ai_review",
				{ post: kart.getAttribute("data-gs-brain"), force: dugme.getAttribute("data-gs-force") === "1" ? 1 : "" },
				function () { window.location.reload(); },
				function (j) {
					dugme.removeAttribute("disabled");
					var tur = j && j.data && j.data.kind ? j.data.kind : "provider";
					var mesaj = ayar.copy.aiErr[tur] || ayar.copy.error;
					if (durum) durum.textContent = mesaj.split("{hata}").join(j && j.data && j.data.message ? j.data.message : "");
				}
			);
		});
	});

	/* ── Yapay zeka bağlantı formu: anahtar genel ayar akışından AYRI uca gider ── */
	var aiForm = document.querySelector("[data-gs-ai-connect]");
	if (aiForm) {
		aiForm.addEventListener("submit", function (e) {
			e.preventDefault();
			var veri = {};
			aiForm.querySelectorAll("input, select").forEach(function (alan) {
				if (alan.name) veri[alan.name] = alan.value;
			});
			post("geoseo_ai_connect", veri, function () { window.location.reload(); });
		});
	}

	/* ── Bar grafiği: [data-gs-bars] JSON verisinden div barlar ── */
	document.querySelectorAll("[data-gs-bars]").forEach(function (kutu) {
		var seri;
		try { seri = JSON.parse(kutu.getAttribute("data-gs-bars")); } catch { return; }
		var tavan = Math.max.apply(null, seri.concat([1]));
		seri.forEach(function (v) {
			var bar = document.createElement("span");
			bar.style.height = Math.max((v / tavan) * 100, v > 0 ? 6 : 2) + "%";
			if (!v) bar.className = "bos";
			bar.title = String(v);
			kutu.appendChild(bar);
		});
	});
})();
