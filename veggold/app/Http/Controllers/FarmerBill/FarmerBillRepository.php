<?php

namespace App\Http\Controllers\FarmerBill;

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
use App\Models\CustomerBill;
use App\Models\CustomerBillDetail;
use App\Models\ConsignmentInvoiceDetail;
use App\Models\ConsignmentInvoice;
use App\Models\ConsignmentInvoiceExpense;
use App\Models\FarmerBill;
use App\Models\FarmerBillDetail;
use App\Models\FarmerBillWeightDetail;
use App\Models\Sale;
use App\Models\SalesDetail;
use App\Models\TenantDetail;
use App\Models\DayBook;
use App\Models\Ledger;
use App\Models\FarmerFreight; 
use App\Models\Company;
use App\Models\Payment;
use App\Models\FarmerBillExpense;
use App\Models\GeneralSetting;


use App\Http\Controllers\DefaultList\DefaultListRepository;

use App\Http\Controllers\GeneralSetting\GeneralSettingRepository;
use App\Http\Controllers\DayBook\DayBookRepository;
use Illuminate\Support\Str;


class FarmerBillRepository
{

    protected $defaultListRepo;
    protected $dayBookRepo;
    private $transaction_type;
    private $transaction_name;

    protected $generalSettingRepo;
    protected $ledgerRepo;
    public function __construct(DefaultListRepository $defaultListRepo, GeneralSettingRepository $generalSettingRepo, DayBookRepository $dayBookRepo)
    {
        $this->defaultListRepo      = $defaultListRepo;

        $this->generalSettingRepo      = $generalSettingRepo;

        $this->dayBookRepo      = $dayBookRepo;        

        $this->transaction_type = "FARMER BILL";
        $this->transaction_name = "FARMER BILL";
    }

    public function index($request, $print_flag=0)
    {
        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;
        $select_overall = isset($request['select_overall']) ? $request['select_overall'] : 0;

        $fields     = array('farmer_bills.id', 'farmer_bills.id as transaction_id', 'farmer_bills.farmer_date', 'farmer_bills.farmer_date as transaction_date', 'farmer_bills.farmer_ledger_id', 'farmer_ledgers.name as farmer_name', 'farmer_bills.bill_type', 'farmer_bills.previous_balance',   'farmer_bills.bal_amount', 'farmer_bills.closing_balance', 'farmer_bills.consignment_invoice', 'farmer_bills.direct_sales', DB::raw('0 as status'), DB::raw('true as setActive'),DB::raw('true as max_id'));
        
        $query      = FarmerBill::leftjoin('bill_groups','bill_groups.id', '=', 'farmer_bills.bill_group_id')
                                ->leftjoin('ledgers as farmer_ledgers','farmer_ledgers.id', '=', 'farmer_bills.farmer_ledger_id')
                                ->leftjoin('cash_credit_types','cash_credit_types.id', '=', 'farmer_bills.cash_credit_type_id')
                                
                                /* ->leftjoin('ledgers as customer_ledgers', 'customer_ledgers.id' , '=', 'farmer_bills.customer_ledger_id')*/
                                ->leftjoin('farmer_bill_details','farmer_bill_details.farmer_bill_id', '=', 'farmer_bills.id')
                                ->groupBy('farmer_bills.id');
                                
                                if($print_flag==1)
                                    $query = $query->orderBy('farmer_bills.id', 'ASC')
                                                   ->orderBy('farmer_bills.farmer_date', 'ASC');
                                else
                                    $query = $query->orderBy('farmer_bills.id', 'DESC')
         
                                                   ->orderBy('farmer_bills.farmer_date', 'DESC');

        $query = $this->reportSearchCriteria($request, $query);
        
        $query = AppUtils::searchIndex($request, $query);
 
        //Here we take count of records for pagination in frontend html page
        $totalRows = collect($query->get($fields))->count();


        //Here we take record per page for html page
        if($request['type']['print_type'] != "bulk_print")
        {
            $query  = $query->skip($recordPerPage * ($curPage-1))
                            ->take($recordPerPage);
        }

        $result     = $query->get($fields);

        foreach ($result as $key => $value) {
            $count = FarmerBillDetail::where('farmer_bill_details.farmer_bill_id',$value["id"])->where('farmer_bill_details.status',1)->count();
            if($count > 0)
                $result[$key]['status'] = 1; 
        }

        
        return array('index'         => $result,
                     'totalRows'     => $totalRows,
                    );       
    }

    public function loadPreFormData($id)
    {
        $fields     = array('farmer_bills.id', 'farmer_bills.id as transaction_id', 'farmer_bills.invoice_no', 'farmer_bills.farmer_date', 'farmer_bills.invoice_date', 'farmer_bills.farmer_ledger_id', 'farmer_ledgers.name as farmer_name', 'farmer_ledgers.regional_name as farmer_regional_name', 'farmer_bills.bill_group_id', 'farmer_bills.bill_type', 'farmer_bills.cash_credit_type_id', 'farmer_bills.user_type', 'farmer_bills.place', 'farmer_bills.farmer_total_no', 'farmer_bills.farmer_total_weight', 'farmer_bills.farmer_total_qty', 'farmer_bills.lorry_no', 'farmer_bills.farmer_total_less_qty',  'farmer_bills.farmer_total_act_qty', 'farmer_bills.farmer_total_amount',  'farmer_bills.total_expenses_amount', 'farmer_bills.total_net_expenses_amount', 'farmer_bills.cash_ledger_old_id', 'farmer_bills.cash_ledger_id', 'farmer_bills.commission', 'farmer_bills.commission_amount', 'farmer_bills.cess_value', 'farmer_bills.colly_value', 'farmer_bills.nett_amount', 'farmer_bills.freight_value', 'farmer_bills.advance_amount', 'farmer_bills.bal_amount', 'farmer_bills.previous_balance', 'farmer_bills.closing_balance', 'farmer_bills.copy_bill',  'farmer_bills.payment_id', 'farmer_bills.cash_payment_amount', 'farmer_bills.expenses_per_bag', 'farmer_bills.unloading_charges', 'farmer_bills.description',  'farmer_bills.consignment_invoice','farmer_bills.direct_sales', 'farmer_bills.expenses_per_bag_value',   DB::raw('true as setActive'));
        
        $query      = FarmerBill::leftjoin('ledgers as farmer_ledgers','farmer_ledgers.id', '=', 'farmer_bills.farmer_ledger_id')
                                  ->where('farmer_bills.id', $id); 


        $result     = $query->first($fields);

        return $result;
    }

  
    public function LoadFarmerDetails($id, $groupBy=0)
    {
        $fields     = array('farmer_bill_details.id', 'farmer_bill_details.farmer_bill_id', 'farmer_bill_details.sale_id', 'farmer_bill_details.customer_ledger_id', 'customer_ledgers.name as customer_name', 'farmer_bill_details.item_id', 'items.name as item_name', 'items.regional_name',  DB::raw('sum(farmer_bill_details.no) as no'),  DB::raw('sum(farmer_bill_details.weight) as weight'), 'farmer_bill_details.unit', 'farmer_bill_details.unit_id',  DB::raw('sum(farmer_bill_details.qty) as qty'),  DB::raw('sum(farmer_bill_details.less_qty) as less_qty'),  DB::raw('sum(farmer_bill_details.act_qty) as act_qty'), 'farmer_bill_details.rate',  DB::raw('sum(farmer_bill_details.total) as total'), DB::raw('group_concat(farmer_bill_details.id) as farmer_weight'), 'farmer_bill_details.vilasam', 'farmer_bill_details.status', 'farmer_bill_details.direct_sales', DB::raw('true as setActive'), DB::raw("'EDIT' as DB_ACTION"));

        $query       = FarmerBillDetail::leftjoin('ledgers as customer_ledgers', 'customer_ledgers.id' , '=', 'farmer_bill_details.customer_ledger_id')
                                        // ->leftjoin('farmer_bill_weight_details', 'farmer_bill_weight_details.farmer_bill_detail_id', '=', 'farmer_bill_details.id'), DB::raw('group_concat(FORMAT(farmer_bill_weight_details.weight, 0)) as farmer_weight')
                                        ->leftjoin('items','items.id', '=', 'farmer_bill_details.item_id')
                                        ->where('farmer_bill_details.farmer_bill_id', '=', $id);
                                        
        if($groupBy==1){            
            $query       =  $query->groupBy('farmer_bill_details.item_id') //->groupBy('farmer_bill_details.customer_ledger_id')
                                  ->groupBy('farmer_bill_details.rate');
        }
        else{
            $query       =  $query->groupBy('farmer_bill_details.id');
        }
        //dd($query->toSql()); 

        $result     = $query->get($fields);
        
        foreach ($result as $key => $value) {
            $result[$key]['sales_details'] = $this->LoadFarmerWeightDetails($value['id']);
        }

        return $result;
    }


    public function LoadExpenseDetailList($id, $groupBy=0)
    {
        $fields     = array('farmer_bill_expenses.id', 'farmer_bill_expenses.transaction_id',  'farmer_bill_expenses.ledger_id', 'ledgers.name as ledger_name', 'farmer_bill_expenses.amount', 'farmer_bill_expenses.add_or_less','farmer_bill_expenses.exp_bags', 'farmer_bill_expenses.no_of_bags', DB::raw('true as setActive'), DB::raw("'EDIT' as DB_ACTION"));

        $query       = FarmerBillExpense::leftjoin('ledgers','ledgers.id', '=', 'farmer_bill_expenses.ledger_id')->where('farmer_bill_expenses.transaction_id', '=', $id);
                                        
        $query       =  $query->groupBy('farmer_bill_expenses.id');
        
        $result     = $query->get($fields);
        
        return $result;
    }

    public function LoadConsignmentInvoices()
    {
        $fields     = array('farmer_bills.id', 'farmer_bills.invoice_no', 'farmer_bills.invoice_date');

        $data       = FarmerBill::where('farmer_bills.bill_type', '=', 1)
                                    ->where('farmer_bills.consignment_invoice', '=', 0)
                                    ->get($fields);

        return $data;
    }


    public function doDuplicateCheckVilasam($request)
    {
         
        $result      = FarmerBillDetail::where('farmer_bill_details.vilasam','=',$request->vilasam)
                                  ->count();                       
                           
        return $result;
    }


    public function doGetVilasam($request)
    {
        $fields     = array('farmer_bills.id as transaction_id', 'farmer_bills.id as farmer_bill_id', 'farmer_bill_details.id as detail_id', 'farmer_bills.bill_type as farmer_bill_type', 'farmer_bill_details.vilasam');

        $query      = FarmerBill::leftjoin('farmer_bill_details','farmer_bill_details.farmer_bill_id', '=', 'farmer_bills.id')
                                  ->where('farmer_bill_details.consignment_invoice','=',0)
                                  ->where('farmer_bill_details.item_id', '=', $request->item_id);
        
        $general_settings = GeneralSetting::first();

        if($general_settings['enable_vilasam_for_direct_bills'] == 1)
        {
           $query->where('farmer_bills.bill_type', '>', 0)
                 ->where('farmer_bill_details.vilasam','!=',null);
        }
        else
           $query->where('farmer_bills.bill_type', '=', 1);

        $data = $query->get($fields) ;                         
                           
        return $data;
    }




    public function doGetConsignmentInvoiceDetails($request)
    {

        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;


        $fields     = array('farmer_bills.id', 'farmer_bill_details.farmer_bill_id', 'farmer_bill_details.id as farmer_bill_detail_id',  'farmer_bills.farmer_ledger_id', 'farmer_ledgers.name as farmer_name',   'farmer_ledgers.place',  'farmer_bills.farmer_date', 'farmer_bill_details.item_id', 'items.name as item_name', 'items.regional_name',  DB::raw('sum(farmer_bill_details.no) as no'),  DB::raw('sum(farmer_bill_details.no) as act_no'),  DB::raw('sum(farmer_bill_details.weight) as weight'),   DB::raw('sum(farmer_bill_details.weight) as act_weight'), 'farmer_bill_details.unit', 'farmer_bill_details.unit_id',  DB::raw('sum(farmer_bill_details.qty) as qty'),  DB::raw('sum(farmer_bill_details.less_qty) as less_qty'),  DB::raw('sum(farmer_bill_details.act_qty) as act_qty'), 'farmer_bill_details.rate',  DB::raw('sum(farmer_bill_details.total) as total'), DB::raw('sum(farmer_bill_details.total) as act_total'), DB::raw('group_concat(farmer_bill_details.id) as farmer_weight'), 'farmer_bill_details.vilasam', DB::raw('true as setActive'), DB::raw("'EDIT' as DB_ACTION"));

        $query       = FarmerBillDetail::leftjoin('farmer_bills', 'farmer_bills.id', '=', 'farmer_bill_details.farmer_bill_id')
                                   ->leftjoin('ledgers as farmer_ledgers', 'farmer_ledgers.id' , '=', 'farmer_bills.farmer_ledger_id')
                                   ->leftjoin('items','items.id', '=', 'farmer_bill_details.item_id')
                                   ->where('farmer_bill_details.consignment_invoice','=',0)
                                   ->where('farmer_bill_details.vilasam_status','=',1)
                                   ->where('farmer_bills.bill_type','=',1)
                                   ->groupBy('farmer_bill_details.id');


        if(isset($request->lot_no))
            $query->where('farmer_bill_details.vilasam', '=', $request->lot_no); 

        if($request->id > 0)
                   $query->where('farmer_bill_details.farmer_bill_id', '=', $request->id);  

        if(isset($request->edit_bill_no))
             $query->orwhere('farmer_bill_details.farmer_bill_id', '=', $request->edit_bill_no);


        $totalRows = collect($query->get($fields))->count();
        
        $query  = $query->skip($recordPerPage * ($curPage-1))
                            ->take($recordPerPage);                       
 
        $result     = $query->get($fields);
        
        return array('index'         => $result,
                     'totalRows'     => $totalRows,
                    );   
    }


    public function doGetConsignmentInvoiceExpenseDetails($request)
    {
        $rs = FarmerBill::find($request->id);

        $general_settings = GeneralSetting::first();

        $record = array();

        if($rs->expenses_per_bag >0)
        { 
          $data = array();
          $data['farmer_bill_expense_id']  = $rs->id;
          $data['ledger_id']    =  $general_settings['farmer_expense_account_id'];
          $data['ledger_name']  =  $this->FindAccountName($general_settings['farmer_expense_account_id']);
          $data['amount']       =  $rs->expenses_per_bag_value;
          $data['setActive']    =  true;
          $data['farmer_bill_generated']    =  true;

          array_push($record,$data);
        }
        if($rs->freight_value >0)
        { 
          $data = array();
          $data['farmer_bill_expense_id']  = $rs->id;
          $data['ledger_id']    =  $general_settings['frieght_account_id'];
          $data['ledger_name']  =  $this->FindAccountName($general_settings['frieght_account_id']);
          $data['amount']       =  $rs->freight_value;
          $data['setActive']    =  true;
          $data['farmer_bill_generated']    =  true;

          array_push($record,$data);
        }
        if($rs->commission >0)
        { 
          $data = array();
          $data['farmer_bill_expense_id']  = $rs->id;
          $data['ledger_id']    =  $general_settings['commission_account_id'];
          $data['ledger_name']  =  $this->FindAccountName($general_settings['commission_account_id']);
          $data['commission']   =  $rs->commission;
          $data['amount']       =  $rs->commission_amount;
          $data['setActive']    =  true;
          $data['farmer_bill_generated']    =  true;

          array_push($record,$data);
        }
        if($rs->unloading_charges >0)
        { 
          $data = array();
          $data['farmer_bill_expense_id']  = $rs->id;
          $data['ledger_id']    =  $general_settings['Unloading_charges_account_id'];
          $data['ledger_name']  =  $this->FindAccountName($general_settings['Unloading_charges_account_id']);
          $data['amount']       =  $rs->unloading_charges;
          $data['setActive']    =  true;
          $data['farmer_bill_generated']    =  true;

          array_push($record,$data);
        }
 

        $fields     = array('farmer_bill_expenses.id', 'farmer_bill_expenses.transaction_id as farmer_bill_expense_id',  'farmer_bill_expenses.ledger_id', 'ledgers.name as ledger_name', 'farmer_bill_expenses.amount', 'farmer_bill_expenses.add_or_less','farmer_bill_expenses.exp_bags', 'farmer_bill_expenses.no_of_bags', DB::raw('true as setActive, true as farmer_bill_generated'),  DB::raw("'EDIT' as DB_ACTION"));

        $query       = FarmerBillExpense::leftjoin('ledgers','ledgers.id', '=', 'farmer_bill_expenses.ledger_id')
                                        ->where('farmer_bill_expenses.transaction_id', '=', $request->id);
                                        
        $query       =  $query->groupBy('farmer_bill_expenses.id');
       
        $result     = $query->get($fields);
        
        if(count($result)>0)
        {
            foreach($result as $data)
            {
                array_push($record,$data);
            }
        }

        
        return $record;
    }

    public function FindAccountName($id)
    {
        $ledger = Ledger::find($id);

        return $ledger['name'];
    }

    public function LoadFarmerWeightDetails($id)
    {
        $fields     = array('farmer_bill_weight_details.id', 'farmer_bill_weight_details.farmer_bill_detail_id', 'farmer_bill_weight_details.weight');

        $data       = FarmerBillWeightDetail::where('farmer_bill_weight_details.farmer_bill_detail_id', '=', $id)
                                    ->get($fields);

        return $data;
    }

    public function LoadWeightLists($id)
    {
        $fields     = array('farmer_bill_details.id', 'farmer_bill_details.farmer_bill_id', 'farmer_bill_details.sale_id', 'farmer_bill_details.customer_ledger_id', 'customer_ledgers.name as customer_name', 'farmer_bill_details.item_id', 'items.name as item_name', 'farmer_bill_details.unit', 'farmer_bill_weight_details.weight', DB::raw('true as setActive'));

        $query       = FarmerBillDetail::leftjoin('ledgers as customer_ledgers', 'customer_ledgers.id' , '=', 'farmer_bill_details.customer_ledger_id')
                                        ->leftjoin('farmer_bill_weight_details', 'farmer_bill_weight_details.farmer_bill_detail_id', '=', 'farmer_bill_details.id')
                                        ->leftjoin('items','items.id', '=', 'farmer_bill_details.item_id')
                                        ->where('farmer_bill_details.farmer_bill_id', '=', $id);

        $result     = $query->get($fields);

        return $result;
    }

    public function doListByCustomer($request)
    {   
        
        //display the farmer details list based on customer
        $fields = array(DB::raw('0 as id'), DB::raw('group_concat(farmer_bill_details.id) as farmer_id'), 'farmer_bill_details.farmer_bill_id', 'farmer_bill_details.sale_id', 'farmer_bill_details.customer_ledger_id', 'customer_ledgers.name as customer_name', 'farmer_bill_details.item_id', 'items.name as item_name',  DB::raw('SUM(farmer_bill_details.no)  as no'), 'farmer_bill_details.unit', DB::raw('SUM(farmer_bill_details.qty) as qty'), DB::raw('SUM(farmer_bill_details.less_qty) as less_qty'), DB::raw('SUM(farmer_bill_details.act_qty) as act_qty'), 'farmer_bill_details.rate', DB::raw('SUM(farmer_bill_details.total) as total'), 'customer_ledgers.place', DB::raw('true as setActive'));

        $query       = FarmerBillDetail::leftjoin('items','items.id', '=', 'farmer_bill_details.item_id')
                                        ->leftjoin('ledgers as customer_ledgers', 'customer_ledgers.id' , '=', 'farmer_bill_details.customer_ledger_id')
                                        ->leftjoin('farmer_bills', 'farmer_bills.id', '=', 'farmer_bill_details.farmer_bill_id')
                                        ->where('farmer_bill_details.customer_ledger_id', '=', $request['customer_ledger']['id'])
                                        ->where('farmer_bills.farmer_date', '<=', $request['customer_date'])
                                        ->where('farmer_bill_details.status', 0)
                                        ->groupBy('items.name')
                                        ->groupBy('farmer_bill_details.rate')
                                        ->orderBy('farmer_bill_details.id', 'ASC');
        //dd($query->toSql());
        $result     = $query->get($fields);

        //previous balance based on customer balance list

        // //opening balance
        // $cash_opn = "(IFNULL(ledgers.opening_value_dr,0) - IFNULL(ledgers.opening_value_cr, 0) + IFNULL(sum(day_books.cash_debit), 0) - IFNULL(sum(day_books.cash_credit), 0))";

        // //closing balance
        // $cash_cls = "(IFNULL(day_book.cash_debit, 0) - IFNULL(day_book.cash_credit, 0))";

        // $pre_fields = array(DB::raw("ledgers.id, ledgers.name, ledgers.opening_value_cr, ledgers.opening_value_dr, 0 as cash_opening, 0 as cash_credit, 0 as cash_debit, 0 as cash_closing, true as setActive, {$cash_opn} as cash_opening, ({$cash_opn}+{$cash_cls}) as cash_closing, IFNULL(day_book.cash_credit, 0) as cash_credit, IFNULL(day_book.cash_debit, 0) as cash_debit"));   
    

        // $condition = "(transaction_date BETWEEN '{$request['customer_date']}' AND '{$request['customer_date']}')";

        // $daybook_query = DB::raw("(SELECT from_ledger_id, transaction_date, SUM(cash_credit) AS cash_credit, SUM(cash_debit) AS cash_debit  FROM  day_books  where {$condition}  GROUP  BY 1) day_book");

        // $pre_query      = Ledger::leftjoin('day_books', function($join) use ($request) {
        //                          $join->on("day_books.from_ledger_id","=",'ledgers.id')
        //                         ->where("day_books.transaction_date","<", $request['customer_date'])
        //                         ->where("day_books.from_ledger_id","=", $request['customer_ledger']['id']);
        //                     })

        //                     ->leftjoin($daybook_query, function($join) use ($request) {
        //                         $join->on("day_book.from_ledger_id","=",'ledgers.id')
        //                         ->where("day_books.transaction_date","<", $request['customer_date'])
        //                         ->where("day_books.from_ledger_id","=", $request['customer_ledger']['id']);
        //                     })
        //                     ->where('ledgers.account_type_id', '=', 3) 
        //                     ->orderBy('ledgers.name');
           
        // $from_array = array('current_date' => $request['customer_date'] , 'ledger' => $request['customer_ledger']['id']);
        
            
        // $pre_result     = $this->ledgerRepo->doListByClosingBalance($from_array);  

        $date = date('Y-m-d',strtotime($request['customer_date']));

        $fields = array('ledgers.id', 'ledgers.name', DB::raw('(ledgers.opening_value_dr - ledgers.opening_value_cr)+(ifnull(sum(day_books.cash_debit),0)-ifnull(sum(day_books.cash_credit),0)) as cash_closing'),  DB::raw('true as setActive'));

        

        $query      = Ledger::leftJoin('day_books', function($join) use ($request,$date) {
                                    $join->on("day_books.from_ledger_id","=","ledgers.id")
                                         ->where("day_books.transaction_date","<=", $date);                                       
                                })     
                               ->where("ledgers.id","=", $request['customer_ledger']['id'])
                               ->orderBy('ledgers.name'); 

        $pre_result     = $query->get($fields);


        return array('customers'         => $result,
                     'balance_list'      => $pre_result,
                    );   
    }

    public function doDropDownByCustomer($request){

        $fields     = array('ledgers.id', 'ledgers.name', 'ledgers.place', 'ledgers.is_default');
        $query      = FarmerBill::leftjoin('farmer_bill_details', 'farmer_bill_details.farmer_bill_id', '=', 'farmer_bills.id')
                                ->leftjoin('ledgers', 'ledgers.id', '=', 'farmer_bill_details.customer_ledger_id')
                                ->where('farmer_bills.farmer_date', '<=', $request['customer_date'])
                                ->where('farmer_bill_details.status', '=', 0)
                                ->groupBy('ledgers.id')
                                ->orderBy('ledgers.name', 'ASC');


        $result     = $query->get($fields);

        return array('data'         => $result
                  ); 
    }

    public function vilasamDropDownList($id){

        $fields     = array('farmer_bill_details.vilasam');

        $query      = FarmerBillDetail::where('farmer_bill_details.vilasam','!=',null)
                                      ->orderBy('farmer_bill_details.vilasam', 'ASC');
        
 

        $result     = $query->get($fields);
  
        return $result;
    }

    public function store($request){

        $id = isset($request->id) ? $request->id : 0;

        $maxID = FarmerBill::max('id');
        
        if($id > 0)
        {
            $maxID = FarmerBill::where('id', '<', $id)->max('id');
        }  

        $rsDetails = FarmerBill::find($maxID);      

        // if($rsDetails->farmer_date >= $request->farmer_date)
        // {
        //     return response()->json(['message' => 'date_lessthan'], 400);     
        // } 

        DB::beginTransaction();
        try 
        {

            if ($id > 0 ) 
            {
                $rs = FarmerBill::find($id);
                $rs->updated_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
            } 
            else 
            {               
                $rs = new FarmerBill;
                $rs->created_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
            }

            $rs->farmer_date     = $request->farmer_date;
            $rs->invoice_no      = $request->invoice_no;
            $rs->invoice_date    = $request->invoice_date;
            //$rs->bill_group_id       = $request->bill_group['id'];
            $rs->farmer_ledger_id    = $request->farmer_ledger['id'];
            $rs->bill_type           = $request->bill_type;
            //$rs->farmer_ledger_id    = $request->farmer_ledger_id;
           // $rs->cash_credit_type_id  = $request->cash_credit_type['id'];
            //$rs->user_type  = $request->user_type;
            $rs->place                  = $request->place;
            $rs->lorry_no               = isset($request->lorry_no) ? $request->lorry_no :  null;

            $rs->farmer_total_no               = $request->farmer_total_no;
            $rs->farmer_total_weight            = $request->farmer_total_weight;
            $rs->farmer_total_qty               = $request->farmer_total_qty;
            // $rs->farmer_total_less_qty               = $request->farmer_total_less_qty;
            // $rs->farmer_total_act_qty               = $request->farmer_total_act_qty;
            $rs->farmer_total_amount               = $request->farmer_total_amount;
            $rs->total_expenses_amount             = $request->total_expenses_amount;
            $rs->total_net_expenses_amount         = $request->total_net_expenses_amount;

            $rs->previous_balance   = $request->previous_balance;
            $rs->closing_balance    = $request->closing_balance;

            $rs->commission = $request->commission;
            $rs->commission_amount = $request->commission_amount;
            $rs->freight_value = $request->freight_value;
            $rs->expenses_per_bag = $request->expenses_per_bag;
            $rs->expenses_per_bag_value = $request->expenses_per_bag_value;
            $rs->unloading_charges = $request->unloading_charges;
            //$rs->cess_value = $request->cess_value;
            //$rs->colly_value = $request->colly_value;
            $rs->nett_amount = $request->nett_amount;
           // $rs->cash_ledger_old_id = $request->petty_cash_old['id'];
          //  $rs->freight_id = $request->freight_id;
            //$rs->cash_ledger_id = $request->petty_cash['id'];
            //$rs->advance_amount = $request->advance_amount;
            $rs->bal_amount = $request->bal_amount;
            $rs->description = $request->description;

           // $rs->payment_id          = isset($request->payment_id) ? $request->payment_id : null;
            //$rs->cash_payment_amount = isset($request->cash_payment_amount) ? $request->cash_payment_amount : 0;

            $rs->save();

            // if($rs->payment_id > 0){
            //     $rsPayment = Payment::find($rs->payment_id);
            //     $rsPayment->farmer_bill_id = $rs->id;
            //     $rsPayment->save();
            // }


            if($request->freight_id != NULL)
            {
                FarmerFreight::whereIn('id',explode(",",$request->freight_id))->update(['status'=>1]);
            }

            
            if ($id > 0 )   
            {
                foreach ($request['farmer_detail_list_delete'] as $item)
                {                    
                    if(isset($item['id']))
                    {
                        FarmerBillWeightDetail::where('farmer_bill_weight_details.farmer_bill_detail_id', '=', $item['id'])->delete();
                        $rsDet = FarmerBillDetail::where("id", $item['id']);
                        $rsDet->delete(); 

                        if(isset($item['sale_id'])) 
                            Sale::where('id',$item['sale_id'])->update(['status'=>0]);
                    }
                }
                foreach ($request['farmer_detail_list'] as $item)
                {
                    $record_status = isset($item['status']) ? $item['status'] : 0;
                    if($record_status==0)
                        FarmerBillWeightDetail::where('farmer_bill_weight_details.farmer_bill_detail_id', '=', $item['id'])->delete();
                }
            }

            foreach ($request['farmer_detail_list'] as $item)
            {
                $record_status = isset($item['status']) ? $item['status'] : 0;
                if($record_status==0){
                    $DB_ACTION = ($item['id'] > 0) ? 'EDIT' : 'ADD';
                    if($DB_ACTION == 'EDIT')
                        $rsDet = FarmerBillDetail::find($item['id']);
                    else 
                        $rsDet = new FarmerBillDetail;
                    

                    $rsDet->farmer_bill_id = $rs->id;    			
                   
                    $rsDet->sale_id = isset($item['sale_id']) ? $item['sale_id'] : NULL;

                    $rsDet->customer_ledger_id    =isset($item['customer_ledger_id']) ? $item['customer_ledger_id'] : NULL; // $item['customer_ledger']['id'];//
                    $rsDet->item_id               =$item['item_id']; //$item['item']['id'];

                    //$rsDet->cooly                  =$item['cooly'];
                    
                    $rsDet->no                  = $item['no'];
                    $rsDet->weight              = $item['weight'];
                    $rsDet->unit                = isset($item['unit']) ? $item['unit'] : NULL; //$item['unit'];
                    $rsDet->unit_id             = isset($item['unit_id']) ? $item['unit_id'] : NULL; //$item['unit_id'];
                    $rsDet->qty                 = $item['qty'];
                    $rsDet->vilasam             = isset($item['vilasam']) ? $item['vilasam'] : NULL;
                    // $rsDet->less_qty            = isset($item['less_qty']) ? $item['less_qty'] : 0;
                    // $rsDet->act_qty             = $item['act_qty'];
                    $rsDet->rate                = $item['rate'];
                    $rsDet->total               = $item['total'];
                    $rsDet->save();

                    if($rsDet->sale_id != NULL)
                    {
                        Sale::where('id',$item['sale_id'])->update(['status'=>1]);
                    }

                	foreach ($item['sales_details'] as $sales_det)
                	{
                       	if($item['unit'] === "Kgs")
                        {                            
    	                    $rsDet1 = new FarmerBillWeightDetail;
    	                       
                    	    $rsDet1->farmer_bill_id = $rsDet->farmer_bill_id;

    	                    $rsDet1->farmer_bill_detail_id = $rsDet->id;
    	             
    	                    $rsDet1->weight = $sales_det['weight'];
    	    
    	                    $rsDet1->save();
                        }
                	}                    
                }
            }


            if ($id > 0 )   
            {   
                foreach ($request['expense_detail_list_delete'] as $data)
                {                    
                    if(isset($data['id']))
                    {   
                        if($data['id'] > 0){                     
                            $rsExpDet = FarmerBillExpense::where("id", $data['id']);
                            $rsExpDet->delete();
                        }
                    }
                }               
            }

            $expense_detail_array = array();

            foreach ($request['expense_detail_list'] as $key => $data)
            {
            
                $DB_ACTION = ($data['id'] > 0) ? 'EDIT' : 'ADD';
                
                if($DB_ACTION == 'EDIT')
                    $rsExpDet = FarmerBillExpense::find($data['id']);
                else 
                    $rsExpDet = new FarmerBillExpense;
                
                $rsExpDet->transaction_id   = $rs->id;               
                $rsExpDet->ledger_id        = $data['ledger_id']; 
                $rsExpDet->exp_bags         = $data['exp_bags'];
                $rsExpDet->no_of_bags       = $data['no_of_bags'];
                $rsExpDet->amount           = $data['amount'];
                $rsExpDet->save();

                array_push($expense_detail_array,$rsExpDet);
            } 


            //$this->dayBook($rs);

            $general_settings = GeneralSetting::first();

            if($rs->bill_type ==1)
            {

                if($rs->id > 0)
                {
                    $this->dayBookRepo->dayBookDelete($this->transaction_name, $rs->id);
                }

         
                    if($rs->freight_value >0)
                    {
                        //freight a/c
                        $dataBookData = array();
                        $dataBookData['transaction_id']   = $rs->id;
                        $dataBookData['transaction_name'] = $this->transaction_name;
                        $dataBookData['date']             = $rs->farmer_date;
                        $dataBookData['from_ledger_id']   = $rs->farmer_ledger_id;
                        $dataBookData['to_ledger_id']     = $general_settings['frieght_account_id'];
                        $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
                        $dataBookData['cash_credit']      = 0.00;
                        $dataBookData['cash_debit']       = $rs->freight_value;
                       
                        $this->dayBookRepo->dayBookAdd($dataBookData);
                        //freight a/c
                        $dataBookData = array();
                        $dataBookData['transaction_id']   = $rs->id;
                        $dataBookData['transaction_name'] = $this->transaction_name;
                        $dataBookData['date']             = $rs->farmer_date;
                        $dataBookData['from_ledger_id']   = $general_settings['frieght_account_id'];
                        $dataBookData['to_ledger_id']     = $rs->farmer_ledger_id;
                        $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
                        $dataBookData['cash_credit']      = $rs->freight_value;
                        $dataBookData['cash_debit']       = 0.00;
                        $this->dayBookRepo->dayBookAdd($dataBookData);
                    }

                    if($rs->unloading_charges >0)
                    {
                        //unloading charges a/c
                        $dataBookData = array();
                        $dataBookData['transaction_id']   = $rs->id;
                        $dataBookData['transaction_name'] = $this->transaction_name;
                        $dataBookData['date']             = $rs->farmer_date;
                        $dataBookData['from_ledger_id']   = $rs->farmer_ledger_id;
                        $dataBookData['to_ledger_id']     = $general_settings['Unloading_charges_account_id'];
                        $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
                        $dataBookData['cash_credit']      = 0.00;
                        $dataBookData['cash_debit']       = $rs->unloading_charges;
                       
                        $this->dayBookRepo->dayBookAdd($dataBookData);
                        
                        //unloading charges a/c
                        $dataBookData = array();
                        $dataBookData['transaction_id']   = $rs->id;
                        $dataBookData['transaction_name'] = $this->transaction_name;
                        $dataBookData['date']             = $rs->farmer_date;
                        $dataBookData['from_ledger_id']   = $general_settings['Unloading_charges_account_id'];
                        $dataBookData['to_ledger_id']     = $rs->farmer_ledger_id;
                        $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
                        $dataBookData['cash_credit']      = $rs->unloading_charges;
                        $dataBookData['cash_debit']       = 0.00;
                        $this->dayBookRepo->dayBookAdd($dataBookData);
                    }

                    if($rs->expenses_per_bag_value >0)
                    {
                        //unloading charges a/c
                        $dataBookData = array();
                        $dataBookData['transaction_id']   = $rs->id;
                        $dataBookData['transaction_name'] = $this->transaction_name;
                        $dataBookData['date']             = $rs->farmer_date;
                        $dataBookData['from_ledger_id']   = $rs->farmer_ledger_id;
                        $dataBookData['to_ledger_id']     = $general_settings['farmer_expense_account_id'];
                        $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
                        $dataBookData['cash_credit']      = 0.00;
                        $dataBookData['cash_debit']       = $rs->expenses_per_bag_value;
                       
                        $this->dayBookRepo->dayBookAdd($dataBookData);
                        
                        //unloading charges a/c
                        $dataBookData = array();
                        $dataBookData['transaction_id']   = $rs->id;
                        $dataBookData['transaction_name'] = $this->transaction_name;
                        $dataBookData['date']             = $rs->farmer_date;
                        $dataBookData['from_ledger_id']   = $general_settings['farmer_expense_account_id'];
                        $dataBookData['to_ledger_id']     = $rs->farmer_ledger_id;
                        $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
                        $dataBookData['cash_credit']      = $rs->expenses_per_bag_value;
                        $dataBookData['cash_debit']       = 0.00;
                        $this->dayBookRepo->dayBookAdd($dataBookData);
                    }
                    
                    if(count($expense_detail_array) >0)
                    {
                        foreach($expense_detail_array as $data)  
                        {
                             
                            $dataBookData = array();
                            $dataBookData['transaction_id']   = $rs->id;
                            $dataBookData['transaction_name'] = $this->transaction_name;
                            $dataBookData['date']             = $rs->farmer_date;
                            $dataBookData['from_ledger_id']   = $rs->farmer_ledger_id;
                            $dataBookData['to_ledger_id']     = $data['ledger_id'];
                            $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
                            $dataBookData['cash_credit']      = 0.00;
                            $dataBookData['cash_debit']       = $data['amount'];
                            $this->dayBookRepo->dayBookAdd($dataBookData);

                            $dataBookData = array();
                            $dataBookData['transaction_id']   = $rs->id;
                            $dataBookData['transaction_name'] = $this->transaction_name;
                            $dataBookData['date']             = $rs->farmer_date;
                            $dataBookData['from_ledger_id']   = $data['ledger_id'];
                            $dataBookData['to_ledger_id']     = $rs->farmer_ledger_id;
                            $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
                            $dataBookData['cash_credit']      = $data['amount'];
                            $dataBookData['cash_debit']       = 0.00;
                            $this->dayBookRepo->dayBookAdd($dataBookData);
                        
                        }

                    }
            }         

            if($rs->bill_type ==2)
            {

                if($rs->id > 0)
                {
                    $this->dayBookRepo->dayBookDelete($this->transaction_name, $rs->id);
                }

                    $dataBookData = array();
                    $dataBookData['transaction_id']   = $rs->id;
                    $dataBookData['transaction_name'] = $this->transaction_name;
                    $dataBookData['date']             = $rs->farmer_date;
                    $dataBookData['from_ledger_id']   = $rs->farmer_ledger_id;
                    $dataBookData['to_ledger_id']     = $general_settings['purchase_account_id'];
                    $dataBookData['cash_credit']      = $rs->nett_amount;
                    $dataBookData['cash_debit']       = 0.00;
                   
                    $this->dayBookRepo->dayBookAdd($dataBookData);
                    //purchase a/c
                    $dataBookData = array();
                    $dataBookData['transaction_id']   = $rs->id;
                    $dataBookData['transaction_name'] = $this->transaction_name;
                    $dataBookData['date']             = $rs->farmer_date;
                    $dataBookData['from_ledger_id']   = $general_settings['purchase_account_id'];
                    $dataBookData['to_ledger_id']     = $rs->farmer_ledger_id;
                    $dataBookData['cash_credit']      = 0.00;
                    $dataBookData['cash_debit']       = $rs->nett_amount;
                    
                    $this->dayBookRepo->dayBookAdd($dataBookData);

                    if($rs->commission_amount >0){
                       
                        //commission a/c
                        $dataBookData = array();
                        $dataBookData['transaction_id']   = $rs->id;
                        $dataBookData['transaction_name'] = $this->transaction_name;
                        $dataBookData['date']             = $rs->farmer_date;
                        $dataBookData['from_ledger_id']   = $general_settings['purchase_account_id'];
                        $dataBookData['to_ledger_id']     = $general_settings['commission_account_id'];
                        $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
                        $dataBookData['cash_credit']      = 0.00;
                        $dataBookData['cash_debit']       = $rs->commission_amount;
                       
                        $this->dayBookRepo->dayBookAdd($dataBookData);
                        //commission a/c
                        $dataBookData = array();
                        $dataBookData['transaction_id']   = $rs->id;
                        $dataBookData['transaction_name'] = $this->transaction_name;
                        $dataBookData['date']             = $rs->farmer_date;
                        $dataBookData['from_ledger_id']   = $general_settings['commission_account_id'];
                        $dataBookData['to_ledger_id']     = $general_settings['purchase_account_id'];
                        $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
                        $dataBookData['cash_credit']      = $rs->commission_amount;
                        $dataBookData['cash_debit']       = 0.00;
                        
                        $this->dayBookRepo->dayBookAdd($dataBookData);
                   }
                 
                    if($rs->freight_value >0)
                    {
                        //freight a/c
                        $dataBookData = array();
                        $dataBookData['transaction_id']   = $rs->id;
                        $dataBookData['transaction_name'] = $this->transaction_name;
                        $dataBookData['date']             = $rs->farmer_date;
                        $dataBookData['from_ledger_id']   = $general_settings['purchase_account_id'];
                        $dataBookData['to_ledger_id']     = $general_settings['frieght_account_id'];
                        $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
                        $dataBookData['cash_credit']      = 0.00;
                        $dataBookData['cash_debit']       = $rs->freight_value;
                       
                        $this->dayBookRepo->dayBookAdd($dataBookData);
                        //freight a/c
                        $dataBookData = array();
                        $dataBookData['transaction_id']   = $rs->id;
                        $dataBookData['transaction_name'] = $this->transaction_name;
                        $dataBookData['date']             = $rs->farmer_date;
                        $dataBookData['from_ledger_id']   = $general_settings['frieght_account_id'];
                        $dataBookData['to_ledger_id']     = $general_settings['purchase_account_id'];
                        $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
                        $dataBookData['cash_credit']      = $rs->freight_value;
                        $dataBookData['cash_debit']       = 0.00;
                        $this->dayBookRepo->dayBookAdd($dataBookData);
                    }

                    if($rs->unloading_charges >0)
                    {
                        //unloading charges a/c
                        $dataBookData = array();
                        $dataBookData['transaction_id']   = $rs->id;
                        $dataBookData['transaction_name'] = $this->transaction_name;
                        $dataBookData['date']             = $rs->farmer_date;
                        $dataBookData['from_ledger_id']   = $general_settings['purchase_account_id'];
                        $dataBookData['to_ledger_id']     = $general_settings['Unloading_charges_account_id'];
                        $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
                        $dataBookData['cash_credit']      = 0.00;
                        $dataBookData['cash_debit']       = $rs->unloading_charges;
                       
                        $this->dayBookRepo->dayBookAdd($dataBookData);
                        
                        //unloading charges a/c
                        $dataBookData = array();
                        $dataBookData['transaction_id']   = $rs->id;
                        $dataBookData['transaction_name'] = $this->transaction_name;
                        $dataBookData['date']             = $rs->farmer_date;
                        $dataBookData['from_ledger_id']   = $general_settings['Unloading_charges_account_id'];
                        $dataBookData['to_ledger_id']     = $general_settings['purchase_account_id'];
                        $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
                        $dataBookData['cash_credit']      = $rs->unloading_charges;
                        $dataBookData['cash_debit']       = 0.00;
                        $this->dayBookRepo->dayBookAdd($dataBookData);
                    }

                    if($rs->expenses_per_bag_value >0)
                    {
                        //unloading charges a/c
                        $dataBookData = array();
                        $dataBookData['transaction_id']   = $rs->id;
                        $dataBookData['transaction_name'] = $this->transaction_name;
                        $dataBookData['date']             = $rs->farmer_date;
                        $dataBookData['from_ledger_id']   = $general_settings['purchase_account_id'];
                        $dataBookData['to_ledger_id']     = $general_settings['farmer_expense_account_id'];
                        $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
                        $dataBookData['cash_credit']      = 0.00;
                        $dataBookData['cash_debit']       = $rs->expenses_per_bag_value;
                       
                        $this->dayBookRepo->dayBookAdd($dataBookData);
                        
                        //unloading charges a/c
                        $dataBookData = array();
                        $dataBookData['transaction_id']   = $rs->id;
                        $dataBookData['transaction_name'] = $this->transaction_name;
                        $dataBookData['date']             = $rs->farmer_date;
                        $dataBookData['from_ledger_id']   = $general_settings['farmer_expense_account_id'];
                        $dataBookData['to_ledger_id']     = $general_settings['purchase_account_id'];
                        $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
                        $dataBookData['cash_credit']      = $rs->expenses_per_bag_value;
                        $dataBookData['cash_debit']       = 0.00;
                        $this->dayBookRepo->dayBookAdd($dataBookData);
                    }
                    
                    if(count($expense_detail_array) >0)
                    {
                        foreach($expense_detail_array as $data)  
                        {
                             
                            $dataBookData = array();
                            $dataBookData['transaction_id']   = $rs->id;
                            $dataBookData['transaction_name'] = $this->transaction_name;
                            $dataBookData['date']             = $rs->farmer_date;
                            $dataBookData['from_ledger_id']   = $general_settings['purchase_account_id'];
                            $dataBookData['to_ledger_id']     = $data['ledger_id'];
                            $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
                            $dataBookData['cash_credit']      = 0.00;
                            $dataBookData['cash_debit']       = $data['amount'];
                            $this->dayBookRepo->dayBookAdd($dataBookData);

                            $dataBookData = array();
                            $dataBookData['transaction_id']   = $rs->id;
                            $dataBookData['transaction_name'] = $this->transaction_name;
                            $dataBookData['date']             = $rs->farmer_date;
                            $dataBookData['from_ledger_id']   = $data['ledger_id'];
                            $dataBookData['to_ledger_id']     = $general_settings['purchase_account_id'];
                            $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
                            $dataBookData['cash_credit']      = $data['amount'];
                            $dataBookData['cash_debit']       = 0.00;
                            $this->dayBookRepo->dayBookAdd($dataBookData);
                        
                        }

                    }
            }    

            DB::commit();        
            return response()->json(['data' =>  $rs, 'message' => 'Record added/updated successfully.'], 200);
            //return Response::json(array('rs' =>  $rs));    
        }   catch (Exception $e) {
            DB::rollback();
            DB::statement( 'ALTER TABLE '.$rs->getTable().' AUTO_INCREMENT = 1' );
            return response()->json(['data' =>  null, 'message' => 'Record not added/updated successfully.'], 400);     
            }               
    }

    private function checkReferredTable($id)
    {

    }

    // public function dayBook($rs)
    // {
    //     if($rs->id > 0)
    //     {
    //         $this->dayBookRepo->dayBookDelete($this->transaction_name, $rs->id);
    //     }

    //     //purchase a/c
    //     $dataBookData = array();
    //     $dataBookData['transaction_id']   = $rs->id;
    //     $dataBookData['transaction_name'] = $this->transaction_name;
    //     $dataBookData['date']             = $rs->farmer_date;
    //     $dataBookData['from_ledger_id']   = $rs->farmer_ledger_id;
    //     $dataBookData['to_ledger_id']     = 2;
    //     $dataBookData['cash_credit']      = $rs->nett_amount;
    //     $dataBookData['cash_debit']       = 0.00;
       
    //     $this->dayBookRepo->dayBookAdd($dataBookData);
    //     //purchase a/c
    //     $dataBookData = array();
    //     $dataBookData['transaction_id']   = $rs->id;
    //     $dataBookData['transaction_name'] = $this->transaction_name;
    //     $dataBookData['date']             = $rs->farmer_date;
    //     $dataBookData['from_ledger_id']   = 2;
    //     $dataBookData['to_ledger_id']     = $rs->farmer_ledger_id;
    //     $dataBookData['cash_credit']      = 0.00;
    //     $dataBookData['cash_debit']       = $rs->nett_amount;
        
    //     $this->dayBookRepo->dayBookAdd($dataBookData);
        
    //     // if($rs->advance_amount >0){
    //     //     //advance a/c
    //     //     $dataBookData = array();
    //     //     $dataBookData['transaction_id']   = $rs->id;
    //     //     $dataBookData['transaction_name'] = $this->transaction_name;
    //     //     $dataBookData['date']             = $rs->farmer_date;
    //     //     $dataBookData['from_ledger_id']   = $rs->farmer_ledger_id;
    //     //     $dataBookData['to_ledger_id']     = $rs->cash_ledger_id;
    //     //     $dataBookData['cash_credit']      = 0.00;
    //     //     $dataBookData['cash_debit']       = $rs->advance_amount;
           
    //     //     $this->dayBookRepo->dayBookAdd($dataBookData);
    //     //     //advance a/c
    //     //     $dataBookData = array();
    //     //     $dataBookData['transaction_id']   = $rs->id;
    //     //     $dataBookData['transaction_name'] = $this->transaction_name;
    //     //     $dataBookData['date']             = $rs->farmer_date;
    //     //     $dataBookData['from_ledger_id']   = $rs->cash_ledger_id;
    //     //     $dataBookData['to_ledger_id']     = $rs->farmer_ledger_id;
    //     //     $dataBookData['cash_credit']      = $rs->advance_amount;
    //     //     $dataBookData['cash_debit']       = 0.00;
            
    //     //     $this->dayBookRepo->dayBookAdd($dataBookData);
    //     // }
 
    //     if($rs->commission_amount >0){
    //         //commission a/c
    //         $dataBookData = array();
    //         $dataBookData['transaction_id']   = $rs->id;
    //         $dataBookData['transaction_name'] = $this->transaction_name;
    //         $dataBookData['date']             = $rs->farmer_date;
    //         $dataBookData['from_ledger_id']   = 2;
    //         $dataBookData['to_ledger_id']     = 4;
    //         $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
    //         $dataBookData['cash_credit']      = 0.00;
    //         $dataBookData['cash_debit']       = $rs->commission_amount;
           
    //         $this->dayBookRepo->dayBookAdd($dataBookData);
    //         //commission a/c
    //         $dataBookData = array();
    //         $dataBookData['transaction_id']   = $rs->id;
    //         $dataBookData['transaction_name'] = $this->transaction_name;
    //         $dataBookData['date']             = $rs->farmer_date;
    //         $dataBookData['from_ledger_id']   = 4;
    //         $dataBookData['to_ledger_id']     = 2;
    //         $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
    //         $dataBookData['cash_credit']      = $rs->commission_amount;
    //         $dataBookData['cash_debit']       = 0.00;
            
    //         $this->dayBookRepo->dayBookAdd($dataBookData);
    //     }

    //     if($rs->unloading_charges >0){
    //         //commission a/c
    //         $dataBookData = array();
    //         $dataBookData['transaction_id']   = $rs->id;
    //         $dataBookData['transaction_name'] = $this->transaction_name;
    //         $dataBookData['date']             = $rs->farmer_date;
    //         $dataBookData['from_ledger_id']   = 2;
    //         $dataBookData['to_ledger_id']     = 4;
    //         $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
    //         $dataBookData['cash_credit']      = 0.00;
    //         $dataBookData['cash_debit']       = $rs->unloading_charges;
           
    //         $this->dayBookRepo->dayBookAdd($dataBookData);
    //         //commission a/c
    //         $dataBookData = array();
    //         $dataBookData['transaction_id']   = $rs->id;
    //         $dataBookData['transaction_name'] = $this->transaction_name;
    //         $dataBookData['date']             = $rs->farmer_date;
    //         $dataBookData['from_ledger_id']   = 4;
    //         $dataBookData['to_ledger_id']     = 2;
    //         $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
    //         $dataBookData['cash_credit']      = $rs->unloading_charges;
    //         $dataBookData['cash_debit']       = 0.00;
            
    //         $this->dayBookRepo->dayBookAdd($dataBookData);
    //     }

    //     if($rs->freight_value >0){
    //         //freight a/c
    //         $dataBookData = array();
    //         $dataBookData['transaction_id']   = $rs->id;
    //         $dataBookData['transaction_name'] = $this->transaction_name;
    //         $dataBookData['date']             = $rs->farmer_date;
    //         $dataBookData['from_ledger_id']   = 2;
    //         $dataBookData['to_ledger_id']     = 6;
    //         $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
    //         $dataBookData['cash_credit']      = 0.00;
    //         $dataBookData['cash_debit']       = $rs->freight_value;
           
    //         $this->dayBookRepo->dayBookAdd($dataBookData);
    //         //freight a/c
    //         $dataBookData = array();
    //         $dataBookData['transaction_id']   = $rs->id;
    //         $dataBookData['transaction_name'] = $this->transaction_name;
    //         $dataBookData['date']             = $rs->farmer_date;
    //         $dataBookData['from_ledger_id']   = 6;
    //         $dataBookData['to_ledger_id']     = 2;
    //         $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
    //         $dataBookData['cash_credit']      = $rs->freight_value;
    //         $dataBookData['cash_debit']       = 0.00;
    //         $this->dayBookRepo->dayBookAdd($dataBookData);
    //     }           
    // }

    public function destroy($request){
        $id = isset($request->id) ? $request->id : 0;        


        if ($id > 0 ) 
        {
            DB::beginTransaction();
            try 
            {
                $this->dayBookRepo->dayBookDelete($this->transaction_name, $id);

                $this->dayBookRepo->dayBookDelete("FARMER BILL ADVANCE", $id);

                $rsTmp = FarmerBillDetail::where("farmer_bill_id", $id)->get();
                //dd(json_encode($rsTmp));
                foreach ($rsTmp as $key => $value) {
                    Sale::where('id',$value['sale_id'])->update(['status'=>0]);
                } 

                $rsTmp = FarmerBill::where("id",'=', $id)->get();

                foreach($rsTmp as $key => $value) {
                    FarmerFreight::whereIn('id',explode(",",$value["freight_id"]))->update(['status'=>0]);
                }


                FarmerBillWeightDetail::where('farmer_bill_id', '=', $id)->delete();

                FarmerBillDetail::where('farmer_bill_id', '=', $id)->delete();

                FarmerBillExpense::where('transaction_id', '=', $id)->delete();

                $rsPayment = Payment::where('farmer_bill_id', '=', $id)->first();                
                if(isset($rsPayment)){ 
                    $this->dayBookRepo->dayBookDelete('PAYMENT',$rsPayment->id);
                    $rsPayment->delete();
                }  

               $rs = FarmerBill::find($id);
               $rs->delete();            

                //This update to set id as last id.
                DB::statement( 'ALTER TABLE '.$rs->getTable().' AUTO_INCREMENT = 1' );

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

    private function reportSearchCriteria($request, $query)
    {
        $filter = $request->filterParameters;


        if(isset($filter['farmer_no_from']) && isset($filter['farmer_no_to']))
        {
            $query->whereBetween('farmer_bills.id', array($filter['farmer_no_from'], $filter['farmer_no_to']));
        }else if(isset($filter['farmer_no_from']) || isset($filter['farmer_no_to']))
        {
            $assigned_value = (isset($filter['farmer_no_from']) ? $filter['farmer_no_from'] : '').(isset($filter['farmer_no_to']) ? $filter['farmer_no_to'] : '');
            $query->whereBetween('farmer_bills.id', array($assigned_value, $assigned_value));
        } 

        if(isset($filter['farmer_date_from']) && isset($filter['farmer_date_to']))
        {
            $query->whereBetween('farmer_bills.farmer_date', array($filter['farmer_date_from'], $filter['farmer_date_to']));
        }else if(isset($filter['farmer_date_from']) || isset($filter['farmer_date_to']))
        {
            $assigned_value = (isset($filter['farmer_date_from']) ? $filter['farmer_date_from'] : '').(isset($filter['farmer_date_to']) ? $filter['farmer_date_to'] : '');
            $query->whereBetween('farmer_bills.farmer_date', array($assigned_value, $assigned_value));
        }


        if(isset($filter['invoice_no']))
        {

            $query->where('farmer_bills.invoice_no', $filter['invoice_no']);
        }


        if(isset($filter['invoice_date_from']) && isset($filter['invoice_date_to']))
        {
            $query->whereBetween('farmer_bills.invoice_date', array($filter['invoice_date_from'], $filter['invoice_date_to']));
        }else if(isset($filter['invoice_date_from']) || isset($filter['invoice_date_to']))
        {
            $assigned_value = (isset($filter['invoice_date_from']) ? $filter['invoice_date_from'] : '').(isset($filter['invoice_date_to']) ? $filter['invoice_date_to'] : '');
            $query->whereBetween('farmer_bills.invoice_date', array($assigned_value, $assigned_value));
        }

        if(isset($filter['farmer_ledger']['id']))
        {

            $query->where('farmer_bills.farmer_ledger_id', $filter['farmer_ledger']['id']);
        }

        if(isset($filter['vilasam']))
        {

            $query->where('farmer_bill_details.vilasam', $filter['vilasam']['vilasam']);
        }

        if(isset($filter['consignment']) || isset($filter['direct']))
        {
            if($filter['consignment'] ==1 && $filter['direct'] ==1)
            {
                 $query->where('farmer_bills.bill_type','>', 0);
            }
            elseif($filter['consignment'] ==1)
            {
                $query->where('farmer_bills.bill_type', 1);
            }
            elseif($filter['direct'] ==1)
            {
              $query->where('farmer_bills.bill_type', 2);
            }
        }
 
    /*    if(isset($filter['customer_ledger']['id']))
        {

            $query->where('farmer_bill_details.customer_ledger_id', $filter['customer_ledger']['id']);
        }

        if(isset($filter['cash_credit_type']['id']))
        {

            $query->where('farmer_bills.cash_credit_type_id', $filter['cash_credit_type']['id']);
        }*/

        if(isset($filter['item']['id']))
        {

            $query->where('farmer_bill_details.item_id', $filter['item']['id']);
        }

      /*  if(isset($filter['bill_group']['id']))
        {

            $query->where('farmer_bills.bill_group_id', $filter['bill_group']['id']);
        }   */

        $pending = isset($filter['pending'])?$filter['pending'] : 0;
        $closing = isset($filter['closing'])?$filter['closing'] : 0;    

        $query = $query->where(function($query) use($filter)
                        {
                            $pending = isset($filter['pending'])?$filter['pending'] : 0;
                            $closing = isset($filter['closing'])?$filter['closing'] : 0;

                                if($pending == 1)
                                {
                                    $query->orwhere('status', "=", 0);
                                }

                                if($closing == 1) 
                                {

                                    $query->orwhere('status', ">", 0);
                                }

                        });
        $print = isset($filter['print'])?$filter['print'] : 3; 
        // if($print <= 2) 
        // {
        //    $query = $query->where('farmer_bills.copy_bill', ($print==2)? 1:0);

        //    $query->where('farmer_bills.bill_type', 2);
        // }


        return $query;
    }  

    public function doReportSummary($request)
    {
        $filter = $request->filterParameters;

        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $fields     = array('farmer_bills.id', 'farmer_bills.id as farmer_bill_id', 'farmer_bills.farmer_date', 'farmer_bills.farmer_ledger_id', 'farmer_bills.invoice_no', 'farmer_bills.invoice_date', 'farmer_ledgers.name as farmer_name', 'farmer_ledgers.place', 'farmer_bills.lorry_no',  DB::raw("case when farmer_bills.bill_type=1 then 'Consignment' when farmer_bills.bill_type=2 then 'Direct'  else '' end as farmer_bill_type"),  'farmer_bills.bill_group_id', 'bill_groups.name as bill_group_name', 'farmer_bills.cash_credit_type_id', 'cash_credit_types.name as cash_credit_type_name', 'farmer_bills.farmer_total_amount', 'farmer_bills.total_expenses_amount','farmer_bills.nett_amount', DB::raw('true as setActive'),'farmer_bills.consignment_invoice',DB::raw('true as max_id'));
    
        $query      = FarmerBill::leftjoin("farmer_bill_details", "farmer_bill_details.farmer_bill_id", "=", "farmer_bills.id")
                                ->leftjoin('bill_groups','bill_groups.id', '=', 'farmer_bills.bill_group_id')
                                ->leftjoin('items','items.id', '=', 'farmer_bill_details.item_id')
                                ->leftjoin('ledgers as farmer_ledgers','farmer_ledgers.id', '=', 'farmer_bills.farmer_ledger_id')
                                ->leftjoin('cash_credit_types','cash_credit_types.id', '=', 'farmer_bills.cash_credit_type_id')
                                ->groupBy('farmer_bills.id')
                                ->orderBy('farmer_bills.id', 'ASC')
                                ->orderBy('farmer_bills.farmer_date', 'ASC');
        
         
        $query = $this->reportSearchCriteria($request, $query);

        //Here we take count of records for pagination in frontend html page
        $totalRows = collect($query->get($fields))->count();

        $totalValues = array();
        $totalValues['farmer_total_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->farmer_total_amount;

              return $value;
        }), 2, ".", "");

        $totalValues['farmer_total_expenses_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->total_expenses_amount;

              return $value;
        }), 2, ".", "");

        $totalValues['farmer_nett_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->nett_amount;

              return $value;
        }), 2, ".", "");


        //Here we take record per page for html page
        //if(!$request->has("exclude_pagination") && $request->exclude_pagination == false)
        if(isset($this->excludePagination) == false)
        {
            $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);
        }

        $result     = $query->get($fields);
   
        return array(   
            'index'         => $result,
            'totalRows'     => $totalRows,
            'totalValues'     => $totalValues,
            'filterParameters' => $filter,
        );       
    }

    public function doReportDetail($request)
    {
        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $filter = $request->filterParameters;
        // $mismatch_date = isset($filter['mismatch_date'])?$filter['mismatch_date'] : 0;

        $fields     = array('farmer_bill_details.id', 'farmer_bill_details.id as farmer_bill_detail_id', 'farmer_bill_details.farmer_bill_id', 'farmer_bills.farmer_date', 'farmer_bills.farmer_ledger_id', 'farmer_ledgers.name as farmer_name', 'farmer_bill_details.customer_ledger_id', 'customer_ledgers.name as customer_name', 'items.name as item_name', 'farmer_bill_details.no', 'farmer_bill_details.vilasam', 'farmer_bill_details.qty', 'farmer_bill_details.rate', 'farmer_bill_details.total', 'farmer_bill_details.status', DB::raw('true as setActive'), 'farmer_bills.consignment_invoice',DB::raw('true as max_id'));
        
        $query      = FarmerBill::leftjoin("farmer_bill_details", "farmer_bill_details.farmer_bill_id", "=", "farmer_bills.id")
                                  ->leftjoin('items','items.id', '=', 'farmer_bill_details.item_id')
                                  ->leftjoin('ledgers as farmer_ledgers','farmer_ledgers.id', '=', 'farmer_bills.farmer_ledger_id')
                                  ->leftjoin('ledgers as customer_ledgers','customer_ledgers.id', '=', 'farmer_bill_details.customer_ledger_id')
                                  //->leftjoin('farmer_bill_weight_details', 'farmer_bill_weight_details.farmer_bill_detail_id', '=', 'farmer_bill_details.id')
                                  //->groupBy('farmer_bill_details.id')
                                  ->orderBy('farmer_bills.id', 'ASC');

        $query = $this->reportSearchCriteria($request, $query);

        //Here we take count of records for pagination in frontend html page  DB::raw('group_concat(farmer_bill_weight_details.weight) as farmer_weight'),
        $totalRows = collect($query->get($fields))->count();

        $totalValues = array();
        $totalValues['total_qty'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->qty ;

              return $value;
        }), 2, ".", "");

         $totalValues['total_amount_detail'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->total;

              return $value;
        }), 2, ".", "");

        if(isset($this->excludePagination) == false)
        {
            $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);
        }

        $result     = $query->get($fields);

        // if($mismatch_date==1)
        // {   
        //     foreach($result as $key => $value) {

        //         $data_val = $this->doLoad($value["farmer_bill_detail_id"], $value["farmer_date"]);

        //         if(count($data_val)>0)
        //         {
        //             $result[$key]['customer_bill_id'] = $data_val['customer_bill_id'];
        //             $result[$key]['customer_date'] = $data_val['customer_date'];
        //         }
        //         else
        //         {
        //             unset($result[$key]);
        //         }
        //     }

        //     $totalRows = count($result);

        //     $totalValues['total_qty'] = number_format(collect($result)->sum(function ($item) {
        //       $value = $item->act_qty ;

        //       return $value;
        //     }), 2, ".", "");

        //      $totalValues['total_amount_detail'] = number_format(collect($result)->sum(function ($item) {
        //           $value = $item->total;

        //           return $value;
        //     }), 2, ".", "");
        // }
        return array(   
            'index'         => $result,
            'totalRows'     => $totalRows,
            'totalValues'     => $totalValues,
            'filterParameters' => $filter
        );       
    }  

    public function doReportExpenseDetail($request)
    {
        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $filter = $request->filterParameters;

        $fields     = array('farmer_bill_expenses.id', 'farmer_bill_expenses.transaction_id', 'farmer_bills.farmer_date', 'farmer_bill_expenses.ledger_id', 'ledgers.name as expense_name', 'farmer_bill_expenses.amount', 'farmer_bill_expenses.add_or_less','farmer_bill_expenses.exp_bags', 'farmer_bill_expenses.no_of_bags', DB::raw('true as setActive'), DB::raw("'EDIT' as DB_ACTION"));

        $query       = FarmerBillExpense::leftjoin('ledgers','ledgers.id', '=', 'farmer_bill_expenses.ledger_id')
                                        ->leftjoin("farmer_bills", "farmer_bills.id", "=", "farmer_bill_expenses.transaction_id")
                                        ->orderBy('farmer_bills.id', 'ASC')
                                        ->groupBy('farmer_bill_expenses.id'); 


        if(isset($filter['farmer_no_from']) && isset($filter['farmer_no_to']))
        {
            $query->whereBetween('farmer_bills.id', array($filter['farmer_no_from'], $filter['farmer_no_to']));
        }else if(isset($filter['farmer_no_from']) || isset($filter['farmer_no_to']))
        {
            $assigned_value = (isset($filter['farmer_no_from']) ? $filter['farmer_no_from'] : '').(isset($filter['farmer_no_to']) ? $filter['farmer_no_to'] : '');
            $query->whereBetween('farmer_bills.id', array($assigned_value, $assigned_value));
        } 

        if(isset($filter['farmer_date_from']) && isset($filter['farmer_date_to']))
        {
            $query->whereBetween('farmer_bills.farmer_date', array($filter['farmer_date_from'], $filter['farmer_date_to']));
        }else if(isset($filter['farmer_date_from']) || isset($filter['farmer_date_to']))
        {
            $assigned_value = (isset($filter['farmer_date_from']) ? $filter['farmer_date_from'] : '').(isset($filter['farmer_date_to']) ? $filter['farmer_date_to'] : '');
            $query->whereBetween('farmer_bills.farmer_date', array($assigned_value, $assigned_value));
        }

        if(isset($filter['expenses']['id']))
        {

            $query->where('farmer_bill_expenses.ledger_id', $filter['expenses']['id']);
        }


        $totalRows = collect($query->get($fields))->count();
                                        
        $totalValues = array();
 
        $totalValues['total_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->amount;

              return $value;
        }), 2, ".", "");

        if(isset($this->excludePagination) == false)
        {
            $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);
        }

        $result     = $query->get($fields);
        
        return array(   
            'index'            => $result,
            'totalRows'        => $totalRows,
            'totalValues'      => $totalValues,
            'filterParameters' => $filter
        );     
    }

    public function doLoad($id,$date)
    {
        $fields     = array('customer_bill_details.customer_bill_id', 'customer_bills.customer_date', DB::raw('true as setActive'));
        
        $query      = CustomerBillDetail::leftjoin('customer_bills','customer_bills.id', '=', 'customer_bill_details.customer_bill_id')
                                    ->where('customer_bills.customer_date', '!=', $date)
                                    //->where('customer_bill_details.farmer_id', $id);
                                    ->where('customer_bill_details.farmer_id', 'LIKE', "%$id%" ); 
        //dd($query->toSql());
        $result     = $query->first($fields);

        return $result;
    }

    public function doReportFarmerBillFreight($request)
    {
        $filter = $request->filterParameters;

        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $fields     = array('farmer_bills.id', 'farmer_bills.id as farmer_bill_id', 'farmer_bills.farmer_date', 'farmer_bills.farmer_ledger_id', 'farmer_ledgers.name as farmer_name', 'farmer_bills.freight_value', 'farmer_bills.colly_value', 'farmer_bills.nett_amount', DB::raw('true as setActive'));
        
        $query      = FarmerBill::leftjoin('ledgers as farmer_ledgers','farmer_ledgers.id', '=', 'farmer_bills.farmer_ledger_id')
                                   /*->groupBy('farmer_bills.id')*/
                                   ->orderBy('farmer_bills.id', 'ASC')
                                   ->orderBy('farmer_bills.farmer_date', 'ASC');
        
         
        $query = $this->reportSearchCriteria($request, $query);

        //Here we take count of records for pagination in frontend html page
        $totalRows = collect($query->get($fields))->count();

        $totalValues = array();
        $totalValues['total_freight_value'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->freight_value;

              return $value;
        }), 2, ".", "");

        
        $totalValues['total_cooly_value'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->colly_value;

              return $value;
        }), 2, ".", "");

        $totalValues['total_nett_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->nett_amount;

              return $value;
        }), 2, ".", "");

        //Here we take record per page for html page
        //if(!$request->has("exclude_pagination") && $request->exclude_pagination == false)
        if(isset($this->excludePagination) == false)
        {
            $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);
        }

        $result     = $query->get($fields);
   
        return array(   
            'index'         => $result,
            'totalRows'     => $totalRows,
            'totalValues'     => $totalValues,
            'filterParameters' =>$filter,
        );       

    } 

    public function doReportLotStock($request)
    {
        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;
        $filter         = $request->filterParameters;

        $sum_total_opn = "((IFNULL(j.opn_rec_qty, 0)) - (IFNULL(j.opn_iss_qty, 0)))";

        $sum_total = "((IFNULL(j.rec_qty, 0)) - (IFNULL(j.iss_qty, 0)))";

        $date_from = $filter['date_from'];

        $date_to   = $filter['date_to'];

        DB::statement(DB::raw('set @rownum=0'));
 
        $fields = array(DB::raw("@rownum  := @rownum  + 1 AS id, items.name as item_name,  farmer_bill_details.id as detail_id, farmer_bill_details.vilasam, 0 as opening_lot_qty, 0 as received_lot_qty, 0 as issued_lot_qty,  0 as closing_lot_qty, true as setActive, '$date_from' as date_from, '$date_to' as date_to"));
 

        $query = FarmerBillDetail::leftjoin('farmer_bills','farmer_bills.id','=','farmer_bill_details.farmer_bill_id')
                                 ->leftjoin('items','items.id','=','farmer_bill_details.item_id')
                                 ->where('farmer_bills.bill_type',1)
                                 ->groupBy(['farmer_bill_details.vilasam'])
                                 ->orderBy('items.id', 'ASC');
                               

        // $query->leftjoin(DB::raw('('.$join_query.') j'), function ($join) use($filter)
        // {
        //     $join->on('j.vilasam', '=', 'farmer_bill_details.vilasam');   
        // });

        if(isset($filter['item_ids']))
        {
            $query->whereIn('items.id', explode(",",$filter['item_ids']));
        }

        if(isset($filter['vilasam']))
        {
            $query->where('farmer_bill_details.vilasam', $filter['vilasam']['vilasam']);
        }
 
 

        //Here we take count of records for pagination in frontend html page
        $totalRows = $query->get($fields)->count();//$query->count();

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
            'filterparameters' =>$filter,
        );  


    }

    public function doReportVilasamEnquiry($request)
    {
        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;
        $filter         = $request->filterParameters;

        $date_from = $filter['date_from'];

        $date_to   = $filter['date_to'];


        if(isset($filter['vilasam']))
        {

            if(isset($filter['vilasam']))
            {
                $vilasam_condition = " = '".$filter['vilasam']['vilasam']."'";
                 
            } else{
                $vilasam_condition = "> -1";
            }

       
            $fields = array('farmer_ledgers.id', 'farmer_bills.farmer_date',   'farmer_ledgers.name as farmer_name', 'items.name as item_name','farmer_bill_details.vilasam',DB::raw("IFNULL(sum(farmer_bill_details.qty), 0) as received_qty, IFNULL(sum(farmer_bill_details.no), 0) as received_nos, IFNULL(sum(farmer_bill_details.total), 0) as received_value, 0 as issued_qty, 0 as issued_nos, 0 as issued_value, '$date_from' as date_from, '$date_to' as date_to, true as setActive"));

           

            $query = FarmerBill::leftjoin('farmer_bill_details','farmer_bill_details.farmer_bill_id','=','farmer_bills.id')
                                     ->leftjoin('ledgers as farmer_ledgers','farmer_ledgers.id','=','farmer_bills.farmer_ledger_id')
                                     ->leftjoin('items','items.id','=','farmer_bill_details.item_id')
                                     ->where('farmer_bills.bill_type',1)
                                     ->groupBy('farmer_bill_details.vilasam')
                                     ->where('farmer_bill_details.vilasam',$filter['vilasam']['vilasam'])
                                     ->whereBetween('farmer_bills.farmer_date',array($date_from, $date_to))
                                     ->orderBy('farmer_ledgers.id', 'ASC');
                                   
        }
        else
        {
              DB::statement(DB::raw('set @rownum=0'));
            $fields = array('farmer_bills.farmer_date',   'farmer_ledgers.name as farmer_name', 'items.name as item_name','farmer_bill_details.vilasam',DB::raw("@rownum  := @rownum  + 1 AS id, IFNULL(sum(farmer_bill_details.qty), 0) as received_qty, IFNULL(sum(farmer_bill_details.no), 0) as received_nos, IFNULL(sum(farmer_bill_details.total), 0) as received_value, 0 as issued_qty, 0 as issued_nos, 0 as issued_value, '$date_from' as date_from, '$date_to' as date_to, true as setActive"));

           

            $query = FarmerBill::leftjoin('farmer_bill_details','farmer_bill_details.farmer_bill_id','=','farmer_bills.id')
                                     ->leftjoin('ledgers as farmer_ledgers','farmer_ledgers.id','=','farmer_bills.farmer_ledger_id')
                                     ->leftjoin('items','items.id','=','farmer_bill_details.item_id')
                                     ->groupBy('farmer_bill_details.vilasam')
                                     ->groupBy('items.id')
                                     ->whereBetween('farmer_bills.farmer_date',array($date_from, $date_to))
                                     ->orderBy('farmer_ledgers.id', 'ASC');
        }

 
 

        //Here we take count of records for pagination in frontend html page
        $totalRows = $query->get($fields)->count();//$query->count();


        $totalValues = array();
        $totalValues['received_qty'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->received_qty;

              return $value;
        }), 2, ".", "");

        
        $totalValues['received_nos'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->received_nos;

              return $value;
        }), 0, ".", "");

        $totalValues['received_value'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->received_value;

              return $value;
        }), 2, ".", "");

        $totalValues['issued_qty'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->issued_qty;

              return $value;
        }), 2, ".", "");

        
        $totalValues['issued_nos'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->issued_nos;

              return $value;
        }), 0, ".", "");

        $totalValues['issued_value'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->issued_value;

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
            'filterparameters' =>$filter,
            'totalValues'    => $totalValues,
        );  


    }


    public function doConsolidatedConsignmentReport($request)
    {

        $fields = array('farmer_bills.farmer_date',   'farmer_bills.id',  'farmer_bills.lorry_no', 'farmer_bills.invoice_no', 'farmer_bills.invoice_date',  'farmer_ledgers.name as farmer_name', 'farmer_bills.lorry_no', 'farmer_bills.freight_value', 'farmer_bills.freight_value','farmer_bills.commission', 'farmer_bills.expenses_per_bag', 'farmer_bills.unloading_charges');


        $query = FarmerBill::leftjoin('farmer_bill_details','farmer_bill_details.farmer_bill_id','=','farmer_bills.id')
                                     ->leftjoin('ledgers as farmer_ledgers','farmer_ledgers.id','=','farmer_bills.farmer_ledger_id')
                                     ->leftjoin('items','items.id','=','farmer_bill_details.item_id')
                                     ->groupBy('farmer_bills.id')
                                     ->orderBy('farmer_ledgers.id', 'ASC');

        if(isset($request->farmer_ledger))
        {
            $query->where('farmer_bills.farmer_ledger_id',$request->farmer_ledger);
        } 
        if(isset($filter['bill_no_from']) && isset($filter['bill_no_to']))
        {
            $query->whereBetween('farmer_bills.id', array($filter['bill_no_from'], $filter['bill_no_to']));
        }else if(isset($filter['bill_no_from']) || isset($filter['bill_no_to']))
        {
            $assigned_value = (isset($filter['bill_no_from']) ? $filter['bill_no_from'] : '').(isset($filter['bill_no_to']) ? $filter['bill_no_to'] : '');
            $query->whereBetween('farmer_bills.id', array($assigned_value, $assigned_value));
        } 
        if(isset($request->vilasam))
        {
            $query->where('farmer_bill_details.vilasam',$request->vilasam['vilasam']);
        }
        

        $result = $query->get($fields);

        foreach($result as $data)
        {

            $detail_fields = array('farmer_bills.farmer_date',   'farmer_bills.id',  'farmer_bills.lorry_no', 'farmer_bills.invoice_no', 'farmer_bills.invoice_date',  'farmer_ledgers.name as farmer_name', 'farmer_bills.lorry_no', 'farmer_bill_details.no', 'farmer_bill_details.qty','farmer_bill_details.vilasam', 'items.name as item_name');

            $detail_query = FarmerBill::leftjoin('farmer_bill_details','farmer_bill_details.farmer_bill_id','=','farmer_bills.id')
                                     ->leftjoin('ledgers as farmer_ledgers','farmer_ledgers.id','=','farmer_bills.farmer_ledger_id')
                                     ->leftjoin('items','items.id','=','farmer_bill_details.item_id')
                                     ->groupBy('farmer_bill_details.id')
                                     ->where('farmer_bill_details.farmer_bill_id',$data['id']);

            $purchase_details = $detail_query->get($detail_fields);

            $data['purchase_details'] = $purchase_details;

            $expense_fields     = array('farmer_bill_expenses.id', 'farmer_bill_expenses.transaction_id',  'farmer_bill_expenses.ledger_id', 'ledgers.name as ledger_name', 'farmer_bill_expenses.amount', 'farmer_bill_expenses.exp_bags', 'farmer_bill_expenses.no_of_bags');

            $expense_query       = FarmerBillExpense::leftjoin('ledgers','ledgers.id', '=', 'farmer_bill_expenses.ledger_id')->where('farmer_bill_expenses.transaction_id', '=', $data['id']);
                                            
 
            $data['purchase_expense_details'] = $expense_query->get($expense_fields);
           
            $vilasam =$purchase_details[0]['vilasam'];


            $sales_fields   = array(DB::raw('IFNULL(SUM(customer_bills.total_nett_amount),0) as total_amount'));

            $sale_details = CustomerBill::leftjoin('customer_bill_details','customer_bill_details.customer_bill_id','=','customer_bills.id')
                                         ->where('customer_bill_details.vilasam', $vilasam);

            $data['sale_details'] = $sale_details->first($sales_fields);

            $consignment = array('consignment_invoices.id', 'consignment_invoices.vilasam',  'consignment_invoices.consignment_date',  'consignment_invoices.bill_no', 'consignment_invoices.total_no', 'consignment_invoices.total_weight', 'consignment_invoices.total_amount', 'consignment_invoices.total_expenses_amount', 'consignment_invoices.nett_amount');

            $consignment_query = ConsignmentInvoice::where('consignment_invoices.vilasam',$vilasam);


            $consignment_invoice =  $consignment_query->first($consignment);

          
            $data['consignment_invoice'] = $consignment_invoice;

            $con_exp_fields     = array('ledgers.name as ledger_name', 'consignment_invoice_expenses.amount', 'consignment_invoice_expenses.exp_bags', 'consignment_invoice_expenses.no_of_bags');

            $con_exp_query       = ConsignmentInvoiceExpense::leftjoin('ledgers','ledgers.id', '=', 'consignment_invoice_expenses.ledger_id')->where('consignment_invoice_expenses.transaction_id', '=', $consignment_invoice['id']);

            $data['consignment_invoice_expenses'] = $con_exp_query->get($con_exp_fields);
        }

        return $result;
    }

    public function doConsolidatedConsignmentReportExcel($request)
    {
 
        $result = $this->doConsolidatedConsignmentReport($request);
 
     
        Excel::create('consolidated_consignment_report', function($excel) use ($result, $request){

            $excel->sheet('Records', function($sheet) use ($result, $request){
                $sheet->setWidth('A', 5);
                 
                $row = 1;
                $col = 0;
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Consolidated Consignment Report");

                //$sheet->mergeCells('A1:F1');

                $sheet->row(1, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
            

 
                $row = $row + 2;
                $search_data = "";


                if(!empty($request['vilasam']))
                {
                    
                   $search_data .=   'Vilasam : ' .$request['vilasam']['vilasam'].",";
                   
                }
 
               if(!empty($request['bill_no_from']) &&  !empty($request['bill_no_to']))
                {
                    
                   $search_data .= 'No : ' .$request['bill_no_from']. " - ".$request['bill_no_to'].",";
                   
                }elseif(!empty($request['bill_no_from']))
                {
                    $search_data .= 'No : ' .$request['bill_no_from'].","; 
                }
                elseif(!empty($request['bill_no_to']))
                {
                    $search_data .= 'No : ' .$request['bill_no_to'].","; 
                }
            
                if(!empty($request['farmer_ledger']['name']))
                {
                    
                    $search_data .=   'Supplier : ' .$request['farmer_ledger']['name'].",";
                   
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

               // $sheet->cells($row, function($cells) {
               // $cells->setAlignment('Right');
              //  }); 
 

               foreach($result as $data)
               {

                   $row = $row + 1;
                   $col =  1;
                   $sheet->setCellValueByColumnAndRow($col,$row,"Purchase-consignment");
                   $sheet->row($row, function($cell){
                       $cell->setFontSize(12);
                       $cell->setFontWeight('bold'); 
                   });

 
                   $row = $row + 1;
                   $sheet->cells('B'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
                    $sheet->cells('C'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
                   $sheet->cells('D'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });

                   $sheet->cells('E'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
                   $sheet->cells('F'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
                   $sheet->cells('G'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
                   $sheet->cells('H'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
                   $sheet->cells('I'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
                   $sheet->cells('J'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
                   $sheet->cells('K'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
     

                    $col =  1;    
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Left');
                    });  
                    $sheet->setWidth('B', 12); 
                    $sheet->setCellValueByColumnAndRow($col,$row,"Date");

                    $col = $col + 1;    
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Left');
                    }); 
                     $sheet->setWidth('C', 10);                  
                    $sheet->setCellValueByColumnAndRow($col,$row,"Bill No");

                    $col = $col + 1; 
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                    });  
                    $sheet->setWidth('D', 15);               
                    $sheet->setCellValueByColumnAndRow($col,$row,"Inv.No.");


                    $col = $col + 1; 
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                    });  
                    $sheet->setWidth('E', 12);               
                    $sheet->setCellValueByColumnAndRow($col,$row,"Inv.Date");
                    

                    $col = $col + 1; 
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                    });  
                    $sheet->setWidth('F', 25);               
                    $sheet->setCellValueByColumnAndRow($col,$row,"Supplier");


                    $col = $col + 1;    
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });     
                    $sheet->setWidth('G', 20);                      
                    $sheet->setCellValueByColumnAndRow($col,$row,"Lorry No");

                    $col = $col + 1;    
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });     
                    $sheet->setWidth('H', 20);                      
                    $sheet->setCellValueByColumnAndRow($col,$row,"Item Name");

                    $col = $col + 1;    
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });     
                    $sheet->setWidth('I', 15);                      
                    $sheet->setCellValueByColumnAndRow($col,$row,"Vilasam");

                    $col = $col + 1;    
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });     
                    $sheet->setWidth('J', 12);                      
                    $sheet->setCellValueByColumnAndRow($col,$row,"Nos");
     
                    $col = $col + 1;     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });  
                    $sheet->setWidth('K', 12);    
                      $sheet->setCellValueByColumnAndRow($col,$row,"Qty");

                   
                    $sheet->row($row, function($cell){
                       $cell->setFontSize(12);
                       $cell->setFontWeight('bold'); 
                    });

                    $sheet->cell('J'.$row.':K'.$row,function($cell){
                        $cell->setAlignment('right');    
                        $cell->setFontSize(12);
                        $cell->setFontWeight('bold');            
                    });
                           
                    $s_no = 1;
                    $row = $row + 1;   
                    foreach($data['purchase_details'] as $key=>$record)
                    {
                        $col = 1; 
                        $sheet->cells($row, function($cells) {
                               $cells->setAlignment('left');
                            });
                        $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($record['farmer_date'])));

                        $col = $col + 1;                     
                        $sheet->cells($row, function($cells) {
                            $cells->setAlignment('left');
                        });                   
                        $sheet->setCellValueByColumnAndRow($col,$row,$record['id']);

                        $col = $col + 1;                     
                        $sheet->cells($row, function($cells) {
                            $cells->setAlignment('left');
                        });                   
                        $sheet->setCellValueByColumnAndRow($col,$row,$record['invoice_no']);

                        
                        $col = $col + 1;                     
                        $sheet->cells($row, function($cells) {
                            $cells->setAlignment('left');
                        });                   
                        $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($record['invoice_date'])));

                                                        
                        $col = $col + 1;                     
                        $sheet->cells($row, function($cells) {
                            $cells->setAlignment('left');
                        });                   
                        $sheet->setCellValueByColumnAndRow($col,$row,$record['farmer_name']);

                        $col = $col + 1;                     
                        $sheet->cells($row, function($cells) {
                            $cells->setAlignment('left');
                        });                   
                        $sheet->setCellValueByColumnAndRow($col,$row,$record['lorry_no']);

                        $col = $col + 1;                     
                        $sheet->cells($row, function($cells) {
                            $cells->setAlignment('left');
                        });                   
                        $sheet->setCellValueByColumnAndRow($col,$row,$record['item_name']);

                        $col = $col + 1;                     
                        $sheet->cells($row, function($cells) {
                            $cells->setAlignment('left');
                        });                   
                        $sheet->setCellValueByColumnAndRow($col,$row,$record['vilasam']);

                        $col = $col + 1;                     
                        $sheet->cells($row, function($cells) {
                            $cells->setAlignment('right');
                        });                   
                        $sheet->setCellValueByColumnAndRow($col,$row,$record['no']); 

                        $col = $col + 1;                     
                        $sheet->cells($row, function($cells) {
                            $cells->setAlignment('right');
                        });                   
                        $sheet->setCellValueByColumnAndRow($col,$row,$record['qty']); 
 
                        $sheet->setColumnFormat(array(    
                            'K'.$row => '0.00'
                        ));

                      $row++;                 
                    }

                    $col = 1;  
                    $row = $row;
                    $sheet->row($row, function($row){
                        $row->setFontSize(12);
                        $row->setFontWeight('bold');
                    });
                
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Left');
                    });                  
                    $sheet->setCellValueByColumnAndRow($col,$row,"Freight");
 
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Right');
                    }); 
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['freight_value']);
                   
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                    }); 
                    $sheet->setCellValueByColumnAndRow($col,$row,'Commission %');

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Right');
                    }); 
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['commission']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                    }); 
                    $sheet->setCellValueByColumnAndRow($col,$row,'Expenses/Bag');

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Right');
                    }); 
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['expenses_per_bag']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                    }); 
                    $sheet->setCellValueByColumnAndRow($col,$row,'Unloading Charges');

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Right');
                    }); 
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['unloading_charges']);
                    
                    $sheet->setColumnFormat(array(    
                            'C'.$row.':'.'K'.$row => '0.00'
                    ));

                    $purchase_expense_details_length = count($data['purchase_expense_details']);

                    if($purchase_expense_details_length >0)
                    {

                        $col = 1;  
                        $row = $row + 1;
                        $sheet->cells($row, function($cells) {
                            $cells->setAlignment('Left');
                        });                  
                        $sheet->setCellValueByColumnAndRow($col,$row,"Expeses List:");
                        $sheet->row($row, function($cell){
                           $cell->setFontSize(12);
                           $cell->setFontWeight('bold'); 
                        });

                        $row = $row + 1;
                        $sheet->cells('B'.$row, function($cells){
                        $cells->setBorder('thin','thin','thin','thin');
                        });
                        $sheet->cells('C'.$row, function($cells){
                        $cells->setBorder('thin','thin','thin','thin');
                        });
                        $sheet->cells('D'.$row, function($cells){
                        $cells->setBorder('thin','thin','thin','thin');
                        });

                        $col =  1;    
                        $sheet->cells($row, function($cells) {
                            $cells->setAlignment('Left');
                        });  
                        $sheet->mergeCells('B'.$row.':C'.$row); 
                        $sheet->setCellValueByColumnAndRow($col,$row,"Expesses");

                        $col = $col + 2;    
                        $sheet->cells($row, function($cells) {
                            $cells->setAlignment('right');
                        }); 
                        $sheet->setWidth('D', 14);                  
                        $sheet->setCellValueByColumnAndRow($col,$row,"Amount");

                        $sheet->cell('D'.$row.':H'.$row,function($cell){
                                $cell->setAlignment('right');    
                                $cell->setFontSize(12);
                                $cell->setFontWeight('bold');            
                         });
                    

                        $sheet->row($row, function($row){
                            $row->setFontSize(12);
                            $row->setFontWeight('bold');
                        });

                        foreach($data['purchase_expense_details'] as $record)
                        {  
                            $row = $row +1;
                            $col = 1;                     
                            $sheet->cells($row, function($cells) {
                                $cells->setAlignment('left');
                            });
                            $sheet->mergeCells('B'.$row.':C'.$row);                    
                            $sheet->setCellValueByColumnAndRow($col,$row,$record['ledger_name']); 

                            $col = $col + 2;                     
                            $sheet->cells($row, function($cells) {
                                $cells->setAlignment('right');
                            });                   
                            $sheet->setCellValueByColumnAndRow($col,$row,$record['amount']); 
     
                            $sheet->setColumnFormat(array(    
                                'D'.$row => '0.00'
                            ));

                        }
                    }

                        if(isset($data['sale_details']))
                        {
                            $row = $row +2;

                            $col = 1;    
                            $sheet->cells($row, function($cells) {
                                $cells->setAlignment('left');
                            });                  
                            $sheet->setCellValueByColumnAndRow($col,$row,"Sale Details");

                            $sheet->row($row, function($row){
                                $row->setFontSize(12);
                                $row->setFontWeight('bold');
                            });

                            $row = $row +1;
                            $col = 1;    
                            $sheet->cells($row, function($cells) {
                                $cells->setAlignment('left');
                            });                  
                            $sheet->setCellValueByColumnAndRow($col,$row,"Total value");

                            $col = $col + 1;    
                            $sheet->cells($row, function($cells) {
                                $cells->setAlignment('right');
                            });                
                            $sheet->setCellValueByColumnAndRow($col,$row, $data['sale_details']['total_amount']);

                            $sheet->row($row, function($row){
                                $row->setFontSize(12);
                                $row->setFontWeight('bold');
                            });

                            $sheet->setColumnFormat(array(    
                                'C'.$row => '0.00'
                            ));
                            
                        }

                        $consignment_invoice_length = count($data['consignment_invoice']);
 
                        if($consignment_invoice_length > 0)
                        {
                           $row = $row + 2;
                           $col =  1;
                           $sheet->setCellValueByColumnAndRow($col,$row,"Consignment Invoice");
                           $sheet->row($row, function($cell){
                               $cell->setFontSize(12);
                               $cell->setFontWeight('bold'); 
                           });

         
                           $row = $row + 1;
                           $sheet->cells('B'.$row, function($cells){
                           $cells->setBorder('thin','thin','thin','thin');
                           });
                            $sheet->cells('C'.$row, function($cells){
                           $cells->setBorder('thin','thin','thin','thin');
                           });
                           $sheet->cells('D'.$row, function($cells){
                           $cells->setBorder('thin','thin','thin','thin');
                           });

                           $sheet->cells('E'.$row, function($cells){
                           $cells->setBorder('thin','thin','thin','thin');
                           });
                           $sheet->cells('F'.$row, function($cells){
                           $cells->setBorder('thin','thin','thin','thin');
                           });
                           $sheet->cells('G'.$row, function($cells){
                           $cells->setBorder('thin','thin','thin','thin');
                           });
                           $sheet->cells('H'.$row, function($cells){
                           $cells->setBorder('thin','thin','thin','thin');
                           });
                           

                            $col =  1;    
                            $sheet->cells($row, function($cells) {
                                $cells->setAlignment('Left');
                            });  
                            $sheet->setCellValueByColumnAndRow($col,$row,"Date");

                            $col = $col + 1;    
                            $sheet->cells($row, function($cells) {
                                $cells->setAlignment('Left');
                            });               
                            $sheet->setCellValueByColumnAndRow($col,$row,"Inv No");

                            $col = $col + 1; 
                            $sheet->cells($row, function($cells) {
                            $cells->setAlignment('right');
                            });               
                            $sheet->setCellValueByColumnAndRow($col,$row,"Nos");


                            $col = $col + 1; 
                            $sheet->cells($row, function($cells) {
                            $cells->setAlignment('right');
                            });               
                            $sheet->setCellValueByColumnAndRow($col,$row,"Weight");
                            

                            $col = $col + 1; 
                            $sheet->cells($row, function($cells) {
                            $cells->setAlignment('right');
                            });                
                            $sheet->setCellValueByColumnAndRow($col,$row,"Gross Value");


                            $col = $col + 1;    
                            $sheet->cells($row, function($cells) {
                                $cells->setAlignment('left');
                            });                        
                            $sheet->setCellValueByColumnAndRow($col,$row,"Total Exp");

                            $col = $col + 1;    
                            $sheet->cells($row, function($cells) {
                                $cells->setAlignment('left');
                            });                          
                            $sheet->setCellValueByColumnAndRow($col,$row,"Nett Value");

                            $sheet->row($row, function($cell){
                               $cell->setFontSize(12);
                               $cell->setFontWeight('bold'); 
                            });

                            $sheet->cell('D'.$row.':H'.$row,function($cell){
                                $cell->setAlignment('right');    
                                $cell->setFontSize(12);
                                $cell->setFontWeight('bold');            
                            });
                                   
                            $row = $row + 1;   
                
                            $col = 1; 
                            $sheet->cells($row, function($cells) {
                                   $cells->setAlignment('left');
                                });
                            $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['consignment_invoice']['consignment_date'])));

                            $col = $col + 1;                     
                            $sheet->cells($row, function($cells) {
                                $cells->setAlignment('left');
                            });                   
                            $sheet->setCellValueByColumnAndRow($col,$row,$data['consignment_invoice']['bill_no']);

                            $col = $col + 1;                     
                            $sheet->cells($row, function($cells) {
                                $cells->setAlignment('right');
                            });                   
                            $sheet->setCellValueByColumnAndRow($col,$row,$data['consignment_invoice']['total_no']);

                                                            
                            $col = $col + 1;                     
                            $sheet->cells($row, function($cells) {
                                $cells->setAlignment('right');
                            });                   
                            $sheet->setCellValueByColumnAndRow($col,$row,$data['consignment_invoice']['total_weight']);

                            $col = $col + 1;                     
                            $sheet->cells($row, function($cells) {
                                $cells->setAlignment('right');
                            });                   
                            $sheet->setCellValueByColumnAndRow($col,$row,$data['consignment_invoice']['total_amount']);

                            $col = $col + 1;                     
                            $sheet->cells($row, function($cells) {
                                $cells->setAlignment('right');
                            });                   
                            $sheet->setCellValueByColumnAndRow($col,$row,$data['consignment_invoice']['total_expenses_amount']);

                            $col = $col + 1;                     
                            $sheet->cells($row, function($cells) {
                                $cells->setAlignment('right');
                            });                   
                            $sheet->setCellValueByColumnAndRow($col,$row,$data['consignment_invoice']['nett_amount']);

                           
                            $sheet->setColumnFormat(array(    
                                'E'.$row => '0.00',
                                'F'.$row => '0.00',
                                'G'.$row => '0.00',
                                'H'.$row => '0.00'
                            ));
             
                            
                        }

                        $consignment_expense_length = count($data['consignment_invoice_expenses']);
 
                    if($consignment_expense_length >0)
                    {

                        $col = 1;  
                        $row = $row + 1;
                        $sheet->cells($row, function($cells) {
                            $cells->setAlignment('Left');
                        });                  
                        $sheet->setCellValueByColumnAndRow($col,$row,"Expeses List:");
                        $sheet->row($row, function($cell){
                           $cell->setFontSize(12);
                           $cell->setFontWeight('bold'); 
                        });

                        $row = $row + 1;
                        $sheet->cells('B'.$row, function($cells){
                        $cells->setBorder('thin','thin','thin','thin');
                        });
                        $sheet->cells('C'.$row, function($cells){
                        $cells->setBorder('thin','thin','thin','thin');
                        });
                        $sheet->cells('D'.$row, function($cells){
                        $cells->setBorder('thin','thin','thin','thin');
                        });

                        $col =  1;    
                        $sheet->cells($row, function($cells) {
                            $cells->setAlignment('Left');
                        });  
                        $sheet->mergeCells('B'.$row.':C'.$row); 
                        $sheet->setCellValueByColumnAndRow($col,$row,"Expesses");

                        $col = $col + 2;    
                        $sheet->cells($row, function($cells) {
                            $cells->setAlignment('right');
                        }); 
                        $sheet->setWidth('D', 14);                  
                        $sheet->setCellValueByColumnAndRow($col,$row,"Amount");

                        $sheet->cell('D'.$row.':H'.$row,function($cell){
                                $cell->setAlignment('right');    
                                $cell->setFontSize(12);
                                $cell->setFontWeight('bold');            
                         });
                    

                        $sheet->row($row, function($row){
                            $row->setFontSize(12);
                            $row->setFontWeight('bold');
                        });

                        foreach($data['consignment_invoice_expenses'] as $record)
                        {  
                            $row = $row +1;
                            $col = 1;                     
                            $sheet->cells($row, function($cells) {
                                $cells->setAlignment('left');
                            });
                            $sheet->mergeCells('B'.$row.':C'.$row);                    
                            $sheet->setCellValueByColumnAndRow($col,$row,$record['ledger_name']); 

                            $col = $col + 2;                     
                            $sheet->cells($row, function($cells) {
                                $cells->setAlignment('right');
                            });                   
                            $sheet->setCellValueByColumnAndRow($col,$row,$record['amount']); 
     
                            $sheet->setColumnFormat(array(    
                                'D'.$row => '0.00'
                            ));

                        }
                    }

                    $row =$row +1;
                }

                      
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/consolidated_consignment_report.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'consolidated_consignment_report', $contents);

        return Response::json(array('path' => $file_path));  

     }


    public function doReportVilasamEnquiryPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\VilasamEnquiryReport";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\VilasamEnquiryReport";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doReportVilasamEnquiry($request);

        $rsGeneralSettings  = $this->generalSettingRepo->index(0);

        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs['index'];

        $fpdf->rsTotal = $rs['totalValues'];

        $fpdf->filter = $request->filterParameters;

        $fpdf->rsGeneralSettings = $rsGeneralSettings['index'];

        $fpdf->rsTenantDetails = $rsTenantDetails;

        $fpdf->AliasNbPages();
        $fpdf->AddPage('P');
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/vilasam_enquiry", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }



    public function doReportSummaryExcel($request)
    {
         $this->excludePagination = true;
       
        $result = $this->doReportSummary($request);
        $filter = $this->doReportSummary($request);
        $totalValue = $this->doReportSummary($request);
        
        $result = $result['index'];
        $totalValue  = $totalValue['totalValues'];
     
        $filter = $filter['filterParameters'];
        
    
        Excel::create('farmer_bill', function($excel) use ($result,  $filter, $totalValue , $request){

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
                $sheet->setCellValueByColumnAndRow($col,$row,"Farmer Bill Report");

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
               $sheet->cells('M5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               
 
                $row = $row + 2;
                $search_data = "";

               if(!empty($filter['farmer_no_from']) &&  !empty($filter['farmer_no_to']))
                {
                    
                   $search_data .= 'No : ' .$filter['farmer_no_from']. " - ".$filter['farmer_no_to'].",";
                   
                }elseif(!empty($filter['farmer_no_from']))
                {
                    $search_data .= 'No : ' .$filter['farmer_no_from'].","; 
                }
                elseif(!empty($filter['farmer_no_to']))
                {
                    $search_data .= 'No : ' .$filter['farmer_no_to'].","; 
                }
            

                if(!empty($filter['farmer_date_from']) && !empty($filter['farmer_date_to']))
                {
                     
                    $search_data .= 'date : ' .(date('d-m-Y', strtotime($filter['farmer_date_from']))). " - ".(date('d-m-Y', strtotime($filter['farmer_date_to'])).",");
                   
                }elseif(!empty($filter['farmer_date_from']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['farmer_date_from'])).","); 
                }
                elseif(!empty($filter['farmer_date_to']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['farmer_date_to'])).","); 
                }

                if(!empty($filter['farmer_ledger']['name']))
                {
                    
                    $search_data .=   'Farmer : ' .$filter['farmer_ledger']['name'].",";
                   
                }

                if(!empty($filter['invoice_no']))
                {
                    
                   $search_data .=   'Invoice No : ' .$filter['invoice_no'].",";
                   
                }

                if(!empty($filter['invoice_date_from']) && !empty($filter['invoice_date_to']))
                {
                     
                    $search_data .= 'Invoice Date : ' .(date('d-m-Y', strtotime($filter['invoice_date_from']))). " - ".(date('d-m-Y', strtotime($filter['invoice_date_to'])).",");
                   
                }elseif(!empty($filter['invoice_date_from']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['invoice_date_from'])).","); 
                }
                elseif(!empty($filter['invoice_date_to']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['invoice_date_to'])).","); 
                }

                if(!empty($filter['customer_ledger']['name']))
                {
                    
                    $search_data .= 'Customer : ' .$filter['customer_ledger']['name'].",";
                   
                }

                if(!empty($filter['cash_credit_type']['name']))
                {
                    
                    $search_data .=  'Type : ' .$filter['cash_credit_type']['name'].",";
                   
                }

                if(!empty($filter['item']['name']))
                {
                    
                   $search_data .=   'Item : ' .$filter['item']['name'].",";
                   
                }

                if(!empty($filter['vilasam']))
                {
                    
                   $search_data .=   'Vilasam : ' .$filter['vilasam']['vilasam'].",";
                   
                }

                if(!empty($filter['bill_group']['name']))
                {
                    
                    $search_data .=  'Bill Group : ' .$filter['bill_group']['name'].",";
                   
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

               // $sheet->cells($row, function($cells) {
               // $cells->setAlignment('Right');
              //  }); 
 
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
                 $sheet->setWidth('C', 8);                  
                $sheet->setCellValueByColumnAndRow($col,$row,"No");

                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('left');
                });  
                $sheet->setWidth('D', 12);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Date");

                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('left');
                });  
                $sheet->setWidth('E', 12);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Inv.No.");

                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('left');
                });  
                $sheet->setWidth('F', 12);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Inv.Date");
                
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });     
                $sheet->setWidth('G', 30);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Farmer");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });     
                $sheet->setWidth('H', 15);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Bill Type");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });     
                $sheet->setWidth('I', 15);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Place");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });     
                $sheet->setWidth('J', 15);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Lorry No.");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });  
                $sheet->setWidth('K', 14);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"Amount");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('L', 14);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Expenses");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('M', 14);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Nett Amount");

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
                
                
                $sheet->cell('K'.$row.':M'.$row,function($cell){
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
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['farmer_bill_id']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['farmer_date'])));

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['invoice_no']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['invoice_date'])));                                                       
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['farmer_name']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['farmer_bill_type']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['place']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['lorry_no']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['farmer_total_amount']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['total_expenses_amount']); 

                     $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['nett_amount']); 

                    $sheet->setColumnFormat(array(    
                        'K'.$row.':'.'M'.$row => '0.00'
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

                $sheet->cells("B$row:M$row", function($cells){
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                });

                $col = $col + 9;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['farmer_total_amount']);
               
                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['farmer_total_expenses_amount']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['farmer_nett_amount']);
                $sheet->setColumnFormat(array(    
                        'K'.$row.':'.'M'.$row => '0.00'
                ));

                  
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/farmer_bill.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'farmer_bill', $contents);

        return Response::json(array('path' => $file_path));  

     }

    public function doReportDetailExcel($request)
    {
         $this->excludePagination = true;
       
        $result = $this->doReportDetail($request);
        $filter = $this->doReportDetail($request);
        $totalValue = $this->doReportDetail($request);
        
        $result = $result['index'];
        $totalValue  = $totalValue['totalValues'];
     
        $filter = $filter['filterParameters'];
        
    
        Excel::create('farmer_bill_detail', function($excel) use ($result,  $filter, $totalValue , $request){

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
                $sheet->setCellValueByColumnAndRow($col,$row,"Farmer Bill Detail Report");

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
 
                $row = $row + 2;
                $search_data = "";

               if(!empty($filter['farmer_no_from']) &&  !empty($filter['farmer_no_to']))
                {
                    
                   $search_data .= 'No : ' .$filter['farmer_no_from']. " - ".$filter['farmer_no_to'].",";
                   
                }elseif(!empty($filter['farmer_no_from']))
                {
                    $search_data .= 'No : ' .$filter['farmer_no_from'].","; 
                }
                elseif(!empty($filter['farmer_no_to']))
                {
                    $search_data .= 'No : ' .$filter['farmer_no_to'].","; 
                }
            

                if(!empty($filter['farmer_date_from']) && !empty($filter['farmer_date_to']))
                {
                     
                    $search_data .= 'date : ' .(date('d-m-Y', strtotime($filter['farmer_date_from']))). " - ".(date('d-m-Y', strtotime($filter['farmer_date_to'])).",");
                   
                }elseif(!empty($filter['farmer_date_from']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['farmer_date_from'])).","); 
                }
                elseif(!empty($filter['farmer_date_to']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['farmer_date_to'])).","); 
                }

                if(!empty($filter['invoice_no']))
                {
                    
                   $search_data .=   'Invoice No : ' .$filter['invoice_no'].",";
                   
                }

                if(!empty($filter['invoice_date_from']) && !empty($filter['invoice_date_to']))
                {
                     
                    $search_data .= 'Invoice Date : ' .(date('d-m-Y', strtotime($filter['invoice_date_from']))). " - ".(date('d-m-Y', strtotime($filter['invoice_date_to'])).",");
                   
                }elseif(!empty($filter['invoice_date_from']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['invoice_date_from'])).","); 
                }
                elseif(!empty($filter['invoice_date_to']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['invoice_date_to'])).","); 
                }

                if(!empty($filter['farmer_ledger']['name']))
                {
                    
                    $search_data .=   'Farmer : ' .$filter['farmer_ledger']['name'].",";
                   
                }

                // if(!empty($filter['customer_ledger']['name']))
                // {
                    
                //     $search_data .= 'Customer : ' .$filter['customer_ledger']['name'].",";
                   
                // }

                // if(!empty($filter['cash_credit_type']['name']))
                // {
                    
                //     $search_data .=  'Type : ' .$filter['cash_credit_type']['name'].",";
                   
                // }


                if(!empty($filter['item']['name']))
                {
                    
                   $search_data .=   'Item : ' .$filter['item']['name'].",";
                   
                }


                if(!empty($filter['vilasam']))
                {
                    
                   $search_data .=   'Vilasam : ' .$filter['vilasam']['vilasam'].",";
                   
                }

                // if(!empty($filter['bill_group']['name']))
                // {
                    
                //     $search_data .=  'Bill Group : ' .$filter['bill_group']['name'].",";
                   
                // }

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

               // $sheet->cells($row, function($cells) {
               // $cells->setAlignment('Right');
              //  }); 
 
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
                 $sheet->setWidth('C', 8);                  
                $sheet->setCellValueByColumnAndRow($col,$row,"No");

                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('left');
                });  
                $sheet->setWidth('D', 12);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Date");
                
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });     
                $sheet->setWidth('E', 20);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Farmer");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                }); 
                $sheet->setWidth('F', 20);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Item");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('G', 10);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Nos");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                }); 
                $sheet->setWidth('H', 10);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Vilasam");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                }); 
                $sheet->setWidth('I', 10);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Qty");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('J', 12);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Rate");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('K', 14);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Amount");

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
                
                
                $sheet->cell('I'.$row.':K'.$row,function($cell){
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
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['farmer_bill_id']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['farmer_date'])));
                     
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['farmer_name']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['item_name']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['no']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['vilasam']); 

 
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['qty']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['rate']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['total']); 

                    $sheet->setColumnFormat(array(    
                        'I'.$row.':'.'K'.$row => '0.00'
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

                $sheet->cells("B$row:K$row", function($cells){
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                });

                $col = $col + 7;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_qty']);
               
   
                $col = $col + 2;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_amount_detail']);
                $sheet->setColumnFormat(array(    
                        'I'.$row.':'.'K'.$row => '0.00'
                ));

                  
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/farmer_bill_detail.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'farmer_bill_detail', $contents);

        return Response::json(array('path' => $file_path));  

     }
    public function doReportExpenseDetailExcel($request)
    {
         $this->excludePagination = true;
       
        $result = $this->doReportExpenseDetail($request);
        $filter = $this->doReportExpenseDetail($request);
        $totalValue = $this->doReportExpenseDetail($request);
        
        $result = $result['index'];
        $totalValue  = $totalValue['totalValues'];
     
        $filter = $filter['filterParameters'];
        
    
        Excel::create('farmer_bill_expenses', function($excel) use ($result,  $filter, $totalValue , $request){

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
                $sheet->setCellValueByColumnAndRow($col,$row,"Farmer Bill Expense Detail Report");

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
               
                $row = $row + 2;
                $search_data = "";

               if(!empty($filter['farmer_no_from']) &&  !empty($filter['farmer_no_to']))
                {
                    
                   $search_data .= 'No : ' .$filter['farmer_no_from']. " - ".$filter['farmer_no_to'].",";
                   
                }elseif(!empty($filter['farmer_no_from']))
                {
                    $search_data .= 'No : ' .$filter['farmer_no_from'].","; 
                }
                elseif(!empty($filter['farmer_no_to']))
                {
                    $search_data .= 'No : ' .$filter['farmer_no_to'].","; 
                }
            

                if(!empty($filter['farmer_date_from']) && !empty($filter['farmer_date_to']))
                {
                     
                    $search_data .= 'date : ' .(date('d-m-Y', strtotime($filter['farmer_date_from']))). " - ".(date('d-m-Y', strtotime($filter['farmer_date_to'])).",");
                   
                }elseif(!empty($filter['farmer_date_from']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['farmer_date_from'])).","); 
                }
                elseif(!empty($filter['farmer_date_to']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['farmer_date_to'])).","); 
                }

                if(!empty($filter['expenses']['name']))
                {
                    
                    $search_data .=   'Expense : ' .$filter['expenses']['name'].",";
                   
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

               // $sheet->cells($row, function($cells) {
               // $cells->setAlignment('Right');
              //  }); 
 
                $row = $row + 2;
                $col =  1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });  
                $sheet->setWidth('B', 10); 
                $sheet->setCellValueByColumnAndRow($col,$row,"S.No");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                }); 
                 $sheet->setWidth('C', 10);                  
                $sheet->setCellValueByColumnAndRow($col,$row,"No");

                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('left');
                });  
                $sheet->setWidth('D', 14);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Date");

                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('left');
                });  
                $sheet->setWidth('E', 30);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Expenses");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });  
                $sheet->setWidth('F', 14);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"Exp/Bag");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('G', 14);    
                $sheet->setCellValueByColumnAndRow($col,$row,"No of Bags");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('H', 14);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Amount");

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
                
                
                $sheet->cell('F'.$row.':H'.$row,function($cell){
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
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['transaction_id']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['farmer_date'])));

                                                       
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['expense_name']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['exp_bags']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['no_of_bags']); 

                     $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['amount']); 

                    $sheet->setColumnFormat(array( 
                         'F'.$row => '0.00',   
                         'H'.$row => '0.00'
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

                $sheet->cells("B$row:H$row", function($cells){
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                });

                $col = $col + 6;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_amount']);
               
                $sheet->setColumnFormat(array( 
                         'F'.$row => '0.00',   
                         'H'.$row => '0.00'
                ));

                  
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/farmer_bill_expenses.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'farmer_bill_expenses', $contents);

        return Response::json(array('path' => $file_path));  

     }

    public function doReportVilasamEnquiryExcel($request)
    {
         $this->excludePagination = true;
       
        $result = $this->doReportVilasamEnquiry($request);
        $totalValue = $this->doReportVilasamEnquiry($request);
        
        $result = $result['index'];
        $totalValue  = $totalValue['totalValues'];
     
        $filter = $request->filterParameters;
        
    
        Excel::create('vilasam_enquiry', function($excel) use ($result,  $filter, $totalValue , $request){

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
                $sheet->setCellValueByColumnAndRow($col,$row,"Vilasam Enquiry");

                //$sheet->mergeCells('A1:F1');

                $sheet->row(1, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });

               
              if(isset($filter['search_string']))
              {
                $row = $row + 2;
                $col = 0;
                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });   
                $sheet->setCellValueByColumnAndRow($col,$row,$filter['search_string']);
               }

               $row = $row + 2;

               $sheet->cells('B'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
                $sheet->cells('C'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('D'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('E'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('F'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('G'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('H'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('I'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('J'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('K'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
       

               // $sheet->cells($row, function($cells) {
               // $cells->setAlignment('Right');
              //  }); 
  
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
                $sheet->setCellValueByColumnAndRow($col,$row,"Supplier");

                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('left');
                });  
                $sheet->setWidth('D', 20);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Item Name");

                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('left');
                });  
                $sheet->setWidth('E', 20);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Lot No");

                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('right');
                });  
                $sheet->setWidth('F', 15);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Recd Qty");
                
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });     
                $sheet->setWidth('G', 15);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Recd Bags");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });     
                $sheet->setWidth('H', 15);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Recd value");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });     
                $sheet->setWidth('I', 15);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Issued qty");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });     
                $sheet->setWidth('J', 15);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Issued Bags");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });  
                $sheet->setWidth('K', 15);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"Issued value");

               
                $sheet->row($row, function($cell){
                   $cell->setFontSize(12);
                   $cell->setFontWeight('bold'); 
                });

 
                $sheet->cell('F'.$row.':K'.$row,function($cell){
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
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['farmer_name']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['item_name']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['vilasam']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['received_qty']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['received_nos']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['received_value']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['issued_qty']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['issued_nos']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['issued_value']); 
               

                    $sheet->setColumnFormat(array(    
                        'F'.$row  => '0.00',
                        'G'.$row  => '0',
                        'H'.$row  => '0.00',
                        'I'.$row  => '0.00',
                        'J'.$row  => '0',
                        'K'.$row  => '0.00',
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

                $sheet->cells("B$row:K$row", function($cells){
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                });

                $col = $col + 4;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['received_qty']);
               
                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['received_nos']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['received_value']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['issued_qty']);
               
                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['issued_nos']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['issued_value']);
                
                $sheet->setColumnFormat(array(    
                        'F'.$row  => '0.00',
                        'G'.$row  => '0',
                        'H'.$row  => '0.00',
                        'I'.$row  => '0.00',
                        'J'.$row  => '0',
                        'K'.$row  => '0.00',
                ));


                  
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/vilasam_enquiry.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'vilasam_enquiry', $contents);

        return Response::json(array('path' => $file_path));  

     }

    public function doReportSummaryPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\FarmerBillSummary";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\FarmerBillSummary";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doReportSummary($request);

        $rsGeneralSettings  = $this->generalSettingRepo->index(0);

        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs['index'];

        $fpdf->rsTotal = $rs['totalValues'];

        $fpdf->filter = $request->filterParameters;

        $fpdf->rsGeneralSettings = $rsGeneralSettings['index'];

        $fpdf->rsTenantDetails = $rsTenantDetails;

        $fpdf->AliasNbPages();
        $fpdf->AddPage('L');
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/farmer_bill_summary", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }

    public function doReportDetailPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\FarmerBillDetail";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\FarmerBillDetail";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doReportDetail($request);
        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs['index'];

        $rsGeneralSettings  = $this->generalSettingRepo->index(0);

        $fpdf->filter = $request->filterParameters;

        $fpdf->rsGeneralSettings = $rsGeneralSettings['index'];
        $fpdf->rsTenantDetails = $rsTenantDetails;

        $fpdf->AliasNbPages();
        $fpdf->AddPage('L');
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/farmer_bill_detail", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    } 

    public function doReportExpenseDetailPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\FarmerBillExpenseDetail";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\FarmerBillExpenseDetail";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doReportExpenseDetail($request);

        $rsGeneralSettings  = $this->generalSettingRepo->index(0);

        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs['index'];

        $fpdf->rsTotal = $rs['totalValues'];

        $fpdf->filter = $request->filterParameters;

        $fpdf->rsGeneralSettings = $rsGeneralSettings['index'];

        $fpdf->rsTenantDetails = $rsTenantDetails;

        $fpdf->AliasNbPages();
        $fpdf->AddPage();
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/farmer_bill_expense_detail", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    } 

    public function doReportFarmerBillFreightExcel($request)
    {

         $this->excludePagination = true;
       
        $result = $this->doReportFarmerBillFreight($request);
        $filter = $this->doReportFarmerBillFreight($request);
        $totalValue = $this->doReportFarmerBillFreight($request);

        $rsGeneralSettings  = $this->generalSettingRepo->index(0);
        $rsGeneralSettings = $rsGeneralSettings['index'];

        
        $result = $result['index'];
        $totalValue  = $totalValue['totalValues'];
     
        $filter = $filter['filterParameters'];
        
    
        Excel::create('consolidated_customer', function($excel) use ($result,  $filter, $totalValue , $request,  $rsGeneralSettings){

            $excel->sheet('Records', function($sheet) use ($result, $filter, $totalValue, $request, $rsGeneralSettings){
     
                //$row_header = array("Purchase Report");
                //$sheet->row(1, $row_header);
                $sheet->setWidth('A', 5);
                 
                $row = 1;
                $col = 0;
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Farmer Bill Freight Report");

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

              if($rsGeneralSettings['show_cooly_farmer_freight_enquiry'] == 1)
              { 

               $sheet->cells('H5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

              }
                 
 
                $row = $row + 2;

                 $search_data ="";

                if(!empty($filter['report_for']))
                {
                    $search_data .= 'Report for : ' .$filter['report_for'].","; 
                }


                if(!empty($filter['farmer_no_from']) &&  !empty($filter['farmer_no_to']))
                {
                    
                   $search_data .= 'No : ' .$filter['farmer_no_from']. " - ".$filter['farmer_no_to'].",";
                   
                }elseif(!empty($filter['farmer_no_from']))
                {
                    $search_data .= 'No : ' .$filter['farmer_no_from'].","; 
                }
                elseif(!empty($filter['farmer_no_to']))
                {
                    $search_data .= 'No : ' .$filter['farmer_no_to'].","; 
                }
            

                if(!empty($filter['farmer_date_from']) && !empty($filter['farmer_date_to']))
                {
                     
                    $search_data .= 'date : ' .(date('d-m-Y', strtotime($filter['farmer_date_from']))). " - ".(date('d-m-Y', strtotime($filter['farmer_date_to'])).",");
                   
                }elseif(!empty($filter['farmer_date_from']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['farmer_date_from'])).","); 
                }
                elseif(!empty($filter['farmer_date_to']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['farmer_date_to'])).","); 
                }

                if(!empty($filter['farmer_ledger']['name']))
                {
                    $search_data .=   'Farmer : ' .$filter['farmer_ledger']['name'].",";
                }

                if(!empty($filter['cash_credit_type']['name']))
                {
                    $search_data .=  'Type : ' .$filter['cash_credit_type']['name'].",";
                }

                if(!empty($filter['bill_group']['name']))
                {
                    $search_data .=  'Bill Group : ' .$filter['bill_group']['name'].",";
                   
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

                if($rsGeneralSettings['show_cooly_farmer_freight_enquiry'] == 1)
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
                 $sheet->setWidth('C', 14);                  
                $sheet->setCellValueByColumnAndRow($col,$row,"No");



                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('left');
                });  
                $sheet->setWidth('D', 12);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Date");
                
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });     
                $sheet->setWidth('E', 30);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Farmer");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });  
                $sheet->setWidth('F', 12);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"Freight");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });  
                $sheet->setWidth('G', 12);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"Cooly");  

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('H', 12);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Nett");

 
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
                              
                $sheet->cell('F'.$row.':H'.$row,function($cell){
                    $cell->setAlignment('right');    
                    $cell->setFontSize(12);
                    $cell->setFontWeight('bold');            
                });
                }
                else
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
                 $sheet->setWidth('C', 14);                  
                $sheet->setCellValueByColumnAndRow($col,$row,"No");



                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('left');
                });  
                $sheet->setWidth('D', 12);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Date");
                
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });     
                $sheet->setWidth('E', 30);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Farmer");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });  
                $sheet->setWidth('F', 12);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"Freight");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('G', 12);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Nett");

 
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
                              
                $sheet->cell('F'.$row.':G'.$row,function($cell){
                    $cell->setAlignment('right');    
                    $cell->setFontSize(12);
                    $cell->setFontWeight('bold');            
                });

               }
                       
                $s_no = 1;
                $row = $row + 1;   
                foreach($result as $key=>$data){

                  if($rsGeneralSettings['show_cooly_farmer_freight_enquiry'] == 1)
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
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['farmer_bill_id']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['farmer_date'])));
                     
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['farmer_name']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['freight_value']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['colly_value']); 

                     $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['nett_amount']); 

 
                    $sheet->setColumnFormat(array(    
                        'F'.$row.':'.'H'.$row => '0.00'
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
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['farmer_bill_id']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['farmer_date'])));
                     
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['farmer_name']);

                     $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['freight_value']); 

                     $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['nett_amount']); 

 
                    $sheet->setColumnFormat(array(    
                        'F'.$row.':'.'G'.$row => '0.00'
                    ));
                }

                $row++;
                $s_no++;                    
                }

                if($rsGeneralSettings['show_cooly_farmer_freight_enquiry'] == 1)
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

                $sheet->cells("B$row:H$row", function($cells){
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                });

                $col = $col + 4;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                 $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_freight_value']);
               
                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_colly_value']);
              
                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_nett_amount']);
 

                    $sheet->setColumnFormat(array(    
                        'F'.$row.':'.'H'.$row => '0.00'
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

                $col = $col + 4;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                 $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_freight_value']);
               
   
                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_nett_amount']);
 

                    $sheet->setColumnFormat(array(    
                        'F'.$row.':'.'G'.$row => '0.00'
                    ));

                  }
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/consolidated_customer.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'consolidated_customer', $contents);

        return Response::json(array('path' => $file_path));  


    }

    public function doReportFarmerBillFreightPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\FarmerBillFreight";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\FarmerBillFreight";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doReportFarmerBillFreight($request);

        $rsGeneralSettings  = $this->generalSettingRepo->index(0);

        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs['index'];

        $fpdf->filter = $request->filterParameters;

        $fpdf->rsGeneralSettings = $rsGeneralSettings['index'];

        $fpdf->rsTenantDetails = $rsTenantDetails;

        $fpdf->AliasNbPages();
        $fpdf->AddPage();
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/farmer_bill_freight", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }

    public function doPrint($request)
    {
        $rsGeneralSettings  = $this->generalSettingRepo->index(0);        
        

        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        // if($rsGeneralSettings['index']['print_format'] == 1){
        //     $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\FarmerBill";
        //     if (class_exists($class_name)) {
        //         $fpdf = App::make($class_name);
        //     } else{
        //         $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\FarmerBill";
        //         if (class_exists($class_name)) {
        //             $fpdf = App::make($class_name);
        //         }
        //     }
        // }
        // else if($rsGeneralSettings['index']['print_format'] == 2)
        // {
           $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\FarmerBillPlainPaperWithoutHeader";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            } else{
                $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\FarmerBillPlainPaperWithoutHeader1";
                if (class_exists($class_name)) {
                    $fpdf = App::make($class_name);
                }
            }   
        //}
 
        $this->excludePagination = true;
        $rs        = $this->loadPreFormData($request['id']);

        $rsDetail  = $this->LoadFarmerDetails($request['id'],1);

        $rsExpDetail  = $this->LoadExpenseDetailList($request['id'],1);

        FarmerBill::where('id',$request['id'])->update(['copy_bill'=>1]);
        $company                = Company::first();


        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs;
        $fpdf->rsDetail = $rsDetail;
        $fpdf->rsExpDetail = $rsExpDetail;
        $fpdf->rsGeneralSettings = $rsGeneralSettings['index'];
        $fpdf->rsTenantDetails = $rsTenantDetails;
        $fpdf->rsCompanyDetails = $company;

        $fpdf->AliasNbPages();
        
        //$fpdf->AddPage('L');

        //$fpdf->AddPage('P', array(148, 210));

        // if($rsGeneralSettings['index']['print_format'] == 1)
        // {
        //     $fpdf->AddPage('P', array(152, 152));
        //     $fpdf->SetMargins(2,0,10);
        // }
        // else if($rsGeneralSettings['index']['print_format'] == 2)
        // {
        //     $fpdf->AddPage('P', array(148, 210));
        //     $fpdf->SetMargins(5,0,5);//$fpdf->SetMargins(5,0,5);
        // }

        $fpdf->AddPage('P', array(148, 210));
        $fpdf->SetMargins(5,0,5);//$fpdf->Se

        
        //$fpdf->AddFont('mtcorsva','','mtcorsva.php');
        $fpdf->SetAutoPageBreak(true,10);
        
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/farmer_bill", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }   

    public function doBulkPrint($request)
    {
        $this->excludePagination = true;

        $data_list = isset($request['data_list']) ? $request['data_list'] : [];
        $select_overall = isset($request['select_overall']) ? $request['select_overall'] : 0;
        $data_removelist = isset($request['data_removelist']) ? $request['data_removelist'] : [];

        $bulk_data = $this->index($request,1);
        $result = $bulk_data['index'];
       
        $farmer_bill_value_id = [];

        if(count($data_list)>0)
        {
            foreach ($data_list as $key => $value) 
            {   
                $id = $value;                
                $farmer_bill_print_path = $this->doPrint($id);
                $path = $farmer_bill_print_path->getContent();
                $farmer_bill_path_decode = json_decode($path, true);
                $farmer_bill_path = public_path().$farmer_bill_path_decode['tenant_path'];
                $farmer_bill_value_id[] = $farmer_bill_path;
            }
        }
        else
        {
            foreach ($result as $key => $value) 
            {  
                $id = $value;

                if(count($data_removelist)>0)
                {
                    foreach ($data_removelist as $key => $datavalue) 
                    {
                        if($value['id']==$datavalue['id'])
                        {
                            $id = '';
                        }
                    }
                }
                
                if($id!='')
                {
                    $farmer_bill_print_path = $this->doPrint($id);

                    $path = $farmer_bill_print_path->getContent();
                    $farmer_bill_path_decode = json_decode($path, true);
                    $farmer_bill_path = public_path().$farmer_bill_path_decode['tenant_path'];

                    $farmer_bill_value_id[] = $farmer_bill_path;
                }
                
            }
        }

        $detail_value = $farmer_bill_value_id;

        $file_path_arr = AppStorage::mergeBulkPDFFiles($detail_value,"transaction/farmer_bill_bulk_print"); 

        //dd($file_path_arr);

        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));         
        
    } 

    public function doReportLotStockPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\LotStockReport";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\LotStockReport";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doReportLotStock($request, 1);
        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs                 = $rs['index'];
       
        $fpdf->filter             = $request->filterParameters;
       
        $fpdf->rsTenantDetails = $rsTenantDetails;

        $fpdf->AliasNbPages();
        $fpdf->AddPage('P');
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/lot_stock_report", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    } 

    public function doReportLotStockExcel($request)
    {

        $this->excludePagination = true;

        $result = $this->doReportLotStock($request);
             
        $result = $result['index'];

        $filter = $request->filterParameters;

        Excel::create('lot_stock_report', function($excel) use ($result, $request, $filter){

            $excel->sheet('Records', function($sheet) use ($result, $request, $filter){
     
                //$row_header = array("Purchase Report");
                //$sheet->row(1, $row_header);
                $sheet->setWidth('A', 5);
                 
                $row = 1;
                $col = 0;
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });                
                $sheet->setCellValueByColumnAndRow($col,$row,"Lot Stock Report");
               
                //$sheet->mergeCells('A1:F1');

                $sheet->row(1, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });

 
                $row = $row + 2;

                if(isset($filter['search_string']))
                {
                    $col =  1;    
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Left');
                    });  
                    $sheet->setCellValueByColumnAndRow($col,$row,$filter['search_string']);

                    $row = $row + 2;
                }


                   $sheet->cells('B'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
                    $sheet->cells('C'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
                   $sheet->cells('D'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });

                   $sheet->cells('E'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
                   $sheet->cells('F'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
                   $sheet->cells('G'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });

                   $sheet->cells('H'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
                     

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
                $sheet->setCellValueByColumnAndRow($col,$row,"Item Name");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                }); 
                 $sheet->setWidth('D', 25);                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Vilasam");


                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('right');
                });  
                $sheet->setWidth('E', 18);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Opening qty");
                
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });     
                $sheet->setWidth('F', 18);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Received qty");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });  
                $sheet->setWidth('G', 18);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"Issued qty");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('H', 18);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Closing qty");
                
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                    
                 

                $sheet->row($row, function($cell){
                   $cell->setFontSize(12);
                   $cell->setFontWeight('bold'); 
                });
 
                              
                $sheet->cell('E'.$row.':H'.$row,function($cell){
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
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['vilasam']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['opening_lot_qty']);
                     
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['received_lot_qty']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['issued_lot_qty']); 
 
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['closing_lot_qty']); 


                    $sheet->setColumnFormat(array(    
                        'E'.$row.':'.'H'.$row => '0.00'
                    ));
 

                   $row++;
                   $s_no++;                    
                 }
            
                    
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/lot_stock_report.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'lot_stock_report', $contents);

        return Response::json(array('path' => $file_path));  

     }


}