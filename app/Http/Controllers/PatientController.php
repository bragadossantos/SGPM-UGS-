<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatientController extends Controller
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    /**
     * RF01, RF09, RF15: Listar e pesquisar utentes pelo nome, categoria ou número académico.
     */
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));

        $query = Patient::with(['attendances' => fn ($rel) => $rel->with('user')->latest('id')]);

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%")
                    ->orWhere('academic_id', 'like', "%{$q}%");
            });
        }

        if ($category !== '' && $category !== 'all') {
            $query->where('category', $category);
        }

        $patients = $query->orderBy('name')->get()->map(fn (Patient $p) => $p->toFrontendArray());

        return response()->json(['patients' => $patients]);
    }

    /**
     * RF01, RF02, RF04: Registar novo utente (Discente, Docente, PTA, Caso Extra).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'academicId' => ['nullable', 'string', 'max:64'],
            'category' => ['required', 'in:Discente,Docente,PTA,Caso Extra'],
            'sex' => ['required', 'in:F,M'],
            'phone' => ['nullable', 'string', 'max:40'],
            'antecedents' => ['nullable', 'string', 'max:1000'],
            'allergies' => ['nullable', 'string', 'max:1000'],
            'guardianName' => ['nullable', 'string', 'max:150'],
            'guardianPhone' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $patient = DB::transaction(fn () => Patient::create([
            'code' => Patient::generateNextCode(),
            'name' => trim($data['name']),
            'academic_id' => $data['category'] === 'Caso Extra' ? null : ($data['academicId'] ?? null),
            'category' => $data['category'],
            'sex' => $data['sex'],
            'phone' => $data['phone'] ?? null,
            'antecedents' => $data['antecedents'] ?? null,
            'allergies' => $data['allergies'] ?? null,
            'guardian_name' => $data['guardianName'] ?? null,
            'guardian_phone' => $data['guardianPhone'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]));

        $this->audit->log($request->user(), 'patient.created', 'Patient', $patient->code, [
            'category' => $patient->category,
            'sex' => $patient->sex,
        ]);

        return response()->json([
            'ok' => true,
            'patient' => $patient->toFrontendArray(),
        ], 201);
    }

    public function update(Request $request, string $code): JsonResponse
    {
        $patient = Patient::where('code', $code)->firstOrFail();

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'academicId' => ['nullable', 'string', 'max:64'],
            'category' => ['required', 'in:Discente,Docente,PTA,Caso Extra'],
            'sex' => ['required', 'in:F,M'],
            'phone' => ['nullable', 'string', 'max:40'],
            'antecedents' => ['nullable', 'string', 'max:1000'],
            'allergies' => ['nullable', 'string', 'max:1000'],
            'guardianName' => ['nullable', 'string', 'max:150'],
            'guardianPhone' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $patient->update([
            'name' => trim($data['name']),
            'academic_id' => $data['category'] === 'Caso Extra' ? null : ($data['academicId'] ?? null),
            'category' => $data['category'],
            'sex' => $data['sex'],
            'phone' => $data['phone'] ?? null,
            'antecedents' => $data['antecedents'] ?? null,
            'allergies' => $data['allergies'] ?? null,
            'guardian_name' => $data['guardianName'] ?? null,
            'guardian_phone' => $data['guardianPhone'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        $this->audit->log($request->user(), 'patient.updated', 'Patient', $patient->code);

        return response()->json([
            'ok' => true,
            'patient' => $patient->toFrontendArray(),
        ]);
    }

    /**
     * RF09, RF15: Consultar histórico do utente (quem atendeu, em que dia, motivo e reincidências — sem factura).
     */
    public function history(string $code): JsonResponse
    {
        $patient = Patient::where('code', $code)->firstOrFail();
        $attendances = $patient->attendances()
            ->with(['user', 'clinicalService'])
            ->orderByDesc('attended_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($a) => $a->toFrontendArray());

        return response()->json([
            'patient' => $patient->toFrontendArray(),
            'attendances' => $attendances,
        ]);
    }
}
