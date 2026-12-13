<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

// One agreement per investor. REM sets the capital; the investor only decides the split. No money moves here.
class InvestmentPlan extends Model
{
    use Audited;

    public const DRAFT = 'draft';

    public const SUBMITTED = 'submitted';

    public const CHANGES_REQUESTED = 'changes_requested';

    public const CONFIRMED = 'confirmed';

    protected $guarded = [];

    protected $hidden = ['staff_note'];

    protected $attributes = ['status' => self::DRAFT];

    protected function casts(): array
    {
        return ['capital' => 'integer', 'agreement_signed_at' => 'date', 'reviewed_at' => 'datetime',
            'submitted_at' => 'datetime', 'confirmed_at' => 'datetime', 'review_note_at' => 'datetime'];
    }

    public function allocations()
    {
        return $this->hasMany(Allocation::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [self::DRAFT, self::CHANGES_REQUESTED], true);
    }

    public function amount(int $percent): int
    {
        return (int) round($this->capital * $percent / 100);
    }

    public function weightedReturn(): float
    {
        return round($this->allocations->sum(fn ($a) => $a->percent * $a->category->historical_return) / 100, 1);
    }
}
