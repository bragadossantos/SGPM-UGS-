<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\ClinicalService;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    /**
     * Regista um atendimento clínico e actualiza a disponibilidade atomicamente.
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
                    'productId' => ['Serviço ou insumo clínico não encontrado.'],
                ]);
            }

            if ($quantity < 1) {
                throw ValidationException::withMessages([
                    'qty' => ['Indique uma quantidade válida.'],
                ]);
            }

            if ($quantity > $service->quantity) {
                throw ValidationException::withMessages([
                    'qty' => ["Disponibilidade insuficiente: restam apenas {$service->quantity} vaga(s)/un. de {$service->name}."],
                ]);
            }

            $service->quantity -= $quantity;
            $service->sales_count += $quantity;
            $service->save();

            $nextNumber = $this->nextAttendanceNumber();

            $attendance = Attendance::create([
                'code' => '#ATD-' . $nextNumber,
                'clinical_service_id' => $service->id,
                'service_name' => $service->name,
                'requester' => trim($requester),
                'quantity' => $quantity,
                'status' => $extra['status'] ?? 'Concluído',
                'manchester_level' => $extra['manchester_level'] ?? null,
                'destination' => $extra['destination'] ?? 'Sala de Aula',
                'attended_at' => now()->toDateString(),
                'user_id' => $actor?->id,
            ]);

            $attendance->setRelation('clinicalService', $service);

            return [
                'attendance' => $attendance,
                'service' => $service,
            ];
        });
    }

    private function nextAttendanceNumber(): int
    {
        $max = 400;
        foreach (Attendance::pluck('code') as $code) {
            $num = (int) preg_replace('/\D+/', '', (string) $code);
            if ($num > $max) {
                $max = $num;
            }
        }

        return $max + 1;
    }
}
