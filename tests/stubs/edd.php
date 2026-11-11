<?php

namespace EDD\Emails\Templates {

	class EmailTemplate {

		public function get_name() {
			return 'Purchase Receipt';
		}

		public function get_edit_url() {
			return 'https://example.com/wp-admin/edit.php?post_type=download&page=edd-emails&email=order_receipt';
		}
	}
}

namespace EDD\Emails {

	class Email {

		protected $id;
		protected $email_id;
		protected $subject;
		protected $heading;
		protected $content;

		public function __construct( array $data ) {
			foreach ( $data as $key => $value ) {
				$this->{$key} = $value;
			}
		}

		public function __get( $key ) {
			return property_exists( $this, $key ) ? $this->{$key} : null;
		}

		public function __set( $key, $value = '' ) {
			if ( property_exists( $this, $key ) ) {
				$this->{$key} = $value;
			}

			return null;
		}

		public function get_template() {
			return new Templates\EmailTemplate();
		}
	}

	class Base {

		private $email_object;

		public function set_email_object( $email ) {
			$this->email_object = $email;
		}

		public function get_email_object() {
			return $this->email_object;
		}
	}
}

namespace EDD\Emails\Types {

	abstract class Email {

		protected $id;
		protected $recipient_type;
		protected $email;

		public function __construct( $id, $recipient_type, \EDD\Emails\Email $email ) {
			$this->id             = $id;
			$this->recipient_type = $recipient_type;
			$this->email          = $email;
		}

		public function __get( $property ) {
			return property_exists( $this, $property ) ? $this->{$property} : null;
		}

		public function get_id() {
			return $this->id;
		}

		public function get_recipient_type() {
			return $this->recipient_type;
		}
	}

	class UserEmail extends Email {}

	class OrderEmail extends Email {

		protected $order;

		public function __construct( $id, $recipient_type, \EDD\Emails\Email $email, \EDD\Orders\Order $order ) {
			parent::__construct( $id, $recipient_type, $email );
			$this->order = $order;
		}
	}
}

namespace EDD\Orders {

	class Order {

		public $id;

		public function __construct( $id ) {
			$this->id = $id;
		}
	}
}

namespace {

	class Test_Edd {

		/** @var array<int, \EDD\Emails\Email> */
		public static $emails = array();

		/** @var array<int, array<string, mixed>> */
		public static $order_meta = array();

		public static function reset() {
			self::$emails     = array();
			self::$order_meta = array();
		}
	}

	function edd_get_email( $email_id = 0 ) {
		return isset( Test_Edd::$emails[ $email_id ] ) ? Test_Edd::$emails[ $email_id ] : false;
	}

	function edd_get_emails( $args = array() ) {
		return array_values( Test_Edd::$emails );
	}

	function edd_get_order_meta( $order_id, $key = '', $single = false ) {
		return isset( Test_Edd::$order_meta[ $order_id ][ $key ] ) ? Test_Edd::$order_meta[ $order_id ][ $key ] : '';
	}

	function edd_update_order_meta( $order_id, $meta_key, $meta_value, $prev_value = '' ) {
		Test_Edd::$order_meta[ $order_id ][ $meta_key ] = $meta_value;

		return true;
	}
}
