<?php
defined( 'ABSPATH' ) || exit;

/**
 * Koppeling met Gravity Forms.
 * Maakt automatisch één formulier "Fris Leadbot" aan (met e-mailnotificatie) en
 * verstuurt leads via GFAPI::submit_form, zodat entries, notificaties en
 * eventuele add-ons (CRM, Zapier, etc.) gewoon werken.
 */
class Fris_Leadbot_Gravity {

	/** Veld-ID's in het Gravity Forms-formulier. */
	const FIELDS = array(
		'challenge'   => 1,
		'method'      => 2,
		'company'     => 3,
		'name'        => 4,
		'phone'       => 5,
		'email'       => 6,
		'question'    => 7,
		'page'        => 8,
		'attribution' => 9,
	);

	public static function init() {
		// Vangnet: Gravity Forms later geactiveerd of formulier verwijderd.
		add_action( 'admin_init', array( __CLASS__, 'maybe_create_form' ), 20 );
	}

	public static function form_id() {
		$id = (int) Fris_Leadbot_Settings::get( 'form_id' );
		return ( $id && class_exists( 'GFAPI' ) && GFAPI::form_id_exists( $id ) ) ? $id : 0;
	}

	public static function maybe_create_form() {
		if ( ! class_exists( 'GFAPI' ) || self::form_id() ) {
			return;
		}
		$id = GFAPI::add_form( self::form_definition( Fris_Leadbot_Settings::get( 'notify_email' ) ) );
		if ( ! is_wp_error( $id ) ) {
			Fris_Leadbot_Settings::set( 'form_id', (int) $id );
		}
	}

	private static function field( $id, $label, $type = 'text' ) {
		return array(
			'id'         => $id,
			'type'       => $type,
			'label'      => $label,
			'adminLabel' => '',
			'isRequired' => false, // validatie gebeurt in de REST-route
			'formId'     => 0,
		);
	}

	private static function form_definition( $email ) {
		$f = self::FIELDS;
		return array(
			'title'         => 'Fris Leadbot',
			'description'   => 'Automatisch aangemaakt door de plugin Fris Leadbot. Velden niet verwijderen of hernummeren.',
			'labelPlacement' => 'top_label',
			'button'        => array( 'type' => 'text', 'text' => 'Versturen' ),
			'fields'        => array(
				self::field( $f['challenge'], 'Uitdaging' ),
				self::field( $f['method'], 'Contactvoorkeur' ),
				self::field( $f['company'], 'Bedrijfsnaam' ),
				self::field( $f['name'], 'Naam' ),
				self::field( $f['phone'], 'Telefoon' ),
				self::field( $f['email'], 'E-mail' ),
				self::field( $f['question'], 'Vraag', 'textarea' ),
				self::field( $f['page'], 'Pagina' ),
				self::field( $f['attribution'], 'Herkomst (UTM / gclid / landingspagina)', 'textarea' ),
			),
			'notifications' => array(
				'flbadmin' => array(
					'id'       => 'flbadmin',
					'name'     => 'Nieuwe lead (Fris Leadbot)',
					'isActive' => true,
					'event'    => 'form_submission',
					'toType'   => 'email',
					'to'       => $email,
					'subject'  => 'Nieuwe lead: {Naam:4} ({Bedrijfsnaam:3}) – {Contactvoorkeur:2}',
					'message'  => '{all_fields}',
					'replyTo'  => '{E-mail:6}',
					'from'     => '{admin_email}',
					'fromName' => 'Fris Leadbot',
				),
			),
			'confirmations' => array(
				'flbconf' => array(
					'id'        => 'flbconf',
					'name'      => 'Standaard',
					'isDefault' => true,
					'type'      => 'message',
					'message'   => 'Bedankt!',
				),
			),
		);
	}

	/** Ontvanger van de notificatie bijwerken na wijziging in de instellingen. */
	public static function sync_notification( $email, $form_id = 0 ) {
		$form_id = $form_id ?: self::form_id();
		if ( ! $form_id || ! class_exists( 'GFAPI' ) ) {
			return;
		}
		$form = GFAPI::get_form( $form_id );
		if ( ! $form || empty( $form['notifications']['flbadmin'] ) ) {
			return;
		}
		$form['notifications']['flbadmin']['to'] = $email;
		GFAPI::update_form( $form );
	}

	/**
	 * Lead insturen via Gravity Forms.
	 *
	 * @return int|WP_Error Entry-ID of fout.
	 */
	public static function submit( array $lead ) {
		$form_id = self::form_id();
		if ( ! $form_id ) {
			self::maybe_create_form();
			$form_id = self::form_id();
		}
		if ( ! $form_id ) {
			return new WP_Error( 'fris_leadbot_no_form', 'Gravity Forms-formulier niet beschikbaar.' );
		}

		$input = array();
		foreach ( self::FIELDS as $key => $field_id ) {
			if ( isset( $lead[ $key ] ) && '' !== $lead[ $key ] ) {
				$input[ 'input_' . $field_id ] = $lead[ $key ];
			}
		}

		$result = GFAPI::submit_form( $form_id, $input );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( empty( $result['is_valid'] ) ) {
			return new WP_Error( 'fris_leadbot_invalid', 'Gravity Forms keurde de inzending af.', $result );
		}
		return (int) ( $result['entry_id'] ?? 0 );
	}
}
