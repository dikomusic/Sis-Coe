<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Parentesco extends Model
{
    protected $table = 'parentescos';
    protected $fillable = ['nombre', 'aplica_limite_edad'];
    protected $casts = ['aplica_limite_edad' => 'boolean'];
}
