<?php
/**
 * Plugin Name:       Kupu Explanations
 * Description:       Te reo Māori words in your posts get a short explanation readers can open with a tap, click or keyboard, from a glossary you control, with a link to Te Aka Māori Dictionary.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Karaitiana Taiuru
 * Author URI:        https://www.taiuru.co.nz/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kupu-explanations
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Kupu_Explanations {

	const VERSION  = '1.0.0';
	const GLOSSARY = 'kupu_glossary';
	const OPTIONS  = 'kupu_options';
	const META_OFF = '_kupu_off';

	/** Elements whose text is never changed: links and buttons can't hold a button, and headings stay clean. */
	const SKIP = array( 'a', 'button', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'code', 'pre', 'script', 'style', 'textarea', 'label', 'select', 'option', 'svg', 'math', 'title', 'noscript', 'template', 'kbd', 'samp', 'var' );
	const VOID = array( 'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr' );

	private static $index = null; // lower-case word (with and without macrons) => glossary entry

	public static function init() {
		add_filter( 'the_content', array( __CLASS__, 'filter_content' ), 25 );
		add_shortcode( 'kupu_glossary', array( __CLASS__, 'glossary_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'front_assets' ) );
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_kupu_starter', array( __CLASS__, 'add_starter' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post', array( __CLASS__, 'save_meta_box' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( __CLASS__, 'action_links' ) );
	}

	/* ---------- Data ---------- */

	public static function glossary() {
		$g = get_option( self::GLOSSARY, array() );
		return is_array( $g ) ? $g : array();
	}

	public static function opts() {
		$o = get_option( self::OPTIONS, array() );
		$o = is_array( $o ) ? $o : array();
		return array(
			'every'      => ! empty( $o['every'] ) ? 1 : 0,
			'te_aka'     => isset( $o['te_aka'] ) ? (int) $o['te_aka'] : 1,
			'post_types' => isset( $o['post_types'] ) && is_array( $o['post_types'] ) ? $o['post_types'] : array( 'post', 'page' ),
		);
	}

	public static function strip_macrons( $s ) {
		return strtr( $s, array( 'ā' => 'a', 'ē' => 'e', 'ī' => 'i', 'ō' => 'o', 'ū' => 'u', 'Ā' => 'A', 'Ē' => 'E', 'Ī' => 'I', 'Ō' => 'O', 'Ū' => 'U' ) );
	}

	private static function lower( $s ) {
		return mb_strtolower( $s, 'UTF-8' );
	}

	private static function clean_entry( $word, $meaning, $link ) {
		$word    = trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( (string) $word ) ) );
		$meaning = trim( sanitize_textarea_field( (string) $meaning ) );
		$link    = trim( esc_url_raw( (string) $link ) );
		if ( '' === $word || '' === $meaning || mb_strlen( $word ) > 80 ) {
			return null;
		}
		return array( 'word' => $word, 'meaning' => mb_substr( $meaning, 0, 600 ), 'link' => $link );
	}

	public static function sanitize_glossary( $in ) {
		$out = array();
		foreach ( (array) $in as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$e = self::clean_entry( $row['word'] ?? '', $row['meaning'] ?? '', $row['link'] ?? '' );
			if ( $e ) {
				$out[ self::lower( $e['word'] ) ] = $e;
			}
		}
		// "Add many at once" box: one per line, "word | explanation | optional link".
		if ( ! empty( $_POST['kupu_bulk'] ) && isset( $_POST['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'kupu_settings-options' ) ) {
			foreach ( preg_split( '/\r?\n/', sanitize_textarea_field( wp_unslash( $_POST['kupu_bulk'] ) ) ) as $line ) {
				$parts = array_map( 'trim', explode( '|', $line ) );
				if ( count( $parts ) >= 2 ) {
					$e = self::clean_entry( $parts[0], $parts[1], $parts[2] ?? '' );
					if ( $e && ! isset( $out[ self::lower( $e['word'] ) ] ) ) {
						$out[ self::lower( $e['word'] ) ] = $e;
					}
				}
			}
		}
		uasort(
			$out,
			function ( $a, $b ) {
				return strcmp( self::lower( self::strip_macrons( $a['word'] ) ), self::lower( self::strip_macrons( $b['word'] ) ) );
			}
		);
		return array_values( $out );
	}

	public static function sanitize_opts( $in ) {
		$in = is_array( $in ) ? $in : array();
		return array(
			'every'      => empty( $in['every'] ) ? 0 : 1,
			'te_aka'     => empty( $in['te_aka'] ) ? 0 : 1,
			'post_types' => isset( $in['post_types'] ) ? array_values( array_filter( array_map( 'sanitize_key', (array) $in['post_types'] ) ) ) : array(),
		);
	}

	public static function register_settings() {
		register_setting( 'kupu_settings', self::GLOSSARY, array( 'sanitize_callback' => array( __CLASS__, 'sanitize_glossary' ) ) );
		register_setting( 'kupu_settings', self::OPTIONS, array( 'sanitize_callback' => array( __CLASS__, 'sanitize_opts' ) ) );
	}

	/** Add the starter list without changing any words already in the glossary. */
	public static function add_starter() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'kupu_starter' ) ) {
			wp_die( 'Not allowed.' );
		}
		$g = array();
		foreach ( self::glossary() as $e ) {
			$g[ self::lower( $e['word'] ) ] = $e;
		}
		$added = 0;
		foreach ( include __DIR__ . '/data/starter.php' as $row ) {
			if ( ! isset( $g[ self::lower( $row[0] ) ] ) ) {
				$g[ self::lower( $row[0] ) ] = array( 'word' => $row[0], 'meaning' => $row[1], 'link' => '' );
				$added++;
			}
		}
		$_POST = array(); // no bulk box here
		update_option( self::GLOSSARY, self::sanitize_glossary( array_values( $g ) ) );
		wp_safe_redirect( admin_url( 'options-general.php?page=kupu&added=' . $added ) );
		exit;
	}

	private static function index() {
		if ( null === self::$index ) {
			self::$index = array();
			foreach ( self::glossary() as $e ) {
				self::$index[ self::lower( $e['word'] ) ]                        = $e;
				self::$index[ self::lower( self::strip_macrons( $e['word'] ) ) ] = self::$index[ self::lower( self::strip_macrons( $e['word'] ) ) ] ?? $e;
			}
		}
		return self::$index;
	}

	public static function te_aka_url( $word ) {
		return 'https://maoridictionary.co.nz/search?keywords=' . rawurlencode( self::strip_macrons( $word ) );
	}

	/* ---------- Front end ---------- */

	public static function filter_content( $content ) {
		if ( is_admin() || is_feed() || '' === trim( (string) $content ) ) {
			return $content;
		}
		$post = get_post();
		if ( ! $post || ! in_array( $post->post_type, self::opts()['post_types'], true ) || get_post_meta( $post->ID, self::META_OFF, true ) ) {
			return $content;
		}
		if ( has_shortcode( (string) $post->post_content, 'kupu_glossary' ) ) {
			return $content; // the glossary page explains every word already
		}
		return self::mark_html( $content );
	}

	/** Add explanation buttons to te reo words in HTML. Tags, attributes, links, headings and code are left alone. */
	public static function mark_html( $html ) {
		$index = self::index();
		if ( ! $index ) {
			return $html;
		}
		$words = array_keys( $index );
		usort(
			$words,
			function ( $a, $b ) {
				return mb_strlen( $b ) - mb_strlen( $a );
			}
		);
		$alt = implode( '|', array_map( function ( $w ) {
			return str_replace( ' ', '\s+', preg_quote( $w, '/' ) );
		}, $words ) );
		$re  = '/(?<![&#\p{L}\p{M}\p{N}_])(' . $alt . ')(?![\p{L}\p{M}\p{N}_])/iu';

		$every = self::opts()['every'];
		$used  = array();
		$parts = preg_split( '/(<!--.*?-->|<[^>]+>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( false === $parts ) {
			return $html;
		}
		$skip = array();
		$out  = '';
		foreach ( $parts as $i => $part ) {
			if ( 1 === $i % 2 ) {
				$out .= $part;
				if ( preg_match( '#^<(/?)([a-zA-Z][\w-]*)([^>]*)>#', $part, $m ) ) {
					$tag  = strtolower( $m[2] );
					$self = '/' === substr( rtrim( $m[3] ), -1 );
					if ( '/' === $m[1] ) {
						if ( $skip && end( $skip ) === $tag ) {
							array_pop( $skip );
						}
					} elseif ( ! $self && ! in_array( $tag, self::VOID, true ) ) {
						if ( $skip ) {
							if ( end( $skip ) === $tag ) {
								$skip[] = $tag;
							}
						} elseif ( in_array( $tag, self::SKIP, true ) || preg_match( '/\sclass\s*=\s*["\'][^"\']*\bkupu\b/i', $m[3] ) ) {
							$skip[] = $tag;
						}
					}
				}
				continue;
			}
			if ( $skip || '' === trim( $part ) ) {
				$out .= $part;
				continue;
			}
			$out .= preg_replace_callback(
				$re,
				function ( $m ) use ( $index, $every, &$used ) {
					$key = self::lower( preg_replace( '/\s+/u', ' ', $m[1] ) );
					$e   = $index[ $key ] ?? $index[ self::lower( self::strip_macrons( $key ) ) ] ?? null;
					if ( ! $e ) {
						return $m[0];
					}
					$id = self::lower( $e['word'] );
					if ( ! $every && isset( $used[ $id ] ) ) {
						return $m[0];
					}
					$used[ $id ] = true;
					return self::button( $m[1], $e );
				},
				$part
			);
		}
		return $out;
	}

	private static function button( $text, $e ) {
		$link = $e['link'] ? $e['link'] : ( self::opts()['te_aka'] ? self::te_aka_url( $e['word'] ) : '' );
		return '<span class="kupu" lang="mi"><button type="button" class="kupu-term" aria-expanded="false"'
			. ' data-word="' . esc_attr( $e['word'] ) . '"'
			. ' data-meaning="' . esc_attr( $e['meaning'] ) . '"'
			. ( $link ? ' data-link="' . esc_url( $link ) . '"' . ( $e['link'] ? '' : ' data-teaka="1"' ) : '' )
			. ' title="' . esc_attr( $e['word'] . ': ' . $e['meaning'] ) . '">'
			. $text . '</button></span>';
	}

	public static function front_assets() {
		if ( is_admin() || ! self::glossary() ) {
			return;
		}
		$url = plugin_dir_url( __FILE__ );
		wp_enqueue_style( 'kupu', $url . 'assets/kupu.css', array(), self::VERSION );
		wp_enqueue_script( 'kupu', $url . 'assets/kupu.js', array(), self::VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}

	/** [kupu_glossary]: the whole glossary as an A–Z list. */
	public static function glossary_shortcode() {
		$g = self::glossary();
		if ( ! $g ) {
			return '';
		}
		$te_aka = self::opts()['te_aka'];
		$html   = '<dl class="kupu-glossary">';
		foreach ( $g as $e ) {
			$link  = $e['link'] ? $e['link'] : ( $te_aka ? self::te_aka_url( $e['word'] ) : '' );
			$html .= '<dt lang="mi" id="kupu-' . esc_attr( sanitize_title( self::strip_macrons( $e['word'] ) ) ) . '">' . esc_html( $e['word'] ) . '</dt>';
			$html .= '<dd>' . esc_html( $e['meaning'] );
			if ( $link ) {
				$html .= ' <a href="' . esc_url( $link ) . '" target="_blank" rel="noopener">' . esc_html( $e['link'] ? 'More' : 'Te Aka Māori Dictionary' ) . '</a>';
			}
			$html .= '</dd>';
		}
		return $html . '</dl>';
	}

	/* ---------- Admin ---------- */

	public static function admin_menu() {
		add_options_page( 'Kupu explanations', 'Kupu explanations', 'manage_options', 'kupu', array( __CLASS__, 'settings_page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=kupu' ) ) . '">Glossary</a>' );
		return $links;
	}

	public static function admin_assets( $hook ) {
		if ( 'settings_page_kupu' === $hook ) {
			wp_enqueue_script( 'kupu-admin', plugin_dir_url( __FILE__ ) . 'assets/admin.js', array(), self::VERSION, true );
		}
	}

	public static function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$g     = self::glossary();
		$o     = self::opts();
		$types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $types['attachment'] );
		$added = isset( $_GET['added'] ) ? absint( $_GET['added'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		?>
		<div class="wrap">
			<h1>Kupu explanations</h1>
			<?php if ( null !== $added ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( sprintf( '%d words added from the starter list.', $added ) ); ?></p></div>
			<?php endif; ?>
			<p>Te reo Māori words and phrases in this glossary get a small explanation readers can open in your posts and pages. You decide every explanation, so they can reflect your own iwi, hapū or organisation. Words match with or without macrons, so “whanau” also shows the explanation for “whānau”.</p>

			<?php if ( ! $g ) : ?>
				<p><a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=kupu_starter' ), 'kupu_starter' ) ); ?>">Start with 70 common words</a>
				<span class="description">You can change or delete any of them.</span></p>
			<?php else : ?>
				<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=kupu_starter' ), 'kupu_starter' ) ); ?>">Add any missing starter words</a>
				<span class="description">Words already in your glossary are not changed.</span></p>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'kupu_settings' ); ?>
				<h2>Glossary (<?php echo count( $g ); ?>)</h2>
				<table class="widefat striped" id="kupu-table">
					<thead><tr><th style="width:18%">Kupu</th><th>Explanation</th><th style="width:22%">Link (optional)</th><th style="width:6em"></th></tr></thead>
					<tbody>
					<?php
					$rows   = $g;
					$rows[] = array( 'word' => '', 'meaning' => '', 'link' => '' );
					foreach ( $rows as $i => $e ) :
						?>
						<tr>
							<td><input type="text" class="widefat" lang="mi" name="<?php echo esc_attr( self::GLOSSARY . "[$i][word]" ); ?>" value="<?php echo esc_attr( $e['word'] ); ?>"></td>
							<td><textarea class="widefat" rows="2" name="<?php echo esc_attr( self::GLOSSARY . "[$i][meaning]" ); ?>"><?php echo esc_textarea( $e['meaning'] ); ?></textarea></td>
							<td><input type="url" class="widefat" placeholder="Te Aka Māori Dictionary" name="<?php echo esc_attr( self::GLOSSARY . "[$i][link]" ); ?>" value="<?php echo esc_attr( $e['link'] ); ?>"></td>
							<td><button type="button" class="button-link button-link-delete kupu-remove">Remove</button></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p><button type="button" class="button" id="kupu-add">Add a word</button></p>

				<h2>Add many at once</h2>
				<p class="description">One per line: <code>kupu | explanation</code>, with an optional third part for a link. Words already in the glossary are skipped.</p>
				<textarea name="kupu_bulk" rows="5" class="large-text code" placeholder="kaitiakitanga | Guardianship and stewardship."></textarea>

				<h2>Settings</h2>
				<table class="form-table" role="presentation">
					<tr><th scope="row">How often</th>
						<td><label><input type="radio" name="<?php echo esc_attr( self::OPTIONS ); ?>[every]" value="0" <?php checked( $o['every'], 0 ); ?>> The first time each word appears in a post (recommended)</label><br>
						<label><input type="radio" name="<?php echo esc_attr( self::OPTIONS ); ?>[every]" value="1" <?php checked( $o['every'], 1 ); ?>> Every time it appears</label></td></tr>
					<tr><th scope="row">Te Aka Māori Dictionary</th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( self::OPTIONS ); ?>[te_aka]" value="1" <?php checked( $o['te_aka'], 1 ); ?>> Link to the word in Te Aka Māori Dictionary when a word has no link of its own</label></td></tr>
					<tr><th scope="row">Show in</th>
						<td><?php foreach ( $types as $t ) : ?>
							<label style="display:block"><input type="checkbox" name="<?php echo esc_attr( self::OPTIONS ); ?>[post_types][]" value="<?php echo esc_attr( $t->name ); ?>" <?php checked( in_array( $t->name, $o['post_types'], true ) ); ?>> <?php echo esc_html( $t->labels->name ); ?></label>
						<?php endforeach; ?></td></tr>
				</table>
				<?php submit_button( 'Save glossary' ); ?>
			</form>
			<p>To show the whole glossary on a page, add the shortcode <code>[kupu_glossary]</code>.</p>
		</div>
		<?php
	}

	public static function add_meta_box() {
		foreach ( self::opts()['post_types'] as $pt ) {
			add_meta_box( 'kupu', 'Kupu explanations', array( __CLASS__, 'render_meta_box' ), $pt, 'side', 'low', array( '__block_editor_compatible_meta_box' => true ) );
		}
	}

	public static function render_meta_box( $post ) {
		wp_nonce_field( 'kupu_save', 'kupu_nonce' );
		echo '<label><input type="checkbox" name="kupu_off" value="1" ' . checked( (bool) get_post_meta( $post->ID, self::META_OFF, true ), true, false ) . '> Don’t add explanations to this post</label>';
	}

	public static function save_meta_box( $post_id ) {
		if ( ! isset( $_POST['kupu_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['kupu_nonce'] ) ), 'kupu_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! empty( $_POST['kupu_off'] ) ) {
			update_post_meta( $post_id, self::META_OFF, '1' );
		} else {
			delete_post_meta( $post_id, self::META_OFF );
		}
	}
}

Kupu_Explanations::init();
