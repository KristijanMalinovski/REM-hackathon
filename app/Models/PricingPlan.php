<?php
namespace App\Models;
use App\Models\Concerns\{Audited, Translatable};
use Illuminate\Database\Eloquent\Model;

class PricingPlan extends Model
{
    use Audited, Translatable;
    protected $guarded = [];
    protected array $translatable = ['group', 'name', 'note', 'bullets', 'exclusions'];
    public function service() { return $this->belongsTo(Service::class); }
}
