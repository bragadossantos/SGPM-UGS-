<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\ClinicalService;
use App\Support\CsvSanitizer;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportService
{
    /**
     * RF13: Relatórios automáticos diários, semanais e mensais.
     */
    public function statistics(string $period = 'monthly'): array
    {
        $from = match ($period) {
            'daily' => Carbon::today(),
            'weekly' => Carbon::today()->subDays(6),
            default => Carbon::today()->subDays(29),
        };

        $attendances = Attendance::with(['patient', 'user'])
            ->whereDate('attended_at', '>=', $from->toDateString())
            ->get();

        $bySex = ['F' => 0, 'M' => 0, 'N/D' => 0];
        $byCategory = ['Discente' => 0, 'Docente' => 0, 'PTA' => 0, 'Caso Extra' => 0];
        $complaints = [];

        foreach ($attendances as $att) {
            $sex = $att->patient?->sex ?? 'N/D';
            $bySex[$sex] = ($bySex[$sex] ?? 0) + 1;

            $cat = $att->patient?->category ?? 'Caso Extra';
            $byCategory[$cat] = ($byCategory[$cat] ?? 0) + 1;

            $complaint = trim((string) ($att->chief_complaint ?: $att->service_name));
            if ($complaint !== '') {
                $complaints[$complaint] = ($complaints[$complaint] ?? 0) + 1;
            }
        }

        arsort($complaints);
        $topComplaints = [];
        foreach (array_slice($complaints, 0, 5, true) as $name => $count) {
            $topComplaints[] = ['complaint' => $name, 'count' => $count];
        }

        $services = ClinicalService::all();

        return [
            'period' => $period,
            'from' => $from->toDateString(),
            'to' => Carbon::today()->toDateString(),
            'totalAttendances' => $attendances->count(),
            'bySex' => $bySex,
            'byCategory' => $byCategory,
            'topComplaints' => $topComplaints,
            'recurrentCases' => $attendances->where('is_recurrent', true)->count(),
            'hospitalReferrals' => $attendances->where('destination', 'Hospital')->count(),
            'emergencyCases' => $attendances->whereIn('manchester_level', ['Emergência', 'Muito Urgente'])->count(),
            'expiredOrDiscardMeds' => $services->filter(fn (ClinicalService $s) => $s->isForDiscard())->count(),
            'damagedMaterials' => $services->where('item_type', 'Material')->where('conservation_state', 'Avariado')->count(),
            'lowStockItems' => $services->filter(fn (ClinicalService $s) => $s->isLow() && ! $s->isForDiscard())->count(),
        ];
    }

    /**
     * Exportação CSV sem facturação (Regra 5.3: atendimento gratuito).
     */
    public function exportServicesCsv(): StreamedResponse
    {
        $services = ClinicalService::with('specialty')->orderBy('expiry_date', 'asc')->get();

        return response()->streamDownload(function () use ($services) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Código',
                'Medicamento / Material',
                'Tipo',
                'Categoria',
                'Origem',
                'Lote',
                'Responsável',
                'Stock (Qtd)',
                'Estado',
                'Conservação',
                'Validade',
            ]);

            foreach ($services as $s) {
                fputcsv($out, [
                    CsvSanitizer::sanitize($s->code),
                    CsvSanitizer::sanitize($s->name),
                    CsvSanitizer::sanitize($s->item_type),
                    CsvSanitizer::sanitize($s->specialty?->name ?? ''),
                    CsvSanitizer::sanitize($s->origin),
                    CsvSanitizer::sanitize($s->batch_number),
                    CsvSanitizer::sanitize($s->responsible),
                    $s->quantity,
                    CsvSanitizer::sanitize($s->isForDiscard() ? 'Descarte / Expirado' : $s->status),
                    CsvSanitizer::sanitize($s->conservation_state ?? 'Bom'),
                    CsvSanitizer::sanitize($s->expiry_date?->format('Y-m-d') ?? ''),
                ]);
            }

            fclose($out);
        }, 'ugs-enfermaria-relatorio.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * RF13 / BE-P4: Exportação CSV de atendimentos por período (sem nome completo do utente).
     */
    public function exportAttendancesCsv(string $period = 'monthly'): StreamedResponse
    {
        $from = match ($period) {
            'daily' => Carbon::today(),
            'weekly' => Carbon::today()->subDays(6),
            default => Carbon::today()->subDays(29),
        };

        $attendances = Attendance::with(['patient', 'clinicalService'])
            ->whereDate('attended_at', '>=', $from->toDateString())
            ->orderByDesc('attended_at')
            ->orderByDesc('id')
            ->get();

        return response()->streamDownload(function () use ($attendances) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Código',
                'Data',
                'Utente (Código)',
                'Motivo',
                'Triagem Manchester',
                'Glasgow',
                'Destino',
                'Medicamento',
            ]);

            foreach ($attendances as $att) {
                fputcsv($out, [
                    CsvSanitizer::sanitize($att->code),
                    CsvSanitizer::sanitize($att->attended_at?->format('Y-m-d') ?? ''),
                    CsvSanitizer::sanitize($att->patient?->code ?? 'Caso Extra'),
                    CsvSanitizer::sanitize($att->chief_complaint ?? ''),
                    CsvSanitizer::sanitize($att->manchester_level ?? ''),
                    $att->glasgow_score !== null ? (string) $att->glasgow_score : '',
                    CsvSanitizer::sanitize($att->destination ?? ''),
                    CsvSanitizer::sanitize($att->service_name ?? ''),
                ]);
            }

            fclose($out);
        }, "ugs-atendimentos-{$period}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
