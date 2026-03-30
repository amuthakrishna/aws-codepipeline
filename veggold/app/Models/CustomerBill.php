<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\CustomerBill;
use DB;

class CustomerBill extends Model
{
     public function getMaxIdAttribute($transaction_id)
    {

    	$ledger_id =$this->attributes['customer_ledger_id'];
 
    	$max_id = DB::table('customer_bills')->where('customer_bills.customer_ledger_id','=',$ledger_id)->max('id');

    	return $max_id;
        
    }
}