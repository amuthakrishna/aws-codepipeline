<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Journal;
use DB;
class Journal extends Model
{
   public function getMaxIdAttribute($transaction_id)
    {

    	$ledger_id =$this->attributes['from_ledger_id'];
 
    	$max_id = DB::table('journals')->where('journals.from_ledger_id','=',$ledger_id)->max('id');

    	return $max_id;
        
    }
}