<?php
/**
 * Plugin Name:       Where Data Goes
 * Description:       Finds outside services your site sends data to, and shows the country each company is based in: what visitors' browsers load, what your server contacts, and where your email goes. For data sovereignty and privacy checks.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Karaitiana Taiuru
 * Author URI:        https://www.taiuru.co.nz/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       where-data-goes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Where_Data_Goes {

	const VERSION  = '1.0.0';
	const LOG      = 'wherdago_server_log'; // Outgoing requests made by the server.
	const SCAN     = 'wherdago_page_scan';  // Last page scan results.
	const MAX_HOST = 300;

	private static $pending = array(); // Requests seen during this page load, saved at shutdown.
	private static $services = null;

	public static function init() {
		add_action( 'http_api_debug', array( __CLASS__, 'record_request' ), 10, 5 );
		add_action( 'phpmailer_init', array( __CLASS__, 'record_mail' ), 999 );
		add_action( 'shutdown', array( __CLASS__, 'save_log' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_ajax_wherdago_fetch_page', array( __CLASS__, 'ajax_fetch_page' ) );
		add_action( 'wp_ajax_wherdago_save_scan', array( __CLASS__, 'ajax_save_scan' ) );
		add_action( 'admin_post_wherdago_clear', array( __CLASS__, 'clear' ) );
		add_action( 'admin_post_wherdago_csv', array( __CLASS__, 'csv' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( __CLASS__, 'action_links' ) );
		add_shortcode( 'where_data_goes', array( __CLASS__, 'shortcode' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_policy_text' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'public_css' ) );
		register_uninstall_hook( __FILE__, array( __CLASS__, 'uninstall' ) );
	}

	public static function uninstall() {
		delete_option( self::LOG );
		delete_option( self::SCAN );
		delete_option( self::PUBLIC_OPTS );
	}

	/* ---------- Public page settings ---------- */

	const PUBLIC_OPTS = 'wherdago_public';

	public static function public_opts() {
		$o = get_option( self::PUBLIC_OPTS, array() );
		$o = is_array( $o ) ? $o : array();
		return array(
			'server'  => isset( $o['server'] ) ? (int) $o['server'] : 1,
			'email'   => isset( $o['email'] ) ? (int) $o['email'] : 1,
			'unknown' => isset( $o['unknown'] ) ? (int) $o['unknown'] : 0,
			'hidden'  => isset( $o['hidden'] ) && is_array( $o['hidden'] ) ? $o['hidden'] : array(),
		);
	}

	public static function register_settings() {
		register_setting(
			'wherdago_public',
			self::PUBLIC_OPTS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_public_opts' ),
			)
		);
	}

	/**
	 * Sanitise the public list settings. WordPress can run this twice on the first save, so the
	 * hidden addresses may arrive as text from the form or as an already sanitised array.
	 */
	public static function sanitize_public_opts( $in ) {
		$in     = is_array( $in ) ? $in : array();
		$raw    = $in['hidden'] ?? '';
		$lines  = is_array( $raw ) ? $raw : preg_split( '/[\r\n,]+/', is_scalar( $raw ) ? (string) $raw : '' );
		$hidden = array();
		foreach ( $lines as $h ) {
			$h = is_scalar( $h ) ? strtolower( trim( sanitize_text_field( (string) $h ) ) ) : '';
			if ( preg_match( '/^[a-z0-9.-]+\.[a-z]{2,}$/', $h ) ) {
				$hidden[ $h ] = $h;
			}
		}
		return array(
			'server'  => empty( $in['server'] ) ? 0 : 1,
			'email'   => empty( $in['email'] ) ? 0 : 1,
			'unknown' => empty( $in['unknown'] ) ? 0 : 1,
			'hidden'  => array_values( $hidden ),
		);
	}

	/* ---------- Recording what the server contacts ---------- */

	/** Which plugin, theme or core file made a request. */
	private static function source() {
		$plugins = wp_normalize_path( WP_PLUGIN_DIR ) . '/';
		$mu      = defined( 'WPMU_PLUGIN_DIR' ) ? wp_normalize_path( WPMU_PLUGIN_DIR ) . '/' : '';
		$themes  = wp_normalize_path( get_theme_root() ) . '/';
		$self    = wp_normalize_path( __FILE__ );
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- needed to name the plugin that made the request.
		foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 40 ) as $f ) {
			if ( empty( $f['file'] ) ) {
				continue;
			}
			$file = wp_normalize_path( $f['file'] );
			if ( $file === $self ) {
				continue;
			}
			if ( 0 === strpos( $file, $plugins ) ) {
				return 'plugin:' . strtok( substr( $file, strlen( $plugins ) ), '/' );
			}
			if ( $mu && 0 === strpos( $file, $mu ) ) {
				return 'mu-plugin:' . strtok( substr( $file, strlen( $mu ) ), '/' );
			}
			if ( 0 === strpos( $file, $themes ) ) {
				return 'theme:' . strtok( substr( $file, strlen( $themes ) ), '/' );
			}
		}
		return 'core';
	}

	private static function note( $host, $kind, $source ) {
		$host = strtolower( trim( (string) $host ) );
		if ( '' === $host || self::is_own_host( $host ) ) {
			return;
		}
		$key = $kind . '|' . $host;
		if ( ! isset( self::$pending[ $key ] ) ) {
			self::$pending[ $key ] = array( 'host' => $host, 'kind' => $kind, 'count' => 0, 'sources' => array() );
		}
		self::$pending[ $key ]['count']++;
		self::$pending[ $key ]['sources'][ $source ] = true;
	}

	public static function record_request( $response, $context, $class, $args, $url ) {
		if ( 'response' !== $context ) {
			return;
		}
		self::note( wp_parse_url( $url, PHP_URL_HOST ), 'server', self::source() );
	}

	public static function record_mail( $phpmailer ) {
		$host = ( isset( $phpmailer->Mailer ) && 'smtp' === $phpmailer->Mailer ) ? $phpmailer->Host : 'web host mail server';
		self::note( preg_replace( '/^(ssl|tls):\/\//i', '', strtok( (string) $host, ';' ) ), 'email', self::source() );
	}

	public static function save_log() {
		if ( ! self::$pending ) {
			return;
		}
		$log = get_option( self::LOG, array() );
		$log = is_array( $log ) ? $log : array();
		$now = time();
		foreach ( self::$pending as $key => $p ) {
			if ( ! isset( $log[ $key ] ) ) {
				if ( count( $log ) >= self::MAX_HOST ) {
					continue;
				}
				$log[ $key ] = array( 'host' => $p['host'], 'kind' => $p['kind'], 'count' => 0, 'first' => $now, 'last' => $now, 'sources' => array() );
			}
			$log[ $key ]['count'] += $p['count'];
			$log[ $key ]['last']   = $now;
			$log[ $key ]['sources'] = array_slice( array_unique( array_merge( $log[ $key ]['sources'], array_keys( $p['sources'] ) ) ), 0, 20 );
		}
		self::$pending = array();
		update_option( self::LOG, $log, false );
	}

	/* ---------- Helpers ---------- */

	private static function own_hosts() {
		$hosts = array();
		foreach ( array( home_url(), site_url(), content_url() ) as $u ) {
			$h = strtolower( (string) wp_parse_url( $u, PHP_URL_HOST ) );
			if ( $h ) {
				$hosts[ $h ]                                    = true;
				$hosts[ preg_replace( '/^www\./', '', $h ) ]    = true;
				$hosts[ 'www.' . preg_replace( '/^www\./', '', $h ) ] = true;
			}
		}
		return $hosts;
	}

	private static function is_own_host( $host ) {
		static $own = null;
		if ( null === $own ) {
			$own = self::own_hosts();
		}
		return isset( $own[ $host ] ) || in_array( $host, array( 'localhost', '127.0.0.1', '::1' ), true );
	}

	/** Look up a host in the list of known services (longest matching domain wins). */
	public static function service( $host ) {
		if ( null === self::$services ) {
			self::$services = include __DIR__ . '/data/services.php';
		}
		$parts = explode( '.', $host );
		for ( $i = 0; $i < count( $parts ) - 1; $i++ ) {
			$d = implode( '.', array_slice( $parts, $i ) );
			if ( isset( self::$services[ $d ] ) ) {
				$s = self::$services[ $d ];
				return array( 'service' => $s[0], 'company' => $s[1], 'country' => $s[2], 'purpose' => $s[3] );
			}
		}
		if ( 'web host mail server' === $host ) {
			return array( 'service' => 'Your web host’s mail server', 'company' => 'Your web host', 'country' => 'Where your site is hosted', 'purpose' => 'Email' );
		}
		return null;
	}

	/** Hosts a page loads from, read from its HTML: scripts, styles, fonts, images, frames, forms. */
	public static function hosts_in_html( $html ) {
		$found = array();
		$add   = function ( $url, $why ) use ( &$found ) {
			$url = html_entity_decode( trim( (string) $url ), ENT_QUOTES );
			if ( 0 === strpos( $url, '//' ) ) {
				$url = 'https:' . $url;
			}
			$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
			if ( $host && preg_match( '/^[a-z0-9.-]+\.[a-z]{2,}$/', $host ) && ! self::is_own_host( $host ) ) {
				$found[ $host ][ $why ] = true;
			}
		};
		$why_for = array( 'script' => 'Script', 'iframe' => 'Embedded frame', 'img' => 'Image', 'source' => 'Media', 'video' => 'Video', 'audio' => 'Audio', 'embed' => 'Embedded content', 'object' => 'Embedded content' );

		if ( preg_match_all( '/<(script|iframe|img|source|video|audio|embed|object)\b[^>]*>/i', $html, $tags, PREG_SET_ORDER ) ) {
			foreach ( $tags as $t ) {
				$why = $why_for[ strtolower( $t[1] ) ];
				if ( preg_match_all( '/\s(?:src|data-src|data|poster|srcset|data-srcset)\s*=\s*["\']([^"\']+)["\']/i', $t[0], $a ) ) {
					foreach ( $a[1] as $v ) {
						foreach ( preg_split( '/\s*,\s*/', $v ) as $candidate ) {
							$add( strtok( $candidate, ' ' ), $why );
						}
					}
				}
			}
		}
		if ( preg_match_all( '/<link\b[^>]*>/i', $html, $links ) ) {
			foreach ( $links[0] as $l ) {
				if ( preg_match( '/\srel\s*=\s*["\']([^"\']+)["\']/i', $l, $rel ) && preg_match( '/stylesheet|preload|preconnect|dns-prefetch|modulepreload|icon|manifest/i', $rel[1] ) && preg_match( '/\shref\s*=\s*["\']([^"\']+)["\']/i', $l, $href ) ) {
					$add( $href[1], stripos( $rel[1], 'stylesheet' ) !== false ? 'Stylesheet' : 'Preloaded or connected' );
				}
			}
		}
		if ( preg_match_all( '/<form\b[^>]*\saction\s*=\s*["\']([^"\']+)["\']/i', $html, $forms ) ) {
			foreach ( $forms[1] as $f ) {
				$add( $f, 'Form sends entries here' );
			}
		}
		// URLs inside inline scripts and styles (tag managers, fonts loaded by CSS).
		if ( preg_match_all( '/<(script|style)\b[^>]*>(.*?)<\/\1>/is', $html, $blocks, PREG_SET_ORDER ) ) {
			foreach ( $blocks as $b ) {
				if ( preg_match_all( '#(?:https?:)?\\\\?/\\\\?/([a-z0-9.-]+\.[a-z]{2,})#i', $b[2], $u ) ) {
					foreach ( $u[1] as $h ) {
						$add( 'https://' . $h . '/', 'script' === strtolower( $b[1] ) ? 'Loaded by a script' : 'Stylesheet' );
					}
				}
			}
		}
		if ( preg_match_all( '/style\s*=\s*["\'][^"\']*url\(\s*["\']?((?:https?:)?\/\/[^"\')\s]+)/i', $html, $inline ) ) {
			foreach ( $inline[1] as $u ) {
				$add( $u, 'Image' );
			}
		}
		return $found;
	}

	/* ---------- Page scan (AJAX) ---------- */

	/** Fetch a page as a logged-out visitor would see it, and list the hosts in its HTML. */
	public static function ajax_fetch_page() {
		check_ajax_referer( 'wherdago', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Not allowed.', 403 );
		}
		$url = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
		if ( ! $url || ! self::is_own_host( strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) ) ) {
			wp_send_json_error( 'Only pages on this site can be checked.' );
		}
		$res = wp_remote_get( $url, array( 'timeout' => 20, 'redirection' => 3, 'cookies' => array(), 'headers' => array( 'Cache-Control' => 'no-cache' ) ) );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( $res->get_error_message() );
		}
		$out = array();
		foreach ( self::hosts_in_html( (string) wp_remote_retrieve_body( $res ) ) as $host => $whys ) {
			$out[ $host ] = array_keys( $whys );
		}
		wp_send_json_success( $out );
	}

	public static function ajax_save_scan() {
		check_ajax_referer( 'wherdago', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Not allowed.', 403 );
		}
		$raw  = isset( $_POST['scan'] ) ? json_decode( wp_unslash( $_POST['scan'] ), true ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised field by field below.
		$scan = array( 'time' => time(), 'hosts' => array() );
		if ( is_array( $raw ) ) {
			foreach ( array_slice( $raw, 0, self::MAX_HOST, true ) as $host => $info ) {
				$host = strtolower( sanitize_text_field( (string) $host ) );
				if ( ! preg_match( '/^[a-z0-9.-]+\.[a-z]{2,}$/', $host ) || ! is_array( $info ) ) {
					continue;
				}
				$scan['hosts'][ $host ] = array(
					'whys'  => array_slice( array_map( 'sanitize_text_field', (array) ( $info['whys'] ?? array() ) ), 0, 10 ),
					'pages' => array_slice( array_map( 'esc_url_raw', (array) ( $info['pages'] ?? array() ) ), 0, 30 ),
				);
			}
		}
		update_option( self::SCAN, $scan, false );
		wp_send_json_success();
	}

	/* ---------- Report ---------- */

	public static function menu() {
		add_management_page( 'Where data goes', 'Where data goes', 'manage_options', 'where-data-goes', array( __CLASS__, 'page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'tools.php?page=where-data-goes' ) ) . '">Report</a>' );
		return $links;
	}

	/** Pages to scan: home page, recent posts and pages, and pages with forms. */
	private static function scan_urls() {
		$urls = array( home_url( '/' ) );
		foreach ( get_posts( array( 'post_type' => array( 'page', 'post' ), 'post_status' => 'publish', 'numberposts' => 15, 'orderby' => 'modified' ) ) as $p ) {
			$urls[] = get_permalink( $p );
		}
		foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 10, 's' => 'form' ) ) as $p ) {
			$urls[] = get_permalink( $p );
		}
		return array_values( array_unique( array_filter( $urls ) ) );
	}

	/** Combine everything into one row per outside host. */
	private static function rows() {
		$rows = array();
		$add  = function ( $host, $where, $detail ) use ( &$rows ) {
			if ( ! isset( $rows[ $host ] ) ) {
				$rows[ $host ] = array( 'host' => $host, 'svc' => self::service( $host ), 'where' => array(), 'detail' => array() );
			}
			$rows[ $host ]['where'][ $where ] = true;
			foreach ( (array) $detail as $d ) {
				$rows[ $host ]['detail'][ $d ] = true;
			}
		};
		$scan = get_option( self::SCAN, array() );
		foreach ( ( $scan['hosts'] ?? array() ) as $host => $info ) {
			$add( $host, 'Visitors’ browsers', $info['whys'] );
		}
		$plugins = function_exists( 'get_plugins' ) ? get_plugins() : array();
		foreach ( (array) get_option( self::LOG, array() ) as $entry ) {
			$names = array();
			foreach ( $entry['sources'] as $src ) {
				$names[] = self::source_name( $src, $plugins );
			}
			$add( $entry['host'], 'email' === $entry['kind'] ? 'Email' : 'Your server', $names );
		}
		uasort(
			$rows,
			function ( $a, $b ) {
				$ca = $a['svc'] ? $a['svc']['country'] : 'zzz';
				$cb = $b['svc'] ? $b['svc']['country'] : 'zzz';
				return array( 'New Zealand' === $ca ? 0 : 1, $ca, $a['host'] ) <=> array( 'New Zealand' === $cb ? 0 : 1, $cb, $b['host'] );
			}
		);
		return $rows;
	}

	private static function source_name( $src, $plugins ) {
		if ( 'core' === $src ) {
			return 'WordPress';
		}
		list( $type, $slug ) = array_pad( explode( ':', $src, 2 ), 2, '' );
		if ( 'theme' === $type ) {
			$t = wp_get_theme( $slug );
			return 'Theme: ' . ( $t->exists() ? $t->get( 'Name' ) : $slug );
		}
		foreach ( $plugins as $file => $data ) {
			if ( 0 === strpos( $file, $slug . '/' ) || $file === $slug ) {
				return 'Plugin: ' . $data['Name'];
			}
		}
		return ( 'mu-plugin' === $type ? 'Must-use plugin: ' : 'Plugin: ' ) . $slug;
	}

	public static function assets( $hook ) {
		if ( 'tools_page_where-data-goes' !== $hook ) {
			return;
		}
		$url = plugin_dir_url( __FILE__ );
		wp_enqueue_style( 'wherdago', $url . 'assets/wherdago.css', array(), self::VERSION );
		wp_enqueue_script( 'wherdago', $url . 'assets/wherdago.js', array(), self::VERSION, true );
		wp_add_inline_script(
			'wherdago',
			'window.wherdago=' . wp_json_encode(
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'wherdago' ),
					'urls'    => self::scan_urls(),
					'own'     => array_keys( self::own_hosts() ),
				)
			) . ';',
			'before'
		);
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$rows  = self::rows();
		$scan  = get_option( self::SCAN, array() );
		$log   = (array) get_option( self::LOG, array() );
		$first = $log ? min( array_column( $log, 'first' ) ) : 0;

		$by_country = array();
		foreach ( $rows as $r ) {
			$c                = $r['svc'] ? $r['svc']['country'] : 'Not identified';
			$by_country[ $c ] = ( $by_country[ $c ] ?? 0 ) + 1;
		}
		?>
		<div class="wrap wherdago">
			<h1>Where data goes</h1>
			<p class="wherdago-intro">The outside services found so far that your site sends data to. Some can be missed, such as those that only load after a visitor accepts cookies or clicks a button. When a visitor’s browser loads something from another site, that service receives the visitor’s IP address and which page they are on, and often sets cookies. When your server contacts a service, it may send your site’s details or content. The country shown is where the company is based, which decides whose laws can reach the data. Its servers may be elsewhere.</p>

			<div class="wherdago-scan-box">
				<h2>1. Check your pages</h2>
				<p>Loads your home page and up to 25 recent posts and pages, the way visitors see them, and lists what it finds them loading from other sites.
				<?php if ( ! empty( $scan['time'] ) ) : ?>
					Last checked <?php echo esc_html( human_time_diff( $scan['time'] ) ); ?> ago.
				<?php endif; ?></p>
				<p><button type="button" class="button button-primary" id="wherdago-scan">Check pages now</button> <span id="wherdago-status" aria-live="polite"></span></p>
				<div id="wherdago-frames" aria-hidden="true"></div>
			</div>

			<div class="wherdago-scan-box">
				<h2>2. Your server and email</h2>
				<p>Recorded automatically since <?php echo $first ? esc_html( wp_date( get_option( 'date_format' ), $first ) ) : 'the plugin was activated (nothing yet)'; ?>: outside services that WordPress, your plugins and your theme contact using WordPress’s own request functions, and the server your email is sent through. Only the service’s address is recorded, never the data sent. Leave the plugin running for a week or two to see services that only run now and then, such as updates and backups.</p>
			</div>

			<div class="wherdago-scan-box">
				<h2>3. Show visitors where their data goes</h2>
				<p>Add the shortcode <code>[where_data_goes]</code> to any page, such as your Privacy Policy, to show visitors a plain-language list of the services on this report. It updates whenever you check your pages again. In the block editor, use a <strong>Shortcode</strong> block.</p>
				<p>The public list never shows plugin or theme names or page addresses, because a list of a site’s plugins helps attackers. A suggested privacy policy section has also been added to <a href="<?php echo esc_url( admin_url( 'options-privacy.php?tab=policyguide' ) ); ?>">Settings → Privacy → Policy guide</a>.</p>
				<?php $po = self::public_opts(); ?>
				<form method="post" action="options.php">
					<?php settings_fields( 'wherdago_public' ); ?>
					<p><label><input type="checkbox" name="<?php echo esc_attr( self::PUBLIC_OPTS ); ?>[server]" value="1" <?php checked( $po['server'], 1 ); ?>> Include services our server uses</label><br>
					<label><input type="checkbox" name="<?php echo esc_attr( self::PUBLIC_OPTS ); ?>[email]" value="1" <?php checked( $po['email'], 1 ); ?>> Include the service our email is sent through</label><br>
					<label><input type="checkbox" name="<?php echo esc_attr( self::PUBLIC_OPTS ); ?>[unknown]" value="1" <?php checked( $po['unknown'], 1 ); ?>> List services that are “Not identified” by their address (otherwise they are counted, not named)</label></p>
					<p><label for="wherdago-hidden">Leave these addresses out of the public list, one per line:</label><br>
					<textarea id="wherdago-hidden" name="<?php echo esc_attr( self::PUBLIC_OPTS ); ?>[hidden]" rows="3" class="large-text code"><?php echo esc_textarea( implode( "\n", $po['hidden'] ) ); ?></textarea>
					<span class="description">For example a private backup or licence server that visitors’ data never reaches.</span></p>
					<?php submit_button( 'Save public page settings', 'secondary' ); ?>
				</form>
			</div>

			<?php if ( $rows ) : ?>
				<h2>Summary</h2>
				<p class="wherdago-summary">
				<?php
				foreach ( $by_country as $c => $n ) {
					echo '<span class="wherdago-chip' . ( 'New Zealand' === $c ? ' wherdago-nz' : ( 'Not identified' === $c ? ' wherdago-unknown' : '' ) ) . '">' . esc_html( $c ) . ': ' . (int) $n . '</span> ';
				}
				?>
				</p>
				<table class="widefat striped wherdago-table">
					<thead><tr><th>Service</th><th>Company</th><th>Based in</th><th>Used for</th><th>Who sends data</th><th>Details</th></tr></thead>
					<tbody>
					<?php foreach ( $rows as $r ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $r['svc'] ? $r['svc']['service'] : 'Unknown service' ); ?></strong><br><code><?php echo esc_html( $r['host'] ); ?></code></td>
							<td><?php echo esc_html( $r['svc'] ? $r['svc']['company'] : '—' ); ?></td>
							<td><?php echo esc_html( $r['svc'] ? $r['svc']['country'] : 'Not identified' ); ?></td>
							<td><?php echo esc_html( $r['svc'] ? $r['svc']['purpose'] : '—' ); ?></td>
							<td><?php echo esc_html( implode( ', ', array_keys( $r['where'] ) ) ); ?></td>
							<td class="wherdago-detail"><?php echo esc_html( implode( '; ', array_keys( $r['detail'] ) ) ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p>
					<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wherdago_csv' ), 'wherdago_csv' ) ); ?>">Download as a spreadsheet (CSV)</a>
					<a class="button-link-delete" style="margin-left:1em" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wherdago_clear' ), 'wherdago_clear' ) ); ?>">Clear results and start again</a>
				</p>
				<p class="description">For services marked “Not identified”, search the address to find the company. “Based in” is the company’s home country as at December 2026; check the company’s own privacy policy for where your data is stored.</p>
			<?php else : ?>
				<p><strong>No results yet.</strong> Click “Check pages now”, and come back after the site has been running for a while to see what your server contacts.</p>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function csv() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wherdago_csv' ) ) {
			wp_die( 'Not allowed.' );
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=where-data-goes-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- UTF-8 marker so macrons open correctly in Excel.
		fputcsv( $out, array( 'Address', 'Service', 'Company', 'Based in', 'Used for', 'Who sends data', 'Details' ) );
		foreach ( self::rows() as $r ) {
			$s = $r['svc'];
			fputcsv( $out, array( $r['host'], $s ? $s['service'] : 'Unknown', $s ? $s['company'] : '', $s ? $s['country'] : 'Not identified', $s ? $s['purpose'] : '', implode( ', ', array_keys( $r['where'] ) ), implode( '; ', array_keys( $r['detail'] ) ) ) );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	public static function clear() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wherdago_clear' ) ) {
			wp_die( 'Not allowed.' );
		}
		delete_option( self::LOG );
		delete_option( self::SCAN );
		wp_safe_redirect( admin_url( 'tools.php?page=where-data-goes' ) );
		exit;
	}

	/* ---------- Public page ---------- */

	public static function public_css() {
		global $post;
		if ( $post && has_shortcode( (string) $post->post_content, 'where_data_goes' ) ) {
			wp_register_style( 'wherdago-public', false, array(), self::VERSION );
			wp_enqueue_style( 'wherdago-public' );
			wp_add_inline_style( 'wherdago-public', '.wherdago-public ul{margin-left:1.2em}.wherdago-public li{margin:.35em 0}.wherdago-public .wherdago-co{opacity:.8}.wherdago-public .wherdago-note{font-size:.9em;opacity:.8}' );
		}
	}

	/** Services for the public list, grouped by where the data goes, then by service. */
	private static function public_groups() {
		$o      = self::public_opts();
		$hidden = array_flip( $o['hidden'] );
		$labels = array(
			'Visitors’ browsers' => 'When you visit this website, your browser connects to these services',
			'Your server'        => 'Our website’s server sends information to these services',
			'Email'              => 'Emails from this website are sent through',
		);
		$groups = array();
		foreach ( self::rows() as $r ) {
			if ( isset( $hidden[ $r['host'] ] ) ) {
				continue;
			}
			foreach ( array_keys( $r['where'] ) as $where ) {
				if ( ( 'Your server' === $where && ! $o['server'] ) || ( 'Email' === $where && ! $o['email'] ) ) {
					continue;
				}
				$label = $labels[ $where ] ?? $where;
				if ( ! $r['svc'] ) {
					if ( ! $o['unknown'] || 'web host mail server' === $r['host'] ) {
						$groups[ $label ]['_unknown'] = ( $groups[ $label ]['_unknown'] ?? 0 ) + 1;
						continue;
					}
					$key = $r['host'];
					$svc = array( 'service' => $r['host'], 'company' => '', 'country' => '', 'purpose' => '' );
				} else {
					$svc = $r['svc'];
					$key = $svc['service'] . '|' . $svc['company'];
				}
				$groups[ $label ][ $key ] = $svc;
			}
		}
		return $groups;
	}

	public static function shortcode() {
		$scan   = get_option( self::SCAN, array() );
		$groups = self::public_groups();
		ob_start();
		echo '<div class="wherdago-public">';
		if ( ! $groups ) {
			echo '<p>' . esc_html__( 'This list has not been prepared yet.', 'where-data-goes' ) . '</p></div>';
			return ob_get_clean();
		}

		$countries = array();
		foreach ( $groups as $items ) {
			foreach ( $items as $k => $svc ) {
				if ( '_unknown' !== $k && ! empty( $svc['country'] ) ) {
					$countries[ $svc['country'] ][ $k ] = true;
				}
			}
		}
		if ( $countries ) {
			uksort(
				$countries,
				function ( $a, $b ) {
					return array( 'New Zealand' === $a ? 0 : 1, $a ) <=> array( 'New Zealand' === $b ? 0 : 1, $b );
				}
			);
			$parts = array();
			foreach ( $countries as $c => $svcs ) {
				$n       = count( $svcs );
				$parts[] = sprintf( '%s: %d %s', $c, $n, 1 === $n ? 'service' : 'services' );
			}
			echo '<p><strong>Where the companies are based.</strong> ' . esc_html( implode( '; ', $parts ) ) . '.</p>';
		}

		foreach ( $groups as $label => $items ) {
			$unknown = $items['_unknown'] ?? 0;
			unset( $items['_unknown'] );
			echo '<h3>' . esc_html( $label ) . '</h3><ul>';
			foreach ( $items as $svc ) {
				echo '<li><strong>' . esc_html( $svc['service'] ) . '</strong>';
				if ( $svc['purpose'] ) {
					echo ', for ' . esc_html( self::lower_first( $svc['purpose'] ) );
				}
				if ( $svc['company'] ) {
					echo '. <span class="wherdago-co">' . esc_html( $svc['company'] ) . ', based in ' . esc_html( self::with_the( $svc['country'] ) ) . '.</span>';
				}
				echo '</li>';
			}
			if ( $unknown ) {
				echo '<li>' . esc_html( sprintf( 1 === $unknown ? '%d other service.' : '%d other services.', $unknown ) ) . '</li>';
			}
			echo '</ul>';
		}

		echo '<p class="wherdago-note">“Based in” is the country where each company is based, which decides whose laws apply to it. Companies may store data in other countries; their own privacy policies say where.';
		if ( ! empty( $scan['time'] ) ) {
			echo ' This list was last checked on ' . esc_html( wp_date( get_option( 'date_format' ), $scan['time'] ) ) . '.';
		}
		echo '</p></div>';
		return ob_get_clean();
	}

	private static function with_the( $country ) {
		return in_array( $country, array( 'United States', 'United Kingdom', 'Netherlands', 'Philippines' ), true ) ? 'the ' . $country : $country;
	}

	private static function lower_first( $s ) {
		return preg_match( '/^[A-Z][a-z]/', $s ) ? lcfirst( $s ) : $s;
	}

	/** Suggested text for the site's privacy policy (Settings → Privacy → Policy guide). */
	public static function privacy_policy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text  = '<p class="privacy-policy-tutorial">Where Data Goes lists the outside services this site sends data to. Add the shortcode [where_data_goes] to your privacy policy to show the current list, or copy the suggested text below.</p>';
		$text .= '<strong class="privacy-policy-tutorial">Suggested text:</strong> ';
		$text .= '<p>This website uses services provided by other companies. When you visit, your browser connects to some of them, which means they receive your IP address and the page you are visiting, and may set cookies. Our website’s server and email also use some outside services. The list below shows each service, what we use it for, and the country where the company is based.</p>';
		$text .= '<p>[where_data_goes]</p>';
		wp_add_privacy_policy_content( 'Where Data Goes', wp_kses_post( wpautop( $text, false ) ) );
	}
}

Where_Data_Goes::init();
