<?php
namespace App\Models;
use App\Models\Concerns\{Audited, Translatable};
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use Audited, Translatable;
    protected function casts(): array { return ['audiences' => 'array']; }
    protected $guarded = [];
    protected array $translatable = ['title', 'summary', 'body', 'bullets'];
    public function plans() { return $this->hasMany(PricingPlan::class)->orderBy('sort_order'); }
    public function scopeListed($q) { return $q->where('status', '!=', 'hidden')->orderBy('sort_order'); }
}
