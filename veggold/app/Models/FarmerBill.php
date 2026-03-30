<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\CustomerBill;
use App\Models\CustomerBillDetail;
use DB;


class FarmerBill extends Model
{

	public function getMaxIdAttribute($transaction_id)
    {

    	$ledger_id =$this->attributes['farmer_ledger_id'];
 
    	$max_id = DB::table('farmer_bills')->where('farmer_bills.farmer_ledger_id','=',$ledger_id)->max('id');

    	return $max_id;
        
    }

   public function getIssuedQtyAttribute($id)
   {    
         $vilasam = $this->attributes['vilasam'];

         $date_from = $this->attributes['date_from'];

         $date_to = $this->attributes['date_to'];

         $customerbill = CustomerBillDetail::leftjoin('customer_bills','customer_bills.id','=','customer_bill_details.customer_bill_id')
                                        ->whereBetween('customer_bills.customer_date',array($date_from, $date_to))
                                        ->where('customer_bill_details.vilasam','=',$vilasam)
                                        ->first(array(DB::raw('IFNULL(sum(customer_bill_details.qty), 0) as issued_qty')));

        return number_format(($customerbill['issued_qty']), 2, ".", "");                            
   }


   public function getIssuedNosAttribute($id)
   {    
         $vilasam = $this->attributes['vilasam'];

         $date_from = $this->attributes['date_from'];

         $date_to = $this->attributes['date_to'];

         $customerbill = CustomerBillDetail::leftjoin('customer_bills','customer_bills.id','=','customer_bill_details.customer_bill_id')
                                        ->whereBetween('customer_bills.customer_date',array($date_from, $date_to))
                                        ->where('customer_bill_details.vilasam','=',$vilasam)
                                        ->first(array(DB::raw('IFNULL(sum(customer_bill_details.no), 0) as issued_nos')));

        return number_format(($customerbill['issued_nos']), 0, ".", "");                            
   }



   public function getIssuedValueAttribute($id)
   {    
         $vilasam = $this->attributes['vilasam'];

         $date_from = $this->attributes['date_from'];

         $date_to = $this->attributes['date_to'];

         $customerbill = CustomerBillDetail::leftjoin('customer_bills','customer_bills.id','=','customer_bill_details.customer_bill_id')
                                        ->whereBetween('customer_bills.customer_date',array($date_from, $date_to))
                                        ->where('customer_bill_details.vilasam','=',$vilasam)
                                        ->first(array(DB::raw('IFNULL(sum(customer_bill_details.total), 0) as issued_value')));

        return number_format(($customerbill['issued_value']), 2, ".", "");                            
   }

}