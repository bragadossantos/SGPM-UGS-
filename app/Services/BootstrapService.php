<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\ClinicalService;
use App\Models\Patient;
use App\Models\Specialty;
use App\Models\User;

class BootstrapService
{
    public function forUser(?User $user): array
    {
        if (! $user) {
            return ['user' => null];
        }

        $services = ClinicalService::with('specialty')
            ->orderByDesc('id')
            ->get()
            ->map(fn (ClinicalService $service) => $service->toFrontendArray())
            ->values()
            ->all();

        $categories = Specialty::orderBy('id')->pluck('name')->all();

        $orders = Attendance::with('clinicalService')
            ->orderByDesc('attended_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Attendance $attendance) => $attendance->toFrontendArray())
            ->values()
            ->all();

        $payload = [
            'user' => $user->toFrontendArray(),
            'profile' => $user->toProfileArray(),
            'products' => $services,
            'categories' => $categories,
            'orders' => $orders,
        ];

        if ($user->role === 'ADMIN') {
            $payload['users'] = User::orderBy('id')
                ->get()
                ->map(fn (User $u) => $u->toFrontendArray())
                ->values()
                ->all();

            $payload['adminStats'] = [
                'patientsCount' => Patient::count(),
                'hospitalReferrals' => Attendance::where('destination', 'Hospital')->count(),
                'emergencyCount' => Attendance::whereIn('manchester_level', ['Emergência', 'Muito Urgente'])->count(),
                'classroomReturns' => Attendance::where('destination', 'Sala de Aula')->count(),
            ];
        }

        return $payload;
    }
}
