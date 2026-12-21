<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Communication extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'attendance_id',
        'user_id',
        'type',
        'recipient',
        'message',
        'notified_at',
    ];

    protected $casts = [
        'notified_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function toFrontendArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'recipient' => $this->recipient,
            'message' => $this->message,
            'patientName' => $this->patient?->name,
            'patientCode' => $this->patient?->code,
            'attendanceCode' => $this->attendance?->code,
            'notifiedBy' => $this->user?->name,
            'notifiedAt' => $this->notified_at?->format('Y-m-d H:i'),
        ];
    }
}
