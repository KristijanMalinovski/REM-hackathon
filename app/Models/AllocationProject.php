<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AllocationProject extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['percent' => 'integer'];
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
