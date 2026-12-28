<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClinicalService extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'specialty_id',
        'item_type',
        'origin',
        'batch_number',
        'responsible',
        'quantity',
        'unit_price',
        'expiry_date',
        'status',
        'conservation_state',
        'observations',
        'discarded_at',
        'sales_count',
        'image',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'integer',
        'sales_count' => 'integer',
        'expiry_date' => 'date:Y-m-d',
        'discarded_at' => 'datetime',
    ];

    public function specialty(): BelongsTo
    {
        return $this->belongsTo(Specialty::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function isLow(): bool
    {
        return $this->quantity <= 5;
    }

    public function isExpired(): bool
    {
        return $this->expiry_date !== null && $this->expiry_date->isBefore(today());
    }

    public function isForDiscard(): bool
    {
        return $this->status === 'Descarte' || $this->isExpired();
    }

    public function toFrontendArray(): array
    {
        return [
            'id' => $this->code,
            'name' => $this->name,
            'category' => $this->specialty?->name ?? 'Primeiros Socorros',
            'itemType' => $this->item_type ?? 'Medicamento',
            'origin' => $this->origin ?? 'Compra',
            'batchNumber' => $this->batch_number ?? '',
            'resp' => $this->responsible,
            'qty' => (int) $this->quantity,
            'unitPrice' => 0, // Regra 5.3: atendimento gratuito na enfermaria UGS
            'expiry' => $this->expiry_date ? $this->expiry_date->format('Y-m-d') : '',
            'status' => $this->status ?? 'Activo',
            'isExpired' => $this->isExpired(),
            'isForDiscard' => $this->isForDiscard(),
            'conservationState' => $this->conservation_state ?? 'Bom',
            'observations' => $this->observations ?? '',
            'sales' => (int) $this->sales_count,
            'image' => $this->image ?? '',
        ];
    }
}
