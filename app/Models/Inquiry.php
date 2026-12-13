<?php
namespace App\Models;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    use Audited;
    protected $guarded = [];
    protected function casts(): array { return ['consent_at' => 'datetime', 'preferred_at' => 'datetime', 'details' => 'array']; }
    public function property() { return $this->belongsTo(Property::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function handler() { return $this->belongsTo(User::class, 'handled_by'); }
}
