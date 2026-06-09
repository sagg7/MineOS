<?php

namespace App\Modules\Operations\Models;

use Illuminate\Database\Eloquent\Model;

class ShiftCrew extends Model
{
    protected $fillable = [
        'code',
        'label',
    ];
}
