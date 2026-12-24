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
		// Tekil/çoğul: {n?visit|visits} (PHP tarafındaki GEOSEO_I18n::t ile aynı kural).
		sablon = String(sablon).replace(/\{(\w+)\?([^|{}]*)\|([^{}]*)\}/g, function (_, ad, tek, cok) {
			var v = degisken[ad] === undefined ? "" : String(degisken[ad]).replace(/[^0-9]/g, "");
			return v === "1" ? tek : cok;
		});
		return Object.keys(degisken).reduce(function (s, k) {
			return s.split("{" + k + "}").join(String(degisken[k]));
		}, sablon);
	}

	/* ── Denetim tick döngüsü (sihirbaz + denetim sayfası ortak) ── */
	/* Kaldığı yer sunucuda saklandığı için düşen adım iki kez daha denenir;
	   o da olmazsa hata() çağrılır (düğme eskiden sonsuza kadar kilitli kalıyordu). */
	function dongu(ilerleme, bitti, hata, deneme) {
		post("geoseo_audit_tick", {}, function (d) {
			if (d.state === "running") {
				ilerleme(d);
				setTimeout(function () { dongu(ilerleme, bitti, hata); }, 150);
			} else {
				bitti(d);
			}
		}, function (e) {
			konsol(e);
			if ((deneme || 0) < 2) {
				setTimeout(function () { dongu(ilerleme, bitti, hata, (deneme || 0) + 1); }, 2000);
			} else {
				hata();
			}
		});
	}

	/* Kurulumdaki canlı kontrol listesi (1.1): içerik satırı tick'lerle
	   ilerler; içerik bitince son tick erişim teşhisini ve JS'siz kapsamayı
	   koşturur, o sırada son iki satır döner. Bitince data-gs-next varsa
	   sonuç durağına geçilir (sonuç sunucuda çizilir, istemci not basmaz). */
	document.querySelectorAll("[data-gs-audit]").forEach(function (dugme) {
		dugme.addEventListener("click", function () {
			dugme.setAttribute("disabled", "disabled");
			var durum = document.querySelector("[data-gs-audit-status]");
			var liste = document.querySelector("[data-gs-checklist]");
			var canli = document.querySelector("[data-gs-live]");
			var cip = canli ? canli.querySelector(".cip") : null;
			var hataKutu = document.querySelector("[data-gs-audit-hata]") || durum;
			if (hataKutu && hataKutu !== durum) hataKutu.hidden = true;
			function isaretle(ad, sinif) {
				var s = liste ? liste.querySelector('[data-gs-row="' + ad + '"]') : null;
				if (s) s.className = sinif;
			}
			if (liste) { liste.hidden = false; isaretle("content", "kos"); }
			if (canli) canli.style.display = "";
			if (cip) { cip.className = "cip kos"; cip.textContent = ""; }
			dongu(
				function (d) {
					var ilerleme = { done: d.done, total: d.total };
					if (liste) {
						var yazi = liste.querySelector("[data-gs-row-text]");
						if (yazi) yazi.textContent = metin(ayar.copy.runContent, ilerleme);
						if (d.done >= d.total) { isaretle("content", "ok"); isaretle("access", "kos"); isaretle("render", "kos"); }
					} else if (durum) {
						durum.textContent = metin(ayar.copy.progress, ilerleme);
					}
				},
				function (d) {
					if (liste) {
						["content", "access", "render"].forEach(function (ad) { isaretle(ad, "ok"); });
					} else if (durum) {
						durum.textContent = metin(ayar.copy.mini, { grade: d.grade || "?" });
					}
					if (cip) { cip.className = "cip ok"; cip.textContent = "✓"; }
					var sonraki = dugme.getAttribute("data-gs-next");
					if (sonraki) {
						setTimeout(function () { window.location.href = sonraki; }, 700);
						return;
					}
					if (dugme.getAttribute("data-gs-reload")) {
						window.location.reload();
						return;
					}
					dugme.removeAttribute("disabled");
				},
				function () {
					dugme.removeAttribute("disabled");
					if (liste) liste.hidden = true;
					if (cip) cip.className = "cip";
					if (hataKutu) { hataKutu.textContent = ayar.copy.error; hataKutu.hidden = false; }
				}
			);
		});
	});

	/* Form alanlarını toplar. RADYO DÜĞMESİNDE YALNIZ İŞARETLİ OLAN alınır:
	   1.0'da her radyo sırayla yazılıyor ve SON düğme kazanıyordu. Ayarlar
	   sayfasındaki "kaldırma politikası"nda son düğme "verileri sil" olduğu
	   için, hiçbir şeye dokunmadan Kaydet'e basmak bile tercihi "sil"e
	   çeviriyordu (2026-10-06 tarayıcıda kanıtlandı). */
	function formVerisi(form) {
		var veri = {};
		form.querySelectorAll("input, select").forEach(function (alan) {
			if (!alan.name) return;
			if (alan.type === "radio") {
				if (alan.checked) veri[alan.name] = alan.value;
				return;
			}
			veri[alan.name] = alan.type === "checkbox" ? (alan.checked ? 1 : 0) : alan.value;
		});
		return veri;
	}

	/* Kurulumun son durağı: anahtarları kaydet, kurulumu kapat, panoya geç. */
	document.querySelectorAll("[data-gs-finish]").forEach(function (dugme) {
		dugme.addEventListener("click", function () {
			dugme.setAttribute("disabled", "disabled");
			var form = document.querySelector("[data-gs-settings]");
			function olmadi() {
				dugme.removeAttribute("disabled");
				if (form) bildir(form, ayar.copy.error, true);
			}
			function bitir() {
				post("geoseo_wizard_done", {}, function () {
					window.location.href = dugme.getAttribute("data-gs-href") || "admin.php?page=geoseo";
				}, olmadi);
			}
			if (!form) { bitir(); return; }
			post("geoseo_save_settings", formVerisi(form), bitir, olmadi);
		});
	});

	/* ── Ayar formu: [data-gs-settings] içindeki alanlar toplanıp gönderilir ── */
	document.querySelectorAll("[data-gs-settings]").forEach(function (form) {
		form.addEventListener("submit", function (e) {
			e.preventDefault();
			post("geoseo_save_settings", formVerisi(form), function () { bildir(form, ayar.copy.saved); }, function () { bildir(form, ayar.copy.error, true); });
		});
	});

	/* ── llms.txt kaydet/yayınla ── */
	var llmsForm = document.querySelector("[data-gs-llms]");
	if (llmsForm) {
		llmsForm.querySelectorAll("[data-gs-llms-action]").forEach(function (dugme) {
			dugme.addEventListener("click", function () {
				var alan = llmsForm.querySelector("textarea[name=body]");
				dugme.setAttribute("disabled", "disabled");
				post(
					"geoseo_llms_save",
					{ body: alan ? alan.value : "", publish: dugme.getAttribute("data-gs-llms-action") === "publish" ? 1 : "" },
					function () { window.location.reload(); },
					function () { dugme.removeAttribute("disabled"); bildir(llmsForm, ayar.copy.error, true); }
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
			post("geoseo_robots_save", { rules: kurallar }, function () { bildir(matris, ayar.copy.saved); }, function () { bildir(matris, ayar.copy.error, true); });
		});
	}

	/* Başarı kısa süre görünür; hata kullanıcı yeniden deneyene kadar kalır. */
	function bildir(kok, mesaj, hata) {
		var kutu = kok.querySelector("[data-gs-notice]");
		if (!kutu) return;
		clearTimeout(kutu.gsSure);
		kutu.textContent = mesaj;
		kutu.className = "gs-badge " + (hata ? "fail" : "ok");
		kutu.style.display = "inline-block";
		if (!hata) kutu.gsSure = setTimeout(function () { kutu.style.display = "none"; }, 2500);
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
					if (!durum) return;
					durum.textContent = metin(mesaj, {
						hata: j && j.data && j.data.message ? j.data.message : "",
						model: j && j.data && j.data.model ? j.data.model : ""
					});
					if (tur === "noKey" || tur === "limit" || tur === "noModel" || tur === "modelGone") {
						var git = document.createElement("a");
						git.href = ayar.settings;
						git.textContent = ayar.copy.openSettings;
						durum.appendChild(document.createTextNode(" "));
						durum.appendChild(git);
					}
				}
			);
		});
	});

	/* ── Yapay zeka bağlantı formu: anahtar genel ayar akışından AYRI uca gider ── */
	var aiForm = document.querySelector("[data-gs-ai-connect]");
	if (aiForm) {
		/* Yalnız seçili sağlayıcının alanları görünür. Model listesi KAYITLI
		   sağlayıcınındır; başkası seçilince yerine "önce kaydedin" yazar. */
		var aiSec = aiForm.querySelector("[name=ai_provider]");
		var aiKayitli = aiForm.getAttribute("data-gs-ai-connect");
		var aiGoster = function () {
			aiForm.querySelectorAll("[data-gs-ai-alan]").forEach(function (b) {
				b.style.display = b.getAttribute("data-gs-ai-alan").split(" ").indexOf(aiSec.value) > -1 ? "" : "none";
			});
			var modelVar = aiSec.value === aiKayitli && aiForm.querySelector("[name=ai_model]");
			aiForm.querySelector("[data-gs-ai-yeni]").style.display =
				modelVar || !aiSec.value || aiSec.value === "wordpress" ? "none" : "";
		};
		aiSec.addEventListener("change", aiGoster);
		aiGoster();
		aiForm.addEventListener("submit", function (e) {
			e.preventDefault();
			var veri = {};
			aiForm.querySelectorAll("input, select").forEach(function (alan) {
				if (!alan.name || (alan.name === "ai_model" && aiSec.value !== aiKayitli)) return;
				veri[alan.name] = alan.value;
			});
			if (e.submitter && e.submitter.hasAttribute("data-gs-ai-yenile")) veri.ai_refresh = 1;
			bildir(aiForm, ayar.copy.loading);
			post("geoseo_ai_connect", veri, function () { window.location.reload(); }, function () { bildir(aiForm, ayar.copy.error, true); });
		});
	}

	/* ── Alan grafiği (1.1): [data-gs-chart] = {points:[{x,t,n}], tip}. Saf SVG,
	      kütüphane yok. Eksen etiketleri tam sayı; üzerine gelince o günün
	      gerçek değeri. Genişliğe göre yeniden çizilir. ── */
	var SVG = "http://www.w3.org/2000/svg";
	function el(ad, oz) {
		var e = document.createElementNS(SVG, ad);
		Object.keys(oz || {}).forEach(function (k) { e.setAttribute(k, oz[k]); });
		return e;
	}
	var dil = document.documentElement.lang || undefined;
	function sayi(n) {
		try { return Number(n).toLocaleString(dil); } catch (e) { return String(n); }
	}
	document.querySelectorAll("[data-gs-chart]").forEach(function (kutu) {
		var veri;
		try { veri = JSON.parse(kutu.getAttribute("data-gs-chart")); } catch (e) { return; }
		var p = (veri && veri.points) || [];
		if (p.length < 2) return;

		function ciz() {
			kutu.innerHTML = "";
			var G = Math.max(kutu.clientWidth, 280), Y = 210;
			var sol = 36, sag = 10, ust = 12, alt = 28;
			var gen = G - sol - sag, yuk = Y - ust - alt;
			var tavan = Math.max.apply(null, p.map(function (o) { return o.n; }).concat([1]));
			// Yuvarlak basamak (1, 2, 5 × 10^k): eksen 39/78/117 değil 50/100/150 yazsın.
			var kaba = tavan / 4, us = Math.pow(10, Math.floor(Math.log(kaba) / Math.LN10));
			var adim = [1, 2, 5, 10].map(function (c) { return c * us; }).filter(function (a) { return a >= kaba; })[0];
			adim = Math.max(1, Math.round(adim));
			var ust_sinir = adim * 4;
			var x = function (i) { return sol + (gen * i) / (p.length - 1); };
			var y = function (v) { return ust + yuk - (yuk * v) / ust_sinir; };

			var svg = el("svg", { viewBox: "0 0 " + G + " " + Y, width: G, height: Y, role: "img", "aria-label": kutu.getAttribute("aria-label") || "" });
			for (var k = 0; k <= 4; k++) {
				var gy = y(adim * k);
				svg.appendChild(el("line", { x1: sol, x2: G - sag, y1: gy, y2: gy, class: "izgara" }));
				var et = el("text", { x: sol - 8, y: gy + 4, class: "eksen", "text-anchor": "end" });
				et.textContent = sayi(adim * k);
				svg.appendChild(et);
			}
			var her = Math.max(1, Math.ceil(p.length / 6));
			p.forEach(function (o, i) {
				if (i % her !== 0 && i !== p.length - 1) return;
				var xt = el("text", { x: x(i), y: Y - 8, class: "eksen", "text-anchor": i === 0 ? "start" : i === p.length - 1 ? "end" : "middle" });
				xt.textContent = o.x;
				svg.appendChild(xt);
			});
			var cizgi = p.map(function (o, i) { return (i ? "L" : "M") + x(i).toFixed(1) + "," + y(o.n).toFixed(1); }).join(" ");
			svg.appendChild(el("path", { d: cizgi + " L" + x(p.length - 1) + "," + y(0) + " L" + x(0) + "," + y(0) + " Z", class: "alan" }));
			svg.appendChild(el("path", { d: cizgi, class: "cizgi" }));
			var dikey = el("line", { y1: ust, y2: ust + yuk, class: "isaret", visibility: "hidden" });
			var nokta = el("circle", { r: 4.5, class: "nokta", visibility: "hidden" });
			svg.appendChild(dikey);
			svg.appendChild(nokta);
			kutu.appendChild(svg);

			var ipucu = document.createElement("div");
			ipucu.className = "gs-chart-ipucu";
			ipucu.hidden = true;
			kutu.appendChild(ipucu);

			svg.addEventListener("mousemove", function (ev) {
				var r = svg.getBoundingClientRect();
				var oran = (ev.clientX - r.left) * (G / r.width);
				var i = Math.round(((oran - sol) / gen) * (p.length - 1));
				i = Math.max(0, Math.min(p.length - 1, i));
				var px = x(i), py = y(p[i].n);
				dikey.setAttribute("x1", px); dikey.setAttribute("x2", px); dikey.setAttribute("visibility", "visible");
				nokta.setAttribute("cx", px); nokta.setAttribute("cy", py); nokta.setAttribute("visibility", "visible");
				ipucu.textContent = metin(veri.tip || "{date}: {n}", { date: p[i].t, n: sayi(p[i].n) });
				ipucu.hidden = false;
				var sx = (px / G) * r.width;
				ipucu.style.left = Math.max(0, Math.min(r.width - ipucu.offsetWidth, sx - ipucu.offsetWidth / 2)) + "px";
				ipucu.style.top = Math.max(0, (py / Y) * r.height - 44) + "px";
			});
			svg.addEventListener("mouseleave", function () {
				dikey.setAttribute("visibility", "hidden");
				nokta.setAttribute("visibility", "hidden");
				ipucu.hidden = true;
			});
		}
		ciz();
		var bekle;
		window.addEventListener("resize", function () {
			clearTimeout(bekle);
			bekle = setTimeout(ciz, 150);
		});
	});

	/* ── Tarayıcılar (1.1): izleme listesi ── */
	var izleme = document.querySelector("[data-gs-watch]");
	if (izleme) {
		var form = izleme.querySelector("[data-gs-watch-form]");
		var hataKutu = izleme.querySelector("[data-gs-watch-hata]");
		if (form) {
			form.addEventListener("submit", function (e) {
				e.preventDefault();
				var alan = form.querySelector("input[name=ad]");
				var dugme = form.querySelector("button");
				dugme.setAttribute("disabled", "disabled");
				if (hataKutu) hataKutu.hidden = true;
				post("geoseo_watch_add", { ad: alan.value }, function () {
					window.location.reload();
				}, function (j) {
					dugme.removeAttribute("disabled");
					if (hataKutu) {
						hataKutu.textContent = (j && j.data && j.data.message) || ayar.copy.error;
						hataKutu.hidden = false;
					}
				});
			});
		}
		izleme.addEventListener("click", function (e) {
			var satir = e.target.closest("[data-gs-watch-ad]");
			if (!satir) return;
			var ad = satir.getAttribute("data-gs-watch-ad");
			if (e.target.closest("[data-gs-watch-remove]")) {
				post("geoseo_watch_remove", { ad: ad }, function () { window.location.reload(); }, function () {
					if (hataKutu) { hataKutu.textContent = ayar.copy.error; hataKutu.hidden = false; }
				});
				return;
			}
			var test = e.target.closest("[data-gs-watch-test]");
			if (!test) return;
			var sonuc = satir.querySelector("[data-gs-watch-sonuc]");
			var bulKutu = document.querySelector("[data-gs-find]");
			var kopya = {};
			try { kopya = JSON.parse(bulKutu.getAttribute("data-gs-find-copy")); } catch (er) { kopya = {}; }
			test.setAttribute("disabled", "disabled");
			if (sonuc) { sonuc.hidden = false; sonuc.className = "gs-watch-sonuc"; sonuc.textContent = kopya.testing || ""; }
			post("geoseo_watch_test", { ad: ad }, function (d) {
				test.removeAttribute("disabled");
				if (sonuc) { sonuc.className = "gs-watch-sonuc ton-" + d.ton; sonuc.textContent = d.text; }
			}, function () {
				test.removeAttribute("disabled");
				if (sonuc) { sonuc.className = "gs-watch-sonuc ton-warn"; sonuc.textContent = ayar.copy.error; }
			});
		});
	}

	/* ── Tarayıcılar (1.1): arama. Liste sayfaya gömülü; sunucuya istek yok. ── */
	var bul = document.querySelector("[data-gs-find]");
	if (bul) {
		var liste = [], yazi = {};
		try {
			liste = JSON.parse(bul.getAttribute("data-gs-find-list")) || [];
			yazi = JSON.parse(bul.getAttribute("data-gs-find-copy")) || {};
		} catch (e) { liste = []; }
		var giris = bul.querySelector("[data-gs-find-q]");
		var cikti = bul.querySelector("[data-gs-find-sonuc]");
		var TAVAN = 30;
		var kucuk = function (s) { return String(s).toLocaleLowerCase(dil); };
		function ekle(ebeveyn, ad, sinif, metinIc) {
			var e = document.createElement(ad);
			if (sinif) e.className = sinif;
			if (metinIc !== undefined) e.textContent = metinIc;
			ebeveyn.appendChild(e);
			return e;
		}
		function ara() {
			var q = giris.value.trim();
			cikti.innerHTML = "";
			if (q.length < 2) return;
			var k = kucuk(q);
			var bulunan = liste.filter(function (x) { return kucuk(x.a).indexOf(k) > -1; });
			// Önce tam eşleşen, sonra adı aranan metinle başlayan, sonra kalan.
			bulunan.sort(function (a, b) {
				var pa = kucuk(a.a) === k ? 0 : kucuk(a.a).indexOf(k) === 0 ? 1 : 2;
				var pb = kucuk(b.a) === k ? 0 : kucuk(b.a).indexOf(k) === 0 ? 1 : 2;
				return pa - pb || b.n - a.n || a.a.localeCompare(b.a);
			});
			if (!bulunan.length) {
				ekle(cikti, "li", "yok", metin(yazi.none || "", { q: q }));
				return;
			}
			bulunan.slice(0, TAVAN).forEach(function (x) {
				var li = ekle(cikti, "li", x.n ? "goruldu" : "");
				var ust = ekle(li, "div", "ust");
				ekle(ust, "strong", "", x.a);
				ekle(ust, "span", "gs-chip", x.k);
				if (x.v) ekle(ust, "span", "gs-badge indigo", yazi.verified || "");
				ekle(li, "span", "durum", x.n ? metin(yazi.seen || "", { n: sayi(x.n), date: x.d }) : (yazi.notSeen || ""));
				if (x.u && /^https?:\/\//.test(x.u)) {
					var a = ekle(li, "a", "gs-link", yazi.docs || "");
					a.href = x.u;
					a.target = "_blank";
					a.rel = "noopener noreferrer nofollow";
				}
			});
			if (bulunan.length > TAVAN) ekle(cikti, "li", "fazla", metin(yazi.more || "", { n: TAVAN }));
		}
		var gecikme;
		giris.addEventListener("input", function () {
			clearTimeout(gecikme);
			gecikme = setTimeout(ara, 120);
		});
	}

	/* ── Tanıtım turu (1.1): yerel <dialog>. Kendiliğinden açılan tur açıldığı
	      anda "görüldü" işaretlenir; bir kez gösterilir, "Turu başlat" yeniden açar. ── */
	document.querySelectorAll("[data-gs-tour]").forEach(function (dlg) {
		var adimlar = Array.prototype.slice.call(dlg.querySelectorAll(".gs-tour-adim"));
		var noktalar = Array.prototype.slice.call(dlg.querySelectorAll(".gs-tour-noktalar span"));
		var yazi = dlg.querySelector("[data-gs-tour-yazi]");
		var geri = dlg.querySelector("[data-gs-tour-geri]");
		var ileri = dlg.querySelector("[data-gs-tour-ileri]");
		var gec = dlg.querySelector("[data-gs-tour-gec]");
		var sablon = dlg.getAttribute("data-gs-tour-sayac") || "";
		var simdi = 0;

		function goster(n) {
			simdi = Math.max(0, Math.min(adimlar.length - 1, n));
			var son = simdi === adimlar.length - 1;
			adimlar.forEach(function (a, i) { a.hidden = i !== simdi; });
			noktalar.forEach(function (d, i) { d.classList.toggle("aktif", i === simdi); });
			dlg.setAttribute("aria-labelledby", adimlar[simdi].getAttribute("aria-labelledby"));
			if (yazi) yazi.textContent = metin(sablon, { i: simdi + 1, n: adimlar.length });
			geri.hidden = simdi === 0;
			gec.hidden = son;
			ileri.textContent = ileri.getAttribute(son ? "data-bitir" : "data-ileri");
		}
		function ac() {
			goster(0);
			if (typeof dlg.showModal === "function") {
				if (!dlg.open) dlg.showModal();
			} else {
				dlg.setAttribute("open", "");
			}
			ileri.focus();
		}
		function kapat() {
			if (typeof dlg.close === "function") dlg.close(); else dlg.removeAttribute("open");
		}

		ileri.addEventListener("click", function () {
			if (simdi === adimlar.length - 1) kapat(); else goster(simdi + 1);
		});
		geri.addEventListener("click", function () { goster(simdi - 1); });
		dlg.querySelectorAll("[data-gs-tour-close]").forEach(function (b) { b.addEventListener("click", kapat); });
		// Arka plana (diyalog kutusunun dışına) tıklamak kapatır.
		dlg.addEventListener("click", function (e) { if (e.target === dlg) kapat(); });
		dlg.addEventListener("keydown", function (e) {
			if (e.target && /^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName)) return;
			if (e.key === "ArrowRight") { e.preventDefault(); goster(simdi + 1); }
			if (e.key === "ArrowLeft") { e.preventDefault(); goster(simdi - 1); }
		});

		document.querySelectorAll('[data-gs-tour-open="' + dlg.getAttribute("data-gs-tour") + '"]').forEach(function (b) {
			b.addEventListener("click", ac);
		});
		if (dlg.hasAttribute("data-gs-tour-auto")) {
			ac();
			post("geoseo_tour_seen", {}, function () {}, konsol);
		}
	});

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
