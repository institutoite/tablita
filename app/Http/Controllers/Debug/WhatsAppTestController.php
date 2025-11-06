<?php

namespace App\Http\Controllers\Debug;

use App\Http\Controllers\Controller;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;

class WhatsAppTestController extends Controller
{
    public function send(Request $request, WhatsAppService $wa)
    {
        $to = $request->query('to'); // E.164
        $code = $request->query('code', '123456');
        $forceMode = $request->query('mode'); // optional: 'cloud' | 'wa_me' | 'auto'

        if (!$to) {
            return response()->json(['ok' => false, 'error' => 'Parámetro ?to= requerido (E.164)'], 422);
        }

        if ($forceMode) {
            Config::set('whatsapp.mode', $forceMode);
        }

        $result = $wa->sendOtp($to, $code);

        return response()->json(['ok' => (bool)($result['ok'] ?? false), 'result' => $result]);
    }
}
