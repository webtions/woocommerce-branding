<?php
/**
 * Plugin Name:       Custom Branding for WooCommerce
 * Plugin URI:        https://themeist.com/plugins/wordpress/woocommerce-branding/#utm_source=wp-plugin&utm_medium=woocommerce-branding&utm_campaign=plugins-page
 * Description:       Helps customise WordPress for your clients by hiding non-essential wp-admin components and adding support for a custom login logo and favicon for both frontend and backend.
 * Version:           1.1.2
 * Requires at least: 6.0
 * Tested up to:      7.2
 * Requires PHP:      8.2
 * Author:            Themeist
 * Author URI:        https://themeist.com/
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       woocommerce-branding
 *
 * @package Themeist_WooCommerceBranding
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Themeist_WooCommerce_Branding' ) ) {

	/**
	 * Main plugin class to apply custom branding to WooCommerce.
	 */
	class Themeist_WooCommerce_Branding {

		/**
		 * Initializes the plugin by setting localization, filters, and administration functions.
		 */
		public function __construct() {
			add_action( 'admin_menu', array( $this, 'dot_wcb_menu' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'dot_wcb_assets' ) );
			add_action( 'admin_init', array( $this, 'dot_wcb_settings' ) );

			if ( in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true ) ) {
				add_filter( 'gettext', array( $this, 'dot_wcb_woocommerce_menu_title' ), 10, 3 );
				add_filter( 'ngettext', array( $this, 'dot_wcb_woocommerce_menu_title_plural' ), 10, 5 );
				add_action( 'admin_head', array( $this, 'dot_wcb_woocommerce_icon' ) );
			}
		}

		/**
		 * Add the WC Branding options page to the admin menu.
		 *
		 * @return void
		 */
		public function dot_wcb_menu() {
			$page_title = __( 'WC Branding', 'woocommerce-branding' );
			$menu_title = __( 'WC Branding', 'woocommerce-branding' );
			$capability = 'manage_options';
			$menu_slug  = 'dot_wcb';
			$function   = array( $this, 'dot_wcb_menu_contents' );
			add_options_page( $page_title, $menu_title, $capability, $menu_slug, $function );
		}

		/**
		 * Enqueue scripts and styles for the settings page.
		 *
		 * Loads media uploader and custom JS only when on the WC Branding settings page.
		 *
		 * @return void
		 */
		public function dot_wcb_assets() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads the admin page slug.
			$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
			if ( 'dot_wcb' === $page ) {
				wp_enqueue_media();
				wp_enqueue_script(
					'woocommerce-branding-settings',
					plugins_url( 'js/woocommerce-branding-settings.js', __FILE__ ),
					array( 'jquery' ),
					filemtime( plugin_dir_path( __FILE__ ) . 'js/woocommerce-branding-settings.js' ),
					true
				);
			}
		}

		/**
		 * Register plugin settings, sections, and fields.
		 *
		 * Adds WooCommerce branding options to the settings API if WooCommerce is active.
		 *
		 * @return void
		 */
		public function dot_wcb_settings() {
			register_setting( 'dot_wcb_settings', 'dot_wcb_settings', array( $this, 'settings_validate' ) );

			if ( in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true ) ) {
				add_settings_section(
					'woocommerce_branding',
					'',
					array( $this, 'section_woocommerce_branding' ),
					'dot_wcb_settings'
				);

				add_settings_field(
					'woocommerce_branding_name',
					__( 'Name', 'woocommerce-branding' ),
					array( $this, 'section_woocommerce_branding_name' ),
					'dot_wcb_settings',
					'woocommerce_branding'
				);

				add_settings_field(
					'woocommerce_branding_icon',
					__( 'Menu Icon', 'woocommerce-branding' ),
					array( $this, 'section_woocommerce_branding_icon' ),
					'dot_wcb_settings',
					'woocommerce_branding'
				);
			}
		}

		/**
		 * Outputs the HTML for the plugin settings page.
		 *
		 * Displays the form for updating WooCommerce branding settings.
		 *
		 * @return void
		 */
		public function dot_wcb_menu_contents() {
			?>
			<div class="wrap">
				<h1><?php esc_html_e( 'WC Branding', 'woocommerce-branding' ); ?></h1>
				<p><?php esc_html_e( 'Rename WooCommerce and change its menu icon in the admin area.', 'woocommerce-branding' ); ?></p>

				<form method="post" action="options.php">
					<?php
					settings_fields( 'dot_wcb_settings' );
					do_settings_sections( 'dot_wcb_settings' );
					submit_button();
					?>
				</form>
			</div>
			<?php
		}

		/**
		 * Outputs the description for the WooCommerce branding section.
		 *
		 * Currently left blank as no description is needed.
		 *
		 * @return void
		 */
		public function section_woocommerce_branding() {
			// Intentionally left blank.
		}

		/**
		 * Outputs the input field for customizing the WooCommerce branding name.
		 *
		 * @return void
		 */
		public function section_woocommerce_branding_name() {
			$options       = get_option( 'dot_wcb_settings' );
			$options       = is_array( $options ) ? $options : array();
			$branding_name = sanitize_text_field( $options['woocommerce_branding_name'] ?? '' );
			?>
			<input
				type="text"
				id="dot_wcb_settings[woocommerce_branding_name]"
				name="dot_wcb_settings[woocommerce_branding_name]"
				class="regular-text"
				value="<?php echo esc_attr( $branding_name ); ?>"
			/>
			<p class="description"><?php esc_html_e( 'Replaces the word "WooCommerce" in the admin menu and WooCommerce admin pages. Leave empty to keep "WooCommerce".', 'woocommerce-branding' ); ?></p>
			<?php
		}

		/**
		 * Outputs the input field and media uploader for customizing the WooCommerce branding icon URL.
		 *
		 * @return void
		 */
		public function section_woocommerce_branding_icon() {
			$options  = get_option( 'dot_wcb_settings' );
			$options  = is_array( $options ) ? $options : array();
			$icon_url = esc_url( $options['woocommerce_branding_icon'] ?? '' );
			?>
			<span class="upload">
				<input
					type="text"
					id="dot_wcb_settings[woocommerce_branding_icon]"
					class="regular-text text-upload"
					name="dot_wcb_settings[woocommerce_branding_icon]"
					value="<?php echo esc_attr( $icon_url ); ?>"
				/>
				<input type="button" class="button button-upload" value="<?php esc_attr_e( 'Upload an Icon', 'woocommerce-branding' ); ?>" />
				<img
					src="<?php echo esc_url( $icon_url ); ?>"
					class="preview-upload"
					alt=""
					style="display: <?php echo '' !== $icon_url ? 'block' : 'none'; ?>; width: 40px; height: 40px; object-fit: contain; margin-top: 8px; padding: 4px; background: #fff; border: 1px solid #c3c4c7;"
				/>
			</span>
			<p class="description"><?php esc_html_e( 'Square PNG or SVG, at least 20 x 20 px. Shown next to the menu name.', 'woocommerce-branding' ); ?></p>
			<?php
		}

		/**
		 * Validates and sanitizes plugin settings before saving.
		 *
		 * @param mixed $input The submitted settings (an array from the settings form).
		 * @return array Sanitized settings array.
		 */
		public function settings_validate( $input ) {
			$input = is_array( $input ) ? $input : array();

			return array(
				'woocommerce_branding_name' => sanitize_text_field( $input['woocommerce_branding_name'] ?? '' ),
				'woocommerce_branding_icon' => esc_url_raw( $input['woocommerce_branding_icon'] ?? '' ),
			);
		}

		/**
		 * Replaces "WooCommerce" with the branding name in WooCommerce's own admin strings.
		 *
		 * Only strings from the woocommerce text domain are changed, and only in the admin area,
		 * so other plugins and the storefront keep their text.
		 *
		 * @param string $translated The translated text.
		 * @param string $text       The original text.
		 * @param string $domain     The text domain.
		 * @return string
		 */
		public function dot_wcb_woocommerce_menu_title( $translated, $text = '', $domain = '' ) {
			if ( 'woocommerce' !== $domain || ! is_admin() ) {
				return $translated;
			}

			return $this->replace_branding( $translated );
		}

		/**
		 * Same as dot_wcb_woocommerce_menu_title() for plural strings.
		 *
		 * @param string $translation The translated text.
		 * @param string $single      The singular form.
		 * @param string $plural      The plural form.
		 * @param int    $number      The number used to pick the form.
		 * @param string $domain      The text domain.
		 * @return string
		 */
		public function dot_wcb_woocommerce_menu_title_plural( $translation, $single = '', $plural = '', $number = 0, $domain = '' ) {
			return $this->dot_wcb_woocommerce_menu_title( $translation, $single, $domain );
		}

		/**
		 * Replaces "WooCommerce" with the saved branding name.
		 *
		 * @param string $text Text to change.
		 * @return string
		 */
		private function replace_branding( $text ) {
			$options       = get_option( 'dot_wcb_settings' );
			$options       = is_array( $options ) ? $options : array();
			$branding_name = sanitize_text_field( $options['woocommerce_branding_name'] ?? '' );

			return '' !== $branding_name ? str_replace( 'WooCommerce', $branding_name, $text ) : $text;
		}

		/**
		 * Adds custom CSS to replace the default WooCommerce admin menu icon
		 * with a custom branding icon defined in plugin settings.
		 */
		public function dot_wcb_woocommerce_icon() {
			$options  = get_option( 'dot_wcb_settings' );
			$options  = is_array( $options ) ? $options : array();
			$icon_url = esc_url( $options['woocommerce_branding_icon'] ?? '' );

			if ( '' === $icon_url ) {
				return;
			}

			$path   = (string) wp_parse_url( $icon_url, PHP_URL_PATH );
			$is_svg = str_ends_with( strtolower( $path ), '.svg' );

			if ( $is_svg ) {
				// Draw the SVG in the menu's own icon colour, so it follows the admin colour scheme and hover states.
				?>
				<style type="text/css">
					#adminmenu #toplevel_page_woocommerce .wp-menu-image {
						background-image: none !important;
					}
					#adminmenu #toplevel_page_woocommerce .wp-menu-image svg {
						display: none !important;
					}
					#adminmenu #toplevel_page_woocommerce .wp-menu-image:before {
						content: '' !important;
						display: block !important;
						box-sizing: content-box;
						width: 20px;
						height: 20px;
						padding: 0;
						margin: 7px auto 0;
						background-color: currentColor;
						-webkit-mask: url('<?php echo esc_url( $icon_url ); ?>') center / contain no-repeat;
						mask: url('<?php echo esc_url( $icon_url ); ?>') center / contain no-repeat;
					}
				</style>
				<?php
				return;
			}
			?>
			<style type="text/css">
				#adminmenu #toplevel_page_woocommerce .wp-menu-image svg,
				#adminmenu #toplevel_page_woocommerce .wp-menu-image:before {
					display: none !important;
				}
				#adminmenu #toplevel_page_woocommerce .wp-menu-image {
					background-image: url('<?php echo esc_url( $icon_url ); ?>') !important;
					background-size: 20px 20px !important;
					background-repeat: no-repeat !important;
					background-position: center center !important;
					width: 36px !important;
					height: 34px !important;
				}
			</style>
			<?php
		}
	}

	/**
	 * Initializes the plugin by creating an instance of the main class.
	 */
	new Themeist_WooCommerce_Branding();
}
