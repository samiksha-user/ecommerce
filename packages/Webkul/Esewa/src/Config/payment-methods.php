<?php

use Webkul\Esewa\Payment\Esewa;

return [
    'esewa' => [
        'class'              => Esewa::class,
        'code'              => 'esewa',
        'title'             => 'eSewa',
        'description'       => 'Pay securely using your eSewa wallet.',
        'active'            => true,
        'sandbox'           => true,
        /**
         * Production credentials (obtained from the eSewa merchant dashboard).
         */
        'merchant_code'     => '',
        'secret_key'        => '',
        /**
         * Public sandbox credentials published by eSewa for the RC environment.
         */
        'test_merchant_code' => 'EPAYTEST',
        'test_secret_key'    => '8gBm/:&EnhH.1/q',
        'sort'              => 9,
    ],
];
