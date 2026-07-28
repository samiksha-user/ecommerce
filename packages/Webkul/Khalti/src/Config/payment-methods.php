<?php

use Webkul\Khalti\Payment\Khalti;

return [
    'khalti' => [
        'class'           => Khalti::class,
        'code'           => 'khalti',
        'title'          => 'Khalti',
        'description'    => 'Pay securely using Khalti digital wallet, mobile banking, e-banking or cards.',
        'active'         => true,
        'sandbox'        => true,
        /**
         * Live secret key from the Khalti merchant dashboard (https://admin.khalti.com).
         */
        'secret_key'     => '',
        /**
         * Sandbox secret key from the Khalti test dashboard (https://test-admin.khalti.com).
         * The value below is Khalti's public sandbox key used throughout their docs.
         */
        'test_secret_key' => 'live_secret_key_68791341fdd94846a146f0457ff7b455',
        'sort'           => 10,
    ],
];
