<?php
namespace App\Models;
use App\Models\Concerns\Translatable;
use Illuminate\Database\Eloquent\Model;

class PropertyImage extends Model
{
    use Translatable;
    protected $guarded = [];
    public $timestamps = false;
    protected array $translatable = ['alt'];
}
