<?php
/**
 * Settings Handler
 *
 * @package IMME_User_Details
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Clear form cache when WPForms are updated
add_action( 'save_post_wpforms', 'imme_user_details_clear_form_cache' );
add_action( 'delete_post', 'imme_user_details_clear_form_cache' );
function imme_user_details_clear_form_cache() {
	wp_cache_delete( 'imme_wpforms_list' );
}
