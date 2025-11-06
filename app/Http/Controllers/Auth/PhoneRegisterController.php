<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ValidationCode;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;

class PhoneRegisterController extends Controller
{
    public function showRegister()
    {
        $countries = $this->countriesWithFlags();
        $default = Config::get('phone_auth.default_country', 'BO');
        return view('auth.register_phone', compact('countries', 'default'));
    }

    public function register(Request $request, WhatsAppService $wa)
    {
    $allowed = collect(Config::get('countries', []))->pluck('code')->all();
        $data = $request->validate([
            'country' => ['required','string', 'in:'.implode(',', $allowed)],
            'phone' => ['required','string','min:6','max:20'],
            'password' => ['required','string','min:6','max:72','confirmed'],
        ]);

        $dial = $this->dialFromIso2($data['country']);
        $phone = $this->normalizePhone($data['phone'], $dial);

        // Validación backend adicional: vacío o duplicado
        if (!$phone) {
            return back()->withErrors(['phone' => 'El teléfono es obligatorio.'])->withInput();
        }
        if (User::where('phone', $phone)->exists()) {
            return back()->withErrors(['phone' => 'Este número ya está registrado. Ingresá con tu contraseña.'])->withInput();
        }

        // Construir email sintético
        $email = $this->buildSyntheticEmail($phone);

        // Crear usuario nuevo
        $user = User::create([
            'name' => 'Usuario '.$this->shortPhone($phone),
            'email' => $email,
            'password' => Hash::make($data['password']),
            'phone' => $phone,
        ]);

        // Generar código de validación y guardarlo (único)
        $code = $this->generateUniqueCode();
        $expiresAt = now()->addMinutes(15);

        $vc = ValidationCode::create([
            'user_id' => $user->id,
            'code' => $code,
            'expires_at' => $expiresAt,
        ]);

        // Enviar/preparar WhatsApp (wa.me o cloud según config)
        $result = $wa->sendOtp($phone, $code);
        session(['register_phone' => $phone, 'register_code_id' => $vc->id]);

        if (!$result['ok']) {
            return back()->withErrors(['phone' => 'No se pudo preparar el envío por WhatsApp: '.($result['error'] ?? 'Error desconocido')])->withInput();
        }

        if (($result['mode'] ?? 'wa_me') === 'wa_me') {
            return redirect()->route('register.verify.show')->with('wa_me_url', $result['wa_me_url']);
        }
        return redirect()->route('register.verify.show');
    }

    public function showVerify(WhatsAppService $wa)
    {
        $phone = session('register_phone');
        if (!$phone) return redirect()->route('register.phone.show');
        $waChatUrl = method_exists($wa, 'buildWaMeChatLink') ? $wa->buildWaMeChatLink() : null;
        return view('auth.verify_register', [
            'phone' => $phone,
            'wa_me_url' => session('wa_me_url'),
            'wa_me_chat_url' => $waChatUrl,
        ]);
    }

    public function verifyCode(Request $request)
    {
        $data = $request->validate([
            'code' => ['required','string','min:4','max:16'],
        ]);

        $phone = session('register_phone');
        $codeId = session('register_code_id');
        if (!$phone || !$codeId) return redirect()->route('register.phone.show');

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

        // Marcar como utilizado y autenticar
        $vc->used_at = now();
        $vc->save();

        Auth::login($user, true);
        session()->forget(['register_phone', 'register_code_id']);

        return redirect()->route('dashboard');
    }

    public function resendCode(Request $request, WhatsAppService $wa)
    {
        $phone = session('register_phone');
        if (!$phone) {
            return redirect()->route('register.phone.show');
        }

        $user = User::where('phone', $phone)->first();
        if (!$user) {
            return redirect()->route('register.phone.show');
        }

        // Generar y guardar nuevo código
        $code = $this->generateUniqueCode();
        $expiresAt = now()->addMinutes(15);
        $vc = ValidationCode::create([
            'user_id' => $user->id,
            'code' => $code,
            'expires_at' => $expiresAt,
        ]);

        // Forzar envío manual: construir wa.me y redirigir
        session(['register_code_id' => $vc->id]);
        // Intentar enviar automáticamente (cloud/auto). Si no, fallback manual con texto prellenado
        $result = $wa->sendOtp($phone, $code);
        if (($result['ok'] ?? false) && ($result['mode'] ?? '') === 'cloud') {
            // Enviado automáticamente; regresar sin mensajes adicionales
            return back();
        }

        // Fallback manual: abrir enlace con texto prellenado (solicitud)
        if ($url = $wa->buildWaMeLink($code)) {
            return redirect()->away($url);
        }
        // Como último recurso, abrir chat simple
        if ($chat = $wa->buildWaMeChatLink()) {
            return redirect()->away($chat);
        }
        // Si nada funciona
        return back()->withErrors(['code' => 'No se pudo reenviar el código. Intenta nuevamente.']);
    }

    // Login visual por teléfono + password mapeado a email sintético
    public function showLoginPassword()
    {
        $countries = $this->countriesWithFlags();
        $default = Config::get('phone_auth.default_country', 'BO');
        return view('auth.login_phone_password', compact('countries', 'default'));
    }

    public function loginPassword(Request $request)
    {
    $allowed = collect(Config::get('countries', []))->pluck('code')->all();
        $data = $request->validate([
            'country' => ['required','string', 'in:'.implode(',', $allowed)],
            'phone' => ['required','string','min:6','max:20'],
            'password' => ['required','string'],
        ]);
        $dial = $this->dialFromIso2($data['country']);
        $phone = $this->normalizePhone($data['phone'], $dial);
        $email = $this->buildSyntheticEmail($phone);

        if (Auth::attempt(['email' => $email, 'password' => $data['password']], true)) {
            $request->session()->regenerate();
            return redirect()->route('dashboard');
        }
        return back()->withErrors(['phone' => 'Credenciales inválidas.'])->withInput();
    }

    protected function normalizePhone(string $phone, ?string $dial = null): string
    {
        $raw = preg_replace('/[^\d+]/', '', $phone) ?? '';
        if ($raw === '') return '';
        if (str_starts_with($raw, '+')) {
            // Ya parece E.164; limpiar a + y dígitos
            return '+'.preg_replace('/[^\d]/', '', $raw);
        }
        $local = preg_replace('/[^\d]/', '', $raw);
        $local = ltrim($local, '0'); // quitar ceros iniciales comunes
        $dial = $dial ?: '';
        $dial = preg_replace('/[^\d]/', '', $dial ?? '');
        return $dial ? ('+'.$dial.$local) : ('+'.$local);
    }

    protected function shortPhone(string $phone): string
    {
        return substr($phone, -4);
    }

    protected function buildSyntheticEmail(string $phone): string
    {
        $digits = preg_replace('/[^\d]/', '', $phone) ?: 'user';
        $domain = Config::get('phone_auth.email_domain', 'ite.com.bo');
        // Formato solicitado: solo los dígitos + dominio, sin prefijo de país literal
        return $digits.'@'.$domain;
    }

    protected function generateUniqueCode(): string
    {
        do {
            $code = (string) random_int(100000, 999999);
        } while (ValidationCode::where('code', $code)->exists());
        return $code;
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
        // mb_chr requiere PHP 7.2+, presente en Laravel actual
        return (function_exists('mb_chr')
            ? (mb_chr($first, 'UTF-8') . mb_chr($second, 'UTF-8'))
            : '') ?? '';
    }
}
