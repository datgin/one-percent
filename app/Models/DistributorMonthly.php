<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DistributorMonthly extends Model
{
    use HasFactory;

    protected $fillable = [
        'distributor_id',
        'month',
        'year',
        'is_eligible'
    ];
}
