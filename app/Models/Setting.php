<?php
namespace App\Models;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use Audited;
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected function casts(): array { return ['value' => 'array']; }

    // One query per request (memoised). ponytail: move to Cache::rememberForever + clear on save if traffic grows.
    public static function map(): array { return once(fn () => static::all()->pluck('value', 'key')->all()); }
}
