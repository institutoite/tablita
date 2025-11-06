<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ValidationCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    // GET /api/whatsapp/webhook?hub.mode=subscribe&hub.challenge=...&hub.verify_token=...
    public function verify(Request $request)
    {
        $mode = $request->query('hub_mode') ?? $request->query('hub.mode');
        $token = $request->query('hub_verify_token') ?? $request->query('hub.verify_token');
        $challenge = $request->query('hub_challenge') ?? $request->query('hub.challenge');

        if ($mode === 'subscribe' && $token === Config::get('whatsapp.verify_token')) {
            return response($challenge, 200);
        }
        return response('Forbidden', 403);
    }

    // POST /api/whatsapp/webhook
    public function receive(Request $request)
    {
        $payload = $request->all();
        Log::info('WhatsApp inbound payload', ['payload' => $payload]);

        $entries = $payload['entry'] ?? [];
        foreach ($entries as $entry) {
            $changes = $entry['changes'] ?? [];
            foreach ($changes as $change) {
                $value = $change['value'] ?? [];
                $messages = $value['messages'] ?? [];
                foreach ($messages as $msg) {
                    if (($msg['type'] ?? '') !== 'text') {
                        continue;
                    }
                    $fromWa = $msg['from'] ?? null; // Ej: 59171039910 sin '+'
                    $body = $msg['text']['body'] ?? '';
                    if (!$fromWa || !$body) continue;

                    // Normalizar a E.164 con +
                    $fromPhone = '+'.preg_replace('/[^\d]/','', $fromWa);

                    // Extraer un código de 4 a 6 dígitos del mensaje
                    if (!preg_match('/\b(\d{4,6})\b/', $body, $m)) {
                        continue;
                    }
                    $code = $m[1];

                    // Localizar usuario y código válido (no usado, no expirado)
                    $user = User::where('phone', $fromPhone)->first();
                    if (!$user) continue;

                    $vc = ValidationCode::where('user_id', $user->id)
                        ->where('code', $code)
                        ->whereNull('used_at')
                        ->where(function($q){ $q->whereNull('expires_at')->orWhere('expires_at', '>', now()); })
                        ->latest('id')
                        ->first();

                    if ($vc) {
                        $vc->inbound_verified_at = now();
                        $vc->save();
                    }
                }
            }
        }

        return response('OK', 200);
    }
}
