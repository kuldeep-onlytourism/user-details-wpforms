<?php
/**
 * WPForms form data helpers
 *
 * @package IMME_User_Details
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get WPForms form data array for a given form ID.
 *
 * @param int $form_id Form ID.
 * @return array
 */
function imme_user_details_get_form_data( $form_id = 0 ) {
	$form_id = absint( $form_id );
	if ( empty( $form_id ) ) {
		return array();
	}

	$form_data = get_post_meta( $form_id, 'wpforms_form_data', true );

	if ( empty( $form_data ) ) {
		$form_data = get_post_meta( $form_id, '_wpforms_form_data', true );
	}

	if ( empty( $form_data ) ) {
		$post = get_post( $form_id );
		if ( $post && ! empty( $post->post_content ) ) {
			if ( function_exists( 'wpforms_decode' ) ) {
				$decoded = wpforms_decode( $post->post_content );
			} else {
				$decoded = json_decode( wp_unslash( $post->post_content ), true );
				if ( empty( $decoded ) ) {
					$maybe = maybe_unserialize( $post->post_content );
					if ( is_array( $maybe ) ) {
						$decoded = $maybe;
					}
				}
			}

			if ( is_array( $decoded ) ) {
				$form_data = $decoded;
			}
		}
	}

	return is_array( $form_data ) ? $form_data : array();
}
