<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;

class TrInv extends Model
{
    protected $table = 'tr_inv';
    protected $primaryKey = 'no_inv';
    public $incrementing = false;
    protected $guarded = [];

}
