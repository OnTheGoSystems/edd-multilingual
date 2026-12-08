<?php
/**
 * Translates the emails that Easy Digital Downloads 3.6.5+ stores in its emails table.
 */
class EDD_Multilingual_Emails {

	const PACKAGE_KIND = 'EDD Email';

	const REGISTERED_OPTION = 'edd_multilingual_emails_registered';

	const STRING_TYPES = array(
		'subject' => 'LINE',
		'heading' => 'LINE',
		'content' => 'VISUAL',
	);

	const LEGACY_SETTING_NAMES = array(
		'order_receipt' => array(
			'subject' => '[edd_settings]purchase_subject',
			'content' => '[edd_settings]purchase_receipt',
		),
	);

	const LEGACY_SETTINGS_CONTEXT = 'admin_texts_edd_settings';

	/**
	 * @var string|null
	 */
	private $language_before_email;

	/**
	 * @var int|null
	 */
	private $email_in_progress;

	/**
	 * @var string|null
	 */
	private $email_id_in_progress;

	public function add_hooks() {
		if ( defined( 'WPML_ST_VERSION' ) ) {
			add_action( 'edd_email_added', array( $this, 'register_email_strings_by_id' ) );
			add_action( 'edd_email_updated', array( $this, 'register_email_strings_by_id' ) );
			add_action( 'edd_email_deleted', array( $this, 'delete_email_package' ) );
			add_action( 'admin_init', array( $this, 'register_all_email_strings_once' ) );
		}

		add_filter( 'edd_email_from_name', array( $this, 'translate_from_name' ), 10, 2 );
		add_filter( 'edd_email_from_address', array( $this, 'translate_from_address' ), 10, 2 );
	}

	/**
	 * @param int $email_id
	 */
	public function register_email_strings_by_id( $email_id ) {
		$email = edd_get_email( $email_id );

		if ( $email ) {
			$this->register_email_strings( $email );
		}
	}

	public function register_all_email_strings_once() {
		if ( get_option( self::REGISTERED_OPTION ) === EDD_MULTILINGUAL_VERSION ) {
			return;
		}

		foreach ( edd_get_emails() as $email ) {
			$this->register_email_strings( $email );
			$this->copy_legacy_setting_translations( $email );
		}

		update_option( self::REGISTERED_OPTION, EDD_MULTILINGUAL_VERSION, false );
	}

	/**
	 * @param \EDD\Emails\Email $email
	 */
	public function register_email_strings( $email ) {
		$package = self::get_package( $email );

		do_action( 'wpml_start_string_package_registration', $package );

		foreach ( self::STRING_TYPES as $field => $string_type ) {
			$value = (string) $email->{$field};

			if ( '' !== trim( $value ) ) {
				do_action( 'wpml_register_string', $value, $field, $package, self::get_string_title( $field ), $string_type );
			}
		}

		do_action( 'wpml_delete_unused_package_strings', $package );
	}

	/**
	 * @param int $email_id
	 */
	public function delete_email_package( $email_id ) {
		do_action( 'wpml_delete_package', (string) $email_id, self::PACKAGE_KIND );
	}

	/**
	 * @param string                $from_name
	 * @param \EDD\Emails\Base|null $processor
	 *
	 * @return string
	 */
	public function translate_from_name( $from_name, $processor = null ) {
		return $this->translate_sender_setting( 'from_name', $from_name, $processor );
	}

	/**
	 * @param string                $from_address
	 * @param \EDD\Emails\Base|null $processor
	 *
	 * @return string
	 */
	public function translate_from_address( $from_address, $processor = null ) {
		$translated_address = $this->translate_sender_setting( 'from_email', $from_address, $processor );

		return is_email( $translated_address ) ? $translated_address : $from_address;
	}

	public function restore_language() {
		if ( null === $this->email_in_progress ) {
			return;
		}

		remove_action( 'edd_email_sent_' . $this->email_id_in_progress, array( $this, 'restore_language' ) );
		do_action( 'wpml_switch_language', $this->language_before_email );

		$this->email_in_progress     = null;
		$this->email_id_in_progress  = null;
		$this->language_before_email = null;
	}

	/**
	 * @param string $setting_key
	 * @param string $value
	 * @param mixed  $processor
	 *
	 * @return string
	 */
	private function translate_sender_setting( $setting_key, $value, $processor ) {
		$email_type = self::get_email_type( $processor );

		if ( ! $email_type || ! $this->start_email( $email_type ) ) {
			return $value;
		}

		$settings = get_option( 'edd_settings' );

		return empty( $settings[ $setting_key ] ) ? $value : wp_specialchars_decode( $settings[ $setting_key ], ENT_QUOTES );
	}

	/**
	 * Switches to the language of the recipient and translates the email texts before EDD builds the subject and message.
	 *
	 * @param \EDD\Emails\Types\Email $email_type
	 *
	 * @return bool
	 */
	private function start_email( $email_type ) {
		if ( $this->email_in_progress === spl_object_id( $email_type ) ) {
			return true;
		}

		$email = $email_type->email;

		if ( ! $email instanceof \EDD\Emails\Email || ! $email->id ) {
			return false;
		}

		$this->restore_language();

		$this->email_in_progress     = spl_object_id( $email_type );
		$this->email_id_in_progress  = $email_type->get_id();
		$this->language_before_email = apply_filters( 'wpml_current_language', null );

		do_action( 'wpml_switch_language', $this->get_recipient_language( $email_type ) );
		add_action( 'edd_email_sent_' . $this->email_id_in_progress, array( $this, 'restore_language' ) );

		$package = self::get_package_key( $email );

		foreach ( array_keys( self::STRING_TYPES ) as $field ) {
			$value = (string) $email->{$field};

			if ( '' !== trim( $value ) ) {
				$email->__set( $field, apply_filters( 'wpml_translate_string', $value, $field, $package ) );
			}
		}

		return true;
	}

	/**
	 * @param \EDD\Emails\Types\Email $email_type
	 *
	 * @return string
	 */
	private function get_recipient_language( $email_type ) {
		$default_language = apply_filters( 'wpml_default_language', null );

		if ( 'admin' === $email_type->get_recipient_type() ) {
			return $default_language;
		}

		$order = $email_type->order;

		if ( $order instanceof \EDD\Orders\Order ) {
			$order_language = EDD_Multilingual::get_payment_language( $order->id );

			return $order_language ? $order_language : $default_language;
		}

		return apply_filters( 'wpml_current_language', null );
	}

	/**
	 * Copies the translations made when EDD stored the email texts in the edd_settings option, if the text is still the same.
	 *
	 * @param \EDD\Emails\Email $email
	 */
	private function copy_legacy_setting_translations( $email ) {
		$legacy_setting_names = self::LEGACY_SETTING_NAMES;

		if ( ! isset( $legacy_setting_names[ $email->email_id ] ) ) {
			return;
		}

		$package = self::get_package_key( $email );

		foreach ( $legacy_setting_names[ $email->email_id ] as $field => $legacy_setting_name ) {
			$value            = (string) $email->{$field};
			$legacy_string_id = icl_get_string_id( $value, self::LEGACY_SETTINGS_CONTEXT, $legacy_setting_name );
			$string_id        = $legacy_string_id ? apply_filters( 'wpml_string_id_from_package', 0, $package, $field, $value ) : 0;

			if ( ! $string_id ) {
				continue;
			}

			$existing_translations = icl_get_string_translations_by_id( $string_id );

			foreach ( icl_get_string_translations_by_id( $legacy_string_id ) as $language => $translation ) {
				if ( ! isset( $existing_translations[ $language ] ) && '' !== (string) $translation['value'] ) {
					icl_add_string_translation( $string_id, $language, $translation['value'], $translation['status'] );
				}
			}
		}
	}

	/**
	 * @param mixed $processor
	 *
	 * @return \EDD\Emails\Types\Email|null
	 */
	private static function get_email_type( $processor ) {
		if ( ! $processor instanceof \EDD\Emails\Base ) {
			return null;
		}

		$email_type = $processor->get_email_object();

		return $email_type instanceof \EDD\Emails\Types\Email ? $email_type : null;
	}

	/**
	 * @param \EDD\Emails\Email $email
	 *
	 * @return array
	 */
	private static function get_package( $email ) {
		$template = $email->get_template();

		return self::get_package_key( $email ) + array(
			'title'     => $template ? $template->get_name() : $email->email_id,
			'edit_link' => $template ? $template->get_edit_url() : '',
		);
	}

	/**
	 * @param \EDD\Emails\Email $email
	 *
	 * @return array{kind: string, name: string}
	 */
	private static function get_package_key( $email ) {
		return array(
			'kind' => self::PACKAGE_KIND,
			'name' => (string) $email->id,
		);
	}

	/**
	 * @param string $field
	 *
	 * @return string
	 */
	private static function get_string_title( $field ) {
		$titles = array(
			'subject' => __( 'Email subject', 'edd_multilingual' ),
			'heading' => __( 'Email heading', 'edd_multilingual' ),
			'content' => __( 'Email message', 'edd_multilingual' ),
		);

		return $titles[ $field ];
	}
}
