<?php
/**
 * Plugin Name:       Te Reo Tags
 * Description:       Marks te reo Māori words and phrases with lang="mi" so screen readers pronounce them in Māori and search engines recognise them. Works with any editor; your content is not changed.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Karaitiana Taiuru
 * Author URI:        https://www.taiuru.co.nz/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       te-reo-tags
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Te_Reo_Tags {

	const VERSION = '1.0.0';
	const OPTION  = 'te_reo_tags_options';
	const META    = '_te_reo_tags_mode'; // '' = automatic, 'all' = whole post is te reo, 'off' = don't tag.

	/** Elements whose contents are never tagged. */
	const SKIP = array( 'code', 'pre', 'script', 'style', 'textarea', 'kbd', 'samp', 'var', 'svg', 'math', 'noscript', 'template', 'title', 'select', 'option' );

	/** Elements with no closing tag. */
	const VOID = array( 'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr' );

	private static $words = null;
	private static $lists = null;

	public static function init() {
		add_filter( 'the_content', array( __CLASS__, 'filter_content' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'front_css' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post', array( __CLASS__, 'save_meta_box' ) );
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( __CLASS__, 'action_links' ) );
	}

	/* ---------- Settings ---------- */

	public static function defaults() {
		return array(
			'post_types' => array( 'post', 'page' ),
			'always'     => array(),
			'never'      => array(),
			'show_marks' => 0,
		);
	}

	public static function opts() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	private static function word_list( $in ) {
		$out = array();
		foreach ( preg_split( '/[\r\n,]+/', (string) $in ) as $w ) {
			$w = trim( wp_strip_all_tags( $w ) );
			if ( '' !== $w && mb_strlen( $w ) <= 60 && preg_match( "/^[\p{L}\p{M}'’ -]+$/u", $w ) ) {
				$out[ mb_strtolower( $w, 'UTF-8' ) ] = mb_strtolower( $w, 'UTF-8' );
			}
		}
		return array_values( $out );
	}

	public static function sanitize( $in ) {
		$in = is_array( $in ) ? $in : array();
		return array(
			'post_types' => isset( $in['post_types'] ) ? array_values( array_filter( array_map( 'sanitize_key', (array) $in['post_types'] ) ) ) : array(),
			'always'     => self::word_list( isset( $in['always'] ) ? $in['always'] : '' ),
			'never'      => self::word_list( isset( $in['never'] ) ? $in['never'] : '' ),
			'show_marks' => empty( $in['show_marks'] ) ? 0 : 1,
		);
	}

	public static function register_settings() {
		register_setting( 'te_reo_tags', self::OPTION, array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function admin_menu() {
		add_options_page( 'Te Reo Tags', 'Te Reo Tags', 'manage_options', 'te-reo-tags', array( __CLASS__, 'settings_page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=te-reo-tags' ) ) . '">Settings</a>' );
		return $links;
	}

	public static function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o     = self::opts();
		$name  = self::OPTION;
		$types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $types['attachment'] );

		$sample = '';
		$result = '';
		if ( isset( $_POST['te_reo_tags_try'], $_POST['te_reo_tags_try_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['te_reo_tags_try_nonce'] ) ), 'te_reo_tags_try' ) ) {
			$sample = sanitize_textarea_field( wp_unslash( $_POST['te_reo_tags_try'] ) );
			$result = self::tag_html( esc_html( $sample ) );
		}
		?>
		<div class="wrap">
			<h1>Te Reo Tags</h1>
			<p>Te reo Māori words and phrases in your posts are marked as Māori (<code>lang="mi"</code>) when the page is shown. Screen readers can then pronounce them in Māori, and search engines know they are te reo. Your saved content is never changed.</p>

			<h2>Try it</h2>
			<form method="post">
				<?php wp_nonce_field( 'te_reo_tags_try', 'te_reo_tags_try_nonce' ); ?>
				<textarea name="te_reo_tags_try" rows="4" class="large-text"><?php echo esc_textarea( $sample ? $sample : 'Kia ora koutou. The whānau met at the marae to discuss Māori data sovereignty and Te Tiriti o Waitangi.' ); ?></textarea>
				<?php submit_button( 'Show what would be tagged', 'secondary' ); ?>
			</form>
			<?php if ( $result ) : ?>
				<style>.te-reo-tags-try span[lang="mi"]{background:#e6f4ea;outline:1px solid #2e7d32;border-radius:2px;padding:0 2px}</style>
				<p class="te-reo-tags-try" style="font-size:1.1em;background:#fff;border:1px solid #c3c4c7;padding:12px 16px;max-width:60em"><?php echo wp_kses( $result, array( 'span' => array( 'lang' => true, 'class' => true ) ) ); ?></p>
				<p class="description">Tagged words and phrases are highlighted.</p>
			<?php endif; ?>

			<h2>Settings</h2>
			<form method="post" action="options.php">
				<?php settings_fields( 'te_reo_tags' ); ?>
				<table class="form-table" role="presentation">
					<tr><th scope="row">Tag te reo in</th>
						<td><?php foreach ( $types as $t ) : ?>
							<label style="display:block"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[post_types][]" value="<?php echo esc_attr( $t->name ); ?>" <?php checked( in_array( $t->name, $o['post_types'], true ) ); ?>> <?php echo esc_html( $t->labels->name ); ?></label>
						<?php endforeach; ?></td></tr>
					<tr><th scope="row"><label for="trt-always">Always tag</label></th>
						<td><textarea id="trt-always" name="<?php echo esc_attr( $name ); ?>[always]" rows="5" class="large-text" spellcheck="false"><?php echo esc_textarea( implode( "\n", $o['always'] ) ); ?></textarea>
						<p class="description">Te reo words and names that aren’t being tagged, such as a marae, hapū or person’s name. One per line.</p></td></tr>
					<tr><th scope="row"><label for="trt-never">Never tag</label></th>
						<td><textarea id="trt-never" name="<?php echo esc_attr( $name ); ?>[never]" rows="5" class="large-text" spellcheck="false"><?php echo esc_textarea( implode( "\n", $o['never'] ) ); ?></textarea>
						<p class="description">Words that are tagged but shouldn’t be, such as an English name that looks like te reo. One per line.</p></td></tr>
					<tr><th scope="row">Checking</th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[show_marks]" value="1" <?php checked( $o['show_marks'], 1 ); ?>> Underline tagged words on the site for logged-in editors</label>
						<p class="description">Visitors never see the underline.</p></td></tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/* ---------- Per-post setting ---------- */

	public static function add_meta_box() {
		foreach ( self::opts()['post_types'] as $pt ) {
			add_meta_box( 'te_reo_tags', 'Te reo tags', array( __CLASS__, 'render_meta_box' ), $pt, 'side', 'low', array( '__block_editor_compatible_meta_box' => true ) );
		}
	}

	public static function render_meta_box( $post ) {
		wp_nonce_field( 'te_reo_tags_save', 'te_reo_tags_nonce' );
		$mode    = get_post_meta( $post->ID, self::META, true );
		$choices = array(
			''    => 'Tag te reo words and phrases',
			'all' => 'The whole post is in te reo Māori',
			'off' => 'Don’t tag this post',
		);
		foreach ( $choices as $val => $label ) {
			echo '<label style="display:block;margin:.3em 0"><input type="radio" name="te_reo_tags_mode" value="' . esc_attr( $val ) . '" ' . checked( $mode, $val, false ) . '> ' . esc_html( $label ) . '</label>';
		}
	}

	public static function save_meta_box( $post_id ) {
		if ( ! isset( $_POST['te_reo_tags_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['te_reo_tags_nonce'] ) ), 'te_reo_tags_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$mode = isset( $_POST['te_reo_tags_mode'] ) ? sanitize_key( wp_unslash( $_POST['te_reo_tags_mode'] ) ) : '';
		if ( in_array( $mode, array( 'all', 'off' ), true ) ) {
			update_post_meta( $post_id, self::META, $mode );
		} else {
			delete_post_meta( $post_id, self::META );
		}
	}

	/* ---------- Front end ---------- */

	public static function front_css() {
		if ( self::opts()['show_marks'] && current_user_can( 'edit_posts' ) ) {
			wp_register_style( 'te-reo-tags', false, array(), self::VERSION );
			wp_enqueue_style( 'te-reo-tags' );
			wp_add_inline_style( 'te-reo-tags', 'span.te-reo[lang="mi"]{text-decoration:underline dotted #2e7d32;text-decoration-thickness:2px;text-underline-offset:3px}' );
		}
	}

	public static function filter_content( $content ) {
		if ( is_admin() || '' === trim( (string) $content ) ) {
			return $content;
		}
		$post = get_post();
		if ( ! $post || ! in_array( $post->post_type, self::opts()['post_types'], true ) ) {
			return $content;
		}
		$mode = get_post_meta( $post->ID, self::META, true );
		if ( 'off' === $mode ) {
			return $content;
		}
		if ( 'all' === $mode ) {
			return '<div lang="mi">' . $content . '</div>';
		}
		return self::tag_html( $content );
	}

	/* ---------- Tagging ---------- */

	private static function words() {
		if ( null === self::$words ) {
			self::$words = include __DIR__ . '/data/words.php';
			$o           = self::opts();
			self::$lists = array(
				'always' => array_flip( $o['always'] ),
				'never'  => array_flip( $o['never'] ),
			);
		}
		return self::$words;
	}

	/**
	 * Tag te reo in a piece of HTML. Only text is changed; tags, attributes, code
	 * and anything already marked with a lang attribute are left alone.
	 */
	public static function tag_html( $html ) {
		$parts = preg_split( '/(<!--.*?-->|<[^>]+>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( false === $parts ) {
			return $html;
		}
		$skip = array(); // stack of tag names whose content is skipped
		$out  = '';
		foreach ( $parts as $i => $part ) {
			if ( 1 === $i % 2 ) {
				$out .= $part;
				if ( preg_match( '#^<(/?)([a-zA-Z][\w-]*)([^>]*)>#', $part, $m ) ) {
					$closing = '/' === $m[1];
					$tag     = strtolower( $m[2] );
					$self    = '/' === substr( rtrim( $m[3] ), -1 );
					if ( $closing ) {
						if ( $skip && end( $skip ) === $tag ) {
							array_pop( $skip );
						}
					} elseif ( ! $self && ! in_array( $tag, self::VOID, true ) ) {
						if ( $skip ) {
							if ( end( $skip ) === $tag ) {
								$skip[] = $tag; // same element nested inside a skipped one
							}
						} elseif ( in_array( $tag, self::SKIP, true ) || preg_match( '/\slang\s*=/i', $m[3] ) ) {
							$skip[] = $tag;
						}
					}
				}
				continue;
			}
			$out .= $skip ? $part : self::tag_text( $part );
		}
		return $out;
	}

	/** Classify one word: 'anchor', 'member', 'weak' or ''. */
	private static function classify( $word ) {
		$w     = self::words();
		$lower = mb_strtolower( preg_replace( "/['’]s$/u", '', $word ), 'UTF-8' );
		if ( isset( self::$lists['never'][ $lower ] ) ) {
			return '';
		}
		if ( isset( self::$lists['always'][ $lower ] ) ) {
			return 'anchor';
		}
		$letters = preg_replace( '/[^\p{L}]/u', '', $word );
		$caps    = mb_strtoupper( $letters, 'UTF-8' ) === $letters && mb_strlen( $letters ) > 1;
		if ( $caps && mb_strlen( $letters ) <= 4 ) {
			return ''; // acronym: AI, NZ, WAI
		}
		$macron = (bool) preg_match( '/[āēīōūĀĒĪŌŪ]/u', $word );
		$shape  = (bool) preg_match( '/^((ng|wh|[hkmnprtw])?[aeiouāēīōū])+$/u', $lower );
		if ( $macron ) {
			return $shape ? 'anchor' : '';
		}
		if ( isset( $w['strong'][ $lower ] ) ) {
			if ( $caps ) {
				return 'member';
			}
			if ( preg_match( '/^\p{Lu}/u', $word ) ) {
				// A capitalised word may be someone's name. Only Māori names we know,
				// or words that look distinctly Māori, start a tag on their own.
				if ( isset( $w['names'][ $lower ] ) || ( mb_strlen( $lower ) >= 5 && preg_match( '/wh|ng|ae|ai|ao|au|oa|oe|ou|ua|ue|ui|ea|eo/', $lower ) ) ) {
					return 'anchor';
				}
				return 'member';
			}
			return mb_strlen( $lower ) >= 3 ? 'anchor' : 'member';
		}
		if ( isset( $w['weak'][ $lower ] ) ) {
			return 'weak';
		}
		return '';
	}

	/** Tag runs of te reo words in a piece of plain text (which may contain entities). */
	public static function tag_text( $text ) {
		if ( ! preg_match_all( "/[\p{L}\p{M}]+(?:['’][\p{L}\p{M}]+)*/u", $text, $m, PREG_OFFSET_CAPTURE ) ) {
			return $text;
		}
		$tokens = array();
		foreach ( $m[0] as $hit ) {
			list( $word, $pos ) = $hit;
			$prev = $pos > 0 ? $text[ $pos - 1 ] : '';
			if ( '&' === $prev || '#' === $prev ) {
				continue; // part of an entity such as &nbsp;
			}
			$tokens[] = array( $word, $pos, $pos + strlen( $word ), self::classify( $word ) );
		}

		// Group tokens into runs joined only by spaces or a hyphen.
		$runs = array();
		$cur  = array();
		foreach ( $tokens as $t ) {
			if ( '' === $t[3] ) {
				if ( $cur ) {
					$runs[] = $cur;
				}
				$cur = array();
				continue;
			}
			if ( $cur ) {
				$last = end( $cur );
				$gap  = substr( $text, $last[2], $t[1] - $last[2] );
				if ( ! preg_match( '/^(?:\s|&nbsp;|&#160;|\x{00A0})*-?(?:\s|&nbsp;|&#160;|\x{00A0})*$/u', $gap ) || '' === $gap ) {
					$runs[] = $cur;
					$cur    = array();
				}
			}
			$cur[] = $t;
		}
		if ( $cur ) {
			$runs[] = $cur;
		}

		$out  = '';
		$done = 0;
		foreach ( $runs as $run ) {
			// Words that are also English don't start or end a phrase.
			while ( $run && 'weak' === $run[0][3] ) {
				array_shift( $run );
			}
			while ( $run && 'weak' === end( $run )[3] ) {
				array_pop( $run );
			}
			if ( ! $run || ! in_array( 'anchor', array_column( $run, 3 ), true ) ) {
				continue;
			}
			$start = $run[0][1];
			$end   = end( $run )[2];
			$out  .= substr( $text, $done, $start - $done ) . '<span lang="mi" class="te-reo">' . substr( $text, $start, $end - $start ) . '</span>';
			$done  = $end;
		}
		return $out . substr( $text, $done );
	}
}

Te_Reo_Tags::init();

/**
 * Tag te reo Māori in any HTML, for use in themes: echo te_reo_tags( $html );
 */
function te_reo_tags( $html ) {
	return Te_Reo_Tags::tag_html( $html );
}
