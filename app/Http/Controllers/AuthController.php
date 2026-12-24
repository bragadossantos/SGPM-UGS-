<?php

namespace App\Http\Controllers;

use App\Models\PasswordRecoveryCode;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect($this->homeFor(Auth::user()));
        }

        return view('auth.login');
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:4'],
            'remember' => ['sometimes', 'boolean'],
        ], [
            'email.required' => 'Introduza um e-mail institucional válido.',
            'email.email' => 'Introduza um e-mail institucional válido.',
            'password.required' => 'Introduza a sua palavra-passe.',
        ]);

        $email = strtolower(trim($credentials['email']));
        $remember = (bool) ($credentials['remember'] ?? true);

        if (! Auth::attempt(['email' => $email, 'password' => $credentials['password']], $remember)) {
            return response()->json([
                'message' => 'Credenciais inválidas para o sistema UGS.',
            ], 422);
        }

        $request->session()->regenerate();
        /** @var User $user */
        $user = Auth::user();
        $this->audit->log($user, 'auth.login', 'User', $user->code);

        return response()->json([
            'ok' => true,
            'user' => $user->toFrontendArray(),
            'redirect' => $this->homeFor($user),
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', 'in:WEB,ADMIN,PSICOLOGIA'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'name.min' => 'Indique o nome completo.',
            'email.unique' => 'Este e-mail já se encontra registado.',
            'password.min' => 'A palavra-passe deve ter pelo menos 6 caracteres.',
        ]);

        $user = User::create([
            'code' => User::generateNextCode(),
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'turno' => 'Turno Registado',
            'job_title' => match ($data['role']) {
                'ADMIN' => 'Direção / Administração',
                'PSICOLOGIA' => 'Serviço de Psicologia',
                default => 'Enfermagem / Primeiros Socorros',
            },
            'department' => 'Clínica Universitária • Universidade Gregório Semedo',
        ]);

        Auth::login($user, true);
        $request->session()->regenerate();
        $this->audit->log($user, 'auth.register', 'User', $user->code);

        return response()->json([
            'ok' => true,
            'user' => $user->toFrontendArray(),
            'redirect' => $this->homeFor($user),
        ], 201);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user instanceof User) {
            $this->audit->log($user, 'auth.logout', 'User', $user->code);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'ok' => true,
            'redirect' => route('login'),
        ]);
    }

    public function findAccount(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', strtolower(trim($data['email'])))->first();

        if (! $user) {
            return response()->json([
                'message' => 'Conta institucional não encontrada.',
            ], 404);
        }

        PasswordRecoveryCode::where('user_id', $user->id)
            ->whereNull('used_at')
            ->delete();

        $code = (string) random_int(100000, 999999);

        PasswordRecoveryCode::create([
            'user_id' => $user->id,
            'code' => $code,
            'expires_at' => now()->addMinutes(15),
        ]);

        return response()->json([
            'ok' => true,
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
            ],
            'code' => $code,
        ]);
    }

    public function verifyRecoveryCode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = User::where('email', strtolower(trim($data['email'])))->first();

        if (! $user) {
            return response()->json(['message' => 'Conta institucional não encontrada.'], 404);
        }

        $record = PasswordRecoveryCode::where('user_id', $user->id)
            ->where('code', trim($data['code']))
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (! $record) {
            return response()->json(['message' => 'Código incorrecto ou expirado.'], 422);
        }

        return response()->json(['ok' => true]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'password.min' => 'Mínimo de 6 caracteres.',
        ]);

        $user = User::where('email', strtolower(trim($data['email'])))->first();

        if (! $user) {
            return response()->json(['message' => 'Conta institucional não encontrada.'], 404);
        }

        $record = PasswordRecoveryCode::where('user_id', $user->id)
            ->where('code', trim($data['code']))
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (! $record) {
            return response()->json(['message' => 'Código incorrecto ou expirado.'], 422);
        }

        $user->password = Hash::make($data['password']);
        $user->save();

        $record->used_at = now();
        $record->save();
        $this->audit->log($user, 'auth.password_reset', 'User', $user->code);

        Auth::login($user, true);
        $request->session()->regenerate();

        return response()->json([
            'ok' => true,
            'user' => $user->toFrontendArray(),
            'redirect' => $this->homeFor($user),
        ]);
    }

    private function homeFor(User $user): string
    {
        return match ($user->role) {
            'ADMIN' => route('admin.index'),
            'PSICOLOGIA' => route('psychology.index'),
            default => route('dashboard'),
        };
    }
}
