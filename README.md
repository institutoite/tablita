<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Login por teléfono con verificación por WhatsApp

Se añadió un flujo de autenticación por número de teléfono con OTP enviado por WhatsApp, con dos modos:

- Cloud API (recomendado): Usa WhatsApp Cloud API de Meta. Tiene un nivel gratuito de 1000 conversaciones de servicio/mes por cuenta empresarial.
- wa.me (manual): Muestra un enlace wa.me para que el usuario envíe el código manualmente. Este método NO puede verificar automáticamente que el mensaje fue enviado; la validación ocurre al ingresar el código en la app.

### Variables de entorno

Agrega al `.env` según el modo elegido:

Modo Cloud API:

```
WHATSAPP_MODE=cloud
WHATSAPP_TOKEN=EAAG... # Token de acceso de la app de Meta
WHATSAPP_PHONE_ID=123456789012345 # Phone Number ID (no el número en sí)
WHATSAPP_TEMPLATE=otp_login # Nombre del template aprobado
WHATSAPP_TEMPLATE_LANG=es
```

Modo wa.me manual:

```
WHATSAPP_MODE=wa_me
WHATSAPP_RECEIVER=5491122334455 # Número que recibirá el mensaje
WHATSAPP_WA_ME_TEXT="Código de verificación {APP}: {CODE}"
```

Notas importantes:

- Para Cloud API, debes crear una cuenta de WhatsApp Business, verificar la app en Meta y aprobar un template de mensaje (por ejemplo con dos parámetros: código y nombre de la app).
- Sin API oficial, no es posible validar automáticamente que el número es real. El modo wa.me solo ayuda a que el usuario envíe el mensaje; la prueba de posesión se realiza ingresando el OTP correcto.

### Rutas

- `GET /login-phone` Mostrar formulario para ingresar el teléfono
- `POST /login-phone` Genera y envía/prepara el OTP por WhatsApp
- `GET /verify-otp` Formulario para ingresar el código
- `POST /verify-otp` Verifica el código y autentica
- `POST /logout` Cierra sesión

### Migraciones

Se añadió una migración para campos `phone`, `phone_verified_at`, `otp_code_hash`, `otp_expires_at` en `users`.

Ejecuta migraciones:

```
php artisan migrate
```

### Limitaciones y alternativas gratuitas

- WhatsApp no permite enviar/leER mensajes programáticamente sin su API oficial. La Cloud API tiene cuota gratuita limitada y luego es de pago.
- Alternativa gratuita popular: SMS/OTP con Firebase Authentication (tiene cuota gratuita). No es WhatsApp, pero cumple verificación de teléfono sin coste inicial.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
