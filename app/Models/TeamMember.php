<?php
namespace App\Models;
use App\Models\Concerns\{Audited, Translatable};
use Illuminate\Database\Eloquent\Model;

class TeamMember extends Model
{
    use Audited, Translatable;
    protected $guarded = [];
    protected array $translatable = ['role', 'bio'];
    protected function casts(): array { return ['is_visible' => 'boolean']; }
}
