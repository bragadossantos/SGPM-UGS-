<?php

namespace App\Http\Controllers;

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
    ) {
    }

    public function bootstrap(Request $request): JsonResponse
    {
        return response()->json($this->bootstrapService->forUser($request->user()));
    }

    public function exportCsv(): StreamedResponse
    {
        return $this->reportService->exportServicesCsv();
    }
}
