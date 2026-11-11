<?php

use EDD\Emails\Base;
use EDD\Emails\Email;
use EDD\Emails\Types\OrderEmail;
use EDD\Emails\Types\UserEmail;
use EDD\Orders\Order;
use PHPUnit\Framework\TestCase;

class EmailsTest extends TestCase {

	/** @var string */
	private $current_language;

	/** @var array<string, array<string, array<string, string>>> */
	private $translations;

	/** @var EDD_Multilingual_Emails */
	private $subject;

	protected function setUp(): void {
		Test_Site::reset();
		Test_Edd::reset();
		Test_Strings::reset();

		$this->current_language = 'en';
		$this->translations     = array(
			'fr' => array(
				'1' => array(
					'subject' => 'Votre recu',
					'heading' => 'Merci',
					'content' => 'Bonjour {name}',
				),
			),
		);

		add_filter(
			'wpml_current_language',
			function () {
				return $this->current_language;
			}
		);
		add_filter(
			'wpml_default_language',
			function () {
				return 'en';
			}
		);
		add_action(
			'wpml_switch_language',
			function ( $language ) {
				$this->current_language = $language;
			}
		);
		add_filter(
			'wpml_translate_string',
			function ( $value, $name, $package ) {
				return isset( $this->translations[ $this->current_language ][ $package['name'] ][ $name ] )
					? $this->translations[ $this->current_language ][ $package['name'] ][ $name ]
					: $value;
			},
			10,
			3
		);
		add_filter(
			'option_edd_settings',
			function ( $settings ) {
				if ( 'fr' === $this->current_language ) {
					$settings['from_name']  = 'Boutique &amp; Co';
					$settings['from_email'] = 'boutique@example.com';
				}

				return $settings;
			}
		);
		add_filter(
			'wpml_string_id_from_package',
			function ( $string_id, $package, $name, $value ) {
				return icl_get_string_id( $value, 'edd-email-' . $package['name'], $name );
			},
			10,
			4
		);
		Test_Site::$options['edd_settings'] = array(
			'from_name'  => 'Shop',
			'from_email' => 'shop@example.com',
		);

		$this->subject = new EDD_Multilingual_Emails();
		$this->subject->add_hooks();
	}

	public function test_customer_order_email_is_sent_in_order_language() {
		Test_Edd::$order_meta[42]['wpml_language'] = 'fr';
		$email                                     = $this->make_email();
		$processor                                 = $this->make_processor( new OrderEmail( 'order_receipt', 'customer', $email, new Order( 42 ) ) );

		$from_name = apply_filters( 'edd_email_from_name', 'Shop', $processor );

		$this->assertSame( 'fr', $this->current_language );
		$this->assertSame( 'Boutique & Co', $from_name );
		$this->assertSame( 'boutique@example.com', apply_filters( 'edd_email_from_address', 'shop@example.com', $processor ) );
		$this->assertSame( 'Votre recu', $email->subject );
		$this->assertSame( 'Merci', $email->heading );
		$this->assertSame( 'Bonjour {name}', $email->content );
	}

	public function test_language_is_restored_after_the_email_is_sent() {
		Test_Edd::$order_meta[42]['wpml_language'] = 'fr';
		$processor                                 = $this->make_processor( new OrderEmail( 'order_receipt', 'customer', $this->make_email(), new Order( 42 ) ) );

		apply_filters( 'edd_email_from_name', 'Shop', $processor );
		do_action( 'edd_email_sent_order_receipt' );

		$this->assertSame( 'en', $this->current_language );
	}

	public function test_email_texts_are_translated_once_when_the_headers_are_built_again() {
		Test_Edd::$order_meta[42]['wpml_language'] = 'fr';
		$processor                                 = $this->make_processor( new OrderEmail( 'order_receipt', 'customer', $this->make_email(), new Order( 42 ) ) );

		apply_filters( 'edd_email_from_name', 'Shop', $processor );
		apply_filters( 'edd_email_from_name', 'Shop', $processor );

		$this->assertCount( 1, Test_Site::actions_named( 'wpml_switch_language' ) );
	}

	public function test_admin_email_is_sent_in_default_language() {
		Test_Edd::$order_meta[42]['wpml_language'] = 'fr';
		$this->current_language                    = 'fr';
		$email                                     = $this->make_email();
		$processor                                 = $this->make_processor( new OrderEmail( 'admin_order_notice', 'admin', $email, new Order( 42 ) ) );

		$from_name = apply_filters( 'edd_email_from_name', 'Shop', $processor );

		$this->assertSame( 'en', $this->current_language );
		$this->assertSame( 'Shop', $from_name );
		$this->assertSame( 'Receipt', $email->subject );

		do_action( 'edd_email_sent_admin_order_notice' );

		$this->assertSame( 'fr', $this->current_language );
	}

	public function test_user_email_is_sent_in_current_language() {
		$this->current_language = 'fr';
		$email                  = $this->make_email();
		$processor              = $this->make_processor( new UserEmail( 'new_user', 'customer', $email ) );

		apply_filters( 'edd_email_from_name', 'Shop', $processor );

		$this->assertSame( 'fr', $this->current_language );
		$this->assertSame( 'Votre recu', $email->subject );
	}

	public function test_order_without_language_uses_default_language() {
		$this->current_language = 'fr';
		$email                  = $this->make_email();
		$processor              = $this->make_processor( new OrderEmail( 'order_receipt', 'customer', $email, new Order( 42 ) ) );

		apply_filters( 'edd_email_from_name', 'Shop', $processor );

		$this->assertSame( 'en', $this->current_language );
		$this->assertSame( 'Receipt', $email->subject );
	}

	public function test_order_language_saved_before_edd_3_is_read_from_post_meta() {
		Test_Site::$post_meta[42]['wpml_language'] = 'fr';

		$this->assertSame( 'fr', EDD_Multilingual::get_payment_language( 42 ) );
	}

	public function test_order_meta_language_wins_over_post_meta() {
		Test_Site::$post_meta[42]['wpml_language'] = 'de';
		Test_Edd::$order_meta[42]['wpml_language'] = 'fr';

		$this->assertSame( 'fr', EDD_Multilingual::get_payment_language( 42 ) );
	}

	public function test_order_language_is_saved_in_order_meta() {
		$this->current_language = 'fr';

		( new EDD_Multilingual() )->save_payment_language( 42 );

		$this->assertSame( 'fr', Test_Edd::$order_meta[42]['wpml_language'] );
		$this->assertArrayNotHasKey( 42, Test_Site::$post_meta );
	}

	public function test_invalid_translated_from_address_keeps_original_address() {
		Test_Edd::$order_meta[42]['wpml_language'] = 'fr';
		add_filter(
			'option_edd_settings',
			function ( $settings ) {
				$settings['from_email'] = 'not an address';

				return $settings;
			},
			20
		);
		$processor = $this->make_processor( new OrderEmail( 'order_receipt', 'customer', $this->make_email(), new Order( 42 ) ) );

		$this->assertSame( 'shop@example.com', apply_filters( 'edd_email_from_address', 'shop@example.com', $processor ) );
	}

	public function test_processor_without_email_type_is_left_unchanged() {
		$this->current_language = 'fr';

		$this->assertSame( 'Shop', apply_filters( 'edd_email_from_name', 'Shop', new Base() ) );
		$this->assertSame( 'Shop', apply_filters( 'edd_email_from_name', 'Shop' ) );
		$this->assertCount( 0, Test_Site::actions_named( 'wpml_switch_language' ) );
	}

	public function test_email_not_saved_in_database_is_left_unchanged() {
		Test_Edd::$order_meta[42]['wpml_language'] = 'fr';
		$email                                     = new Email( array( 'email_id' => 'order_receipt', 'subject' => 'Receipt' ) );
		$processor                                 = $this->make_processor( new OrderEmail( 'order_receipt', 'customer', $email, new Order( 42 ) ) );

		$this->assertSame( 'Shop', apply_filters( 'edd_email_from_name', 'Shop', $processor ) );
		$this->assertSame( 'en', $this->current_language );
	}

	public function test_saved_email_registers_its_non_empty_texts_in_a_package() {
		Test_Edd::$emails[1] = $this->make_email( array( 'heading' => '' ) );

		do_action( 'edd_email_updated', 1 );

		$registered = Test_Site::actions_named( 'wpml_register_string' );
		$this->assertSame( array( 'subject', 'content' ), array_column( $registered, 2 ) );
		$this->assertSame( array( 'LINE', 'VISUAL' ), array_column( $registered, 5 ) );
		$this->assertSame(
			array(
				'kind'      => 'EDD Email',
				'name'      => '1',
				'title'     => 'Purchase Receipt',
				'edit_link' => 'https://example.com/wp-admin/edit.php?post_type=download&page=edd-emails&email=order_receipt',
			),
			$registered[0][3]
		);
		$this->assertCount( 1, Test_Site::actions_named( 'wpml_delete_unused_package_strings' ) );
	}

	public function test_existing_emails_are_registered_once_per_version() {
		Test_Edd::$emails[1] = $this->make_email();

		do_action( 'admin_init' );
		do_action( 'admin_init' );

		$this->assertCount( 1, Test_Site::actions_named( 'wpml_start_string_package_registration' ) );
		$this->assertSame( 'test', Test_Site::$options[ EDD_Multilingual_Emails::REGISTERED_OPTION ] );
	}

	public function test_deleted_email_deletes_its_package() {
		do_action( 'edd_email_deleted', 7 );

		$this->assertSame( array( array( 'wpml_delete_package', '7', 'EDD Email' ) ), Test_Site::actions_named( 'wpml_delete_package' ) );
	}

	public function test_translations_of_the_legacy_receipt_settings_are_copied_to_the_package() {
		$legacy_id                                = Test_Strings::add( 'admin_texts_edd_settings', '[edd_settings]purchase_subject', 'Receipt' );
		$string_id                                = Test_Strings::add( 'edd-email-1', 'subject', 'Receipt' );
		Test_Strings::$translations[ $legacy_id ] = array(
			'fr' => array( 'value' => 'Recu', 'status' => 10 ),
			'de' => array( 'value' => 'Beleg', 'status' => 10 ),
		);
		Test_Strings::$translations[ $string_id ] = array( 'de' => array( 'value' => 'Quittung', 'status' => 10 ) );
		Test_Edd::$emails[1]                      = $this->make_email();

		do_action( 'admin_init' );

		$this->assertSame(
			array(
				'de' => array( 'value' => 'Quittung', 'status' => 10 ),
				'fr' => array( 'value' => 'Recu', 'status' => 10 ),
			),
			Test_Strings::$translations[ $string_id ]
		);
	}

	public function test_legacy_translations_are_not_copied_when_the_text_changed() {
		$legacy_id                                = Test_Strings::add( 'admin_texts_edd_settings', '[edd_settings]purchase_subject', 'Old receipt' );
		$string_id                                = Test_Strings::add( 'edd-email-1', 'subject', 'Receipt' );
		Test_Strings::$translations[ $legacy_id ] = array( 'fr' => array( 'value' => 'Ancien recu', 'status' => 10 ) );
		Test_Edd::$emails[1]                      = $this->make_email();

		do_action( 'admin_init' );

		$this->assertArrayNotHasKey( $string_id, Test_Strings::$translations );
	}

	public function test_legacy_translations_are_copied_only_for_the_purchase_receipt() {
		$legacy_id                                = Test_Strings::add( 'admin_texts_edd_settings', '[edd_settings]purchase_subject', 'Receipt' );
		$string_id                                = Test_Strings::add( 'edd-email-1', 'subject', 'Receipt' );
		Test_Strings::$translations[ $legacy_id ] = array( 'fr' => array( 'value' => 'Recu', 'status' => 10 ) );

		Test_Edd::$emails[1]                      = $this->make_email( array( 'email_id' => 'order_refund' ) );

		do_action( 'admin_init' );

		$this->assertArrayNotHasKey( $string_id, Test_Strings::$translations );
	}

	public function test_saving_an_email_does_not_copy_legacy_translations() {
		$legacy_id                                = Test_Strings::add( 'admin_texts_edd_settings', '[edd_settings]purchase_subject', 'Receipt' );
		$string_id                                = Test_Strings::add( 'edd-email-1', 'subject', 'Receipt' );
		Test_Strings::$translations[ $legacy_id ] = array( 'fr' => array( 'value' => 'Recu', 'status' => 10 ) );
		Test_Edd::$emails[1]                      = $this->make_email();

		do_action( 'edd_email_updated', 1 );

		$this->assertArrayNotHasKey( $string_id, Test_Strings::$translations );
	}

	public function test_restore_language_removes_its_sent_action() {
		Test_Edd::$order_meta[42]['wpml_language'] = 'fr';
		$processor                                 = $this->make_processor( new OrderEmail( 'order_receipt', 'customer', $this->make_email(), new Order( 42 ) ) );

		apply_filters( 'edd_email_from_name', 'Shop', $processor );
		do_action( 'edd_email_sent_order_receipt' );

		$this->assertSame( array(), Test_Site::$hooks['edd_email_sent_order_receipt'][10] );
	}

	/**
	 * @param array<string, string> $data
	 *
	 * @return Email
	 */
	private function make_email( array $data = array() ) {
		return new Email(
			array_merge(
				array(
					'id'       => 1,
					'email_id' => 'order_receipt',
					'subject'  => 'Receipt',
					'heading'  => 'Thanks',
					'content'  => 'Hello {name}',
				),
				$data
			)
		);
	}

	/**
	 * @param \EDD\Emails\Types\Email $email_type
	 *
	 * @return Base
	 */
	private function make_processor( $email_type ) {
		$processor = new Base();
		$processor->set_email_object( $email_type );

		return $processor;
	}
}
