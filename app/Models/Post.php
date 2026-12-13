<?php
namespace App\Models;
use App\Models\Concerns\{Audited, Translatable};
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use Audited, Translatable;
    protected $guarded = [];
    protected array $translatable = ['title', 'excerpt', 'body', 'meta_title', 'meta_description'];
    protected function casts(): array { return ['published_at' => 'datetime']; }
    public function getRouteKeyName(): string { return 'slug'; }
    public function author() { return $this->belongsTo(User::class, 'author_id'); }
    public function scopePublished($q) { return $q->whereNotNull('published_at')->where('published_at', '<=', now()); }
}
