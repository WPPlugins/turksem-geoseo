<?php
// ÜRETİLMİŞ DOSYA — ELLE DÜZENLEME.
// Kaynak: src/lib/scorecard-core.ts
// Üretici: wp-plugin/generate.mts (npm run wp:gen)
defined( 'ABSPATH' ) || exit;

return array(
  'checks' => array(
    'meta.title' => array(
      'label' => array(
        'tr' => 'Başlık etiketi',
        'en' => 'Title tag',
        'de' => 'Title-Tag',
      ),
      'why' => array(
        'tr' => 'Tıklama ve alaka için en güçlü on-page sinyal.',
        'en' => 'The strongest on-page signal for clicks and relevance.',
        'de' => 'Das stärkste On-Page-Signal für Klicks und Relevanz.',
      ),
    ),
    'meta.description' => array(
      'label' => array(
        'tr' => 'Meta açıklama',
        'en' => 'Meta description',
        'de' => 'Meta-Beschreibung',
      ),
      'why' => array(
        'tr' => 'SERP\'te tıklama oranını etkiler.',
        'en' => 'Affects your click-through rate in the SERP.',
        'de' => 'Beeinflusst Ihre Klickrate in den Suchergebnissen.',
      ),
    ),
    'meta.titlePixelWidth' => array(
      'label' => array(
        'tr' => 'Başlık piksel genişliği',
        'en' => 'Title pixel width',
        'de' => 'Titelbreite in Pixel',
      ),
      'why' => array(
        'tr' => 'Google karakteri değil pikseli keser (~600px).',
        'en' => 'Google truncates by pixels, not characters (~600px).',
        'de' => 'Google kürzt nach Pixeln, nicht nach Zeichen (~600 px).',
      ),
    ),
    'meta.descriptionPixelWidth' => array(
      'label' => array(
        'tr' => 'Açıklama piksel genişliği',
        'en' => 'Description pixel width',
        'de' => 'Beschreibungsbreite in Pixel',
      ),
      'why' => null,
    ),
    'meta.canonical' => array(
      'label' => array(
        'tr' => 'Canonical etiketi',
        'en' => 'Canonical tag',
        'de' => 'Canonical-Tag',
      ),
      'why' => array(
        'tr' => 'Kopya içerik sinyallerini birleştirir.',
        'en' => 'Consolidates duplicate content signals.',
        'de' => 'Bündelt Signale bei doppelten Inhalten.',
      ),
    ),
    'meta.canonicalHeader' => array(
      'label' => array(
        'tr' => 'Canonical (HTTP başlığı)',
        'en' => 'Canonical (HTTP header)',
        'de' => 'Canonical (HTTP-Header)',
      ),
      'why' => null,
    ),
    'meta.charset' => array(
      'label' => array(
        'tr' => 'Karakter kümesi (meta)',
        'en' => 'Character set (meta)',
        'de' => 'Zeichensatz (Meta)',
      ),
      'why' => null,
    ),
    'meta.robots' => array(
      'label' => array(
        'tr' => 'Meta robots',
        'en' => 'Meta robots',
        'de' => 'Meta-Robots',
      ),
      'why' => null,
    ),
    'meta.keywords' => array(
      'label' => array(
        'tr' => 'Meta keywords',
        'en' => 'Meta keywords',
        'de' => 'Meta-Keywords',
      ),
      'why' => array(
        'tr' => 'Google kullanmaz; varlığı gereksiz.',
        'en' => 'Google doesn\'t use it; its presence is redundant.',
        'de' => 'Google wertet sie nicht aus; ihre Anwesenheit ist überflüssig.',
      ),
    ),
    'meta.authorPublisher' => array(
      'label' => array(
        'tr' => 'Yazar / yayımcı meta',
        'en' => 'Author / publisher meta',
        'de' => 'Autor- / Herausgeber-Meta',
      ),
      'why' => array(
        'tr' => 'E-E-A-T için içerik künyesi.',
        'en' => 'The content byline that carries E-E-A-T.',
        'de' => 'Die Inhaltsangabe, die E-E-A-T trägt.',
      ),
    ),
    'meta.viewport' => array(
      'label' => array(
        'tr' => 'Viewport (mobil)',
        'en' => 'Viewport (mobile)',
        'de' => 'Viewport (mobil)',
      ),
      'why' => null,
    ),
    'content.h1' => array(
      'label' => array(
        'tr' => 'H1 başlığı',
        'en' => 'H1 heading',
        'de' => 'H1-Überschrift',
      ),
      'why' => array(
        'tr' => 'Sayfanın ana konusunu tanımlar.',
        'en' => 'Defines the page\'s main topic.',
        'de' => 'Legt das Hauptthema der Seite fest.',
      ),
    ),
    'content.headingsOutline' => array(
      'label' => array(
        'tr' => 'Başlık dağılımı',
        'en' => 'Heading outline',
        'de' => 'Überschriftengliederung',
      ),
      'why' => null,
    ),
    'content.headingHierarchy' => array(
      'label' => array(
        'tr' => 'Başlık hiyerarşisi',
        'en' => 'Heading hierarchy',
        'de' => 'Überschriftenhierarchie',
      ),
      'why' => array(
        'tr' => 'Atlanan seviyeler yapıyı bozar.',
        'en' => 'Skipped levels break the structure.',
        'de' => 'Übersprungene Ebenen zerstören die Struktur.',
      ),
    ),
    'content.titleH1' => array(
      'label' => array(
        'tr' => 'Title ↔ H1 tutarlılığı',
        'en' => 'Title ↔ H1 consistency',
        'de' => 'Title ↔ H1 Übereinstimmung',
      ),
      'why' => array(
        'tr' => 'İki ana konu sinyalinin örtüşmesi beklenir.',
        'en' => 'The two main topic signals are expected to agree.',
        'de' => 'Von den beiden Themensignalen wird Übereinstimmung erwartet.',
      ),
    ),
    'content.keywordDensity' => array(
      'label' => array(
        'tr' => 'Anahtar kelime yoğunluğu',
        'en' => 'Keyword density',
        'de' => 'Keyword-Dichte',
      ),
      'why' => array(
        'tr' => 'Aşırı tekrar keyword stuffing riskidir.',
        'en' => 'Excessive repetition risks keyword stuffing.',
        'de' => 'Übermäßige Wiederholung birgt die Gefahr von Keyword-Stuffing.',
      ),
    ),
    'content.wordCount' => array(
      'label' => array(
        'tr' => 'Kelime sayısı',
        'en' => 'Word count',
        'de' => 'Wortanzahl',
      ),
      'why' => null,
    ),
    'content.readability' => array(
      'label' => array(
        'tr' => 'Okunabilirlik (Flesch)',
        'en' => 'Readability (Flesch)',
        'de' => 'Lesbarkeit (Flesch)',
      ),
      'why' => null,
    ),
    'content.textHtmlRatio' => array(
      'label' => array(
        'tr' => 'Metin/HTML oranı',
        'en' => 'Text-to-HTML ratio',
        'de' => 'Text-zu-HTML-Verhältnis',
      ),
      'why' => null,
    ),
    'content.freshness' => array(
      'label' => array(
        'tr' => 'İçerik tazeliği',
        'en' => 'Content freshness',
        'de' => 'Aktualität des Inhalts',
      ),
      'why' => array(
        'tr' => 'Yayın/güncelleme tarihleri güven verir.',
        'en' => 'Publication and update dates build trust.',
        'de' => 'Veröffentlichungs- und Aktualisierungsdaten schaffen Vertrauen.',
      ),
    ),
    'content.imgAlt' => array(
      'label' => array(
        'tr' => 'Görsel alt metni',
        'en' => 'Image alt text',
        'de' => 'Alt-Text der Bilder',
      ),
      'why' => null,
    ),
    'content.eeat' => array(
      'label' => array(
        'tr' => 'E-E-A-T sinyalleri',
        'en' => 'E-E-A-T signals',
        'de' => 'E-E-A-T-Signale',
      ),
      'why' => array(
        'tr' => 'Yazar/kurum/iletişim güveni artırır.',
        'en' => 'Author, organization and contact details raise trust.',
        'de' => 'Autor, Unternehmen und Kontaktdaten erhöhen das Vertrauen.',
      ),
    ),
    'trust.nap' => array(
      'label' => array(
        'tr' => 'İletişim bilgileri (NAP)',
        'en' => 'Contact details (NAP)',
        'de' => 'Kontaktdaten (NAP)',
      ),
      'why' => array(
        'tr' => 'Telefon/e-posta/adres tutarlılığı yerel güvenin temelidir.',
        'en' => 'Consistent phone, email and address is the basis of local trust.',
        'de' => 'Einheitliche Telefonnummer, E-Mail und Anschrift sind die Grundlage lokalen Vertrauens.',
      ),
    ),
    'trust.policyPages' => array(
      'label' => array(
        'tr' => 'Politika sayfaları',
        'en' => 'Policy pages',
        'de' => 'Rechtliche Seiten',
      ),
      'why' => array(
        'tr' => 'Gizlilik/KVKK, çerez ve kullanım şartları güven sinyalidir.',
        'en' => 'Privacy, cookie and terms pages are a trust signal.',
        'de' => 'Datenschutz, Cookies und Nutzungsbedingungen sind ein Vertrauenssignal.',
      ),
    ),
    'trust.mapEmbed' => array(
      'label' => array(
        'tr' => 'Harita varlığı',
        'en' => 'Map presence',
        'de' => 'Karte vorhanden',
      ),
      'why' => array(
        'tr' => 'Harita gömüsü fiziksel varlığı ve yerel güveni destekler.',
        'en' => 'An embedded map supports physical presence and local trust.',
        'de' => 'Eine eingebettete Karte belegt die räumliche Präsenz und stärkt lokales Vertrauen.',
      ),
    ),
    'social.profiles' => array(
      'label' => array(
        'tr' => 'Sosyal profiller',
        'en' => 'Social profiles',
        'de' => 'Profile in sozialen Netzwerken',
      ),
      'why' => array(
        'tr' => 'Aktif sosyal varlık marka otoritesini besler.',
        'en' => 'An active social presence feeds brand authority.',
        'de' => 'Eine aktive soziale Präsenz nährt die Markenautorität.',
      ),
    ),
    'content.experienceLanguage' => array(
      'label' => array(
        'tr' => 'Deneyim dili',
        'en' => 'Language of experience',
        'de' => 'Sprache der Erfahrung',
      ),
      'why' => array(
        'tr' => 'Birinci ağızdan anlatım E-E-A-T\'nin deneyim ayağını gösterir.',
        'en' => 'First-hand narration shows the experience side of E-E-A-T.',
        'de' => 'Schilderung aus erster Hand zeigt die Erfahrungsseite von E-E-A-T.',
      ),
    ),
    'media.imageOptimization' => array(
      'label' => array(
        'tr' => 'Görsel optimizasyonu',
        'en' => 'Image optimization',
        'de' => 'Bildoptimierung',
      ),
      'why' => array(
        'tr' => 'Boyut/format/lazy CLS ve hızı etkiler.',
        'en' => 'Size, format and lazy loading affect CLS and speed.',
        'de' => 'Größe, Format und verzögertes Laden wirken auf CLS und Tempo.',
      ),
    ),
    'media.externalImages' => array(
      'label' => array(
        'tr' => 'Dış görsel kaynakları',
        'en' => 'External image sources',
        'de' => 'Externe Bildquellen',
      ),
      'why' => array(
        'tr' => 'Farklı origin görseller hız/kontrol riski.',
        'en' => 'Images from other origins are a speed and control risk.',
        'de' => 'Bilder von fremden Domains sind ein Tempo- und Kontrollrisiko.',
      ),
    ),
    'technical.statusCode' => array(
      'label' => array(
        'tr' => 'HTTP durum kodu',
        'en' => 'HTTP status code',
        'de' => 'HTTP-Statuscode',
      ),
      'why' => null,
    ),
    'technical.redirects' => array(
      'label' => array(
        'tr' => 'Yönlendirme zinciri',
        'en' => 'Redirect chain',
        'de' => 'Weiterleitungskette',
      ),
      'why' => null,
    ),
    'technical.responseTime' => array(
      'label' => array(
        'tr' => 'Yanıt süresi',
        'en' => 'Response time',
        'de' => 'Antwortzeit',
      ),
      'why' => null,
    ),
    'technical.compression' => array(
      'label' => array(
        'tr' => 'Sıkıştırma',
        'en' => 'Compression',
        'de' => 'Komprimierung',
      ),
      'why' => null,
    ),
    'technical.docType' => array(
      'label' => array(
        'tr' => 'HTML5 doctype',
        'en' => 'HTML5 doctype',
        'de' => 'HTML5-Doctype',
      ),
      'why' => null,
    ),
    'technical.charsetHeader' => array(
      'label' => array(
        'tr' => 'Charset (HTTP başlığı)',
        'en' => 'Charset (HTTP header)',
        'de' => 'Zeichensatz (HTTP-Header)',
      ),
      'why' => null,
    ),
    'technical.httpVersion' => array(
      'label' => array(
        'tr' => 'HTTP sürümü (HTTP/2)',
        'en' => 'HTTP version (HTTP/2)',
        'de' => 'HTTP-Version (HTTP/2)',
      ),
      'why' => null,
    ),
    'technical.caching' => array(
      'label' => array(
        'tr' => 'Önbellekleme başlıkları',
        'en' => 'Caching headers',
        'de' => 'Caching-Header',
      ),
      'why' => null,
    ),
    'technical.cdn' => array(
      'label' => array(
        'tr' => 'CDN / WAF',
        'en' => 'CDN / WAF',
        'de' => 'CDN / WAF',
      ),
      'why' => array(
        'tr' => 'Cloudflare vb. proxy/güvenlik duvarı kullanımı.',
        'en' => 'Use of a proxy or firewall such as Cloudflare.',
        'de' => 'Einsatz eines Proxys oder einer Firewall wie Cloudflare.',
      ),
    ),
    'technical.platform' => array(
      'label' => array(
        'tr' => 'Platform & teknoloji',
        'en' => 'Platform & technology',
        'de' => 'Plattform & Technik',
      ),
      'why' => array(
        'tr' => 'CMS/e-ticaret/framework parmak izi.',
        'en' => 'CMS, e-commerce and framework fingerprint.',
        'de' => 'Fingerabdruck von CMS, Shop-System und Framework.',
      ),
    ),
    'technical.analytics' => array(
      'label' => array(
        'tr' => 'Analitik & pikseller',
        'en' => 'Analytics & pixels',
        'de' => 'Analyse & Pixel',
      ),
      'why' => array(
        'tr' => 'GA/GTM/Meta/TikTok izleme + çerez onayı (KVKK).',
        'en' => 'GA/GTM/Meta/TikTok tracking plus consent handling.',
        'de' => 'Tracking über GA/GTM/Meta/TikTok samt Einwilligungsbehandlung.',
      ),
    ),
    'technical.cookieInventory' => array(
      'label' => array(
        'tr' => 'Çerez envanteri',
        'en' => 'Cookie inventory',
        'de' => 'Cookie-Inventar',
      ),
      'why' => array(
        'tr' => 'Sunucunun bastığı çerez adları + dış sağlayıcı hostları (çerez politikası tespiti).',
        'en' => 'Server-set cookie names plus third-party provider hosts (cookie policy detection).',
        'de' => 'Vom Server gesetzte Cookie-Namen und Hosts von Drittanbietern (Erkennung für die Cookie-Richtlinie).',
      ),
    ),
    'technical.favicon' => array(
      'label' => array(
        'tr' => 'Favicon',
        'en' => 'Favicon',
        'de' => 'Favicon',
      ),
      'why' => array(
        'tr' => 'Google SERP\'te sonucun yanında gösterir - marka tanınırlığı.',
        'en' => 'Google shows it beside your result in the SERP - brand recognition.',
        'de' => 'Google zeigt es neben Ihrem Ergebnis in der Suche - Wiedererkennung der Marke.',
      ),
    ),
    'technical.metaRefresh' => array(
      'label' => array(
        'tr' => 'Meta refresh',
        'en' => 'Meta refresh',
        'de' => 'Meta-Refresh',
      ),
      'why' => array(
        'tr' => 'Meta ile yönlendirme/yenileme tarama ve UX için önerilmez.',
        'en' => 'Redirecting or refreshing via meta is bad for crawling and UX.',
        'de' => 'Weiterleiten oder Neuladen per Meta schadet dem Crawling und der Bedienung.',
      ),
    ),
    'technical.urlStructure' => array(
      'label' => array(
        'tr' => 'URL yapısı',
        'en' => 'URL structure',
        'de' => 'URL-Aufbau',
      ),
      'why' => array(
        'tr' => 'Kısa, küçük harfli, tireli URL\'ler tarama ve tıklama için idealdir.',
        'en' => 'Short, lowercase, hyphenated URLs are ideal for crawling and clicks.',
        'de' => 'Kurze, kleingeschriebene URLs mit Bindestrichen sind ideal für Crawling und Klicks.',
      ),
    ),
    'technical.iframe' => array(
      'label' => array(
        'tr' => 'Iframe kullanımı',
        'en' => 'Iframe usage',
        'de' => 'Einsatz von Iframes',
      ),
      'why' => array(
        'tr' => 'Iframe içeriği her zaman indekslenmez.',
        'en' => 'Iframe content isn\'t always indexed.',
        'de' => 'Inhalte in Iframes werden nicht immer indexiert.',
      ),
    ),
    'technical.table' => array(
      'label' => array(
        'tr' => 'Table kullanımı',
        'en' => 'Table usage',
        'de' => 'Einsatz von Tabellen',
      ),
      'why' => array(
        'tr' => 'İç içe/layout table\'ları erişilebilirlik ve performans riski.',
        'en' => 'Nested and layout tables are an accessibility and performance risk.',
        'de' => 'Verschachtelte Layout-Tabellen sind ein Risiko für Zugänglichkeit und Leistung.',
      ),
    ),
    'technical.amp' => array(
      'label' => array(
        'tr' => 'AMP',
        'en' => 'AMP',
        'de' => 'AMP',
      ),
      'why' => null,
    ),
    'technical.htmlStructure' => array(
      'label' => array(
        'tr' => 'HTML yapı sağlığı',
        'en' => 'HTML structural health',
        'de' => 'Gesundheit des HTML-Aufbaus',
      ),
      'why' => array(
        'tr' => 'html/head/body tekilliği ve script dağılımı.',
        'en' => 'Uniqueness of html/head/body and script placement.',
        'de' => 'Eindeutigkeit von html/head/body und Platzierung der Skripte.',
      ),
    ),
    'technical.domHealth' => array(
      'label' => array(
        'tr' => 'DOM sağlığı',
        'en' => 'DOM health',
        'de' => 'DOM-Gesundheit',
      ),
      'why' => array(
        'tr' => 'Büyük/derin DOM ve tekrarlanan id\'ler tarama ve hızı etkiler.',
        'en' => 'A large, deep DOM and repeated ids affect crawling and speed.',
        'de' => 'Ein großes, tiefes DOM und doppelte ids wirken auf Crawling und Tempo.',
      ),
    ),
    'performance.timingBreakdown' => array(
      'label' => array(
        'tr' => 'Zamanlama dökümü (TTFB)',
        'en' => 'Timing breakdown (TTFB)',
        'de' => 'Zeitaufschlüsselung (TTFB)',
      ),
      'why' => null,
    ),
    'performance.speedScore' => array(
      'label' => array(
        'tr' => 'Hız skoru',
        'en' => 'Speed score',
        'de' => 'Geschwindigkeitswert',
      ),
      'why' => null,
    ),
    'performance.renderBlocking' => array(
      'label' => array(
        'tr' => 'Render-bloklayan kaynaklar',
        'en' => 'Render-blocking resources',
        'de' => 'Renderblockierende Ressourcen',
      ),
      'why' => array(
        'tr' => 'Head\'deki senkron script\'ler ilk boyamayı geciktirir.',
        'en' => 'Synchronous scripts in the head delay the first paint.',
        'de' => 'Synchrone Skripte im Head verzögern die erste Darstellung.',
      ),
    ),
    'performance.resourceHints' => array(
      'label' => array(
        'tr' => 'Kaynak ipuçları',
        'en' => 'Resource hints',
        'de' => 'Resource Hints',
      ),
      'why' => array(
        'tr' => 'preload/preconnect/dns-prefetch yükleme hızını artırır.',
        'en' => 'preload/preconnect/dns-prefetch speed up loading.',
        'de' => 'preload/preconnect/dns-prefetch beschleunigen das Laden.',
      ),
    ),
    'performance.resourceSummary' => array(
      'label' => array(
        'tr' => 'Kaynak özeti',
        'en' => 'Resource summary',
        'de' => 'Ressourcenübersicht',
      ),
      'why' => array(
        'tr' => 'JS/CSS/görsel sayısı ve HTML boyutu.',
        'en' => 'Number of JS, CSS and image files, and HTML size.',
        'de' => 'Anzahl der JS-, CSS- und Bilddateien sowie die HTML-Größe.',
      ),
    ),
    'indexing.robotsTxt' => array(
      'label' => array(
        'tr' => 'robots.txt',
        'en' => 'robots.txt',
        'de' => 'robots.txt',
      ),
      'why' => null,
    ),
    'indexing.sitemap' => array(
      'label' => array(
        'tr' => 'Sitemap',
        'en' => 'Sitemap',
        'de' => 'Sitemap',
      ),
      'why' => null,
    ),
    'indexing.indexability' => array(
      'label' => array(
        'tr' => 'İndekslenebilirlik',
        'en' => 'Indexability',
        'de' => 'Indexierbarkeit',
      ),
      'why' => array(
        'tr' => 'Google bu sayfayı dizine alabilir mi?',
        'en' => 'Can Google put this page in its index?',
        'de' => 'Darf Google diese Seite in den Index aufnehmen?',
      ),
    ),
    'indexing.xRobotsTag' => array(
      'label' => array(
        'tr' => 'X-Robots-Tag',
        'en' => 'X-Robots-Tag',
        'de' => 'X-Robots-Tag',
      ),
      'why' => null,
    ),
    'indexing.aiCrawlerAccess' => array(
      'label' => array(
        'tr' => 'AI tarayıcı erişimi',
        'en' => 'AI crawler access',
        'de' => 'Zugang für KI-Crawler',
      ),
      'why' => array(
        'tr' => 'robots.txt, AI tarayıcılarından hangilerini içeri alıyor? AI aramasında görünmeyi OAI-SearchBot, Claude-SearchBot ve PerplexityBot belirler.',
        'en' => 'Which AI crawlers does robots.txt let in? OAI-SearchBot, Claude-SearchBot and PerplexityBot decide whether you appear in AI search.',
        'de' => 'Welche KI-Crawler lässt die robots.txt herein? Ob Sie in der KI-Suche erscheinen, entscheiden OAI-SearchBot, Claude-SearchBot und PerplexityBot.',
      ),
    ),
    'indexing.robotsTxtValidity' => array(
      'label' => array(
        'tr' => 'robots.txt geçerliliği',
        'en' => 'robots.txt validity',
        'de' => 'Gültigkeit der robots.txt',
      ),
      'why' => null,
    ),
    'indexing.wwwRedirect' => array(
      'label' => array(
        'tr' => 'www yönlendirmesi',
        'en' => 'www redirect',
        'de' => 'www-Weiterleitung',
      ),
      'why' => array(
        'tr' => 'www ve non-www aynı anda açıksa kopya içerik.',
        'en' => 'If www and non-www both resolve, that\'s duplicate content.',
        'de' => 'Sind www und non-www beide erreichbar, entstehen doppelte Inhalte.',
      ),
    ),
    'indexing.soft404' => array(
      'label' => array(
        'tr' => 'Soft 404 kontrolü',
        'en' => 'Soft 404 check',
        'de' => 'Soft-404-Prüfung',
      ),
      'why' => array(
        'tr' => 'Olmayan yollar 200 dönmemeli - indeks kirliliği.',
        'en' => 'Non-existent paths shouldn\'t return 200 - it pollutes the index.',
        'de' => 'Nicht vorhandene Pfade dürfen kein 200 liefern - das verschmutzt den Index.',
      ),
    ),
    'security.https' => array(
      'label' => array(
        'tr' => 'HTTPS',
        'en' => 'HTTPS',
        'de' => 'HTTPS',
      ),
      'why' => null,
    ),
    'security.hsts' => array(
      'label' => array(
        'tr' => 'HSTS',
        'en' => 'HSTS',
        'de' => 'HSTS',
      ),
      'why' => null,
    ),
    'security.headers' => array(
      'label' => array(
        'tr' => 'Güvenlik başlıkları',
        'en' => 'Security headers',
        'de' => 'Sicherheits-Header',
      ),
      'why' => null,
    ),
    'security.headersGrade' => array(
      'label' => array(
        'tr' => 'Güvenlik başlığı notu (OWASP)',
        'en' => 'Security header grade (OWASP)',
        'de' => 'Note der Sicherheits-Header (OWASP)',
      ),
      'why' => null,
    ),
    'security.cookieFlags' => array(
      'label' => array(
        'tr' => 'Çerez bayrakları',
        'en' => 'Cookie flags',
        'de' => 'Cookie-Flags',
      ),
      'why' => null,
    ),
    'security.serverInfoLeak' => array(
      'label' => array(
        'tr' => 'Sunucu bilgi sızıntısı',
        'en' => 'Server information leak',
        'de' => 'Preisgabe von Serverinformationen',
      ),
      'why' => null,
    ),
    'security.mixedContentRaw' => array(
      'label' => array(
        'tr' => 'Karışık içerik',
        'en' => 'Mixed content',
        'de' => 'Gemischte Inhalte',
      ),
      'why' => null,
    ),
    'security.forms' => array(
      'label' => array(
        'tr' => 'Form güvenliği',
        'en' => 'Form security',
        'de' => 'Formularsicherheit',
      ),
      'why' => array(
        'tr' => 'Şifresiz form gönderimi tarayıcı uyarısı ve veri riski demektir.',
        'en' => 'Submitting a form unencrypted means a browser warning and a data risk.',
        'de' => 'Ein unverschlüsselt gesendetes Formular bedeutet eine Browserwarnung und ein Datenrisiko.',
      ),
    ),
    'security.tlsCertificate' => array(
      'label' => array(
        'tr' => 'TLS sertifikası',
        'en' => 'TLS certificate',
        'de' => 'TLS-Zertifikat',
      ),
      'why' => null,
    ),
    'links.internal' => array(
      'label' => array(
        'tr' => 'İç linkler',
        'en' => 'Internal links',
        'de' => 'Interne Links',
      ),
      'why' => null,
    ),
    'links.external' => array(
      'label' => array(
        'tr' => 'Dış linkler',
        'en' => 'External links',
        'de' => 'Externe Links',
      ),
      'why' => array(
        'tr' => 'Dofollow/nofollow dağılımı ve noopener güvenliği.',
        'en' => 'Dofollow/nofollow distribution and noopener safety.',
        'de' => 'Verteilung von dofollow/nofollow und Sicherheit durch noopener.',
      ),
    ),
    'links.anchorQuality' => array(
      'label' => array(
        'tr' => 'Anchor metin kalitesi',
        'en' => 'Anchor text quality',
        'de' => 'Qualität der Ankertexte',
      ),
      'why' => null,
    ),
    'crawl.lynxView' => array(
      'label' => array(
        'tr' => 'Metin tarayıcı dökümü',
        'en' => 'Text browser dump',
        'de' => 'Textbrowser-Ausgabe',
      ),
      'why' => array(
        'tr' => 'Sayfanın Lynx tarzı düz metin görünümü.',
        'en' => 'The page rendered as a Lynx-style plain text document.',
        'de' => 'Die Seite als Lynx-artiges Klartextdokument.',
      ),
    ),
    'crawl.textView' => array(
      'label' => array(
        'tr' => 'Tarama görünümü',
        'en' => 'Crawl view',
        'de' => 'Crawl-Ansicht',
      ),
      'why' => array(
        'tr' => 'Bir tarayıcının sayfadan söküp aldığı metin ve yapı.',
        'en' => 'The text and structure a crawler extracts from the page.',
        'de' => 'Text und Struktur, die ein Crawler aus der Seite extrahiert.',
      ),
    ),
    'links.inventory' => array(
      'label' => array(
        'tr' => 'Link envanteri',
        'en' => 'Link inventory',
        'de' => 'Link-Inventar',
      ),
      'why' => array(
        'tr' => 'Sayfadaki iç ve dış linklerin dökümü.',
        'en' => 'Inventory of the internal and external links on the page.',
        'de' => 'Auflistung der internen und externen Links der Seite.',
      ),
    ),
    'links.hygiene' => array(
      'label' => array(
        'tr' => 'Link hijyeni',
        'en' => 'Link hygiene',
        'de' => 'Link-Hygiene',
      ),
      'why' => array(
        'tr' => 'Boş/javascript/onclick linkleri tarama ve UX sorunları.',
        'en' => 'Empty, javascript: and onclick links cause crawling and UX problems.',
        'de' => 'Leere, javascript: und onclick-Links verursachen Crawling- und Bedienprobleme.',
      ),
    ),
    'structured.jsonLd' => array(
      'label' => array(
        'tr' => 'JSON-LD blokları',
        'en' => 'JSON-LD blocks',
        'de' => 'JSON-LD-Blöcke',
      ),
      'why' => null,
    ),
    'structured.richResults' => array(
      'label' => array(
        'tr' => 'Zengin sonuç uygunluğu',
        'en' => 'Rich result eligibility',
        'de' => 'Eignung für Rich Results',
      ),
      'why' => array(
        'tr' => 'Hangi şemalar SERP\'te zengin sonuç verir?',
        'en' => 'Which schemas earn a rich result in the SERP?',
        'de' => 'Welche Schemata bringen ein Rich Result in den Suchergebnissen?',
      ),
    ),
    'structured.entityGraph' => array(
      'label' => array(
        'tr' => 'Varlık grafiği (entity)',
        'en' => 'Entity graph',
        'de' => 'Entitätsgraph',
      ),
      'why' => array(
        'tr' => 'AI ve Knowledge Graph için.',
        'en' => 'For AI answers and the Knowledge Graph.',
        'de' => 'Für KI-Antworten und den Knowledge Graph.',
      ),
    ),
    'structured.microdata' => array(
      'label' => array(
        'tr' => 'Microdata / RDFa',
        'en' => 'Microdata / RDFa',
        'de' => 'Microdata / RDFa',
      ),
      'why' => null,
    ),
    'structured.serpPreview' => array(
      'label' => array(
        'tr' => 'SERP zengin önizleme verisi',
        'en' => 'SERP rich preview data',
        'de' => 'Daten für die Rich-Vorschau',
      ),
      'why' => array(
        'tr' => 'Yıldız/breadcrumb/tarih/fiyat SERP\'te nasıl görünür?',
        'en' => 'How stars, breadcrumbs, dates and prices appear in the SERP.',
        'de' => 'Wie Sterne, Breadcrumbs, Daten und Preise in den Suchergebnissen erscheinen.',
      ),
    ),
    'i18n.htmlLang' => array(
      'label' => array(
        'tr' => 'html lang',
        'en' => 'html lang',
        'de' => 'html lang',
      ),
      'why' => null,
    ),
    'i18n.hreflang' => array(
      'label' => array(
        'tr' => 'hreflang',
        'en' => 'hreflang',
        'de' => 'hreflang',
      ),
      'why' => null,
    ),
    'social.openGraph' => array(
      'label' => array(
        'tr' => 'Open Graph',
        'en' => 'Open Graph',
        'de' => 'Open Graph',
      ),
      'why' => null,
    ),
    'social.twitterCard' => array(
      'label' => array(
        'tr' => 'Twitter Card',
        'en' => 'Twitter Card',
        'de' => 'Twitter Card',
      ),
      'why' => null,
    ),
    'ai.rawContentAvailability' => array(
      'label' => array(
        'tr' => 'Ham içerik erişimi',
        'en' => 'Raw content availability',
        'de' => 'Verfügbarkeit im Rohinhalt',
      ),
      'why' => array(
        'tr' => 'AI tarayıcıları JavaScript çalıştırmaz; içerik ham HTML\'de var mı?',
        'en' => 'AI crawlers don\'t run JavaScript. Is the content in the raw HTML?',
        'de' => 'KI-Crawler führen kein JavaScript aus. Steht der Inhalt im rohen HTML?',
      ),
    ),
    'ai.llmsTxt' => array(
      'label' => array(
        'tr' => 'llms.txt',
        'en' => 'llms.txt',
        'de' => 'llms.txt',
      ),
      'why' => null,
    ),
    'ai.answerability' => array(
      'label' => array(
        'tr' => 'Cevaplanabilirlik',
        'en' => 'Answerability',
        'de' => 'Beantwortbarkeit',
      ),
      'why' => array(
        'tr' => 'Öz-yeterli giriş + yapı AI alıntısını artırır.',
        'en' => 'A self-contained opening plus structure increases AI citation.',
        'de' => 'Ein in sich verständlicher Einstieg plus Struktur erhöht die Zitierung durch KI.',
      ),
    ),
    'ai.botAccess' => array(
      'label' => array(
        'tr' => 'AI tarayıcı erişimi',
        'en' => 'AI crawler access',
        'de' => 'Zugriff für KI-Crawler',
      ),
      'why' => array(
        'tr' => 'Sunucu, robots.txt izin verse bile AI tarayıcısına farklı yanıt verebilir; sayfa alınamıyorsa geri kalan her şey boşa gider.',
        'en' => 'Your server can answer an AI crawler differently even when robots.txt allows it; if the page cannot be fetched, nothing else matters.',
        'de' => 'Ihr Server kann einem KI-Crawler anders antworten, obwohl die robots.txt es erlaubt; wenn die Seite nicht abrufbar ist, hilft alles Übrige nichts.',
      ),
    ),
    'ai.rawCoverage' => array(
      'label' => array(
        'tr' => 'Ham HTML kapsaması',
        'en' => 'Raw HTML coverage',
        'de' => 'Abdeckung im rohen HTML',
      ),
      'why' => array(
        'tr' => 'Ölçülmüş gerçek: büyük AI tarayıcılarının hiçbiri JavaScript çalıştırmaz. Ham HTML\'de olmayan metin onlar için yoktur.',
        'en' => 'A measured fact: none of the major AI crawlers run JavaScript. Text that is missing from the raw HTML does not exist for them.',
        'de' => 'Eine gemessene Tatsache: keiner der großen KI-Crawler führt JavaScript aus. Text, der im rohen HTML fehlt, existiert für sie nicht.',
      ),
    ),
    'ai.crawlWaste' => array(
      'label' => array(
        'tr' => 'Tarama israfı',
        'en' => 'Crawl waste',
        'de' => 'Verschwendetes Crawl-Budget',
      ),
      'why' => array(
        'tr' => 'AI tarayıcıları bütçelerinin üçte birini ölü adreslere harcıyor; kırık adres, okunabilecek sayfanın yerini alır.',
        'en' => 'AI crawlers spend about a third of their budget on dead URLs, and each broken address takes the place of a page they could have read.',
        'de' => 'KI-Crawler verbrauchen rund ein Drittel ihres Budgets für tote Adressen, und jede kaputte Adresse verdrängt eine Seite, die sie hätten lesen können.',
      ),
    ),
    'ai.chunkLength' => array(
      'label' => array(
        'tr' => 'Bölüm uzunluğu',
        'en' => 'Section length',
        'de' => 'Abschnittslänge',
      ),
      'why' => array(
        'tr' => 'Yapay zekâ sayfayı bütün olarak değil parça parça okur; çok uzun bölümün ortası kayboluyor, çok kısa bölüm tek başına anlam taşımıyor.',
        'en' => 'AI reads a page in passages rather than as a whole; the middle of an overlong section gets lost, and a very short one carries no standalone meaning.',
        'de' => 'KI liest eine Seite in Passagen statt als Ganzes; die Mitte eines zu langen Abschnitts geht verloren, ein zu kurzer trägt für sich keine Aussage.',
      ),
    ),
    'ai.evidenceDensity' => array(
      'label' => array(
        'tr' => 'Kanıt yoğunluğu',
        'en' => 'Evidence density',
        'de' => 'Belegdichte',
      ),
      'why' => array(
        'tr' => 'Modeller alıntılarken tutamak arar: sayı, tanım, karşılaştırma, kaynak. Bunlar yoksa metin yeniden anlatılacak bir şey bırakmaz.',
        'en' => 'Models look for something to hold on to when they quote: numbers, definitions, comparisons, sources. Without them the text leaves nothing to retell.',
        'de' => 'Modelle suchen beim Zitieren nach Anhaltspunkten: Zahlen, Definitionen, Vergleiche, Quellen. Fehlen sie, bleibt nichts zum Wiedergeben.',
      ),
    ),
    'ai.answerFirst' => array(
      'label' => array(
        'tr' => 'Cevap önde',
        'en' => 'Answer first',
        'de' => 'Antwort zuerst',
      ),
      'why' => array(
        'tr' => 'Başlık soru soruyorsa cevabı ilk cümlede vermek gerekir; okur da model de girişi atlamaz, orada kalır.',
        'en' => 'When a heading asks a question, the answer belongs in the first sentence; neither the reader nor the model reads past a slow opening.',
        'de' => 'Stellt eine Überschrift eine Frage, gehört die Antwort in den ersten Satz; weder Leser noch Modell lesen über einen zähen Einstieg hinaus.',
      ),
    ),
    'ai.freshnessHonesty' => array(
      'label' => array(
        'tr' => 'Tazelik tutarlılığı',
        'en' => 'Freshness consistency',
        'de' => 'Konsistenz der Aktualität',
      ),
      'why' => array(
        'tr' => 'AI kaynakları güncelleme tarihine bakarak seçiyor. İçerik değişmeden tarih güncellemek kısa vadede işe yarar, yakalandığında güveni bitirir.',
        'en' => 'AI systems pick sources by update date. Bumping the date without touching the content works briefly and destroys trust once it is caught.',
        'de' => 'KI-Systeme wählen Quellen nach dem Aktualisierungsdatum. Das Datum ohne inhaltliche Änderung hochzusetzen wirkt kurz und zerstört Vertrauen, sobald es auffällt.',
      ),
    ),
    'sec.kumar' => array(
      'label' => array(
        'tr' => 'Kumar içerik izi',
        'en' => 'Gambling content trace',
        'de' => 'Glücksspiel-Spur',
      ),
      'why' => array(
        'tr' => 'İçeriğinizde kumar sitelerine özgü kelimeler ya da linkler var. Siteniz bu sektörde değilse bu bir enjeksiyon saldırısının izi olabilir ve Google ceza verene kadar sessiz ilerler.',
        'en' => 'Your content carries wording or links typical of gambling sites. If that is not your industry, this can be the trace of an injection attack, and it runs silently until Google penalizes.',
        'de' => 'Ihr Inhalt trägt Formulierungen oder Links, die für Glücksspielseiten typisch sind. Ist das nicht Ihre Branche, kann das die Spur eines Angriffs sein, der still läuft, bis Google straft.',
      ),
    ),
    'sec.eczane' => array(
      'label' => array(
        'tr' => 'İlaç spam izi',
        'en' => 'Pharma spam trace',
        'de' => 'Pharma-Spam-Spur',
      ),
      'why' => array(
        'tr' => 'İçeriğinizde reçetesiz ilaç satışına özgü kalıplar var. Bu, dünyanın en yaygın enjeksiyon türlerinden biridir.',
        'en' => 'Your content carries patterns typical of no-prescription drug sales, one of the most common injection types on the web.',
        'de' => 'Ihr Inhalt trägt Muster des rezeptfreien Medikamentenverkaufs, eine der häufigsten Angriffsarten im Netz.',
      ),
    ),
    'sec.replika' => array(
      'label' => array(
        'tr' => 'Replika ürün izi',
        'en' => 'Replica product trace',
        'de' => 'Replika-Produkt-Spur',
      ),
      'why' => array(
        'tr' => 'İçeriğinizde sahte marka ürün satışına özgü kalıplar var.',
        'en' => 'Your content carries patterns typical of counterfeit product sales.',
        'de' => 'Ihr Inhalt trägt Muster des Verkaufs gefälschter Markenware.',
      ),
    ),
    'sec.yetiskin' => array(
      'label' => array(
        'tr' => 'Yetişkin içerik izi',
        'en' => 'Adult content trace',
        'de' => 'Erwachseneninhalts-Spur',
      ),
      'why' => array(
        'tr' => 'İçeriğinizde yetişkin sitelerine özgü kelimeler var. Siteniz bu alanda değilse enjeksiyon izi olabilir.',
        'en' => 'Your content carries wording typical of adult sites. If that is not your field, it can be an injection trace.',
        'de' => 'Ihr Inhalt trägt Formulierungen von Erwachsenenseiten. Ist das nicht Ihr Feld, kann es eine Angriffs-Spur sein.',
      ),
    ),
    'sec.tuzak' => array(
      'label' => array(
        'tr' => 'Gizlenmiş kod',
        'en' => 'Obfuscated code',
        'de' => 'Verschleierter Code',
      ),
      'why' => array(
        'tr' => 'İçeriğinizde kendini gizleyen kod kalıpları var (paketlenmiş script, kodlanmış yazma). Meşru içerik kendini gizlemez.',
        'en' => 'Your content carries code patterns that hide themselves (packed scripts, encoded writes). Legitimate content does not hide.',
        'de' => 'Ihr Inhalt trägt Codemuster, die sich selbst verbergen (gepackte Skripte, kodierte Ausgaben). Legitimer Inhalt versteckt sich nicht.',
      ),
    ),
    'sec.gizli' => array(
      'label' => array(
        'tr' => 'Gizli link',
        'en' => 'Hidden link',
        'de' => 'Versteckter Link',
      ),
      'why' => array(
        'tr' => 'Görünmez yapılmış bir bölümün içinde dış link var: Google\'a gösterilen ama insana gösterilmeyen link, enjeksiyonun klasik el yazısıdır.',
        'en' => 'An element made invisible contains an outbound link: a link shown to Google but not to people is the classic signature of an injection.',
        'de' => 'Ein unsichtbar gemachtes Element enthält einen externen Link: ein Link für Google, aber nicht für Menschen, ist die klassische Handschrift eines Angriffs.',
      ),
    ),
  ),
  'category_weight' => array(
    'indexing' => 3,
    'technical' => 2,
    'content' => 2.5,
    'meta' => 2,
    'performance' => 2.5,
    'structured-data' => 1.5,
    'security' => 1.5,
    'links' => 1,
    'ai' => 1.5,
    'mobile' => 1.5,
    'i18n' => 0.75,
    'social' => 0.75,
    'media' => 1,
  ),
  'category_label' => array(
    'tr' => array(
      'indexing' => 'İndeksleme',
      'technical' => 'Teknik',
      'content' => 'İçerik',
      'meta' => 'Meta / Etiketler',
      'performance' => 'Performans',
      'structured-data' => 'Yapısal Veri',
      'security' => 'Güvenlik',
      'links' => 'Linkler',
      'ai' => 'AI-Hazırlık',
      'mobile' => 'Mobil',
      'i18n' => 'Uluslararası',
      'social' => 'Sosyal',
      'media' => 'Medya',
    ),
    'en' => array(
      'indexing' => 'Indexing',
      'technical' => 'Technical',
      'content' => 'Content',
      'meta' => 'Meta / Tags',
      'performance' => 'Performance',
      'structured-data' => 'Structured Data',
      'security' => 'Security',
      'links' => 'Links',
      'ai' => 'AI Readiness',
      'mobile' => 'Mobile',
      'i18n' => 'International',
      'social' => 'Social',
      'media' => 'Media',
    ),
    'de' => array(
      'indexing' => 'Indexierung',
      'technical' => 'Technik',
      'content' => 'Inhalt',
      'meta' => 'Meta / Tags',
      'performance' => 'Leistung',
      'structured-data' => 'Strukturierte Daten',
      'security' => 'Sicherheit',
      'links' => 'Links',
      'ai' => 'KI-Bereitschaft',
      'mobile' => 'Mobil',
      'i18n' => 'International',
      'social' => 'Soziale Netzwerke',
      'media' => 'Medien',
    ),
  ),
  'grade' => array(
    'tr' => array(
      'İyi' => 'İyi',
      'Orta' => 'Orta',
      'Zayıf' => 'Zayıf',
    ),
    'en' => array(
      'İyi' => 'Good',
      'Orta' => 'Average',
      'Zayıf' => 'Poor',
    ),
    'de' => array(
      'İyi' => 'Gut',
      'Orta' => 'Mittel',
      'Zayıf' => 'Schwach',
    ),
  ),
);
