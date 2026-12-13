<?php
namespace App\Models;
use App\Models\Concerns\{Audited, Translatable};
use Illuminate\Database\Eloquent\Model;

class Property extends Model
{
    use Audited, Translatable;
    protected $guarded = [];
    protected $hidden = ['address'];
    protected array $translatable = ['title', 'description', 'meta_title', 'meta_description', 'features'];
    protected function casts(): array { return ['is_featured' => 'boolean', 'published_at' => 'datetime', 'completion_date' => 'date', 'furnished' => 'boolean', 'parking' => 'boolean', 'elevator' => 'boolean']; }
    public function getRouteKeyName(): string { return 'slug'; }
    public function images() { return $this->hasMany(PropertyImage::class)->orderBy('sort_order'); }
    public function project() { return $this->hasOne(Project::class); }
    public function pricePerM2(): ?int { return $this->price && $this->area_m2 && $this->price_period === 'total' ? intdiv($this->price, $this->area_m2) : null; }
    public function scopePublished($q) { return $q->whereNotNull('published_at')->where('published_at', '<=', now()); }
}
