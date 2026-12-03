<?php
/**
 * Xy Server Inspector admin page: one view at a time, chosen in the sidebar.
 *
 * @package Server_Inspector
 */

defined( 'ABSPATH' ) || exit;

/** Number of list items shown before "Show all". */
const SRVI_LIST_LIMIT = 8;

/** Inline SVG icons (stroke, currentColor). */
function srvi_icon( $name, $size = 20 ) {
	$paths = array(
		'server' => '<path d="M19 4H5C4.06812 4 3.60218 4 3.23463 4.15224C2.74458 4.35523 2.35523 4.74458 2.15224 5.23463C2 5.60218 2 6.06812 2 7C2 7.93188 2 8.39782 2.15224 8.76537C2.35523 9.25542 2.74458 9.64477 3.23463 9.84776C3.60218 10 4.06812 10 5 10H19C19.9319 10 20.3978 10 20.7654 9.84776C21.2554 9.64477 21.6448 9.25542 21.8478 8.76537C22 8.39782 22 7.93188 22 7C22 6.06812 22 5.60218 21.8478 5.23463C21.6448 4.74458 21.2554 4.35523 20.7654 4.15224C20.3978 4 19.9319 4 19 4Z"/><path d="M19 14H5C4.06812 14 3.60218 14 3.23463 14.1522C2.74458 14.3552 2.35523 14.7446 2.15224 15.2346C2 15.6022 2 16.0681 2 17C2 17.9319 2 18.3978 2.15224 18.7654C2.35523 19.2554 2.74458 19.6448 3.23463 19.8478C3.60218 20 4.06812 20 5 20H19C19.9319 20 20.3978 20 20.7654 19.8478C21.2554 19.6448 21.6448 19.2554 21.8478 18.7654C22 18.3978 22 17.9319 22 17C22 16.0681 22 15.6022 21.8478 15.2346C21.6448 14.7446 21.2554 14.3552 20.7654 14.1522C20.3978 14 19.9319 14 19 14Z"/><path d="M6.125 7H6M6.25 7C6.25 7.13807 6.13807 7.25 6 7.25C5.86193 7.25 5.75 7.13807 5.75 7C5.75 6.86193 5.86193 6.75 6 6.75C6.13807 6.75 6.25 6.86193 6.25 7Z"/><path d="M10.125 7H10M10.25 7C10.25 7.13807 10.1381 7.25 10 7.25C9.86193 7.25 9.75 7.13807 9.75 7C9.75 6.86193 9.86193 6.75 10 6.75C10.1381 6.75 10.25 6.86193 10.25 7Z"/><path d="M6.125 17H6M6.25 17C6.25 17.1381 6.13807 17.25 6 17.25C5.86193 17.25 5.75 17.1381 5.75 17C5.75 16.8619 5.86193 16.75 6 16.75C6.13807 16.75 6.25 16.8619 6.25 17Z"/><path d="M10.125 17H10M10.25 17C10.25 17.1381 10.1381 17.25 10 17.25C9.86193 17.25 9.75 17.1381 9.75 17C9.75 16.8619 9.86193 16.75 10 16.75C10.1381 16.75 10.25 16.8619 10.25 17Z"/>',
		'info'   => '<circle cx="12" cy="11.9999" r="10"/><path d="M12 15.9999L12 11.9999"/><path d="M11.875 8.24994L12 8.24994M11.75 8.24994C11.75 8.11187 11.8619 7.99994 12 7.99994C12.1381 7.99994 12.25 8.11187 12.25 8.24994C12.25 8.38801 12.1381 8.49994 12 8.49994C11.8619 8.49994 11.75 8.38801 11.75 8.24994Z"/>',
		'eye'    => '<path d="M2 8C2 8 6.47715 3 12 3C17.5228 3 22 8 22 8"/><path d="M21.544 13.045C21.848 13.4713 22 13.6845 22 14C22 14.3155 21.848 14.5287 21.544 14.955C20.1779 16.8706 16.6892 21 12 21C7.31078 21 3.8221 16.8706 2.45604 14.955C2.15201 14.5287 2 14.3155 2 14C2 13.6845 2.15201 13.4713 2.45604 13.045C3.8221 11.1294 7.31078 7 12 7C16.6892 7 20.1779 11.1294 21.544 13.045Z"/><path d="M15 14C15 12.3431 13.6569 11 12 11C10.3431 11 9 12.3431 9 14C9 15.6569 10.3431 17 12 17C13.6569 17 15 15.6569 15 14Z"/>',
		'eyeoff' => '<path d="M6.43385 6.51953C4.22009 7.89049 2.93281 9.86457 2.31858 11.0339C2.10621 11.4382 2.00003 11.6403 2 12.0082C1.99997 12.3761 2.10584 12.5777 2.3176 12.981C3.32862 14.9066 6.16702 19.0195 11.9669 19.0195C14.2454 19.0195 16.0669 18.3848 17.5 17.4972"/><path d="M9.87868 9.87868C9.33579 10.4216 9 11.1716 9 12C9 13.6569 10.3431 15 12 15C12.8284 15 13.5784 14.6642 14.1213 14.1213"/><path d="M2 2L22 22"/><path d="M10 5.14847C10.5934 5.05255 11.224 5 11.8936 5C17.7747 5 20.6528 9.05385 21.6779 10.9517C21.8927 11.3492 22 11.548 22 11.9106C22 12.2733 21.8921 12.4727 21.6765 12.8717C21.3678 13.4428 20.8916 14.2085 20.2167 15"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="srvi-icon srvi-icon-' . esc_attr( $name ) . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="' . (int) $size . '" height="' . (int) $size . '" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/** Status marker. Problem: red dot plus the word. Check: amber info icon, the word for screen readers and on hover. */
function srvi_flag_html( $flag ) {
	if ( 'problem' === $flag ) {
		return '<span class="srvi-flag srvi-flag-problem"><span class="srvi-dot" aria-hidden="true"></span>' . esc_html__( 'Problem', 'server-inspector' ) . '</span>';
	}
	if ( 'check' === $flag ) {
		return '<span class="srvi-flag srvi-flag-check" title="' . esc_attr__( 'To check', 'server-inspector' ) . '">' . srvi_icon( 'info', 18 ) . '<span class="screen-reader-text">' . esc_html__( 'To check', 'server-inspector' ) . '</span></span>';
	}
	return '';
}

/** Problem and check counts for the sidebar. */
function srvi_nav_count_html( $p, $c ) {
	$out = '';
	if ( $p ) {
		$out .= '<span class="srvi-flag-problem"><span class="srvi-dot" aria-hidden="true"></span>' . (int) $p . '<span class="screen-reader-text"> ' . esc_html__( 'problems', 'server-inspector' ) . '</span></span>';
	}
	if ( $c ) {
		$out .= '<span class="srvi-flag-check">' . srvi_icon( 'info', 14 ) . (int) $c . '<span class="screen-reader-text"> ' . esc_html__( 'to check', 'server-inspector' ) . '</span></span>';
	}
	return $out;
}

/** One finding in the Findings or Hidden list. */
function srvi_finding_html( $f, $hidden ) {
	$target = $f['sec'] . '/' . $f['anchor'];
	$name   = $f['section'] . ' › ' . $f['label'];
	/* translators: %s: finding name */
	$aria = sprintf( $hidden ? __( 'Show again: %s', 'server-inspector' ) : __( 'Hide: %s', 'server-inspector' ), $name );
	$out  = '<li class="srvi-row-' . esc_attr( $f['flag'] ) . '" data-id="' . esc_attr( $f['id'] ) . '" data-sec="' . esc_attr( $f['sec'] ) . '" data-flag="' . esc_attr( $f['flag'] ) . '" data-name="' . esc_attr( $name ) . '">';
	$out .= srvi_flag_html( $f['flag'] );
	$out .= '<div><a href="#' . esc_attr( $target ) . '"><span class="srvi-crumb">' . esc_html( $f['section'] ) . '</span> ' . esc_html( $f['label'] ) . '</a>';
	if ( $f['note'] ) {
		$out .= '<p class="srvi-note">' . esc_html( $f['note'] ) . '</p>';
	}
	$out .= '</div>';
	$out .= '<button type="button" class="srvi-eye" aria-label="' . esc_attr( $aria ) . '" title="' . esc_attr( $hidden ? __( 'Show again', 'server-inspector' ) : __( 'Hide', 'server-inspector' ) ) . '">' . srvi_icon( $hidden ? 'eye' : 'eyeoff', 20 ) . '</button>';
	return $out . '</li>';
}

/** A value: plain text, or a list that folds after SRVI_LIST_LIMIT items. */
function srvi_render_value( $v ) {
	if ( is_array( $v ) ) {
		$v = array_values( array_map( 'strval', $v ) );
		if ( ! $v ) {
			return '<span class="srvi-muted">–</span>';
		}
		$short = max( array_map( 'strlen', $v ) ) <= 40 && count( $v ) > 4;
		$cls   = 'srvi-list' . ( $short ? ' srvi-list-cols' : '' );
		$li    = function ( $items ) {
			return implode(
				'',
				array_map(
					function ( $x ) {
						return '<li>' . esc_html( $x ) . '</li>';
					},
					$items
				)
			);
		};
		if ( count( $v ) <= SRVI_LIST_LIMIT + 2 ) {
			return '<ul class="' . $cls . '">' . $li( $v ) . '</ul>';
		}
		return '<ul class="' . $cls . '">' . $li( array_slice( $v, 0, SRVI_LIST_LIMIT ) ) . '</ul>'
			. '<details class="srvi-more"><summary>'
			/* translators: %d: number of items */
			. esc_html( sprintf( __( 'Show all %d', 'server-inspector' ), count( $v ) ) )
			. '</summary><ul class="' . $cls . '">' . $li( array_slice( $v, SRVI_LIST_LIMIT ) ) . '</ul></details>';
	}
	$v = (string) $v;
	if ( strlen( $v ) > 160 || false !== strpos( $v, "\n" ) ) {
		return '<pre class="srvi-code">' . esc_html( $v ) . '</pre>';
	}
	return '' === $v ? '<span class="srvi-muted">–</span>' : esc_html( $v );
}

/** Opens a panel. */
function srvi_panel_open( $title, $meta = '', $id = '' ) {
	echo '<section class="srvi-panel"' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '>';
	echo '<header class="srvi-panel-head"><h2>' . esc_html( $title ) . '</h2>';
	if ( '' !== $meta ) {
		echo '<p class="srvi-panel-meta">' . $meta . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- callers escape.
	}
	echo '</header>';
}

/** Rows of one report section as a label/value table. */
function srvi_rows_table( $key, $rows, $value_ids = array() ) {
	echo '<table class="srvi-table"><tbody>';
	foreach ( $rows as $i => $r ) {
		$id   = $key ? 'srvi-' . $key . '-' . $i : '';
		$cls  = $r['flag'] ? ' class="srvi-row-' . esc_attr( $r['flag'] ) . '"' : '';
		$vid  = isset( $value_ids[ $r['label'] ] ) ? ' id="' . esc_attr( $value_ids[ $r['label'] ] ) . '"' : '';
		echo '<tr' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . $cls . ' tabindex="-1">'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<th scope="row">' . esc_html( $r['label'] ) . '</th>';
		echo '<td><div class="srvi-value"' . $vid . '>' . srvi_render_value( $r['value'] ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		if ( $r['note'] ) {
			echo '<p class="srvi-note">' . esc_html( $r['note'] ) . '</p>';
		}
		echo '</td><td class="srvi-col-flag">' . srvi_flag_html( $r['flag'] ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</tbody></table>';
}

/** Leftover cache files panel with the delete button. */
function srvi_render_leftovers( $leftovers ) {
	srvi_panel_open(
		__( 'Leftover cache files', 'server-inspector' ),
		esc_html__( 'Folders and settings that cache plugins leave in wp-content after they are deleted.', 'server-inspector' ),
		'srvi-leftovers'
	);
	if ( ! $leftovers ) {
		echo '<p class="srvi-empty">' . esc_html__( 'None. Files of cache plugins that are still installed, even inactive ones, are not listed: delete the plugin under Plugins first.', 'server-inspector' ) . '</p></section>';
		return;
	}
	echo '<table class="srvi-grid srvi-leftovers"><thead><tr>';
	echo '<th scope="col">' . esc_html__( 'Path', 'server-inspector' ) . '</th>';
	echo '<th scope="col">' . esc_html__( 'Left by', 'server-inspector' ) . '</th>';
	echo '<th scope="col">' . esc_html__( 'Contents', 'server-inspector' ) . '</th>';
	echo '<th scope="col">' . esc_html__( 'Result', 'server-inspector' ) . '</th>';
	echo '</tr></thead><tbody>';
	foreach ( $leftovers as $l ) {
		echo '<tr data-leftover="' . esc_attr( $l['rel'] ) . '">';
		echo '<td><code>wp-content/' . esc_html( $l['rel'] ) . '</code></td>';
		echo '<td>' . esc_html( $l['plugin'] ) . '</td>';
		echo '<td>' . esc_html( $l['stats'] ) . '</td>';
		echo '<td class="srvi-leftover-result"><span class="srvi-muted">–</span></td>';
		echo '</tr>';
	}
	echo '</tbody></table>';
	echo '<div class="srvi-panel-body srvi-panel-foot">';
	echo '<p>' . esc_html__( 'These plugins are no longer installed, so nothing uses these files. Deleting them can’t be undone, but a cache plugin rebuilds its files if you install it again. With several servers, each click reaches one of them: run it until every server reports nothing left.', 'server-inspector' ) . '</p>';
	echo '<div class="srvi-controls"><button type="button" class="button srvi-button-danger" id="srvi-cleanup">' . esc_html__( 'Delete leftover files…', 'server-inspector' ) . '</button>';
	echo '<span class="srvi-progress" id="srvi-cleanup-progress" role="status" aria-live="polite"></span></div>';
	echo '</div></section>';
}

function srvi_render() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$report   = srvi_report();
	$findings = srvi_findings( $report );
	$overview = srvi_overview( $report );
	list( , $sitemap_url ) = srvi_sitemap_provider();
	$home = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	$home = $home ? $home : '/';
	$urls = array( $home, $home . 'robots.txt' );
	if ( $sitemap_url ) {
		$urls[] = (string) wp_parse_url( $sitemap_url, PHP_URL_PATH );
	}
	$urls[] = $home . 'srvi-not-found-' . wp_generate_password( 6, false, false ) . '/';

	$hidden_ids = array_flip( srvi_hidden_findings() );
	$shown      = array();
	$hidden     = array();
	$counts     = array();
	foreach ( $report['sections'] as $key => $sec ) {
		$counts[ $key ] = array( 0, 0 );
	}
	foreach ( $findings as $f ) {
		if ( isset( $hidden_ids[ $f['id'] ] ) ) {
			$hidden[] = $f;
			continue;
		}
		$shown[] = $f;
		++$counts[ $f['sec'] ][ 'problem' === $f['flag'] ? 0 : 1 ];
	}
	$problems = 0;
	foreach ( $counts as $c ) {
		$problems += $c[0];
	}
	$checks = count( $shown ) - $problems;

	$groups = array(
		__( 'Summary', 'server-inspector' ) => array(
			'overview' => array( __( 'Overview', 'server-inspector' ), array( $problems, $checks ) ),
			'probes'   => array( __( 'Live probes', 'server-inspector' ), null ),
		),
		__( 'Report', 'server-inspector' )  => array(),
		__( 'Decide', 'server-inspector' )  => array(
			'advice' => array( __( 'Choosing a cache', 'server-inspector' ), null ),
		),
		__( 'Files', 'server-inspector' )   => array(
			'logs' => array( __( 'Error logs', 'server-inspector' ), null ),
		),
	);
	foreach ( $report['sections'] as $key => $sec ) {
		$groups[ __( 'Report', 'server-inspector' ) ][ $key ] = array( $sec[0], $counts[ $key ] );
	}
	if ( null !== $report['htaccess']['content'] ) {
		$groups[ __( 'Files', 'server-inspector' ) ]['htaccess'] = array( '.htaccess', null );
	}

	$cfg = array(
		'ajax'   => admin_url( 'admin-ajax.php' ),
		'nonce'  => wp_create_nonce( 'srvi' ),
		'token'  => srvi_token(),
		'report' => $report,
		'icons'  => array(
			'eye'    => srvi_icon( 'eye', 20 ),
			'eyeoff' => srvi_icon( 'eyeoff', 20 ),
			'info14' => srvi_icon( 'info', 14 ),
		),
		'i18n'   => array(
			/* translators: 1: current request, 2: total */
			'request'      => __( 'Request %1$d of %2$d', 'server-inspector' ),
			'stopped'      => __( 'Stopped.', 'server-inspector' ),
			/* translators: %d: requests */
			'oneServer'    => __( 'One server answered all %d requests.', 'server-inspector' ),
			/* translators: 1: servers, 2: requests */
			'manyServers'  => __( '%1$d servers answered %2$d requests. Per-server caches and files can differ between them.', 'server-inspector' ),
			'differs'      => __( 'The theme’s functions.php differs between servers: their files are not in sync.', 'server-inspector' ),
			'stale'        => __( 'At least one server runs an outdated functions.php from OPcache.', 'server-inspector' ),
			/* translators: %d: failed requests */
			'failed'       => __( '%d requests failed.', 'server-inspector' ),
			/* translators: 1: requests, 2: not 200, 3: without header */
			'urlsDone'     => __( '%1$d requests, %2$d not answered with 200, %3$d without the WordPress header.', 'server-inspector' ),
			'noHeader'     => __( 'no WordPress header', 'server-inspector' ),
			'redirect'     => __( 'redirect', 'server-inspector' ),
			'confirmReset' => __( 'Clear OPcache on the server that answers? Pages are a little slower while it fills again.', 'server-inspector' ),
			'resetOk'      => __( 'cleared', 'server-inspector' ),
			'resetNo'      => __( 'refused (OPcache off, or opcache.restrict_api)', 'server-inspector' ),
			'copied'       => __( 'Copied to the clipboard.', 'server-inspector' ),
			'copyFailed'   => __( 'Copy failed. Use Download instead.', 'server-inspector' ),
			/* translators: %d: servers */
			'servers'      => __( '%d (probed)', 'server-inspector' ),
			/* translators: %s: search text */
			'noMatch'      => __( 'No row matches “%s”.', 'server-inspector' ),
			/* translators: %d: rows */
			'matches'      => __( '%d matching rows', 'server-inspector' ),
			'probeNodes'   => __( 'Which server answers:', 'server-inspector' ),
			'probeUrls'    => __( 'What visitors get:', 'server-inspector' ),
			'confirmCleanup' => __( 'Delete these files and folders on the server that answers? This can’t be undone.', 'server-inspector' ),
			/* translators: %d: files */
			'deleted'      => __( 'deleted · %d files', 'server-inspector' ),
			/* translators: 1: host, 2: address */
			'cleanupDone'  => __( 'Done on %1$s (%2$s). Reload the page to check the report.', 'server-inspector' ),
			'working'      => __( 'Deleting…', 'server-inspector' ),
			/* translators: %d: problems */
			'oneProblem'   => _n( '%d problem', '%d problems', 1, 'server-inspector' ),
			/* translators: %d: problems */
			'manyProblems' => _n( '%d problem', '%d problems', 2, 'server-inspector' ),
			/* translators: %d: rows to check */
			'oneCheck'     => _n( '%d setting to check', '%d settings to check', 1, 'server-inspector' ),
			/* translators: %d: rows to check */
			'manyChecks'   => _n( '%d setting to check', '%d settings to check', 2, 'server-inspector' ),
			'allClear'     => __( 'Nothing stands out', 'server-inspector' ),
			/* translators: %s: finding name */
			'hideLabel'    => __( 'Hide: %s', 'server-inspector' ),
			/* translators: %s: finding name */
			'showLabel'    => __( 'Show again: %s', 'server-inspector' ),
			'hide'         => __( 'Hide', 'server-inspector' ),
			'show'         => __( 'Show again', 'server-inspector' ),
			'problems'     => __( 'problems', 'server-inspector' ),
			'toCheck'      => __( 'to check', 'server-inspector' ),
			'hideFailed'   => __( 'Could not save. Reload the page and try again.', 'server-inspector' ),
			'colAnswers'   => __( 'Answers', 'server-inspector' ),
			'colServer'    => __( 'Server', 'server-inspector' ),
			'colWorkers'   => __( 'PHP workers', 'server-inspector' ),
			'colFunctions' => __( 'functions.php', 'server-inspector' ),
			'colOpcache'   => __( 'OPcache copy', 'server-inspector' ),
			'colPlugin'    => __( 'Plugin', 'server-inspector' ),
			'colReset'     => __( 'OPcache last reset', 'server-inspector' ),
			'colUrl'       => __( 'URL', 'server-inspector' ),
			'colStatus'    => __( 'Status', 'server-inspector' ),
			'colCdn'       => __( 'CDN cache', 'server-inspector' ),
			'colTime'      => __( 'Avg. time', 'server-inspector' ),
		),
	);

	if ( $problems ) {
		$health = 'problem';
	} elseif ( $checks ) {
		$health = 'check';
	} else {
		$health = 'ok';
	}
	?>
	<div class="wrap srvi">
		<header class="srvi-head">
			<div class="srvi-title">
				<h1><span class="srvi-logo"><?php echo srvi_icon( 'server', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php esc_html_e( 'Xy Server Inspector', 'server-inspector' ); ?></h1>
				<p class="srvi-sub">
					<?php
					/* translators: 1: host, 2: address, 3: PHP worker, 4: time */
					printf( esc_html__( '%1$s · %2$s · PHP worker %3$s · %4$s', 'server-inspector' ), '<strong>' . esc_html( $report['node']['host'] ) . '</strong>', esc_html( $report['node']['addr'] ), (int) $report['node']['pid'], esc_html( srvi_date( time() ) ) );
					?>
				</p>
			</div>
			<div class="srvi-actions">
				<button type="button" class="button" id="srvi-copy"><?php esc_html_e( 'Copy as Markdown', 'server-inspector' ); ?></button>
				<button type="button" class="button" id="srvi-download"><?php esc_html_e( 'Download JSON', 'server-inspector' ); ?></button>
				<a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=srvi_phpinfo' ), 'srvi_phpinfo' ) ); ?>"><?php esc_html_e( 'phpinfo()', 'server-inspector' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'server-inspector' ); ?></span></a>
			</div>
		</header>
		<p class="srvi-toast" id="srvi-toast" role="status" aria-live="polite"></p>

		<div class="srvi-layout">
			<nav class="srvi-nav" aria-label="<?php esc_attr_e( 'Xy Server Inspector', 'server-inspector' ); ?>">
				<div class="srvi-search">
					<label class="screen-reader-text" for="srvi-filter"><?php esc_html_e( 'Search all report rows', 'server-inspector' ); ?></label>
					<input type="search" id="srvi-filter" placeholder="<?php esc_attr_e( 'Search rows…', 'server-inspector' ); ?>" autocomplete="off">
				</div>
				<?php foreach ( $groups as $gtitle => $items ) : ?>
					<p class="srvi-nav-group"><?php echo esc_html( $gtitle ); ?></p>
					<ul>
						<?php foreach ( $items as $id => $it ) : ?>
							<li><a href="#<?php echo esc_attr( $id ); ?>" data-view="<?php echo esc_attr( $id ); ?>">
								<span class="srvi-nav-label"><?php echo esc_html( $it[0] ); ?></span>
								<?php if ( $it[1] ) : ?>
									<span class="srvi-nav-count" data-count-for="<?php echo esc_attr( $id ); ?>"><?php echo srvi_nav_count_html( $it[1][0], $it[1][1] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
								<?php endif; ?>
							</a></li>
						<?php endforeach; ?>
					</ul>
				<?php endforeach; ?>
			</nav>

			<main class="srvi-main" id="srvi-main" tabindex="-1">
				<p class="srvi-search-info" id="srvi-search-info" role="status" aria-live="polite" hidden></p>

				<div class="srvi-view" data-view="overview">
					<section class="srvi-panel srvi-health srvi-health-<?php echo esc_attr( $health ); ?>" id="srvi-health">
						<div class="srvi-health-main">
							<span class="srvi-health-icon"><?php echo srvi_icon( 'info', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<div>
								<h2 id="srvi-health-title">
									<?php
									if ( 'ok' === $health ) {
										esc_html_e( 'Nothing stands out', 'server-inspector' );
									} else {
										$parts = array();
										if ( $problems ) {
											/* translators: %d: problems */
											$parts[] = sprintf( _n( '%d problem', '%d problems', $problems, 'server-inspector' ), $problems );
										}
										if ( $checks ) {
											/* translators: %d: rows to check */
											$parts[] = sprintf( _n( '%d setting to check', '%d settings to check', $checks, 'server-inspector' ), $checks );
										}
										echo esc_html( implode( ' · ', $parts ) );
									}
									?>
								</h2>
								<p><?php esc_html_e( 'Read from this server’s settings when the page loaded. They change only when the setting changes; each finding below says what to do.', 'server-inspector' ); ?></p>
								<p class="srvi-health-probe" id="srvi-health-probe"><?php esc_html_e( 'Live probes not run yet: they show how many servers answer and what visitors get.', 'server-inspector' ); ?></p>
							</div>
						</div>
						<a class="button button-primary" href="#probes"><?php esc_html_e( 'Run live probes', 'server-inspector' ); ?></a>
					</section>

					<?php srvi_panel_open( __( 'At a glance', 'server-inspector' ) ); ?>
						<dl class="srvi-facts">
							<?php foreach ( $overview as $f ) : ?>
								<div><dt><?php echo esc_html( $f[0] ); ?></dt><dd<?php echo isset( $f[2] ) ? ' id="' . esc_attr( $f[2] ) . '"' : ''; ?>><?php echo esc_html( $f[1] ); ?></dd></div>
							<?php endforeach; ?>
						</dl>
					</section>

					<?php
					srvi_panel_open(
						__( 'Findings', 'server-inspector' ),
						esc_html__( 'Problems first. Each opens its row in the report. Hide what you have dealt with or accept.', 'server-inspector' )
					);
					?>
						<ul class="srvi-findings" id="srvi-findings-list">
							<?php
							foreach ( $shown as $f ) {
								echo srvi_finding_html( $f, false ); // phpcs:ignore WordPress.Security.EscapeOutput
							}
							?>
						</ul>
						<p class="srvi-empty" id="srvi-findings-empty"<?php echo $shown ? ' hidden' : ''; ?>><?php esc_html_e( 'Nothing to look at.', 'server-inspector' ); ?></p>
					</section>

					<section class="srvi-panel" id="srvi-hidden-panel"<?php echo $hidden ? '' : ' hidden'; ?>>
						<header class="srvi-panel-head">
							<h2><?php esc_html_e( 'Hidden findings', 'server-inspector' ); ?> <span class="srvi-muted" id="srvi-hidden-count"><?php echo (int) count( $hidden ); ?></span></h2>
							<p class="srvi-panel-meta"><?php esc_html_e( 'Not counted above. Hidden for your user only. The rows still show in the report.', 'server-inspector' ); ?></p>
						</header>
						<ul class="srvi-findings srvi-findings-hidden" id="srvi-hidden-list">
							<?php
							foreach ( $hidden as $f ) {
								echo srvi_finding_html( $f, true ); // phpcs:ignore WordPress.Security.EscapeOutput
							}
							?>
						</ul>
					</section>
				</div>

				<div class="srvi-view" data-view="probes" hidden>
					<?php srvi_panel_open( __( 'Which server answers?', 'server-inspector' ) ); ?>
						<div class="srvi-panel-body">
							<p><?php esc_html_e( 'Sends requests one after another and records which server and PHP worker answered, the theme’s functions.php as that server sees it, and whether OPcache holds an outdated copy. Several rows mean several servers; a differing column shows which one is out of step.', 'server-inspector' ); ?></p>
							<div class="srvi-controls">
								<label for="srvi-n-nodes"><?php esc_html_e( 'Requests', 'server-inspector' ); ?></label>
								<input type="number" id="srvi-n-nodes" value="30" min="1" max="200" class="small-text">
								<button type="button" class="button button-primary" id="srvi-run-nodes"><?php esc_html_e( 'Run', 'server-inspector' ); ?></button>
								<button type="button" class="button" id="srvi-stop-nodes" hidden><?php esc_html_e( 'Stop', 'server-inspector' ); ?></button>
								<span class="srvi-progress" id="srvi-nodes-progress" role="status" aria-live="polite"></span>
							</div>
						</div>
						<div id="srvi-nodes-out" class="srvi-out"></div>
					</section>

					<?php srvi_panel_open( __( 'What do visitors get?', 'server-inspector' ) ); ?>
						<div class="srvi-panel-body">
							<p><?php esc_html_e( 'Requests each URL without cookies, the way a visitor or a crawler does, through any CDN. Responses built by WordPress carry a header naming the server. A response without it came from somewhere else: a cache, the CDN, the web server, or a server where this plugin is missing.', 'server-inspector' ); ?></p>
							<label for="srvi-urls" class="srvi-label"><?php esc_html_e( 'URLs, one per line. The last one is meant to return 404.', 'server-inspector' ); ?></label>
							<textarea id="srvi-urls" rows="5" class="large-text code"><?php echo esc_textarea( implode( "\n", $urls ) ); ?></textarea>
							<div class="srvi-controls">
								<label for="srvi-n-urls"><?php esc_html_e( 'Requests per URL', 'server-inspector' ); ?></label>
								<input type="number" id="srvi-n-urls" value="10" min="1" max="100" class="small-text">
								<button type="button" class="button button-primary" id="srvi-run-urls"><?php esc_html_e( 'Run', 'server-inspector' ); ?></button>
								<button type="button" class="button" id="srvi-stop-urls" hidden><?php esc_html_e( 'Stop', 'server-inspector' ); ?></button>
								<span class="srvi-progress" id="srvi-urls-progress" role="status" aria-live="polite"></span>
							</div>
						</div>
						<div id="srvi-urls-out" class="srvi-out"></div>
					</section>

					<?php srvi_panel_open( __( 'Clear OPcache', 'server-inspector' ) ); ?>
						<div class="srvi-panel-body">
							<p><?php esc_html_e( 'Makes PHP read every file from disk again on the server that answers the click. Use it after files were changed outside the WordPress admin. Each click reaches one server; with several, click until each has answered.', 'server-inspector' ); ?></p>
							<div class="srvi-controls">
								<button type="button" class="button srvi-button-danger srvi-reset"><?php esc_html_e( 'Clear OPcache…', 'server-inspector' ); ?></button>
							</div>
							<ul class="srvi-out srvi-plain srvi-reset-out"></ul>
						</div>
					</section>
				</div>

				<?php foreach ( $report['sections'] as $key => $sec ) : ?>
					<div class="srvi-view srvi-searchable" data-view="<?php echo esc_attr( $key ); ?>" hidden>
						<?php
						$meta = '';
						if ( $counts[ $key ][0] || $counts[ $key ][1] ) {
							/* translators: 1: rows, 2: problems, 3: to check */
							$meta = esc_html( sprintf( __( '%1$d rows · %2$d problems · %3$d to check', 'server-inspector' ), count( $sec[1] ), $counts[ $key ][0], $counts[ $key ][1] ) );
						} else {
							/* translators: %d: rows */
							$meta = esc_html( sprintf( __( '%d rows · nothing flagged', 'server-inspector' ), count( $sec[1] ) ) );
						}
						srvi_panel_open( $sec[0], $meta );
						srvi_rows_table( $key, $sec[1] );
						?>
						</section>
						<?php if ( 'cache' === $key ) : ?>
							<?php srvi_render_leftovers( $report['leftovers'] ); ?>
						<?php endif; ?>
						<?php if ( 'opcache' === $key && extension_loaded( 'Zend OPcache' ) ) : ?>
							<?php srvi_panel_open( __( 'Clear OPcache', 'server-inspector' ) ); ?>
								<div class="srvi-panel-body">
									<p><?php esc_html_e( 'Makes PHP read every file from disk again on the server that answers the click. Each click reaches one server; with several, click until each has answered. Reload this page afterwards to see the new state.', 'server-inspector' ); ?></p>
									<div class="srvi-controls">
										<button type="button" class="button srvi-button-danger srvi-reset"><?php esc_html_e( 'Clear OPcache…', 'server-inspector' ); ?></button>
									</div>
									<ul class="srvi-out srvi-plain srvi-reset-out"></ul>
								</div>
							</section>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>

				<div class="srvi-view srvi-searchable" data-view="advice" hidden>
					<?php
					srvi_panel_open( __( 'Your setup', 'server-inspector' ), esc_html__( 'The facts a cache choice depends on.', 'server-inspector' ) );
					srvi_rows_table( '', $report['advice']['facts'], array( __( 'Servers answering', 'server-inspector' ) => 'srvi-servers-advice' ) );
					?>
					</section>
					<?php srvi_panel_open( __( 'What fits this setup', 'server-inspector' ) ); ?>
						<ul class="srvi-tips">
							<?php foreach ( $report['advice']['tips'] as $t ) : ?>
								<li><?php echo esc_html( $t ); ?></li>
							<?php endforeach; ?>
						</ul>
					</section>
				</div>

				<div class="srvi-view" data-view="logs" hidden>
					<?php if ( ! $report['logs'] ) : ?>
						<?php srvi_panel_open( __( 'Error logs', 'server-inspector' ) ); ?>
							<div class="srvi-panel-body">
								<p><?php esc_html_e( 'No log file is set up: error_log is empty and WP_DEBUG_LOG is off. PHP errors go to the web server’s own log or the container output, which only the host can read.', 'server-inspector' ); ?></p>
								<p><?php esc_html_e( 'To get a file, set WP_DEBUG and WP_DEBUG_LOG to true and WP_DEBUG_DISPLAY to false in wp-config.php.', 'server-inspector' ); ?></p>
							</div>
						</section>
					<?php endif; ?>
					<?php foreach ( $report['logs'] as $l ) : ?>
						<?php srvi_panel_open( $l['label'], '<code>' . esc_html( $l['path'] ) . '</code> · ' . esc_html( $l['info'] ) ); ?>
							<?php if ( null !== $l['tail'] ) : ?>
								<pre class="srvi-pre"><?php echo esc_html( '' !== $l['tail'] ? $l['tail'] : __( '(empty)', 'server-inspector' ) ); ?></pre>
							<?php endif; ?>
						</section>
					<?php endforeach; ?>
				</div>

				<?php if ( null !== $report['htaccess']['content'] ) : ?>
					<div class="srvi-view" data-view="htaccess" hidden>
						<?php
						$markers = $report['htaccess']['markers'] ? esc_html__( 'Blocks:', 'server-inspector' ) . ' ' . esc_html( implode( ', ', $report['htaccess']['markers'] ) ) : '';
						srvi_panel_open( '.htaccess', '<code>' . esc_html( $report['htaccess']['path'] ) . '</code>' . ( $markers ? ' · ' . $markers : '' ) );
						?>
							<pre class="srvi-pre"><?php echo esc_html( $report['htaccess']['content'] ); ?></pre>
						</section>
					</div>
				<?php endif; ?>

				<p class="srvi-empty-search" id="srvi-nomatch" hidden></p>

				<footer class="srvi-foot">
					<?php
					/* translators: 1: version, 2: author link */
					printf( esc_html__( 'Xy Server Inspector %1$s by %2$s', 'server-inspector' ), esc_html( SRVI_VERSION ), '<a href="https://www.martinaberastegue.com" target="_blank" rel="noopener">Martin Aberastegue</a>' );
					?>
				</footer>
			</main>
		</div>
	</div>
	<script>
	window.SRVI = <?php
		$json = wp_json_encode( $cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE );
		echo $json ? $json : '{"report":{"node":{},"sections":{}},"i18n":{}}'; // phpcs:ignore WordPress.Security.EscapeOutput
	?>;
	</script>
	<?php
}
