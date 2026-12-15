<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'clinical_service_id',
        'service_name',
        'patient_id',
        'requester',
        'quantity',
        'status',
        'manchester_level',
        'destination',
        'attended_at',
        'user_id',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'attended_at' => 'date:Y-m-d',
    ];

    public function clinicalService(): BelongsTo
    {
        return $this->belongsTo(ClinicalService::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function toFrontendArray(): array
    {
        return [
            'id' => $this->code,
            'requester' => $this->requester,
            'productId' => $this->clinicalService?->code ?? '',
            'item' => $this->service_name,
            'qty' => (int) $this->quantity,
            'status' => $this->status,
            'manchester' => $this->manchester_level,
            'destino' => $this->destination,
            'date' => $this->attended_at ? $this->attended_at->format('Y-m-d') : '',
        ];
    }
}
