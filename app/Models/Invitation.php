<?php

namespace App\Models;

use App\Mail\InvestorInvitation;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class Invitation extends Model
{
    use Audited;

    public const DAYS_VALID = 7;

    protected $guarded = [];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['capital' => 'integer', 'agreement_signed_at' => 'date', 'expires_at' => 'datetime', 'accepted_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Placeholder until send() issues the real token.
        static::creating(function (self $i) {
            $i->token_hash ??= hash('sha256', Str::random(64));
            $i->expires_at ??= now()->addDays(self::DAYS_VALID);
        });
    }

    /** Issues a fresh token (older links stop working), emails it and returns it. */
    public function send(): string
    {
        $token = Str::random(64);
        $this->forceFill(['token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(self::DAYS_VALID)])->save();
        // One live link per address.
        static::where('email', $this->email)->whereKeyNot($this->getKey())->whereNull('accepted_at')->update(['expires_at' => now()]);
        Mail::to($this->email)->locale($this->locale)->send(new InvestorInvitation($this, url("/portal/invitations/{$token}")));

        return $token;
    }

    public static function findByToken(string $token): ?self
    {
        return static::where('token_hash', hash('sha256', $token))->first();
    }

    public function state(): string
    {
        return match (true) {
            $this->accepted_at !== null => 'used',
            $this->expires_at->isPast() => 'expired',
            default => 'open',
        };
    }
}
