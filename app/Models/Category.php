<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Models\Concerns\Translatable;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use Audited, Translatable;

    protected $guarded = [];

    protected array $translatable = ['name'];

    /** Projects an investor can currently put money into. */
    public function openProjects()
    {
        return $this->hasMany(Project::class)->where('status', 'active')->orderBy('id');
    }
}
