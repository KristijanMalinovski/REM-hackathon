<?php
namespace App\Models;
use App\Models\Concerns\Audited;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    use Audited, Notifiable;
    protected $fillable = ['name', 'email', 'password', 'is_visible']; // is_admin is deliberately not fillable
    protected $hidden = ['password', 'remember_token'];
    protected function casts(): array { return ['password' => 'hashed', 'is_admin' => 'boolean', 'is_visible' => 'boolean']; }
    public function canAccessPanel(Panel $panel): bool { return $this->is_admin; } // /admin: REM staff only
    public function plan() { return $this->hasOne(InvestmentPlan::class); }
}
