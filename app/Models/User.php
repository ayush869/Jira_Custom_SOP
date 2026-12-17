<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null;
    }

    public static function recoveryCodes(): array
    {
        return Collection::times(8, fn () => Str::lower(Str::random(5).'-'.Str::random(5)))->all();
    }

    public function useRecoveryCode(string $code): bool
    {
        $codes = $this->two_factor_recovery_codes ?? [];
        $match = collect($codes)->first(fn ($c) => hash_equals($c, strtolower(trim($code))));
        if (! $match) {
            return false;
        }
        $this->forceFill(['two_factor_recovery_codes' => array_values(array_diff($codes, [$match]))])->save();

        return true;
    }

    public function teams()
    {
        return $this->belongsToMany(Team::class)->withPivot('role')->withTimestamps();
    }

    public function savedFilters()
    {
        return $this->hasMany(SavedFilter::class);
    }

    public function loginEvents()
    {
        return $this->hasMany(LoginEvent::class);
    }

    public function projectIds(): Collection
    {
        return Project::whereIn('team_id', $this->teams()->pluck('teams.id'))->pluck('id');
    }

    public function teammates()
    {
        return User::whereHas('teams', fn ($q) => $q->whereIn('teams.id', $this->teams()->pluck('teams.id')))
            ->orderBy('name')->get(['id', 'name', 'email']);
    }
}
