<?php
/**
 * Admin Settings Page
 *
 * @package IMME_User_Details
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Add admin menu
add_action( 'admin_menu', 'imme_user_details_add_admin_menu' );
function imme_user_details_add_admin_menu() {
	add_options_page(
		esc_html__( 'IMME User Details', 'imme-user-details' ),
		esc_html__( 'User Details', 'imme-user-details' ),
		'manage_options',
		'imme-user-details',
		'imme_user_details_settings_page'
	);
}

// Settings page HTML
function imme_user_details_settings_page() {
	// Check user capabilities
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'imme-user-details' ) );
	}
	
	// Get current settings
	$settings = get_option( 'imme_user_details_settings' );
	$form_id = isset( $settings['form_id'] ) ? intval( $settings['form_id'] ) : '';
	$title = isset( $settings['title'] ) ? sanitize_text_field( $settings['title'] ) : esc_html__( 'Details', 'imme-user-details' );
	$display_fields = isset( $settings['display_fields'] ) ? $settings['display_fields'] : array();
	
	// Get WPForms
	$wpforms = imme_user_details_get_wpforms();
	?>
	<div class="wrap">
		<h1><?php echo esc_html__( 'IMME User Details Settings', 'imme-user-details' ); ?></h1>
		
		<form method="post" action="options.php" id="imme-user-details-settings-form">
			<?php
			settings_fields( 'imme_user_details_settings' );
			do_settings_sections( 'imme_user_details_settings' );
			?>
			
			<table class="form-table">
				<tr>
					<th scope="row">
						<label for="imme_form_id">
							<?php echo esc_html__( 'Select WPForm', 'imme-user-details' ); ?>
							<span class="required" style="color: red;">*</span>
						</label>
					</th>
					<td>
						<select name="imme_user_details[form_id]" id="imme_form_id" required="required" class="imme-form-select">
							<option value=""><?php echo esc_html__( 'Select a form...', 'imme-user-details' ); ?></option>
							<?php foreach ( $wpforms as $form ) : ?>
								<option value="<?php echo esc_attr( $form['id'] ); ?>" <?php selected( $form_id, $form['id'] ); ?>>
									<?php echo esc_html( $form['title'] . ' (ID: ' . $form['id'] . ')' ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php echo esc_html__( 'Choose the WPForm to display user details from.', 'imme-user-details' ); ?>
						</p>
					</td>
				</tr>
				
				<tr>
					<th scope="row">
						<label for="imme_details_title">
							<?php echo esc_html__( 'Details Section Title', 'imme-user-details' ); ?>
						</label>
					</th>
					<td>
						<input type="text" name="imme_user_details[title]" id="imme_details_title" value="<?php echo esc_attr( $title ); ?>" class="regular-text" placeholder="<?php echo esc_attr__( 'Details', 'imme-user-details' ); ?>" />
						<p class="description">
							<?php echo esc_html__( 'Title displayed above the details section.', 'imme-user-details' ); ?>
						</p>
					</td>
				</tr>
			</table>
			
			<div id="imme-fields-container" style="margin-top: 20px;">
				<h2><?php echo esc_html__( 'Select Fields to Display', 'imme-user-details' ); ?></h2>
				<p><?php echo esc_html__( 'Check the fields you want to display in the details section. Only checked fields will be shown.', 'imme-user-details' ); ?></p>
				
				<?php
				if ( empty( $form_id ) ) {
					echo '<p style="color: #999; font-style: italic;">' . esc_html__( 'Please select a WPForm first to see available fields.', 'imme-user-details' ) . '</p>';
				} else {
					$available_fields = imme_user_details_get_form_fields( $form_id );
					
					if ( empty( $available_fields ) ) {
						echo '<p style="color: #999; font-style: italic;">' . esc_html__( 'No fields available in this form.', 'imme-user-details' ) . '</p>';
					} else {
						// Convert display_fields to array of field IDs for easier checking
						$selected_field_ids = array();
						if ( ! empty( $display_fields ) && is_array( $display_fields ) ) {
							foreach ( $display_fields as $field ) {
								if ( isset( $field['field_id'] ) && ! empty( $field['field_id'] ) ) {
									$selected_field_ids[] = intval( $field['field_id'] );
								}
							}
						}
						?>
						<div class="imme-fields-checkboxes" style="background: #f9f9f9; padding: 15px; border: 1px solid #ddd; border-radius: 4px;">
							<?php
							foreach ( $available_fields as $field ) :
								$field_id = intval( $field['id'] );
								$field_label = $field['label'];
								$field_type = isset( $field['type'] ) ? $field['type'] : 'text';
								$is_checked = in_array( $field_id, $selected_field_ids, true );
								?>
								<label style="display: flex; align-items: center; padding: 8px 0; gap: 10px; cursor: pointer;">
									<input type="checkbox" name="imme_user_details[display_fields][]" value="<?php echo esc_attr( $field_id ); ?>" <?php checked( $is_checked ); ?> />
									<span><?php echo esc_html( $field_label . ' (ID: ' . $field_id . ', Type: ' . $field_type . ')' ); ?></span>
								</label>
								<?php
							endforeach;
							?>
						</div>
						<?php
					}
				}
				?>
			</div>
			
			<div style="margin-top: 20px;">
				<?php submit_button( esc_html__( 'Save Settings', 'imme-user-details' ), 'primary', 'submit', true ); ?>
			</div>
		</form>
		
		<div style="margin-top: 40px; padding: 20px; background: #f5f5f5; border: 1px solid #ddd;">
			<h3><?php echo esc_html__( 'Shortcode Usage', 'imme-user-details' ); ?></h3>
			<p><?php echo esc_html__( 'Add this shortcode to your page where you want to display user details:', 'imme-user-details' ); ?></p>
			<code>[imme_user_details]</code>
		</div>
		
		<div style="margin-top: 40px; padding: 20px; background: #fff9e6; border: 1px solid #ffb800;">
			<h3><?php echo esc_html__( 'Debugging Information', 'imme-user-details' ); ?></h3>
			<?php
			if ( ! empty( $form_id ) ) {
				$test_fields = imme_user_details_get_form_fields( $form_id );
				$form_post = get_post( $form_id );
				?>
				<p><strong><?php echo esc_html__( 'Selected Form:', 'imme-user-details' ); ?></strong> <?php echo esc_html( $form_post ? $form_post->post_title : 'Unknown' ); ?> (ID: <?php echo esc_html( $form_id ); ?>)</p>
				<p><strong><?php echo esc_html__( 'Fields Found:', 'imme-user-details' ); ?></strong> <?php echo count( $test_fields ); ?></p>
				<?php
				if ( ! empty( $test_fields ) ) {
					echo '<p><strong>Field List:</strong></p>';
					echo '<ul>';
					foreach ( $test_fields as $field ) {
						echo '<li>' . esc_html( $field['label'] ) . ' (ID: ' . intval( $field['id'] ) . ', Type: ' . esc_html( $field['type'] ) . ')</li>';
					}
					echo '</ul>';
				}
			} else {
				echo '<p>' . esc_html__( 'Select a form above to see debugging information.', 'imme-user-details' ) . '</p>';
			}
			?>
			<p style="color: #666; font-size: 0.9em; margin-top: 15px;">
				<?php echo esc_html__( 'If you see "No fields available", check your browser console (F12) for error messages. The plugin logs detailed information in WordPress debug.log.', 'imme-user-details' ); ?>
			</p>
		</div>
	</div>
	
	<style>
		.required { color: red; }
		.imme-fields-checkboxes { margin-top: 15px; }
		.imme-fields-checkboxes label:hover {
			background: #f0f0f0;
			padding: 8px 15px;
			margin: 0 -15px;
		}
	</style>
	
	<script>
		jQuery(document).ready(function($) {
			const nonce = '<?php echo wp_create_nonce( 'imme_form_fields_nonce' ); ?>';
			
			// When form is changed, reload the fields
			$('#imme_form_id').on('change', function() {
				const formId = $(this).val();
				const container = $('#imme-fields-container');
				
				if ( !formId ) {
					container.html('<h2>Select Fields to Display</h2><p>Check the fields you want to display in the details section. Only checked fields will be shown.</p><p style="color: #999; font-style: italic;">Please select a WPForm first to see available fields.</p>');
					return;
				}
				
				// Show loading message
				container.html('<p style="color: #999;">Loading fields...</p>');
				
				// Fetch available fields via AJAX
				$.ajax({
					url: ajaxurl,
					type: 'POST',
					dataType: 'json',
					data: {
						action: 'imme_get_form_fields',
						form_id: formId,
						nonce: nonce
					},
					success: function(response) {
						if ( response.success && response.data.fields && response.data.fields.length > 0 ) {
							updateFieldCheckboxes(response.data.fields);
						} else {
							container.html('<h2>Select Fields to Display</h2><p>Check the fields you want to display in the details section. Only checked fields will be shown.</p><p style="color: #999; font-style: italic;">No fields available in this form.</p>');
						}
					},
					error: function(xhr, status, error) {
						console.error('AJAX Error:', status, error, xhr);
						console.log('Response:', xhr.responseText);
						let errorMsg = 'Error loading fields. Please try again.';
						if ( xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ) {
							errorMsg = xhr.responseJSON.data.message;
						}
						container.html('<h2>Select Fields to Display</h2><p style="color: #c00;">Error: ' + escapeHtml(errorMsg) + '</p>');
					}
				});
			});
			
			// Update field checkboxes
			function updateFieldCheckboxes(fields) {
				const container = $('#imme-fields-container');
				
				if ( !fields || fields.length === 0 ) {
					container.html('<h2>Select Fields to Display</h2><p>Check the fields you want to display in the details section. Only checked fields will be shown.</p><p style="color: #999; font-style: italic;">No fields available in this form.</p>');
					return;
				}
				
				let html = '<h2>Select Fields to Display</h2>';
				html += '<p>Check the fields you want to display in the details section. Only checked fields will be shown.</p>';
				html += '<div class="imme-fields-checkboxes" style="background: #f9f9f9; padding: 15px; border: 1px solid #ddd; border-radius: 4px;">';
				
				fields.forEach(function(field) {
					const fieldId = parseInt(field.id);
					const fieldLabel = escapeHtml(field.label);
					const fieldType = field.type || 'text';
					
					html += '<label style="display: flex; align-items: center; padding: 8px 0; gap: 10px; cursor: pointer;">';
					html += '<input type="checkbox" name="imme_user_details[display_fields][]" value="' + fieldId + '" />';
					html += '<span>' + fieldLabel + ' (ID: ' + fieldId + ', Type: ' + escapeHtml(fieldType) + ')</span>';
					html += '</label>';
				});
				
				html += '</div>';
				container.html(html);
			}
			
			// Escape HTML
			function escapeHtml(text) {
				const map = {
					'&': '&amp;',
					'<': '&lt;',
					'>': '&gt;',
					'"': '&quot;',
					"'": '&#039;'
				};
				return text.replace(/[&<>"']/g, function(m) { return map[m]; });
			}
		});
	</script>
	<?php
}

// Register settings and sanitize
add_action( 'admin_init', 'imme_user_details_register_settings' );
function imme_user_details_register_settings() {
	register_setting(
		'imme_user_details_settings',
		'imme_user_details',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'imme_user_details_sanitize_settings',
			'show_in_rest'      => false,
		)
	);
}

// Sanitize settings
function imme_user_details_sanitize_settings( $input ) {
	if ( ! is_array( $input ) ) {
		return array();
	}
	
	$sanitized = array();
	
	// Sanitize form_id
	if ( isset( $input['form_id'] ) ) {
		$sanitized['form_id'] = absint( $input['form_id'] );
	}
	
	// Sanitize title
	if ( isset( $input['title'] ) ) {
		$sanitized['title'] = sanitize_text_field( $input['title'] );
	} else {
		$sanitized['title'] = esc_html__( 'Details', 'imme-user-details' );
	}
	
	// Sanitize display_fields - now as simple array from checkboxes
	if ( isset( $input['display_fields'] ) && is_array( $input['display_fields'] ) ) {
		$sanitized['display_fields'] = array();
		foreach ( $input['display_fields'] as $field_id ) {
			$field_id = absint( $field_id );
			if ( ! empty( $field_id ) ) {
				$sanitized['display_fields'][] = array(
					'field_id' => $field_id,
				);
			}
		}
	} else {
		$sanitized['display_fields'] = array();
	}
	
	// Update option
	update_option( 'imme_user_details_settings', $sanitized );
	
	return $sanitized;
}

// Helper function to get WPForms
function imme_user_details_get_wpforms() {
	$forms = array();
	
	if ( function_exists( 'wpforms' ) ) {
		global $wpdb;
		$table_name = $wpdb->prefix . 'posts';
		
		// Cache the query for performance
		$results = wp_cache_get( 'imme_wpforms_list' );
		
		if ( false === $results ) {
			$results = $wpdb->get_results(
				"SELECT ID, post_title FROM {$table_name} WHERE post_type = 'wpforms' AND post_status = 'publish' ORDER BY post_title ASC",
				ARRAY_A
			);
			wp_cache_set( 'imme_wpforms_list', $results, '', 3600 );
		}
		
		foreach ( $results as $form ) {
			$forms[] = array(
				'id'    => $form['ID'],
				'title' => $form['post_title'],
			);
		}
	}
	
	return $forms;
}

// Helper function to get form fields (excluding upload fields)
function imme_user_details_get_form_fields( $form_id = 0 ) {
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
	
	if ( empty( $form_data ) || ! is_array( $form_data ) || ! isset( $form_data['fields'] ) ) {
		// Cache empty result
		wp_cache_set( $cache_key, $fields, '', 3600 );
		return $fields;
	}
	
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
		}
	}
	
	// Cache the result
	wp_cache_set( $cache_key, $fields, '', 3600 );
	
	return $fields;
}
