<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mechanic extends Model
{
    protected $fillable = ['code', 'name', 'name_normalized', 'is_registered'];

    protected function casts(): array
    {
        return ['is_registered' => 'boolean'];
    }
}
