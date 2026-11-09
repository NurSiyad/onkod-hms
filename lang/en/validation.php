<?php

return [
    'regex' => 'The :attribute format is invalid.',

    'custom' => [
        'phone' => [
            'regex' => 'Please enter a valid telephone number without letters.',
        ],
        'emergency_contact_phone' => [
            'regex' => 'Please enter a valid emergency contact telephone number without letters.',
        ],
        'hospital_phone' => [
            'regex' => 'Please enter a valid hospital telephone number without letters.',
        ],
        'hospital_emergency_contact' => [
            'regex' => 'Please enter a valid emergency contact telephone number without letters.',
        ],
        'footer_dev_phone' => [
            'regex' => 'Please enter a valid telephone number without letters.',
        ],
    ],

    'attributes' => [
        'phone' => 'phone number',
        'emergency_contact_phone' => 'emergency contact phone',
        'hospital_phone' => 'hospital phone number',
        'hospital_emergency_contact' => 'hospital emergency contact',
        'footer_dev_phone' => 'developer phone number',
    ],
];