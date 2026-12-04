<?php
/**
 * Framework setup.class file.
 *
 * @link http://shapedplugin.com
 * @since 2.0.0
 *
 * @package wp-expand-tabs-free
 * @subpackage wp-expand-tabs-free/Framework
 */

namespace ShapedPlugin\SmartTabsFree\Lib\CSFramework\Classes;

if ( ! defined( 'ABSPATH' ) ) {
	die; } // Cannot access directly.

use ShapedPlugin\SmartTabsFree\Core\Constants;

if ( ! class_exists( 'ShapedPlugin\SmartTabsFree\Lib\CSFramework\Classes\SP_CSFramework' ) ) {
	/**
	 *
	 * Setup Class
	 *
	 * @since 1.0.0
	 * @version 1.0.0
	 */
	class SP_CSFramework {
		/**
		 * Constants.
		 *
		 * @var string
		 */
		public static $version = '2.1.5';
		/**
		 * Premium or not.
		 *
		 * @var boolean
		 */
		public static $premium = true;
		/**
		 * Directory.
		 *
		 * @var string
		 */
		public static $dir = null;
		/**
		 * URL
		 *
		 * @var string
		 */
		public static $url = null;
		/**
		 * Initiated.
		 *
		 * @var array
		 */
		public static $inited = array();
		/**
		 * The fields array.
		 *
		 * @var array
		 */
		public static $fields = array();
		/**
		 * The arguments.
		 *
		 * @var array
		 */
		public static $args = array(
			'options'   => array(),
			'metaboxes' => array(),
		);

		/**
		 * Shortcode instances.
		 *
		 * @var array
		 */
		public static $shortcode_instances = array();

		/**
		 * Init.
		 *
		 * @return void
		 */
		public static function init() {

			// init action.
			do_action( 'wptabspro_init' );

			// set constants.
			self::constants();

			// include files.
			self::includes();

			add_action( 'after_setup_theme', array( self::class, 'setup' ) );
			add_action( 'init', array( self::class, 'setup' ) );
			add_action( 'switch_theme', array( self::class, 'setup' ) );
			add_action( 'admin_enqueue_scripts', array( self::class, 'add_admin_enqueue_scripts' ), 20 );
			add_action( 'admin_head', array( self::class, 'add_admin_head_css' ), 99 );
		}

		/**
		 * Setup.
		 *
		 * @return void
		 */
		public static function setup() {

			// setup options.
			$params = array();
			if ( ! empty( self::$args['options'] ) ) {
				foreach ( self::$args['options'] as $key => $value ) {
					if ( ! empty( self::$args['sections'][ $key ] ) && ! isset( self::$inited[ $key ] ) ) {

						$params['args']       = $value;
						$params['sections']   = self::$args['sections'][ $key ];
						self::$inited[ $key ] = true;

						\SP_WP_TABS_Options::instance( $key, $params );

						if ( ! empty( $value['show_in_customizer'] ) ) {
							$value['output_css']                     = false;
							$value['enqueue_webfont']                = false;
							self::$args['customize_options'][ $key ] = $value;
							self::$inited[ $key ]                    = null;
						}
					}
				}
			}

			// setup metaboxes.
			$params = array();
			if ( ! empty( self::$args['metaboxes'] ) ) {
				foreach ( self::$args['metaboxes'] as $key => $value ) {
					if ( ! empty( self::$args['sections'][ $key ] ) && ! isset( self::$inited[ $key ] ) ) {

						$params['args']       = $value;
						$params['sections']   = self::$args['sections'][ $key ];
						self::$inited[ $key ] = true;

						\SP_WP_TABS_Metabox::instance( $key, $params );

					}
				}
			}

			do_action( 'wptabspro_loaded' );
		}

		/**
		 * Create options.
		 *
		 * @param string $id The option ID.
		 * @param array  $args The arguments array.
		 * @return void
		 */
		// phpcs:ignore -- WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid
		public static function createOptions( $id, $args = array() ) {
			self::$args['options'][ $id ] = $args;
		}

		/**
		 * Create metabox options.
		 *
		 * @param string $id The option ID.
		 * @param array  $args The arguments array.
		 * @return void
		 */
		// phpcs:ignore -- WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid
		public static function createMetabox( $id, $args = array() ) {
			self::$args['metaboxes'][ $id ] = $args;
		}

		/**
		 * Create sections.
		 *
		 * @param string $id The option ID.
		 * @param array  $sections The sections array.
		 * @return void
		 */
		// phpcs:ignore -- WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid
		public static function createSection( $id, $sections ) {
			self::$args['sections'][ $id ][] = $sections;
			self::set_used_fields( $sections );
		}

		/**
		 * Constants.
		 *
		 * @return void
		 */
		public static function constants() {

			// we need this path-finder code for set URL of framework.
			$dirname        = wp_normalize_path( dirname( __DIR__ ) );
			$theme_dir      = wp_normalize_path( get_parent_theme_file_path() );
			$plugin_dir     = wp_normalize_path( WP_PLUGIN_DIR );
			$located_plugin = ( preg_match( '#' . self::sanitize_dirname( $plugin_dir ) . '#', self::sanitize_dirname( $dirname ) ) ) ? true : false;
			$directory      = ( $located_plugin ) ? $plugin_dir : $theme_dir;
			$directory_uri  = ( $located_plugin ) ? WP_PLUGIN_URL : get_parent_theme_file_uri();
			$foldername     = str_replace( $directory, '', $dirname );
			$protocol_uri   = ( is_ssl() ) ? 'https' : 'http';
			$directory_uri  = set_url_scheme( $directory_uri, $protocol_uri );

			self::$dir = $dirname;
			self::$url = $directory_uri . $foldername;
		}

		/**
		 * Include plugin files.
		 *
		 * @param string  $file Plugin files.
		 * @param boolean $load Load files.
		 *
		 * @return mixed
		 */
		public static function include_plugin_file( $file, $load = true ) {

			$path     = '';
			$file     = ltrim( $file, '/' );
			$override = apply_filters( 'wptabspro_override', 'wptabspro-override' );

			if ( file_exists( get_parent_theme_file_path( $override . '/' . $file ) ) ) {
				$path = get_parent_theme_file_path( $override . '/' . $file );
			} elseif ( file_exists( get_theme_file_path( $override . '/' . $file ) ) ) {
				$path = get_theme_file_path( $override . '/' . $file );
			} elseif ( file_exists( self::$dir . '/' . $override . '/' . $file ) ) {
				$path = self::$dir . '/' . $override . '/' . $file;
			} elseif ( file_exists( self::$dir . '/' . $file ) ) {
				$path = self::$dir . '/' . $file;
			}

			if ( ! empty( $path ) && ! empty( $file ) && $load ) {

				global $wp_query;

				if ( is_object( $wp_query ) && function_exists( 'load_template' ) ) {

					load_template( $path, true );

				} else {

					require_once $path;

				}
			} else {

				return self::$dir . '/' . $file;

			}
		}

		/**
		 * Is plugin active.
		 *
		 * @param string $file The plugin file.
		 * @return boolean
		 */
		public static function is_active_plugin( $file = '' ) {
			return in_array( $file, (array) get_option( 'active_plugins', array() ), true );
		}

		/**
		 * Sanitize dirname.
		 *
		 * @param string $dirname The directory name.
		 * @return string
		 */
		public static function sanitize_dirname( $dirname ) {
			return preg_replace( '/[^A-Za-z]/', '', $dirname );
		}

		/**
		 * Set plugin url.
		 *
		 * @param string $file Plugin url.
		 */
		public static function include_plugin_url( $file ) {
			return esc_url( Constants::url() . 'src/Lib/CSFramework/' ) . '/' . ltrim( $file, '/' );
		}

		/**
		 * General includes.
		 *
		 * @return void
		 */
		public static function includes() {

			// includes helpers.
			self::include_plugin_file( 'functions/actions.php' );
			self::include_plugin_file( 'functions/helpers.php' );
			self::include_plugin_file( 'functions/sanitize.php' );
			self::include_plugin_file( 'functions/validate.php' );

			// includes classes.
			self::include_plugin_file( 'Classes/abstract.class.php' );
			self::include_plugin_file( 'Classes/fields.class.php' );
			self::include_plugin_file( 'Classes/options.class.php' );
			self::include_plugin_file( 'Classes/metabox.class.php' );
		}

		/**
		 * Include field.
		 *
		 * @param string $type File type.
		 * @return void
		 */
		public static function maybe_include_field( $type = '' ) {
			if ( ! class_exists( 'SP_WP_TABS_Field_' . $type ) && class_exists( 'SP_WP_TABS_Fields' ) ) {
				self::include_plugin_file( 'fields/' . $type . '/' . $type . '.php' );
			}
		}

		/**
		 * Get all of fields.
		 *
		 * @param array $sections All the sections used in the plugin.
		 * @return void
		 */
		public static function set_used_fields( $sections ) {

			if ( ! empty( $sections['fields'] ) ) {

				foreach ( $sections['fields'] as $field ) {

					if ( ! empty( $field['fields'] ) ) {
						self::set_used_fields( $field );
					}

					if ( ! empty( $field['tabs'] ) ) {
						self::set_used_fields( array( 'fields' => $field['tabs'] ) );
					}

					if ( ! empty( $field['accordions'] ) ) {
						self::set_used_fields( array( 'fields' => $field['accordions'] ) );
					}

					if ( ! empty( $field['type'] ) ) {
						self::$fields[ $field['type'] ] = $field;
					}
				}
			}
		}

		/**
		 * Enqueue admin and fields styles and scripts.
		 *
		 * @param string $hook Hooks.
		 * @return void
		 */
		public static function add_admin_enqueue_scripts( $hook ) {

			$current_screen        = get_current_screen();
			$the_current_post_type = $current_screen->post_type;
			if ( 'sp_wp_tabs' === $the_current_post_type || 'sp_products_tabs' === $the_current_post_type ) {

				// check for developer mode.
				$min = ( apply_filters( 'wptabspro_dev_mode', false ) || WP_DEBUG ) ? '' : '.min';

				// admin utilities.
				wp_enqueue_media();

				// wp color picker.
				wp_enqueue_style( 'wp-color-picker' );
				wp_enqueue_script( 'wp-color-picker' );

				// framework core styles.
				wp_enqueue_style( 'wptabspro', self::include_plugin_url( 'assets/css/wptabspro' . $min . '.css' ), array(), Constants::VERSION, 'all' );
				wp_enqueue_style( 'wptabspro-product-tabs-icons', self::include_plugin_url( 'assets/css/fontello' . $min . '.css' ), array(), Constants::VERSION, 'all' );

				// rtl styles.
				if ( is_rtl() ) {
					wp_enqueue_style( 'wptabspro-rtl', self::include_plugin_url( 'assets/css/wptabspro-rtl' . $min . '.css' ), array(), Constants::VERSION, 'all' );
				}

				// framework core scripts.
				wp_enqueue_script( 'wptabspro-plugins', self::include_plugin_url( 'assets/js/wptabspro-plugins' . $min . '.js' ), array(), Constants::VERSION, true );
				wp_enqueue_script( 'wptabspro', self::include_plugin_url( 'assets/js/wptabspro' . $min . '.js' ), array( 'wptabspro-plugins' ), Constants::VERSION, true );
				wp_enqueue_script( 'sptpro-collapse' );

				wp_localize_script(
					'wptabspro',
					'wptabspro_vars',
					array(
						'pluginsUrl'           => Constants::url(),
						'adminImgUrl'          => Constants::wp_tabs_url() . 'Admin/Assets/img/tabs-alignment',
						'adminTabsAlignment'   => Constants::wp_tabs_url() . 'Admin/Assets/img/tabs-alignment',
						'ajax_url'             => admin_url( 'admin-ajax.php' ),
						'previewTabConfigJS'   => esc_url( Constants::wp_tabs_url() . 'Frontend/Assets/js/wp-tabs-public' . $min . '.js' ),
						'previewCollapseTabJS' => esc_url( Constants::wp_tabs_url() . 'Frontend/Assets/js/collapse' . $min . '.js' ),
						'previewTabJS'         => esc_url( Constants::wp_tabs_url() . 'Frontend/Assets/js/tab' . $min . '.js' ),
						'tabs_order_nonce'     => wp_create_nonce( 'sp-product-tabs-order-nonce-verification' ),
						'tabs_toggle_nonce'    => wp_create_nonce( 'sp-product-tabs-nonce-verification' ),
						'color_palette'        => apply_filters( 'wptabspro_color_palette', array() ),
						'i18n'                 => array(
							// global localize.
							'confirm'             => esc_html__( 'Are you sure?', 'wp-expand-tabs-free' ),
							'reset_notification'  => esc_html__( 'Restoring options.', 'wp-expand-tabs-free' ),
							'import_notification' => esc_html__( 'Importing options.', 'wp-expand-tabs-free' ),

							// chosen localize.
							'typing_text'         => esc_html__( 'Please enter %s or more characters', 'wp-expand-tabs-free' ),// phpcs:ignore
							'searching_text'      => esc_html__( 'Searching...', 'wp-expand-tabs-free' ),
							'no_results_text'     => esc_html__( 'No results match', 'wp-expand-tabs-free' ),

							// settings, tools and product tabs screens (plain text, set with jQuery .text()/.val()/alert()).
							'exported_success'    => __( 'Exported successfully!', 'wp-expand-tabs-free' ),
							'no_tabs_selected'    => __( 'No tabs group selected.', 'wp-expand-tabs-free' ),
							'imported_success'    => __( 'Imported successfully!', 'wp-expand-tabs-free' ),
							'something_wrong'     => __( 'Something went wrong!', 'wp-expand-tabs-free' ),
							'no_json_chosen'      => __( 'No exported json file chosen.', 'wp-expand-tabs-free' ),
							'save_settings'       => __( 'Save Settings', 'wp-expand-tabs-free' ),
							'changes_saved'       => __( 'Changes Saved', 'wp-expand-tabs-free' ),
							'order_save_failed'   => __( 'Order saving failed.', 'wp-expand-tabs-free' ),
							'tab_enabled'         => __( 'Tab enabled successfully', 'wp-expand-tabs-free' ),
							'tab_disabled'        => __( 'Tab disabled successfully', 'wp-expand-tabs-free' ),
						),
					)
				);

				// load admin enqueue scripts and styles.
				$enqueued = array();

				if ( ! empty( self::$fields ) ) {
					foreach ( self::$fields as $field ) {
						if ( ! empty( $field['type'] ) ) {
							$classname = 'SP_WP_TABS_Field_' . $field['type'];
							self::maybe_include_field( $field['type'] );
							if ( class_exists( $classname ) && method_exists( $classname, 'enqueue' ) ) {
								$instance = new $classname( $field );
								if ( method_exists( $classname, 'enqueue' ) ) {
									$instance->enqueue();
								}
								unset( $instance );
							}
						}
					}
				}

				do_action( 'wptabspro_enqueue' );
			}
		}

		/**
		 * WP 5.2 fallback.
		 * This function has been created as temporary.
		 * It will be remove after stable version of wp 5.3.
		 *
		 * @return void
		 */
		public static function add_admin_head_css() {

			global $wp_version;

			$current_branch = implode( '.', array_slice( preg_split( '/[.-]/', $wp_version ), 0, 2 ) );

			if ( version_compare( $current_branch, '5.3', '<' ) ) {

				echo '<style type="text/css">
          .wptabspro-field-slider .wptabspro--unit,
          .wptabspro-field-border .wptabspro--label,
          .wptabspro-field-spacing .wptabspro--label,
          .wptabspro-field-dimensions .wptabspro--label,
          .wptabspro-field-spinner .ui-button-text-only{
            border-color: #ddd;
          }
          .wptabspro-warning-primary{
            box-shadow: 0 1px 0 #bd2130 !important;
          }
          .wptabspro-warning-primary:focus{
            box-shadow: none !important;
          }
        </style>';

			}
		}

		/**
		 * Render the "Upgrade to Pro" section markup.
		 *
		 * @return string HTML content for the upgrade section.
		 */
		public static function upgrade_to_pro_section() {
			return '<div class="smart-tabs-upgrade-to-pro-section">
				<h2>' . esc_html__( 'Unlock the Full Potential of Your Product Tabs with Pro', 'wp-expand-tabs-free' ) . '</h2>
				<p>' . esc_html__( 'Upgrade to Pro and unlock powerful features that take your product pages to the next level – boosting engagement and sales, all managed in one place.', 'wp-expand-tabs-free' ) . '</p>
				<div class="features-wrapper">
					<ul class="features-list">
							<li><i class="icon-feature-list-checkmark"></i> ' . sprintf(
								/* translators: 1, 2, 3: linked layout names. */
								esc_html__( '6+ Product Tab Layouts (%1$s, %2$s, %3$s, etc.)', 'wp-expand-tabs-free' ),
								'<a href="https://demo.wptabs.com/product/nike-sportswear-jdi/" target="_blank">' . esc_html__( 'Horizontal', 'wp-expand-tabs-free' ) . '</a>',
								'<a href="https://demo.wptabs.com/vertical-left-product-tabs/product/meta-quest-3-vr-headset/" target="_blank">' . esc_html__( 'Vertical', 'wp-expand-tabs-free' ) . '</a>',
								'<a href="https://demo.wptabs.com/accordion-product-tabs/product/hot-air-balloon-flight/" target="_blank">' . esc_html__( 'Accordion', 'wp-expand-tabs-free' ) . '</a>'
							) . '</li>
							<li><i class="icon-feature-list-checkmark"></i> ' . esc_html__( 'Override/Edit Tab Content Per Product', 'wp-expand-tabs-free' ) . '</li>
							<li><i class="icon-feature-list-checkmark"></i> ' . sprintf(
								/* translators: 1: opening link tag, 2: closing link tag. */
								esc_html__( 'Create %1$sGlobal Tabs%2$s for All Products or Selected Categories', 'wp-expand-tabs-free' ),
								'<a href="https://youtu.be/G2JKSq3j9IM?si=qMZLtTf5S5AVh6kt" target="_blank" rel="noopener noreferrer">',
								'</a>'
							) . '</li>
							<li><i class="icon-feature-list-checkmark"></i> ' . esc_html__( 'Show Tabs for Specific Products, Categories, Tags, Brands, SKUs, etc.', 'wp-expand-tabs-free' ) . '</li>
							<li><i class="icon-feature-list-checkmark"></i> ' . sprintf(
								/* translators: 1: opening link tag, 2: closing link tag. */
								esc_html__( 'Add %1$sImage Gallery%2$s Tabs with Lightbox', 'wp-expand-tabs-free' ),
								'<a href="https://youtu.be/4lY8YLmYgjo?si=2p1Q_AaIcwMEaB23" target="_blank" rel="noopener noreferrer">',
								'</a>'
							) . '</li>
							<li><i class="icon-feature-list-checkmark"></i> ' . sprintf(
								/* translators: 1: opening link tag, 2: closing link tag. */
								esc_html__( 'Add %1$sVideo Gallery%2$s Tabs with Lightbox (Self-Hosted, YouTube, etc.)', 'wp-expand-tabs-free' ),
								'<a href="https://youtu.be/deauuZ6IObA?si=guX4CogUqnd4nHca" target="_blank" rel="noopener noreferrer">',
								'</a>'
							) . '</li>
							<li><i class="icon-feature-list-checkmark"></i> ' . sprintf(
								/* translators: 1: opening link tag, 2: closing link tag. */
								esc_html__( 'Add %1$sFAQ Tabs%2$s to Answer Common Questions', 'wp-expand-tabs-free' ),
								'<a href="https://youtu.be/JtpKFwuFiDg?si=mo4YsmF-zgv1fHSz" target="_blank" rel="noopener noreferrer">',
								'</a>'
							) . '</li>
							<li><i class="icon-feature-list-checkmark"></i> ' . sprintf(
								/* translators: 1: opening link tag, 2: closing link tag. */
								esc_html__( 'Add %1$sDownload Tabs%2$s for PDFs, Manuals, etc.', 'wp-expand-tabs-free' ),
								'<a href="https://youtu.be/UoLOhAJW3ZI?si=lo_HIsRed0gj8kcQ" target="_blank" rel="noopener noreferrer">',
								'</a>'
							) . '</li>
							<li><i class="icon-feature-list-checkmark"></i> ' . sprintf(
								/* translators: 1: opening link tag, 2: closing link tag. */
								esc_html__( 'Add Google %1$sMap Tabs%2$s for Store Address & Pickup Points', 'wp-expand-tabs-free' ),
								'<a href="https://youtu.be/DJxwcmfhabM?si=6mSC4OsGeZGZN7iD" target="_blank" rel="noopener noreferrer">',
								'</a>'
							) . '</li>
							<li><i class="icon-feature-list-checkmark"></i> ' . sprintf(
								/* translators: 1: opening link tag, 2: closing link tag. */
								esc_html__( 'Add %1$sContact Form%2$s Tabs to Get Customer Queries', 'wp-expand-tabs-free' ),
								'<a href="https://youtu.be/yFOZGaCabvo?si=qhRow33QCEQEhJTa" target="_blank" rel="noopener noreferrer">',
								'</a>'
							) . '</li>
					</ul>
					<ul class="features-list">
							<li><i class="icon-feature-list-checkmark"></i> ' . sprintf(
								/* translators: 1-5: linked tab style names. */
								esc_html__( '5 Horizontal Tabs Styles (%1$s, %2$s, %3$s, %4$s, %5$s, etc.)', 'wp-expand-tabs-free' ),
								'<a href="https://demo.wptabs.com/product/nike-sportswear-jdi/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Bottom Line', 'wp-expand-tabs-free' ) . '</a>',
								'<a href="https://demo.wptabs.com/horizontal-topline-tabs-style/product/apple-watch-ultra-2/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Top Line', 'wp-expand-tabs-free' ) . '</a>',
								'<a href="https://demo.wptabs.com/horizontal-classic-tabs-style/product/adjustable-dumbbell-set/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Classic', 'wp-expand-tabs-free' ) . '</a>',
								'<a href="https://demo.wptabs.com/horizontal-button-tabs-style/product/meta-quest-3-vr-headset/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Button', 'wp-expand-tabs-free' ) . '</a>',
								'<a href="https://demo.wptabs.com/horizontal-rounded-tabs-style/product/the-alchemist/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Rounded', 'wp-expand-tabs-free' ) . '</a>'
							) . '</li>
							<li><i class="icon-feature-list-checkmark"></i> ' . sprintf(
								/* translators: 1-4: linked tab style names. */
								esc_html__( '4 Vertical Tabs Styles (%1$s, %2$s, %3$s, %4$s, etc.)', 'wp-expand-tabs-free' ),
								'<a href="https://demo.wptabs.com/vertical-left-product-tabs/product/meta-quest-3-vr-headset/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Default', 'wp-expand-tabs-free' ) . '</a>',
								'<a href="https://demo.wptabs.com/vertical-left-classic-tabs-style/product/apple-watch-ultra-2/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Classic', 'wp-expand-tabs-free' ) . '</a>',
								'<a href="https://demo.wptabs.com/vertical-left-button-tabs-style/product/adjustable-dumbbell-set/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Button', 'wp-expand-tabs-free' ) . '</a>',
								'<a href="https://demo.wptabs.com/vertical-left-rounded-tabs-style/product/ai-powered-design-workshop/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Rounded', 'wp-expand-tabs-free' ) . '</a>'
							) . '</li>
							<li><i class="icon-feature-list-checkmark"></i> ' . sprintf(
								/* translators: 1: opening link tag, 2: closing link tag. */
								esc_html__( 'Add Tab %1$sIcon from Library%2$s or Upload Custom', 'wp-expand-tabs-free' ),
								'<a href="https://youtu.be/hpZmF04RvWs?si=6zyjDD-0vWLDGfRf" target="_blank" rel="noopener noreferrer">',
								'</a>'
							) . '</li>
							<li><i class="icon-feature-list-checkmark"></i> ' . esc_html__( 'Reorder Tabs Easily with Drag & Drop', 'wp-expand-tabs-free' ) . '</li>
							<li><i class="icon-feature-list-checkmark"></i> ' . esc_html__( 'Rename Default WooCommerce Tabs (Description, Additional Info, Reviews)', 'wp-expand-tabs-free' ) . '</li>
							<li><i class="icon-feature-list-checkmark"></i> ' . sprintf(
								/* translators: 1: opening link tag, 2: closing link tag. */
								esc_html__( '%1$sDisable or Edit Default WooCommerce Tabs%2$s', 'wp-expand-tabs-free' ),
								'<a href="https://youtu.be/q3WVNXSV3Lo?si=8d3MN4zQtzhhOhbq" target="_blank" rel="noopener noreferrer">',
								'</a>'
							) . '</li>
							<li><i class="icon-feature-list-checkmark"></i> ' . esc_html__( 'Replace or Hide Default Related Products with Custom, Specific, Best-Selling, or On-Sale Products.', 'wp-expand-tabs-free' ) . '</li>
							<li><i class="icon-feature-list-checkmark"></i> ' . esc_html__( 'Works great with Elementor and Divi single product templates', 'wp-expand-tabs-free' ) . '</li>
							<li><i class="icon-feature-list-checkmark"></i> ' . esc_html__( '200+ Customizable Options to Match Your Store Style', 'wp-expand-tabs-free' ) . '</li>
							<li><i class="icon-feature-list-checkmark"></i> ' . esc_html__( 'Dedicated customer support from our top-tier team and much more.', 'wp-expand-tabs-free' ) . '</li>
					</ul>
				</div>

				<a href="https://wptabs.com/pricing/" target="_blank" rel="noopener noreferrer" class="upgrade-btn">' . esc_html__( 'Upgrade to Pro', 'wp-expand-tabs-free' ) . '</a>
			</div>';
		}

		/**
		 * Add a new framework field.
		 *
		 * @param array  $field The fields array.
		 * @param string $value The field value.
		 * @param string $unique The unique string.
		 * @param string $where The position to show the fields.
		 * @param string $parent If the fields has parent.
		 * @return void
		 */
		public static function field( $field = array(), $value = '', $unique = '', $where = '', $parent = '' ) {

			// Check for unallow fields.
			if ( ! empty( $field['_notice'] ) ) {

				$field_type = $field['type'];

				$field            = array();
				$field['content'] = sprintf( esc_html__( 'Ooops! This field type (%s) can not be used here, yet.', 'wp-expand-tabs-free' ), '<strong>' . $field_type . '</strong>' ); // phpcs:ignore
				$field['type']    = 'notice';
				$field['style']   = 'danger';

			}

			$depend     = '';
			$hidden     = '';
			$unique     = ( ! empty( $unique ) ) ? $unique : '';
			$class      = ( ! empty( $field['class'] ) ) ? ' ' . esc_attr( $field['class'] ) : '';
			$is_pseudo  = ( ! empty( $field['pseudo'] ) ) ? ' wptabspro-pseudo-field' : '';
			$field_type = ( ! empty( $field['type'] ) ) ? esc_attr( $field['type'] ) : '';

			if ( ! empty( $field['dependency'] ) ) {
				$dependency      = $field['dependency'];
				$hidden          = ' hidden';
				$data_controller = '';
				$data_condition  = '';
				$data_value      = '';
				$data_global     = '';

				if ( is_array( $dependency[0] ) ) {
					$data_controller = implode( '|', array_column( $dependency, 0 ) );
					$data_condition  = implode( '|', array_column( $dependency, 1 ) );
					$data_value      = implode( '|', array_column( $dependency, 2 ) );
					$data_global     = implode( '|', array_column( $dependency, 3 ) );
				} else {
					$data_controller = ( ! empty( $dependency[0] ) ) ? $dependency[0] : '';
					$data_condition  = ( ! empty( $dependency[1] ) ) ? $dependency[1] : '';
					$data_value      = ( ! empty( $dependency[2] ) ) ? $dependency[2] : '';
					$data_global     = ( ! empty( $dependency[3] ) ) ? $dependency[3] : '';
				}

				$depend .= ' data-controller="' . esc_attr( $data_controller ) . '"';
				$depend .= ' data-condition="' . esc_attr( $data_condition ) . '"';
				$depend .= ' data-value="' . esc_attr( $data_value ) . '"';
				$depend .= ( ! empty( $data_global ) ) ? ' data-depend-global="true"' : '';
			}

			if ( ! empty( $field_type ) ) {
				// These attributes has been sanitized above.
				echo '<div class="wptabspro-field wptabspro-field-' . esc_attr( $field_type ) . esc_attr( $is_pseudo ) . esc_attr( $class ) . esc_attr( $hidden ) . '"' . wp_kses_post( $depend ) . '>';

				if ( ! empty( $field['fancy_title'] ) ) {
					echo '<div class="wptabspro-fancy-title">' . wp_kses_post( $field['fancy_title'] ) . '</div>';
				}

				if ( ! empty( $field['title'] ) ) {
					$subtitle = ( ! empty( $field['subtitle'] ) ) ? '<p class="wptabspro-text-subtitle">' . $field['subtitle'] . '</p>' : '';

					$title_help = '';
					if ( ! empty( $field['title_help'] ) || ! empty( $field['title_video'] ) ) {
						$help_text       = ! empty( $field['title_help'] ) ? $field['title_help'] : '';
						$icon_type       = ! empty( $field['title_video'] ) ? 'video_info.svg' : 'info.svg';
						$video_help_attr = ! empty( $field['title_video'] ) ? ' title-video-help' : '';
						$title_help      = sprintf(
							'<span class="wptabspro-help wptabspro-title-help">
							<span class="wptabspro-help-text ' . esc_attr( $video_help_attr ) . '">%s</span><span class="tooltip-icon"><img src="%s"></span></span>',
							$help_text . ( ! empty( $field['title_video'] ) ? $field['title_video'] : '' ),
							self::include_plugin_url( 'assets/images/' . $icon_type )
						);
					}

					echo '<div class="wptabspro-title"><h4>' . wp_kses_post( $field['title'] ) . '</h4>' . $title_help . wp_kses_post( $subtitle ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}

				echo ( ! empty( $field['title'] ) || ! empty( $field['fancy_title'] ) ) ? '<div class="wptabspro-fieldset">' : '';

				$value = ( ! isset( $value ) && isset( $field['default'] ) ) ? $field['default'] : $value;
				$value = ( isset( $field['value'] ) ) ? $field['value'] : $value;

				self::maybe_include_field( $field_type );

				$classname = 'SP_WP_TABS_Field_' . $field_type;

				if ( class_exists( $classname ) ) {
					$instance = new $classname( $field, $value, $unique, $where, $parent );
					$instance->render();
				} else {
					echo '<p>' . esc_html__( 'This field class is not available!', 'wp-expand-tabs-free' ) . '</p>';
				}
			} else {
				echo '<p>' . esc_html__( 'This type is not found!', 'wp-expand-tabs-free' ) . '</p>';
			}

			echo ( ! empty( $field['title'] ) || ! empty( $field['fancy_title'] ) ) ? '</div>' : '';
			echo '<div class="clear"></div>';
			echo '</div>';
		}
	}

	SP_CSFramework::init();
}
