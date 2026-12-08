<?php

define( 'EDD_MULTILINGUAL_VERSION', 'test' );
define( 'EDD_MULTILINGUAL_PATH', dirname( __DIR__ ) );
define( 'WPML_ST_VERSION', 'test' );

require __DIR__ . '/stubs/wordpress.php';
require __DIR__ . '/stubs/edd.php';
require __DIR__ . '/stubs/string-translation.php';
require EDD_MULTILINGUAL_PATH . '/class-edd-multilingual.php';
require EDD_MULTILINGUAL_PATH . '/class-edd-multilingual-emails.php';
