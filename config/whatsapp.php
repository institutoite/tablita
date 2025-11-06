<?php

return [
    // mode: 'cloud' (WhatsApp Cloud API) | 'wa_me' (enlace manual wa.me) | 'auto' (intenta cloud y si falla hace fallback a wa.me)
    'mode' => env('WHATSAPP_MODE', 'wa_me'),

    // Cloud API params
    'token' => env('WHATSAPP_TOKEN'),
    'phone_id' => env('WHATSAPP_PHONE_ID'),
    // Nombre del template aprobado (p.ej. "otp_login") y su idioma
    'template' => env('WHATSAPP_TEMPLATE', 'otp_login'),
    'template_lang' => env('WHATSAPP_TEMPLATE_LANG', 'es'),
    // Si tu plantilla tiene 2 placeholders en el cuerpo (por ejemplo: {1}=código, {2}=nombre app), deja true.
    // Si tu plantilla solo tiene 1 placeholder (el código), ponlo en false.
    'include_app_name_parameter' => env('WHATSAPP_TEMPLATE_INCLUDE_APP', true),
    // Si tu plantilla solo admite 1 parámetro pero quieres incluir el nombre de la app, concaténalo al código.
    // Ej: "123456 - Tably". Controlado por WHATSAPP_INCLUDE_APP_IN_CODE (true/false)
    'include_app_in_code' => env('WHATSAPP_INCLUDE_APP_IN_CODE', false),

    // wa.me params (número que recibirá el mensaje manualmente)
    'receiver' => env('WHATSAPP_RECEIVER'), // E.164, ej: 5491122334455
    // Texto del mensaje para wa.me. Incluye {APP} y {CODE} para que el usuario envíe el código manualmente.
    'wa_me_text' => env('WHATSAPP_WA_ME_TEXT', 'Mi código de verificación de {APP} es {CODE}.'),

    // Nombre corto de la app para mensajes
    'app_name' => env('APP_NAME', 'Tablyta'),

    // Verify token para webhook de WhatsApp Cloud API
    'verify_token' => env('WHATSAPP_VERIFY_TOKEN', 'changeme'),

    // Si tu plantilla tiene botones tipo URL con parámetros ({{1}}), puedes pasar el valor aquí.
    // Por defecto, enviaremos el "código" como parámetro del botón 0 para evitar el error (#131008).
    // Puedes sobreescribir con variables de entorno:
    //   WHATSAPP_BUTTON_URL0, WHATSAPP_BUTTON_URL1, WHATSAPP_BUTTON_URL2
    'button_url_params' => [
        0 => env('WHATSAPP_BUTTON_URL0'),
        1 => env('WHATSAPP_BUTTON_URL1'),
        2 => env('WHATSAPP_BUTTON_URL2'),
    ],
];
