<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use DB;
use Carbon\Carbon;
use DateTime;

class Ledger extends Model
{
   public function getDate1Attribute()
   {

   	    $date = $this->attributes['date_from'];
 
   	    $id = $this->attributes['id'];


        $fields = array( DB::raw('IFNULL(sum(day_books.cash_debit),0)  as cash_debit'));
        

        $query      = Ledger::leftJoin('day_books', function($join) use ($date) {
                                    $join->on("day_books.from_ledger_id","=","ledgers.id")
                                        ->where("day_books.transaction_date","=", $date)
                                        ->whereIn('day_books.transaction_name', ['PAYMENT','CUSTOMER BILL']);
                                })     
                              ->where('ledgers.id', '=', $id) 
                              ->orderBy('ledgers.name'); 

        $result     = $query->first($fields);
        
        $result = number_format($result['cash_debit'], 2, ".", "");

        return $result;
   }

    public function getDate2Attribute()
    {

   	    $date = $this->attributes['date_from'];
		// Declare a date
		$date = date_create($date);
 
         date_add($date, date_interval_create_from_date_string("1 days"));
 
        $date = date_format($date, "Y-m-d");
 
   	    $id = $this->attributes['id'];


        $fields = array( DB::raw('IFNULL(sum(day_books.cash_debit),0)  as cash_debit'));
        

        $query      = Ledger::leftJoin('day_books', function($join) use ($date) {
                                    $join->on("day_books.from_ledger_id","=","ledgers.id")
                                        ->where("day_books.transaction_date","=", $date)
                                        ->whereIn('day_books.transaction_name', ['PAYMENT','CUSTOMER BILL']);
                                })     
                              ->where('ledgers.id', '=', $id) 
                              ->orderBy('ledgers.name'); 

        $result     = $query->first($fields);
 
        $result = number_format($result['cash_debit'], 2, ".", "");

        return $result;
   }

    public function getDate3Attribute()
    {

   	    $date = $this->attributes['date_from'];
		// Declare a date
		$date = date_create($date);
 
         date_add($date, date_interval_create_from_date_string("2 days"));
 
        $date = date_format($date, "Y-m-d");
   	    $id = $this->attributes['id'];


        $fields = array( DB::raw('IFNULL(sum(day_books.cash_debit),0)  as cash_debit'));

        

        $query      = Ledger::leftJoin('day_books', function($join) use ($date) {
                                    $join->on("day_books.from_ledger_id","=","ledgers.id")
                                        ->where("day_books.transaction_date","=", $date)
                                        ->whereIn('day_books.transaction_name', ['PAYMENT','CUSTOMER BILL']);
                                })     
                              ->where('ledgers.id', '=', $id) 
                              ->orderBy('ledgers.name'); 

        $result     = $query->first($fields);
        
        $result = number_format($result['cash_debit'], 2, ".", "");

        return $result;
   }
    public function getDate4Attribute()
    {

   	    $date = $this->attributes['date_from'];
		// Declare a date
		$date = date_create($date);
 
         date_add($date, date_interval_create_from_date_string("3 days"));
 
        $date = date_format($date, "Y-m-d");

   	    $id = $this->attributes['id'];


        $fields = array( DB::raw('IFNULL(sum(day_books.cash_debit),0)  as cash_debit'));

        

        $query      = Ledger::leftJoin('day_books', function($join) use ($date) {
                                    $join->on("day_books.from_ledger_id","=","ledgers.id")
                                        ->where("day_books.transaction_date","=", $date)
                                        ->whereIn('day_books.transaction_name', ['PAYMENT','CUSTOMER BILL']);
                                })     
                              ->where('ledgers.id', '=', $id) 
                              ->orderBy('ledgers.name'); 

        $result     = $query->first($fields);
        
        $result = number_format($result['cash_debit'], 2, ".", "");

        return $result;
   }
    public function getDate5Attribute()
    {

   	    $date = $this->attributes['date_from'];
		// Declare a date
		$date = date_create($date);
 
         date_add($date, date_interval_create_from_date_string("4 days"));
 
        $date = date_format($date, "Y-m-d");

   	    $id = $this->attributes['id'];


        $fields = array( DB::raw('IFNULL(sum(day_books.cash_debit),0)  as cash_debit'));

        

        $query      = Ledger::leftJoin('day_books', function($join) use ($date) {
                                    $join->on("day_books.from_ledger_id","=","ledgers.id")
                                        ->where("day_books.transaction_date","=", $date)
                                        ->whereIn('day_books.transaction_name', ['PAYMENT','CUSTOMER BILL']);
                                })     
                              ->where('ledgers.id', '=', $id) 
                              ->orderBy('ledgers.name'); 

        $result     = $query->first($fields);
        
        $result = number_format($result['cash_debit'], 2, ".", "");

        return $result;
   }

    public function getDate6Attribute()
    {

   	    $date = $this->attributes['date_from'];
		// Declare a date
		$date = date_create($date);
 
         date_add($date, date_interval_create_from_date_string("5 days"));
 
        $date = date_format($date, "Y-m-d");

   	    $id = $this->attributes['id'];


        $fields = array( DB::raw('IFNULL(sum(day_books.cash_debit),0)  as cash_debit'));
        

        $query      = Ledger::leftJoin('day_books', function($join) use ($date) {
                                    $join->on("day_books.from_ledger_id","=","ledgers.id")
                                        ->where("day_books.transaction_date","=", $date)
                                        ->whereIn('day_books.transaction_name', ['PAYMENT','CUSTOMER BILL']);
                                })     
                              ->where('ledgers.id', '=', $id) 
                              ->orderBy('ledgers.name'); 

        $result     = $query->first($fields);
        
        $result = number_format($result['cash_debit'], 2, ".", "");

        return $result;
   }

    public function getDate7Attribute()
    {

   	    $date = $this->attributes['date_from'];
		// Declare a date
		$date = date_create($date);
 
         date_add($date, date_interval_create_from_date_string("6 days"));
 
        $date = date_format($date, "Y-m-d");

   	    $id = $this->attributes['id'];


        $fields = array( DB::raw('IFNULL(sum(day_books.cash_debit),0)  as cash_debit'));
        

        $query      = Ledger::leftJoin('day_books', function($join) use ($date) {
                                    $join->on("day_books.from_ledger_id","=","ledgers.id")
                                        ->where("day_books.transaction_date","=", $date)
                                        ->whereIn('day_books.transaction_name', ['PAYMENT','CUSTOMER BILL']);
                                })      
                              ->where('ledgers.id', '=', $id) 
                              ->orderBy('ledgers.name'); 

        $result     = $query->first($fields);
        
        $result = number_format($result['cash_debit'], 2, ".", "");

        return $result;
   }

   public function getBillTotalAttribute()
   {

     	$date = $this->attributes['date_from'];
		// Declare a date
		$date = date_create($date);
 
         date_add($date, date_interval_create_from_date_string("6 days"));
 
        $date_to = date_format($date, "Y-m-d");

        $date_from = $this->attributes['date_from'];

   	    $id = $this->attributes['id'];
 
 
        $fields = array( DB::raw('IFNULL(sum(day_books.cash_debit),0)  as cash_debit'));
        

        $query      = Ledger::leftJoin('day_books', function($join) use ($date_from,$date_to) {
                                    $join->on("day_books.from_ledger_id","=","ledgers.id")
                                        ->whereBetween("day_books.transaction_date",[$date_from,$date_to])
                                        ->whereIn('day_books.transaction_name', ['PAYMENT','CUSTOMER BILL']);
                                })      
                              ->where('ledgers.id', '=', $id) 
                              ->orderBy('ledgers.name'); 

        $result     = $query->first($fields);

        $result = number_format($result['cash_debit'], 2, ".", "");
        
        return $result;
   }

   public function getCashPaidAttribute()
   {

     	$date = $this->attributes['date_from'];
		// Declare a date
		$date = date_create($date);
 
         date_add($date, date_interval_create_from_date_string("6 days"));
 
        $date_to = date_format($date, "Y-m-d");

        $date_from = $this->attributes['date_from'];

   	    $id = $this->attributes['id'];
 
 
        $fields = array( DB::raw('IFNULL(sum(day_books.cash_credit),0)  as cash_credit'));
        

        $query      = Ledger::leftJoin('day_books', function($join) use ($date_from,$date_to) {
                                    $join->on("day_books.from_ledger_id","=","ledgers.id")
                                        ->whereBetween("day_books.transaction_date",[$date_from,$date_to])
                                        ->where("day_books.transaction_name","=",'RECEIPT');
                                })      
                              ->where('ledgers.id', '=', $id) 
                              ->orderBy('ledgers.name'); 

        $result     = $query->first($fields);
        
        $result = number_format($result['cash_credit'], 2, ".", "");
        
        return $result;
   }

   public function getCurBalanceAttribute()
   {

     	$date = $this->attributes['date_from'];
		// Declare a date
		$date = date_create($date);
 
         date_add($date, date_interval_create_from_date_string("6 days"));
 
        $date_to = date_format($date, "Y-m-d");

        $date_from = $this->attributes['date_from'];

   	    $id = $this->attributes['id'];
 
 
        $cre_fields = array( DB::raw('IFNULL(sum(day_books.cash_credit),0)  as cash_credit'));

        $deb_fields = array( DB::raw('IFNULL(sum(day_books.cash_debit),0)  as cash_debit'));
        

        $cre_query      = Ledger::leftJoin('day_books', function($join) use ($date_from,$date_to) {
                                    $join->on("day_books.from_ledger_id","=","ledgers.id")
                                        ->whereBetween("day_books.transaction_date",[$date_from,$date_to])
                                        ->where("day_books.transaction_name","=",'RECEIPT');
                                        
                                })      
                              ->where('ledgers.id', '=', $id) 
                              ->orderBy('ledgers.name'); 

        $deb_query      = Ledger::leftJoin('day_books', function($join) use ($date_from,$date_to) {
                                    $join->on("day_books.from_ledger_id","=","ledgers.id")
                                        ->whereBetween("day_books.transaction_date",[$date_from,$date_to])
                                        ->whereIn('day_books.transaction_name', ['PAYMENT','CUSTOMER BILL']);
                                        
                                })      
                              ->where('ledgers.id', '=', $id) 
                              ->orderBy('ledgers.name'); 

        $cre_result     = $cre_query->first($cre_fields);

        $deb_result     = $deb_query->first($deb_fields);
 

        $result = number_format($deb_result['cash_debit'] - $cre_result['cash_credit'], 2, ".", "");
        
        return $result;
   }

}