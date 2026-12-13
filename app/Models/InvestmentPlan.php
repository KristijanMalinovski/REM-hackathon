<?php
namespace App\Models;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class InvestmentPlan extends Model
{
    use Audited;
    protected $guarded = [];
    protected function casts(): array { return ['reviewed_at' => 'datetime']; }
    protected $hidden = ['staff_note'];
    public function allocations() { return $this->hasMany(Allocation::class); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function user() { return $this->belongsTo(User::class); }

    public function weightedReturn(): float
    {
        return round($this->allocations->sum(fn ($a) => $a->percent * $a->category->historical_return) / 100, 1);
    }
}
