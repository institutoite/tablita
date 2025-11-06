<?php

namespace App\Services;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class WhatsAppService
{
    public function mode(): string
    {
        return (string) Config::get('whatsapp.mode', 'wa_me');
    }

    /**
     * Devuelve un enlace wa.me listo para que el usuario envíe el código manualmente por WhatsApp.
     * Retorna null si falta configuración.
     */
    public function buildWaMeLink(string $code): ?string
    {
        $r = $this->buildWaMe($code);
        if (($r['ok'] ?? false) && !empty($r['wa_me_url'])) {
            return $r['wa_me_url'];
        }
        return null;
    }

    /**
     * Devuelve un enlace wa.me solo para abrir el chat con el número receptor, sin texto prellenado.
     */
    public function buildWaMeChatLink(): ?string
    {
        $receiver = Config::get('whatsapp.receiver');
        if (!$receiver) return null;
        return "https://wa.me/{$receiver}";
    }

    /**
     * Envía el OTP por WhatsApp usando Cloud API o prepara un enlace wa.me.
     * Soporta modos: 'cloud', 'wa_me', 'auto' (intenta cloud y si falla hace fallback a wa.me).
     *
     * @return array{mode:string, ok:bool, wa_me_url?:string, error?:string, fallback?:string}
     */
    public function sendOtp(string $toPhoneE164, string $code): array
    {
        $mode = $this->mode();
        if ($mode === 'cloud') {
            return $this->sendViaCloud($toPhoneE164, $code);
        }
        if ($mode === 'auto') {
            $cloud = $this->sendViaCloud($toPhoneE164, $code);
            if ($cloud['ok'] ?? false) {
                return $cloud;
            }
            $wa = $this->buildWaMe($code);
            // expone que hubo fallback por si quieres mostrar un aviso
            if (($wa['ok'] ?? false) === true) {
                $wa['fallback'] = 'wa_me';
                $wa['error'] = $cloud['error'] ?? null;
            }
            return $wa;
        }

        return $this->buildWaMe($code);
    }

    protected function buildWaMe(string $code): array
    {
        $receiver = Config::get('whatsapp.receiver');
        if (!$receiver) {
            return [
                'mode' => 'wa_me',
                'ok' => false,
                'error' => 'Falta configurar WHATSAPP_RECEIVER',
            ];
        }
        $textTemplate = Config::get('whatsapp.wa_me_text', 'Código de verificación {APP}: {CODE}');
        $appName = Config::get('whatsapp.app_name', 'App');
        $text = str_replace(['{CODE}', '{APP}'], [$code, $appName], $textTemplate);
        $encodedText = rawurlencode($text);
        $url = "https://wa.me/{$receiver}?text={$encodedText}";
        return [
            'mode' => 'wa_me',
            'ok' => true,
            'wa_me_url' => $url,
        ];
    }

    protected function sendViaCloud(string $toPhoneE164, string $code): array
    {
        $token = Config::get('whatsapp.token');
        $phoneId = Config::get('whatsapp.phone_id');
        $template = Config::get('whatsapp.template');
        $lang = Config::get('whatsapp.template_lang', 'es');
        $appName = Config::get('whatsapp.app_name', 'App');

        if (!$token || !$phoneId) {
            return [
                'mode' => 'cloud',
                'ok' => false,
                'error' => 'Faltan WHATSAPP_TOKEN o WHATSAPP_PHONE_ID',
            ];
        }

        // Construye un mensaje de template con un parámetro (el código) y opcionalmente el nombre de la app
        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $toPhoneE164,
            'type' => 'template',
            'template' => [
                'name' => $template,
                'language' => [ 'code' => $lang ],
                'components' => [
                    [
                        'type' => 'body',
                        'parameters' => [
                            ['type' => 'text', 'text' => $code],
                            ['type' => 'text', 'text' => $appName],
                        ],
                    ],
                ],
            ],
        ];

        $url = "https://graph.facebook.com/v20.0/{$phoneId}/messages";

        $resp = Http::withToken($token)
            ->acceptJson()
            ->asJson()
            ->post($url, $payload);

        if ($resp->successful()) {
            return ['mode' => 'cloud', 'ok' => true];
        }

        return [
            'mode' => 'cloud',
            'ok' => false,
            'error' => $resp->body(),
        ];
    }
}
