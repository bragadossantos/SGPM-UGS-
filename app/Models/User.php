<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'code',
        'name',
        'email',
        'password',
        'role',
        'turno',
        'phone',
        'job_title',
        'license',
        'department',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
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

            return 'USR-' . str_pad((string) $next, 2, '0', STR_PAD_LEFT);
        });
    }

    public function toFrontendArray(): array
    {
        return [
            'id' => $this->code,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'turno' => $this->turno ?: 'Turno Regular',
            'avatar' => $this->avatar ?? '',
        ];
    }

    public function toProfileArray(): array
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone ?? '',
            'role' => $this->job_title ?: ($this->role === 'ADMIN' ? 'Direção Clínica' : 'Corpo Clínico / Enfermagem'),
            'license' => $this->license ?? '',
            'dept' => $this->department ?: 'Clínica Universitária • Universidade Gregório Semedo',
            'avatar' => $this->avatar ?? '',
        ];
    }
}
