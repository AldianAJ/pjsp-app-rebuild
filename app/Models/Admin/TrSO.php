<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;

class TrSO extends Model
{
    protected $table = 'tr_so';
    protected $primaryKey = 'no_so';
    public $incrementing = false;
    protected $guarded = [];

}
