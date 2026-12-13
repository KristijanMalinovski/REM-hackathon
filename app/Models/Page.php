<?php
namespace App\Models;
use App\Models\Concerns\{Audited, Translatable};
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use Audited, Translatable;
    protected $guarded = [];
    protected array $translatable = ['title', 'body', 'meta_title', 'meta_description'];
    public function getRouteKeyName(): string { return 'slug'; }
}
