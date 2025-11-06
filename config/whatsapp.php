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

    // wa.me params (número que recibirá el mensaje manualmente)
    'receiver' => env('WHATSAPP_RECEIVER'), // E.164, ej: 5491122334455
    // Texto del mensaje para wa.me. Incluye {APP} y {CODE} para que el usuario envíe el código manualmente.
    'wa_me_text' => env('WHATSAPP_WA_ME_TEXT', 'Mi código de verificación de {APP} es {CODE}.'),

    // Nombre corto de la app para mensajes
    'app_name' => env('APP_NAME', 'Tablyta'),

    // Verify token para webhook de WhatsApp Cloud API
    'verify_token' => env('WHATSAPP_VERIFY_TOKEN', 'changeme'),
];
