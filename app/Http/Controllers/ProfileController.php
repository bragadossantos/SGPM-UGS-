<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\ImagemBase64;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'profile' => $user->toProfileArray(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['nullable', 'string', 'max:120'],
            'license' => ['nullable', 'string', 'max:80'],
            'dept' => ['nullable', 'string', 'max:180'],
            'avatar' => ['nullable', new ImagemBase64],
        ]);

        $user->fill([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => $data['phone'] ?? '',
            'job_title' => $data['role'] ?? $user->job_title,
            'license' => $data['license'] ?? '',
            'department' => $data['dept'] ?? $user->department,
        ]);

        if (array_key_exists('avatar', $data)) {
            $user->avatar = $data['avatar'] ?: null;
        }

        $user->save();
        $this->audit->log($user, 'profile.updated', 'User', $user->code);

        return response()->json([
            'ok' => true,
            'profile' => $user->toProfileArray(),
        ]);
    }
}
