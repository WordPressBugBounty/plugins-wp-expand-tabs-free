<?php
/**
 * Define the custom post type functionality.
 *
 * Loads and defines the custom post type for this plugin
 * so that it is ready for admin menu under a different post type.
 *
 * @link       https://shapedplugin.com/
 * @since      3.2.0
 *
 * @package    ShapedPlugin\Modules\WPTabs
 * @subpackage Admin
 */

namespace ShapedPlugin\SmartTabsFree\Modules\WPTabs\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Define the custom post type functionality.
 */
class TabsPostType {
	/**
	 * Custom Post Type of the Plugin.
	 *
	 * @since    1.0.0
	 */
	public function register() {
		if ( post_type_exists( 'sp_wp_tabs' ) ) {
			return;
		}
		$capability = apply_filters( 'sp_wp_tabs_ui_permission', 'manage_options' );
		$show_ui    = current_user_can( $capability ) ? true : false;
		$labels     = apply_filters(
			'sp_wp_tabs_post_type_labels',
			array(
				'name'               => esc_html__( 'Tab Groups', 'wp-expand-tabs-free' ),
				'singular_name'      => esc_html__( 'Tabs', 'wp-expand-tabs-free' ),
				'add_new'            => esc_html__( 'Add New', 'wp-expand-tabs-free' ),
				'add_new_item'       => esc_html__( 'Add New Tab Group', 'wp-expand-tabs-free' ),
				'edit_item'          => esc_html__( 'Edit Tab Group', 'wp-expand-tabs-free' ),
				'new_item'           => esc_html__( 'New Tab Group', 'wp-expand-tabs-free' ),
				'view_item'          => esc_html__( 'View Tab Group', 'wp-expand-tabs-free' ),
				'search_items'       => esc_html__( 'Search Tabs', 'wp-expand-tabs-free' ),
				'not_found'          => esc_html__( 'No Tab Group found.', 'wp-expand-tabs-free' ),
				'not_found_in_trash' => esc_html__( 'No Tab Group found in trash.', 'wp-expand-tabs-free' ),
				'parent_item_colon'  => esc_html__( 'Parent Item:', 'wp-expand-tabs-free' ),
				'menu_name'          => esc_html__( 'Smart Tabs', 'wp-expand-tabs-free' ),
				'all_items'          => esc_html__( 'Tab Groups', 'wp-expand-tabs-free' ),
			)
		);

		$args = apply_filters(
			'sp_wp_tabs_post_type_args',
			array(
				'labels'              => $labels,
				'public'              => false,
				'hierarchical'        => false,
				'exclude_from_search' => true,
				'show_ui'             => $show_ui,
				'show_in_admin_bar'   => false,
				'menu_position'       => apply_filters( 'sp_wp_tabs_menu_position', 115 ),
				'menu_icon'           => 'data:image/svg+xml;base64,' . base64_encode(
					'<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" id="Layer_1" x="0px" y="0px" viewBox="0 0 65.8 55.4" style="enable-background:new 0 0 65.8 55.4;" xml:space="preserve">
					<style type="text/css">
						.st0{fill:#A0A5AA;}
					</style>
					<g>
						<g>
							<rect x="22.1" y="15.9" class="st0" width="37.2" height="7.7"/>
							<rect x="22.1" y="5.5" class="st0" width="7.7" height="11.7"/>
							<rect x="39.4" y="5.9" class="st0" width="7.7" height="11.3"/>
						</g>
						<g>
							<path class="st0" d="M65.8,55.4H0V0h65.8V55.4z M7.9,47.5h50V7.9h-50C7.9,7.9,7.9,47.5,7.9,47.5z"/>
						</g>
					</g>
					</svg>'
				),
				'map_meta_cap'        => true,
				'capabilities'        => array( 'create_posts' => $capability ),
				'rewrite'             => false,
				'query_var'           => false,
				'imported'            => true,
				'supports'            => array(
					'title',
				),
			)
		);
		register_post_type( 'sp_wp_tabs', $args );
	}

	/**
	 * Require the plugin's admin capability for per-post actions on the Tabs post type.
	 *
	 * Mapping meta capabilities (edit_post, read_post, delete_post) to a shared
	 * primitive capability such as manage_options via the post type's `capabilities`
	 * argument is not possible: register_post_type() would register that primitive as
	 * a meta-capability alias in the global $post_type_meta_caps map and break every
	 * capability check for it on the site, causing infinite recursion. Enforcing the
	 * boundary here keeps the check scoped to this post type only.
	 *
	 * @param string[] $caps    The mapped primitive capabilities.
	 * @param string   $cap     The meta capability being checked.
	 * @param int      $user_id The user ID.
	 * @param array    $args    The arguments passed to the capability check.
	 * @return string[]
	 */
	public function restrict_caps_to_capability( $caps, $cap, $user_id, $args ) {
		if ( empty( $args[0] ) || ! in_array( $cap, array( 'edit_post', 'read_post', 'delete_post' ), true ) ) {
			return $caps;
		}

		$post = get_post( $args[0] );

		if ( ! $post || 'sp_wp_tabs' !== $post->post_type ) {
			return $caps;
		}

		return array( apply_filters( 'sp_wp_tabs_ui_permission', 'manage_options' ) );
	}

	/**
	 * Change Tabs updated messages.
	 *
	 * @param string $messages The Update messages.
	 * @return statement
	 */
	public function updated_messages( $messages ) {
		global $post, $post_ID;
		$revision_id = isset( $_GET['revision'] ) ? absint( $_GET['revision'] ) : false; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Safe read-only access

		$messages['sp_wp_tabs'] = array(
			0  => '', // Unused. Messages start at index 1.
			1  => sprintf( esc_html__( 'Tabs updated.', 'wp-expand-tabs-free' ) ),
			2  => '',
			3  => '',
			4  => esc_html__( 'Tabs updated.', 'wp-expand-tabs-free' ),
			5  => $revision_id ? sprintf(
				/* translators: %s: post ID. */
				esc_html__( 'Tabs restored to revision from %s', 'wp-expand-tabs-free' ),
				wp_post_revision_title( $revision_id, false )
			) : false,
			6  => sprintf( esc_html__( 'Tabs published.', 'wp-expand-tabs-free' ) ),
			7  => esc_html__( 'Tabs saved.', 'wp-expand-tabs-free' ),
			8  => sprintf( esc_html__( 'Tabs submitted.', 'wp-expand-tabs-free' ) ),
			9  => sprintf(
				/* translators: 1: start strong tag, 2: date time, 3: close strong tag. */
				esc_html__( 'Tabs scheduled for: %1$s %2$s %3$s.', 'wp-expand-tabs-free' ),
				'<strong>',
				date_i18n( 'M j, Y @ G:i', strtotime( $post->post_date ) ),
				'</strong>'
			),
			10 => sprintf( esc_html__( 'Tabs draft updated.', 'wp-expand-tabs-free' ) ),
		);
	}

	/**
	 * Add new custom columns.
	 *
	 * @param [type] $columns The columns.
	 * @return statement
	 */
	public function columns( $columns ) {
		return array(
			'cb'        => '<input type="checkbox" />',
			'title'     => esc_html__( 'Name', 'wp-expand-tabs-free' ),
			'shortcode' => esc_html__( 'Shortcode', 'wp-expand-tabs-free' ),
			'date'      => esc_html__( 'Date', 'wp-expand-tabs-free' ),
		);
	}

	/**
	 * Display admin columns content.
	 *
	 * @param mix    $column The columns.
	 * @param string $post_id The post ID.
	 * @return void
	 */
	public function custom_column( $column, $post_id ) {
		switch ( $column ) {
			case 'shortcode':
				echo '<div class="sp_tab-after-copy-text"><i class="fa fa-check-circle"></i>  ' . esc_html__( 'Shortcode Copied to Clipboard!', 'wp-expand-tabs-free' ) . ' </div><input title="' . esc_attr__( 'copy the shortcode', 'wp-expand-tabs-free' ) . '" style="width: 150px; padding: 6px; text-align: center; cursor: pointer;" type="text" onClick="this.select();" readonly="readonly" value="[wptabs id=&quot;' . esc_attr( $post_id ) . '&quot;]"/>';
				break;
			default:
				echo '';
		}
	}
}
