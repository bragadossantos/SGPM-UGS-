<?php

namespace App\Http\Controllers;

use App\Models\ClinicalService;
use App\Models\Specialty;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClinicalServiceController extends Controller
{
    public function index(): JsonResponse
    {
        $services = ClinicalService::with('specialty')
            ->orderByDesc('id')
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
            'resp' => ['required', 'string', 'max:150'],
            'qty' => ['required', 'integer', 'min:0'],
            'unitPrice' => ['required', 'integer', 'min:0'],
            'expiry' => ['required', 'date'],
            'image' => ['nullable', 'string'],
        ], [
            'code.unique' => 'Já existe um registo com este código clínico.',
        ]);

        $specialty = Specialty::firstOrCreate(['name' => trim($data['category'])]);

        $service = ClinicalService::create([
            'code' => trim($data['code']),
            'name' => trim($data['name']),
            'specialty_id' => $specialty->id,
            'responsible' => trim($data['resp']),
            'quantity' => $data['qty'],
            'unit_price' => $data['unitPrice'],
            'expiry_date' => $data['expiry'],
            'sales_count' => 0,
            'image' => $data['image'] ?? null,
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
            'resp' => ['required', 'string', 'max:150'],
            'qty' => ['required', 'integer', 'min:0'],
            'unitPrice' => ['required', 'integer', 'min:0'],
            'expiry' => ['required', 'date'],
            'image' => ['sometimes', 'nullable', 'string'],
        ]);

        $specialty = Specialty::firstOrCreate(['name' => trim($data['category'])]);

        $service->fill([
            'name' => trim($data['name']),
            'specialty_id' => $specialty->id,
            'responsible' => trim($data['resp']),
            'quantity' => $data['qty'],
            'unit_price' => $data['unitPrice'],
            'expiry_date' => $data['expiry'],
        ]);

        if (array_key_exists('image', $data)) {
            $service->image = $data['image'];
        }

        $service->save();
        $service->load('specialty');

        return response()->json([
            'ok' => true,
            'service' => $service->toFrontendArray(),
        ]);
    }

    public function adjustQuantity(Request $request, string $code): JsonResponse
    {
        $service = ClinicalService::with('specialty')->where('code', $code)->firstOrFail();

        $data = $request->validate([
            'delta' => ['required', 'integer', 'between:-1000,1000'],
        ]);

        $service->quantity = max(0, $service->quantity + $data['delta']);
        $service->save();

        return response()->json([
            'ok' => true,
            'service' => $service->toFrontendArray(),
        ]);
    }

    public function destroy(string $code): JsonResponse
    {
        $service = ClinicalService::where('code', $code)->firstOrFail();
        $service->delete();

        return response()->json(['ok' => true]);
    }
}
