<?php

namespace App\Http\Controllers\Ledger;

use DB;
use Response;
use App;
use Session;
use Exception;
use Config;
use Log;

use Excel;

use App\Libraries\AppUtils;
use App\Libraries\AppStorage;

//Models
use App\Models\Ledger;
use App\Models\DayBook;

use App\Models\TenantDetail;
use App\Models\FarmerBill;
use App\Models\FarmerBillDetail;
use App\Models\Item;
use App\Models\Transfer;
use App\Models\TransferDetail;
use App\Models\CustomerBill;
use App\Models\ConsignmentInvoice;
use App\Models\Sale;

use App\Models\CustomerBillDetail;


use App\Http\Controllers\FarmerBill\FarmerBillRepository;

use App\Http\Controllers\GeneralSetting\GeneralSettingRepository;


class LedgerRepository
{
    protected $farmerBillRepo;

    protected $generalSettingRepo;

    public function __construct(FarmerBillRepository $farmerBillRepo, GeneralSettingRepository $generalSettingRepo)
    {
        $this->farmerBillRepo      = $farmerBillRepo;
        $this->generalSettingRepo      = $generalSettingRepo;


    }
   
    public function index($request)
    {
         //Config::set('database.connections.'.Config::get('appconfig.constants.DB_CONN_TENANT').'.database','veglite_1');

        //Change Default Master DB to enant Based Process
        //DB::setDefaultConnection(Config::get('appconfig.constants.DB_CONN_TENANT'));
        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $fields     = array('ledgers.id', 'ledgers.system_generated', 'ledgers.name', 'ledgers.regional_name', 'ledgers.opening_value_cr', 'ledgers.opening_value_dr', 'ledgers.address1', 'ledgers.address2', 'ledgers.place', 'ledgers.phone_no', 'ledgers.is_archive', 'ledgers.group_id', 'ledgers.bill_group_id', 'groups.name as group_name', 'bill_groups.name as bill_group_name', 'ledgers.current_date', DB::raw('true as setActive'));
        
        $query      = Ledger::leftjoin('groups','groups.id', '=', 'ledgers.group_id')
                                ->leftjoin('bill_groups','bill_groups.id', '=', 'ledgers.bill_group_id')
                                ->orderBy('ledgers.is_archive', 'ASC')
                                ->orderBy('ledgers.name', 'ASC');
        
        $query = AppUtils::searchIndex($request, $query);

        if($request->has("formParams"))
        {   
             if(isset($request->formParams['account_type_id']))
             {
                if($request->formParams['account_type_id'] == 5) // Farmer List
                {
                    $query->whereIn('ledgers.account_type_id', [5]);
                }

                if($request->formParams['account_type_id'] == 4) // Farmer List
                {
                    $query->whereIn('ledgers.account_type_id', [4]);
                }
                if($request->formParams['account_type_id'] == 3) // Farmer List
                {
                    $query->whereIn('ledgers.account_type_id', [3]);

                        if(isset($request->formParams['customer_name']))
                        {
                          $query->where('ledgers.name', 'like', $request->formParams['customer_name'].'%');
                        }
                } 
            } 
        }

        //Here we take count of records for pagination in frontend html page
        $totalRows = $query->get($fields)->count();

        //Here we take record per page for html page
        $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);

        $result     = $query->get($fields);

        //The below code for getting total values
            $total_fields       = array(DB::raw('ifnull(sum(ledgers.opening_value_cr),0) as total_opening_value_cr, ifnull(sum(ledgers.opening_value_dr),0) as total_opening_value_dr'));
            $total_query        = Ledger::where("ledgers.id",">", 0);
            $total_query        = AppUtils::searchIndex($request, $total_query);
            $totalValues        =  $total_query->first($total_fields);


        return array('index'         => $result,
                     'totalRows'     => $totalRows,
                     'totalValues'     => $totalValues,                    
                  );       
    }

    /**
     * Get all of the data for Select2 List Box or List Box.
     *
     * @param  int/string id ex: 1 or (1,2,3)
     * @return JSON response
     */
    public function dropDownList($id,$account_type_id){
        $fields     = array('ledgers.id', 'ledgers.name', 'ledgers.place', 'ledgers.is_default');
        $query      = Ledger::where('ledgers.is_archive', '=', 0);
                            if($account_type_id >0) 
                                $query = $query->where('ledgers.account_type_id', '=', $account_type_id);
                          $query =  $query->where(function($query) use($id)
                                {
                                      $query->whereIn('id', explode(",",$id));
                                })
                                ->orderBy('ledgers.name', 'ASC');
        $result     = $query->get($fields);

        return $result;
    }

    public function farmerDropDownList($id){

        $fields     = array('ledgers.id', 'ledgers.name', 'ledgers.place', 'ledgers.is_default');
        $query      = Ledger::where('ledgers.is_archive', '=', 0)
                                ->where('ledgers.account_type_id', '=', $id)
                                ->orderBy('ledgers.name', 'ASC');
        $result     = $query->get($fields);

        return $result;
    }

    public function farmerDropDownListDate($id){
        
        $fields     = array('ledgers.id', 'ledgers.name', 'ledgers.place', 'ledgers.is_default');
        $query      = Ledger::where('ledgers.is_archive', '=', 0)
                                ->where('ledgers.account_type_id', '=', $id)
                                ->orderBy('ledgers.name', 'ASC');
        $result     = $query->get($fields);

        return array('list'         => $result
                  ); 
    }

    public function doDropDownByFarmer($request){

        //dd($request['user_type']);
        $fields     = array('ledgers.id', 'ledgers.name', 'ledgers.place', 'ledgers.is_default');
        $query      = Ledger::leftjoin('sales', 'sales.farmer_ledger_id', '=', 'ledgers.id')
                                //->where('ledgers.is_archive', '=', 0)
                                ->where('sales.transaction_date', '=', $request['farmer_date'])
                                ->where('sales.status', '=', 0)
                                ->groupBy('ledgers.id')
                                ->orderBy('ledgers.name', 'ASC');


        $result     = $query->get($fields);

        return array('data'         => $result
                  ); 
    }


    /**
     * Get all of the load pre-form data. It will include all dropdown data and store data for the particular record id.
     *
     * @param  request - post method
     * @return response
     */
    public function loadPreFormData($id)
    {
        $fields     = array('ledgers.id', 'ledgers.name', 'ledgers.regional_name', 'ledgers.opening_value', 'ledgers.cash_crdr_id', 'ledgers.account_type_id', 'ledgers.group_id', 'ledgers.bill_group_id', 'ledgers.place', 'ledgers.gst_no', 'ledgers.address1', 'ledgers.address2', 'ledgers.current_date', 'ledgers.phone_no', 'ledgers.is_default', 'ledgers.is_archive');
        $query      = Ledger::where('ledgers.id', $id);        

        $result     = $query->first($fields);

        return $result;
    }

    public function LoadItemDetails($request)
    {
        
        $fields     = array('ledgers.id', 'ledgers.name', 'ledgers.regional_name', DB::raw('true as setActive'));
        $query      = Ledger::orderBy('ledgers.is_archive', 'ASC')
                            ->orderBy('ledgers.name', 'ASC');
        
        //Here we take count of records for pagination in frontend html page
        $totalRows = $query->count();


        $result     = $query->get($fields);

        return array('index'         => $result,
                       'totalRows'     => $totalRows,
                      );       
    }

    /**
     * Create a new registration instance.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store($request){
        $id = isset($request->id) ? $request->id : 0;

        DB::beginTransaction();
        try 
        {
            if ($id > 0 ) 
            {
                $rs = Ledger::find($id);
                $rs->updated_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
            } 
            else 
            {               
                $rs = new Ledger;
                $rs->created_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
            }
      
            $rs->name             = $request->name;
            $rs->regional_name    = $request->regional_name;
            $rs->account_type_id = isset($request->account_type) ? $request->account_type['id'] : null;
        

            $request->opening_value = !is_null($request->opening_value) ? $request->opening_value : 0;

            $rs->opening_value          = isset($request->opening_value) ? $request->opening_value : 0;

            $rs->cash_crdr_id       = $request->account_crdr_cash['id'];

            $rs->opening_value_cr = ($request->account_crdr_cash['id'] == 1) ? $request->opening_value : 0;
            $rs->opening_value_dr = ($request->account_crdr_cash['id'] == 2) ? $request->opening_value : 0;


            $rs->group_id   = $request->group['id'];
            $rs->bill_group_id    = $request->bill_group['id'];
            $rs->place         = $request->place;
            $rs->gst_no           = $request->gst_no;

            $rs->address1         = $request->address1;
            $rs->address2         = $request->address2;
            $rs->current_date        = $request->current_date;
            $rs->phone_no         = $request->phone_no;

            $rs->save();

            DB::commit();
            return Response::json(array('rs' =>  $rs));                   
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['data' =>  null, 'message' => 'Record not added/updated successfully.'], 400);
        }
    }

    /**
     * Before Delete Check the id to existing tables.
     *
     * @param  int  $id
     * @return Response
     */
    private function checkReferredTable($id)
    {

    }

    public function destroy($request){
        $id = isset($request->id) ? $request->id : 0;        

        if ($id > 0 ) 
        {
            try 
            {
                // if($this->checkReferredTable()){
                //     //This will check id is exist to other table.
                // }
                
                $rs = Ledger::find($id);
                $rs->delete();            

                //This update to set id as last id.
                //DB::statement( 'ALTER TABLE '.$rs->getTable().' AUTO_INCREMENT = 1' );

                return response()->json(['message' => 'Record deleted successfully.'], 200);
            } catch (Exception $e) {
                if ($e->getCode() == Config::get('appconfig.constants.TABLE_FOREIGN_KEY_ERROR_CODE')) {
                    $messages = [];
                    $messages['exception_message'] = Config::get('appconfig.constants.TABLE_FOREIGN_KEY_CONSTRAINT_MSG');
                    return response()->json(['message' => 'Record deleted not successfully.', 'errorMessages' => $messages], 400);
                }else{
                    return response()->json(['message' => 'Record deleted not successfully.'], 400);
                }
            }
        } 

        return response()->json(['message' => 'Record deleted not successfully.'], 400);
    }    

    public function archive($request){
        $id = isset($request->id) ? $request->id : 0; 

        if ($id > 0 ) 
        {
            $rs = Ledger::find($id);
            if($request->is_archive == 1){
                $rs->is_archive = 0;
            }else{
                $rs->is_archive = 1;
            }
            $rs->save();

            return response()->json(['message' => 'Record archived successfully.'], 200);
        }

        return response()->json(['message' => 'Record archived not successfully.'], 400);
    }      

    public function doTrialBalance($request)
    {
        $filter = $request->filterParameters;

        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;
        Log::info("Data Fetch Started");
        $fields = array('ledgers.id', 'ledgers.name', 'account_types.name as account_type_name', 'ledgers.opening_value_cr', 'ledgers.opening_value_dr', DB::raw('true as setActive'), 
                        DB::raw('(case WHEN((ledgers.opening_value_cr - ledgers.opening_value_dr)+(ifnull(sum(day_books.cash_credit),0)-ifnull(sum(day_books.cash_debit),0))) > 0 THEN (ledgers.opening_value_cr - ledgers.opening_value_dr)+(ifnull(sum(day_books.cash_credit),0)-ifnull(sum(day_books.cash_debit),0)) ELSE 0.00 END)  as cash_credit'),
                        DB::raw('(case WHEN((ledgers.opening_value_dr - ledgers.opening_value_cr)+(ifnull(sum(day_books.cash_debit),0)-ifnull(sum(day_books.cash_credit),0))) > 0 THEN (ledgers.opening_value_dr - ledgers.opening_value_cr)+(ifnull(sum(day_books.cash_debit),0)-ifnull(sum(day_books.cash_credit),0)) ELSE 0.00 END)  as cash_debit'));

        

        $fields_test = array(DB::raw('sum(day_books.cash_debit) as cash_debit'), DB::raw('sum(day_books.cash_credit) as cash_credit'));

        $query      = Ledger::leftJoin('account_types', 'account_types.id', '=', 'ledgers.account_type_id')
                              ->leftJoin('day_books', function($join) use ($filter) {
                                    $join->on("day_books.from_ledger_id","=","ledgers.id")
                                        ->where("day_books.transaction_date","<=", $filter['date_from']);
                                })/*
                              ->where('ledgers.id','>=',30001)     
                              ->where('ledgers.id','<=',40000) */
                              ->groupBy('ledgers.id')
                              ->orderBy('ledgers.name'); 

        
        $query = AppUtils::searchIndex($request, $query);

        if(isset($filter['ledger_type']['id']))
        {
            $query->where('ledgers.id', "=", $filter['ledger_type']['id']);
        }

        if(isset($filter['account_type']))
        {
            $query->where('ledgers.account_type_id', "=", $filter['account_type']['id']);
        }

        $suppress_zero_value = isset($filter['suppress_zero_value'])?$filter['suppress_zero_value'] : 0;
       
        if($suppress_zero_value == 1)
        {
                $query->havingRaw('(ledgers.opening_value_cr - ledgers.opening_value_dr)+(ifnull(sum(day_books.cash_credit),0)-ifnull(sum(day_books.cash_debit),0)) > 0')
                      ->orHavingRaw('(ledgers.opening_value_dr - ledgers.opening_value_cr)+(ifnull(sum(day_books.cash_debit),0)-ifnull(sum(day_books.cash_credit),0)) > 0');
        }            

        $totalRows = $query->get($fields)->count();//$query->count();

        $total_sum_values = array();
        //echo $query->toSql($fields);

        $show_toal = isset($request->show_toal) ? $request->show_toal : 0;
        if($show_toal == 1)
        {
            $total_sum_values['total_cash_cr'] = number_format(collect($query->get($fields))->sum(function ($item) {
                  $value = 0;
                 
                     $value = $item->cash_credit;
                
                  return $value;
            }), 2, ".", "");
            $total_sum_values['total_cash_dr'] = number_format(collect($query->get($fields))->sum(function ($item) {
                  $value = 0;
                  
                     $value = $item->cash_debit;
               
                  return $value;
            }), 2, ".", "");
        }
        //$total_sum_values = $query->get($fields_test);
                
        //dd($total_sum_values);
        
        //Here we take record per page for html page
        if(!$request->has("exclude_pagination") && $request->exclude_pagination == false)
        {
            $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);
        }

        $result     = $query->get($fields);
        /*Log::info("Data Fetch Ended");
        //Year End Process
        try{
            DB::beginTransaction();
            $i= 0;
            foreach ($result as $item) {     
                $i = $i+1;       
                $rs = Ledger::find($item['id']);
                $rs->opening_value = ($item['cash_credit'] > 0) ? $item['cash_credit'] : $item['cash_debit'];
                if(($item['cash_credit'] > 0))
                    $rs->cash_crdr_id = 1;
                if($item['cash_debit'] >0) 
                    $rs->cash_crdr_id = 2;            
                $rs->opening_value_cr = ($item['cash_credit'] > 0) ? $item['cash_credit'] : 0;
                $rs->opening_value_dr = ($item['cash_debit'] > 0) ? $item['cash_debit'] : 0;                
                $rs->save();
                Log::info($i." out of ".count($result));
            }
            DB::commit();
        }
        catch(Exception $e){
            Log::info($e);
                DB::rollback();
            }*/

        return array(   
            'index'         => $result,
            'totalRows'     => $totalRows,
            'total_sum_values'     => $total_sum_values,
            'filterParameters'    => $filter,
        ); 

    }


    public function doTrialBalanceDetail($request, $print_flag=0)
    {
        $filter = $request->filterParameters;
        //dd($filter);

        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;
        $sort           = $request->Sort;

        $opn_fields = array('ledgers.id', 'ledgers.name', 'account_types.name as account_type_name', 'ledgers.opening_value_cr', 'ledgers.opening_value_dr', DB::raw('true as setActive'), 
                        DB::raw('(case WHEN((ledgers.opening_value_cr - ledgers.opening_value_dr)+(IFNULL(sum(day_books.cash_credit),0)-IFNULL(sum(day_books.cash_debit),0))) > 0 THEN (ledgers.opening_value_cr - ledgers.opening_value_dr)+(IFNULL(sum(day_books.cash_credit),0)-IFNULL(sum(day_books.cash_debit),0)) ELSE 0.00 END)  as cash_credit'),
                        DB::raw('(case WHEN((ledgers.opening_value_dr - ledgers.opening_value_cr)+(IFNULL(sum(day_books.cash_debit),0)-IFNULL(sum(day_books.cash_credit),0))) > 0 THEN (ledgers.opening_value_dr - ledgers.opening_value_cr)+(IFNULL(sum(day_books.cash_debit),0)-IFNULL(sum(day_books.cash_credit),0)) ELSE 0.00 END)  as cash_debit'));

        

        $opn_query      = Ledger::leftJoin('account_types', 'account_types.id', '=', 'ledgers.account_type_id')
                              ->leftJoin('day_books', function($join) use ($filter) {
                                    $join->on("day_books.from_ledger_id","=","ledgers.id")
                                        ->where("day_books.transaction_date","<", $filter['date_from']);
                                })     
                              ->where('ledgers.id', '=', $filter['ledger_id']) 
                              ->orderBy('ledgers.name'); 

        $opn_result     = $opn_query->get($opn_fields);
        
        $opening_values = array();

        $opening_values['cash_credit'] = $opn_result[0]['cash_credit'];
        $opening_values['cash_debit'] = $opn_result[0]['cash_debit'];

        if($print_flag==1)
            $fields = array('ledgers.id as ledger_id', 'ledgers.name', 'day_books.transaction_id', 'day_books.transaction_name', 'day_books.transaction_date', 'day_books.id', 'day_books.cash_credit', 'day_books.cash_debit',  DB::raw('true as setActive'));
        else
            $fields = array('ledgers.id as ledger_id', 'ledgers.name', 'day_books.transaction_id', 'day_books.transaction_name', 'day_books.transaction_date', 'day_books.id', 'day_books.cash_credit', 'day_books.cash_debit',  DB::raw('true as setActive'));

        $from_date = $filter['date_from'];
        $to_date   = $filter['date_to']; 

        $query      = DayBook::leftjoin('ledgers', 'ledgers.id', '=', 'day_books.to_ledger_id') 
                              ->where('day_books.from_ledger_id', '=', $filter['ledger_id'])   
                              ->WhereBetween('transaction_date', [$from_date, $to_date]);
                              // ->orderBy('transaction_date','ASC')
                              // ->orderBy('transaction_id','ASC');

        if(isset($sort)){
            if($sort == 1){
               $query      =  $query->orderBy('transaction_date',"Desc");
            }
            else if($sort == 0){
                $query      =  $query->orderBy('transaction_date');
            }  
            else if($sort == 3){
               $query      =  $query->orderBy('transaction_id',"Desc");
            }
            else if($sort == 2){
                $query      =  $query->orderBy('transaction_id');
            }         
        }
        else{
            $query      =  $query->orderBy('transaction_date')->orderBy('transaction_id');
        }

        
        

        $query = AppUtils::searchIndex($request, $query);
        
        $cash_credit = $opening_values['cash_credit'] + number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
              $value = $item->cash_credit;
            
              return $value;
        }), 2, ".", "");
        $cash_debit = $opening_values['cash_debit'] + number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
              $value = $item->cash_debit;
           
              return $value;
        }), 2, ".", "");


        $transaction_cash_credit = $cash_credit - $opening_values['cash_credit'];
        $transaction_cash_debit  = $cash_debit - $opening_values['cash_debit'];


        //dd($cash_debit);

        $closing_values = array();

        $closing_values['cash_credit'] = (($cash_credit) - ($cash_debit) > 0) ? number_format(($cash_credit) - ($cash_debit), 2, ".", "") : number_format(0, 2, ".", "");

        $closing_values['cash_debit'] = (($cash_debit) - ($cash_credit) > 0) ? number_format(($cash_debit) - ($cash_credit), 2, ".", "") : number_format(0, 2, ".", "");        


        $total_values = array();

        $total_values['cash_credit'] = (($transaction_cash_credit) - ($transaction_cash_debit) > 0) ? number_format(($transaction_cash_credit) - ($transaction_cash_debit), 2, ".", "") : number_format(0, 2, ".", ""); //($opening_values['cash_credit'] +

        $total_values['cash_debit'] =  (($transaction_cash_debit) - ($transaction_cash_credit) > 0) ? number_format(($transaction_cash_debit) - ($transaction_cash_credit), 2, ".", "") : number_format(0, 2, ".", "");  //$opening_values['cash_debit'] +
        
        $transaction_values = array();
        $transaction_values['cash_credit'] = number_format(($transaction_cash_credit), 2, ".", "");
        $transaction_values['cash_debit'] =  number_format(($transaction_cash_debit), 2, ".", "");
        
        //Here we take count of records for pagination in frontend html page
        $totalRows = $query->get($fields)->count();

        //Here we take record per page for html page

        if(!$request->has("exclude_pagination") && $request->exclude_pagination == false)
        {

        $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);
        }

        $result     = $query->get($fields);
        //$result_data     = $query->get($fields_data);
        //dd($curPage);

        return array('index'              => $result,                     
                     'totalRows'          => $totalRows,
                     'opening_values'     => $opening_values,
                     'transaction_values' => $transaction_values,
                     'total_values'       => $total_values,
                     'closing_values'     => $closing_values,
                     'filterParameters'   => $filter,
                  );        
    }

   
    public function doCustomerBalanceList($request)
    {

        $filter = $request->filterParameters;

        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;
                 
        //opening balance
        $cash_opn = "(IFNULL(ledgers.opening_value_dr,0) - IFNULL(ledgers.opening_value_cr, 0) + IFNULL(sum(day_books.cash_debit), 0) - IFNULL(sum(day_books.cash_credit), 0))";

        //closing balance
        $cash_cls = "(IFNULL(day_book.cash_debit, 0) - IFNULL(day_book.cash_credit, 0))";

        $fields = array(DB::raw("ledgers.id, ledgers.name, ledgers.opening_value_cr, ledgers.opening_value_dr, 0 as cash_opening, 0 as cash_credit, 0 as cash_debit, 0 as cash_closing, true as setActive, {$cash_opn} as cash_opening, ({$cash_opn}+{$cash_cls}) as cash_closing, IFNULL(day_book.cash_credit, 0) as cash_credit, IFNULL(day_book.cash_debit, 0) as cash_debit"));   
    

        $condition = "(transaction_date BETWEEN '{$filter['date_from']}' AND '{$filter['date_to']}')";

        $daybook_query = DB::raw("(SELECT from_ledger_id, transaction_date, SUM(cash_credit) AS cash_credit, SUM(cash_debit) AS cash_debit  FROM  day_books  where {$condition}  GROUP  BY 1) day_book");

        $query      = Ledger::leftjoin('day_books', function($join) use ($filter) {
                                 $join->on("day_books.from_ledger_id","=","ledgers.id")
                                ->where("day_books.transaction_date","<", $filter['date_from']);
                            })

                            ->leftjoin($daybook_query, function($join) use ($filter) {
                                 $join->on("day_book.from_ledger_id","=","ledgers.id");
                            })
                            ->where('ledgers.account_type_id', '=', 3) 
                            ->groupBy('ledgers.id')
                            ->orderBy('ledgers.name');

                   
        $query = AppUtils::searchIndex($request, $query); 
                           
        $result     = $query->get($fields);

        $suppress_zero_value = isset($filter['suppress_zero_value']) ? $filter['suppress_zero_value'] : 0;
       
        if($suppress_zero_value == 1)
        {
                $query->havingRaw('(IFNULL(ledgers.opening_value_dr,0) - IFNULL(ledgers.opening_value_cr, 0) + IFNULL(sum(day_books.cash_debit), 0) - IFNULL(sum(day_books.cash_credit), 0)) != 0')
                      ->orHavingRaw('(IFNULL(sum(day_book.cash_credit), 0)) > 0')
                      ->orHavingRaw('(IFNULL(sum(day_book.cash_debit), 0)) > 0');
        }   
        
                    
        $totalRows = $query->get($fields)->count();

        $total_sum_values = array();
        //echo $query->toSql($fields);
        $total_sum_values['cash_opening'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
             
                 $value = $item->cash_opening;
            
              return $value;
        }), 2, ".", "");
        $total_sum_values['cash_credit'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
              
                 $value = $item->cash_credit;
           
              return $value;
        }), 2, ".", "");

        $total_sum_values['cash_debit'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
             
                 $value = $item->cash_debit;
            
              return $value;
        }), 2, ".", "");
        $total_sum_values['cash_closing'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
              
                 $value = $item->cash_closing;
           
              return $value;
        }), 2, ".", "");

                       
        //Here we take record per page for html page
        if(!$request->has("exclude_pagination") && $request->exclude_pagination == false)
        {
            $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);
        }

        $result     = $query->get($fields);
 
        return array(   
            'index'         => $result,
            'totalRows'     => $totalRows,
            'total_sum_values'     => $total_sum_values,
            'filterParameters'        =>$filter,
        ); 

    }  


    public function doShowCustomerBalanceList($request)
    {

        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;
                 
         
        $fields = array('ledgers.id as ledger_id', 'ledgers.name','day_books.transaction_id', 'day_books.transaction_name', 'day_books.transaction_date', 'day_books.id', 'day_books.cash_credit', 'day_books.cash_debit',  DB::raw('true as setActive'));
 
        $query      = DayBook::leftjoin('ledgers', 'ledgers.id', '=', 'day_books.from_ledger_id')
                              ->orderBy('transaction_date')
                              ->orderBy('transaction_id')
                              ->where('ledgers.id',$request->id);
         
         if($request->agent ==1)
            $query->where('ledgers.account_type_id', '=', 10);
         else
            $query->where('ledgers.account_type_id', '=', 3);

         if($request->show_billtotal ==1)
         {
            $date = date_create($request->date);
 
            date_add($date, date_interval_create_from_date_string("6 days"));
 
            $date_to = date_format($date, "Y-m-d");

             $query->where("day_books.transaction_date",">=", $request->date)
                    ->where("day_books.transaction_date","<=", $date_to)
                    ->whereIn("day_books.transaction_name",['CUSTOMER BILL','PAYMENT']);
         }
         else if($request->show_cashpaid ==1)
         {
            $date = date_create($request->date);
 
            date_add($date, date_interval_create_from_date_string("6 days"));
 
            $date_to = date_format($date, "Y-m-d");
 
             $query->where("day_books.transaction_date",">=", $request->date)
                    ->where("day_books.transaction_date","<=", $date_to)
                    ->where("day_books.transaction_name",'=','RECEIPT');
         }                     
         else
         {
            $query->where("day_books.transaction_date","=", $request->date)
                  ->whereIn("day_books.transaction_name",['CUSTOMER BILL','PAYMENT']);
         }                     
 
                   
        $query = AppUtils::searchIndex($request, $query); 
                           
        $result     = $query->get($fields);

 
                    
        $totalRows = $query->get($fields)->count();

        $total_sum_values = array();
        //echo $query->toSql($fields);
 
        $total_sum_values['cash_credit'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
              
                 $value = $item->cash_credit;
           
              return $value;
        }), 2, ".", "");

        $total_sum_values['cash_debit'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
             
                 $value = $item->cash_debit;
            
              return $value;
        }), 2, ".", "");
 
                       
        //Here we take record per page for html page
        if(!$request->has("exclude_pagination") && $request->exclude_pagination == false)
        {
            $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);
        }

        $result     = $query->get($fields);
 
        return array(   
            'index'         => $result,
            'totalRows'     => $totalRows,
            'total_sum_values'     => $total_sum_values,
            
        ); 

    }  

    public function doFarmerBalanceList($request)
    {

        $filter = $request->filterParameters;

        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;
                 
        //opening balance
        $cash_opn = "(IFNULL(ledgers.opening_value_dr,0) - IFNULL(ledgers.opening_value_cr, 0) + IFNULL(sum(day_books.cash_debit), 0) - IFNULL(sum(day_books.cash_credit), 0))";

        //closing balance
        $cash_cls = "(IFNULL(day_book.cash_debit, 0) - IFNULL(day_book.cash_credit, 0))";

        $fields = array(DB::raw("ledgers.id, ledgers.name, ledgers.opening_value_cr, ledgers.opening_value_dr, 0 as cash_opening, 0 as cash_credit, 0 as cash_debit, 0 as cash_closing, true as setActive, {$cash_opn} as cash_opening, ({$cash_opn}+{$cash_cls}) as cash_closing, IFNULL(day_book.cash_credit, 0) as cash_credit, IFNULL(day_book.cash_debit, 0) as cash_debit"));   
    

        $condition = "(transaction_date BETWEEN '{$filter['date_from']}' AND '{$filter['date_to']}')";

        $daybook_query = DB::raw("(SELECT from_ledger_id, transaction_date, SUM(cash_credit) AS cash_credit, SUM(cash_debit) AS cash_debit  FROM  day_books  where {$condition}  GROUP  BY 1) day_book");

        $query      = Ledger::leftjoin('day_books', function($join) use ($filter) {
                                 $join->on("day_books.from_ledger_id","=","ledgers.id")
                                ->where("day_books.transaction_date","<", $filter['date_from']);
                            })

                            ->leftjoin($daybook_query, function($join) use ($filter) {
                                 $join->on("day_book.from_ledger_id","=","ledgers.id");
                            })
                            ->leftjoin('groups','groups.id','=','ledgers.group_id')
                            ->where('ledgers.account_type_id', '=', 5) 
                            ->groupBy('ledgers.id')
                            ->orderBy('ledgers.name');
        
        if(isset($filter['group']))
        {
             $query->where('ledgers.group_id','=',$filter['group']['id']);
        }
                   
        $query = AppUtils::searchIndex($request, $query); 
                           
        $result     = $query->get($fields);

        $suppress_zero_value = isset($filter['suppress_zero_value']) ? $filter['suppress_zero_value'] : 0;
       
        if($suppress_zero_value == 1)
        {
                $query->havingRaw('(IFNULL(ledgers.opening_value_dr,0) - IFNULL(ledgers.opening_value_cr, 0) + IFNULL(sum(day_books.cash_debit), 0) - IFNULL(sum(day_books.cash_credit), 0)) != 0')
                      ->orHavingRaw('(IFNULL(sum(day_book.cash_credit), 0)) > 0')
                      ->orHavingRaw('(IFNULL(sum(day_book.cash_debit), 0)) > 0');
        }   
        
                    
        $totalRows = $query->get($fields)->count();

        $total_sum_values = array();
        //echo $query->toSql($fields);
        $total_sum_values['cash_opening'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
             
                 $value = $item->cash_opening;
            
              return $value;
        }), 2, ".", "");
        $total_sum_values['cash_credit'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
              
                 $value = $item->cash_credit;
           
              return $value;
        }), 2, ".", "");

        $total_sum_values['cash_debit'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
             
                 $value = $item->cash_debit;
            
              return $value;
        }), 2, ".", "");
        $total_sum_values['cash_closing'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
              
                 $value = $item->cash_closing;
           
              return $value;
        }), 2, ".", "");

                       
        //Here we take record per page for html page
        if(!$request->has("exclude_pagination") && $request->exclude_pagination == false)
        {
            $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);
        }

        $result     = $query->get($fields);
 
        return array(   
            'index'         => $result,
            'totalRows'     => $totalRows,
            'total_sum_values'     => $total_sum_values,
            'filterParameters'        =>$filter,
        ); 

    }


    public function doCustomerCollectionList($request)
    {
        $filter = $request->filterParameters;

        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $fields = array('ledgers.id', 'ledgers.name', 'account_types.name as account_type_name', 'ledgers.opening_value_cr', 'ledgers.opening_value_dr', DB::raw('true as setActive'), 
                        DB::raw('(case WHEN((ledgers.opening_value_cr - ledgers.opening_value_dr)+(ifnull(sum(day_books.cash_credit),0)-ifnull(sum(day_books.cash_debit),0))) > 0 THEN (ledgers.opening_value_cr - ledgers.opening_value_dr)+(ifnull(sum(day_books.cash_credit),0)-ifnull(sum(day_books.cash_debit),0)) ELSE 0.00 END)  as cash_credit'),
                        DB::raw('(case WHEN((ledgers.opening_value_dr - ledgers.opening_value_cr)+(ifnull(sum(day_books.cash_debit),0)-ifnull(sum(day_books.cash_credit),0))) > 0 THEN (ledgers.opening_value_dr - ledgers.opening_value_cr)+(ifnull(sum(day_books.cash_debit),0)-ifnull(sum(day_books.cash_credit),0)) ELSE 0.00 END)  as cash_debit'));

        

        $query      = Ledger::leftJoin('account_types', 'account_types.id', '=', 'ledgers.account_type_id')
                              ->leftJoin('day_books', function($join) use ($filter) {
                                    $join->on("day_books.from_ledger_id","=","ledgers.id")
                                        ->where("day_books.transaction_date","<=", $filter['date_from']);
                                }) 
                              ->where('ledgers.account_type_id', '=', 3) 
                              ->groupBy('ledgers.id')
                              ->havingRaw('(ledgers.opening_value_dr - ledgers.opening_value_cr)+(ifnull(sum(day_books.cash_debit),0)-ifnull(sum(day_books.cash_credit),0)) > 0')
                              ->orderBy('ledgers.name'); 

        
        $query = AppUtils::searchIndex($request, $query);

        if(isset($filter['group']))
        {
            $query->where('ledgers.group_id', "=", $filter['group']['id']);
        }

        
        $totalRows = $query->get($fields)->count();//$query->count();

        $total_sum_values = array();
        //echo $query->toSql($fields);
        $total_sum_values['total_cash_cr'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
             
                 $value = $item->cash_credit;
            
              return $value;
        }), 2, ".", "");
        $total_sum_values['total_cash_dr'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
              
                 $value = $item->cash_debit;
           
              return $value;
        }), 2, ".", "");

        //Here we take record per page for html page
        if(!$request->has("exclude_pagination") && $request->exclude_pagination == false)
        {
            $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);
        }

        $result     = $query->get($fields);

        return array(   
            'index'         => $result,
            'totalRows'     => $totalRows,
            'total_sum_values'     => $total_sum_values,
            'filterParameters' =>$filter,
        ); 

    }

    public function doCustomerWeeklyStatement($request)
    {

        $filter = $request->filterParameters;

        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $agent = $request->agent;
                 
        //opening balance
        $cash_opn = "(IFNULL(ledgers.opening_value_dr,0) - IFNULL(ledgers.opening_value_cr, 0) + IFNULL(sum(day_books.cash_debit), 0) - IFNULL(sum(day_books.cash_credit), 0))";

        $date =  $filter['date_from'];

 

        $fields = array(DB::raw("ledgers.id, ledgers.name as customer_name, ledgers.opening_value_cr, ledgers.opening_value_dr, 0 as cash_opening, 0 as date1, 0 as date2, 0 as date3, 0 as date4, 0 as date5, 0 as date6, 0 as date7, 0 as cash_closing, 0 as bill_total, 0 as cash_paid, 0 as cur_balance, true as setActive, {$cash_opn} as cash_opening,   '$date' as date_from"));   
    

        $condition = "(transaction_date BETWEEN '{$filter['date_from']}' AND '{$filter['date_to']}')";

        $daybook_query = DB::raw("(SELECT from_ledger_id, transaction_date, SUM(cash_credit) AS cash_credit, SUM(cash_debit) AS cash_debit  FROM  day_books  where {$condition}  GROUP  BY 1) day_book");

        $query      = Ledger::leftjoin('day_books', function($join) use ($filter) {
                                 $join->on("day_books.from_ledger_id","=","ledgers.id")
                                ->where("day_books.transaction_date","<", $filter['date_from']);
                            })

                            ->leftjoin($daybook_query, function($join) use ($filter) {
                                 $join->on("day_book.from_ledger_id","=","ledgers.id");
                            })
                            ->groupBy('ledgers.id')
                            ->orderBy('ledgers.name');
         if($agent ==1)
           $query->where('ledgers.account_type_id', '=', 10);
         else
           $query->where('ledgers.account_type_id', '=', 3);


         if(isset($filter['customer_ledger']))
         {

            $query->where('ledgers.id',$filter['customer_ledger']['id']);
         }                   

                   
        $query = AppUtils::searchIndex($request, $query); 
                           
                    
        $totalRows = $query->get($fields)->count();

        $total_sum_values = array();
 
        $total_sum_values['cash_opening'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
             
                 $value = $item->cash_opening;
            
              return $value;
        }), 2, ".", "");
        $total_sum_values['date1'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
              
                 $value = $item->date1;
           
              return $value;
        }), 2, ".", "");

        $total_sum_values['date2'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
             
                 $value = $item->date2;
            
              return $value;
        }), 2, ".", "");
        $total_sum_values['date3'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
              
                 $value = $item->date3;
           
              return $value;
        }), 2, ".", "");

        $total_sum_values['date4'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
              
                 $value = $item->date4;
           
              return $value;
        }), 2, ".", "");

        $total_sum_values['date5'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
             
                 $value = $item->date5;
            
              return $value;
        }), 2, ".", "");
        $total_sum_values['date6'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
              
                 $value = $item->date6;
           
              return $value;
        }), 2, ".", "");
        $total_sum_values['date7'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
              
                 $value = $item->date7;
           
              return $value;
        }), 2, ".", "");
        $total_sum_values['bill_total'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
             
                 $value = $item->bill_total;
            
              return $value;
        }), 2, ".", "");
        $total_sum_values['cash_paid'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
              
                 $value = $item->cash_paid;
           
              return $value;
        }), 2, ".", "");
        $total_sum_values['cur_balance'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = 0;
              
                 $value = $item->cur_balance;
           
              return $value;
        }), 2, ".", "");

                       
        //Here we take record per page for html page
        if(!$request->has("exclude_pagination") && $request->exclude_pagination == false)
        {
            $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);
        }

        $result     = $query->get($fields);
 
        return array(   
            'index'         => $result,
            'totalRows'     => $totalRows,
            'total_sum_values'  => $total_sum_values,
            'filterParameters'  =>$filter,
        ); 

    }  

      public function doReportExcel($request)
      {
         $this->excludePagination = true;
       
        $result = $this->doTrialBalance($request);
        
        $totalValue  = $result['total_sum_values'];
        $filter = $result['filterParameters'];
        $result = $result['index'];
        
   
    
        Excel::create('trial_balance', function($excel) use ($result,  $filter, $totalValue , $request){

            $excel->sheet('Records', function($sheet) use ($result, $filter, $totalValue, $request){
     
                //$row_header = array("Purchase Report");
                //$sheet->row(1, $row_header);
                $sheet->setWidth('A', 5);
                 
                $row = 1;
                $col = 0;
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Trial Balance Report");

                //$sheet->mergeCells('A1:F1');

                $sheet->row(1, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
            
               $sheet->cells('B5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
                $sheet->cells('C5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('D5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('E5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('F5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
              
                 
           
                $row = $row + 2;
                $search_data = "";

               if(!empty($filter['date_from']))
                {
                    $search_data .= ' Date : ' .(date('d-m-Y', strtotime($filter['date_from'])).","); 
                }

                if(!empty($filter['ledger_type']['name']))
                {
                    
                   $search_data .= ' Ledger : ' .$filter['ledger_type']['name'].",";
                   
                }

                if(!empty($filter['account_type']['name']))
                {
                    
                   $search_data .= ' Ledger Type : ' .$filter['account_type']['name'].",";
                   
                }

                $search_data = rtrim($search_data,',');

              if(!empty($search_data))
               {
                $col = 0;
                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });   
                $sheet->setCellValueByColumnAndRow($col,$row,$search_data);
               }

                $row = $row + 2;
                $col =  1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });  
                $sheet->setWidth('B', 8); 
                $sheet->setCellValueByColumnAndRow($col,$row,"S.No");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                }); 
                 $sheet->setWidth('C', 30);                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Name");

                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('left');
                });  
                $sheet->setWidth('D', 25);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Ledger Group");
                
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });     
                $sheet->setWidth('E', 14);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Cash Cr");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });  
                $sheet->setWidth('F', 14);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"Cash Dr");

      
                $sheet->row($row, function($cell){
                   $cell->setFontSize(12);
                   $cell->setFontWeight('bold'); 
                });
                
                 $sheet->cell('E'.$row.':F'.$row,function($cell){
                    $cell->setAlignment('right');    
                    $cell->setFontSize(12);
                    $cell->setFontWeight('bold');            
                });
                       
                $s_no = 1;
                $row = $row + 1;   
                $total_array = array();
                foreach($result as $key=>$data){
                    $col = 1; 
                    $sheet->cells($row, function($cells) {
                           $cells->setAlignment('left');
                        });

                    $sheet->setCellValueByColumnAndRow($col,$row,$s_no);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['name']);
                    
                             
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['account_type_name']);

                     $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['cash_credit']); 

                     $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['cash_debit']); 
                    
         

                    $sheet->setColumnFormat(array(    
                         'E'.$row => '0.00', 'F'.$row => '0.00',
                    ));

               if(!array_key_exists("cash_credit", $total_array)) $total_array['cash_credit'] = 0;
                $total_array['cash_credit'] += isset($data['cash_credit'] ) ? $data['cash_credit']: 0;

                if(!array_key_exists("cash_debit", $total_array)) $total_array['cash_debit'] = 0;
                $total_array['cash_debit'] += isset($data['cash_debit'] ) ? $data['cash_debit'] : 0;

                $row++;
                $s_no++;                    
                }
                $col = 1;  
                $row = $row + 1;
                $sheet->row($row, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
            
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Total");

                $sheet->cells("B$row:F$row", function($cells){
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                });
 
                $col = $col + 3;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$total_array['cash_credit']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$total_array['cash_debit']);
               
                 $sheet->setColumnFormat(array(    
                         'E'.$row => '0.00', 'F'.$row => '0.00',
                    ));
                  
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/trial_balance.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'trial_balance', $contents);

        return Response::json(array('path' => $file_path));  

     }

     public function doReportDetailExcel($request)
    {
       $this->excludePagination = true;
       
        $result = $this->doTrialBalanceDetail($request);
  
       
        $filter = $request->filterParameters;
        $opening_values = $result['opening_values'];
        $closing_values = $result['closing_values'];
        $totalValues = $result['total_values'];
        $transactionValues = $result['transaction_values'];
        $result = $result['index'];
       

        Excel::create('trialbalance_detail', function($excel) use ($result, $filter,$opening_values,$closing_values, $totalValues, $transactionValues, $request){

            $excel->sheet('Records', function($sheet) use ($result, $filter,$opening_values,$closing_values, $totalValues, $transactionValues,$request){
            $sheet->setWidth('A', 5);

                $row = 1;
                $col = 0;
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Trial Balance of ".$filter['ledger_name']);

                //$sheet->mergeCells('A1:F1');

                $sheet->row(1, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });

               $sheet->cells('B6', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('C6', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('D6', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('E6', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
                $sheet->cells('F6', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
              
               $sheet->cells('G6', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('H6', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
 
                            
                $row = $row + 2;
                $col = 0;
                $col = $col + 1; 
                $sheet->setCellValueByColumnAndRow($col,$row,'From: '.date('d-m-Y', strtotime($filter['date_from'])).' To: '.date('d-m-Y', strtotime($filter['date_to']))); 

                $row = $row + 2;
                $col = 0;
                $col = $col + 1; 
                //$sheet->cells("B$row:H$row", function($cells){
                // $cells->setBorder('thin', 'thin', 'thin', 'thin');
                //  });  

               // $col =  $col;  
                //$sheet->cells($row, function($cells) {
                   // $cells->setAlignment('Right');
                //});                  
                //$sheet->setCellValueByColumnAndRow($col,$row,$company);

                $col =  $col +4;  
                $sheet->cells('F'.$row, function($cells) {
                    $cells->setAlignment('right');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Opening");
               
   
                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$opening_values['cash_credit']);

                 $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$opening_values['cash_debit']);

                $sheet->row($row , function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
                $sheet->setColumnFormat(array(    
                        'G'.$row.':'.'H'.$row => '0.00'
                    ));
                //$sheet->setCellValueByColumnAndRow($col,$row,$filter['search_string']); 

                $row = $row + 1;
                 
                $col = 1;  
                $sheet->setWidth('B', 8);  
                $sheet->setCellValueByColumnAndRow($col,$row,"S.No");

                $col = $col + 1; 
                $sheet->setWidth('C', 12);                     
                $sheet->setCellValueByColumnAndRow($col,$row,"Date");
                $col = $col + 1; 
                $sheet->setWidth('D', 40);                     
                $sheet->setCellValueByColumnAndRow($col,$row,"Transaction");
                $col = $col + 1; 
                $sheet->setWidth('E', 10);                     
                $sheet->setCellValueByColumnAndRow($col,$row,"No");
                $col = $col + 1; 
                $sheet->setWidth('F', 40);                     
                $sheet->setCellValueByColumnAndRow($col,$row,"Name");
 
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                }); 
                $sheet->setWidth('G', 15);                   
                $sheet->setCellValueByColumnAndRow($col,$row,"Cash Cr");
                
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });  
                $sheet->setWidth('H', 15);                 
                $sheet->setCellValueByColumnAndRow($col,$row,"Cash Dr");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                 
                 

                $sheet->row(2, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
                $sheet->cell('B'.$row.':F'.$row,function($cell){
                    $cell->setAlignment('left');    
                    $cell->setFontSize(12);
                    $cell->setFontWeight('bold');            
                });

                $sheet->cell('G'.$row.':H'.$row,function($cell){
                    $cell->setAlignment('right');    
                    $cell->setFontSize(12);
                    $cell->setFontWeight('bold');            
                });
           
                $s_no = 1;
                $row = $row + 1;   
                foreach($result as $key=>$data){
                    $col = 1; 
                    
                    $sheet->cells($row, function($cells) {
                            $cells->setAlignment('left');
                        });

                    $sheet->setCellValueByColumnAndRow($col,$row,$s_no);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['transaction_date'])));

                    $col = $col + 1;       
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['transaction_name']);
                    
                    $col = $col + 1;       
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['transaction_id']);

                    $col = $col + 1;       
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['name']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['cash_credit']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['cash_debit']);

                     
                    $sheet->setColumnFormat(array(    
                        'G'.$row.':'.'H'.$row => '0.00'
                    ));

                $row++;
                $s_no++;                    
                }
                $col = 1;  
                $row = $row + 1;

                $rowf=$row;
               // $sheet->setBorder('B'.$row.':'.'H'.$row, 'thin');
               // $sheet->cells($row, function($cells) {
                  //  $cells->setAlignment('Left');
               // });                  
                //$sheet->setCellValueByColumnAndRow($col,$row,"Total");


                $col =  $col +4;  
                $sheet->cells('F'.$row, function($cells) {
                    $cells->setAlignment('right');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Transaction Total");
               
   
                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$transactionValues['cash_credit']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$transactionValues['cash_debit']);

                $sheet->row($row , function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
                $sheet->setColumnFormat(array(    
                        'G'.$row.':'.'H'.$row => '0.00'
                    ));

                $row = $row + 1;
                $col =0; 
                $col =  $col +5;  
                $sheet->cells('F'.$row, function($cells) {
                    $cells->setAlignment('right');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Current Balance");
               
   
                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$totalValues['cash_credit']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$totalValues['cash_debit']);

                $sheet->row($row , function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
                $sheet->setColumnFormat(array(    
                        'G'.$row.':'.'H'.$row => '0.00'
                    ));

                $row = $row + 1;
                $col =0; 
                $col =  $col +5;  
                $sheet->cells('F'.$row, function($cells) {
                    $cells->setAlignment('right');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Closing");
               
   
                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$closing_values['cash_credit']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$closing_values['cash_debit']);


                $sheet->row($row , function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
                $sheet->setColumnFormat(array(    
                        'G'.$row.':'.'H'.$row => '0.00'
                    ));

               $rowl=$row;

               $sheet->cells('B'. $rowf.':'.'H'.$rowl, function($cells) {

                $cells->setBorder('thin','thin','thin','thin');
                

                });
 
               
                  
            });

        //})->download('xlsx');        
        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/trialbalance_detail.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'trialbalance_details', $contents);

        return Response::json(array('path' => $file_path));  

    }  


    public function doReportPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        //$class_name = "App\\Libraries\\Tenant\\Practice_1\\Pdf\\Reports\\TrialBalance";

        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\TrialBalance";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\TrialBalance";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;

        $rs        = $this->doTrialBalance($request);
        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs['index'];

        $fpdf->filter = $request->filterParameters;
        $fpdf->rsTenantDetails = $rsTenantDetails;
        

        $fpdf->AliasNbPages();
        //$fpdf->AddPage();
        // $fpdf->AddPage();

        $fpdf->AddPage('P');
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/trial_balance", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }

    public function doReportDetailPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\TrialBalanceDetail";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\TrialBalanceDetail";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doTrialBalanceDetail($request, 1);
        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs                 = $rs['index'];
        $fpdf->rsclosing_values   = $rs['closing_values'];
        $fpdf->rsopening_values   = $rs['opening_values'];
        $fpdf->rstotal_values     = $rs['total_values'];
        $fpdf->transaction_values = $rs['transaction_values'];

        $fpdf->filter = $request->filterParameters;
       
        $fpdf->rsTenantDetails = $rsTenantDetails;

        $fpdf->AliasNbPages();
        $fpdf->AddPage('P');
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/trial_balance_detail", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }  

    public function doCustomerWeeklyStatementPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\CustomerWeeklyStatement";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\CustomerWeeklyStatement";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doCustomerWeeklyStatement($request, 1);
        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs                 = $rs['index'];
        $fpdf->rsTotal            = $rs['total_sum_values'];

        $fpdf->filter             = $request->filterParameters;
       
        $fpdf->rsTenantDetails = $rsTenantDetails;
        $fpdf->agent = $request->agent;

        $fpdf->AliasNbPages();
        $fpdf->AddPage('L');
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/customer_weekly_statement", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }

    public function doShowCustomerBalanceListPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\CustomerBalanceDetailReport";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\CustomerBalanceDetailReport";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doShowCustomerBalanceList($request, 1);
        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs                 = $rs['index'];
        $fpdf->rsTotal            = $rs['total_sum_values'];

        $fpdf->filter             = $request->filterParameters;
       
        $fpdf->rsTenantDetails = $rsTenantDetails;

        $fpdf->agent = $request->agent;

        $fpdf->AliasNbPages();
        $fpdf->AddPage('P');
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/customer_balance_detail_report", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    } 

    public function doCustomerWeeklyStatementExcel($request)
    {

         $this->excludePagination = true;
       
        $result = $this->doCustomerWeeklyStatement($request);
        
        
      
        $totalValue  = $result['total_sum_values'];
     
        $filter = $result['filterParameters'];

        $result = $result['index'];

        $rsGeneralSettings  = $this->generalSettingRepo->index(0);         
        $rsGeneralSettings = $rsGeneralSettings['index'];
     
        Excel::create('customer_weekly_statement', function($excel) use ($result, $rsGeneralSettings,  $filter, $totalValue , $request){

            $excel->sheet('Records', function($sheet) use ($result, $rsGeneralSettings, $filter, $totalValue, $request){
     
                //$row_header = array("Purchase Report");
                //$sheet->row(1, $row_header);
                $sheet->setWidth('A', 5);

                $agent = $request->agent;
                 
                $row = 1;
                $col = 0;
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });  
                if($agent ==0)                          
                   $sheet->setCellValueByColumnAndRow($col,$row,"Customer Weekly Statement Report");
                if($agent ==1)                          
                   $sheet->setCellValueByColumnAndRow($col,$row,"Agent Weekly Statement Report");

                //$sheet->mergeCells('A1:F1');

                $sheet->row(1, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
            
               $sheet->cells('B5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('C5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('D5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('E5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('F5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               
               $sheet->cells('G5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('H5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('I5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('J5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('K5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

                if($agent ==0)
                {

                   $sheet->cells('L5', function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });

                   $sheet->cells('M5', function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });

                   $sheet->cells('N5', function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
                }
                 
 
                $row = $row + 2;

                 $search_data ="";

                if(!empty($filter['date_from']))
                {
                    
                    $search_data .= 'Date : ' .(date('d-m-Y', strtotime($filter['date_from'])));
                   
                }

                if(!empty($filter['customer_ledger']))
                {
                    
                    $search_data .= 'Customer : '.$filter['customer_ledger']['name'];
                   
                }
 
               if(!empty($search_data))
               {
                    $col = 0;
                    $col = $col + 1; 
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Left');
                    });   
                    $sheet->setCellValueByColumnAndRow($col,$row,$search_data);
               } 
 
                $row = $row + 2;
                $col =  1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });  
                $sheet->setWidth('B', 8); 
                $sheet->setCellValueByColumnAndRow($col,$row,"S.No");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                }); 
                $sheet->setWidth('C', 30);
                if($agent ==0)                  
                   $sheet->setCellValueByColumnAndRow($col,$row,"Customer");
                if($agent ==1)                  
                   $sheet->setCellValueByColumnAndRow($col,$row,"Agent");
                
                $sheet->setWidth('D', 18);      
                if($agent ==0)
                {

                    $col = $col + 1; 
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                    });           
                    $sheet->setCellValueByColumnAndRow($col,$row,"Opening");
                }

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });  
                $sheet->setWidth('E', 18); 
                $sheet->setCellValueByColumnAndRow($col,$row,$filter['date1']);

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                 $sheet->setWidth('F', 18);                  
                $sheet->setCellValueByColumnAndRow($col,$row,$filter['date2']);


                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('right');
                });  
                $sheet->setWidth('G', 18);               
                $sheet->setCellValueByColumnAndRow($col,$row,$filter['date3']);
                
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });     
                $sheet->setWidth('H', 18);                      
                $sheet->setCellValueByColumnAndRow($col,$row,$filter['date4']);
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });  
                $sheet->setWidth('I', 18);    
                $sheet->setCellValueByColumnAndRow($col,$row,$filter['date5']);

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('J', 18);    
                $sheet->setCellValueByColumnAndRow($col,$row,$filter['date6']);

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('K', 18);    
                $sheet->setCellValueByColumnAndRow($col,$row,$filter['date7']);

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('L', 18);    
                $sheet->setCellValueByColumnAndRow($col,$row,'Bill Total');

                if($agent ==0)
                {

                    $col = $col + 1;     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    }); 
                    $sheet->setWidth('M', 18);    
                    $sheet->setCellValueByColumnAndRow($col,$row,'Cash Paid');

                    $col = $col + 1;     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    }); 
                    $sheet->setWidth('N', 18);    
                    $sheet->setCellValueByColumnAndRow($col,$row,'Cur Balance');
                    
                }
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                    
                 

                $sheet->row($row, function($cell){
                   $cell->setFontSize(12);
                   $cell->setFontWeight('bold'); 
                });
 
                              
                $sheet->cell('D'.$row.':N'.$row,function($cell){
                    $cell->setAlignment('right');    
                    $cell->setFontSize(12);
                    $cell->setFontWeight('bold');            
                });

          
                $s_no = 1;
                $row = $row + 1;   
                foreach($result as $key=>$data){
 
                    $col = 1; 
                    $sheet->cells($row, function($cells) {
                           $cells->setAlignment('left');
                        });

                    $sheet->setCellValueByColumnAndRow($col,$row,$s_no);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['customer_name']);

                    if($agent ==0)
                    {
                    
                        $col = $col + 1;                     
                        $sheet->cells($row, function($cells) {
                            $cells->setAlignment('right');
                        });                   
                        $sheet->setCellValueByColumnAndRow($col,$row,$data['cash_opening']);
                    }
                     
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['date1']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['date2']); 
 
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['date3']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['date4']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['date5']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['date6']); 


                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['date7']); 


                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['bill_total']); 

                    if($agent ==0)
                    {

                        $col = $col + 1;                     
                        $sheet->cells($row, function($cells) {
                            $cells->setAlignment('right');
                        });                   
                        $sheet->setCellValueByColumnAndRow($col,$row,$data['cash_paid']);
                        
                        $col = $col + 1;                     
                        $sheet->cells($row, function($cells) {
                            $cells->setAlignment('right');
                        });                   
                        $sheet->setCellValueByColumnAndRow($col,$row,$data['cur_balance']);
                    }

                    $sheet->setColumnFormat(array(    
                        'D'.$row.':'.'N'.$row => '0.00'
                    ));
 

                    $row++;
                    $s_no++;                    
                }
 
                $col = 1;  
                $row = $row + 1;
                $sheet->row($row, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
            
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Total");

                if($agent ==0)
                {
                    $sheet->cells("B$row:N$row", function($cells){
                    $cells->setBorder('thin', 'thin', 'thin', 'thin');
                    });
                }
                else
                {
                    $sheet->cells("B$row:K$row", function($cells){
                    $cells->setBorder('thin', 'thin', 'thin', 'thin');
                    });

                }

                $col = $col + 1; 

                if($agent ==0)
                {

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Right');
                    }); 
                     $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['cash_opening']);
                }
             
                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['date1']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['date2']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['date3']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['date4']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['date5']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['date6']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['date7']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['bill_total']);
                
                if($agent ==0)
                {
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Right');
                    }); 
                    $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['cash_paid']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Right');
                    }); 
                    $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['cur_balance']);
                }
 

                    $sheet->setColumnFormat(array(    
                        'D'.$row.':'.'N'.$row => '0.00'
                    ));
 


                  
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/customer_weekly_statement.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'customer_weekly_statement', $contents);

        return Response::json(array('path' => $file_path));  


     } 

    public function doShowCustomerBalanceListExcel($request)
    {

        $this->excludePagination = true;
       
        $result = $this->doShowCustomerBalanceList($request);
             
        $totalValue  = $result['total_sum_values'];

        $result = $result['index'];

        Excel::create('customer_balance_detail_report', function($excel) use ($result, $totalValue , $request){

            $excel->sheet('Records', function($sheet) use ($result, $totalValue, $request){
     
                //$row_header = array("Purchase Report");
                //$sheet->row(1, $row_header);
                $sheet->setWidth('A', 5);
                 
                $row = 1;
                $col = 0;
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });  
                if($request->agent ==0)                
                   $sheet->setCellValueByColumnAndRow($col,$row,"Customer Balance Detail Report");
                if($request->agent ==1)                
                   $sheet->setCellValueByColumnAndRow($col,$row,"Agent Balance Detail Report");

                //$sheet->mergeCells('A1:F1');

                $sheet->row(1, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
            
               $sheet->cells('B3', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
                $sheet->cells('C3', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('D3', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('E3', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('F3', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('G3', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
                 
 
                $row = $row + 2;

                $col =  1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });  
                $sheet->setWidth('B', 8); 
                $sheet->setCellValueByColumnAndRow($col,$row,"S.No");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                }); 
                 $sheet->setWidth('C', 30);                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Name");



                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Left');
                });  
                $sheet->setWidth('D', 15);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Date");
                
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });     
                $sheet->setWidth('E', 20);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Transaction Name");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });  
                $sheet->setWidth('F', 15);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"Credit");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('G', 15);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Debit");
                
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                    
                 

                $sheet->row($row, function($cell){
                   $cell->setFontSize(12);
                   $cell->setFontWeight('bold'); 
                });
 
                              
                $sheet->cell('F'.$row.':G'.$row,function($cell){
                    $cell->setAlignment('right');    
                    $cell->setFontSize(12);
                    $cell->setFontWeight('bold');            
                });
            
                       
                $s_no = 1;
                $row = $row + 1;   
                foreach($result as $key=>$data){
          
                    $col = 1; 
                    $sheet->cells($row, function($cells) {
                           $cells->setAlignment('left');
                        });

                    $sheet->setCellValueByColumnAndRow($col,$row,$s_no);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['name']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d-m-Y', strtotime($data['transaction_date'])));
                     
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['transaction_name']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['cash_credit']); 
 
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['cash_debit']); 


                    $sheet->setColumnFormat(array(    
                        'F'.$row.':'.'G'.$row => '0.00'
                    ));
 

                   $row++;
                   $s_no++;                    
                 }
            
                    $col = 1;  
                    $row = $row + 1;
                    $sheet->row($row, function($row){
                        $row->setFontSize(12);
                        $row->setFontWeight('bold');
                    });
                
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Left');
                    });                  
                    $sheet->setCellValueByColumnAndRow($col,$row,"Total");

                    $sheet->cells("B$row:G$row", function($cells){
                    $cells->setBorder('thin', 'thin', 'thin', 'thin');
                    });


                    $col = $col + 4;                     
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Right');
                    }); 

                    $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['cash_credit']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Right');
                    }); 

                    $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['cash_debit']);
                    
                    $sheet->cell('F'.$row.':G'.$row,function($cell){
                    $cell->setAlignment('right');            
                     });
     
                        $sheet->setColumnFormat(array(    
                            'F'.$row.':'.'G'.$row => '0.00'
                        ));                   
                  
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/customer_balance_detail_report.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'customer_balance_detail_report', $contents);

        return Response::json(array('path' => $file_path));  

     }

    public function doCustomerBalanceListExcel($request)
    {

         $this->excludePagination = true;
       
        $result = $this->doCustomerBalanceList($request);
        
        
      
        $totalValue  = $result['total_sum_values'];
     
        $filter = $result['filterParameters'];

        $result = $result['index'];

        $rsGeneralSettings  = $this->generalSettingRepo->index(0);         
        $rsGeneralSettings = $rsGeneralSettings['index'];
     
        Excel::create('customer_balance_list', function($excel) use ($result, $rsGeneralSettings,  $filter, $totalValue , $request){

            $excel->sheet('Records', function($sheet) use ($result, $rsGeneralSettings, $filter, $totalValue, $request){
     
                //$row_header = array("Purchase Report");
                //$sheet->row(1, $row_header);
                $sheet->setWidth('A', 5);
                 
                $row = 1;
                $col = 0;
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Customer Balance list Report");

                //$sheet->mergeCells('A1:F1');

                $sheet->row(1, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
            
               $sheet->cells('B5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
                $sheet->cells('C5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('D5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('E5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('F5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
                $sheet->cells('G5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
                 
 
                $row = $row + 2;

                 $search_data ="";

                if(!empty($filter['date_from']) && !empty($filter['date_to']))
                {
                    
                    $search_data .= 'Date : ' .(date('d-m-Y', strtotime($filter['date_from']))). " to ".(date('d-m-Y', strtotime($filter['date_to'])));
                   
                }
 
               if(!empty($search_data))
               {
                $col = 0;
                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });   
                $sheet->setCellValueByColumnAndRow($col,$row,$search_data);
               } 

                if($rsGeneralSettings['sleek_customer_balance_list'] == 1)
                {

                $row = $row + 2;
                $col =  1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });  
                $sheet->setWidth('B', 8); 
                $sheet->setCellValueByColumnAndRow($col,$row,"S.No");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                }); 
                 $sheet->setWidth('C', 30);                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Customer");



                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('right');
                });  
                $sheet->setWidth('D', 20);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Closing");

                $sheet->row($row, function($cell){
                   $cell->setFontSize(12);
                   $cell->setFontWeight('bold'); 
                });
 
                              
                $sheet->cell('D'.$row,function($cell){
                    $cell->setAlignment('right');    
                    $cell->setFontSize(12);
                    $cell->setFontWeight('bold');            
                });

                }
                else{

                $row = $row + 2;
                $col =  1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });  
                $sheet->setWidth('B', 8); 
                $sheet->setCellValueByColumnAndRow($col,$row,"S.No");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                }); 
                 $sheet->setWidth('C', 30);                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Customer");



                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('right');
                });  
                $sheet->setWidth('D', 20);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Opening");
                
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });     
                $sheet->setWidth('E', 15);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Credit");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });  
                $sheet->setWidth('F', 15);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"Debit");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('G', 20);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Closing");
                
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                    
                 

                $sheet->row($row, function($cell){
                   $cell->setFontSize(12);
                   $cell->setFontWeight('bold'); 
                });
 
                              
                $sheet->cell('D'.$row.':G'.$row,function($cell){
                    $cell->setAlignment('right');    
                    $cell->setFontSize(12);
                    $cell->setFontWeight('bold');            
                });

            }
                       
                $s_no = 1;
                $row = $row + 1;   
                foreach($result as $key=>$data){

                if($rsGeneralSettings['sleek_customer_balance_list'] == 0)
                   {

                    $col = 1; 
                    $sheet->cells($row, function($cells) {
                           $cells->setAlignment('left');
                        });

                    $sheet->setCellValueByColumnAndRow($col,$row,$s_no);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['name']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$this->doCustomCrDrNumber($data['cash_opening']));
                     
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['cash_credit']);

                     $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['cash_debit']); 
 
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$this->doCustomCrDrNumber($data['cash_closing'])); 


                    $sheet->setColumnFormat(array(    
                        'D'.$row.':'.'G'.$row => '0.00'
                    ));

                }

                else{
                    $col = 1; 
                    $sheet->cells($row, function($cells) {
                           $cells->setAlignment('left');
                        });

                    $sheet->setCellValueByColumnAndRow($col,$row,$s_no);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['name']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$this->doCustomCrDrNumber($data['cash_closing']));

                     $sheet->setColumnFormat(array(    
                        'D'.$row  => '0.00'
                    ));

                }

 

                $row++;
                $s_no++;                    
                }

                if($rsGeneralSettings['sleek_customer_balance_list'] == 0)
                {
                $col = 1;  
                $row = $row + 1;
                $sheet->row($row, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
            
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Total");

                $sheet->cells("B$row:G$row", function($cells){
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                });

                $col = $col + 2;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                 $sheet->setCellValueByColumnAndRow($col,$row,$this->doCustomCrDrNumber($totalValue['cash_opening']));
               
   
                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['cash_credit']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['cash_credit']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$this->doCustomCrDrNumber($totalValue['cash_closing']));
 

                    $sheet->setColumnFormat(array(    
                        'D'.$row.':'.'G'.$row => '0.00'
                    ));

                 }  

                 else{

                $col = 1;  
                $row = $row + 1;
                $sheet->row($row, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
            
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Total");

                $sheet->cells("B$row:G$row", function($cells){
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                });

                $col = $col + 2;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$this->doCustomCrDrNumber($totalValue['cash_closing']));

                 } 

                    $sheet->setColumnFormat(array(    
                        'D'.$row => '0.00'
                    ));

                  
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/customer_balance_list.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'customer_balance_list', $contents);

        return Response::json(array('path' => $file_path));  


     } 



    public function doFarmerBalanceListExcel($request)
    {

         $this->excludePagination = true;
       
        $result = $this->doFarmerBalanceList($request);
        
        
      
        $totalValue  = $result['total_sum_values'];
     
        $filter = $result['filterParameters'];

        $result = $result['index'];

        $rsGeneralSettings  = $this->generalSettingRepo->index(0);         
        $rsGeneralSettings = $rsGeneralSettings['index'];
     
        Excel::create('farmer_balance_list', function($excel) use ($result, $rsGeneralSettings,  $filter, $totalValue , $request){

            $excel->sheet('Records', function($sheet) use ($result, $rsGeneralSettings, $filter, $totalValue, $request){
     
                //$row_header = array("Purchase Report");
                //$sheet->row(1, $row_header);
                $sheet->setWidth('A', 5);
                 
                $row = 1;
                $col = 0;
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row," Supplier/Farmer Balance List ");

                //$sheet->mergeCells('A1:F1');

                $sheet->row(1, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
            
               $sheet->cells('B5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
                $sheet->cells('C5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('D5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('E5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('F5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
                $sheet->cells('G5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
                 
 
                $row = $row + 2;

                 $search_data ="";

                if(!empty($filter['date_from']) && !empty($filter['date_to']))
                {
                    
                    $search_data .= 'Date : ' .(date('d-m-Y', strtotime($filter['date_from']))). " to ".(date('d-m-Y', strtotime($filter['date_to'])));
                   
                }

                if(!empty($filter['group']))
                {
                    if($search_data != "")
                         $search_data =  $search_data.'/';
                        
                         $search_data .= 'Group : ' .$filter['group']['name'];
                   
                }
 
               if(!empty($search_data))
               {
                $col = 0;
                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });   
                $sheet->setCellValueByColumnAndRow($col,$row,$search_data);
               }                 

                $row = $row + 2;
                $col =  1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });  
                $sheet->setWidth('B', 8); 
                $sheet->setCellValueByColumnAndRow($col,$row,"S.No");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                }); 
                 $sheet->setWidth('C', 30);                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Farmer");



                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('right');
                });  
                $sheet->setWidth('D', 20);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Opening");
                
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });     
                $sheet->setWidth('E', 15);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Credit");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });  
                $sheet->setWidth('F', 15);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"Debit");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('G', 20);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Closing");
                
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                    
                 

                $sheet->row($row, function($cell){
                   $cell->setFontSize(12);
                   $cell->setFontWeight('bold'); 
                });
 
                              
                $sheet->cell('D'.$row.':G'.$row,function($cell){
                    $cell->setAlignment('right');    
                    $cell->setFontSize(12);
                    $cell->setFontWeight('bold');            
                });
            
                       
                $s_no = 1;
                $row = $row + 1;   
                foreach($result as $key=>$data){
          
                    $col = 1; 
                    $sheet->cells($row, function($cells) {
                           $cells->setAlignment('left');
                        });

                    $sheet->setCellValueByColumnAndRow($col,$row,$s_no);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['name']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$this->doCustomCrDrNumber($data['cash_opening']));
                     
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['cash_credit']);

                     $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['cash_debit']); 
 
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$this->doCustomCrDrNumber($data['cash_closing'])); 


                    $sheet->setColumnFormat(array(    
                        'D'.$row.':'.'G'.$row => '0.00'
                    ));
 

                   $row++;
                   $s_no++;                    
                 }
            
                    $col = 1;  
                    $row = $row + 1;
                    $sheet->row($row, function($row){
                        $row->setFontSize(12);
                        $row->setFontWeight('bold');
                    });
                
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Left');
                    });                  
                    $sheet->setCellValueByColumnAndRow($col,$row,"Total");

                    $sheet->cells("B$row:G$row", function($cells){
                    $cells->setBorder('thin', 'thin', 'thin', 'thin');
                    });

                    $col = $col + 2;                     
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Right');
                    }); 
                    
                    $sheet->setCellValueByColumnAndRow($col,$row,$this->doCustomCrDrNumber($totalValue['cash_opening']));                   
       
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Right');
                    }); 

                    $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['cash_credit']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Right');
                    }); 

                    $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['cash_debit']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Right');
                    }); 

                    $sheet->setCellValueByColumnAndRow($col,$row,$this->doCustomCrDrNumber($totalValue['cash_closing']));
                    
                    $sheet->cell('D'.$row.':G'.$row,function($cell){
                    $cell->setAlignment('right');            
                     });
     
                        $sheet->setColumnFormat(array(    
                            'D'.$row.':'.'G'.$row => '0.00'
                        ));                   
                  
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/farmer_balance_list.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'farmer_balance_list', $contents);

        return Response::json(array('path' => $file_path));  

     } 

     private function doCustomCrDrNumber($valueAmount)
     {
        $amount_value = number_format($valueAmount, 2, ".", "");

        $cr_dr = " Dr";
        if($amount_value < 0)
        {
            $cr_dr = " Cr";

            $amount_value = $amount_value * -1;
        }

        if($amount_value == 0)
        {
            $cr_dr = "";
        }

        return number_format($amount_value, 2, ".", "").$cr_dr;
    }


    public function doCustomerBalanceListPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\CustomerBalance";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\CustomerBalance";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doCustomerBalanceList($request);
        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs['index'];

        $fpdf->filter = $request->filterParameters;

        $rsGeneralSettings  = $this->generalSettingRepo->index(0);
              
        $fpdf->rsTenantDetails = $rsTenantDetails;

        $fpdf->rsGeneralSettings = $rsGeneralSettings['index'];

        $fpdf->AliasNbPages();
        $fpdf->AddPage();
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/customer_balance", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }  

    public function doCustomerCollectionListExcel($request)
    {

         $this->excludePagination = true;
       
        $result = $this->doCustomerCollectionList($request);
        $filter = $this->doCustomerCollectionList($request);
        $totalValue = $this->doCustomerCollectionList($request);
        
        $result = $result['index'];
        $totalValue  = $totalValue['total_sum_values'];
     
        $filter = $filter['filterParameters'];
        
    
        Excel::create('customer_collection_list', function($excel) use ($result,  $filter, $totalValue , $request){

            $excel->sheet('Records', function($sheet) use ($result, $filter, $totalValue, $request){
     
                //$row_header = array("Purchase Report");
                //$sheet->row(1, $row_header);
                $sheet->setWidth('A', 5);
                 
                $row = 1;
                $col = 0;
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Customer Collection List Report");

                //$sheet->mergeCells('A1:F1');

                $sheet->row(1, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
            
               $sheet->cells('B3', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
                $sheet->cells('C3', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('D3', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

             
                 
 
                $row = $row + 2;

   
                $col =  1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });  
                $sheet->setWidth('B', 8); 
                $sheet->setCellValueByColumnAndRow($col,$row,"S.No");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                }); 
                 $sheet->setWidth('C', 30);                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Ledger");



                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('right');
                });  
                $sheet->setWidth('D', 20);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Closing Balance");
                
               
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                    
                 

                $sheet->row($row, function($cell){
                   $cell->setFontSize(12);
                   $cell->setFontWeight('bold'); 
                });

               // $sheet->cells("B5:K5", function($cells){
                //$cells->setBorder('thin', 'thin', 'thin', 'thin');
                    
                //});
                              
                $sheet->cell('D'.$row,function($cell){
                    $cell->setAlignment('right');    
                    $cell->setFontSize(12);
                    $cell->setFontWeight('bold');            
                });
                       
                $s_no = 1;
                $row = $row + 1;   
                foreach($result as $key=>$data){
                    $col = 1; 
                    $sheet->cells($row, function($cells) {
                           $cells->setAlignment('left');
                        });

                    $sheet->setCellValueByColumnAndRow($col,$row,$s_no);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['name']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['cash_debit']);
 
                    $sheet->setColumnFormat(array(    
                        'D'.$row  => '0.00'
                    ));

                $row++;
                $s_no++;                    
                }
                $col = 1;  
                $row = $row + 1;
                $sheet->row($row, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
            
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Total");

                $sheet->cells("B$row:D$row", function($cells){
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                });

                $col = $col + 2;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_cash_dr']);
              
                    $sheet->setColumnFormat(array(    
                        'D'.$row  => '0.00'
                    ));

                  
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/customer_collection_list.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'customer_collection_list', $contents);

        return Response::json(array('path' => $file_path));  


    }

    public function doFarmerBalanceListPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\FarmerBalance";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\FarmerBalance";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doFarmerBalanceList($request);
        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs['index'];

        $fpdf->filter = $request->filterParameters;

        $rsGeneralSettings  = $this->generalSettingRepo->index(0);
              
        $fpdf->rsTenantDetails = $rsTenantDetails;

        $fpdf->rsGeneralSettings = $rsGeneralSettings['index'];

        $fpdf->AliasNbPages();
        $fpdf->AddPage();
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/farmer_balance", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }

    public function doFarmerBalanceListSleekPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\FarmerBalanceSleekPrint";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\FarmerBalanceSleekPrint";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doFarmerBalanceList($request);
        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs['index'];

        $fpdf->filter = $request->filterParameters;

        $rsGeneralSettings  = $this->generalSettingRepo->index(0);
              
        $fpdf->rsTenantDetails = $rsTenantDetails;

        $fpdf->rsGeneralSettings = $rsGeneralSettings['index'];

        $fpdf->AliasNbPages();
        $fpdf->AddPage();
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/farmer_balance_sleek_print", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }

    public function doCustomerCollectionListPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        //$class_name = "App\\Libraries\\Tenant\\Practice_1\\Pdf\\Reports\\TrialBalance";

        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\CustomerCollectionList";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\CustomerCollectionList";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;

        $rs        = $this->doCustomerCollectionList($request);
        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs['index'];

    
        $rsGeneralSettings  = $this->generalSettingRepo->index(0);

        $fpdf->rsGeneralSettings = $rsGeneralSettings['index'];

        $fpdf->rsTenantDetails = $rsTenantDetails;
        

        $fpdf->AliasNbPages();
        //$fpdf->AddPage();
        $fpdf->AddPage();
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/customer_collection", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }

    public function doDailyReport($request)
    {
        $filter = $request->filterParameters;


        // Purchase and Sales
        $index = array();

        $result = array();

        $sum = array();

        $total['n1'] = 0;
        $total['n2'] = 0.00;
        $total['n3'] = 0.00;
        $total['n4'] = 0;
        $total['n5'] = 0.00;
        $total['n6'] = 0.00;
        $total['n7'] = 0;
        $total['n8'] = 0.00;
        $total['n9'] = 0.00;

        if($filter['search_value'] == 3){
            
            $fields     = array('items.id', 'items.id as item_id', 'items.name as item_name', DB::raw('0 as n1, 0 as n2, 0 n3, 0 n4, 0 n5, 0 n6, 0 n7, 0 n8, 0 n9' ), DB::raw('true as setActive'));

            $query  = Item::where('is_archive','=',0)->orderBy('items.name','ASC')->get($fields);

            $item = $query->toArray();
            foreach ($item as $key => $value) {

                $fields     = array('farmer_bill_details.id', 'farmer_bill_details.item_id', 'items.name as item_name', DB::raw('sum(farmer_bill_details.no) as n1, sum(farmer_bill_details.qty) as n2, sum(farmer_bill_details.total) as n3, false as bFlag'), DB::raw('true as setActive'));

                $query  = FarmerBill::leftjoin('farmer_bill_details', 'farmer_bill_details.farmer_bill_id', '=', 'farmer_bills.id') 
                                    ->leftjoin('items', 'items.id', '=', 'farmer_bill_details.item_id')
                                    ->whereBetween('farmer_bills.farmer_date', [$filter['date_from'], $filter['date_to']])
                                    ->where('farmer_bill_details.item_id','=',$value['item_id'])
                                    ->where('farmer_bills.bill_type','=',2)
                                    ->groupBy('farmer_bill_details.item_id');                

                $purchase     = $query->get($fields)->first();                
 
                if(isset($purchase)){
                    if($purchase->n2 > 0){
                        $value['bFlag'] = true;
                        $value['n1'] = $purchase->n1;
                        $value['n2'] = $purchase->n2;
                        $value['n3'] = $purchase->n3;                      
                    }
                }

                $fields     = array('customer_bill_details.id', 'customer_bill_details.item_id',  DB::raw('sum(customer_bill_details.no) as n4, sum(customer_bill_details.qty) as n5,  sum(customer_bill_details.total) as n6'));

                $query  = CustomerBill::leftjoin('customer_bill_details', 'customer_bill_details.customer_bill_id', '=', 'customer_bills.id')     
                                    ->whereBetween('customer_bills.customer_date', [$filter['date_from'], $filter['date_to']])
                                    ->where('customer_bill_details.item_id','=',$value['item_id'])
                                    ->where('customer_bill_details.vilasam','=',Null)
                                    ->groupBy('customer_bill_details.item_id');
                $sales     = $query->get($fields)->toArray();  
                if(isset($sales[0]))
                  $sales     =  $sales[0];
                else
                    $sales =null;
 
                if(isset($sales)){
                    if($sales['n5'] > 0){
                        $value['bFlag'] = true;
                        $value['n4'] = $sales['n4'];
                        $value['n5'] = $sales['n5'];
                        $value['n6'] = $sales['n6'];                     
                    }
                }
                $value['n7'] = number_format(($value['n4'] - $value['n1']), 0, '.', '');
                $value['n8'] = number_format(($value['n5'] - $value['n2']), 2, '.', '');
                $value['n9'] = number_format(($value['n6'] - $value['n3']), 2, '.', ''); 

                $total['n1'] += $value['n1']; 
                $total['n2'] += $value['n2']; 
                $total['n3'] += $value['n3']; 
                $total['n4'] += $value['n4']; 
                $total['n5'] += $value['n5']; 
                $total['n6'] += $value['n6']; 
                $total['n7'] += $value['n7']; 
                $total['n8'] += $value['n8']; 
                $total['n9'] += $value['n9'];
                
                if(isset($value['bFlag']))
                {
                    if($value['bFlag'] == true)
                    {
                        array_push($index,$value);
                    }
                }
                  
        }
 
            $pur_income      = DayBook::selectRaw("day_books.id as bay_book_id,ledgers.id as ledger_id, ledgers.name as ledger_name, (SUM(day_books.cash_credit)- SUM(day_books.cash_debit)) as total, true as setActive")
                                  ->leftjoin('ledgers', 'ledgers.id', '=', 'day_books.from_ledger_id')                  
                                  ->leftjoin('farmer_bills','farmer_bills.id','=','day_books.transaction_id')
                                  ->where('day_books.transaction_name','=','FARMER BILL')
                                  ->where('farmer_bills.bill_type',2)
                                  ->whereIn('ledgers.account_type_id', [4,6,11])
                                  ->whereBetween('transaction_date', [$filter['date_from'], $filter['date_to']])
                                  ->havingRaw('total > 0')
                                  ->groupBy('day_books.from_ledger_id');
 

            //Income and Expense Ledger Query Start Here
 
            $pur_expense      = DayBook::selectRaw("day_books.id as bay_book_id,ledgers.id as ledger_id, ledgers.name as ledger_name, (SUM(day_books.cash_debit)- SUM(day_books.cash_credit)) as total, true as setActive")
                                  ->leftjoin('ledgers', 'ledgers.id', '=', 'day_books.from_ledger_id')                 
                                  ->leftjoin('farmer_bills','farmer_bills.id','=','day_books.transaction_id')
                                  ->where('day_books.transaction_name','=','FARMER BILL')
                                  ->whereIn('ledgers.account_type_id', [4,6,11])
                                  ->where('farmer_bills.bill_type',2)
                                  ->whereBetween('transaction_date', [$filter['date_from'], $filter['date_to']])
                                  ->havingRaw('total > 0')
                                  ->groupBy('day_books.from_ledger_id');
 


            $sal_income      = DayBook::selectRaw("day_books.id as bay_book_id,ledgers.id as ledger_id, ledgers.name as ledger_name, (SUM(day_books.cash_credit)- SUM(day_books.cash_debit)) as total, true as setActive")
                                  ->leftjoin('ledgers', 'ledgers.id', '=', 'day_books.from_ledger_id')                  
                                  ->leftjoin('customer_bills','customer_bills.id','=','day_books.transaction_id')
                                  ->leftjoin('customer_bill_details','customer_bill_details.customer_bill_id','=','customer_bills.id')
                                  ->where('day_books.transaction_name','=','CUSTOMER BILL')
                                  ->where('customer_bill_details.vilasam','=',null)
                                  ->whereIn('ledgers.account_type_id', [4,6,11])
                                  ->whereBetween('day_books.transaction_date', [$filter['date_from'], $filter['date_to']])
                                  ->havingRaw('total > 0')
                                  ->groupBy('day_books.from_ledger_id');
 
 

            $sal_expense      = DayBook::selectRaw("day_books.id as bay_book_id,ledgers.id as ledger_id, ledgers.name as ledger_name,(SUM(day_books.cash_debit)- SUM(day_books.cash_credit)) as total, true as setActive")
                                  ->leftjoin('ledgers', 'ledgers.id', '=', 'day_books.from_ledger_id')                 
                                  ->leftjoin('customer_bills','customer_bills.id','=','day_books.transaction_id')
                                  ->leftjoin('customer_bill_details','customer_bill_details.customer_bill_id','=','customer_bills.id')
                                  ->where('day_books.transaction_name','=','CUSTOMER BILL')
                                  ->where('customer_bill_details.vilasam','=',null)
                                  ->whereIn('ledgers.account_type_id', [4,6,11])
                                  ->whereBetween('day_books.transaction_date', [$filter['date_from'], $filter['date_to']])
                                  ->havingRaw('total > 0')
                                  ->groupBy('day_books.from_ledger_id');
 
  
            $income = $pur_income->union($sal_income); 

            $income = $income->get();

            $expense = $pur_expense->union($sal_expense);

            $expense = $expense->get();    
             
        }
        else if($filter['search_value'] == 2){
            
            $fields     = array('items.id', 'items.id as item_id', 'items.name as item_name', DB::raw('0 as n1, 0 as n2, 0 n3, 0 n4, 0 n5, 0 n6, 0 n7, 0 n8, 0 n9' ), DB::raw('true as setActive'));

            $query  = Item::where('is_archive','=',0)->orderBy('items.name','ASC')->get($fields);

            $item = $query->toArray();
            foreach ($item as $key => $value) {
                // $fields     = array('farmer_bill_details.id', 'farmer_bill_details.item_id', 'items.name as item_name', DB::raw('sum(farmer_bill_details.no) as n1, sum(farmer_bill_details.qty) as n2, sum(farmer_bill_details.total) as n3, false as bFlag'), DB::raw('true as setActive'));

                // $query  = FarmerBill::leftjoin('farmer_bill_details', 'farmer_bill_details.farmer_bill_id', '=', 'farmer_bills.id') 
                //                     ->leftjoin('items', 'items.id', '=', 'farmer_bill_details.item_id')
                //                     ->whereBetween('farmer_bills.farmer_date', [$filter['date_from'], $filter['date_to']])
                //                     ->where('farmer_bill_details.item_id','=',$value['item_id'])
                //                     ->where('farmer_bills.bill_type','=',1)
                //                     ->groupBy('farmer_bill_details.item_id');                

                // $purchase     = $query->get($fields)->first();                
 
                // if(isset($purchase)){
                //     if($purchase->n2 > 0){
                //         $value['bFlag'] = true;
                //         $value['n1'] = $purchase->n1;
                //         $value['n2'] = $purchase->n2;
                //         $value['n3'] = $purchase->n3;                      
                //     }
                // }

                $fields     = array('consignment_invoice_details.id', 'consignment_invoice_details.item_id',  DB::raw('sum(consignment_invoice_details.invoice_nos) as n1, sum(consignment_invoice_details.qty) as n2,  sum(consignment_invoice_details.total) as n3'));

                $query  = ConsignmentInvoice::leftjoin('consignment_invoice_details', 'consignment_invoice_details.consignment_invoice_id', '=', 'consignment_invoices.id')     
                                    ->whereBetween('consignment_invoices.consignment_date', [$filter['date_from'], $filter['date_to']])
                                    ->where('consignment_invoice_details.item_id','=',$value['item_id'])
                                    ->groupBy('consignment_invoice_details.item_id');

                $edited_invoice     = $query->get($fields)->toArray();  
 
                if(isset($edited_invoice[0]))
                  $edited_invoice     =  $edited_invoice[0];
                else
                    $edited_invoice =null;
 
                if(isset($edited_invoice)){
                    if($edited_invoice['n2'] > 0){
                        $value['bFlag'] = true;
                        $value['n1'] = $edited_invoice['n1'];
                        $value['n2'] = $edited_invoice['n2'];
                        $value['n3'] = $edited_invoice['n3'];                     
                    }
                }

   
                $fields     = array('consignment_invoice_details.id', 'consignment_invoice_details.item_id',  DB::raw('sum(consignment_invoice_details.no) as n4, sum(consignment_invoice_details.act_qty) as n5,  sum(consignment_invoice_details.act_total) as n6'));

                $query  = ConsignmentInvoice::leftjoin('consignment_invoice_details', 'consignment_invoice_details.consignment_invoice_id', '=', 'consignment_invoices.id')     
                                    ->whereBetween('consignment_invoices.consignment_date', [$filter['date_from'], $filter['date_to']])
                                    ->where('consignment_invoice_details.item_id','=',$value['item_id'])
                                    ->groupBy('consignment_invoice_details.item_id');             

                $cumulated_sales     = $query->get($fields)->first();                
  
                if(isset($cumulated_sales)){
                    if($cumulated_sales->n5 > 0){
                        $value['bFlag'] = true;
                        $value['n4'] = $cumulated_sales->n4;
                        $value['n5'] = $cumulated_sales->n5;
                        $value['n6'] = $cumulated_sales->n6;                      
                    }
                }

                $value['n7'] = number_format(($value['n4'] - $value['n1']), 0, '.', '');
                $value['n8'] = number_format(($value['n5'] - $value['n2']), 2, '.', '');
                $value['n9'] = number_format(($value['n6'] - $value['n3']), 2, '.', ''); 

                $total['n1'] += $value['n1']; 
                $total['n2'] += $value['n2']; 
                $total['n3'] += $value['n3']; 
                $total['n4'] += $value['n4']; 
                $total['n5'] += $value['n5']; 
                $total['n6'] += $value['n6']; 
                $total['n7'] += $value['n7']; 
                $total['n8'] += $value['n8']; 
                $total['n9'] += $value['n9'];
                
                if(isset($value['bFlag']))
                {
                    if($value['bFlag'] == true)
                    {
                        array_push($index,$value);
                    }
                }
                  
            }


            // $fields     = array('day_books.id as bay_book_id', 'ledgers.id as ledger_id', 'ledgers.name as ledger_name', DB::raw('sum(day_books.cash_credit) - sum(day_books.cash_debit) as total'), DB::raw('true as setActive'));

            // $query      = DayBook::leftjoin('ledgers', 'ledgers.id', '=', 'day_books.from_ledger_id')                  ->leftjoin('farmer_bills','farmer_bills.id','=','day_books.transaction_id')
            //                       ->where('farmer_bills.bill_type',1)
            //                       ->whereIn('ledgers.account_type_id', [4,6,11])
            //                       ->whereBetween('transaction_date', [$filter['date_from'], $filter['date_to']])
            //                       ->havingRaw('total > 0')
            //                       ->groupBy('day_books.from_ledger_id');
            

            // $pur_income     = $query->get($fields);

            // //Income and Expense Ledger Query Start Here
            // $fields     = array('day_books.id as bay_book_id', 'ledgers.id as ledger_id', 'ledgers.name as ledger_name', DB::raw('sum(day_books.cash_debit) - sum(day_books.cash_credit) as total'), DB::raw('true as setActive'));
            // $query      = DayBook::leftjoin('ledgers', 'ledgers.id', '=', 'day_books.from_ledger_id')                  ->leftjoin('farmer_bills','farmer_bills.id','=','day_books.transaction_id')
            //                       ->whereIn('ledgers.account_type_id', [4,6,11])
            //                       ->where('farmer_bills.bill_type',1)
            //                       ->whereBetween('transaction_date', [$filter['date_from'], $filter['date_to']])
            //                       ->havingRaw('total > 0')
            //                       ->groupBy('day_books.from_ledger_id');
            

            // $pur_expense     = $query->get($fields);

            // $fields     = array('day_books.id as bay_book_id', 'ledgers.id as ledger_id', 'ledgers.name as ledger_name', DB::raw('sum(day_books.cash_credit) - sum(day_books.cash_debit) as total'), DB::raw('true as setActive'));

            // $query      = DayBook::leftjoin('ledgers', 'ledgers.id', '=', 'day_books.from_ledger_id')                  
            //                       ->where('day_books.transaction_name','=','CONSIGNMENT INVOICE')
            //                       ->whereIn('ledgers.account_type_id', [4,6,11])
            //                       ->whereBetween('transaction_date', [$filter['date_from'], $filter['date_to']])
            //                       ->havingRaw('total > 0')
            //                       ->groupBy('day_books.from_ledger_id');
            

            // $con_income     = $query->get($fields);

            // //Income and Expense Ledger Query Start Here
            // $fields     = array('day_books.id as bay_book_id', 'ledgers.id as ledger_id', 'ledgers.name as ledger_name', DB::raw('sum(day_books.cash_debit) - sum(day_books.cash_credit) as total'), DB::raw('true as setActive'));

            // $query      = DayBook::leftjoin('ledgers', 'ledgers.id', '=', 'day_books.from_ledger_id')                  
            //                       ->where('day_books.transaction_name','=','CONSIGNMENT INVOICE')
            //                       ->whereIn('ledgers.account_type_id', [4,6,11])
            //                       ->whereBetween('transaction_date', [$filter['date_from'], $filter['date_to']])
            //                       ->havingRaw('total > 0')
            //                       ->groupBy('day_books.from_ledger_id');
            

            // $con_expense     = $query->get($fields);
           
            // $income = $pur_income->union($con_income); 

            // $expense = $pur_expense->union($con_expense);  

            $income  = []; 
            $expense = [];

             
        }
        else
        {

            $fields     = array('items.id', 'items.id as item_id', 'items.name as item_name', DB::raw('0 as n1, 0 as n2, 0 n3, 0 n4, 0 n5, 0 n6, 0 n7, 0 n8, 0 n9' ), DB::raw('true as setActive'));

            $query  = Item::where('is_archive','=',0)->orderBy('items.name','ASC')->get($fields);

            $item = $query->toArray();
            foreach ($item as $key => $value) {
                
                $fields     = array('farmer_bill_details.id', 'farmer_bill_details.item_id', 'items.name as item_name', DB::raw('sum(farmer_bill_details.no) as n1, sum(farmer_bill_details.qty) as n2, sum(farmer_bill_details.total) as n3, false as bFlag'), DB::raw('true as setActive'));

                $query  = FarmerBill::leftjoin('farmer_bill_details', 'farmer_bill_details.farmer_bill_id', '=', 'farmer_bills.id') 
                                    ->leftjoin('items', 'items.id', '=', 'farmer_bill_details.item_id')
                                    ->whereBetween('farmer_bills.farmer_date', [$filter['date_from'], $filter['date_to']])
                                    ->where('farmer_bill_details.item_id','=',$value['item_id'])
                                    ->where('farmer_bills.bill_type',2)
                                    ->groupBy('farmer_bill_details.item_id');                

                $direct_purchase     = $query->first($fields); 

                $fields     = array('consignment_invoice_details.id', 'consignment_invoice_details.item_id',  DB::raw('sum(consignment_invoice_details.invoice_nos) as n1, sum(consignment_invoice_details.qty) as n2,  sum(consignment_invoice_details.total) as n3, false as bFlag'), DB::raw('true as setActive'));

                $query  = ConsignmentInvoice::leftjoin('consignment_invoice_details', 'consignment_invoice_details.consignment_invoice_id', '=', 'consignment_invoices.id')     
                                    ->whereBetween('consignment_invoices.consignment_date', [$filter['date_from'], $filter['date_to']])
                                    ->where('consignment_invoice_details.item_id','=',$value['item_id'])
                                    ->groupBy('consignment_invoice_details.item_id');             

                $edited_sales     = $query->first($fields);  
 
                if(isset($direct_purchase)){
                    if($direct_purchase->n2 > 0){
                        $value['bFlag'] = true;
                        $value['n1'] = isset($direct_purchase) ? $direct_purchase->n1 : 0 ;
                        $value['n2'] = isset($direct_purchase) ? $direct_purchase->n2 : 0 ;
                        $value['n3'] = isset($direct_purchase) ? $direct_purchase->n3 : 0 ;                      
                    }
                }

                if(isset($edited_sales)){
                    if($edited_sales->n2 > 0){
                        $value['bFlag'] = true;
                        $value['n1'] += isset($edited_sales) ? $edited_sales->n1 : 0;
                        $value['n2'] += isset($edited_sales) ? $edited_sales->n2 : 0;
                        $value['n3'] += isset($edited_sales) ? $edited_sales->n3: 0;                      
                    }
                }
  
  
 

                $fields     = array('customer_bill_details.id', 'customer_bill_details.item_id',  DB::raw('sum(customer_bill_details.no) as n4, sum(customer_bill_details.qty) as n5,  sum(customer_bill_details.total) as n6'));

                $query  = CustomerBill::leftjoin('customer_bill_details', 'customer_bill_details.customer_bill_id', '=', 'customer_bills.id')     
                                    ->whereBetween('customer_bills.customer_date', [$filter['date_from'], $filter['date_to']])
                                    ->where('customer_bill_details.item_id','=',$value['item_id'])
                                    ->where('customer_bill_details.vilasam','=',null)
                                    ->groupBy('customer_bill_details.item_id');
                
               $direct_sales     = $query->get($fields)->toArray();  

                $fields     = array('consignment_invoice_details.id', 'consignment_invoice_details.item_id',  DB::raw('sum(consignment_invoice_details.no) as n4, sum(consignment_invoice_details.act_qty) as n5,  sum(consignment_invoice_details.act_total) as n6'), DB::raw('true as setActive'));

                $query  = ConsignmentInvoice::leftjoin('consignment_invoice_details', 'consignment_invoice_details.consignment_invoice_id', '=', 'consignment_invoices.id')     
                                    ->whereBetween('consignment_invoices.consignment_date', [$filter['date_from'], $filter['date_to']])
                                    ->where('consignment_invoice_details.item_id','=',$value['item_id'])
                                    ->groupBy('consignment_invoice_details.item_id');             

                $cumulated_sales     = $query->get($fields)->toArray();  

               

                if(isset($direct_sales[0]))
                    $direct_sales     =  $direct_sales[0];
                else
                    $direct_sales =null;

                if(isset($cumulated_sales[0]))
                    $cumulated_sales     =  $cumulated_sales[0];
                else
                    $cumulated_sales =null;
 
                if(isset($direct_sales)){
                    if($direct_sales['n5'] > 0){
                        $value['bFlag'] = true;
 
                        $value['n4'] = isset($direct_sales) ? $direct_sales['n4'] : 0 ;
                        $value['n5'] = isset($direct_sales) ? $direct_sales['n5'] : 0 ;
                        $value['n6'] = isset($direct_sales) ? $direct_sales['n6'] : 0 ;   
                    }
                }

                if(isset($cumulated_sales)){
                    if($cumulated_sales['n5'] > 0){
                        $value['bFlag'] = true;
 
                        $value['n4'] += isset($cumulated_sales) ? $cumulated_sales['n4'] : 0;
                        $value['n5'] += isset($cumulated_sales) ? $cumulated_sales['n5'] : 0;
                        $value['n6'] += isset($cumulated_sales) ? $cumulated_sales['n6'] : 0;   
                    }
                }

                $value['n7'] = number_format(($value['n4'] - $value['n1']), 0, '.', '');
                $value['n8'] = number_format(($value['n5'] - $value['n2']), 2, '.', '');
                $value['n9'] = number_format(($value['n6'] - $value['n3']), 2, '.', ''); 

                $total['n1'] += $value['n1']; 
                $total['n2'] += $value['n2']; 
                $total['n3'] += $value['n3']; 
                $total['n4'] += $value['n4']; 
                $total['n5'] += $value['n5']; 
                $total['n6'] += $value['n6']; 
                $total['n7'] += $value['n7']; 
                $total['n8'] += $value['n8']; 
                $total['n9'] += $value['n9'];
                
                if(isset($value['bFlag']))
                {
                    if($value['bFlag'] == true)
                    {
                        array_push($index,$value);
                    }
                }
                  
            }

        $fields     = array('day_books.id as bay_book_id', 'ledgers.id as ledger_id', 'ledgers.name as ledger_name', DB::raw('sum(day_books.cash_credit) - sum(day_books.cash_debit) as total'), DB::raw('true as setActive'));

        $query      = DayBook::leftjoin('ledgers', 'ledgers.id', '=', 'day_books.from_ledger_id') 
                              ->whereIn('ledgers.account_type_id', [4,6,11])
                              ->whereBetween('transaction_date', [$filter['date_from'], $filter['date_to']])
                              ->havingRaw('total > 0')
                              ->groupBy('day_books.from_ledger_id');
        

        $income     = $query->get($fields);

        //Income and Expense Ledger Query Start Here
        $fields     = array('day_books.id as bay_book_id', 'ledgers.id as ledger_id', 'ledgers.name as ledger_name', DB::raw('sum(day_books.cash_debit) - sum(day_books.cash_credit) as total'), DB::raw('true as setActive'));
        $query      = DayBook::leftjoin('ledgers', 'ledgers.id', '=', 'day_books.from_ledger_id') 
                              ->whereIn('ledgers.account_type_id', [4,6,11])
                              ->whereBetween('transaction_date', [$filter['date_from'], $filter['date_to']])
                              ->havingRaw('total > 0')
                              ->groupBy('day_books.from_ledger_id');
        

        $expense     = $query->get($fields);

    }


        //Income and Expense Ledger Query Start Here

        $condition = " transaction_date BETWEEN '{$filter['date_from']}'  and '{$filter['date_to']}' ";

        $payment = DB::select(DB::raw("SELECT transaction_name, sum(cash_debit) as payment FROM  day_books where $condition and transaction_name = 'PAYMENT' and to_ledger_id=8") );

        $receipt = DB::select(DB::raw("SELECT transaction_name, sum(cash_credit) as receipt FROM  day_books where $condition and transaction_name = 'RECEIPT' and to_ledger_id=8") );


        $new_array = array();

        $ledger_ids = array(4,5,7);

     

        //Consignment Query Start Here
       
        $fields     = array(DB::raw('IFNULL(sum(consignment_invoice_details.act_total),0) - IFNULL(sum(consignment_invoice_details.total),0) as total'));

        $query  = ConsignmentInvoice::leftjoin('consignment_invoice_details', 'consignment_invoice_details.consignment_invoice_id', '=', 'consignment_invoices.id')     
                                    ->whereBetween('consignment_invoices.consignment_date', [$filter['date_from'], $filter['date_to']]);

        $consignment     = $query->first($fields)->toArray();  

                // ALL total calculation worked here
        $total['income_total'] = 0.00;
        if($income){
            $income_total = 0.00;
            foreach ($income as $key => $value) {
                    $income_total +=   $value['total'];          
            } 
            $income_total = number_format($income_total,2,'.','');  

            $total['income_total'] =  $income_total;
        }
        
        $total['expense_total'] = 0.00;  

        if($expense){
            $expense_total = 0.00;
            foreach ($expense as $key => $value) {                
                $expense_total +=   $value['total'];          
            } 
            $expense_total = number_format($expense_total,2,'.','');

            $total['expense_total'] =  $expense_total;
        }   
        
        
        $total['n1'] = $total['n1'];    
        $total['n2'] = number_format($total['n2'],2,'.','');
        $total['n3'] = number_format($total['n3'],2,'.','');
        $total['n4'] = $total['n4'];
        $total['n5'] = number_format($total['n5'],2,'.','');
        $total['n6'] = number_format($total['n6'],2,'.','');
        $total['n8'] = number_format($total['n8'],2,'.','');
        $total['n9'] = number_format($total['n9'],2,'.','');
        
        return array('index'   => $index,
                     'income'  => $income, 
                     'expense' => $expense, 
                     'consignment' => $consignment, 
                     'total'   => $total,           
                    );
    }

    public function updatePriceList($request)
    {

        $filter = $request->filterParameters;

        // Farmer List Query
        $fields     = array('farmer_bills.id', 'farmer_bills.id as bill_id', 'farmer_bills.farmer_date', 'farmer_bills.farmer_ledger_id', 'farmer_bill_details.item_id', 'ledgers.name as ledger_name', 'items.name as item_name', 'farmer_bill_details.rate', DB::raw('true as setActive'));
        
        $query      = FarmerBill::leftjoin('ledgers','ledgers.id', '=', 'farmer_bills.farmer_ledger_id')
                                ->join('farmer_bill_details',function ($join) {
                                    $join->on('farmer_bill_details.farmer_bill_id', '=' , 'farmer_bills.id');
                                    $join->where('farmer_bill_details.rate', '<=', 0.00);
                                })
                                
                                ->leftjoin('items','items.id', '=', 'farmer_bill_details.item_id')
                                ->where('farmer_bills.farmer_date', '=' , $filter["date"])
                                ->groupBy('farmer_bills.id');

        $farmer_list     = $query->get($fields);


        // Item List Query
        $fields     = array('farmer_bills.id', 'farmer_bills.id as bill_id', 'farmer_bill_details.item_id', 'items.name as item_name', 'farmer_bill_details.rate', DB::raw('true as setActive'), DB::raw('group_concat(farmer_bill_details.id) as farmer_bill_details_id'), DB::raw('group_concat(sales.id) as sale_id'));

        $query      = FarmerBill::join('farmer_bill_details',function ($join) {
                                    $join->on('farmer_bill_details.farmer_bill_id', '=' , 'farmer_bills.id');
                                    $join->where('farmer_bill_details.rate', '<=', 0.00);
                                })
                                ->leftjoin('sales', 'sales.id', '=', 'farmer_bill_details.sale_id')
                                ->leftjoin('items','items.id', '=', 'farmer_bill_details.item_id')
                                ->where('farmer_bills.farmer_date', '=' , $filter["date"])
                                ->groupBy('farmer_bill_details.item_id');

        $item_list     = $query->get($fields);


        return array(   
            'index'         => $farmer_list,
            'item_list'     => $item_list,
        );

    }

    public function doUpdateRate($request)
    {
                  
        $count = 0;    
        foreach ($request['item_price_list'] as $item_price) {

            $farmer_bill_detail_array = explode(',', $item_price['farmer_bill_details_id']);

            foreach ($farmer_bill_detail_array as $value) {
                
                $rsDet =FarmerBillDetail::find($value);
            
                $rsDet->rate = $item_price['rate'];

                $rsDet->total = $rsDet->act_qty * $item_price['rate'];

                $rsDet->save();    
                
                if($rsDet->sale_id > 0){
                    $rsWeighment = Sale::find($rsDet->sale_id);
                    $rsWeighment->rate = $item_price['rate'];
                    $rsWeighment->total = $rsWeighment->qty * $item_price['rate']; 
                    $rsWeighment->save();
                }

                $total = FarmerBillDetail::where('farmer_bill_details.farmer_bill_id','=',$rsDet->farmer_bill_id)->sum('total');

                $rs = FarmerBill::find($rsDet->farmer_bill_id);

                $rs->farmer_total_amount = $total;

                $rs->commission_amount = ($rs->farmer_total_amount * $rs->commission) / 100; 

                $rs->nett_amount        = ($rs->farmer_total_amount) - ($rs->commission_amount + $rs->cess_value + $rs->colly_value + $rs->freight_value); 

                $rs->bal_amount  =  $rs->nett_amount - $rs->advance_amount;

                $rs->save(); 

                $this->farmerBillRepo->dayBook($rs);
                $count++;

            }
        }        

        return $count. '  Record updated successfully.';
    }

   public function doDailyStatementExcel($request)
    {
         $this->excludePagination = true;
       
        $result = $this->doDailyReport($request);
 
    
        $filter = $request->filterParameters;
        $expense = $result['expense'];
        $total = $result['total'];
        $income = $result['income'];
        $result = $result['index'];

        Excel::create('daily_statement', function($excel) use ($result, $filter,$expense,$total, $income, $request){

            $excel->sheet('Records', function($sheet) use ($result, $filter,$expense,$total, $income,$request){
            $sheet->setWidth('A', 5);

                $row = 1;
                $col = 0;
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Daily Statement");

                //$sheet->mergeCells('A1:F1');

                $sheet->row(1, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });

               $sheet->cells('B5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('C5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('D5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('E5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('F5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
              
               $sheet->cells('G5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('H5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('I5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               
               $sheet->cells('J5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
            
               $sheet->cells('K5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('L5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

                if($request->filterParameters['search_value'] == 1){
                 $heading1 = "Purchase";
                 $heading2 = "All";
                }else if($request->filterParameters['search_value'] == 2){
                    $heading1  = "Edited Sales";
                     $heading2 = "Act Sales";
                }
                else if($request->filterParameters['search_value'] == 3){
                    $heading1  = "Purchase";
                    $heading2 = "Sales";
                } 
                  $heading3 = "Difference";    
                $row = $row + 2;
                $col = 0;
                $col = $col + 3; 
                $sheet->row(1, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });

                $sheet->setCellValueByColumnAndRow($col,$row, $heading1); 

                $col = $col + 3; 
                $sheet->setCellValueByColumnAndRow($col,$row, $heading2); 

                $col = $col + 3; 
                $sheet->setCellValueByColumnAndRow($col,$row, $heading3); 

                $row = $row + 2;
                $col = 1;

                $col = $col; 

                $sheet->cell('B'.$row.':C'.$row,function($cell){
                    $cell->setAlignment('left');    
                    $cell->setFontSize(12);
                    $cell->setFontWeight('bold');            
                });

  
                $sheet->setWidth('B', 12);  
                $sheet->setCellValueByColumnAndRow($col,$row,"S.No");
                $col = $col + 1; 
  
                $sheet->setWidth('C', 28);  
                $sheet->setCellValueByColumnAndRow($col,$row,"Item");

                $col = $col + 1; 
                $sheet->setWidth('D', 14);    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Nos");

                $col = $col + 1; 
                $sheet->setWidth('E', 12);  
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                    
                $sheet->setCellValueByColumnAndRow($col,$row,"Qty");
                $col = $col + 1; 
                $sheet->setWidth('F', 14);  
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                   
                $sheet->setCellValueByColumnAndRow($col,$row,"Amount");
                
                $col = $col + 1; 
                $sheet->setWidth('G', 12);  
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                   
                $sheet->setCellValueByColumnAndRow($col,$row,"Nos");
 
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('H', 15);                   
                $sheet->setCellValueByColumnAndRow($col,$row,"Qty");
                
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });  
                $sheet->setWidth('I', 15);                 
                $sheet->setCellValueByColumnAndRow($col,$row,"Amount");


                $col = $col + 1; 
                $sheet->setWidth('J', 12);  
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                   
                $sheet->setCellValueByColumnAndRow($col,$row,"Nos");
 
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('K', 15);                   
                $sheet->setCellValueByColumnAndRow($col,$row,"Qty");
                
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });  
                $sheet->setWidth('L', 15);                 
                $sheet->setCellValueByColumnAndRow($col,$row,"Amount");


                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                 
                 

                $sheet->row(2, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
                $sheet->cell('D'.$row.':L'.$row,function($cell){
                    $cell->setAlignment('right');    
                    $cell->setFontSize(12);
                    $cell->setFontWeight('bold');            
                });

             
                $s_no = 1;
                $row = $row + 1;   
                foreach($result as $key=>$data){
                    $col = 1; 
                    
                    $sheet->cells($row, function($cells) {
                            $cells->setAlignment('left');
                        });

                    $sheet->setCellValueByColumnAndRow($col,$row,$s_no);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['item_name']);

                    $col = $col + 1;       
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['n1']);
                    
                    $col = $col + 1;       
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['n2']);

                    $col = $col + 1;       
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['n3']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['n4']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['n5']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['n6']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['n7']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['n8']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['n9']);

                     
                    $sheet->setColumnFormat(array(    
                        'E'.$row.':'.'F'.$row => '0.00'
                    ));

                    $sheet->setColumnFormat(array(    
                        'H'.$row.':'.'I'.$row => '0.00'
                    ));

                    $sheet->setColumnFormat(array(    
                        'K'.$row.':'.'L'.$row => '0.00'
                    ));


                $row++;
                $s_no++;                    
                }
                $col = 1;  
                $row = $row + 1;
                $sheet->cells("B$row:L$row", function($cells){
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                });
                $col =  $col;  
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                });             
                $sheet->setCellValueByColumnAndRow($col,$row,"Total");
               
   
                $col = $col + 2;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$total['n1']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$total['n2']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$total['n3']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$total['n4']);


                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$total['n5']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$total['n6']);


                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$total['n7']);


                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$total['n8']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$total['n9']);

                $sheet->row($row , function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
                $sheet->setColumnFormat(array(    
                        'E'.$row.':'.'F'.$row => '0.00'
                    ));

                $sheet->setColumnFormat(array(    
                        'H'.$row.':'.'I'.$row => '0.00'
                    ));

                $sheet->setColumnFormat(array(    
                        'K'.$row.':'.'L'.$row => '0.00'
                ));

                $row=$row+2;
                $col = 0;
                   $sheet->cell('B'.$row.':I'.$row,function($cell){
                    $cell->setAlignment('right');    
                    $cell->setFontSize(12);
                    $cell->setFontWeight('bold');            
                });

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('left');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,'Excess Nos');

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$total['n4'] - $total['n1']);

                $col = $col + 2;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Left');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,'Excess Qty');


                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$total['n5'] - $total['n2']);

                $col = $col + 2;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('left');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,'Excess Value');

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$total['n6'] - $total['n3']);


                $row = $row + 2;

                $sheet->row($row, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });

                $col = 0;
                $col = $col + 1; 
                $sheet->setCellValueByColumnAndRow($col,$row,'Income'); 

                $row = $row + 2;

                $sheet->row($row, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });


               $sheet->cells('B'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('C'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('D'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

                $col = 1;
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,"S.No");

                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,"Ledger");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Right');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Amount");

                $sheet->cell('D'.$row,function($cell){
                    $cell->setAlignment('right');    
                    $cell->setFontSize(12);
                    $cell->setFontWeight('bold');            
                });

                $s_no = 1;
                $row = $row + 1;   
                foreach($income as $key=>$data){
                    $col = 1; 
                    
                    $sheet->cells($row, function($cells) {
                            $cells->setAlignment('left');
                        });

                    $sheet->setCellValueByColumnAndRow($col,$row,$s_no);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['ledger_name']);

                    $col = $col + 1;       
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['total']);

                    $sheet->setColumnFormat(array(    
                        'D'.$row => '0.00'
                    ));

                    $row++;
                    $s_no++;  

                   }

                $col = 1;  
                $row = $row + 1;
                $sheet->row($row, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
                $sheet->cells("B$row:D$row", function($cells){
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                });
                $col =  $col;  
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('left');
                });             
                $sheet->setCellValueByColumnAndRow($col,$row,"Total");
               
   
                $col = $col + 2;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$total['income_total']);

                $sheet->setColumnFormat(array(    
                        'D'.$row => '0.00'
                    ));


                $row = $row + 2;

                $sheet->row($row, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });

                $col = 0;
                $col = $col + 1; 
                $sheet->setCellValueByColumnAndRow($col,$row,'Expense'); 

                $row = $row + 2;

                $sheet->row($row, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });


               $sheet->cells('B'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('C'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('D'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

                $col = 1;
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,"S.No");

                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,"Ledger");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Right');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Amount");

                $sheet->cell('D'.$row,function($cell){
                    $cell->setAlignment('right');    
                    $cell->setFontSize(12);
                    $cell->setFontWeight('bold');            
                });

                $s_no = 1;
                $row = $row + 1;   
                foreach($expense as $key=>$data){
                    $col = 1; 
                    
                    $sheet->cells($row, function($cells) {
                            $cells->setAlignment('left');
                        });

                    $sheet->setCellValueByColumnAndRow($col,$row,$s_no);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['ledger_name']);

                    $col = $col + 1;       
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['total']);

                    $sheet->setColumnFormat(array(    
                        'D'.$row => '0.00'
                    ));

                    $row++;
                    $s_no++;  

                   }

                $col = 1;  
                $row = $row + 1;
                $sheet->row($row, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
                $sheet->cells("B$row:D$row", function($cells){
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                });
                $col =  $col;  
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('left');
                });             
                $sheet->setCellValueByColumnAndRow($col,$row,"Total");
               
   
                $col = $col + 2;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$total['expense_total']);

                $sheet->setColumnFormat(array(    
                        'D'.$row => '0.00'
                    ));
          
                 
                  
            });

        //})->download('xlsx');        
        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/daily_statement.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'daily_statement', $contents);

        return Response::json(array('path' => $file_path));  

    }


    public function doDailyStatementPrint($request)
    {
            $result = $this->doDailyReport($request);
            
            $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\DailyStatement";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            } else{

                $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\DailyStatement";
                if (class_exists($class_name)) {
                    $fpdf = App::make($class_name);
                }
            }


            $rs                 = $result;
            
            $rsTenantDetails    = TenantDetail::first();

            if($request->filterParameters['search_value'] == 1){
                $fpdf->heading1 = "Purchase";
                $fpdf->heading2 = "All";
            }else if($request->filterParameters['search_value'] == 2){
                $fpdf->heading1 = "Edited Sales";
                $fpdf->heading2 = "Act Sales";
            }
            else if($request->filterParameters['search_value'] == 3){
                $fpdf->heading1 = "Purchase";
                $fpdf->heading2 = "Sales";
            } 

            $fpdf->rs = $rs['index'];

            $fpdf->total = $rs['total'];

            $fpdf->income = $rs['income'];

            $fpdf->expense = $rs['expense'];
            
            $fpdf->rsTenantDetails = $rsTenantDetails;
            

            $fpdf->AliasNbPages();
            //$fpdf->AddPage();
            $fpdf->AddPage();
            
            $fpdf->body_content();          
            
            $contents = $fpdf->Output('', 'S');
            
            $file_path_arr = AppStorage::saveTempFolderPDF("report/daily_statement", $contents);
            
            return Response::json(array(
                'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
                
            ));
    }   

    public function doListByClosingBalance($request)
    {   
        $fields = array('ledgers.id', 'ledgers.name', DB::raw('(ledgers.opening_value_dr - ledgers.opening_value_cr)+(ifnull(sum(day_books.cash_debit),0)-ifnull(sum(day_books.cash_credit),0)) as closing_balance'),  DB::raw('true as setActive'));

        

        $query      = Ledger::leftJoin('day_books', function($join) use ($request) {
                                    $join->on("day_books.from_ledger_id","=","ledgers.id")
                                        ->where("day_books.transaction_date","<=", $request['current_date']);
                                        
                                })     
                               ->where("day_books.from_ledger_id","=", $request['ledger'])
                               ->orderBy('ledgers.name'); 

        $pre_result     = $query->get($fields);

        return $pre_result;   
    }

    public function doPrintPendingBill($request)
    {   
        $fields = array('farmer_bills.id', 'farmer_bills.farmer_date', 'farmer_bills.bal_amount', 'ledgers.id as ledger_id', 'ledgers.name', DB::raw('true as setActive'));

        $query      = FarmerBill::leftjoin('ledgers','ledgers.id', '=', 'farmer_bills.farmer_ledger_id')
                              ->where("farmer_bills.farmer_ledger_id","=", $request['ledger'])
                              ->where("farmer_bills.copy_bill","=", 0)
                              ->orderBy('ledgers.name'); 

        $pre_result     = $query->get($fields);

        return $pre_result;   
    }

    public function doPrint($request)
    { 
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
                
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Ledger";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Ledger";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

       
        $this->excludePagination = true;
        $rs        = $this->loadPreFormData($request['id']);

        $rsDetail  = $this->LoadItemDetails($request);

        $rsTenantDetails    = TenantDetail::first();

        $fpdf->rs = $rs;
        $fpdf->rsDetail = $rsDetail['index'];

        $fpdf->rsTenantDetails = $rsTenantDetails;


        $fpdf->AliasNbPages();
        
        //$fpdf->AddPage('L');

        $fpdf->AddPage('P');
        $fpdf->SetMargins(10,0,10);       
        
        //$fpdf->AddFont('mtcorsva','','mtcorsva.php');
        $fpdf->SetAutoPageBreak(true,10);        
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("master/Ledger", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }


    public function getLedger($request)
    {
        $ledger_name = $request->ledger_name;

        $fields     = array('ledgers.id', 'ledgers.name', 'ledgers.place', 'ledgers.is_default');
        
        $query      = Ledger::where('ledgers.is_archive', '=', 0); 
                    if($ledger_name != null)
                    {
                        $query->where('ledgers.name', 'like', $ledger_name.'%');
                    }
                    if( $request->leder_type_id >0)
                        $query->where('ledgers.account_type_id', $request->leder_type_id);

        $result     = $query->get($fields);
        
        return $result;
    }
}



