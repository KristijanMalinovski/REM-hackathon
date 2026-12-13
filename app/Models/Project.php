<?php
namespace App\Models;
use App\Models\Concerns\{Audited, Translatable};
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use Audited, Translatable;
    protected $guarded = [];
    protected array $translatable = ['summary'];
    protected function casts(): array { return ['is_public' => 'boolean', 'completed_at' => 'date']; }
    public function category() { return $this->belongsTo(Category::class); }
    public function property() { return $this->belongsTo(Property::class); }
    public function updates() { return $this->hasMany(ProjectUpdate::class)->whereNotNull('published_at')->latest('published_at'); }
    public function allUpdates() { return $this->hasMany(ProjectUpdate::class); } // drafts included (admin panel)
    // Public pages only ever show projects REM marked public AND whose figures are verified.
    public function scopePublic($q) { return $q->where('is_public', true)->where('data_status', 'verified')->whereNotNull('slug'); }
}
