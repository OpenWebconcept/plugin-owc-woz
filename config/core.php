<?php

declare(strict_types=1);

return [
    /**
     * Service providers, registered and booted in this order.
     */
    'providers' => [
        OWC\Woz\GravityForms\GravityFormsServiceProvider::class,
        OWC\Woz\Prefill\PrefillServiceProvider::class,
        OWC\Woz\Blocks\BlocksServiceProvider::class,
    ],

    /**
     * Dependencies upon which the plugin relies.
     *
     * Required: type, label
     * Optional: message
     *
     * Type: plugin — required: file; optional: version (e.g. '>=2.7')
     * Type: class  — required: name
     */
    'dependencies' => [
        [
            'type' => 'plugin',
            'label' => 'Gravity Forms',
            'version' => '>=2.7',
            'file' => 'gravityforms/gravityforms.php',
        ],
        [
            'type' => 'class',
            'label' => 'IdP userdata (DigiD)',
            'name' => 'OWC\IdpUserData\DigiDSession',
        ],
        [
            'type' => 'class',
            'label' => 'IdP userdata (eHerkenning)',
            'name' => 'OWC\IdpUserData\eHerkenningSession',
        ],
    ],
];
