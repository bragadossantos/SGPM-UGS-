<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClinicalService extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'specialty_id',
        'responsible',
        'quantity',
        'unit_price',
        'expiry_date',
        'sales_count',
        'image',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'integer',
        'sales_count' => 'integer',
        'expiry_date' => 'date:Y-m-d',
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

    public function toFrontendArray(): array
    {
        return [
            'id' => $this->code,
            'name' => $this->name,
            'category' => $this->specialty?->name ?? 'Clínica Geral',
            'resp' => $this->responsible,
            'qty' => (int) $this->quantity,
            'unitPrice' => (int) $this->unit_price,
            'expiry' => $this->expiry_date ? $this->expiry_date->format('Y-m-d') : '',
            'sales' => (int) $this->sales_count,
            'image' => $this->image ?? '',
        ];
    }
}
