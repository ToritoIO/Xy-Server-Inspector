# Xy Server Inspector

A WordPress plugin that shows how a site is hosted and served, from the admin, without server access: server, PHP, OPcache, caches, CDN, database and logs. It also runs live probes that show which server answers each request.

<img width="1380" height="867" alt="image" src="https://github.com/user-attachments/assets/ff8e3104-95bf-4ce6-bef2-e1dee100ba82" />


Requires WordPress 5.9 and PHP 7.4. License: GPL-2.0-or-later.

## Installation

Upload `server-inspector.zip` under **Plugins → Add New → Upload Plugin** and activate it. Or copy this folder to `wp-content/plugins/server-inspector/`; there is no build step.

The page is under **Tools → Xy Server Inspector** and needs the `manage_options` capability.

## What it shows

**Overview:** the number of problems and settings to check, the main facts, and the list of findings. Each finding links to its row and says what to do. Findings can be hidden per user and shown again; hidden findings are not counted.

**Report sections:**

| Section | Contents |
|---|---|
| Server | Host, container, CPU, memory, load, disk |
| Request path | CDN, proxies and load balancers, and the headers they add |
| Web server | Software, PHP handler, `.htaccess` blocks and which plugin wrote them |
| PHP | Version, main settings (with a note when a value differs from the server default), extensions |
| OPcache | Settings, memory, and whether key files run from an outdated cached copy |
| Caching | Cache plugins, drop-ins, cache folders, APCu, Redis, Memcached |
| WordPress | Constants, cron, theme, plugins |
| Sitemaps and indexing | Which plugin builds the sitemap (Yoast SEO, Rank Math, AIOSEO, SEOPress or core); for Yoast SEO, which taxonomies `wpseo_sitemap_exclude_taxonomy` excludes and which callbacks are hooked to it |
| Database | Host, round trip, size, autoloaded options |
| This request | Build time, database queries, peak memory, PHP files loaded |

**Live probes:**

- *Which server answers?* sends admin-ajax requests and groups them by server and PHP worker. For each server it shows the hash of the theme's `functions.php` and whether OPcache holds an outdated copy.
- *What do visitors get?* requests URLs without cookies and shows the status code, the server that answered, and the CDN cache status.
- *Clear OPcache* runs `opcache_reset()` on the server that answers, after a confirmation.

**Leftover cache files:** lists the folders that deleted cache plugins left in `wp-content` and deletes them after a confirmation. It knows the paths of W3 Total Cache, WP Super Cache, WP Rocket, WP Fastest Cache, Cache Enabler, LiteSpeed Cache, Autoptimize, Breeze, WP-Optimize, Hummingbird, FlyingPress and NitroPack. Files of a plugin that is still installed are not listed.

**Other views:** cache facts and options for the setup, the last 150 lines of the PHP and WordPress error logs (when readable), `.htaccess`, `phpinfo()`, and export as Markdown or JSON.

With several servers, every page load, probe request, OPcache reset and cleanup reaches one of them.

## Probe headers

Requests that carry `?srvi=<token>` get these response headers. The token is an HMAC of the site's auth salt. Requests without it get none.

| Header | Value |
|---|---|
| `X-Srvi-Node` | host, address, PHP worker ID, PHP handler, PHP version |
| `X-Srvi-Plugin` | plugin version and the first 8 characters of the MD5 of the main plugin file |
| `X-Srvi-Theme` | MD5 of the theme's `functions.php` and its OPcache state |
| `X-Srvi-Sitemap-Call` | on sitemap requests: which taxonomies the exclusion filters kept or excluded |

A response without `X-Srvi-Node` was not built by WordPress with this plugin: it came from a CDN or proxy cache, from the web server, or from a server without the plugin.

## Data and safety

- All actions check the `manage_options` capability and a nonce.
- The cleanup only deletes paths from its fixed list, inside `wp-content`, for plugins that are not installed. It does not follow symbolic links.
- Stored data: the hidden findings per user, in the user meta key `srvi_hidden_findings`. `uninstall.php` deletes it.
- The plugin makes no requests to outside services. It opens a TCP connection to Redis (`WP_REDIS_HOST`/`WP_REDIS_PORT`, default `127.0.0.1:6379`) and Memcached (`127.0.0.1:11211`) to check whether they answer.

## Files

```
server-inspector.php     checks, report, probe headers, AJAX handlers, menu
includes/admin-page.php  admin page markup
assets/admin.css         styles
assets/admin.js          views, search, probes, hide/show, cleanup, export
uninstall.php            removes the stored user meta
readme.txt               WordPress.org readme and changelog
```

Text domain: `server-inspector`. Prefix: `srvi_`. The version is set in the plugin header, `SRVI_VERSION`, and `Stable tag` in `readme.txt`.

## License

GPL-2.0-or-later, see [LICENSE](LICENSE). Author: [Martin Aberastegue](https://www.martinaberastegue.com).
