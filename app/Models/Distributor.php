<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Distributor extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'parent_id',
        'level',
        'has_title',
        'is_ineligible'
    ];

    public function parent()
    {
        return $this->belongsTo(Distributor::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Distributor::class, 'parent_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
