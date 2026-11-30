<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JointCondition extends Model
{
    use HasFactory;

    protected $table = 'conditions';

    protected $fillable = [
        'name',
        'code',
        'description',
    ];
}
