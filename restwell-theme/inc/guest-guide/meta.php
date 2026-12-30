<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function restwell_guest_guide_register_meta_box( $post ) {
	if ( 'page-guest-guide.php' !== get_page_template_slug( $post ) ) {
		return;
	}

	add_meta_box(
		'restwell_guest_guide_fields',
		__( 'Your stay: arrival details', 'restwell-retreats' ),
		'restwell_guest_guide_meta_box_callback',
		'page',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_page', 'restwell_guest_guide_register_meta_box' );

/**
 * The boxes on the Your stay page in wp-admin. Older fields (house rules, local area, emergency numbers and so on)
 * are no longer shown to guests, so they have no box; their saved values are left alone.
 */
function restwell_guest_guide_field_definitions() {
	return array(
		__( 'Getting in (shown once the balance is paid)', 'restwell-retreats' ) => array(
			'gg_keysafe_code'      => array(
				'label' => __( 'Key safe code', 'restwell-retreats' ),
				'type'  => 'text',
			),
			'gg_door_instructions' => array(
				'label' => __( 'Where the key safe is, and how to get in', 'restwell-retreats' ),
				'type'  => 'textarea',
			),
			'gg_wifi_name'         => array(
				'label' => __( 'WiFi network name', 'restwell-retreats' ),
				'type'  => 'text',
			),
			'gg_wifi_password'     => array(
				'label' => __( 'WiFi password', 'restwell-retreats' ),
				'type'  => 'text',
			),
		),
		__( 'Finding the house (shown once the deposit is paid)', 'restwell-retreats' ) => array(
			'gg_address'      => array(
				'label' => __( 'Address, with the house number', 'restwell-retreats' ),
				'type'  => 'textarea',
			),
			'gg_w3w'          => array(
				'label' => __( 'what3words (e.g. ///word.word.word)', 'restwell-retreats' ),
				'type'  => 'text',
			),
			'gg_parking_info' => array(
				'label' => __( 'Parking', 'restwell-retreats' ),
				'type'  => 'textarea',
			),
		),
	);
}

function restwell_guest_guide_meta_box_callback( $post ) {
	wp_nonce_field( RESTWELL_GG_NONCE_ACTION, RESTWELL_GG_NONCE_NAME );

	$sections = restwell_guest_guide_field_definitions();

	$essential = array( 'gg_address', 'gg_checkin_time', 'gg_checkout_time', 'gg_door_instructions', 'gg_wifi_name', 'gg_wifi_password', 'gg_host_contact' );
	$missing = array();
	foreach ( $sections as $fields ) {
		foreach ( $fields as $key => $field ) {
			if ( in_array( $key, $essential, true ) && '' === trim( (string) get_post_meta( $post->ID, $key, true ) ) ) {
				$missing[] = '<a href="#restwell_' . esc_attr( $key ) . '">' . esc_html( $field['label'] ) . '</a>';
			}
		}
	}
	if ( $missing ) {
		echo '<div class="notice notice-warning inline"><p><strong>' . esc_html__( 'Arrival information still needed', 'restwell-retreats' ) . '</strong></p><p>' . esc_html__( 'Complete these details before sharing the guide with guests:', 'restwell-retreats' ) . '</p><ul><li>' . wp_kses_post( implode( '</li><li>', $missing ) ) . '</li></ul></div>';
	}
	echo '<p>' . esc_html__( 'Use current, confirmed house details. Include where to find the key safe, how to open the door, and who guests should call if they cannot get in. Put each house rule and departure task on a separate line.', 'restwell-retreats' ) . '</p>';

	echo '<table class="form-table" role="presentation">';

	foreach ( $sections as $section_label => $fields ) {
		echo '<tr><td colspan="2"><h3 class="rw-gg-section-title">'
			. esc_html( $section_label )
			. '</h3></td></tr>';

		foreach ( $fields as $key => $field ) {
			$value = (string) get_post_meta( $post->ID, $key, true );
			$el_id = 'restwell_' . $key;

			echo '<tr>';
			echo '<th scope="row" class="rw-gg-meta-th">';
			echo '<label for="' . esc_attr( $el_id ) . '">' . esc_html( $field['label'] ) . '</label>';
			echo '</th>';
			echo '<td>';

			if ( 'textarea' === $field['type'] ) {
				echo '<textarea id="' . esc_attr( $el_id ) . '" name="' . esc_attr( $key ) . '" rows="4" class="rw-gg-meta-textarea large-text">'
					. esc_textarea( $value )
					. '</textarea>';
			} else {
				echo '<input type="text" id="' . esc_attr( $el_id ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" class="rw-gg-meta-input large-text" />';
			}

			echo '</td>';
			echo '</tr>';
		}
	}

	echo '</table>';
}

function restwell_guest_guide_save_meta( $post_id ) {
	if ( ! isset( $_POST[ RESTWELL_GG_NONCE_NAME ] ) ) {
		return;
	}
	if ( ! wp_verify_nonce(
		sanitize_text_field( wp_unslash( $_POST[ RESTWELL_GG_NONCE_NAME ] ) ),
		RESTWELL_GG_NONCE_ACTION
	) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$sections = restwell_guest_guide_field_definitions();

	foreach ( $sections as $fields ) {
		foreach ( $fields as $key => $field ) {
			if ( ! isset( $_POST[ $key ] ) ) {
				continue;
			}

			$raw = wp_unslash( $_POST[ $key ] );

			if ( 'textarea' === $field['type'] ) {
				update_post_meta( $post_id, $key, sanitize_textarea_field( $raw ) );
			} else {
				update_post_meta( $post_id, $key, sanitize_text_field( $raw ) );
			}
		}
	}
}
add_action( 'save_post_page', 'restwell_guest_guide_save_meta' );
