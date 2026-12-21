<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::created(function (User $user): void {
            $user->ensureMedicalRecordNumber();
        });
    }

    public function ensureMedicalRecordNumber(): void
    {
        if ($this->role !== 'pasien' || filled($this->no_rm)) {
            return;
        }

        $this->getConnection()->transaction(function (): void {
            $patient = static::query()->lockForUpdate()->findOrFail($this->getKey());

            if (blank($patient->no_rm)) {
                $base = $patient->created_at->format('Ym').'-'.str_pad((string) $patient->id, 3, '0', STR_PAD_LEFT);
                $number = $base;
                $suffix = 1;

                while (static::query()->where('no_rm', $number)->exists()) {
                    $number = $base.'-'.$suffix++;
                }

                $patient->forceFill(['no_rm' => $number])->saveQuietly();
            }

            $this->no_rm = $patient->no_rm;
        });
    }

    /**
     * @var list<string> $fillable
     */
    protected $fillable = [
        'nama',
        'alamat',
        'no_ktp',
        'no_hp',
        'no_rm',
        'role',
        'id_poli',
        'email',
        'password'
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function poli()
    {
        return $this->belongsTo(Poli::class, 'id_poli');
    }

    public function jadwalPeriksas()
    {
        return $this->hasMany(JadwalPeriksa::class, 'id_dokter');
    }
}
