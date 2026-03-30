<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Payment;
use DB;
class Payment extends Model
{
  
  	public function getMaxIdAttribute($transaction_id)
    {

    	$ledger_id =$this->attributes['to_ledger_id'];
 
    	$max_id = DB::table('payments')->where('payments.to_ledger_id','=',$ledger_id)->max('id');

    	return $max_id;
        
    }

}