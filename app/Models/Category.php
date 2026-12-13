<?php
namespace App\Models;
use App\Models\Concerns\{Audited, Translatable};
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use Audited, Translatable;
    protected $guarded = [];
    protected array $translatable = ['name'];
}
