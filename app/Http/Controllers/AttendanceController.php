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

    /**
     * RF15: Consultar atendimentos, com pesquisa por nome do utente (sem factura ou comprovativo).
     */
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $query = Attendance::with(['clinicalService', 'patient', 'user'])
            ->orderByDesc('attended_at')
            ->orderByDesc('id');

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('requester', 'like', "%{$q}%")
                    ->orWhere('chief_complaint', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%")
                    ->orWhereHas('patient', fn ($p) => $p->where('name', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%"));
            });
        }

        $orders = $query->get()->map(fn (Attendance $a) => $a->toFrontendArray());

        return response()->json(['orders' => $orders]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'productId' => ['required', 'string'],
            'qty' => ['required', 'integer', 'min:1'],
            'requester' => ['required', 'string', 'min:2', 'max:180'],
            'patientCode' => ['nullable', 'string', 'max:32'],
            'chiefComplaint' => ['nullable', 'string', 'max:200'],
            'status' => ['sometimes', 'string', 'max:40'],
            'manchester_level' => ['sometimes', 'nullable', 'in:Emergência,Muito Urgente,Urgente,Pouco Urgente,Não Urgente'],
            'glasgow_score' => ['sometimes', 'nullable', 'integer', 'min:3', 'max:15'],
            'temperature' => ['sometimes', 'nullable', 'numeric', 'between:30,45'],
            'bp_systolic' => ['sometimes', 'nullable', 'integer', 'between:40,260'],
            'bp_diastolic' => ['sometimes', 'nullable', 'integer', 'between:20,180'],
            'heart_rate' => ['sometimes', 'nullable', 'integer', 'between:20,240'],
            'spo2' => ['sometimes', 'nullable', 'integer', 'between:50,100'],
            'nursing_diary' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'destination' => ['sometimes', 'nullable', 'in:Sala de Aula,Domicílio,Observação,Hospital'],
            'allergy_checked' => ['sometimes', 'boolean'],
            'vital_emergency_override' => ['sometimes', 'boolean'],
            'follows_guidance' => ['sometimes', 'boolean'],
            'shows_resistance' => ['sometimes', 'boolean'],
            'missed_followup' => ['sometimes', 'boolean'],
            'guardian_contacted' => ['sometimes', 'boolean'],
            'life_risk_exception' => ['sometimes', 'boolean'],
            'guardian_contact_notes' => ['sometimes', 'nullable', 'string', 'max:500', 'required_if:life_risk_exception,true'],
        ]);

        $result = $this->attendanceService->dispense(
            $data['productId'],
            (int) $data['qty'],
            $data['requester'],
            $request->user(),
            [
                'patient_code' => $data['patientCode'] ?? null,
                'chief_complaint' => $data['chiefComplaint'] ?? null,
                'status' => $data['status'] ?? 'Concluído',
                'manchester_level' => $data['manchester_level'] ?? 'Pouco Urgente',
                'glasgow_score' => $data['glasgow_score'] ?? null,
                'temperature' => $data['temperature'] ?? null,
                'bp_systolic' => $data['bp_systolic'] ?? null,
                'bp_diastolic' => $data['bp_diastolic'] ?? null,
                'heart_rate' => $data['heart_rate'] ?? null,
                'spo2' => $data['spo2'] ?? null,
                'nursing_diary' => $data['nursing_diary'] ?? null,
                'destination' => $data['destination'] ?? 'Sala de Aula',
                'allergy_checked' => $data['allergy_checked'] ?? false,
                'vital_emergency_override' => $data['vital_emergency_override'] ?? false,
                'follows_guidance' => $data['follows_guidance'] ?? true,
                'shows_resistance' => $data['shows_resistance'] ?? false,
                'missed_followup' => $data['missed_followup'] ?? false,
                'guardian_contacted' => $data['guardian_contacted'] ?? false,
                'life_risk_exception' => $data['life_risk_exception'] ?? false,
                'guardian_contact_notes' => $data['guardian_contact_notes'] ?? null,
            ]
        );

        return response()->json([
            'ok' => true,
            'order' => $result['attendance']->toFrontendArray(),
            'product' => $result['service']->toFrontendArray(),
            'fefoLots' => $result['fefoLots'],
            'lotSwitched' => $result['lotSwitched'],
        ], 201);
    }
}
