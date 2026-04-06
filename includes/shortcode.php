<?php
/**
 * Shortcode Handler
 *
 * @package IMME_User_Details
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Register shortcode
add_shortcode( 'imme_user_details', 'imme_user_details_shortcode' );
add_shortcode( 'imme_user_details_nationality_visa', 'imme_user_details_nationality_visa_shortcode' );

function imme_user_details_shortcode( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'nationality' => 'yes',
			'visatype'    => 'yes',
			'total'       => 'no',
		),
		$atts,
		'imme_user_details'
	);
	
	$show_nationality = imme_user_details_is_yes_attr( $atts['nationality'] );
	$show_visatype = imme_user_details_is_yes_attr( $atts['visatype'] );
	$show_total = imme_user_details_is_yes_attr( $atts['total'] );
	
	return imme_user_details_render_shortcode( true, $show_nationality, $show_visatype, $show_total );
}

function imme_user_details_nationality_visa_shortcode( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'nationality' => 'yes',
			'visatype'    => 'yes',
			'total'       => 'no',
		),
		$atts,
		'imme_user_details_nationality_visa'
	);
	
	$show_nationality = imme_user_details_is_yes_attr( $atts['nationality'] );
	$show_visatype = imme_user_details_is_yes_attr( $atts['visatype'] );
	$show_total = imme_user_details_is_yes_attr( $atts['total'] );
	
	return imme_user_details_render_shortcode( false, $show_nationality, $show_visatype, $show_total );
}

function imme_user_details_is_yes_attr( $value ) {
	$value = strtolower( trim( (string) $value ) );
	return in_array( $value, array( '1', 'true', 'yes', 'y', 'on' ), true );
}

function imme_user_details_render_shortcode( $include_selected_fields = true, $show_nationality = true, $show_visatype = true, $show_total = false ) {
	// Get settings
	$settings = get_option( 'imme_user_details_settings' );
	$form_id = isset( $settings['form_id'] ) ? intval( $settings['form_id'] ) : 0;
	$title = isset( $settings['title'] ) ? sanitize_text_field( $settings['title'] ) : esc_html__( 'Details', 'imme-user-details' );
	$display_fields = isset( $settings['display_fields'] ) ? $settings['display_fields'] : array();
	
	if ( empty( $form_id ) ) {
		return '<p>' . esc_html__( 'Please configure the plugin in settings.', 'imme-user-details' ) . '</p>';
	}
	
	// Extract selected field IDs
	$selected_field_ids = array();
	if ( $include_selected_fields && ! empty( $display_fields ) && is_array( $display_fields ) ) {
		foreach ( $display_fields as $field ) {
			if ( isset( $field['field_id'] ) && ! empty( $field['field_id'] ) ) {
				$selected_field_ids[] = intval( $field['field_id'] );
			}
		}
	}
	
	// Get field labels for selected fields
	$field_labels = $include_selected_fields ? imme_user_details_get_field_labels( $form_id, $selected_field_ids ) : array();
	
	// Get URL parameters
	$nationality = isset( $_GET['wpf' . $form_id . '_5'] ) ? sanitize_text_field( wp_unslash( $_GET['wpf' . $form_id . '_5'] ) ) : '';
	$visa_type = isset( $_GET['wpf' . $form_id . '_185'] ) ? sanitize_text_field( wp_unslash( $_GET['wpf' . $form_id . '_185'] ) ) : '';
	$total_value = isset( $_GET['wpf' . $form_id . '_107'] ) ? sanitize_text_field( wp_unslash( $_GET['wpf' . $form_id . '_107'] ) ) : '';
	$not_selected_text = esc_html__( 'Not selected', 'imme-user-details' );
	
	ob_start();
	if ( ! $include_selected_fields ) {
		if ( $show_nationality ) {
			?>
			<div class="imme-detail-item">
				<span class="imme-detail-label"><?php echo esc_html__( 'Nationality:', 'imme-user-details' ); ?></span>
				<span class="imme-detail-value imme-detail-nationality" data-form-id="<?php echo esc_attr( $form_id ); ?>" data-field-id="5">
					<?php echo esc_html( ! empty( $nationality ) ? $nationality : $not_selected_text ); ?>
				</span>
			</div>
			<?php
		}
		
		if ( $show_visatype ) {
			?>
			<div class="imme-detail-item">
				<span class="imme-detail-label"><?php echo esc_html__( 'Visa Type:', 'imme-user-details' ); ?></span>
				<span class="imme-detail-value imme-detail-visa-type" data-form-id="<?php echo esc_attr( $form_id ); ?>" data-field-id="185">
					<?php echo esc_html( ! empty( $visa_type ) ? $visa_type : $not_selected_text ); ?>
				</span>
			</div>
			<?php
		}
		
		if ( $show_total ) {
			?>
			<div class="imme-detail-item">
				<span class="imme-detail-label"><?php echo esc_html__( 'Total:', 'imme-user-details' ); ?></span>
				<span class="imme-detail-value imme-detail-total" data-form-id="<?php echo esc_attr( $form_id ); ?>" data-field-id="107">
					<?php echo esc_html( ! empty( $total_value ) ? $total_value : $not_selected_text ); ?>
				</span>
			</div>
			<?php
		}
	} else {
		?>
		<div class="imme-user-details-wrapper" data-form-id="<?php echo esc_attr( $form_id ); ?>" data-field-ids="<?php echo esc_attr( implode( ',', $selected_field_ids ) ); ?>" data-nationality-field-id="5" data-visa-field-id="185" data-total-field-id="107">
			<h3 class="imme-details-title"><?php echo esc_html( $title ); ?></h3>
			
			<div class="imme-details-content">
				<?php if ( $show_nationality ) : ?>
				<div class="imme-detail-item">
					<span class="imme-detail-label"><?php echo esc_html__( 'Nationality:', 'imme-user-details' ); ?></span>
					<span class="imme-detail-value imme-detail-nationality" data-field-id="wpf_nationality">
						<?php echo esc_html( ! empty( $nationality ) ? $nationality : $not_selected_text ); ?>
					</span>
				</div>
				<?php endif; ?>
				
				<?php if ( $show_visatype ) : ?>
				<div class="imme-detail-item">
					<span class="imme-detail-label"><?php echo esc_html__( 'Visa Type:', 'imme-user-details' ); ?></span>
					<span class="imme-detail-value imme-detail-visa-type" data-field-id="wpf_visa_type">
						<?php echo esc_html( ! empty( $visa_type ) ? $visa_type : $not_selected_text ); ?>
					</span>
				</div>
				<?php endif; ?>
				
				<?php if ( $show_total ) : ?>
				<div class="imme-detail-item">
					<span class="imme-detail-label"><?php echo esc_html__( 'Total:', 'imme-user-details' ); ?></span>
					<span class="imme-detail-value imme-detail-total" data-field-id="wpf_total">
						<?php echo esc_html( ! empty( $total_value ) ? $total_value : $not_selected_text ); ?>
					</span>
				</div>
				<?php endif; ?>
				
				<!-- Form fields will be loaded here by JavaScript -->
				<div class="imme-form-fields-details" data-field-labels="<?php echo esc_attr( json_encode( $field_labels ) ); ?>"></div>
			</div>
			<div class="imme-details-actions">
				<a href="#" class="imme-edit-link edit-step-1"><?php echo esc_html__( 'Edit', 'imme-user-details' ); ?></a>
			</div>
		</div>
		<?php
	}
	
	return ob_get_clean();
}

// Helper function to get field labels
function imme_user_details_get_field_labels( $form_id = 0, $field_ids = array() ) {
	$labels = array();
	
	if ( empty( $form_id ) || empty( $field_ids ) ) {
		return $labels;
	}
	
	$form_id = absint( $form_id );
	
	// Cache the form field labels
	$cache_key = 'imme_form_' . $form_id . '_all_labels';
	$all_labels = wp_cache_get( $cache_key );
	
	if ( false === $all_labels ) {
		$all_labels = array();
		$form_data = imme_user_details_get_form_data( $form_id );
		
		if ( ! empty( $form_data ) && is_array( $form_data ) && isset( $form_data['fields'] ) ) {
			foreach ( $form_data['fields'] as $field ) {
				if ( isset( $field['id'] ) && isset( $field['label'] ) ) {
					$all_labels[ $field['id'] ] = $field['label'];
				}
			}
		}
		
		wp_cache_set( $cache_key, $all_labels, '', 3600 );
	}
	
	// Get only selected field labels
	foreach ( $field_ids as $field_id ) {
		if ( isset( $all_labels[ $field_id ] ) ) {
			$labels[ $field_id ] = $all_labels[ $field_id ];
		}
	}
	
	return $labels;
}
