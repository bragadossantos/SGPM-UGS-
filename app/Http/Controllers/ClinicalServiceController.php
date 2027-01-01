<?php

namespace App\Http\Controllers;

use App\Models\ClinicalService;
use App\Models\Specialty;
use App\Rules\ImagemBase64;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClinicalServiceController extends Controller
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    public function index(): JsonResponse
    {
        $services = ClinicalService::with('specialty')
            ->orderBy('expiry_date', 'asc')
            ->get()
            ->map(fn (ClinicalService $s) => $s->toFrontendArray());

        return response()->json(['services' => $services]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:clinical_services,code'],
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:120'],
            'itemType' => ['sometimes', 'in:Medicamento,Material,Procedimento'],
            'origin' => ['sometimes', 'in:Compra,Doação'],
            'batchNumber' => ['nullable', 'string', 'max:60'],
            'resp' => ['required', 'string', 'max:150'],
            'qty' => ['required', 'integer', 'min:0'],
            'unitPrice' => ['sometimes', 'integer', 'min:0'],
            'expiry' => ['required', 'date'],
            'conservationState' => ['sometimes', 'nullable', 'in:Bom,Razoável,Avariado'],
            'observations' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', new ImagemBase64],
        ], [
            'code.unique' => 'Já existe um registo com este código.',
        ]);

        $specialty = Specialty::firstOrCreate(['name' => trim($data['category'])]);

        $service = ClinicalService::create([
            'code' => trim($data['code']),
            'name' => trim($data['name']),
            'specialty_id' => $specialty->id,
            'item_type' => $data['itemType'] ?? 'Medicamento',
            'origin' => $data['origin'] ?? 'Compra',
            'batch_number' => $data['batchNumber'] ?? null,
            'responsible' => trim($data['resp']),
            'quantity' => $data['qty'],
            'unit_price' => 0, // Regra 5.3: atendimento gratuito
            'expiry_date' => $data['expiry'],
            'status' => 'Activo',
            'conservation_state' => $data['conservationState'] ?? 'Bom',
            'observations' => $data['observations'] ?? null,
            'sales_count' => 0,
            'image' => $data['image'] ?? null,
        ]);

        $this->audit->log($request->user(), 'inventory.created', 'ClinicalService', $service->code, [
            'item_type' => $service->item_type,
            'origin' => $service->origin,
            'qty' => $service->quantity,
        ]);

        $service->load('specialty');

        return response()->json([
            'ok' => true,
            'service' => $service->toFrontendArray(),
        ], 201);
    }

    public function update(Request $request, string $code): JsonResponse
    {
        $service = ClinicalService::where('code', $code)->firstOrFail();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:120'],
            'itemType' => ['sometimes', 'in:Medicamento,Material,Procedimento'],
            'origin' => ['sometimes', 'in:Compra,Doação'],
            'batchNumber' => ['nullable', 'string', 'max:60'],
            'resp' => ['required', 'string', 'max:150'],
            'qty' => ['required', 'integer', 'min:0'],
            'unitPrice' => ['sometimes', 'integer', 'min:0'],
            'expiry' => ['required', 'date'],
            'status' => ['sometimes', 'in:Activo,Descarte'],
            'conservationState' => ['sometimes', 'nullable', 'in:Bom,Razoável,Avariado'],
            'observations' => ['nullable', 'string', 'max:1000'],
            'image' => ['sometimes', 'nullable', new ImagemBase64],
        ]);

        $specialty = Specialty::firstOrCreate(['name' => trim($data['category'])]);

        $service->fill([
            'name' => trim($data['name']),
            'specialty_id' => $specialty->id,
            'item_type' => $data['itemType'] ?? $service->item_type,
            'origin' => $data['origin'] ?? $service->origin,
            'batch_number' => $data['batchNumber'] ?? $service->batch_number,
            'responsible' => trim($data['resp']),
            'quantity' => $data['qty'],
            'unit_price' => 0,
            'expiry_date' => $data['expiry'],
            'status' => $data['status'] ?? $service->status,
            'conservation_state' => $data['conservationState'] ?? $service->conservation_state,
            'observations' => $data['observations'] ?? $service->observations,
        ]);

        if (array_key_exists('image', $data)) {
            $service->image = $data['image'];
        }

        $service->save();
        $this->audit->log($request->user(), 'inventory.updated', 'ClinicalService', $service->code);
        $service->load('specialty');

        return response()->json([
            'ok' => true,
            'service' => $service->toFrontendArray(),
        ]);
    }

    public function adjustQuantity(Request $request, string $code): JsonResponse
    {
        $service = ClinicalService::with('specialty')->where('code', $code)->firstOrFail();

        if ($service->isForDiscard()) {
            return response()->json([
                'message' => "Lote {$service->code} ({$service->name}) está em descarte ou expirado e não pode ter o stock ajustado.",
                'errors' => [
                    'delta' => ["Lote em descarte ou expirado não pode ter o stock ajustado."],
                ],
            ], 422);
        }

        $data = $request->validate([
            'delta' => ['required', 'integer', 'between:-1000,1000'],
        ]);

        $service->quantity = max(0, $service->quantity + $data['delta']);
        $service->save();

        $this->audit->log($request->user(), 'inventory.adjusted', 'ClinicalService', $service->code, [
            'delta' => $data['delta'],
            'new_qty' => $service->quantity,
        ]);

        return response()->json([
            'ok' => true,
            'service' => $service->toFrontendArray(),
        ]);
    }

    /**
     * RF11 / Sec. 3.8: Separar medicamento expirado ou próximo da validade para descarte em local próprio.
     */
    public function discard(Request $request, string $code): JsonResponse
    {
        $service = ClinicalService::with('specialty')->where('code', $code)->firstOrFail();

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $service->status = 'Descarte';
        $service->discarded_at = now();
        $service->observations = trim(($service->observations ? $service->observations . ' | ' : '') . 'Separado para descarte próprio' . (! empty($data['reason']) ? ': ' . $data['reason'] : ''));
        $service->save();

        $this->audit->log($request->user(), 'inventory.discarded', 'ClinicalService', $service->code, [
            'reason' => $data['reason'] ?? 'Validade expirada ou curta',
        ]);

        return response()->json([
            'ok' => true,
            'service' => $service->toFrontendArray(),
        ]);
    }

    public function destroy(Request $request, string $code): JsonResponse
    {
        $service = ClinicalService::where('code', $code)->firstOrFail();
        $serviceCode = $service->code;
        $service->delete();

        $this->audit->log($request->user(), 'inventory.deleted', 'ClinicalService', $serviceCode);

        return response()->json(['ok' => true]);
    }
}
