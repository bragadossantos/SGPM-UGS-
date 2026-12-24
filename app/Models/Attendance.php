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
        'chief_complaint',
        'temperature',
        'bp_systolic',
        'bp_diastolic',
        'heart_rate',
        'spo2',
        'vitals_abnormal',
        'vitals_alerts',
        'quantity',
        'status',
        'manchester_level',
        'glasgow_score',
        'glasgow_class',
        'nursing_diary',
        'allergy_checked',
        'vital_emergency_override',
        'is_recurrent',
        'recurrence_count',
        'follows_guidance',
        'shows_resistance',
        'missed_followup',
        'destination',
        'attended_at',
        'user_id',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'temperature' => 'float',
        'bp_systolic' => 'integer',
        'bp_diastolic' => 'integer',
        'heart_rate' => 'integer',
        'spo2' => 'integer',
        'vitals_abnormal' => 'boolean',
        'vitals_alerts' => 'array',
        'glasgow_score' => 'integer',
        'allergy_checked' => 'boolean',
        'vital_emergency_override' => 'boolean',
        'is_recurrent' => 'boolean',
        'recurrence_count' => 'integer',
        'follows_guidance' => 'boolean',
        'shows_resistance' => 'boolean',
        'missed_followup' => 'boolean',
        'attended_at' => 'date:Y-m-d',
    ];

    public function clinicalService(): BelongsTo
    {
        return $this->belongsTo(ClinicalService::class)->withTrashed();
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
            'patientCode' => $this->patient?->code ?? '',
            'patientCategory' => $this->patient?->category ?? '',
            'patientSex' => $this->patient?->sex ?? '',
            'requester' => $this->requester,
            'chiefComplaint' => $this->chief_complaint ?? '',
            'productId' => $this->clinicalService?->code ?? '',
            'item' => $this->service_name,
            'qty' => (int) $this->quantity,
            'status' => $this->status,
            'manchester' => $this->manchester_level ?? 'Não Urgente',
            'glasgowScore' => $this->glasgow_score,
            'glasgowClass' => $this->glasgow_class,
            'vitals' => [
                'temperature' => $this->temperature,
                'bpSystolic' => $this->bp_systolic,
                'bpDiastolic' => $this->bp_diastolic,
                'heartRate' => $this->heart_rate,
                'spo2' => $this->spo2,
                'abnormal' => (bool) $this->vitals_abnormal,
                'alerts' => $this->vitals_alerts ?? [],
            ],
            'nursingDiary' => $this->nursing_diary ?? '',
            'destino' => $this->destination ?? 'Sala de Aula',
            'isRecurrent' => (bool) $this->is_recurrent,
            'recurrenceCount' => (int) $this->recurrence_count,
            'followsGuidance' => (bool) $this->follows_guidance,
            'showsResistance' => (bool) $this->shows_resistance,
            'missedFollowup' => (bool) $this->missed_followup,
            'attendedBy' => $this->user?->name ?? 'Equipa de Enfermagem',
            'date' => $this->attended_at ? $this->attended_at->format('Y-m-d') : '',
        ];
    }
}
