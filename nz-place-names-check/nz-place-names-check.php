<?php
/**
 * Plugin Name:       NZ Place Names Check
 * Description:       Flags out-of-date and anglicised New Zealand place names (Wanganui → Whanganui, Taupo → Taupō) using the official NZ Gazetteer. Works in the block editor and the Classic editor, and checks the whole site.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Karaitiana Taiuru
 * Author URI:        https://www.taiuru.co.nz/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       nz-place-names-check
 *
 * Place name data: NZ Place Names (NZGB), Toitū Te Whenua Land Information New Zealand,
 * licensed under Creative Commons Attribution 4.0 International.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NZ_Place_Names_Check {

	const VERSION = '1.0.0';
	const OPTION  = 'nzpn_options';

	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menus' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'wp_ajax_nzpn_ignore', array( __CLASS__, 'ajax_ignore' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( __CLASS__, 'action_links' ) );
	}

	public static function opts() {
		$o = get_option( self::OPTION, array() );
		$o = is_array( $o ) ? $o : array();
		return array(
			'skip_quotes' => isset( $o['skip_quotes'] ) ? (int) $o['skip_quotes'] : 1,
			'ignored'     => isset( $o['ignored'] ) && is_array( $o['ignored'] ) ? $o['ignored'] : array(),
		);
	}

	private static function clean_names( $list ) {
		$out = array();
		foreach ( (array) $list as $n ) {
			$n = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $n ) ) );
			if ( '' !== $n && mb_strlen( $n ) <= 100 ) {
				$out[ $n ] = $n;
			}
		}
		$out = array_values( $out );
		natcasesort( $out );
		return array_values( $out );
	}

	public static function sanitize( $in ) {
		$in = is_array( $in ) ? $in : array();
		// A string from the settings form, or an array when the option is saved in code or sanitised twice.
		$names = isset( $in['ignored'] ) ? $in['ignored'] : array();
		$names = is_array( $names ) ? $names : preg_split( '/\r?\n/', (string) $names );
		return array(
			'skip_quotes' => empty( $in['skip_quotes'] ) ? 0 : 1,
			'ignored'     => self::clean_names( $names ),
		);
	}

	public static function register_settings() {
		register_setting( 'nzpn', self::OPTION, array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function ajax_ignore() {
		check_ajax_referer( 'nzpn', 'nonce' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( 'You don’t have permission to change this list.', 403 );
		}
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		if ( '' === $name ) {
			wp_send_json_error( 'No name given.' );
		}
		$o              = self::opts();
		$o['ignored'][] = $name;
		$o['ignored']   = self::clean_names( $o['ignored'] );
		update_option( self::OPTION, $o, false );
		wp_send_json_success( $name );
	}

	public static function menus() {
		add_options_page( 'NZ Place Names', 'NZ Place Names', 'manage_options', 'nzpn-settings', array( __CLASS__, 'settings_page' ) );
		add_management_page( 'Check place names', 'Check place names', 'edit_pages', 'nzpn-scan', array( __CLASS__, 'scan_page' ) );
	}

	public static function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'options-general.php?page=nzpn-settings' ) ) . '">Settings</a>',
			'<a href="' . esc_url( admin_url( 'tools.php?page=nzpn-scan' ) ) . '">Check site</a>'
		);
		return $links;
	}

	public static function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o    = self::opts();
		$name = self::OPTION;
		?>
		<div class="wrap">
			<h1>NZ Place Names</h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'nzpn' ); ?>
				<table class="form-table" role="presentation">
					<tr><th scope="row">Quotations</th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[skip_quotes]" value="1" <?php checked( $o['skip_quotes'], 1 ); ?>> Don’t check quotations</label>
						<p class="description">Quoted text (block quotes, inline quotes and citations) keeps its original spelling, such as “Wanganui” in an 1880 newspaper.</p></td></tr>
					<tr><th scope="row"><label for="nzpn-ignored">Always ignore</label></th>
						<td><textarea id="nzpn-ignored" name="<?php echo esc_attr( $name ); ?>[ignored]" rows="8" class="large-text" spellcheck="false"><?php echo esc_textarea( implode( "\n", $o['ignored'] ) ); ?></textarea>
						<p class="description">Names that are never flagged on this site, one per line. Names you mark “Always ignore” in the editor are added here.</p></td></tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<p>Place name data: NZ Place Names (NZGB), Toitū Te Whenua Land Information New Zealand, CC BY 4.0.</p>
		</div>
		<?php
	}

	public static function scan_page() {
		?>
		<div class="wrap nzpn-site">
			<h1>Check place names</h1>
			<p>Checks every published post and page for out-of-date New Zealand place names. Nothing is changed: open a page from the list to fix it with the “Place names” box in the editor.</p>
			<p><button type="button" class="button button-primary nzpn-scan">Check site</button> <span class="nzpn-status" aria-live="polite"></span></p>
			<div class="nzpn-results"></div>
		</div>
		<?php
	}

	public static function add_meta_box() {
		foreach ( array( 'post', 'page' ) as $pt ) {
			add_meta_box( 'nzpn', 'Place names', array( __CLASS__, 'render_meta_box' ), $pt, 'side', 'default', array( '__block_editor_compatible_meta_box' => true ) );
		}
	}

	public static function render_meta_box() {
		echo '<div class="nzpn-box"><p><button type="button" class="button nzpn-run">Check place names</button></p><div class="nzpn-out" aria-live="polite"></div></div>';
	}

	public static function assets( $hook ) {
		$screen  = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$editing = in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && $screen && in_array( $screen->post_type, array( 'post', 'page' ), true );
		if ( ! $editing && 'tools_page_nzpn-scan' !== $hook ) {
			return;
		}
		$o   = self::opts();
		$url = plugin_dir_url( __FILE__ );
		wp_enqueue_script( 'nzpn', $url . 'assets/nzpn.js', array(), self::VERSION, true );
		wp_add_inline_script(
			'nzpn',
			'window.NZPN=' . wp_json_encode(
				array(
					'skipQuotes' => (bool) $o['skip_quotes'],
					'ignored'    => $o['ignored'],
					'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
					'nonce'      => wp_create_nonce( 'nzpn' ),
					'restUrl'    => esc_url_raw( rest_url() ),
					'restNonce'  => wp_create_nonce( 'wp_rest' ),
					'adminUrl'   => admin_url(),
				)
			) . ';',
			'before'
		);
		wp_enqueue_style( 'nzpn', $url . 'assets/nzpn.css', array(), self::VERSION );
	}
}

NZ_Place_Names_Check::init();
