<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;

class TrInvDetail extends Model
{
    protected $table = 'tr_inv_detail';
    protected $guarded = [];

    public function tr_inv()
    {
        return $this->belongsTo(TrInv::class, 'no_inv');
    }
}
