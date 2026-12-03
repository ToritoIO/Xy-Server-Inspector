=== Xy Server Inspector ===
Contributors: martinaberastegue
Tags: server, php, opcache, cache, diagnostics
Requires at least: 5.9
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.2.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

See what really runs your WordPress site: server, PHP, OPcache, caches, CDN, database and logs, plus live probes that show which server answers each request.

== Description ==

Xy Server Inspector is for the moments when a site behaves differently from what its settings say: a change that doesn't go live, a sitemap that returns 404 now and then, a cache plugin that is switched off but still seems to run. It needs no server access. Everything runs from the WordPress admin, under Tools → Xy Server Inspector.

**Findings first.** The page starts with a short overview and a list of what needs attention, each linked to its row. Hide a finding once you have dealt with it; it moves to a Hidden list where you can show it again.

**Report**

* Server: host, container, CPU, memory, load, disk.
* Request path: CDN, proxies and load balancers in front of PHP, and the headers they add.
* Web server and PHP: handler, settings that were changed at runtime, extensions.
* OPcache: settings, memory, and whether key files run from an outdated copy.
* Caching: cache plugins, drop-ins, cache files left behind, APCu, Redis and Memcached.
* WordPress: constants, scheduled tasks, theme, plugins.
* Sitemaps and indexing: which plugin builds the sitemap, and for Yoast SEO, which filters decide what is left out.
* Database: location, round trip, size, autoloaded options.
* Error logs: the last lines of the PHP and WordPress logs, when PHP can read them.

**Live probes**

* *Which server answers?* sends a series of requests and shows which server and PHP worker answered each one, with the theme's functions.php as that server sees it. Use it to find servers that are out of sync.
* *What do visitors get?* requests your URLs without cookies, like a visitor or a crawler, and shows the status, the answering server and the CDN cache status. Responses that don't come from WordPress stand out.
* *Clear OPcache* makes PHP read files from disk again on the server that answers.

**Leftover cache files.** Cache plugins leave their cache folders and settings in wp-content when they are deleted. Xy Server Inspector lists them and deletes them after you confirm, only for plugins that are no longer installed.

**Choosing a cache.** A short list of facts about your setup (web server, CDN, number of servers, Redis or APCu) and which kinds of cache fit it.

Export the report as Markdown for a ticket, or as JSON.

**Privacy and safety.** The page and its actions are only for administrators (manage_options). The probe headers are only added to requests that carry a secret token derived from your site's salts; normal visitors never see them. The plugin stores only which findings each administrator hid, in their user settings; deleting the plugin removes that too.

== Installation ==

1. Upload the `server-inspector` folder to `/wp-content/plugins/`, or upload the zip under Plugins → Add New → Upload Plugin.
2. Activate it.
3. Open Tools → Xy Server Inspector.

Deactivate it when you are done. It does nothing until you open its page.

== Frequently Asked Questions ==

= Why does reloading show a different hostname? =

The site runs on more than one server or container. Run "Which server answers?" to see all of them.

= What does "OPcache never checks files" mean? =

`opcache.validate_timestamps` is off. PHP keeps running the compiled copy of each file until OPcache is cleared, even if the file changed on disk. WordPress updates and the built-in editors clear the files they write. Files changed any other way need "Clear OPcache" on every server.

= A probe response has no WordPress header. =

That response didn't come from WordPress with this plugin: a CDN or proxy cache, the web server (a static file or a rewrite rule from an old cache plugin), or a server where this plugin isn't installed.

== Changelog ==

= 1.2.3 =
* OPcache view: Clear OPcache button below the table (it was only under Live probes).
* opcache.validate_timestamps: says when the value is set at run time (ini_set in wp-config.php) and which files that leaves unchecked.
* Outdated file rows show the date of the cached copy; a cached copy without a timestamp is no longer called outdated.

= 1.2.2 =
* Hidden findings are greyed out.

= 1.2.1 =
* Logo on the same line as the plugin name; server details below.

= 1.2.0 =
* Renamed to Xy Server Inspector, with a logo.
* Hide findings you have dealt with or accept, and show them again. Hidden findings don't count in the summary or the sidebar. Stored per user.
* Rows to check are marked with an amber info icon. Rounder buttons.

= 1.1.0 =
* New: delete the files that removed cache plugins leave in wp-content (Caching, Leftover cache files), with a list and a confirmation first.
* New page layout: one section at a time, panels, coloured status, search across all sections.
* Findings say what to do. Probe results appear in the summary.
* .htaccess, logs and long values are shown as code blocks.

= 1.0.0 =
* First release.
