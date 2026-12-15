<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Mechanic extends Model
{
    protected $fillable = ['code', 'name', 'name_normalized', 'is_registered'];

    protected function casts(): array
    {
        return ['is_registered' => 'boolean'];
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function jobBlocks(): HasMany
    {
        return $this->hasMany(JobBlock::class);
    }
}
