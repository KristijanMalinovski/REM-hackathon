<?php
namespace App\Models;
use App\Models\Concerns\{Audited, Translatable};
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    use Audited, Translatable;
    protected $guarded = [];
    protected array $translatable = ['question', 'answer'];
}
