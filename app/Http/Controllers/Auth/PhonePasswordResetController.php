<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ValidationCode;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class PhonePasswordResetController extends Controller
{
    public function showRequest()
    {
        $countries = $this->countriesWithFlags();
        $default = Config::get('phone_auth.default_country', 'BO');
        return view('auth.forgot_phone', compact('countries', 'default'));
    }

    public function sendReset(Request $request, WhatsAppService $wa)
    {
        $allowed = collect(Config::get('countries', []))->pluck('code')->all();
        $data = $request->validate([
            'country' => ['required','string', 'in:'.implode(',', $allowed)],
            'phone' => ['required','string','min:6','max:20'],
        ]);

        $dial = $this->dialFromIso2($data['country']);
        $phone = $this->normalizePhone($data['phone'], $dial);

        $user = User::where('phone', $phone)->first();
        if (!$user) {
            return back()->withErrors(['phone' => 'No encontramos este teléfono.'])->withInput();
        }

        $code = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(15);

        $vc = ValidationCode::create([
            'user_id' => $user->id,
            'code' => $code,
            'expires_at' => $expiresAt,
        ]);

        $result = $wa->sendOtp($phone, $code);
        session(['reset_phone' => $phone, 'reset_code_id' => $vc->id]);

        if (!$result['ok']) {
            return back()->withErrors(['phone' => 'No se pudo preparar el envío por WhatsApp: '.($result['error'] ?? 'Error desconocido')])->withInput();
        }

        if (($result['mode'] ?? 'wa_me') === 'wa_me') {
            return redirect()->route('password.phone.verify.show')->with('wa_me_url', $result['wa_me_url']);
        }
        return redirect()->route('password.phone.verify.show');
    }

    public function showVerify(WhatsAppService $wa)
    {
        $phone = session('reset_phone');
        if (!$phone) return redirect()->route('password.phone.request');
        $waChatUrl = method_exists($wa, 'buildWaMeChatLink') ? $wa->buildWaMeChatLink() : null;
        return view('auth.verify_reset_phone', [
            'phone' => $phone,
            'wa_me_url' => session('wa_me_url'),
            'wa_me_chat_url' => $waChatUrl,
        ]);
    }

    public function verifyCode(Request $request)
    {
        $data = $request->validate([
            'code' => ['required','string','size:6'],
        ]);

        $phone = session('reset_phone');
        $codeId = session('reset_code_id');
        if (!$phone || !$codeId) return redirect()->route('password.phone.request');

        $user = User::where('phone', $phone)->first();
        $vc = ValidationCode::where('id', $codeId)->where('user_id', optional($user)->id)->first();
        if (!$user || !$vc) {
            return back()->withErrors(['code' => 'Código no encontrado, vuelve a solicitarlo.']);
        }
        if ($vc->used_at) {
            return back()->withErrors(['code' => 'Este código ya fue utilizado.']);
        }
        if ($vc->expires_at && now()->greaterThan($vc->expires_at)) {
            return back()->withErrors(['code' => 'El código expiró, solicita uno nuevo.']);
        }
        if ($vc->code !== $data['code']) {
            return back()->withErrors(['code' => 'Código incorrecto.']);
        }

        // Requerir verificación entrante por WhatsApp (asegura que escribe desde su número)
        if (!$vc->inbound_verified_at) {
            return back()->withErrors(['code' => 'Debes enviar el código desde tu WhatsApp al número indicado, y luego ingresarlo aquí.'])->withInput();
        }

        $vc->used_at = now();
        $vc->save();
        session(['reset_verified' => true]);

        return redirect()->route('password.phone.new.show');
    }

    public function resend(WhatsAppService $wa)
    {
        $phone = session('reset_phone');
        if (!$phone) return redirect()->route('password.phone.request');

        $user = User::where('phone', $phone)->first();
        if (!$user) return redirect()->route('password.phone.request');

        $code = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(15);
        $vc = ValidationCode::create([
            'user_id' => $user->id,
            'code' => $code,
            'expires_at' => $expiresAt,
        ]);

        session(['reset_code_id' => $vc->id]);
        $result = $wa->sendOtp($phone, $code);
        if (($result['ok'] ?? false) && ($result['mode'] ?? '') === 'cloud') {
            return back();
        }
        if ($url = $wa->buildWaMeLink($code)) {
            return redirect()->away($url);
        }
        if ($chat = $wa->buildWaMeChatLink()) {
            return redirect()->away($chat);
        }
        return back()->withErrors(['code' => 'No se pudo reenviar el código. Intenta nuevamente.']);
    }

    public function showNew()
    {
        if (!session('reset_verified') || !session('reset_phone')) {
            return redirect()->route('password.phone.request');
        }
        return view('auth.new_password_phone');
    }

    public function setNew(Request $request)
    {
        if (!session('reset_verified') || !session('reset_phone')) {
            return redirect()->route('password.phone.request');
        }

        $data = $request->validate([
            'password' => ['required','string','min:6','max:72','confirmed'],
        ]);

        $phone = session('reset_phone');
        $user = User::where('phone', $phone)->first();
        if (!$user) return redirect()->route('password.phone.request');

        $user->password = Hash::make($data['password']);
        $user->save();

        // Autologin y limpiar sesión de reset
        Auth::login($user, true);
        session()->forget(['reset_phone','reset_code_id','reset_verified','wa_me_url']);

        return redirect()->route('dashboard');
    }

    // Helpers
    protected function normalizePhone(string $phone, ?string $dial = null): string
    {
        $raw = preg_replace('/[^\d+]/', '', $phone) ?? '';
        if ($raw === '') return '';
        if (str_starts_with($raw, '+')) {
            return '+'.preg_replace('/[^\d]/', '', $raw);
        }
        $local = preg_replace('/[^\d]/', '', $raw);
        $local = ltrim($local, '0');
        $dial = $dial ?: '';
        $dial = preg_replace('/[^\d]/', '', $dial ?? '');
        return $dial ? ('+'.$dial.$local) : ('+'.$local);
    }

    protected function dialFromIso2(string $iso2): ?string
    {
        $match = collect(Config::get('countries', []))
            ->first(fn($c) => strtoupper($c['code'] ?? '') === strtoupper($iso2));
        return $match['dial'] ?? null;
    }

    protected function countriesWithFlags(): array
    {
        $list = Config::get('countries', []);
        foreach ($list as &$c) {
            $c['flag'] = $this->flagEmoji($c['code'] ?? '');
        }
        return $list;
    }

    protected function flagEmoji(string $iso2): string
    {
        $iso2 = strtoupper($iso2);
        if (strlen($iso2) !== 2) return '';
        $base = 127397;
        $first = $base + ord($iso2[0]);
        $second = $base + ord($iso2[1]);
        return (function_exists('mb_chr')
            ? (mb_chr($first, 'UTF-8') . mb_chr($second, 'UTF-8'))
            : '') ?? '';
    }
}
