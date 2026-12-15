<?php

namespace App\Services;

use App\Models\ClinicalService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportService
{
    public function exportServicesCsv(): StreamedResponse
    {
        $services = ClinicalService::with('specialty')->orderBy('code')->get();

        return response()->streamDownload(function () use ($services) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM para abrir correctamente acentos no Excel
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Código',
                'Serviço / Insumo',
                'Especialidade',
                'Profissional',
                'Vagas / Qtd',
                'Valor Unitário (Kz)',
                'Validade / Vigência',
            ]);

            foreach ($services as $s) {
                fputcsv($out, [
                    $s->code,
                    $s->name,
                    $s->specialty?->name ?? '',
                    $s->responsible,
                    $s->quantity,
                    $s->unit_price,
                    $s->expiry_date ? $s->expiry_date->format('Y-m-d') : '',
                ]);
            }

            fclose($out);
        }, 'ugs-clinica-relatorio.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
