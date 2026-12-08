<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CambioPrecio extends Model
{
    protected $table = 'price_changes';
    public $timestamps = false;
    protected $guarded = ['id'];
}
