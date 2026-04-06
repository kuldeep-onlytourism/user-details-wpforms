<?php
/**
 * Plugin Name: IMME User Details
 * Plugin URI: https://visa.immi.com
 * Description: Display user form details from WPForms with real-time updates
 * Version: 1.2.3
 * Author: Kuldeep Sharma
 * Author URI: https://profiles.wordpress.org/coolkul/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: imme-user-details
 * Domain Path: /languages
 *
 * @package IMME_User_Details
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants
define( 'IMME_USER_DETAILS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'IMME_USER_DETAILS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'IMME_USER_DETAILS_VERSION', '1.2.3' );

// Load text domain for translations
add_action( 'init', 'imme_user_details_load_textdomain' );
function imme_user_details_load_textdomain() {
	load_plugin_textdomain( 'imme-user-details', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}

// Include plugin files
require_once IMME_USER_DETAILS_PLUGIN_DIR . 'includes/form-data.php';
require_once IMME_USER_DETAILS_PLUGIN_DIR . 'includes/shortcode.php';
require_once IMME_USER_DETAILS_PLUGIN_DIR . 'includes/ajax-handler.php';

// Load admin functionality
if ( is_admin() ) {
	require_once IMME_USER_DETAILS_PLUGIN_DIR . 'admin/settings-page.php';
	require_once IMME_USER_DETAILS_PLUGIN_DIR . 'admin/settings-handler.php';
	
	// Debug AJAX endpoint for testing
	add_action( 'wp_ajax_imme_test_form', 'imme_user_details_test_form' );
	function imme_user_details_test_form() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'No permission' );
		}
		
		$form_id = isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0;
		
		if ( empty( $form_id ) ) {
			wp_send_json_error( 'No form ID' );
		}
		
		// Check if post exists
		$post = get_post( $form_id );
		
		// Get all post meta keys
		$meta_keys = get_post_meta( $form_id );
		
		// Try different possible meta keys
		$form_data = get_post_meta( $form_id, 'wpforms_form_data', true );
		$form_data_alt = get_post_meta( $form_id, '_wpforms_form_data', true );
		$post_content = $post ? $post->post_content : '';
		
		wp_send_json_success( array(
			'form_id' => $form_id,
			'post_exists' => ! is_null( $post ),
			'post_type' => $post ? $post->post_type : 'N/A',
			'post_status' => $post ? $post->post_status : 'N/A',
			'wpforms_active' => function_exists( 'wpforms' ),
			'meta_keys' => array_keys( (array) $meta_keys ),
			'form_data_exists' => ! empty( $form_data ),
			'form_data_alt_exists' => ! empty( $form_data_alt ),
			'form_data_sample' => ! empty( $form_data ) ? array(
				'has_fields' => isset( $form_data['fields'] ),
				'fields_count' => isset( $form_data['fields'] ) ? count( $form_data['fields'] ) : 0,
				'field_ids' => isset( $form_data['fields'] ) ? array_keys( $form_data['fields'] ) : array(),
			) : 'No form data',
			'post_content_length' => strlen( $post_content ),
		) );
	}
}

// Register activation hook
register_activation_hook( __FILE__, 'imme_user_details_activate' );
function imme_user_details_activate() {
	// Set default options
	$defaults = array(
		'form_id'      => '',
		'title'        => esc_html__( 'Details', 'imme-user-details' ),
		'display_fields' => array(),
	);
	
	add_option( 'imme_user_details_settings', $defaults );
}

// Register deactivation hook
register_deactivation_hook( __FILE__, 'imme_user_details_deactivate' );
function imme_user_details_deactivate() {
	// Clean up if needed
}

// Enqueue frontend scripts and styles
add_action( 'wp_enqueue_scripts', 'imme_user_details_enqueue_assets' );
function imme_user_details_enqueue_assets() {
	wp_enqueue_style( 'imme-user-details-style', IMME_USER_DETAILS_PLUGIN_URL . 'assets/css/details-display.css', array(), IMME_USER_DETAILS_VERSION );
	wp_enqueue_script( 'imme-user-details-script', IMME_USER_DETAILS_PLUGIN_URL . 'assets/js/details-display.js', array( 'jquery' ), IMME_USER_DETAILS_VERSION, true );
	
	// Localize script with AJAX settings
	wp_localize_script( 'imme-user-details-script', 'immeUserDetailsAjax', array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'imme_user_details_nonce' ),
	) );
}

// Enqueue admin scripts and styles
add_action( 'admin_enqueue_scripts', 'imme_user_details_enqueue_admin_assets' );
function imme_user_details_enqueue_admin_assets( $hook ) {
	// Only load on our settings page
	if ( 'settings_page_imme-user-details' !== $hook ) {
		return;
	}
	
	// Make sure jQuery is loaded
	wp_enqueue_script( 'jquery' );
}