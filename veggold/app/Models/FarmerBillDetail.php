<?php

namespace App\Models;
use DB;
use Log;
use App\Models\CustomerBill;
use App\Models\CustomerBillDetail;
use Illuminate\Database\Eloquent\Model;

class FarmerBillDetail extends Model
{
	public $timestamps = false;
	protected $appends = ['farmer_weight'];

	public function getFarmerWeightAttribute($id)
   {	
   		// $record	= 0;
   		// if(isset($this->attributes['gold_issue_id']))
   		// {
   	if(isset($this->attributes['farmer_weight'])){
   		$fid = $this->attributes['farmer_weight'];
	   	$record = FarmerBillDetail::leftjoin('farmer_bill_weight_details', 'farmer_bill_weight_details.farmer_bill_detail_id', '=', 'farmer_bill_details.id')->where("farmer_bill_details.farmer_bill_id", "=", $this->attributes['farmer_bill_id'])->where(function($query) use($fid)
                                {
                                    $query->whereIn('farmer_bill_details.id', explode(",",$fid));
                                })

	   	->first(array(DB::raw('group_concat(FORMAT(farmer_bill_weight_details.weight, 0) SEPARATOR ", ") as farmer_weight')));    
      //->first(array(DB::raw('group_concat(farmer_bill_weight_details.weight SEPARATOR "; ") as farmer_weight')));     	
	   	//Log::info($record->attributes['farmer_weight']);
    	return $record->attributes['farmer_weight'];//number_format($record,2, ".", "");
	}	
   }

   public function getOpeningLotQtyAttribute($id)
   {	
   		 $vilasam = $this->attributes['vilasam'];

   		 $date_from = $this->attributes['date_from'];

   		 $date_to = $this->attributes['date_to'];


         $farmerbill = FarmerBillDetail::leftjoin('farmer_bills','farmer_bills.id','=','farmer_bill_details.farmer_bill_id')
        							    ->where('farmer_bills.farmer_date','<',$date_from)
        							    ->where('farmer_bill_details.vilasam','=',$vilasam)
        							    ->groupBy('farmer_bill_details.vilasam')
        							    ->first(array(DB::raw('IFNULL(sum(farmer_bill_details.qty), 0) as received_qty')));

         $customerbill = CustomerBillDetail::leftjoin('customer_bills','customer_bills.id','=','customer_bill_details.customer_bill_id')
        							    ->where('customer_bills.customer_date','<',$date_from)
        							    ->where('customer_bill_details.vilasam','=',$vilasam)
        							    ->first(array(DB::raw('IFNULL(sum(customer_bill_details.qty), 0) as issued_qty')));

        return number_format(($farmerbill['received_qty'] - $customerbill['issued_qty']), 2, ".", "");						    
   }

   public function getReceivedLotQtyAttribute($id)
   {	
   		 $vilasam = $this->attributes['vilasam'];

   		 $date_from = $this->attributes['date_from'];

   		 $date_to = $this->attributes['date_to'];


         $farmerbill = FarmerBillDetail::leftjoin('farmer_bills','farmer_bills.id','=','farmer_bill_details.farmer_bill_id')
        							    ->where('farmer_bills.farmer_date','>=',$date_from)
        							    ->where('farmer_bills.farmer_date','<=',$date_to)
        							    ->where('farmer_bill_details.vilasam','=',$vilasam)
        							    ->groupBy('farmer_bill_details.vilasam')
        							    ->first(array(DB::raw('IFNULL(sum(farmer_bill_details.qty), 0) as received_qty')));

        return number_format(($farmerbill['received_qty']), 2, ".", "");						    
   }

   public function getIssuedLotQtyAttribute($id)
   {	
   		 $vilasam = $this->attributes['vilasam'];

   		 $date_from = $this->attributes['date_from'];

   		 $date_to = $this->attributes['date_to'];

         $customerbill = CustomerBillDetail::leftjoin('customer_bills','customer_bills.id','=','customer_bill_details.customer_bill_id')
        							    ->where('customer_bills.customer_date','>=',$date_from)
        							    ->where('customer_bills.customer_date','<=',$date_to)
        							    ->where('customer_bill_details.vilasam','=',$vilasam)
        							    ->groupBy('customer_bill_details.vilasam')
        							    ->first(array(DB::raw('IFNULL(sum(customer_bill_details.qty), 0) as issued_qty')));

        return number_format(($customerbill['issued_qty']), 2, ".", "");						    
   }

   public function getClosingLotQtyAttribute($id)
   {	
   		 $vilasam = $this->attributes['vilasam'];

   		 $date_to = $this->attributes['date_to'];


         $farmerbill = FarmerBillDetail::leftjoin('farmer_bills','farmer_bills.id','=','farmer_bill_details.farmer_bill_id')
        							    ->where('farmer_bills.farmer_date','<=',$date_to)
        							    ->where('farmer_bill_details.vilasam','=',$vilasam)
        							    ->groupBy('farmer_bill_details.vilasam')
        							    ->first(array(DB::raw('IFNULL(sum(farmer_bill_details.qty), 0) as received_qty')));

         $customerbill = CustomerBillDetail::leftjoin('customer_bills','customer_bills.id','=','customer_bill_details.customer_bill_id')
        							    ->where('customer_bills.customer_date','<=',$date_to)
        							    ->where('customer_bill_details.vilasam','=',$vilasam)
        							    ->groupBy('customer_bill_details.vilasam')
        							    ->first(array(DB::raw('IFNULL(sum(customer_bill_details.qty), 0) as issued_qty')));

        return number_format(($farmerbill['received_qty'] - $customerbill['issued_qty']), 2, ".", "");						    
   }
}