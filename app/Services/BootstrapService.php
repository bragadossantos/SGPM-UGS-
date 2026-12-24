<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\ClinicalService;
use App\Models\Communication;
use App\Models\Patient;
use App\Models\Specialty;
use App\Models\User;

class BootstrapService
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly ClinicalTriageService $triage,
    ) {
    }

    public function forUser(?User $user, string $page = 'default'): array
    {
        if (! $user) {
            return ['user' => null];
        }

        // Sec. 6: Perfil PSICOLOGIA tem acesso isolado apenas às notificações de reincidência / apoio ao estudante
        if ($user->role === 'PSICOLOGIA') {
            $notifications = Communication::with(['patient', 'attendance', 'user'])
                ->whereIn('type', ['apoio_estudante_reincidencia', 'psicologia'])
                ->latest('notified_at')
                ->get()
                ->map(fn (Communication $c) => $c->toFrontendArray())
                ->values()
                ->all();

            return [
                'user' => $user->toFrontendArray(),
                'profile' => $user->toProfileArray(),
                'notifications' => $notifications,
            ];
        }

        $payload = [
            'user' => $user->toFrontendArray(),
            'profile' => $user->toProfileArray(),
        ];

        $isDefault = $page === 'default';
        $needsProducts = $isDefault || in_array($page, ['dashboard', 'services', 'specialties', 'attendances', 'reports', 'admin', 'profile'], true);
        $needsCategories = $isDefault || in_array($page, ['dashboard', 'services', 'specialties', 'attendances', 'reports', 'admin'], true);
        $needsOrders = $isDefault || in_array($page, ['dashboard', 'attendances', 'admin'], true);
        $needsPatients = $isDefault || $page === 'attendances';
        $needsCommunications = $isDefault;
        $needsStatistics = $isDefault || $page === 'reports';
        $needsAdmin = $user->role === 'ADMIN' && ($isDefault || $page === 'admin');

        // RF11 (FEFO): Ordenar medicamentos por validade mais próxima
        if ($needsProducts) {
            $payload['products'] = ClinicalService::with('specialty')
                ->orderBy('expiry_date', 'asc')
                ->get()
                ->map(fn (ClinicalService $service) => $service->toFrontendArray())
                ->values()
                ->all();
        }

        if ($needsCategories) {
            $payload['categories'] = Specialty::orderBy('id')->pluck('name')->all();
        }

        // Regra 5.3: Ordenação por data descendente, prioridade Manchester ascendente e id descendente
        if ($needsOrders) {
            $payload['orders'] = Attendance::with(['clinicalService', 'patient', 'user'])
                ->orderByDesc('attended_at')
                ->orderByDesc('id')
                ->get()
                ->sort(function (Attendance $a, Attendance $b): int {
                    $dateCmp = strcmp(
                        (string) $b->attended_at?->format('Y-m-d'),
                        (string) $a->attended_at?->format('Y-m-d')
                    );
                    if ($dateCmp !== 0) {
                        return $dateCmp;
                    }

                    $priorityCmp = $this->triage->priorityRank($a->manchester_level)
                        <=> $this->triage->priorityRank($b->manchester_level);
                    if ($priorityCmp !== 0) {
                        return $priorityCmp;
                    }

                    return $b->id <=> $a->id;
                })
                ->map(fn (Attendance $attendance) => $attendance->toFrontendArray())
                ->values()
                ->all();
        }

        if ($needsPatients) {
            $payload['patients'] = Patient::with('attendances')
                ->orderBy('name')
                ->get()
                ->map(fn (Patient $p) => $p->toFrontendArray())
                ->values()
                ->all();
        }

        if ($needsCommunications) {
            $payload['communications'] = Communication::with(['patient', 'attendance', 'user'])
                ->latest('notified_at')
                ->limit(25)
                ->get()
                ->map(fn (Communication $c) => $c->toFrontendArray())
                ->values()
                ->all();
        }

        if ($needsStatistics) {
            $payload['statistics'] = [
                'daily' => $this->reports->statistics('daily'),
                'weekly' => $this->reports->statistics('weekly'),
                'monthly' => $this->reports->statistics('monthly'),
            ];
        }

        if ($needsAdmin) {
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
                'recurrentCount' => Attendance::where('is_recurrent', true)->count(),
                'discardCount' => ClinicalService::where('status', 'Descarte')->orWhereDate('expiry_date', '<', today())->count(),
            ];

            $payload['auditLogs'] = AuditLog::with('user')
                ->latest()
                ->limit(30)
                ->get()
                ->map(fn (AuditLog $log) => [
                    'id' => $log->id,
                    'user' => $log->user?->name ?? 'Sistema',
                    'action' => $log->action,
                    'entity' => $log->entity_type,
                    'code' => $log->entity_code,
                    'at' => $log->created_at?->format('Y-m-d H:i'),
                ])
                ->values()
                ->all();
        }

        return $payload;
    }
}
