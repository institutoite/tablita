<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ValidationCode;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;

class PhoneAuthController extends Controller
{
    public function showForm()
    {
        $countries = $this->countriesWithFlags();
        $default = Config::get('phone_auth.default_country', 'BO');
        return view('auth.phone', compact('countries', 'default'));
    }

    public function sendOtp(Request $request, WhatsAppService $wa)
    {
    $allowed = collect(Config::get('countries', []))->pluck('code')->all();
        $data = $request->validate([
            'country' => ['required','string', 'in:'.implode(',', $allowed)],
            'phone' => ['required','string','min:6','max:20'],
        ]);

        $dial = $this->dialFromIso2($data['country']);
        $phone = $this->normalizePhone($data['phone'], $dial);

        // Si el usuario ya verificó su número, dirigir a login por contraseña
        $existing = User::where('phone', $phone)->first();
        if ($existing && $existing->phone_verified_at) {
            return redirect()->route('login.phone.password.show')
                ->withInput(['phone' => $data['phone'], 'country' => $data['country']])
                ->with('info', 'Tu número ya está verificado. Ingresá tu contraseña.');
        }

        // Generar código de 6 dígitos
        $code = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(10);
        $codeHash = Hash::make($code);

        // Crear o actualizar usuario por teléfono
        $user = User::firstOrCreate(
            ['phone' => $phone],
            [
                'name' => 'Usuario '.$this->shortPhone($phone),
                'email' => $this->placeholderEmail($phone),
                'password' => Hash::make(Str::random(16)),
            ]
        );

        $user->otp_code_hash = $codeHash;
        $user->otp_expires_at = $expiresAt;
        $user->save();

        // Registrar también el código en tabla ValidationCode para referencia manual del administrador
        ValidationCode::create([
            'user_id' => $user->id,
            'code' => $code,
            'expires_at' => $expiresAt,
        ]);

        // Enviar/Preparar WhatsApp
        $result = $wa->sendOtp($phone, $code);
        $mode = $result['mode'] ?? 'wa_me';

        // Guardar teléfono en sesión para verificación
        session(['otp_phone' => $phone]);

        if (!$result['ok']) {
            return back()->withErrors(['phone' => 'No se pudo preparar el envío por WhatsApp: '.($result['error'] ?? 'Error desconocido')])->withInput();
        }

        if ($mode === 'wa_me') {
            // Mostrar enlace wa.me e ir a pantalla de verificación manual
            return redirect()->route('otp.verify.show')->with('wa_me_url', $result['wa_me_url']);
        }

        // Cloud API: ya enviado, vamos a verificar
        return redirect()->route('otp.verify.show');
    }

    public function showVerify(Request $request, WhatsAppService $wa)
    {
        $phone = session('otp_phone');
        if (!$phone) {
            return redirect()->route('phone.login.show');
        }
        $waMeUrl = session('wa_me_url');
        $waChatUrl = method_exists($wa, 'buildWaMeChatLink') ? $wa->buildWaMeChatLink() : null;
        return view('auth.verify', [
            'phone' => $phone,
            'wa_me_url' => $waMeUrl,
            'wa_me_chat_url' => $waChatUrl,
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $data = $request->validate([
            'code' => ['required','string','size:6'],
        ]);
        $phone = session('otp_phone');
        if (!$phone) {
            return redirect()->route('phone.login.show');
        }

        $user = User::where('phone', $phone)->first();
        if (!$user || !$user->otp_code_hash || !$user->otp_expires_at) {
            return back()->withErrors(['code' => 'Código no encontrado, vuelve a solicitarlo.']);
        }

        if (now()->greaterThan($user->otp_expires_at)) {
            return back()->withErrors(['code' => 'El código expiró, solicita uno nuevo.']);
        }

        if (!Hash::check($data['code'], $user->otp_code_hash)) {
            return back()->withErrors(['code' => 'Código incorrecto.']);
        }

        // OK: verificar teléfono y loguear
        $user->phone_verified_at = now();
        $user->otp_code_hash = null;
        $user->otp_expires_at = null;
        $user->save();

        Auth::login($user, true);
        session()->forget('otp_phone');

        return redirect()->route('dashboard');
    }

    public function resendOtp(Request $request, WhatsAppService $wa)
    {
        $phone = session('otp_phone');
        if (!$phone) {
            return redirect()->route('phone.login.show');
        }

        $user = User::where('phone', $phone)->first();
        if (!$user) {
            return redirect()->route('phone.login.show');
        }

        // Generar nuevo código de 6 dígitos
        $code = (string) random_int(100000, 999999);
        $user->otp_code_hash = Hash::make($code);
        $user->otp_expires_at = now()->addMinutes(10);
        $user->save();

        // Intentar enviar automáticamente (cloud/auto). Si no, fallback manual con texto prellenado
        $result = $wa->sendOtp($phone, $code);
        if (($result['ok'] ?? false) && ($result['mode'] ?? '') === 'cloud') {
            return back();
        }
        // Preferir enlace con texto prellenado (solicitud). Si no, chat simple
        if (method_exists($wa, 'buildWaMeLink')) {
            if ($url = $wa->buildWaMeLink($code)) {
                return redirect()->away($url);
            }
        }
        if (method_exists($wa, 'buildWaMeChatLink')) {
            if ($chat = $wa->buildWaMeChatLink()) {
                return redirect()->away($chat);
            }
        }
        return back()->withErrors(['code' => 'No se pudo reenviar el código. Intenta nuevamente.']);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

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

    protected function shortPhone(string $phone): string
    {
        return substr($phone, -4);
    }

    protected function placeholderEmail(string $phone): string
    {
        // Unificar con el formato elegido: solo dígitos + dominio configurable
        $digits = preg_replace('/[^\d]/', '', $phone) ?: 'user';
        $domain = Config::get('phone_auth.email_domain', 'ite.com.bo');
        return $digits.'@'.$domain;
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
        $base = 127397; // 0x1F1E6 - ord('A')
        $first = $base + ord($iso2[0]);
        $second = $base + ord($iso2[1]);
        return (function_exists('mb_chr')
            ? (mb_chr($first, 'UTF-8') . mb_chr($second, 'UTF-8'))
            : '') ?? '';
    }
}
