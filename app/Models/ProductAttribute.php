<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductAttribute extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['values' => 'array', 'visible' => 'bool', 'used_for_variations' => 'bool'];
}
