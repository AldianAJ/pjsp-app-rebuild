<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;

class TrPO extends Model
{
    protected $table = 'tr_hms_po';
    protected $primaryKey = 'no_po';
    public $incrementing = false;
    protected $guarded = [];
	
	public function tr_po_detail()
    {
        return $this->hasMany(TrPODetail::class, 'no_po');
    }
}
