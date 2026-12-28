<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\ImagemBase64;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    public function index(): JsonResponse
    {
        $users = User::orderBy('id')
            ->get()
            ->map(fn (User $u) => $u->toFrontendArray());

        return response()->json(['users' => $users]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', 'in:WEB,ADMIN,PSICOLOGIA'],
            'turno' => ['nullable', 'string', 'max:80'],
            'password' => ['required', 'string', 'min:6'],
            'avatar' => ['nullable', new ImagemBase64],
        ], [
            'email.unique' => 'Já existe um colaborador registado com este e-mail.',
        ]);

        [$jobTitle, $department] = match ($data['role']) {
            'ADMIN' => [
                'Direção / Administração',
                'Direção da Enfermaria • UGS',
            ],
            'PSICOLOGIA' => [
                'Serviço de Psicologia',
                'Serviço de Apoio ao Estudante & Psicologia • UGS',
            ],
            'WEB' => [
                'Enfermagem / Primeiros Socorros',
                'Enfermaria • Universidade Gregório Semedo',
            ],
        };

        $user = DB::transaction(fn () => User::create([
            'code' => User::generateNextCode(),
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'role' => $data['role'],
            'turno' => ($data['turno'] ?? null) ?: 'Manhã (07h30 - 15h00)',
            'job_title' => $jobTitle,
            'department' => $department,
            'password' => Hash::make($data['password']),
            'avatar' => ($data['avatar'] ?? null) ?: null,
        ]));
        $this->audit->log($request->user(), 'admin_user.created', 'User', $user->code);

        return response()->json([
            'ok' => true,
            'user' => $user->toFrontendArray(),
        ], 201);
    }

    public function update(Request $request, string $code): JsonResponse
    {
        $user = User::where('code', $code)->firstOrFail();

        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'in:WEB,ADMIN,PSICOLOGIA'],
            'turno' => ['nullable', 'string', 'max:80'],
            'password' => ['nullable', 'string', 'min:6'],
            'avatar' => ['sometimes', 'nullable', new ImagemBase64],
        ]);

        [$jobTitle, $department] = match ($data['role']) {
            'ADMIN' => [
                'Direção / Administração',
                'Direção da Enfermaria • UGS',
            ],
            'PSICOLOGIA' => [
                'Serviço de Psicologia',
                'Serviço de Apoio ao Estudante & Psicologia • UGS',
            ],
            'WEB' => [
                'Enfermagem / Primeiros Socorros',
                'Enfermaria • Universidade Gregório Semedo',
            ],
        };

        $user->fill([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'role' => $data['role'],
            'turno' => ($data['turno'] ?? null) ?: $user->turno,
            'job_title' => $jobTitle,
            'department' => $department,
        ]);

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        if (array_key_exists('avatar', $data)) {
            $user->avatar = $data['avatar'] ?: null;
        }

        $user->save();
        $this->audit->log($request->user(), 'admin_user.updated', 'User', $user->code);

        return response()->json([
            'ok' => true,
            'user' => $user->toFrontendArray(),
        ]);
    }

    public function destroy(Request $request, string $code): JsonResponse
    {
        $user = User::where('code', $code)->firstOrFail();

        if ($request->user()->id === $user->id) {
            return response()->json([
                'message' => 'Não é possível remover a sua própria conta activa.',
            ], 422);
        }

        $user->delete();
        $this->audit->log($request->user(), 'admin_user.deleted', 'User', $user->code);

        return response()->json(['ok' => true]);
    }
}
