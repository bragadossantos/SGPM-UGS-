<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\ClinicalService;
use App\Models\Communication;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public const RECURRENCE_THRESHOLD = 3;
    public const RECURRENCE_WINDOW_DAYS = 30;

    public function __construct(
        private readonly ClinicalTriageService $triage,
        private readonly AuditService $audit,
    ) {
    }

    /**
     * Regista um atendimento clínico gratuito de primeiros socorros:
     * - Valida FEFO e bloqueia medicamentos expirados ou em descarte (RF11, Regra 5.3)
     * - Verifica antecedentes e alergias antes de administrar fármaco (RF04, Regra 5.3)
     * - Avalia sinais vitais e Escala de Coma de Glasgow (RF05, RF06)
     * - Detecta reincidência (>= 3 atendimentos pelo mesmo motivo) e notifica Apoio ao Estudante (RF09, RF14)
     * - Regista comunicação obrigatória aos encarregados em encaminhamento hospitalar (Sec. 3.7, RF14)
     * - Regista auditoria associada ao utilizador (Sec. 6)
     */
    public function dispense(string $serviceCode, int $quantity, string $requester, ?User $actor = null, array $extra = []): array
    {
        return DB::transaction(function () use ($serviceCode, $quantity, $requester, $actor, $extra) {
            /** @var ClinicalService|null $service */
            $service = ClinicalService::with('specialty')
                ->where('code', $serviceCode)
                ->lockForUpdate()
                ->first();

            if (! $service) {
                throw ValidationException::withMessages([
                    'productId' => ['Medicamento ou material não encontrado na enfermaria.'],
                ]);
            }

            // RF11 / Regra 5.3: Medicamentos expirados ou separados para descarte NÃO podem ser administrados
            if ($service->isForDiscard()) {
                throw ValidationException::withMessages([
                    'productId' => ["Medicamento/lote {$service->code} ({$service->name}) está expirado ou separado para descarte e não pode ser administrado."],
                ]);
            }

            if ($quantity < 1) {
                throw ValidationException::withMessages([
                    'qty' => ['Indique uma quantidade válida.'],
                ]);
            }

            // RF11 (FEFO multi-lote): Para medicamentos, obtém todos os lotes activos ordenados por validade
            $requestedCode = $service->code;
            $allocations = [];
            $lotSwitched = false;

            if ($service->item_type === 'Medicamento') {
                $lots = ClinicalService::with('specialty')
                    ->where('name', $service->name)
                    ->where('status', 'Activo')
                    ->whereDate('expiry_date', '>=', today())
                    ->where('quantity', '>', 0)
                    ->orderBy('expiry_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get();

                $totalAvailable = (int) $lots->sum('quantity');
                if ($quantity > $totalAvailable) {
                    throw ValidationException::withMessages([
                        'qty' => ["Stock insuficiente: restam apenas {$totalAvailable} un. de {$service->name}."],
                    ]);
                }

                $remaining = $quantity;
                foreach ($lots as $lot) {
                    if ($remaining <= 0) {
                        break;
                    }
                    $take = min($remaining, (int) $lot->quantity);
                    $allocations[] = [
                        'service' => $lot,
                        'code' => $lot->code,
                        'qty' => $take,
                    ];
                    $remaining -= $take;
                }

                $service = $allocations[0]['service'];
                $lotSwitched = $service->code !== $requestedCode || count($allocations) > 1;
            } else {
                if ($quantity > $service->quantity) {
                    throw ValidationException::withMessages([
                        'qty' => ["Stock insuficiente: restam apenas {$service->quantity} un. de {$service->name}."],
                    ]);
                }

                $allocations[] = [
                    'service' => $service,
                    'code' => $service->code,
                    'qty' => $quantity,
                ];
            }

            $fefoLots = array_map(fn (array $a) => [
                'code' => $a['code'],
                'qty' => $a['qty'],
            ], $allocations);

            /** @var Patient|null $patient */
            $patient = null;
            if (! empty($extra['patient_code'])) {
                $patient = Patient::where('code', $extra['patient_code'])->first();
            }

            // RF04 / Regra 5.3: Verificação obrigatória de alergias antes de administrar fármaco
            $allergyChecked = (bool) ($extra['allergy_checked'] ?? false);
            $vitalOverride = (bool) ($extra['vital_emergency_override'] ?? false);
            if ($patient && $patient->hasAllergies() && $service->item_type === 'Medicamento' && ! $allergyChecked && ! $vitalOverride) {
                throw ValidationException::withMessages([
                    'allergy_checked' => ["Alerta de Alergia ({$patient->allergies}): confirme a verificação prévia de alergias ou assinale urgência vital antes de administrar o fármaco."],
                ]);
            }

            // RF05: Sinais vitais
            $vitalsEval = $this->triage->evaluateVitals([
                'temperature' => $extra['temperature'] ?? null,
                'bp_systolic' => $extra['bp_systolic'] ?? null,
                'bp_diastolic' => $extra['bp_diastolic'] ?? null,
                'heart_rate' => $extra['heart_rate'] ?? null,
                'spo2' => $extra['spo2'] ?? null,
            ]);

            // RF06: Escala de Coma de Glasgow (3–15)
            $glasgowScore = isset($extra['glasgow_score']) && $extra['glasgow_score'] !== '' ? (int) $extra['glasgow_score'] : null;
            $glasgowClass = $this->triage->classifyGlasgow($glasgowScore);

            $manchester = $extra['manchester_level'] ?? 'Pouco Urgente';
            $destination = $extra['destination'] ?? 'Sala de Aula';

            // Sec. 3.3: Glasgow <= 8 (Grave) exige encaminhamento hospitalar imediato (Emergência)
            if ($glasgowScore !== null && $glasgowScore <= 8) {
                $manchester = 'Emergência';
                $destination = 'Hospital';
            }

            // Sec. 3.7: Antes de transferência hospitalar é obrigatório contactar encarregados/familiares
            // (única excepção documentada: risco de vida com justificação obrigatória)
            $guardianContacted = (bool) ($extra['guardian_contacted'] ?? false);
            $lifeRiskException = (bool) ($extra['life_risk_exception'] ?? false);
            $guardianContactNotes = trim((string) ($extra['guardian_contact_notes'] ?? ''));

            if ($lifeRiskException && $guardianContactNotes === '') {
                throw ValidationException::withMessages([
                    'guardian_contact_notes' => ['A excepção por risco de vida exige uma justificação obrigatória.'],
                ]);
            }

            $usedLifeRiskException = $destination === 'Hospital' && ! $guardianContacted && $lifeRiskException;

            if ($destination === 'Hospital' && ! $guardianContacted && ! $usedLifeRiskException) {
                throw ValidationException::withMessages([
                    'guardian_contacted' => ['Antes de qualquer transferência hospitalar é obrigatório contactar os encarregados de educação ou familiares.'],
                ]);
            }

            // RF09: Detecção de reincidência pelo mesmo motivo (sem acentos, maiúsculas ou espaços repetidos, dentro da janela temporal)
            $chiefComplaint = trim((string) ($extra['chief_complaint'] ?? $service->name));
            $recurrenceCount = 1;
            $isRecurrent = false;
            if ($patient && $chiefComplaint !== '') {
                $normalizedComplaint = $this->normalizeComplaint($chiefComplaint);
                $windowDays = (int) config('clinic.recurrence_days', self::RECURRENCE_WINDOW_DAYS);
                $windowStart = now()->subDays($windowDays)->toDateString();

                $previousSameComplaint = Attendance::where('patient_id', $patient->id)
                    ->whereDate('attended_at', '>=', $windowStart)
                    ->pluck('chief_complaint')
                    ->filter(fn ($prev) => $this->normalizeComplaint((string) $prev) === $normalizedComplaint)
                    ->count();

                $recurrenceCount = $previousSameComplaint + 1;
                $isRecurrent = $recurrenceCount >= self::RECURRENCE_THRESHOLD;
            }

            foreach ($allocations as $allocation) {
                $lot = $allocation['service'];
                $lot->quantity -= $allocation['qty'];
                $lot->sales_count += $allocation['qty'];
                $lot->save();
            }

            $nextNumber = $this->nextAttendanceNumber();

            $attendance = Attendance::create([
                'code' => '#ATD-' . $nextNumber,
                'clinical_service_id' => $service->id,
                'service_name' => $service->name,
                'patient_id' => $patient?->id,
                'requester' => trim($patient ? $patient->name : $requester),
                'chief_complaint' => $chiefComplaint,
                'temperature' => $extra['temperature'] ?? null,
                'bp_systolic' => $extra['bp_systolic'] ?? null,
                'bp_diastolic' => $extra['bp_diastolic'] ?? null,
                'heart_rate' => $extra['heart_rate'] ?? null,
                'spo2' => $extra['spo2'] ?? null,
                'vitals_abnormal' => $vitalsEval['abnormal'],
                'vitals_alerts' => $vitalsEval['alerts'],
                'quantity' => $quantity,
                'status' => $extra['status'] ?? 'Concluído',
                'manchester_level' => $manchester,
                'glasgow_score' => $glasgowScore,
                'glasgow_class' => $glasgowClass,
                'nursing_diary' => $extra['nursing_diary'] ?? null,
                'allergy_checked' => $allergyChecked,
                'vital_emergency_override' => $vitalOverride,
                'is_recurrent' => $isRecurrent,
                'recurrence_count' => $recurrenceCount,
                'follows_guidance' => array_key_exists('follows_guidance', $extra) ? (bool) $extra['follows_guidance'] : true,
                'shows_resistance' => (bool) ($extra['shows_resistance'] ?? false),
                'missed_followup' => (bool) ($extra['missed_followup'] ?? false),
                'destination' => $destination,
                'attended_at' => now()->toDateString(),
                'user_id' => $actor?->id,
            ]);

            // RF14: Comunicação automática ao Serviço de Apoio ao Estudante / Psicologia em caso de reincidência
            if ($isRecurrent && $patient) {
                Communication::create([
                    'patient_id' => $patient->id,
                    'attendance_id' => $attendance->id,
                    'user_id' => $actor?->id,
                    'type' => 'apoio_estudante_reincidencia',
                    'recipient' => 'Serviço de Apoio ao Estudante / Psicologia UGS',
                    'message' => "Alerta de reincidência ({$recurrenceCount}º atendimento pelo motivo \"{$chiefComplaint}\") para o utente {$patient->name} ({$patient->code}).",
                    'notified_at' => now(),
                ]);
            }

            // RF14 / Sec. 3.7: Registo de comunicação aos encarregados em transferência hospitalar
            if ($destination === 'Hospital' && ($guardianContacted || $guardianContactNotes !== '')) {
                $recipient = $patient?->guardian_name ?: 'Encarregado de Educação / Familiar';
                Communication::create([
                    'patient_id' => $patient?->id,
                    'attendance_id' => $attendance->id,
                    'user_id' => $actor?->id,
                    'type' => 'transferencia_encarregado',
                    'recipient' => $recipient . ($patient?->guardian_phone ? " ({$patient->guardian_phone})" : ''),
                    'message' => $guardianContactNotes !== '' ? $guardianContactNotes : "Encarregado contactado para transferência hospitalar do utente {$attendance->requester} (Triagem: {$manchester}).",
                    'notified_at' => now(),
                ]);
            }

            $this->audit->log($actor, 'attendance.created', 'Attendance', $attendance->code, [
                'service_code' => $service->code,
                'qty' => $quantity,
                'manchester' => $manchester,
                'glasgow' => $glasgowScore,
                'destination' => $destination,
                'is_recurrent' => $isRecurrent,
                'fefo_lots' => $fefoLots,
                'lot_switched' => $lotSwitched,
            ]);

            if ($usedLifeRiskException) {
                $this->audit->log($actor, 'attendance.life_risk_exception', 'Attendance', $attendance->code, [
                    'destination' => $destination,
                    'justification' => $guardianContactNotes,
                ]);
            }

            $attendance->setRelation('clinicalService', $service);
            if ($patient) {
                $attendance->setRelation('patient', $patient);
            }
            if ($actor) {
                $attendance->setRelation('user', $actor);
            }

            return [
                'attendance' => $attendance,
                'service' => $service,
                'fefoLots' => $fefoLots,
                'lotSwitched' => $lotSwitched,
            ];
        });
    }

    private function normalizeComplaint(string $complaint): string
    {
        $normalized = mb_strtolower(Str::ascii($complaint));
        $normalized = preg_replace('/\s+/', ' ', $normalized) ?? $normalized;

        return trim($normalized);
    }

    private function nextAttendanceNumber(): int
    {
        $latest = Attendance::query()
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first(['id', 'code']);

        $lastNumber = $latest ? (int) preg_replace('/\D+/', '', (string) $latest->code) : 400;

        return max($lastNumber, 400) + 1;
    }
}
