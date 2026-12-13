<?php
namespace App\Models;
use App\Models\Concerns\{Audited, Translatable};
use Illuminate\Database\Eloquent\Model;

class ProjectUpdate extends Model
{
    use Audited, Translatable;
    protected $guarded = [];
    protected array $translatable = ['title', 'body'];
    protected function casts(): array { return ['published_at' => 'datetime']; }
    public function project() { return $this->belongsTo(Project::class); }
}
