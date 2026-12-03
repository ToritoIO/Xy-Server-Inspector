<?php
/**
 * Plugin Name:       Xy Server Inspector
 * Plugin URI:        https://www.martinaberastegue.com
 * Description:       Shows what runs your WordPress site: server, PHP, OPcache, caches, CDN and proxies, database and logs. Live probes show which server answers each request and what visitors and crawlers get. Tools → Xy Server Inspector.
 * Version:           1.2.3
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author:            Martin Aberastegue
 * Author URI:        https://www.martinaberastegue.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       server-inspector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SRVI_VERSION', '1.2.3' );
define( 'SRVI_FILE', __FILE__ );
define( 'SRVI_SLUG', 'server-inspector' );

/* =========================================================================
 * Helpers
 * ====================================================================== */

/** Calls a PHP function only if it exists and is not disabled; never throws. */
function srvi_call( $fn, ...$args ) {
	if ( ! function_exists( $fn ) ) {
		return null;
	}
	try {
		return @call_user_func_array( $fn, $args ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	} catch ( \Throwable $e ) {
		return null;
	}
}

function srvi_bytes( $b ) {
	if ( ! is_numeric( $b ) ) {
		return (string) $b;
	}
	$b     = (float) $b;
	$units = array( 'B', 'KB', 'MB', 'GB', 'TB' );
	$i     = 0;
	while ( $b >= 1024 && $i < 4 ) {
		$b /= 1024;
		$i++;
	}
	return number_format_i18n( $b, $i ? 1 : 0 ) . ' ' . $units[ $i ];
}

function srvi_yes( $v ) {
	return $v ? __( 'yes', 'server-inspector' ) : __( 'no', 'server-inspector' );
}

function srvi_const( $name ) {
	if ( ! defined( $name ) ) {
		return __( 'not defined', 'server-inspector' );
	}
	$v = constant( $name );
	if ( is_bool( $v ) ) {
		return $v ? 'true' : 'false';
	}
	return (string) $v;
}

function srvi_date( $ts ) {
	return $ts ? gmdate( 'Y-m-d H:i', (int) $ts ) . ' UTC' : '–';
}

function srvi_read( $file ) {
	if ( ! @is_readable( $file ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return null;
	}
	$c = @file_get_contents( $file ); // phpcs:ignore
	return false === $c ? null : $c;
}

function srvi_server( $key ) {
	return isset( $_SERVER[ $key ] ) && is_string( $_SERVER[ $key ] ) ? $_SERVER[ $key ] : ''; // phpcs:ignore
}

/**
 * One report row.
 *
 * @param string       $label Row label.
 * @param string|array $value Value, or a list of values.
 * @param string       $flag  '' | 'check' | 'problem'.
 * @param string       $note  Short explanation shown under the value.
 */
function srvi_row( $label, $value, $flag = '', $note = '' ) {
	return array(
		'label' => $label,
		'value' => $value,
		'flag'  => $flag,
		'note'  => $note,
	);
}

function srvi_web_server_type() {
	$soft = strtolower( srvi_server( 'SERVER_SOFTWARE' ) );
	if ( false !== strpos( $soft, 'litespeed' ) ) {
		return 'LiteSpeed';
	}
	if ( false !== strpos( $soft, 'nginx' ) ) {
		return 'nginx';
	}
	if ( false !== strpos( $soft, 'apache' ) ) {
		return 'Apache';
	}
	if ( false !== strpos( $soft, 'caddy' ) ) {
		return 'Caddy';
	}
	if ( false !== strpos( $soft, 'iis' ) ) {
		return 'IIS';
	}
	return __( 'unknown', 'server-inspector' );
}

function srvi_cdn() {
	if ( srvi_server( 'HTTP_CF_RAY' ) ) {
		return 'Cloudflare';
	}
	if ( srvi_server( 'HTTP_X_AMZ_CF_ID' ) || srvi_server( 'HTTP_CLOUDFRONT_VIEWER_COUNTRY' ) ) {
		return 'Amazon CloudFront';
	}
	if ( srvi_server( 'HTTP_FASTLY_CLIENT_IP' ) || srvi_server( 'HTTP_FASTLY_SSL' ) ) {
		return 'Fastly';
	}
	if ( srvi_server( 'HTTP_X_SUCURI_CLIENTIP' ) ) {
		return 'Sucuri';
	}
	if ( srvi_server( 'HTTP_AKAMAI_ORIGIN_HOP' ) || srvi_server( 'HTTP_TRUE_CLIENT_IP' ) ) {
		return 'Akamai';
	}
	if ( srvi_server( 'HTTP_X_BUNNY_REQUEST_ID' ) || srvi_server( 'HTTP_CDN_REQUESTID' ) ) {
		return 'Bunny CDN';
	}
	return '';
}

/* =========================================================================
 * Node identity and probe headers
 * ====================================================================== */

function srvi_token() {
	return substr( hash_hmac( 'sha256', 'server-inspector-probe', wp_salt( 'auth' ) ), 0, 20 );
}

function srvi_node() {
	return array(
		'host' => (string) srvi_call( 'gethostname' ),
		'addr' => srvi_server( 'SERVER_ADDR' ),
		'pid'  => (int) srvi_call( 'getmypid' ),
		'sapi' => PHP_SAPI,
		'php'  => PHP_VERSION,
	);
}

function srvi_plugin_hash() {
	return substr( (string) md5_file( SRVI_FILE ), 0, 8 );
}

function srvi_opcache_scripts() {
	static $scripts = null;
	if ( null !== $scripts ) {
		return $scripts;
	}
	$scripts = false;
	$st      = srvi_call( 'opcache_get_status', true );
	if ( is_array( $st ) && isset( $st['scripts'] ) && is_array( $st['scripts'] ) ) {
		$scripts = $st['scripts'];
	}
	return $scripts;
}

/** Compares a file on disk with the copy OPcache holds in memory. */
function srvi_opcache_file_state( $file ) {
	if ( ! function_exists( 'opcache_get_status' ) ) {
		return array( 'state' => 'opcache-not-loaded' );
	}
	$real    = realpath( $file );
	$real    = $real ? $real : $file;
	$scripts = srvi_opcache_scripts();
	if ( false === $scripts ) {
		return array( 'state' => 'status-unavailable' );
	}
	clearstatcache( true, $real );
	$mtime = @filemtime( $real ); // phpcs:ignore
	if ( ! isset( $scripts[ $real ] ) ) {
		return array(
			'state'      => 'not-cached',
			'file_mtime' => $mtime,
		);
	}
	$s      = $scripts[ $real ];
	$cached = isset( $s['timestamp'] ) ? (int) $s['timestamp'] : null;
	if ( null === $cached || 0 === $cached ) {
		$state = 'cached-no-timestamp';
	} elseif ( $mtime && $cached !== (int) $mtime ) {
		$state = 'STALE';
	} else {
		$state = 'fresh';
	}
	return array(
		'state'        => $state,
		'file_mtime'   => $mtime,
		'cached_mtime' => $cached,
		'hits'         => isset( $s['hits'] ) ? (int) $s['hits'] : null,
	);
}

/** Fingerprint of the active theme's functions.php as this server sees it. */
function srvi_theme_fingerprint() {
	$file = get_stylesheet_directory() . '/functions.php';
	clearstatcache( true, $file );
	$out = array(
		'file'    => str_replace( ABSPATH, '', $file ),
		'exists'  => file_exists( $file ),
		'md5'     => null,
		'mtime'   => null,
		'opcache' => srvi_opcache_file_state( $file ),
	);
	if ( $out['exists'] ) {
		$out['md5']   = substr( (string) md5_file( $file ), 0, 8 );
		$out['mtime'] = filemtime( $file );
	}
	return $out;
}

/** Lists the callbacks on a hook as "priority file:line" or "priority Class::method". */
function srvi_hook_callbacks( $hook ) {
	global $wp_filter;
	$out = array();
	if ( empty( $wp_filter[ $hook ] ) || ! is_object( $wp_filter[ $hook ] ) ) {
		return $out;
	}
	foreach ( $wp_filter[ $hook ]->callbacks as $prio => $cbs ) {
		foreach ( $cbs as $cb ) {
			$f = $cb['function'];
			try {
				if ( $f instanceof \Closure ) {
					$r    = new \ReflectionFunction( $f );
					$name = 'closure ' . str_replace( ABSPATH, '', (string) $r->getFileName() ) . ':' . $r->getStartLine();
				} elseif ( is_array( $f ) ) {
					$name = ( is_object( $f[0] ) ? get_class( $f[0] ) : (string) $f[0] ) . '::' . $f[1];
				} else {
					$name = (string) $f;
				}
			} catch ( \Throwable $e ) {
				$name = 'unknown';
			}
			$out[] = $prio . ' ' . $name;
		}
	}
	return $out;
}

/** Which sitemap generator runs, and its index URL. */
function srvi_sitemap_provider() {
	if ( defined( 'WPSEO_VERSION' ) ) {
		$opt = get_option( 'wpseo' );
		if ( ! empty( $opt['enable_xml_sitemap'] ) ) {
			return array( 'Yoast SEO ' . WPSEO_VERSION, home_url( '/sitemap_index.xml' ) );
		}
	}
	if ( class_exists( 'RankMath' ) || defined( 'RANK_MATH_VERSION' ) ) {
		return array( 'Rank Math' . ( defined( 'RANK_MATH_VERSION' ) ? ' ' . RANK_MATH_VERSION : '' ), home_url( '/sitemap_index.xml' ) );
	}
	if ( defined( 'AIOSEO_VERSION' ) ) {
		return array( 'All in One SEO ' . AIOSEO_VERSION, home_url( '/sitemap.xml' ) );
	}
	if ( defined( 'SEOPRESS_VERSION' ) ) {
		return array( 'SEOPress ' . SEOPRESS_VERSION, home_url( '/sitemaps.xml' ) );
	}
	if ( function_exists( 'wp_sitemaps_get_server' ) ) {
		$server = wp_sitemaps_get_server();
		if ( $server && method_exists( $server, 'sitemaps_enabled' ) && $server->sitemaps_enabled() ) {
			return array( __( 'WordPress core sitemaps', 'server-inspector' ), home_url( '/wp-sitemap.xml' ) );
		}
	}
	return array( '', '' );
}

/** Yoast: which public taxonomies the sitemap filter excludes in this request. */
function srvi_yoast_exclusions() {
	$public   = array_values( get_taxonomies( array( 'public' => true ) ) );
	$excluded = array();
	foreach ( $public as $tax ) {
		if ( apply_filters( 'wpseo_sitemap_exclude_taxonomy', false, $tax ) ) {
			$excluded[] = $tax;
		}
	}
	return array(
		'public'    => $public,
		'excluded'  => $excluded,
		'callbacks' => srvi_hook_callbacks( 'wpseo_sitemap_exclude_taxonomy' ),
	);
}

function srvi_header_value( $v ) {
	return trim( preg_replace( '/[\x00-\x1F\x7F]+/', ' ', (string) $v ) );
}

/*
 * Requests that carry ?srvi=<token> get X-Srvi-* response headers naming the
 * server and PHP worker that built them. All other requests are untouched.
 */
add_action(
	'plugins_loaded',
	function () {
		if ( empty( $_GET['srvi'] ) || headers_sent() ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		if ( ! hash_equals( srvi_token(), (string) wp_unslash( $_GET['srvi'] ) ) ) { // phpcs:ignore
			return;
		}
		$n = srvi_node();
		header( 'X-Srvi-Node: ' . srvi_header_value( 'host=' . $n['host'] . '; addr=' . $n['addr'] . '; pid=' . $n['pid'] . '; sapi=' . $n['sapi'] . '; php=' . $n['php'] ) );
		header( 'X-Srvi-Plugin: ' . SRVI_VERSION . '; ' . srvi_plugin_hash() );

		if ( defined( 'WPSEO_VERSION' ) ) {
			// Trace every call of the Yoast taxonomy exclusion filter during the build.
			add_filter(
				'wpseo_sitemap_exclude_taxonomy',
				function ( $value, $tax = '' ) {
					if ( ! headers_sent() ) {
						$chain = array();
						foreach ( array_slice( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 8 ), 3, 3 ) as $f ) { // phpcs:ignore
							$chain[] = ( isset( $f['class'] ) ? $f['class'] . '::' : '' ) . $f['function'];
						}
						header( 'X-Srvi-Sitemap-Call: ' . srvi_header_value( $tax . '=' . ( $value ? 'excluded' : 'kept' ) . ' via ' . implode( ' < ', $chain ) ), false );
					}
					return $value;
				},
				PHP_INT_MAX,
				2
			);
		}

		// wp_loaded runs before the query; sitemap plugins answer and exit before send_headers.
		add_action(
			'wp_loaded',
			function () {
				if ( headers_sent() ) {
					return;
				}
				$t = srvi_theme_fingerprint();
				header( 'X-Srvi-Theme: ' . srvi_header_value( 'functions=' . ( $t['md5'] ? $t['md5'] : 'missing' ) . '; opcache=' . $t['opcache']['state'] ) );
			},
			PHP_INT_MAX
		);
	},
	0
);

/* =========================================================================
 * Report sections
 * ====================================================================== */

function srvi_section_server() {
	$rows   = array();
	$n      = srvi_node();
	$rows[] = srvi_row( __( 'Hostname', 'server-inspector' ), $n['host'] );
	$rows[] = srvi_row( __( 'Server address', 'server-inspector' ), $n['addr'] );
	$rows[] = srvi_row( __( 'Operating system', 'server-inspector' ), (string) srvi_call( 'php_uname' ) );
	$user   = (string) srvi_call( 'get_current_user' );
	if ( function_exists( 'posix_geteuid' ) && function_exists( 'posix_getpwuid' ) ) {
		$pw = srvi_call( 'posix_getpwuid', posix_geteuid() );
		if ( is_array( $pw ) && isset( $pw['name'] ) ) {
			$user = $pw['name'] . ' (uid ' . posix_geteuid() . ')';
		}
	}
	$rows[] = srvi_row( __( 'PHP runs as', 'server-inspector' ), $user );
	$rows[] = srvi_row( __( 'Process ID of this worker', 'server-inspector' ), (string) $n['pid'] );

	$container = array();
	if ( @file_exists( '/.dockerenv' ) ) { // phpcs:ignore
		$container[] = __( 'Docker (/.dockerenv present)', 'server-inspector' );
	}
	if ( getenv( 'KUBERNETES_SERVICE_HOST' ) ) {
		$container[] = 'Kubernetes';
	}
	$cg = srvi_read( '/proc/1/cgroup' );
	if ( $cg && preg_match( '/(docker|kubepods|containerd|lxc)/i', $cg, $m ) ) {
		$container[] = sprintf( /* translators: %s: container runtime */ __( 'cgroup mentions %s', 'server-inspector' ), $m[1] );
	}
	$rows[] = srvi_row( __( 'Container', 'server-inspector' ), $container ? $container : __( 'none detected', 'server-inspector' ) );

	$cpu = srvi_read( '/proc/cpuinfo' );
	if ( $cpu ) {
		$cores  = preg_match_all( '/^processor\s*:/m', $cpu );
		$model  = preg_match( '/^model name\s*:\s*(.+)$/m', $cpu, $m ) ? trim( $m[1] ) : '';
		$rows[] = srvi_row( __( 'CPU', 'server-inspector' ), $cores . ' × ' . ( $model ? $model : 'CPU' ), '', __( 'what the host reports; a container can be limited to less', 'server-inspector' ) );
	}
	$mem = srvi_read( '/proc/meminfo' );
	if ( $mem ) {
		$get   = function ( $k ) use ( $mem ) {
			return preg_match( '/^' . $k . ':\s+(\d+)\s*kB/m', $mem, $m ) ? (int) $m[1] * 1024 : null;
		};
		$total = $get( 'MemTotal' );
		$avail = $get( 'MemAvailable' );
		$low   = $total && $avail && $avail / $total < 0.1;
		$rows[] = srvi_row(
			__( 'Memory', 'server-inspector' ),
			sprintf( /* translators: 1: total, 2: available */ __( '%1$s total, %2$s available', 'server-inspector' ), srvi_bytes( $total ), srvi_bytes( $avail ) ),
			$low ? 'check' : '',
			$low ? __( 'Less than 10 % of memory is free.', 'server-inspector' ) : ''
		);
	}
	$load = srvi_call( 'sys_getloadavg' );
	if ( is_array( $load ) ) {
		$rows[] = srvi_row(
			__( 'Load average (1, 5, 15 min)', 'server-inspector' ),
			implode(
				' · ',
				array_map(
					function ( $x ) {
						return number_format_i18n( $x, 2 );
					},
					$load
				)
			)
		);
	}
	$up = srvi_read( '/proc/uptime' );
	if ( $up ) {
		$s      = (int) $up;
		$rows[] = srvi_row( __( 'Uptime', 'server-inspector' ), sprintf( /* translators: 1: days, 2: hours */ __( '%1$d days %2$d hours', 'server-inspector' ), floor( $s / 86400 ), floor( ( $s % 86400 ) / 3600 ) ) );
	}
	$free  = srvi_call( 'disk_free_space', ABSPATH );
	$total = srvi_call( 'disk_total_space', ABSPATH );
	if ( $free && $total ) {
		$low    = $free / $total < 0.1;
		$rows[] = srvi_row(
			__( 'Disk where WordPress lives', 'server-inspector' ),
			sprintf( /* translators: 1: free, 2: total */ __( '%1$s free of %2$s', 'server-inspector' ), srvi_bytes( $free ), srvi_bytes( $total ) ),
			$low ? 'problem' : '',
			$low ? __( 'Less than 10 % free. Uploads, caches and updates can fail.', 'server-inspector' ) : ''
		);
	}
	$rows[] = srvi_row( __( 'Server time', 'server-inspector' ), gmdate( 'Y-m-d H:i:s' ) . ' UTC · PHP ' . date_default_timezone_get() );
	$rows[] = srvi_row( __( 'Document root', 'server-inspector' ), srvi_server( 'DOCUMENT_ROOT' ) );
	$rows[] = srvi_row( __( 'WordPress path', 'server-inspector' ), ABSPATH );
	$env = getenv();
	if ( is_array( $env ) && $env ) {
		$keys = array_keys( $env );
		sort( $keys );
		$rows[] = srvi_row( __( 'Environment variables', 'server-inspector' ), implode( ', ', $keys ), '', __( 'Names only. They often reveal the hosting platform.', 'server-inspector' ) );
	}
	return $rows;
}

function srvi_section_request() {
	$rows   = array();
	$rows[] = srvi_row( __( 'Client address PHP sees', 'server-inspector' ), srvi_server( 'REMOTE_ADDR' ), '', __( 'With a proxy or load balancer in front, this is its address, not the visitor’s.', 'server-inspector' ) );
	$rows[] = srvi_row( __( 'HTTPS detected by WordPress', 'server-inspector' ), srvi_yes( is_ssl() ), is_ssl() ? '' : 'check', is_ssl() ? '' : __( 'If the site is served over HTTPS, the proxy’s X-Forwarded-Proto header is not being trusted. This causes redirect loops and mixed content.', 'server-inspector' ) );
	$rows[] = srvi_row( __( 'Host', 'server-inspector' ), srvi_server( 'HTTP_HOST' ) . ' · ' . __( 'port', 'server-inspector' ) . ' ' . srvi_server( 'SERVER_PORT' ) );
	$proxy = array();
	foreach ( $_SERVER as $k => $v ) { // phpcs:ignore
		if ( is_string( $v ) && preg_match( '/^HTTP_(X_|CF_|VIA|FORWARDED|TRUE_CLIENT|FASTLY|AKAMAI|SURROGATE|CDN)/', $k ) ) {
			$proxy[] = $k . ' = ' . $v;
		}
	}
	sort( $proxy );
	$rows[] = srvi_row( __( 'Proxy and CDN headers', 'server-inspector' ), $proxy ? $proxy : __( 'none', 'server-inspector' ) );
	$chain = array();
	if ( srvi_cdn() ) {
		$chain[] = srvi_cdn();
	}
	if ( srvi_server( 'HTTP_X_VARNISH' ) || false !== stripos( srvi_server( 'HTTP_VIA' ), 'varnish' ) ) {
		$chain[] = 'Varnish';
	}
	if ( srvi_server( 'HTTP_X_FORWARDED_FOR' ) || srvi_server( 'HTTP_X_REAL_IP' ) ) {
		$chain[] = __( 'reverse proxy or load balancer', 'server-inspector' );
	}
	$chain[] = srvi_web_server_type();
	$chain[] = 'PHP ' . PHP_SAPI;
	$rows[]  = srvi_row( __( 'Request path', 'server-inspector' ), implode( ' → ', $chain ) );
	return $rows;
}

function srvi_htaccess() {
	$path = ABSPATH . '.htaccess';
	$c    = srvi_read( $path );
	return array(
		'path'    => $path,
		'content' => $c,
		'markers' => ( null !== $c && preg_match_all( '/^#\s*BEGIN\s+(.+)$/mi', $c, $m ) ) ? array_map( 'trim', $m[1] ) : array(),
	);
}

function srvi_section_webserver() {
	$rows   = array();
	$rows[] = srvi_row( __( 'Software', 'server-inspector' ), srvi_server( 'SERVER_SOFTWARE' ) ? srvi_server( 'SERVER_SOFTWARE' ) : __( 'not reported', 'server-inspector' ) );
	$rows[] = srvi_row( __( 'Type', 'server-inspector' ), srvi_web_server_type(), '', __( 'nginx ignores .htaccess; Apache and LiteSpeed read it.', 'server-inspector' ) );
	$rows[] = srvi_row( __( 'PHP handler', 'server-inspector' ), PHP_SAPI, '', __( 'fpm-fcgi = PHP-FPM, apache2handler = mod_php, litespeed = LSAPI, cgi-fcgi = FastCGI.', 'server-inspector' ) );
	$h      = srvi_htaccess();
	if ( null === $h['content'] ) {
		$rows[] = srvi_row( '.htaccess', __( 'not present', 'server-inspector' ) );
	} else {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$owners = array(
			'W3TC'           => 'w3-total-cache/w3-total-cache.php',
			'WPSuperCache'   => 'wp-super-cache/wp-cache.php',
			'WP Rocket'      => 'wp-rocket/wp-rocket.php',
			'LSCACHE'        => 'litespeed-cache/litespeed-cache.php',
			'WpFastestCache' => 'wp-fastest-cache/wpFastestCache.php',
		);
		$flag   = '';
		$note   = '';
		foreach ( $h['markers'] as $mk ) {
			foreach ( $owners as $needle => $plugin ) {
				if ( false !== stripos( $mk, $needle ) && ! is_plugin_active( $plugin ) ) {
					$flag = 'problem';
					/* translators: %s: .htaccess block name */
					$note = sprintf( __( 'The block "%s" belongs to a cache plugin that is not active. Its rules can still serve old cache files without PHP.', 'server-inspector' ), $mk );
				}
			}
		}
		$rows[] = srvi_row( '.htaccess', sprintf( '%s · %s · %s %s', $h['path'], srvi_bytes( strlen( $h['content'] ) ), __( 'changed', 'server-inspector' ), srvi_date( filemtime( $h['path'] ) ) ) );
		$rows[] = srvi_row( __( '.htaccess blocks', 'server-inspector' ), $h['markers'] ? $h['markers'] : __( 'none', 'server-inspector' ), $flag, $note );
	}
	$uini = ABSPATH . '.user.ini';
	if ( file_exists( $uini ) ) {
		$rows[] = srvi_row( '.user.ini', (string) srvi_read( $uini ) );
	}
	return $rows;
}

function srvi_section_php() {
	$rows   = array();
	$rows[] = srvi_row( __( 'Version', 'server-inspector' ), PHP_VERSION, version_compare( PHP_VERSION, '8.1', '<' ) ? 'check' : '', version_compare( PHP_VERSION, '8.1', '<' ) ? __( 'This PHP version no longer gets security fixes.', 'server-inspector' ) : '' );
	$all    = function_exists( 'ini_get_all' ) ? @ini_get_all( null, true ) : array(); // phpcs:ignore
	$keys   = array( 'memory_limit', 'max_execution_time', 'max_input_time', 'max_input_vars', 'post_max_size', 'upload_max_filesize', 'display_errors', 'log_errors', 'error_log', 'error_reporting', 'open_basedir', 'disable_functions', 'allow_url_fopen', 'default_socket_timeout', 'output_buffering', 'zlib.output_compression', 'realpath_cache_size', 'session.save_handler', 'session.save_path' );
	foreach ( $keys as $k ) {
		$local  = isset( $all[ $k ] ) ? (string) $all[ $k ]['local_value'] : (string) ini_get( $k );
		$global = isset( $all[ $k ] ) ? (string) $all[ $k ]['global_value'] : $local;
		$val    = '' === $local ? __( '(empty)', 'server-inspector' ) : $local;
		$note   = $local !== $global ? sprintf( /* translators: %s: server default */ __( 'Server default is %s; changed at runtime (ini_set, .user.ini or pool config).', 'server-inspector' ), '' === $global ? __( '(empty)', 'server-inspector' ) : $global ) : '';
		$flag   = '';
		if ( 'display_errors' === $k && in_array( strtolower( $local ), array( '1', 'on', 'stdout' ), true ) ) {
			$flag = 'problem';
			$note = __( 'Errors are printed into pages, where visitors and crawlers see them.', 'server-inspector' );
		}
		if ( 'error_log' === $k && '' === $local ) {
			$note = __( 'No log file: PHP errors go to the web server’s log or the container output.', 'server-inspector' );
		}
		if ( 'error_reporting' === $k && is_numeric( $local ) ) {
			$val .= ' (' . srvi_error_level_names( (int) $local ) . ')';
		}
		if ( 'upload_max_filesize' === $k && wp_convert_hr_to_bytes( $local ) < 8 * MB_IN_BYTES ) {
			$flag = 'check';
			$note = __( 'Uploads larger than this fail; low for images and PDFs. What to do: only matters if you upload bigger files. Then ask the host to raise upload_max_filesize and post_max_size (for example to 64M).', 'server-inspector' );
		}
		if ( 'max_input_vars' === $k && (int) $local < 3000 ) {
			$note = __( 'Large settings forms and menus can lose fields above this many inputs.', 'server-inspector' );
		}
		$rows[] = srvi_row( $k, $val, $flag, $note );
	}
	$key_ext = array( 'Zend OPcache', 'apcu', 'redis', 'memcached', 'igbinary', 'imagick', 'gd', 'intl', 'mbstring', 'curl', 'zip', 'exif', 'sodium', 'xdebug', 'newrelic', 'blackfire' );
	$have    = array();
	$missing = array();
	foreach ( $key_ext as $e ) {
		if ( extension_loaded( $e ) ) {
			$have[] = $e;
		} else {
			$missing[] = $e;
		}
	}
	$rows[] = srvi_row( __( 'Key extensions loaded', 'server-inspector' ), implode( ', ', $have ), extension_loaded( 'xdebug' ) ? 'problem' : '', extension_loaded( 'xdebug' ) ? __( 'Xdebug slows every request and should not run in production.', 'server-inspector' ) : '' );
	$rows[] = srvi_row( __( 'Key extensions missing', 'server-inspector' ), $missing ? implode( ', ', $missing ) : __( 'none', 'server-inspector' ) );
	$ext    = get_loaded_extensions();
	natcasesort( $ext );
	$rows[] = srvi_row( __( 'All extensions', 'server-inspector' ), implode( ', ', $ext ) );
	return $rows;
}

function srvi_error_level_names( $level ) {
	if ( E_ALL === ( $level & E_ALL ) ) {
		return 'E_ALL';
	}
	$names = array();
	foreach ( array( 'E_ERROR', 'E_WARNING', 'E_PARSE', 'E_NOTICE', 'E_DEPRECATED', 'E_USER_ERROR', 'E_USER_WARNING', 'E_USER_NOTICE', 'E_USER_DEPRECATED' ) as $c ) {
		if ( defined( $c ) && ( $level & constant( $c ) ) ) {
			$names[] = $c;
		}
	}
	return $names ? implode( ' | ', $names ) : 'none';
}

function srvi_section_opcache() {
	$rows = array();
	if ( ! extension_loaded( 'Zend OPcache' ) ) {
		$rows[] = srvi_row( 'OPcache', __( 'not loaded', 'server-inspector' ), 'problem', __( 'PHP compiles every file on every request. Ask the host to enable OPcache.', 'server-inspector' ) );
		return $rows;
	}
	$validate = ini_get( 'opcache.validate_timestamps' );
	$freq     = (int) ini_get( 'opcache.revalidate_freq' );
	$all      = function_exists( 'ini_get_all' ) ? @ini_get_all( 'zend opcache' ) : false; // phpcs:ignore
	$v_global = is_array( $all ) && isset( $all['opcache.validate_timestamps']['global_value'] ) ? $all['opcache.validate_timestamps']['global_value'] : $validate;
	$runtime  = $validate && ! $v_global;
	$rows[]   = srvi_row( 'opcache.enable', (string) ini_get( 'opcache.enable' ) );
	$rows[]   = srvi_row(
		'opcache.validate_timestamps',
		$runtime ? sprintf( /* translators: %s: server value */ __( '1 (set at run time; server value %s)', 'server-inspector' ), '' === (string) $v_global ? '0' : (string) $v_global ) : (string) $validate,
		$validate ? ( $runtime ? 'check' : '' ) : 'check',
		$validate ? ( $runtime ? __( 'Turned on by code, usually ini_set() in wp-config.php. Files PHP loads before that line (index.php, wp-load.php and wp-config.php itself) are never checked again. What to do: after editing wp-config.php, use Clear OPcache below on every server, or ask the host to set opcache.validate_timestamps=1 in the PHP configuration.', 'server-inspector' ) : '' ) : __( 'Off: PHP never notices changed files. WordPress updates and the theme or plugin editor clear their own files, but anything changed another way (SFTP, deploys, files written by plugins) keeps running the old code until OPcache is reset on every server. What to do: after such a change, use Clear OPcache below, or ask the host to set opcache.validate_timestamps=1.', 'server-inspector' )
	);
	$rows[]   = srvi_row( 'opcache.revalidate_freq', (string) $freq, ( $validate && $freq > 60 ) ? 'check' : '', ( $validate && $freq > 2 ) ? sprintf( /* translators: %d: seconds */ __( 'Changed files go live after up to %d seconds.', 'server-inspector' ), $freq ) : '' );
	foreach ( array( 'opcache.memory_consumption', 'opcache.interned_strings_buffer', 'opcache.max_accelerated_files', 'opcache.file_cache', 'opcache.restrict_api', 'opcache.jit', 'opcache.jit_buffer_size', 'opcache.preload' ) as $k ) {
		$v      = ini_get( $k );
		$rows[] = srvi_row( $k, false === $v || '' === $v ? __( '(empty)', 'server-inspector' ) : (string) $v );
	}
	$st = srvi_call( 'opcache_get_status', false );
	if ( ! is_array( $st ) ) {
		$rows[] = srvi_row( __( 'Status', 'server-inspector' ), __( 'not available', 'server-inspector' ), 'check', __( 'OPcache is off for this PHP handler, or opcache.restrict_api blocks the status call.', 'server-inspector' ) );
		return $rows;
	}
	$mem    = isset( $st['memory_usage'] ) ? $st['memory_usage'] : array();
	$stats  = isset( $st['opcache_statistics'] ) ? $st['opcache_statistics'] : array();
	$used   = isset( $mem['used_memory'] ) ? $mem['used_memory'] : 0;
	$free   = isset( $mem['free_memory'] ) ? $mem['free_memory'] : 0;
	$waste  = isset( $mem['wasted_memory'] ) ? $mem['wasted_memory'] : 0;
	$totalm = $used + $free + $waste;
	$full   = ! empty( $st['cache_full'] );
	$rows[] = srvi_row(
		__( 'Memory', 'server-inspector' ),
		sprintf( /* translators: 1: used, 2: free, 3: wasted */ __( '%1$s used · %2$s free · %3$s wasted', 'server-inspector' ), srvi_bytes( $used ), srvi_bytes( $free ), srvi_bytes( $waste ) ),
		$full ? 'problem' : ( ( $totalm && $free / $totalm < 0.05 ) ? 'check' : '' ),
		$full ? __( 'The cache is full; new files are not cached.', 'server-inspector' ) : ''
	);
	if ( $stats ) {
		$rows[] = srvi_row( __( 'Cached files', 'server-inspector' ), number_format_i18n( $stats['num_cached_scripts'] ) . ' / ' . number_format_i18n( $stats['max_cached_keys'] ) );
		$rows[] = srvi_row( __( 'Hit rate', 'server-inspector' ), number_format_i18n( $stats['opcache_hit_rate'], 2 ) . ' %' );
		$rows[] = srvi_row( __( 'Restarts: out of memory · hash · manual', 'server-inspector' ), $stats['oom_restarts'] . ' · ' . $stats['hash_restarts'] . ' · ' . $stats['manual_restarts'], ( $stats['oom_restarts'] || $stats['hash_restarts'] ) ? 'check' : '', ( $stats['oom_restarts'] || $stats['hash_restarts'] ) ? __( 'OPcache ran out of room and restarted. Raise memory_consumption or max_accelerated_files.', 'server-inspector' ) : '' );
		$rows[] = srvi_row( __( 'Started · last reset', 'server-inspector' ), srvi_date( $stats['start_time'] ) . ' · ' . srvi_date( $stats['last_restart_time'] ) );
	}
	$files = array(
		__( 'Theme functions.php', 'server-inspector' ) => get_stylesheet_directory() . '/functions.php',
		'wp-config.php'                                 => file_exists( ABSPATH . 'wp-config.php' ) ? ABSPATH . 'wp-config.php' : dirname( ABSPATH ) . '/wp-config.php',
	);
	if ( get_template_directory() !== get_stylesheet_directory() ) {
		$files[ __( 'Parent theme functions.php', 'server-inspector' ) ] = get_template_directory() . '/functions.php';
	}
	foreach ( $files as $label => $f ) {
		$s   = srvi_opcache_file_state( $f );
		$txt = srvi_opcache_state_label( $s['state'] );
		if ( ! empty( $s['file_mtime'] ) ) {
			$txt .= ' · ' . __( 'file changed', 'server-inspector' ) . ' ' . srvi_date( $s['file_mtime'] );
		}
		$stale = 'STALE' === $s['state'];
		if ( $stale && ! empty( $s['cached_mtime'] ) ) {
			$txt .= ' · ' . __( 'cached copy from', 'server-inspector' ) . ' ' . srvi_date( $s['cached_mtime'] );
		}
		$rows[] = srvi_row( sprintf( /* translators: %s: file */ __( 'OPcache copy of %s', 'server-inspector' ), $label ), $txt, $stale ? 'problem' : '', $stale ? __( 'This server runs an outdated copy of the file. What to do: use Clear OPcache below; with several servers, click until each one has answered.', 'server-inspector' ) : '' );
	}
	return $rows;
}

function srvi_opcache_state_label( $state ) {
	$labels = array(
		'fresh'               => __( 'up to date', 'server-inspector' ),
		'STALE'               => __( 'outdated', 'server-inspector' ),
		'cached-no-timestamp' => __( 'cached (age unknown: timestamps are not checked)', 'server-inspector' ),
		'not-cached'          => __( 'not cached', 'server-inspector' ),
		'status-unavailable'  => __( 'status not available', 'server-inspector' ),
		'opcache-not-loaded'  => __( 'OPcache not loaded', 'server-inspector' ),
	);
	return isset( $labels[ $state ] ) ? $labels[ $state ] : $state;
}

function srvi_tcp_open( $host, $port ) {
	$t0 = microtime( true );
	$fp = @fsockopen( $host, (int) $port, $errno, $errstr, 0.3 ); // phpcs:ignore
	if ( $fp ) {
		fclose( $fp ); // phpcs:ignore
		return array( true, round( ( microtime( true ) - $t0 ) * 1000, 1 ) );
	}
	return array( false, null );
}

function srvi_dir_stats( $dir, $cap = 5000 ) {
	$files  = 0;
	$bytes  = 0;
	$newest = 0;
	try {
		$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );
		foreach ( $it as $f ) {
			if ( ++$files > $cap ) {
				/* translators: 1: file cap, 2: size so far */
				return sprintf( __( 'more than %1$s files, %2$s+', 'server-inspector' ), number_format_i18n( $cap ), srvi_bytes( $bytes ) );
			}
			$bytes += $f->getSize();
			$newest = max( $newest, $f->getMTime() );
		}
	} catch ( \Throwable $e ) {
		return __( 'not readable', 'server-inspector' );
	}
	/* translators: 1: number of files, 2: size, 3: date */
	return sprintf( __( '%1$s files, %2$s, newest %3$s', 'server-inspector' ), number_format_i18n( $files ), srvi_bytes( $bytes ), srvi_date( $newest ) );
}

function srvi_cache_plugins() {
	return array(
		'w3-total-cache'          => array( 'W3 Total Cache', 'page' ),
		'wp-super-cache'          => array( 'WP Super Cache', 'page' ),
		'wp-rocket'               => array( 'WP Rocket', 'page' ),
		'litespeed-cache'         => array( 'LiteSpeed Cache', 'page' ),
		'wp-fastest-cache'        => array( 'WP Fastest Cache', 'page' ),
		'cache-enabler'           => array( 'Cache Enabler', 'page' ),
		'breeze'                  => array( 'Breeze', 'page' ),
		'sg-cachepress'           => array( 'SiteGround Speed Optimizer', 'page' ),
		'hummingbird-performance' => array( 'Hummingbird', 'page' ),
		'flying-press'            => array( 'FlyingPress', 'page' ),
		'swift-performance-lite'  => array( 'Swift Performance', 'page' ),
		'wp-optimize'             => array( 'WP-Optimize', 'page' ),
		'nitropack'               => array( 'NitroPack', 'page' ),
		'redis-cache'             => array( 'Redis Object Cache', 'object' ),
		'wp-redis'                => array( 'WP Redis', 'object' ),
		'object-cache-pro'        => array( 'Object Cache Pro', 'object' ),
		'docket-cache'            => array( 'Docket Cache', 'object' ),
		'autoptimize'             => array( 'Autoptimize', 'assets' ),
		'perfmatters'             => array( 'Perfmatters', 'assets' ),
		'cloudflare'              => array( 'Cloudflare', 'cdn' ),
		'nginx-helper'            => array( 'Nginx Helper', 'purge' ),
		'varnish-http-purge'      => array( 'Proxy Cache Purge', 'purge' ),
	);
}

/** Installed cache-related plugins: slug => array( name, kind, active ). */
function srvi_installed_cache_plugins() {
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$known = srvi_cache_plugins();
	$out   = array();
	foreach ( get_plugins() as $file => $data ) {
		$slug = dirname( $file );
		if ( isset( $known[ $slug ] ) ) {
			$out[ $slug ] = array( $known[ $slug ][0], $known[ $slug ][1], is_plugin_active( $file ) );
		}
	}
	return $out;
}

function srvi_active_page_cache() {
	foreach ( srvi_installed_cache_plugins() as $p ) {
		if ( 'page' === $p[1] && $p[2] ) {
			return $p[0];
		}
	}
	return '';
}

function srvi_backends() {
	$redis_host = defined( 'WP_REDIS_HOST' ) ? (string) WP_REDIS_HOST : '127.0.0.1';
	$redis_port = defined( 'WP_REDIS_PORT' ) ? (int) WP_REDIS_PORT : 6379;
	$mc_host    = '127.0.0.1';
	$mc_port    = 11211;
	return array(
		'redis'     => array(
			'client' => extension_loaded( 'redis' ) || class_exists( 'Predis\Client' ),
			'target' => $redis_host . ':' . $redis_port,
			'open'   => srvi_tcp_open( $redis_host, $redis_port ),
		),
		'memcached' => array(
			'client' => extension_loaded( 'memcached' ) || extension_loaded( 'memcache' ),
			'target' => $mc_host . ':' . $mc_port,
			'open'   => srvi_tcp_open( $mc_host, $mc_port ),
		),
		'apcu'      => array(
			'client' => extension_loaded( 'apcu' ) && ini_get( 'apc.enabled' ),
		),
	);
}

/**
 * Files and folders that cache plugins leave in wp-content: plugin slug => paths relative to wp-content.
 * Only offered for deletion when that plugin is no longer installed.
 */
function srvi_leftover_map() {
	return array(
		'w3-total-cache'          => array( 'cache/page_enhanced', 'cache/minify', 'cache/object', 'cache/db', 'cache/config', 'cache/tmp', 'w3tc-config' ),
		'wp-super-cache'          => array( 'cache/supercache', 'cache/blogs', 'cache/meta', 'wp-cache-config.php' ),
		'wp-rocket'               => array( 'cache/wp-rocket', 'cache/busting', 'cache/min', 'cache/critical-css', 'cache/used-css', 'wp-rocket-config' ),
		'wp-fastest-cache'        => array( 'cache/all', 'cache/wpfc-minified', 'cache/wpfc-mobile-cache' ),
		'cache-enabler'           => array( 'cache/cache-enabler', 'settings/cache-enabler' ),
		'litespeed-cache'         => array( 'litespeed' ),
		'autoptimize'             => array( 'cache/autoptimize' ),
		'breeze'                  => array( 'cache/breeze', 'cache/breeze-minification', 'breeze-config' ),
		'wp-optimize'             => array( 'cache/wpo-cache', 'cache/wpo-minify', 'wpo-cache' ),
		'hummingbird-performance' => array( 'wphb-cache', 'wphb-logs' ),
		'flying-press'            => array( 'cache/flying-press' ),
		'nitropack'               => array( 'nitropack' ),
	);
}

/** Leftovers present on this server: list of array( rel, plugin, stats ). */
function srvi_cache_leftovers() {
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$installed = array();
	foreach ( array_keys( get_plugins() ) as $file ) {
		$installed[ dirname( $file ) ] = true;
	}
	$names = srvi_cache_plugins();
	$out   = array();
	foreach ( srvi_leftover_map() as $slug => $paths ) {
		if ( isset( $installed[ $slug ] ) ) {
			continue;
		}
		foreach ( $paths as $rel ) {
			$abs = WP_CONTENT_DIR . '/' . $rel;
			if ( ! file_exists( $abs ) && ! is_link( $abs ) ) {
				continue;
			}
			$out[] = array(
				'rel'    => $rel,
				'plugin' => isset( $names[ $slug ] ) ? $names[ $slug ][0] : $slug,
				'stats'  => is_dir( $abs ) && ! is_link( $abs ) ? srvi_dir_stats( $abs ) : srvi_bytes( (int) @filesize( $abs ) ), // phpcs:ignore
			);
		}
	}
	return $out;
}

/** Deletes a file or folder inside wp-content without following links. Returns array( files deleted, error or '' ). */
function srvi_delete_path( $abs ) {
	$root = realpath( WP_CONTENT_DIR );
	$real = is_link( $abs ) ? realpath( dirname( $abs ) ) : realpath( $abs );
	if ( ! $root || ! $real || 0 !== strpos( $real . '/', rtrim( $root, '/' ) . '/' ) || ( ! is_link( $abs ) && $real === $root ) ) {
		return array( 0, __( 'outside wp-content, not touched', 'server-inspector' ) );
	}
	if ( is_link( $abs ) || is_file( $abs ) ) {
		return @unlink( $abs ) ? array( 1, '' ) : array( 0, __( 'no permission to delete', 'server-inspector' ) ); // phpcs:ignore
	}
	$n    = 0;
	$err  = '';
	$deny = __( 'some files could not be deleted (no permission)', 'server-inspector' );
	try {
		$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $abs, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
		foreach ( $it as $f ) {
			$p = $f->getPathname();
			if ( $f->isDir() && ! $f->isLink() ) {
				if ( ! @rmdir( $p ) ) { // phpcs:ignore
					$err = $deny;
				}
			} elseif ( @unlink( $p ) ) { // phpcs:ignore
				++$n;
			} else {
				$err = $deny;
			}
		}
		if ( ! @rmdir( $abs ) && ! $err ) { // phpcs:ignore
			$err = __( 'folder could not be removed', 'server-inspector' );
		}
	} catch ( \Throwable $e ) {
		$err = $e->getMessage();
	}
	return array( $n, $err );
}

function srvi_section_cache() {
	$rows      = array();
	$page      = srvi_active_page_cache();
	$installed = srvi_installed_cache_plugins();
	$list      = array();
	foreach ( $installed as $p ) {
		$list[] = $p[0] . ' · ' . ( $p[2] ? __( 'active', 'server-inspector' ) : __( 'inactive', 'server-inspector' ) );
	}
	$rows[] = srvi_row( __( 'Cache and performance plugins', 'server-inspector' ), $list ? $list : __( 'none installed', 'server-inspector' ) );
	$rows[] = srvi_row( 'WP_CACHE', srvi_const( 'WP_CACHE' ), '', __( 'When true, WordPress loads the page cache drop-in on every request.', 'server-inspector' ) );

	$dropins = array(
		'advanced-cache.php' => __( 'page cache drop-in', 'server-inspector' ),
		'object-cache.php'   => __( 'object cache drop-in', 'server-inspector' ),
		'db.php'             => __( 'database drop-in', 'server-inspector' ),
	);
	foreach ( $dropins as $f => $what ) {
		$path = WP_CONTENT_DIR . '/' . $f;
		if ( ! file_exists( $path ) ) {
			$rows[] = srvi_row( $f, sprintf( /* translators: %s: drop-in kind */ __( 'not present (%s)', 'server-inspector' ), $what ) );
			continue;
		}
		$head  = substr( (string) srvi_read( $path ), 0, 3000 );
		$owner = __( 'unknown plugin', 'server-inspector' );
		foreach ( array( 'W3 Total Cache', 'WP Super Cache', 'WP Rocket', 'LiteSpeed', 'WP Fastest Cache', 'Cache Enabler', 'Redis', 'Memcached', 'Object Cache Pro', 'Docket', 'Breeze', 'SiteGround', 'NitroPack', 'WP-Optimize' ) as $needle ) {
			if ( false !== stripos( $head, $needle ) ) {
				$owner = $needle;
				break;
			}
		}
		$flag = '';
		$note = '';
		if ( 'advanced-cache.php' === $f && ! $page ) {
			$flag = 'check';
			$note = __( 'No page cache plugin is active, so this is probably left over.', 'server-inspector' ) . ( defined( 'WP_CACHE' ) && WP_CACHE ? ' ' . __( 'WP_CACHE is true, so it still runs on every request.', 'server-inspector' ) : '' );
		}
		/* translators: 1: plugin, 2: date */
		$rows[] = srvi_row( $f, sprintf( __( 'present · written by %1$s · changed %2$s', 'server-inspector' ), $owner, srvi_date( filemtime( $path ) ) ), $flag, $note );
	}
	global $wp_object_cache;
	$rows[] = srvi_row( __( 'Persistent object cache', 'server-inspector' ), wp_using_ext_object_cache() ? sprintf( /* translators: %s: class */ __( 'yes (%s)', 'server-inspector' ), is_object( $wp_object_cache ) ? get_class( $wp_object_cache ) : '' ) : __( 'no', 'server-inspector' ) );

	$cache_dir = WP_CONTENT_DIR . '/cache';
	if ( is_dir( $cache_dir ) ) {
		$out = array();
		$sub = @scandir( $cache_dir ); // phpcs:ignore
		foreach ( is_array( $sub ) ? $sub : array() as $d ) {
			if ( '.' !== $d && '..' !== $d && is_dir( $cache_dir . '/' . $d ) ) {
				$out[] = $d . ': ' . srvi_dir_stats( $cache_dir . '/' . $d );
			}
		}
		$left   = $out && ! $page;
		$note   = '';
		if ( $left ) {
			$note = __( 'Cache files from a cache plugin that is no longer active. The web server can still serve them if the old rewrite rules are in .htaccess.', 'server-inspector' ) . ' ' . ( srvi_cache_leftovers()
				? __( 'What to do: delete them under “Leftover cache files” below.', 'server-inspector' )
				: __( 'What to do: if that plugin is gone for good, delete it under Plugins; its files can then be deleted here.', 'server-inspector' ) );
		}
		$rows[] = srvi_row( 'wp-content/cache', $out ? $out : __( 'empty', 'server-inspector' ), $left ? 'check' : '', $note );
	}
	foreach ( array( 'w3tc-config', 'wp-rocket-config', 'litespeed', 'nitropack' ) as $d ) {
		if ( is_dir( WP_CONTENT_DIR . '/' . $d ) ) {
			$rows[] = srvi_row( 'wp-content/' . $d, __( 'present: settings of a cache plugin left on disk', 'server-inspector' ) );
		}
	}
	$b = srvi_backends();
	if ( $b['apcu']['client'] ) {
		$sma    = srvi_call( 'apcu_sma_info', true );
		$rows[] = srvi_row( 'APCu', sprintf( /* translators: %s: size */ __( 'enabled · %s', 'server-inspector' ), ini_get( 'apc.shm_size' ) ) . ( is_array( $sma ) && isset( $sma['avail_mem'] ) ? ' · ' . srvi_bytes( $sma['avail_mem'] ) . ' ' . __( 'free', 'server-inspector' ) : '' ), '', __( 'Lives inside one server’s PHP; not shared between servers.', 'server-inspector' ) );
	} else {
		$rows[] = srvi_row( 'APCu', __( 'not available', 'server-inspector' ) );
	}
	foreach ( array( 'redis' => 'Redis', 'memcached' => 'Memcached' ) as $key => $name ) {
		$x      = $b[ $key ];
		$txt    = ( $x['client'] ? __( 'PHP client installed', 'server-inspector' ) : __( 'no PHP client', 'server-inspector' ) ) . ' · ' . $x['target'] . ' ' . ( $x['open'][0] ? sprintf( /* translators: %s: ms */ __( 'reachable (%s ms)', 'server-inspector' ), $x['open'][1] ) : __( 'not reachable', 'server-inspector' ) );
		$rows[] = srvi_row( $name, $txt );
	}
	return $rows;
}

function srvi_section_wordpress() {
	global $wp_version;
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	if ( ! function_exists( 'get_filesystem_method' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	$rows   = array();
	$rows[] = srvi_row( __( 'Version', 'server-inspector' ), $wp_version . ( is_multisite() ? ' · multisite' : '' ) );
	$rows[] = srvi_row( __( 'Home · site address', 'server-inspector' ), home_url() . ' · ' . site_url() );
	$rows[] = srvi_row( __( 'Environment type', 'server-inspector' ), wp_get_environment_type() );
	$rows[] = srvi_row( __( 'Permalinks', 'server-inspector' ), get_option( 'permalink_structure' ) ? (string) get_option( 'permalink_structure' ) : __( 'plain', 'server-inspector' ) );
	$debug_display = defined( 'WP_DEBUG' ) && WP_DEBUG && ( ! defined( 'WP_DEBUG_DISPLAY' ) || WP_DEBUG_DISPLAY );
	foreach ( array( 'WP_DEBUG', 'WP_DEBUG_LOG', 'WP_DEBUG_DISPLAY', 'SCRIPT_DEBUG', 'WP_MEMORY_LIMIT', 'WP_MAX_MEMORY_LIMIT', 'DISABLE_WP_CRON', 'ALTERNATE_WP_CRON', 'FS_METHOD', 'DISALLOW_FILE_EDIT', 'DISALLOW_FILE_MODS', 'AUTOMATIC_UPDATER_DISABLED', 'WP_AUTO_UPDATE_CORE', 'WP_HTTP_BLOCK_EXTERNAL', 'WP_POST_REVISIONS', 'EMPTY_TRASH_DAYS' ) as $c ) {
		$flag = '';
		$note = '';
		if ( 'WP_DEBUG_DISPLAY' === $c && $debug_display ) {
			$flag = 'problem';
			$note = __( 'WP_DEBUG is on and errors are shown on the site.', 'server-inspector' );
		}
		$rows[] = srvi_row( $c, srvi_const( $c ), $flag, $note );
	}
	$rows[] = srvi_row( __( 'Memory limit in effect', 'server-inspector' ), (string) ini_get( 'memory_limit' ) );
	$rows[] = srvi_row( __( 'How WordPress writes files', 'server-inspector' ), get_filesystem_method(), '', __( '“direct” means PHP can write files itself, which updates and cache plugins need.', 'server-inspector' ) );
	$up     = wp_upload_dir( null, false );
	$rows[] = srvi_row( __( 'Writable', 'server-inspector' ), 'wp-content ' . srvi_yes( wp_is_writable( WP_CONTENT_DIR ) ) . ' · uploads ' . srvi_yes( wp_is_writable( $up['basedir'] ) ) );

	$crons   = function_exists( '_get_cron_array' ) ? _get_cron_array() : array();
	$total   = 0;
	$overdue = 0;
	$oldest  = 0;
	$now     = time();
	foreach ( is_array( $crons ) ? $crons : array() as $ts => $hooks ) {
		foreach ( (array) $hooks as $events ) {
			$total += count( (array) $events );
			if ( $ts < $now - 60 ) {
				$overdue += count( (array) $events );
				$oldest   = $oldest ? min( $oldest, $ts ) : $ts;
			}
		}
	}
	$late   = $oldest ? ( $now - $oldest ) / 3600 : 0;
	/* translators: 1: scheduled, 2: overdue */
	$txt    = sprintf( __( '%1$d scheduled · %2$d overdue', 'server-inspector' ), $total, $overdue ) . ( $oldest ? ' · ' . sprintf( /* translators: %s: hours */ __( 'oldest %s h late', 'server-inspector' ), number_format_i18n( $late, 1 ) ) : '' );
	$rows[] = srvi_row( __( 'Scheduled tasks (WP-Cron)', 'server-inspector' ), $txt, $late > 1 ? 'check' : '', $late > 1 ? __( 'WP-Cron isn’t running reliably: few uncached visits, or DISABLE_WP_CRON without a system cron job.', 'server-inspector' ) : '' );

	$theme  = wp_get_theme();
	$rows[] = srvi_row( __( 'Theme', 'server-inspector' ), $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) . ( $theme->parent() ? ' · ' . sprintf( /* translators: %s: parent theme */ __( 'child of %s', 'server-inspector' ), $theme->parent()->get( 'Name' ) . ' ' . $theme->parent()->get( 'Version' ) ) : '' ) );
	$active   = array();
	$inactive = array();
	foreach ( get_plugins() as $file => $p ) {
		if ( is_plugin_active( $file ) ) {
			$active[] = $p['Name'] . ' ' . $p['Version'];
		} else {
			$inactive[] = $p['Name'] . ' ' . $p['Version'];
		}
	}
	$rows[] = srvi_row( sprintf( /* translators: %d: count */ __( 'Active plugins (%d)', 'server-inspector' ), count( $active ) ), $active );
	$rows[] = srvi_row( sprintf( /* translators: %d: count */ __( 'Inactive plugins (%d)', 'server-inspector' ), count( $inactive ) ), $inactive ? $inactive : __( 'none', 'server-inspector' ) );
	$mu     = array_keys( get_mu_plugins() );
	$rows[] = srvi_row( __( 'Must-use plugins', 'server-inspector' ), $mu ? $mu : __( 'none', 'server-inspector' ) );
	$dr     = array_keys( get_dropins() );
	$rows[] = srvi_row( __( 'Drop-ins', 'server-inspector' ), $dr ? $dr : __( 'none', 'server-inspector' ) );
	return $rows;
}

function srvi_section_sitemaps() {
	$rows = array();
	list( $provider, $url ) = srvi_sitemap_provider();
	$rows[] = srvi_row( __( 'Sitemap generator', 'server-inspector' ), $provider ? $provider : __( 'none detected', 'server-inspector' ) );
	if ( $url ) {
		$rows[] = srvi_row( __( 'Sitemap index', 'server-inspector' ), $url );
	}
	$rows[] = srvi_row( __( 'Search engines', 'server-inspector' ), get_option( 'blog_public' ) ? __( 'allowed', 'server-inspector' ) : __( 'discouraged (Settings → Reading)', 'server-inspector' ), get_option( 'blog_public' ) ? '' : 'problem', get_option( 'blog_public' ) ? '' : __( 'The whole site asks search engines not to index it.', 'server-inspector' ) );
	$rules  = get_option( 'rewrite_rules' );
	$rows[] = srvi_row( __( 'Rewrite rules', 'server-inspector' ), is_array( $rules ) ? sprintf( /* translators: %d: count */ __( '%d stored', 'server-inspector' ), count( $rules ) ) : __( 'not stored', 'server-inspector' ), is_array( $rules ) || ! get_option( 'permalink_structure' ) ? '' : 'check', is_array( $rules ) || ! get_option( 'permalink_structure' ) ? '' : __( 'Save Settings → Permalinks once to rebuild them.', 'server-inspector' ) );
	if ( defined( 'WPSEO_VERSION' ) ) {
		$x      = srvi_yoast_exclusions();
		$rows[] = srvi_row( __( 'Yoast: taxonomies left out of the sitemap by filters', 'server-inspector' ), $x['excluded'] ? implode( ', ', $x['excluded'] ) : __( 'none', 'server-inspector' ) );
		$rows[] = srvi_row( __( 'Yoast: callbacks on wpseo_sitemap_exclude_taxonomy', 'server-inspector' ), $x['callbacks'] ? $x['callbacks'] : __( 'none', 'server-inspector' ), '', __( 'Run in priority order; the last one decides. A theme that returns false for everything it doesn’t know overrides earlier callbacks at the same priority.', 'server-inspector' ) );
		$cache  = apply_filters( 'wpseo_enable_xml_sitemap_transient_caching', false );
		$rows[] = srvi_row( __( 'Yoast: sitemap cache', 'server-inspector' ), $cache ? __( 'on', 'server-inspector' ) : __( 'off', 'server-inspector' ), '', $cache ? __( 'Saved sitemaps are cleared when content changes, not when filters change.', 'server-inspector' ) : '' );
	}
	return $rows;
}

function srvi_section_database() {
	global $wpdb;
	$rows   = array();
	$rows[] = srvi_row( __( 'Server', 'server-inspector' ), ( method_exists( $wpdb, 'db_server_info' ) ? $wpdb->db_server_info() : '' ) );
	$host   = defined( 'DB_HOST' ) ? (string) DB_HOST : '';
	$local  = (bool) preg_match( '/^(localhost|127\.0\.0\.1|::1)(:|$)|\.sock$/', $host );
	$rows[] = srvi_row( __( 'Location', 'server-inspector' ), $local ? __( 'same machine', 'server-inspector' ) : __( 'separate server', 'server-inspector' ), '', $local ? '' : __( 'Shared by all web servers, so it is also the natural place for shared state.', 'server-inspector' ) );
	$times  = array();
	for ( $i = 0; $i < 5; $i++ ) {
		$t0      = microtime( true );
		$wpdb->get_var( 'SELECT 1' );
		$times[] = ( microtime( true ) - $t0 ) * 1000;
	}
	sort( $times );
	$slow   = $times[2] > 5;
	$rows[] = srvi_row( __( 'Round trip (median of 5)', 'server-inspector' ), number_format_i18n( $times[2], 2 ) . ' ms', $slow ? 'check' : '', $slow ? __( 'Slow for a database; a page runs dozens of queries, so this adds up.', 'server-inspector' ) : '' );
	$rows[] = srvi_row( __( 'Charset · collation · table prefix', 'server-inspector' ), $wpdb->charset . ' · ' . $wpdb->collate . ' · ' . $wpdb->prefix );
	if ( defined( 'DB_NAME' ) ) {
		$size = $wpdb->get_row( $wpdb->prepare( 'SELECT COUNT(*) AS n, SUM(data_length) AS d, SUM(index_length) AS i FROM information_schema.TABLES WHERE table_schema = %s', DB_NAME ) );
		if ( $size ) {
			/* translators: 1: tables, 2: data size, 3: index size */
			$rows[] = srvi_row( __( 'Size', 'server-inspector' ), sprintf( __( '%1$d tables · %2$s data · %3$s indexes', 'server-inspector' ), $size->n, srvi_bytes( $size->d ), srvi_bytes( $size->i ) ) );
		}
	}
	$vals = function_exists( 'wp_autoload_values_to_autoload' ) ? wp_autoload_values_to_autoload() : array( 'yes' );
	$in   = implode(
		',',
		array_map(
			function ( $v ) use ( $wpdb ) {
				return $wpdb->prepare( '%s', $v );
			},
			$vals
		)
	);
	$auto = $wpdb->get_row( "SELECT COUNT(*) AS n, SUM(LENGTH(option_value)) AS b FROM {$wpdb->options} WHERE autoload IN ($in)" ); // phpcs:ignore
	if ( $auto ) {
		$big    = $auto->b > MB_IN_BYTES;
		/* translators: 1: count, 2: size */
		$rows[] = srvi_row( __( 'Autoloaded options', 'server-inspector' ), sprintf( __( '%1$d options · %2$s', 'server-inspector' ), $auto->n, srvi_bytes( $auto->b ) ), $big ? 'check' : '', $big ? __( 'Loaded on every request; above about 1 MB this slows every page.', 'server-inspector' ) : '' );
	}
	$top    = $wpdb->get_results( "SELECT option_name, LENGTH(option_value) AS b FROM {$wpdb->options} WHERE autoload IN ($in) ORDER BY b DESC LIMIT 8" ); // phpcs:ignore
	$rows[] = srvi_row(
		__( 'Largest autoloaded options', 'server-inspector' ),
		array_map(
			function ( $r ) {
				return $r->option_name . ' · ' . srvi_bytes( $r->b );
			},
			(array) $top
		)
	);
	$rev    = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'revision'" ); // phpcs:ignore
	$rows[] = srvi_row( __( 'Post revisions', 'server-inspector' ), number_format_i18n( (int) $rev ) );
	return $rows;
}

function srvi_section_this_request() {
	return array(
		srvi_row( __( 'Time to build this page so far', 'server-inspector' ), timer_stop( 0, 3 ) . ' s' ),
		srvi_row( __( 'Database queries', 'server-inspector' ), (string) get_num_queries() ),
		srvi_row( __( 'Peak memory', 'server-inspector' ), srvi_bytes( memory_get_peak_usage( true ) ) ),
		srvi_row( __( 'PHP files loaded', 'server-inspector' ), number_format_i18n( count( get_included_files() ) ) ),
	);
}

/** Facts and suggestions for choosing a cache setup. */
function srvi_cache_advice() {
	$type  = srvi_web_server_type();
	$cdn   = srvi_cdn();
	$page  = srvi_active_page_cache();
	$b     = srvi_backends();
	$tips  = array();
	if ( 'LiteSpeed' === $type ) {
		$tips[] = __( 'The web server is LiteSpeed: LiteSpeed Cache uses its built-in page cache and is the natural fit.', 'server-inspector' );
	}
	if ( $cdn ) {
		/* translators: %s: CDN name */
		$tips[] = sprintf( __( '%s is already in front. Caching whole pages there takes load off every server at once and doesn’t depend on how many servers there are.', 'server-inspector' ), $cdn );
	}
	if ( in_array( $type, array( 'Apache', 'LiteSpeed' ), true ) && is_writable( ABSPATH ) ) {
		$tips[] = __( 'A disk page cache works on a single server (WP Super Cache, W3 Total Cache, Cache Enabler, WP Rocket). With several servers, each keeps its own copies, and they drift apart.', 'server-inspector' );
	} elseif ( 'nginx' === $type ) {
		$tips[] = __( 'nginx ignores .htaccess: a disk page cache needs matching nginx rules from the host, or a plugin that serves its cache through PHP.', 'server-inspector' );
	}
	if ( $b['redis']['open'][0] ) {
		$tips[] = __( 'Redis is reachable: a Redis object cache cuts database queries on uncached pages and the admin.', 'server-inspector' );
	} elseif ( $b['redis']['client'] ) {
		/* translators: %s: host:port */
		$tips[] = sprintf( __( 'The Redis PHP client is installed but nothing answers on %s. Ask the host whether a Redis service exists and its address.', 'server-inspector' ), $b['redis']['target'] );
	}
	if ( $b['apcu']['client'] && ! $b['redis']['open'][0] ) {
		$tips[] = __( 'APCu can serve as an object cache on a single server; it is not shared between servers.', 'server-inspector' );
	}
	if ( ! ini_get( 'opcache.validate_timestamps' ) && extension_loaded( 'Zend OPcache' ) ) {
		$tips[] = __( 'OPcache doesn’t check for changed files. After changing or removing a cache plugin outside the WordPress admin, reset OPcache, or the old code keeps running.', 'server-inspector' );
	}
	$tips[] = __( 'Run “Which server answers?” under Live probes: more than one server rules out per-server disk caches.', 'server-inspector' );
	return array(
		'facts' => array(
			srvi_row( __( 'Web server', 'server-inspector' ), $type ),
			srvi_row( __( 'CDN in front', 'server-inspector' ), $cdn ? $cdn : __( 'none detected', 'server-inspector' ) ),
			srvi_row( __( 'Active page cache', 'server-inspector' ), $page ? $page : __( 'none', 'server-inspector' ) ),
			srvi_row( __( 'Persistent object cache', 'server-inspector' ), srvi_yes( wp_using_ext_object_cache() ) ),
			srvi_row( __( 'Servers answering', 'server-inspector' ), __( 'run the probe', 'server-inspector' ) ),
		),
		'tips'  => $tips,
	);
}

function srvi_logs() {
	$out   = array();
	$files = array();
	$el    = ini_get( 'error_log' );
	if ( $el ) {
		$files[ __( 'PHP error log', 'server-inspector' ) ] = $el;
	}
	if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
		$files['WP_DEBUG_LOG'] = is_string( WP_DEBUG_LOG ) ? WP_DEBUG_LOG : WP_CONTENT_DIR . '/debug.log';
	} elseif ( file_exists( WP_CONTENT_DIR . '/debug.log' ) ) {
		$files['wp-content/debug.log'] = WP_CONTENT_DIR . '/debug.log';
	}
	foreach ( $files as $label => $f ) {
		$entry = array(
			'label' => $label,
			'path'  => $f,
			'info'  => '',
			'tail'  => null,
		);
		if ( ! @is_readable( $f ) || ! @is_file( $f ) ) { // phpcs:ignore
			$entry['info'] = __( 'not readable from PHP', 'server-inspector' );
		} else {
			$size          = filesize( $f );
			$entry['info'] = srvi_bytes( $size ) . ' · ' . __( 'changed', 'server-inspector' ) . ' ' . srvi_date( filemtime( $f ) );
			$fh            = fopen( $f, 'rb' ); // phpcs:ignore
			$len           = 40000;
			if ( $size > $len ) {
				fseek( $fh, -$len, SEEK_END );
			}
			$lines = explode( "\n", trim( (string) fread( $fh, $len ) ) ); // phpcs:ignore
			fclose( $fh ); // phpcs:ignore
			if ( $size > $len ) {
				array_shift( $lines );
			}
			$entry['tail'] = implode( "\n", array_slice( $lines, -150 ) );
		}
		$out[] = $entry;
	}
	return $out;
}

/** The whole report. */
function srvi_report() {
	$sections = array(
		'server'    => array( __( 'Server', 'server-inspector' ), srvi_section_server() ),
		'request'   => array( __( 'Request path', 'server-inspector' ), srvi_section_request() ),
		'webserver' => array( __( 'Web server', 'server-inspector' ), srvi_section_webserver() ),
		'php'       => array( 'PHP', srvi_section_php() ),
		'opcache'   => array( 'OPcache', srvi_section_opcache() ),
		'cache'     => array( __( 'Caching', 'server-inspector' ), srvi_section_cache() ),
		'wordpress' => array( 'WordPress', srvi_section_wordpress() ),
		'sitemaps'  => array( __( 'Sitemaps and indexing', 'server-inspector' ), srvi_section_sitemaps() ),
		'database'  => array( __( 'Database', 'server-inspector' ), srvi_section_database() ),
	);
	$sections['thisrequest'] = array( __( 'This request', 'server-inspector' ), srvi_section_this_request() );
	return array(
		'generated' => gmdate( 'c' ),
		'site'      => home_url(),
		'plugin'    => SRVI_VERSION,
		'node'      => srvi_node(),
		'sections'  => $sections,
		'advice'    => srvi_cache_advice(),
		'htaccess'  => srvi_htaccess(),
		'logs'      => srvi_logs(),
		'leftovers' => srvi_cache_leftovers(),
	);
}

/** Flagged rows, problems first. */
function srvi_findings( $report ) {
	$out = array();
	foreach ( $report['sections'] as $key => $sec ) {
		foreach ( $sec[1] as $i => $r ) {
			if ( $r['flag'] ) {
				$out[] = array(
					'flag'    => $r['flag'],
					'section' => $sec[0],
					'label'   => $r['label'],
					'note'    => $r['note'],
					'anchor'  => 'srvi-' . $key . '-' . $i,
					'sec'     => $key,
					'id'      => $key . '|' . $r['label'],
				);
			}
		}
	}
	usort(
		$out,
		function ( $a, $b ) {
			return ( 'problem' === $a['flag'] ? 0 : 1 ) - ( 'problem' === $b['flag'] ? 0 : 1 );
		}
	);
	return $out;
}

/** Findings this user has hidden: list of finding ids. */
function srvi_hidden_findings() {
	$h = get_user_meta( get_current_user_id(), 'srvi_hidden_findings', true );
	return is_array( $h ) ? array_values( array_map( 'strval', $h ) ) : array();
}

/** Short facts for the top of the page. */
function srvi_overview( $report ) {
	global $wpdb, $wp_version;
	$n     = $report['node'];
	$st    = srvi_call( 'opcache_get_status', false );
	$page  = srvi_active_page_cache();
	$cdn   = srvi_cdn();
	$host  = defined( 'DB_HOST' ) ? (string) DB_HOST : '';
	$local = (bool) preg_match( '/^(localhost|127\.0\.0\.1|::1)(:|$)|\.sock$/', $host );
	return array(
		array( __( 'Server', 'server-inspector' ), $n['host'] . ( @file_exists( '/.dockerenv' ) ? ' · Docker' : '' ) ), // phpcs:ignore
		array( __( 'Web server', 'server-inspector' ), srvi_web_server_type() . ' · ' . PHP_SAPI ),
		array( 'PHP', PHP_VERSION . ' · ' . ini_get( 'memory_limit' ) ),
		array( 'WordPress', $wp_version ),
		array( __( 'Database', 'server-inspector' ), ( method_exists( $wpdb, 'db_server_info' ) ? preg_replace( '/-.*$/', '', $wpdb->db_server_info() ) . ' · ' : '' ) . ( $local ? __( 'same machine', 'server-inspector' ) : __( 'separate server', 'server-inspector' ) ) ),
		array( __( 'In front', 'server-inspector' ), $cdn ? $cdn : ( srvi_server( 'HTTP_X_FORWARDED_FOR' ) ? __( 'a proxy', 'server-inspector' ) : __( 'nothing detected', 'server-inspector' ) ) ),
		array( __( 'Page cache', 'server-inspector' ), $page ? $page : __( 'none', 'server-inspector' ) ),
		array( __( 'Object cache', 'server-inspector' ), wp_using_ext_object_cache() ? __( 'persistent', 'server-inspector' ) : __( 'per request only', 'server-inspector' ) ),
		array( 'OPcache', is_array( $st ) && ! empty( $st['opcache_enabled'] ) ? ( ini_get( 'opcache.validate_timestamps' ) ? __( 'on', 'server-inspector' ) : __( 'on · never checks files', 'server-inspector' ) ) : __( 'off', 'server-inspector' ) ),
		array( __( 'Servers answering', 'server-inspector' ), __( 'not probed yet', 'server-inspector' ), 'srvi-servers-fact' ),
	);
}

/* =========================================================================
 * AJAX and admin-post handlers
 * ====================================================================== */

function srvi_check_ajax() {
	check_ajax_referer( 'srvi', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'forbidden', 403 );
	}
}

add_action(
	'wp_ajax_srvi_probe',
	function () {
		srvi_check_ajax();
		$st = srvi_call( 'opcache_get_status', false );
		wp_send_json_success(
			array(
				'node'    => srvi_node(),
				'plugin'  => SRVI_VERSION . '; ' . srvi_plugin_hash(),
				'theme'   => srvi_theme_fingerprint(),
				'opcache' => is_array( $st ) && isset( $st['opcache_statistics'] ) ? array(
					'start'        => $st['opcache_statistics']['start_time'],
					'last_restart' => $st['opcache_statistics']['last_restart_time'],
				) : null,
			)
		);
	}
);

add_action(
	'wp_ajax_srvi_opcache_reset',
	function () {
		srvi_check_ajax();
		$ok = function_exists( 'opcache_reset' ) ? (bool) srvi_call( 'opcache_reset' ) : false;
		wp_send_json_success(
			array(
				'node' => srvi_node(),
				'ok'   => $ok,
			)
		);
	}
);

add_action(
	'wp_ajax_srvi_hide_finding',
	function () {
		srvi_check_ajax();
		$id   = isset( $_POST['id'] ) ? substr( sanitize_text_field( wp_unslash( $_POST['id'] ) ), 0, 200 ) : '';
		$hide = ! empty( $_POST['hide'] );
		if ( '' === $id ) {
			wp_send_json_error( 'no id', 400 );
		}
		$list = array_diff( srvi_hidden_findings(), array( $id ) );
		if ( $hide ) {
			$list[] = $id;
		}
		update_user_meta( get_current_user_id(), 'srvi_hidden_findings', array_slice( array_values( $list ), -200 ) );
		wp_send_json_success( array( 'hidden' => $hide ) );
	}
);

add_action(
	'wp_ajax_srvi_cleanup',
	function () {
		srvi_check_ajax();
		$asked   = isset( $_POST['paths'] ) && is_array( $_POST['paths'] ) ? array_map( 'strval', wp_unslash( $_POST['paths'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared against a fixed list below.
		$allowed = array();
		foreach ( srvi_cache_leftovers() as $l ) {
			$allowed[ $l['rel'] ] = true;
		}
		$results = array();
		foreach ( $asked as $rel ) {
			if ( ! isset( $allowed[ $rel ] ) ) {
				$results[] = array(
					'path'  => $rel,
					'ok'    => false,
					'files' => 0,
					'error' => __( 'not on this server, or no longer a leftover', 'server-inspector' ),
				);
				continue;
			}
			list( $n, $err ) = srvi_delete_path( WP_CONTENT_DIR . '/' . $rel );
			$results[]       = array(
				'path'  => $rel,
				'ok'    => '' === $err,
				'files' => $n,
				'error' => $err,
			);
		}
		wp_send_json_success(
			array(
				'node'    => srvi_node(),
				'results' => $results,
			)
		);
	}
);

add_action(
	'admin_post_srvi_phpinfo',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to see this page.', 'server-inspector' ) );
		}
		check_admin_referer( 'srvi_phpinfo' );
		phpinfo();
		exit;
	}
);

/* =========================================================================
 * Admin page
 * ====================================================================== */

add_action(
	'admin_menu',
	function () {
		$hook = add_management_page( __( 'Xy Server Inspector', 'server-inspector' ), __( 'Xy Server Inspector', 'server-inspector' ), 'manage_options', SRVI_SLUG, 'srvi_render' );
		add_action(
			'admin_enqueue_scripts',
			function ( $current ) use ( $hook ) {
				if ( $current !== $hook ) {
					return;
				}
				$base = plugin_dir_url( SRVI_FILE ) . 'assets/';
				$dir  = plugin_dir_path( SRVI_FILE ) . 'assets/';
				wp_enqueue_style( 'srvi-admin', $base . 'admin.css', array(), SRVI_VERSION . '-' . filemtime( $dir . 'admin.css' ) );
				wp_enqueue_script( 'srvi-admin', $base . 'admin.js', array(), SRVI_VERSION . '-' . filemtime( $dir . 'admin.js' ), true );
			}
		);
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( SRVI_FILE ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'tools.php?page=' . SRVI_SLUG ) ) . '">' . esc_html__( 'Open', 'server-inspector' ) . '</a>' );
		return $links;
	}
);

require_once plugin_dir_path( SRVI_FILE ) . 'includes/admin-page.php';
