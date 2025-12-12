<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;

class TrPODetail extends Model
{
    protected $table = 'tr_hms_po_detail';
    protected $guarded = [];
	
	public function tr_po()
    {
        return $this->belongsTo(TrPO::class, 'no_po');
    }
}
