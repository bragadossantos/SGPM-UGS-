<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Services\BootstrapService;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly BootstrapService $bootstrapService,
        private readonly AuditService $audit,
    ) {
    }

    public function bootstrap(Request $request): JsonResponse
    {
        return response()->json($this->bootstrapService->forUser($request->user()));
    }

    public function statistics(Request $request): JsonResponse
    {
        $period = (string) $request->query('period', 'monthly');
        if (! in_array($period, ['daily', 'weekly', 'monthly'], true)) {
            $period = 'monthly';
        }

        return response()->json($this->reportService->statistics($period));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $this->audit->log($request->user(), 'report.exported', 'Report', 'services_csv');

        return $this->reportService->exportServicesCsv();
    }

    public function exportAttendancesCsv(Request $request): StreamedResponse
    {
        $data = $request->validate([
            'period' => ['sometimes', 'string', 'in:daily,weekly,monthly'],
        ]);

        $period = $data['period'] ?? 'monthly';

        $this->audit->log($request->user(), 'report.attendances_csv_exported', 'Attendance', $period, [
            'period' => $period,
        ]);

        return $this->reportService->exportAttendancesCsv($period);
    }
}
