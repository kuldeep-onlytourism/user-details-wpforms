<?php
/**
 * AJAX Handler for form field updates
 *
 * @package IMME_User_Details
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// AJAX handler for getting form fields (for admin)
add_action( 'wp_ajax_imme_get_form_fields', 'imme_user_details_ajax_get_form_fields' );
function imme_user_details_ajax_get_form_fields() {
	// Check user capabilities for admin first
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Insufficient permissions', 'imme-user-details' ) ), 403 );
	}
	
	// Verify nonce - check both $_POST and request header
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'imme_form_fields_nonce' ) ) {
		// Log for debugging
		error_log( 'IMME: Nonce verification failed. Nonce: ' . $nonce );
		wp_send_json_error( array( 'message' => esc_html__( 'Security check failed', 'imme-user-details' ) ), 403 );
	}
	
	$form_id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0;
	
	if ( empty( $form_id ) ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Invalid form ID', 'imme-user-details' ) ), 400 );
	}
	
	// Log what we're looking for
	error_log( 'IMME: Getting fields for form ID: ' . $form_id );
	
	// Get form fields directly from this function
	$fields = imme_user_details_get_form_fields_ajax( $form_id );
	
	error_log( 'IMME: Found ' . count( $fields ) . ' fields' );
	
	wp_send_json_success( array( 'fields' => $fields ) );
}

// Helper function to get form fields for AJAX
function imme_user_details_get_form_fields_ajax( $form_id = 0 ) {
	$fields = array();
	
	if ( empty( $form_id ) ) {
		return $fields;
	}
	
	$form_id = absint( $form_id );
	
	// Cache the form fields
	$cache_key = 'imme_form_' . $form_id . '_fields';
	$cached_fields = wp_cache_get( $cache_key );
	
	if ( false !== $cached_fields ) {
		return $cached_fields;
	}
	
	$form_data = imme_user_details_get_form_data( $form_id );
	
	error_log( 'IMME: Form data retrieved: ' . ( ! empty( $form_data ) ? 'YES' : 'NO' ) );
	
	if ( empty( $form_data ) || ! is_array( $form_data ) || ! isset( $form_data['fields'] ) ) {
		// Cache empty result
		error_log( 'IMME: No fields key in form data' );
		wp_cache_set( $cache_key, $fields, '', 3600 );
		return $fields;
	}
	
	error_log( 'IMME: Processing ' . count( $form_data['fields'] ) . ' fields' );
	
	// Process fields
	foreach ( $form_data['fields'] as $field ) {
		// Skip upload fields
		if ( isset( $field['type'] ) && 'file-upload' === $field['type'] ) {
			continue;
		}
		
		// Skip hidden fields and other non-displayable types
		if ( isset( $field['type'] ) && in_array( $field['type'], array( 'divider', 'html', 'page-break' ), true ) ) {
			continue;
		}
		
		// Only include fields with id and label
		if ( isset( $field['id'] ) && isset( $field['label'] ) && ! empty( $field['id'] ) ) {
			$fields[] = array(
				'id'    => $field['id'],
				'label' => $field['label'],
				'type'  => isset( $field['type'] ) ? $field['type'] : 'text',
			);
			error_log( 'IMME: Added field ' . $field['id'] . ': ' . $field['label'] );
		}
	}
	
	error_log( 'IMME: Total fields after filtering: ' . count( $fields ) );
	
	// Cache the result
	wp_cache_set( $cache_key, $fields, '', 3600 );
	
	return $fields;
}

// AJAX handler for getting form field values (frontend)
add_action( 'wp_ajax_imme_get_form_data', 'imme_user_details_ajax_get_form_data' );
add_action( 'wp_ajax_nopriv_imme_get_form_data', 'imme_user_details_ajax_get_form_data' );

function imme_user_details_ajax_get_form_data() {
	// Verify nonce
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'imme_user_details_nonce' ) ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Security check failed', 'imme-user-details' ) ) );
	}
	
	$form_id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0;
	$field_ids = isset( $_POST['field_ids'] ) ? array_map( 'absint', (array) $_POST['field_ids'] ) : array();
	
	if ( empty( $form_id ) || empty( $field_ids ) ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Invalid parameters', 'imme-user-details' ) ) );
	}
	
	$fields_data = array();
	
	// Get field values from POST data
	foreach ( $field_ids as $field_id ) {
		$field_key = 'wpforms[fields][' . $field_id . ']';
		
		// Check if value exists in POST
		if ( isset( $_POST[ $field_key ] ) ) {
			$value = sanitize_text_field( wp_unslash( $_POST[ $field_key ] ) );
			
			// Only include non-empty values
			if ( ! empty( $value ) ) {
				$fields_data[] = array(
					'field_id'    => $field_id,
					'field_value' => $value,
				);
			}
		}
	}
	
	wp_send_json_success( array( 'fields' => $fields_data ) );
}
