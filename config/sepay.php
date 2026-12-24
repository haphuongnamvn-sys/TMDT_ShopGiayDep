<?php

return [
    'merchant_id'    => getenv('SEPAY_MERCHANT_ID') ?: 'SP-TEST-NA6398A5',
    'secret_key'     => getenv('SEPAY_SECRET_KEY') ?: 'spsk_test_GMNtALyKkrtY1deTCpxTyQXJhtZQqW28',
    'checkout_url'   => getenv('SEPAY_CHECKOUT_URL') ?: 'https://pay-sandbox.sepay.vn/v1/checkout/init',
    'app_url'     => rtrim((string)(getenv('SEPAY_APP_URL') ?: 'https://baguette-quaintly-boring.ngrok-free.dev/TMDT_ShopGiayDep'), '/'),
    'expire_minutes' => max(1, (int)(getenv('SEPAY_EXPIRE_MINUTES') ?: 15)),
    'currency'       => 'VND',
    'payment_method' => 'BANK_TRANSFER',
];