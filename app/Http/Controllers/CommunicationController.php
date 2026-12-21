<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Communication;
use App\Models\Patient;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommunicationController extends Controller
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Communication::with(['patient', 'attendance', 'user'])->latest('notified_at');

        if ($request->user()->role === 'PSICOLOGIA') {
            $query->whereIn('type', ['apoio_estudante_reincidencia', 'psicologia']);
        }

        return response()->json([
            'communications' => $query->get()->map(fn (Communication $c) => $c->toFrontendArray()),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'patientCode' => ['nullable', 'string'],
            'attendanceCode' => ['nullable', 'string'],
            'type' => ['required', 'in:transferencia_encarregado,apoio_estudante_reincidencia,psicologia'],
            'recipient' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $patient = ! empty($data['patientCode']) ? Patient::where('code', $data['patientCode'])->first() : null;
        $attendance = ! empty($data['attendanceCode']) ? Attendance::where('code', $data['attendanceCode'])->first() : null;

        $comm = Communication::create([
            'patient_id' => $patient?->id,
            'attendance_id' => $attendance?->id,
            'user_id' => $request->user()->id,
            'type' => $data['type'],
            'recipient' => trim($data['recipient']),
            'message' => trim($data['message']),
            'notified_at' => now(),
        ]);

        $this->audit->log($request->user(), 'communication.created', 'Communication', (string) $comm->id, [
            'type' => $comm->type,
            'recipient' => $comm->recipient,
        ]);

        $comm->load(['patient', 'attendance', 'user']);

        return response()->json([
            'ok' => true,
            'communication' => $comm->toFrontendArray(),
        ], 201);
    }
}
