<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Patient extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'academic_id',
        'category',
        'sex',
        'phone',
        'antecedents',
        'allergies',
        'guardian_name',
        'guardian_phone',
        'notes',
    ];

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function communications(): HasMany
    {
        return $this->hasMany(Communication::class);
    }

    public static function generateNextCode(): string
    {
        return DB::transaction(function () {
            $latest = static::query()
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first(['id', 'code']);

            $lastNumber = $latest ? (int) preg_replace('/\D+/', '', (string) $latest->code) : 0;
            $next = max($lastNumber, $latest?->id ?? 0) + 1;

            return 'PAC-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
        });
    }

    public function hasAllergies(): bool
    {
        $val = mb_strtolower(trim((string) $this->allergies));

        return $val !== '' && ! in_array($val, ['nenhuma', 'nenhuma conhecida', 'sem alergias', 'não', 'nao', 'n/a', '-'], true);
    }

    public function toFrontendArray(): array
    {
        $last = $this->relationLoaded('attendances')
            ? $this->attendances->sortByDesc('id')->first()
            : $this->attendances()->latest('id')->first();

        $total = $this->relationLoaded('attendances')
            ? $this->attendances->count()
            : $this->attendances()->count();

        return [
            'id' => $this->code,
            'name' => $this->name,
            'academicId' => $this->academic_id ?? '',
            'category' => $this->category,
            'sex' => $this->sex,
            'phone' => $this->phone ?? '',
            'antecedents' => $this->antecedents ?? '',
            'allergies' => $this->allergies ?? '',
            'hasAllergies' => $this->hasAllergies(),
            'guardianName' => $this->guardian_name ?? '',
            'guardianPhone' => $this->guardian_phone ?? '',
            'notes' => $this->notes ?? '',
            'attendancesCount' => $total,
            'lastAttendance' => $last ? [
                'code' => $last->code,
                'date' => $last->attended_at?->format('Y-m-d'),
                'complaint' => $last->chief_complaint ?: $last->service_name,
                'destination' => $last->destination,
            ] : null,
        ];
    }
}
