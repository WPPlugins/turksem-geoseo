=== Turksem GEO SEO – AI Bot Tracker, llms.txt & GEO Audit ===
Contributors: tatilpanosu
Tags: ai bots, gptbot, ai crawler, llms-txt, robots-txt
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Track the AI bots crawling your site: GPTBot, ClaudeBot, PerplexityBot and more. Audit your SEO, control AI crawler access, and prove what changed.

== Description ==

GEO SEO is an AI bot tracker and SEO audit plugin. It logs every visit from GPTBot, ClaudeBot, PerplexityBot, Googlebot and the rest of a 39-agent vendor-documented registry on your own server, and it recognizes 1,500 crawlers in total, from SEO tools to uptime monitors. It measures what each crawler could actually read, tells you when an AI crawler loses access, gives you allow and block controls, and shows whether your fixes changed anything. Honest by design.

GEO SEO deals in **evidence**, not predictions or scores. Every number comes from your own server: what the crawler asked for, what your server actually returned, what it could actually read, and who actually arrived.

It closes the loop: **measure** how search and AI crawlers really use your site, **audit** your content and setup, **fix** what matters, and **prove** the effect with before/after data.

= Measure =

* AI bot activity log built on a registry of **39 agents, every one of them documented by its own vendor**, with the source link shown next to each. We do not pad the list with user agents that do not exist, and the two permission tokens that never crawl (Google-Extended, Applebot-Extended) are labeled as exactly that.
* **1,500 known crawlers.** Beyond the AI agents, the Crawlers page recognizes SEO tools, search engines, uptime monitors, feed readers and scripts, and shows which of them visited in the last 30 days. Those visits are kept as one row per crawler per day, so a busy SEO tool cannot bloat your database.
* **Watch your own bot.** Add any crawler by name, for example your own company's, and the plugin records its visits from that moment on and tests whether it can read your site. Raw user agents are never stored, so it cannot report visits from before you added the name, and the screen says so.
* **Fake bot detection.** Any script can call itself GPTBot. The plugin checks where each AI and search bot visit came from, using the method the bot's owner publishes (reverse DNS or an address list), and marks it verified, fake or can't tell. Fakes are kept out of every other number. When the answer is uncertain, for example behind a CDN, it says so instead of guessing.
* Access diagnosis: we fetch your own page as GPTBot, ClaudeBot, PerplexityBot and Googlebot and compare the answers. If a security plugin or a server rule quietly returns 403 or 429 to a crawler, your bot dashboard stays empty and nothing in robots.txt explains why. This test finds it.
* Raw HTML visibility: none of the major AI crawlers run JavaScript. We look for your posts' own sentences in the raw HTML and report what percentage survives, page by page.
* Crawl waste: how many of an agent's requests hit dead URLs. Measurements put AI crawlers around a third, against roughly a tenth for Googlebot.
* Time to first crawl after publishing, agents that used to visit and went quiet, and published pages no AI agent has ever fetched.
* Visitors arriving from AI services, caught both by referrer and by the address tag, because AI apps routinely strip the referrer.
* Privacy first: **no IP addresses are ever stored.** Only the agent name, category, page, HTTP status, the verification result, and a one-way hash of the user agent.

= Audit =

* Site report card built from 90+ checks: titles, meta descriptions, duplicate H1s, missing image alt text, stale content, orphan pages, robots.txt hygiene, llms.txt quality, structured data inventory.
* Every finding comes with a plain-language "why it matters" and a concrete "how do I fix this", written for a site owner rather than a developer.
* Runs entirely from your WordPress database plus two loopback requests. No cloud crawler, no quota, no account.

= Fix =

* AI access matrix: allow or block each agent, written safely into a managed `# BEGIN GEOSEO` block via the robots.txt filter. If a physical robots.txt file exists, GEO SEO steps aside and tells you. The matrix also gets two widely misunderstood details right: Google-Extended and Applebot-Extended are permission tokens that never fetch anything and will never appear in your logs, and user-triggered fetchers such as ChatGPT-User and Perplexity-User state in their own vendor documentation that they may ignore robots.txt, so blocking them there may not stop them.
* llms.txt generator with a built-in grader, and an honest note (see FAQ).
* IndexNow: ping search engines automatically when you publish or update content.
* Complementary schema: if no other SEO plugin outputs structured data, GEO SEO emits clean Organization, WebSite, and Article JSON-LD. If Yoast, Rank Math, AIOSEO, SEOPress, The SEO Framework, Slim SEO, SureRank, SmartCrawl, or Squirrly is active, GEO SEO's schema switches itself off: no duplicate markup, no meta box wars.

= Content Intelligence: your AI, your account =

* On WordPress 7.0 and later, use the AI provider your site already has under Settings > Connectors: no key in this plugin, and WordPress picks the model. On any version you can connect OpenAI, Anthropic, Google Gemini or an OpenAI-compatible endpoint, including a local model, with your own key.
* The list of models comes from your provider, so you choose from what it offers today. If a model is about to shut down and the provider announces the date, Settings shows it. If a model is already gone, the plugin says so and tells you where to pick another.
* Have your posts reviewed through an E-E-A-T lens: signs of first-hand experience, depth of expertise, author identity, sourcing, freshness, answer clarity, originality, trust signals. Each finding comes with a concrete fix you can apply the same day.
* Why your own account: this kind of review typically costs a few dollars a month, your content goes only to the provider you picked, and we are entirely out of the loop. There is no middleman account, no markup, and no subscription.
* Cost discipline built in: reviews run one post at a time on your click (never in bulk, never in the background), results are cached until the post changes, and a monthly cap that you control protects your bill.
* Honest framing, stated in the UI: these reviews are interpretation, not measurement. Two runs on the same post can differ. Our measured numbers stay on the evidence pages; the AI's judgment stays on this one.

= Keep watching =

* Daily access watch: once a day the plugin repeats the access test. If an AI crawler that could read your site starts getting blocked, it tests once more to confirm, then shows a warning on every GEO SEO screen and, if you switched it on, sends you one email. When access comes back, the warning clears itself.
* Weekly summary email, if you want it: AI crawler visits, visitors from AI answers and your GEO score.
* Both emails go to your site's admin address through WordPress's own mail function and link only to your own dashboard. On sites upgrading from 1.0 both stay off until you switch them on.

= Prove =

* Change log: every fix you apply (robots rules, llms.txt publish, IndexNow on) is annotated with a timestamp.
* Audit history keeps your last 12 report cards, so you can see whether bot activity and scores moved after each change.

= Honest by design =

* **We tell you what we cannot measure.** Whether an AI names you in an answer, which questions people actually ask, how visible your competitors are: none of that is measurable from inside a WordPress install, and the same question returns different answers through the day. We will not invent a number for it.
* **llms.txt does not move your score.** You can publish one in a click, and the plugin tells you plainly that in a study of 137,000 domains, 97% of published files were never requested, that the biggest requester of those files is SEO audit tools rather than AI systems, and that Google states it does not use them.
* **Structured data is offered as a correctness check, not an AI ranking lever.** The best causal study on the question found no citation lift, and Google says no special markup is required.
* **Content structure findings are labeled as what they are:** observational evidence, not proven causation, and unhelpful for pages that already rank at the top.
* GEO SEO coexists with your current SEO plugin instead of demanding a migration.

= Credits =

* Crawler list: [crawler-user-agents](https://github.com/monperrus/crawler-user-agents) by Martin Monperrus and contributors, MIT license. The license notice ships with the plugin.
* Fonts: Poppins (The Poppins Project Authors) and Manrope (The Manrope Project Authors), both under the SIL Open Font License 1.1. They are bundled with the plugin, so the admin screens make no font requests.

== External services ==

GEO SEO makes **no** external requests by default. Four optional features involve outside services, and nothing is sent to them until you act:

1. **IndexNow** (setting: IndexNow ping). When you publish or update a post, the plugin sends the post URL, your site host, and your IndexNow key to `api.indexnow.org` so participating search engines can fetch the change faster. No personal data is included. Service by Microsoft; see the [IndexNow terms](https://www.indexnow.org/terms) and [Microsoft privacy statement](https://privacy.microsoft.com/privacystatement).
2. **Content Intelligence** (setting: AI connection). When you click "Review this post", the plugin sends that post's text, headings, title, author name, dates and number of outbound links to the AI provider you connected, and shows you the provider's E-E-A-T style review. Nothing is sent while no provider is connected, and there are no scheduled or background submissions. The cost stays on your own account. There are two ways to connect:
   * **WordPress AI** (WordPress 7.0 and later). The review goes through the WordPress AI Client to a provider you set up under Settings > Connectors. WordPress and that provider's plugin hold the key, choose the model and make the request; this plugin stores no key. The terms and privacy policy of that provider apply.
   * **A direct connection** to OpenAI (`api.openai.com`), Anthropic (`api.anthropic.com`), Google Gemini (`generativelanguage.googleapis.com`) or an OpenAI-compatible endpoint whose address you enter, including a model running on your own machine. Your key is stored only on your server. The plugin also asks the same provider for its list of models: when you connect it, when you refresh the list, and when a review fails because the model is gone. That request carries your key and no content.

   Depending on your choice, see the [OpenAI terms of use](https://openai.com/policies/terms-of-use) and [privacy policy](https://openai.com/policies/privacy-policy), the [Anthropic commercial terms](https://www.anthropic.com/legal/commercial-terms) and [privacy policy](https://www.anthropic.com/legal/privacy), or the [Gemini API terms](https://ai.google.dev/gemini-api/terms) and [Google privacy policy](https://policies.google.com/privacy).
3. **Bot address lists** (setting: Download bot address lists every day). Some companies identify their bots only through a published list of IP addresses. The plugin ships with a copy of those lists. If you turn this setting on, your server downloads fresh copies once a day so the plugin can also tell when one of these bots is faked. Each download is a plain request for a public file. It carries the plugin's name and version, but not your site's address, your visitors' IP addresses or any other data about them. As with any request, the company sees your server's IP address. Turning the setting off stops the downloads and deletes the lists. The files come from:
   * OpenAI (`openai.com`): [terms](https://openai.com/policies/terms-of-use), [privacy](https://openai.com/policies/privacy-policy)
   * Anthropic (`claude.com`): [terms](https://www.anthropic.com/legal/consumer-terms), [privacy](https://www.anthropic.com/legal/privacy)
   * Perplexity (`www.perplexity.ai`): [terms](https://www.perplexity.ai/hub/legal/terms-of-service), [privacy](https://www.perplexity.ai/hub/legal/privacy-policy)
   * Amazon (`amzndevresources.com`): [terms](https://www.amazon.com/gp/help/customer/display.html?nodeId=508088), [privacy](https://www.amazon.com/privacy)
   * DuckDuckGo (`duckduckgo.com`): [terms](https://duckduckgo.com/terms), [privacy](https://duckduckgo.com/privacy)
   * Mistral AI (`mistral.ai`): [terms](https://legal.mistral.ai/terms), [privacy](https://legal.mistral.ai/terms/privacy-policy)
4. **Turk SEM panel** (plain link). The settings page contains a link to [turksem.com](https://www.turksem.com/en), the monitoring panel run by the plugin author. The link only opens the site in a new tab: the plugin sends nothing to turksem.com, and no account is required to use this plugin. If you choose to create an account there, see the [Turk SEM privacy policy](https://www.turksem.com/en/privacy-policy).

The AI bot log and the audit run locally. To verify bots that support it, such as Googlebot and Bingbot, your server looks up the visiting address through its own DNS resolver, the same one it uses for everything else. That happens after the page has been sent, and the address is not stored. The audit's checks for robots.txt, llms.txt, schema, crawler access and raw HTML visibility all use loopback requests to **your own site only**, sent from your own server.

One honest limit of that design, also stated in the plugin: whether that request passes through a CDN or firewall service in front of your site depends on how your domain resolves from your own server. When the answer comes back through a service it recognizes (Cloudflare, Sucuri, Imperva, Akamai, Fastly or Bunny CDN) and that service stops the test request, the plugin says so and does not count it as proof: those services recognize genuine crawlers by their network, and the test request comes from your server instead.

== Installation ==

1. Install it from Plugins → Add New, or upload the ZIP via Plugins → Add New → Upload. To copy it by hand, the folder is `turksem-geoseo` inside `/wp-content/plugins/`.
2. Activate it. Setup opens automatically.
3. Run the first check (usually under a minute), read your results, and choose what keeps running in the background. A short tour then shows you around; you can reopen it from the dashboard at any time.

== Frequently Asked Questions ==

= Who makes GEO SEO? =

[Turk SEM](https://www.turksem.com/en), an SEO agency that has been working on websites since 1999. We built this plugin for our own client work first, and every check in it started as a question we kept running into on real sites: why is the bot log empty, why does the crawler see a different page than the visitor, why did a fix change nothing. The full plugin page, including the bot identity note written for server administrators who find our user agent in their logs, is [here](https://www.turksem.com/en/geoseo).

= What is Generative Engine Optimization (GEO)? =

Generative Engine Optimization is the work of getting your content read, understood, and used by AI systems such as ChatGPT, Claude, Perplexity, and Google's AI features. It has nothing to do with local or geographic SEO. GEO SEO covers the part of GEO you can measure from your own server: which AI crawlers come, what they can read, and what changed after each fix.

= Does GEO SEO replace Yoast SEO or Rank Math? =

No, and it does not try to. GEO SEO runs next to them: it reads their meta descriptions for its audit and disables its own schema output when they are active. Use GEO SEO for what they do not do: AI bot measurement, AI access control, and proof of change.

= Can I block ChatGPT, Claude, or Perplexity from crawling my site? =

Yes. The AI access matrix writes allow and block rules into a managed block of your robots.txt, one agent at a time. It also tells you when a block cannot work: user-triggered fetchers such as ChatGPT-User say in their own vendor documentation that they may ignore robots.txt, and GEO SEO will not pretend otherwise.

= Does GEO SEO create an llms.txt file? =

Yes, in one click, with a grader that scores the result. It also tells you plainly what llms.txt is unlikely to do for you today; the numbers are in the Honest by design section above.

= Does it slow my site down? =

Each front-end page view runs one early check on `template_redirect`. For a regular visitor that is a single precompiled pattern match, measured at about 10 microseconds. A database write happens only when a known crawler matches: one row for an AI agent, one daily counter update for any other crawler. On very busy sites you can sample (log 1 in 5 or 1 in 10 requests). Checking whether a bot is real does not hold up the page: the address list is compared in memory, and a DNS lookup, when one is needed, runs after the page has been sent and is remembered for the rest of the day. The audit runs in the admin, in batches.

= Where is my visitors' personal data stored? =

It is not. The AI bot log stores the bot name, page URL, timestamp, the verification result, and a short one-way hash of the user agent string. For other crawlers, only the crawler's name, its category, the day and the visit counts are kept. IP addresses are never written to the database. To avoid repeating a DNS lookup, the plugin keeps a short scrambled code for up to a day. Hundreds of addresses share each code, so it cannot be turned back into one.

= How does it know a bot is fake? =

It uses the method each bot's owner publishes. For Googlebot, Bingbot, Applebot, CCBot, YouBot and YandexBot that is a reverse DNS lookup confirmed by a forward lookup. OpenAI, Anthropic, Perplexity, Amazon, DuckDuckGo and Mistral publish address lists instead. A copy of those lists ships with the plugin, so real visits are recognized right away. Calling a visit fake needs a current list, which is why there is a setting that downloads them daily. It is off by default.

= Why do some visits say "Can't tell"? =

Because we would rather say that than accuse a real bot. It happens when the owner publishes no way to check (Meta and ByteDance, for example), when the address is not on the list that came with the plugin, when the DNS lookup gets no answer, and when your site sits behind a CDN or proxy, since the plugin then sees that service's address instead of the visitor's.

= Which crawlers does it recognize? =

Two lists. The first holds 39 AI agents, each documented by its own vendor and linked to that documentation: 37 crawlers plus the two permission tokens Google-Extended and Applebot-Extended, which never fetch anything. The second adds 1,463 crawlers from the open crawler-user-agents list (see Credits), covering SEO tools, search engines, monitors, feed readers and scripts. Entries that duplicate a documented AI agent are left out, so no visit is counted twice. Your own watch list comes on top.

= What language is the interface in? =

English, in this version. The admin copy ships from a reviewed, built-in table rather than translate.wordpress.org, because every audit sentence is written and checked alongside the check that produces it. More languages are planned; community translations may be adopted in a later version.

= My robots.txt or llms.txt did not change =

If a physical `robots.txt` or `llms.txt` file exists on your server, GEO SEO refuses to fight it and shows a warning instead. Delete or rename the physical file to let WordPress (and GEO SEO) serve it dynamically.

= Some bot visits seem to be missing =

If a full-page cache (a CDN or a caching plugin) serves the request, WordPress never runs and the visit cannot be logged. The dashboard states this openly. Counts are a reliable floor, not an exact total.

= How do I send feedback or report a problem? =

For bugs, use the support forum here on WordPress.org, so the answer helps the next person too. For everything else, there is a two-minute, six-question [feedback form](https://docs.google.com/forms/d/e/1FAIpQLSfbtWB1EzAAHEzlu8tkb4-DP5yoEfQcKwXKY1RiXEdlfs60GQ/viewform). We read every answer, and it shapes the next version.

== Screenshots ==

1. Dashboard: GEO score, AI access for ChatGPT, Claude, Perplexity and Google, the next fixes and 30 days of AI crawler visits.
2. AI Visibility: access diagnosis, raw HTML coverage, crawl waste, time to first crawl.
3. Crawlers: 1,500 known crawlers, your own watch list and an access test.
4. Audit: category scores and findings, each with its reason and a concrete fix.
5. AI access matrix, with every agent linked to its vendor's own documentation.
6. llms.txt editor with self-grading and the honesty note.
7. Setup: one check, then your results.

== Changelog ==

= 1.2.0 =
* New: fake bot detection. Visits from AI and search bots are marked verified, fake or can't tell, using the method each bot's owner publishes. See the results on the Crawlers and AI Visibility pages.
* New: optional daily download of the address lists that OpenAI, Anthropic, Perplexity, Amazon, DuckDuckGo and Mistral publish, so fakes of their bots are caught too. Off by default.
* New: WordPress AI. On WordPress 7.0 and later, content reviews can use the AI provider your site has under Settings > Connectors. You enter no key in the plugin, and WordPress picks the model.
* New: with a direct connection, you choose the model from a list that comes from your provider. When that list includes a shutdown date, it shows next to the model.
* Improved: visits known to be fake no longer count in the dashboard, the crawl waste rate, the milestones or the weekly email.
* Improved: when a review fails because the model is gone, the screen says so and tells you what to do next. Before, it showed only the provider's error.
* Fixed: the review screen claimed a post had not changed even after you edited it. It now tells you when a review is out of date.
* Fixed: the Connected badge no longer shows up when your provider rejects the key.

= 1.1.1 =
* New: visits to your llms.txt now appear in the log, so you can see which bots read the file.
* New: visitors from Grok, DeepSeek, Mistral, Meta AI, You.com and Phind are counted. Each AI service now has one name in the log.
* Improved: schema output also switches off beside The SEO Framework, Slim SEO, SureRank, SmartCrawl and Squirrly.
* Improved: the plugin no longer runs extra database queries for its settings on every page view.
* Improved: when a save or a check fails, the screen says so and the button works again.
* Improved: IndexNow stays quiet while your site asks search engines not to index it, and for password-protected posts.
* Fixed: content reviews failed with the default OpenAI model after OpenAI retired it in December 2026. All default models are current again, and answers from models that think first are read correctly.
* Fixed: page addresses in non-Latin scripts (Japanese, Arabic, Cyrillic and others) were logged as "//", and links to them broke when llms.txt was saved.
* Fixed: orphan pages. Links in block theme menus now count, and the total no longer stops at 20.
* Fixed: titles with characters such as & or curly quotes showed HTML codes in the llms.txt draft and in structured data.
* Fixed: the audit's own requests were logged as visits from a WordPress crawler.
* Security: your AI key is removed when you switch provider or endpoint without entering a new one, and whenever the plugin is deleted.

= 1.1.0 =
* New: Crawlers page. Recognizes 1,500 crawlers (the 37 vendor-documented AI crawlers plus 1,463 from the open crawler-user-agents list), shows which visited in the last 30 days, and lets you search them all.
* New: watch list. Add your own bot by name, see whether it comes, and test whether it can read your site.
* New: daily access watch with a confirmation test, an on-screen warning and an optional email when an AI crawler loses access. Optional weekly summary email.
* New: setup in three short stops (check, results, what keeps running) and a five-step feature tour. Sites upgrading from 1.0 see a three-step "what's new" instead.
* New: dashboard with 7-day comparisons, your progress milestones and the fixes worth making next.
* Improved: the access diagnosis recognizes CDN and firewall services (Cloudflare, Sucuri, Imperva, Akamai, Fastly, Bunny CDN). If one of them stops the test request, the plugin says so instead of lowering your score, and a test that could not run is reported as untestable rather than as a block.
* Improved: redesigned admin screens with bundled fonts (no outside requests), checked for overflow at widths from 320 to 1440 pixels. Tables turn into cards on phones.
* Fixed: in 1.0 the plugin's own test requests were logged as AI bot visits, which could also mark a false "first AI crawler visit". They are no longer logged, and the update removes the old rows.
* Fixed: in 1.0, saving Settings could switch the uninstall policy to "Delete all data when the plugin is deleted". The update sets it back to keeping your data. If you had chosen delete on purpose, please choose it again in Settings.
* Fixed: counts read correctly in the singular ("1 visit", not "1 visits").

= 1.0.0 =
* First release: AI bot logging across a 39-agent vendor-documented registry, crawler access diagnosis, raw HTML visibility measurement, crawl waste, time to first crawl, silent-agent detection, AI referral tracking with address-tag fallback, site audit with 90+ checks, AI access matrix, llms.txt generator and grader, IndexNow, complementary schema, change annotations, audit history, setup wizard.

== Upgrade Notice ==

= 1.2.0 =
Shows which AI and search bot visits are real and which are fake; earlier visits are not checked. Content reviews can use the AI provider your WordPress 7.0+ site already has. Your AI connection, key and settings stay.

= 1.1.1 =
Content reviews work again: OpenAI retired the old default model in December 2026. Also fixes non-Latin page addresses in the log and in llms.txt, and the orphan page count.

= 1.1.0 =
Recognizes 1,500 crawlers, adds a watch list for your own bot and daily access alerts. Fixes two 1.0 issues: self-test requests counted as bot visits, and Settings switching the uninstall policy to delete.

= 1.0.0 =
First release.
