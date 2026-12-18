<?php

return [
    'driver' => env('SMS_DRIVER', 'smsir'),
    'smsir' => [
        'api_key' => env('SMSIR_API_KEY', ''),
        'otp_template' => (int) env('SMSIR_OTP_TEMPLATE', 0),
        'otp_parameter' => env('SMSIR_OTP_PARAMETER', 'CODE'),
    ],
];
