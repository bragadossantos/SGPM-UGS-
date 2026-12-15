<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendanceService)
    {
    }

    public function index(): JsonResponse
    {
        $orders = Attendance::with('clinicalService')
            ->orderByDesc('attended_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Attendance $a) => $a->toFrontendArray());

        return response()->json(['orders' => $orders]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'productId' => ['required', 'string'],
            'qty' => ['required', 'integer', 'min:1'],
            'requester' => ['required', 'string', 'min:2', 'max:180'],
            'status' => ['sometimes', 'string', 'max:40'],
            'manchester_level' => ['sometimes', 'nullable', 'string', 'max:40'],
            'destination' => ['sometimes', 'nullable', 'string', 'max:60'],
        ]);

        $result = $this->attendanceService->dispense(
            $data['productId'],
            (int) $data['qty'],
            $data['requester'],
            $request->user(),
            [
                'status' => $data['status'] ?? 'Concluído',
                'manchester_level' => $data['manchester_level'] ?? null,
                'destination' => $data['destination'] ?? 'Sala de Aula',
            ]
        );

        return response()->json([
            'ok' => true,
            'order' => $result['attendance']->toFrontendArray(),
            'product' => $result['service']->toFrontendArray(),
        ], 201);
    }
}
