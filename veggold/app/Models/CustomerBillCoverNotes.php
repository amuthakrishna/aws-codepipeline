<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerBillCoverNotes extends Model
{
  public $timestamps = false;

    public function getLemonAttribute($transaction_id)
    {

      $customer_ledger_id =$this->attributes['customer_ledger_id'];
      $customer_date =$this->attributes['customer_date'];
    
 
      $result       = CustomerBillCoverNotes::leftjoin('customer_bills','customer_bills.id', '=', 'customer_bill_cover_notes.transaction_id')
                                                ->groupBy('customer_bills.customer_ledger_id')
                                                ->groupBy('customer_bills.customer_date')
                                                ->where('customer_bills.customer_ledger_id', '=',$customer_ledger_id)
                                                ->where('customer_bills.customer_date', '=', $customer_date)
                                                ->where('customer_bill_cover_notes.item_id',1)
                                                ->sum('bags');

      return $result;
        
    }

    public function getTharAttribute($transaction_id)
    {

      $customer_ledger_id =$this->attributes['customer_ledger_id'];
      $customer_date =$this->attributes['customer_date'];
    
 
      $result       = CustomerBillCoverNotes::leftjoin('customer_bills','customer_bills.id', '=', 'customer_bill_cover_notes.transaction_id')
                                                ->groupBy('customer_bills.customer_ledger_id')
                                                ->groupBy('customer_bills.customer_date')
                                                ->where('customer_bills.customer_ledger_id', '=',$customer_ledger_id)
                                                ->where('customer_bills.customer_date', '=', $customer_date)
                                                ->where('customer_bill_cover_notes.item_id',2)
                                                ->sum('bags');

      return $result;
        
    }


    public function getBoxAttribute($transaction_id)
    {

      $customer_ledger_id =$this->attributes['customer_ledger_id'];
      $customer_date =$this->attributes['customer_date'];
    
 
      $result       = CustomerBillCoverNotes::leftjoin('customer_bills','customer_bills.id', '=', 'customer_bill_cover_notes.transaction_id')
                                                ->groupBy('customer_bills.customer_ledger_id')
                                                ->groupBy('customer_bills.customer_date')
                                                ->where('customer_bills.customer_ledger_id', '=',$customer_ledger_id)
                                                ->where('customer_bills.customer_date', '=', $customer_date)
                                                ->where('customer_bill_cover_notes.item_id',3)
                                                ->sum('bags');

      return $result;
        
    }


    public function getBoAttribute($transaction_id)
    {

      $customer_ledger_id =$this->attributes['customer_ledger_id'];
      $customer_date =$this->attributes['customer_date'];
    
 
      $result       = CustomerBillCoverNotes::leftjoin('customer_bills','customer_bills.id', '=', 'customer_bill_cover_notes.transaction_id')
                                                ->groupBy('customer_bills.customer_ledger_id')
                                                ->groupBy('customer_bills.customer_date')
                                                ->where('customer_bills.customer_ledger_id', '=',$customer_ledger_id)
                                                ->where('customer_bills.customer_date', '=', $customer_date)
                                                ->where('customer_bill_cover_notes.item_id',4)
                                                ->sum('bags');

      return $result;
        
    }


    public function getFullAttribute($transaction_id)
    {

      $customer_ledger_id =$this->attributes['customer_ledger_id'];
      $customer_date =$this->attributes['customer_date'];
    
 
      $result       = CustomerBillCoverNotes::leftjoin('customer_bills','customer_bills.id', '=', 'customer_bill_cover_notes.transaction_id')
                                                ->groupBy('customer_bills.customer_ledger_id')
                                                ->groupBy('customer_bills.customer_date')
                                                ->where('customer_bills.customer_ledger_id', '=',$customer_ledger_id)
                                                ->where('customer_bills.customer_date', '=', $customer_date)
                                                ->where('customer_bill_cover_notes.item_id',5)
                                                ->sum('bags');

      return $result;
        
    }

    public function getHalfAttribute($transaction_id)
    {

      $customer_ledger_id =$this->attributes['customer_ledger_id'];
      $customer_date =$this->attributes['customer_date'];
    
 
      $result       = CustomerBillCoverNotes::leftjoin('customer_bills','customer_bills.id', '=', 'customer_bill_cover_notes.transaction_id')
                                                ->groupBy('customer_bills.customer_ledger_id')
                                                ->groupBy('customer_bills.customer_date')
                                                ->where('customer_bills.customer_ledger_id', '=',$customer_ledger_id)
                                                ->where('customer_bills.customer_date', '=', $customer_date)
                                                ->where('customer_bill_cover_notes.item_id',6)
                                                ->sum('bags');

      return $result;
        
    }
}