<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Topic extends Model
{
    protected $fillable = ['module_id', 'position', 'title', 'summary', 'result', 'pages'];

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }
}
