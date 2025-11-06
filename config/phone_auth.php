<?php

return [
    // Dominio de email sintético
    'email_domain' => env('PHONE_AUTH_EMAIL_DOMAIN', 'ite.com.bo'),

    // País por defecto para formularios (ISO2)
    'default_country' => env('PHONE_AUTH_DEFAULT_COUNTRY', 'BO'),

    // Lista simple de países disponibles en el selector
    // code = ISO2, dial = código telefónico internacional
    'countries' => [
        ['code' => 'BO', 'name' => 'Bolivia',                'dial' => '591', 'flag' => '🇧🇴'],
        ['code' => 'AR', 'name' => 'Argentina',              'dial' => '54',  'flag' => '🇦🇷'],
        ['code' => 'CL', 'name' => 'Chile',                  'dial' => '56',  'flag' => '🇨🇱'],
        ['code' => 'PE', 'name' => 'Perú',                   'dial' => '51',  'flag' => '🇵🇪'],
        ['code' => 'BR', 'name' => 'Brasil',                 'dial' => '55',  'flag' => '🇧🇷'],
        ['code' => 'PY', 'name' => 'Paraguay',               'dial' => '595', 'flag' => '🇵🇾'],
        ['code' => 'UY', 'name' => 'Uruguay',                'dial' => '598', 'flag' => '🇺🇾'],
        ['code' => 'CO', 'name' => 'Colombia',               'dial' => '57',  'flag' => '🇨🇴'],
        ['code' => 'MX', 'name' => 'México',                 'dial' => '52',  'flag' => '🇲🇽'],
        ['code' => 'US', 'name' => 'Estados Unidos',         'dial' => '1',   'flag' => '🇺🇸'],
        ['code' => 'ES', 'name' => 'España',                 'dial' => '34',  'flag' => '🇪🇸'],
        ['code' => 'VE', 'name' => 'Venezuela',              'dial' => '58',  'flag' => '🇻🇪'],
        ['code' => 'EC', 'name' => 'Ecuador',                'dial' => '593', 'flag' => '🇪🇨'],
        ['code' => 'GT', 'name' => 'Guatemala',              'dial' => '502', 'flag' => '🇬🇹'],
        ['code' => 'HN', 'name' => 'Honduras',               'dial' => '504', 'flag' => '🇭🇳'],
        ['code' => 'NI', 'name' => 'Nicaragua',              'dial' => '505', 'flag' => '🇳🇮'],
        ['code' => 'CR', 'name' => 'Costa Rica',             'dial' => '506', 'flag' => '🇨🇷'],
        ['code' => 'PA', 'name' => 'Panamá',                 'dial' => '507', 'flag' => '🇵🇦'],
        ['code' => 'DO', 'name' => 'República Dominicana',   'dial' => '1',   'flag' => '🇩🇴'],
        ['code' => 'PR', 'name' => 'Puerto Rico',            'dial' => '1',   'flag' => '🇵🇷'],
        ['code' => 'SV', 'name' => 'El Salvador',            'dial' => '503', 'flag' => '🇸🇻'],
        ['code' => 'CU', 'name' => 'Cuba',                   'dial' => '53',  'flag' => '🇨🇺'],
        ['code' => 'BZ', 'name' => 'Belice',                 'dial' => '501', 'flag' => '🇧🇿'],
        ['code' => 'TT', 'name' => 'Trinidad y Tobago',      'dial' => '1',   'flag' => '🇹🇹'],
    ],
];
