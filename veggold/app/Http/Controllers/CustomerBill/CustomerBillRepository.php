<?php

namespace App\Http\Controllers\CustomerBill;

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
use App\Models\CustomerBillWeightDetail;
use App\Models\FarmerBill;
use App\Models\FarmerBillDetail;
use App\Models\FarmerBillWeightDetail;
use App\Models\TenantDetail;
use App\Models\Ledger;
use App\Models\DayBook;
use App\Models\Receipt;
use App\Models\CustomerBillExpense;
use App\Models\Company;
use App\Models\CustomerBillCoverNotes;
use App\Models\GeneralSetting;

use App\Http\Controllers\DefaultList\DefaultListRepository;
use App\Http\Controllers\DayBook\DayBookRepository;

use App\Http\Controllers\GeneralSetting\GeneralSettingRepository;


class CustomerBillRepository
{

    protected $defaultListRepo;
    protected $dayBookRepo;
    private $transaction_type;
    private $transaction_name;

    protected $generalSettingRepo;

    public function __construct(DefaultListRepository $defaultListRepo, DayBookRepository $dayBookRepo, GeneralSettingRepository $generalSettingRepo)
    {
        $this->defaultListRepo      = $defaultListRepo;

        $this->dayBookRepo      = $dayBookRepo;

        $this->generalSettingRepo      = $generalSettingRepo;

        $this->transaction_type = "CUSTOMER BILL";
        $this->transaction_name = "CUSTOMER BILL";
    }

    public function index($request, $print_flag=0)
    {
        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $fields     = array('customer_bills.id', 'customer_bills.id as customer_bill_id', 'customer_bills.customer_date', 'customer_bills.customer_date as transaction_date', 'customer_bills.customer_ledger_id', 'customer_ledgers.name as customer_name', 'customer_bills.place', 'customer_bills.cash_receipt_amount', 'customer_bills.consignment_invoice','customer_bills.nett_amount', DB::raw('true as setActive'),DB::raw('true as max_id'));
        
        $query      = CustomerBill::leftjoin("customer_bill_details", "customer_bill_details.customer_bill_id", "=", "customer_bills.id")
                                   ->leftjoin('items','items.id', '=', 'customer_bill_details.item_id')
                                   ->leftjoin('ledgers as customer_ledgers','customer_ledgers.id', '=', 'customer_bills.customer_ledger_id')
                                   ->groupBy('customer_bills.id');
                                   if($print_flag==1)
                                        $query = $query->orderBy('customer_bills.id', 'ASC')
                                                   ->orderBy('customer_bills.customer_date', 'ASC');
                                    else
                                        $query = $query->orderBy('customer_bills.id', 'DESC')
                                                       ->orderBy('customer_bills.customer_date', 'DESC');
                                   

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

        return array('index'         => $result,
                     'totalRows'     => $totalRows,
                  );       
    }

    public function loadPreFormData($id)
    {
        $fields     = array('customer_bills.id', 'customer_bills.id as transaction_id', 'customer_bills.customer_date', 'customer_bills.bill_type', 'customer_bills.customer_ledger_id', 'customer_ledgers.name as customer_name', 'customer_ledgers.regional_name as customer_regional_name', 'customer_bills.place', 'customer_bills.customer_total_no', 'customer_bills.customer_total_qty', 'customer_bills.customer_total_amount', 'customer_bills.add_amount', 'customer_bills.less_amount', 'customer_bills.add_description', 'customer_bills.lorry_no',  'customer_bills.c_no',  'customer_bills.less_description', 'customer_bills.previous_balance', 'customer_bills.closing_balance', 'customer_bills.nett_amount', 'customer_bills.copy_bill', 'customer_bills.receipt_id', 'customer_bills.cash_receipt_amount', 'customer_bills.total_expenses_amount', 'customer_bills.total_nett_amount', 'customer_bills.customer_total_weight', 'agents.name as agent_name', 'customer_bills.total_cover_notes_bags', 'customer_bills.total_cover_notes_value', 'customer_bills.check_half_full_total_no',  DB::raw('true as setActive'));
        
        $query      = CustomerBill::leftjoin('ledgers as customer_ledgers','customer_ledgers.id', '=', 'customer_bills.customer_ledger_id')
                                    ->leftjoin('ledgers as agents','agents.id', '=', 'customer_bills.agent_id')
                                    ->where('customer_bills.id', $id); 

        $result     = $query->first($fields);

        return $result;
    }

    public function LoadCustomerDetails($id,$cover_bill =0)
    {
        $fields     = array('customer_bill_details.id', 'customer_bill_details.farmer_id', 'customer_bill_details.customer_bill_id', 'customer_bill_details.item_id', 'items.name as item_name', 'items.standard_weight',  'items.weight as item_standard_weight',  'items.check_half_or_full', 'items.regional_name', 'items.unit_id', 'customer_bill_details.unit', 'customer_bill_details.no',  DB::raw('sum(customer_bill_details.no) as no'), 'customer_bill_details.qty',  'customer_bill_details.half', 'customer_bill_details.full', 'customer_bill_details.rate',   'customer_bill_details.weight',  'customer_bill_details.vilasam',  'customer_bill_details.total', 'customer_bill_details.farmer_bill_detail_id',  'customer_bill_details.farmer_bill_id', 'customer_bill_details.farmer_bill_type',   DB::raw('true as setActive'), DB::raw("'EDIT' as DB_ACTION"));

        $query       = CustomerBillDetail::leftjoin('items','items.id', '=', 'customer_bill_details.item_id')
                                            ->where('customer_bill_details.customer_bill_id', '=', $id);
                                            //->groupBy('customer_bill_details.id');
                                            //->get($fields);

          if($cover_bill ==1)   
          {
            $query->where('items.check_half_or_full',1)
                  ->groupBy('items.id');
          }  
          else
          {
            $query->groupBy('customer_bill_details.id');
          }                             

         $result = $query->get($fields);

        foreach ($result as $key => $value) {
            $result[$key]['sales_details'] = $this->LoadCustomerWeightDetails($value['id']);
        }

        return $result;
    }

    public function LoadCustomerWeightDetails($id)
    {
        $fields     = array('customer_bill_weight_details.id', 'customer_bill_weight_details.customer_bill_detail_id', 'customer_bill_weight_details.weight');

        $data       = CustomerBillWeightDetail::where('customer_bill_weight_details.customer_bill_detail_id', '=', $id)
                                    ->get($fields);

        return $data;
    }

    public function LoadExpenseDetailList($id, $groupBy=0)
    {
        $fields     = array('customer_bill_expenses.id', 'customer_bill_expenses.transaction_id',  'customer_bill_expenses.ledger_id', 'ledgers.name as ledger_name', 'customer_bill_expenses.amount', 'customer_bill_expenses.add_or_less','customer_bill_expenses.exp_bags', 'customer_bill_expenses.no_of_bags', DB::raw('true as setActive'), DB::raw("'EDIT' as DB_ACTION"));

        $query       = CustomerBillExpense::leftjoin('ledgers','ledgers.id', '=', 'customer_bill_expenses.ledger_id')->where('customer_bill_expenses.transaction_id', '=', $id);
                                        
        $query       =  $query->groupBy('customer_bill_expenses.id');
        
        $result     = $query->get($fields);
        
        return $result;
    }

    public function LoadCoverNotesDetailList($id)
    {
        $fields     = array('customer_bill_cover_notes.id', 'customer_bill_cover_notes.transaction_id',  'customer_bill_cover_notes.item_id', 'cover_notes.name', 'customer_bill_cover_notes.value', 'customer_bill_cover_notes.bags','customer_bill_cover_notes.freight' ,DB::raw('true as setActive'), DB::raw("'EDIT' as DB_ACTION"));

        $query       = CustomerBillCoverNotes::leftjoin('cover_notes','cover_notes.id', '=', 'customer_bill_cover_notes.item_id')
                                                ->where('customer_bill_cover_notes.transaction_id', '=', $id);
                                        
        $query       =  $query->groupBy('customer_bill_cover_notes.id');
        
        $result     = $query->get($fields);
        
        return $result;
    }

    public function LoadCustomerCoverNoteDetails($request)
    {
        $fields     = array('customer_bill_cover_notes.transaction_id','customer_bills.customer_ledger_id', 'customer_bills.customer_ledger_id as customer_id', 'customer_bills.customer_date', 'customer_ledgers.name as customer_name', DB::raw('true as lemon, true as thar, true as box, true as bo, true as full, true as half, IFNULL(SUM(customer_bill_cover_notes.value), 0) as total_amount,false as id'), DB::raw("'EDIT' as DB_ACTION"));

        $query       = CustomerBillCoverNotes::leftjoin('cover_notes','cover_notes.id', '=', 'customer_bill_cover_notes.item_id')
                                                ->leftjoin('customer_bills','customer_bills.id', '=', 'customer_bill_cover_notes.transaction_id')
                                                ->leftjoin('ledgers as customer_ledgers','customer_bills.customer_ledger_id', '=', 'customer_ledgers.id')
                                                ->groupBy('customer_bills.customer_ledger_id')
                                                ->groupBy('customer_bills.customer_date')
                                                ->where('customer_bills.lorry_invoice',0)
                                                ->where('customer_bills.customer_date', '=', $request->date);
 
        $result     = $query->get($fields);
        
        return $result;
    }



    public function doListByCustomerFromItem($request)
    {

        $fields     = array('customer_bills.id', 'customer_bills.customer_ledger_id', 'customer_bill_details.item_id', 'customer_bill_details.unit', 'items.name as name', DB::raw('ifnull(sum(customer_bill_details.no),0) as no, ifnull(sum(customer_bill_details.act_qty),0) as qty'));

        $query      = CustomerBill::leftjoin('customer_bill_details', 'customer_bill_details.customer_bill_id', '=', 'customer_bills.id')
                                    ->leftjoin('items','items.id', '=', 'customer_bill_details.item_id')
                                    ->where('customer_bills.customer_ledger_id', '=', $request['from_ledger']['id'])
                                    ->where('customer_bills.customer_date', '=', $request['transfer_date'])
                                    ->groupBy('items.id');
                                    
        
        $result     = $query->get($fields); 

        $fields_rate     = array('customer_bills.id', 'customer_bills.customer_ledger_id', 'customer_bill_details.item_id', 'items.name as name', 'customer_bill_details.rate');
                                                                                                                                                                                                                                                        
        $query_rate      = CustomerBill::leftjoin('customer_bill_details', 'customer_bill_details.customer_bill_id', '=', 'customer_bills.id')
                                        ->leftjoin('items','items.id', '=', 'customer_bill_details.item_id')
                                        ->where('customer_bills.customer_ledger_id', '=', $request['from_ledger']['id'])
                                        ->where('customer_bills.customer_date', '=', $request['transfer_date'])
                                        ->groupBy('items.name')
                                        ->groupBy('customer_bill_details.rate');

        $result_rate     = $query_rate->get($fields_rate); 

        return array('items'         => $result,
                     'rates'         => $result_rate,
                    );   

    }

    public function doGetVilasamSalesList($request){
    
        $fields     = array('customer_bill_details.customer_bill_id', 'customer_bill_details.item_id', 'items.name as item_name', 'items.check_half_or_full', 'items.regional_name', 'items.standard_weight', 'items.weight as item_standard_weight', 'customer_bill_details.unit', DB::raw('sum(customer_bill_details.no) as no'),  DB::raw('sum(customer_bill_details.no) as invoice_nos'),  DB::raw('sum(customer_bill_details.qty) as qty'), DB::raw('sum(customer_bill_details.qty) as act_qty'),    DB::raw('sum(customer_bill_details.half) as half'), DB::raw('sum(customer_bill_details.full) as full'), 'customer_bill_details.rate', 'customer_bill_details.rate as act_rate',  DB::raw('sum(customer_bill_details.weight) as weight'),   DB::raw('sum(customer_bill_details.total) as total'), 'customer_bill_details.vilasam', DB::raw('sum(customer_bill_details.total) as act_total'),'customer_bill_details.farmer_bill_detail_id', 'customer_bill_details.farmer_bill_id',   DB::raw('true as setActive'), DB::raw("'EDIT' as DB_ACTION"));

        $query = CustomerBillDetail::leftjoin('items','items.id', '=', 'customer_bill_details.item_id')
                                      ->where('customer_bill_details.vilasam',$request->vilasam)
                                      ->orderBy('customer_bill_details.rate','DESC')
                                      ->groupBy('customer_bill_details.rate');
                                       
        $total_sum_values = array();
        
        $total_sum_values['total_sales_no'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->no;

              return $value;
        }), 0, ".", "");

        $total_sum_values['total_sales_qty'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->qty;

              return $value;
        }), 2, ".", "");

        $total_sum_values['total_sales_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->total;

              return $value;
        }), 2, ".", "");

        $total_sum_values['total_sales_act_qty'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->qty;

              return $value;
        }), 2, ".", "");

        $total_sum_values['total_sales_act_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->total;

              return $value;
        }), 2, ".", "");




        $result = $query->get($fields);



        return array('index'         => $result,
                     'totalValues'   => $total_sum_values,
                    );   
    }

    public function doDropDownByCustomerList($request){

        $fields     = array('ledgers.id', 'ledgers.name', 'ledgers.place', 'ledgers.is_default');
        $query      = CustomerBill::leftjoin('ledgers', 'ledgers.id', '=', 'customer_bills.customer_ledger_id')
                                  ->where('customer_bills.customer_date', '=', $request['transfer_date'])
                                  ->groupBy('ledgers.id')
                                  ->orderBy('ledgers.name', 'ASC');


        $result     = $query->get($fields);

        return array('data'         => $result
                  ); 
    }

    public function store($request){

        /*dd($request);*/
        $id = isset($request->id) ? $request->id : 0;

        $maxID = CustomerBill::max('id');
        
        if($id > 0)
        {
            $maxID = CustomerBill::where('id', '<', $id)->max('id');
        }    

        // $rsDetails = CustomerBill::find($maxID);    

        // if($rsDetails->customer_date >= $request->customer_date)
        // {
        //     return response()->json(['message' => 'date_lessthan'], 400);     
        // }  
        foreach ($request['customer_detail_list'] as $item)
        {
            $DB_ACTION = ($item['id'] > 0) ? 'EDIT' : 'ADD';
            // if($DB_ACTION != 'EDIT'){
            //     $rsDetails =  FarmerBillDetail::where(function($query) use($item)
            //                         {
            //                             $query->whereIn('id', explode(",",$item['farmer_id']));
            //                         })->where('status' ,"=", 1)->get();
            //     //dd($rsDetails);
            //     if(count($rsDetails) > 0)
            //         return response()->json(['message' => 'Some of the item(s) in this list are already billed.'], 400);     
            // }

        }
        DB::beginTransaction();
        try 
        {

            if ($id > 0 ) 
            {
                $rs = CustomerBill::find($id);
                $rs->updated_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
            } 
            else 
            {               
                $rs = new CustomerBill;
                $rs->created_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
            }

            $rs->customer_date              = $request->customer_date;
            $rs->customer_ledger_id         = $request->customer_ledger['id'];
            $rs->place                      = $request->place;
            //$rs->bill_type                  = $request->bill_type;
            $rs->agent_id                   = isset($request->agent['id']) ? $request->agent['id'] : null ;
            $rs->lorry_no                   = isset($request->lorry_no) ? $request->lorry_no :  null;
            $rs->c_no                       = isset($request->c_no) ? $request->c_no :  null;

            $rs->customer_total_no          = $request->customer_total_no;
            $rs->check_half_full_total_no   = $request->check_half_full_total_no;
            $rs->customer_total_qty         = $request->customer_total_qty;
            $rs->customer_total_amount      = $request->customer_total_amount;
            $rs->customer_total_weight      = $request->customer_total_weight;

            $rs->total_cover_notes_bags     = $request->total_cover_notes_bags;
            $rs->total_cover_notes_value    = $request->total_cover_notes_value;

            $rs->add_amount         = $request->add_amount;
            $rs->less_amount        = $request->less_amount;
            $rs->add_description    = $request->add_description;
            $rs->less_description   = $request->less_description;
            $rs->previous_balance   = $request->previous_balance;
            $rs->closing_balance    = $request->closing_balance;
            $rs->nett_amount        = $request->nett_amount;
            $rs->receipt_id         = isset($request->receipt_id) ? $request->receipt_id : null;
            $rs->cash_receipt_amount = isset($request->cash_receipt_amount) ? $request->cash_receipt_amount : 0;
            $rs->total_expenses_amount = isset($request->total_expenses_amount) ? $request->total_expenses_amount : 0;
            $rs->total_nett_amount = isset($request->total_nett_amount) ? $request->total_nett_amount : 0;
            $rs->save();

            if($rs->receipt_id > 0){
                $rsReceipt = Receipt::find($rs->receipt_id);
                $rsReceipt->customer_bill_id = $rs->id;
                $rsReceipt->save();
            }

            if ($id > 0 )   
            {
                foreach ($request['customer_detail_list_delete'] as $item)
                {                    
                    if(isset($item['id']))
                    {
                        // foreach ($rsTmp as $key => $value) {
                        // FarmerBillDetail::where(function($query) use($item)
                        //             {
                        //                 $query->whereIn('id', explode(",",$item['farmer_id']));
                        //             })->update(['status'=>0]);
                        // }

                        CustomerBillWeightDetail::where('customer_bill_weight_details.customer_bill_detail_id', '=', $item['id'])->delete();

                        FarmerBillDetail::where('item_id',$item['item_id'])->where('vilasam', $item['vilasam'])->update(['vilasam_status'=>0, 'direct_sales'=>1]);

                        $rsDet = CustomerBillDetail::where("id", $item['id']);
                        $rsDet->delete(); 

                        if(isset($item['sale_id'])) 
                            Sale::where('id',$item['sale_id'])->update(['status'=>0]);

             



                    }
                }
                foreach ($request['customer_detail_list'] as $item)
                {
                    CustomerBillWeightDetail::where('customer_bill_weight_details.customer_bill_detail_id', '=', $item['id'])->delete();
                }                
            }

            foreach ($request['customer_detail_list'] as $item)
            {


                $general_settings =GeneralSetting::first();
                $DB_ACTION = ($item['id'] > 0) ? 'EDIT' : 'ADD';
                if($DB_ACTION == 'EDIT')
                    $rsDet = CustomerBillDetail::find($item['id']);
                else 
                    $rsDet = new CustomerBillDetail;


                if($DB_ACTION == 'EDIT')
                {
                    if($rsDet->vilasam != null && $general_settings['allow_edit_vilasam_in_sales_bill'] ==1)
                    {
                            FarmerBillDetail::where('item_id',$rsDet->item_id)->where('vilasam',$rsDet->vilasam)->update(['vilasam_status'=>0]);
                    }
                }
              
                $rsDet->customer_bill_id = $rs->id;

                $rsDet->farmer_id = isset($item['farmer_id']) ? $item['farmer_id'] : NULL;
                $rsDet->item_id             = $item['item']['id'];

                $rsDet->unit                  =$item['unit'];
                
                $rsDet->no                    = $item['no'];
                $rsDet->weight                = $item['weight'];
                $rsDet->full                  = $item['full'];
                $rsDet->half                  = $item['half'];
                $rsDet->qty                   = $item['qty'];

                $rsDet->vilasam               = isset($item['vilasam']) ? $item['vilasam'] : NULL;
                $rsDet->rate                  = $item['rate'];
                $rsDet->total                 = $item['total'];
                $rsDet->farmer_bill_id        = isset($item['farmer_bill_id']) ? $item['farmer_bill_id'] : NULL;   
                $rsDet->farmer_bill_detail_id = isset($item['farmer_bill_detail_id']) ? $item['farmer_bill_detail_id'] : NULL;   
                $rsDet->farmer_bill_type      = isset($item['farmer_bill_type']) ? $item['farmer_bill_type'] : 0;          
                $rsDet->remarks               = isset($item['remarks']) ? $item['remarks'] : NULL ;


                if($general_settings['enable_vilasam_for_direct_bills'] ==1 && $rsDet->vilasam != null)
                {
                    FarmerBillDetail::where('id',$rsDet->farmer_bill_detail_id)->update(['vilasam_status'=>1, 'direct_sales'=>1]);
                    FarmerBill::where('id',$rsDet->farmer_bill_id)->update(['direct_sales'=>1]);
                }
                
                $rsDet->save();

                if($rsDet->vilasam != null)
                {
                    FarmerBillDetail::where('item_id',$rsDet->item_id)->where('vilasam',$rsDet->vilasam)->update(['vilasam_status'=>1]);
                }


                if($rsDet->sale_id != NULL)
                {
                    Sale::where('id',$item['sale_id'])->update(['status'=>1]);
                }

                foreach ($item['sales_details'] as $sales_det)
                {
                    if($item['unit'] === "Kgs")
                    {                            
                        $rsDet1 = new CustomerBillWeightDetail;
                           
                        $rsDet1->customer_bill_id = $rsDet->customer_bill_id;

                        $rsDet1->customer_bill_detail_id = $rsDet->id;
                 
                        $rsDet1->weight = $sales_det['weight'];
        
                        $rsDet1->save();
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
                            $rsExpDet = CustomerBillExpense::where("id", $data['id']);
                            $rsExpDet->delete();
                            // if($item['consignment_type'] == 1){
                            //     $rsDet = Payment::where("consignment_expense_detail_id",$item['id']); 
                            //     $rsDet->delete();
                            // }
                        }
                    }
                }               
            }

            $expense_detail_array = array();

            foreach ($request['expense_detail_list'] as $key => $data)
            {
            
                $DB_ACTION = ($data['id'] > 0) ? 'EDIT' : 'ADD';
                
                if($DB_ACTION == 'EDIT')
                    $rsExpDet = CustomerBillExpense::find($data['id']);
                else 
                    $rsExpDet = new CustomerBillExpense;
                
                $rsExpDet->transaction_id   = $rs->id;               
                $rsExpDet->ledger_id        = $data['ledger_id']; 
                $rsExpDet->exp_bags         = $data['exp_bags'];
                $rsExpDet->no_of_bags       = $data['no_of_bags'];
                $rsExpDet->amount           = $data['amount'];

                $rsExpDet->save();

                array_push($expense_detail_array,$rsExpDet);
            }


            foreach ($request['cover_notes_list'] as $key => $data)
            {
            
                $DB_ACTION = ($id > 0) ? 'EDIT' : 'ADD';
                
                if($DB_ACTION == 'EDIT')
                    $rsCovDet = CustomerBillCoverNotes::find($data['id']);
                else 
                    $rsCovDet = new CustomerBillCoverNotes;
                
                $rsCovDet->transaction_id   = $rs->id;               
                $rsCovDet->item_id          = $data['item_id']; 
                $rsCovDet->bags             = $data['bags'];
                $rsCovDet->freight          = $data['freight'];
                $rsCovDet->value           = $data['value'];

                $rsCovDet->save();
            } 


            $general_settings = GeneralSetting::first();

            if($id>0)
            {
                $this->dayBookRepo->dayBookDelete($this->transaction_name, $rs->id);
            }

            $dataBookData = array();

            $dataBookData['transaction_id']   = $rs->id;
            $dataBookData['transaction_name'] = $this->transaction_name;
            $dataBookData['date']             = $rs->customer_date;
            $dataBookData['from_ledger_id']   = $rs->customer_ledger_id;
            $dataBookData['to_ledger_id']     = $general_settings['sales_account_id'];
            $dataBookData['cash_credit']      = 0.00;
            $dataBookData['cash_debit']       = $rs->customer_total_amount;
           
            $this->dayBookRepo->dayBookAdd($dataBookData);

            $dataBookData = array();
            $dataBookData['transaction_id']   = $rs->id;
            $dataBookData['transaction_name'] = $this->transaction_name;
            $dataBookData['date']             = $rs->customer_date;
            $dataBookData['from_ledger_id']   = $general_settings['sales_account_id'];
            $dataBookData['to_ledger_id']     = $rs->customer_ledger_id;
            $dataBookData['cash_credit']      = $rs->customer_total_amount;
            $dataBookData['cash_debit']       = 0.00;
            
            $this->dayBookRepo->dayBookAdd($dataBookData);

            if($request->add_amount > 0){
                $dataBookData = array();

                $dataBookData['transaction_id']   = $rs->id;
                $dataBookData['transaction_name'] = $this->transaction_name;
                $dataBookData['date']             = $rs->customer_date;
                $dataBookData['from_ledger_id']   = $rs->customer_ledger_id;
                $dataBookData['to_ledger_id']     = $general_settings['add_account_id'];
                $dataBookData['cash_credit']      = 0.00;
                $dataBookData['cash_debit']       = $rs->add_amount;
               
                $this->dayBookRepo->dayBookAdd($dataBookData);

                $dataBookData = array();
                $dataBookData['transaction_id']   = $rs->id;
                $dataBookData['transaction_name'] = $this->transaction_name;
                $dataBookData['date']             = $rs->customer_date;
                $dataBookData['from_ledger_id']   = $general_settings['add_account_id'];
                $dataBookData['to_ledger_id']     = $rs->customer_ledger_id;
                $dataBookData['cash_credit']      = $rs->add_amount;
                $dataBookData['cash_debit']       = 0.00;
                
                $this->dayBookRepo->dayBookAdd($dataBookData);
            }

            if($request->less_amount > 0){
                $dataBookData = array();

                $dataBookData['transaction_id']   = $rs->id;
                $dataBookData['transaction_name'] = $this->transaction_name;
                $dataBookData['date']             = $rs->customer_date;
                $dataBookData['from_ledger_id']   = $general_settings['less_account_id'];
                $dataBookData['to_ledger_id']     = $rs->customer_ledger_id;
                $dataBookData['cash_credit']      = 0.00;
                $dataBookData['cash_debit']       = $rs->less_amount;
               
                $this->dayBookRepo->dayBookAdd($dataBookData);

                $dataBookData = array();
                $dataBookData['transaction_id']   = $rs->id;
                $dataBookData['transaction_name'] = $this->transaction_name;
                $dataBookData['date']             = $rs->customer_date;
                $dataBookData['from_ledger_id']   = $rs->customer_ledger_id;
                $dataBookData['to_ledger_id']     = $general_settings['less_account_id'];
                $dataBookData['cash_credit']      = $rs->less_amount;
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
                    $dataBookData['date']             = $rs->customer_date;
                    $dataBookData['from_ledger_id']   = $rs->customer_ledger_id;
                    $dataBookData['to_ledger_id']     = $data['ledger_id'];
                    $dataBookData['cash_credit']      = 0.00;
                    $dataBookData['cash_debit']       = $data['amount'];
                    $this->dayBookRepo->dayBookAdd($dataBookData);

                    $dataBookData = array();
                    $dataBookData['transaction_id']   = $rs->id;
                    $dataBookData['transaction_name'] = $this->transaction_name;
                    $dataBookData['date']             = $rs->customer_date;
                    $dataBookData['from_ledger_id']   = $data['ledger_id'];
                    $dataBookData['to_ledger_id']     = $rs->customer_ledger_id;
                    $dataBookData['cash_credit']      = $data['amount'];
                    $dataBookData['cash_debit']       = 0.00;
                    $this->dayBookRepo->dayBookAdd($dataBookData);
                
                }

            }

            DB::commit();        
            return response()->json(['data' =>  $rs, 'message' => 'Record added/updated successfully.'], 200);
            //return Response::json(array('rs' =>  $rs));    
        }   catch (Exception $e) {
            Log::info($e);

            DB::rollback();
            return response()->json(['data' =>  null, 'message' => 'Record not added/updated successfully.'], 400);     
            }               
    }

    private function checkReferredTable($id)
    {

    }

    public function destroy($request){
        $id = isset($request->id) ? $request->id : 0;        


        if ($id > 0 ) 
        {
            DB::beginTransaction();
            try 
            {
                $this->dayBookRepo->dayBookDelete($this->transaction_name, $id);
                
                $rsTmp = CustomerBillDetail::where("customer_bill_id", $id)->get();
                //dd(json_encode($rsTmp));
                foreach ($rsTmp as $key => $value) {
                    FarmerBillDetail::where(function($query) use($value)
                                {
                                    $query->whereIn('id', explode(",",$value['farmer_id']));
                                })->update(['status'=>0]);
                }  

                CustomerBillWeightDetail::where('customer_bill_id', '=', $id)->delete();

                $rsDet = CustomerBillDetail::where('customer_bill_id', '=', $id)->get();
                foreach($rsDet as $item)
                {
                    FarmerBillDetail::where('item_id',$item['item_id'])->where('vilasam', $item['vilasam'])->update(['vilasam_status'=>0, 'direct_sales'=>0]);

                    FarmerBill::where('id',$item['farmer_bill_id'])->update(['direct_sales'=>0]);
                }

                CustomerBillDetail::where('customer_bill_id', '=', $id)->delete();

                CustomerBillExpense::where('transaction_id', '=', $id)->delete();

                CustomerBillCoverNotes::where('transaction_id', '=', $id)->delete();
                
                

                $rsReceipt = Receipt::where('customer_bill_id', '=', $id)->first();                
                if(isset($rsReceipt)){ 
                    $this->dayBookRepo->dayBookDelete('RECEIPT',$rsReceipt->id);
                    $rsReceipt->delete();
                }   



               $rs = CustomerBill::find($id);
               $rs->delete();            

                //This update to set id as last id.
                DB::statement( 'ALTER TABLE '.$rs->getTable().' AUTO_INCREMENT = 1' );

                return response()->json(['message' => 'Record deleted successfully.'], 200);
            } catch (Exception $e) {
                log::info($e);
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

    public function doConsolidatedCustomer($request)
    {
        $filter = $request->filterParameters;

        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $fields = array('day_books.id', 'day_books.transaction_id', 'day_books.transaction_name', 'day_books.transaction_date', 'day_books.cash_credit', 'day_books.cash_debit',  DB::raw('true as setActive'));

        $from_date = $filter['consolidated_date_from'];
        $to_date   = $filter['consolidated_date_to']; 

        $query      = DayBook::where('day_books.from_ledger_id', '=', $filter['customer_ledger']['id'])   
                              ->WhereBetween('transaction_date', [$from_date, $to_date]) 
                              ->where(function($query)
                                {
                                    $query->Where('transaction_name', '=', 'CUSTOMER BILL')
                                          ->orWhere('transaction_name', '=', 'TRANSFER');
                                });
        
        
        //Here we take count of records for pagination in frontend html page
        $totalRows = $query->get($fields)->count();

        $total_sum_values = array();
        
        $total_sum_values['total_cash_debit'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->cash_debit;

              return $value;
        }), 2, ".", "");

        $total_sum_values['total_cash_credit'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->cash_credit;

              return $value;
        }), 2, ".", "");

        //Here we take record per page for html page

        if(!$request->has("exclude_pagination") && $request->exclude_pagination == false)
        {

        $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);
        }
        

        $result     = $query->get($fields);
        //dd($curPage);

        return array('index'         => $result,
                     'totalRows'     => $totalRows,
                     'total_sum_values'     => $total_sum_values,
                     'filterParameters' =>$filter,
                  );        


    }


    private function reportSearchCriteria($request, $query)
    {
        $filter = $request->filterParameters;


        if(isset($filter['customer_no_from']) && isset($filter['customer_no_to']))
        {
            $query->whereBetween('customer_bills.id', array($filter['customer_no_from'], $filter['customer_no_to']));
        }else if(isset($filter['customer_no_from']) || isset($filter['customer_no_to']))
        {
            $assigned_value = (isset($filter['customer_no_from']) ? $filter['customer_no_from'] : '').(isset($filter['customer_no_to']) ? $filter['customer_no_to'] : '');
            $query->whereBetween('customer_bills.id', array($assigned_value, $assigned_value));
        } 

        if(isset($filter['customer_date_from']) && isset($filter['customer_date_to']))
        {
            $query->whereBetween('customer_bills.customer_date', array($filter['customer_date_from'], $filter['customer_date_to']));
        }else if(isset($filter['customer_date_from']) || isset($filter['customer_date_to']))
        {
            $assigned_value = (isset($filter['customer_date_from']) ? $filter['customer_date_from'] : '').(isset($filter['customer_date_to']) ? $filter['customer_date_to'] : '');
            $query->whereBetween('customer_bills.customer_date', array($assigned_value, $assigned_value));
        }

        
        if(isset($filter['customer_ledger']['id']))
        {

            $query->where('customer_bills.customer_ledger_id', $filter['customer_ledger']['id']);
        }

        if(isset($filter['c_no']))
        {

            $query->where('customer_bills.c_no', $filter['c_no']);
        }

        
        if(isset($filter['agent']['id']))
        {

            $query->where('customer_bills.agent_id', $filter['agent']['id']);
        }

        
        if(isset($filter['item']['id']))
        {

            $query->where('customer_bill_details.item_id', $filter['item']['id']);
        }


        if(isset($filter['vilasam']))
        {

            $query->where('customer_bill_details.vilasam', $filter['vilasam']['vilasam']);
        }

        if(isset($filter['consignment']) || isset($filter['direct']))
        {
            if($filter['consignment'] ==1 && $filter['direct'] ==1)
            {
                 $query->where('customer_bill_details.id','>', 0);
            }
            else if($filter['consignment'] ==1)
            {
                $query->where('customer_bill_details.vilasam','!=', null);
            }
            else if($filter['direct'] ==1)
            {
              $query->where('customer_bill_details.vilasam','=',null);
            }
        }


        $print = isset($filter['print'])?$filter['print'] : 3; 
        if($print <= 2) 
           $query = $query->where('customer_bills.copy_bill', ($print==2)? 1:0);
       
        return $query;
    }  

    public function doReportSummary($request)
    {
        $filter = $request->filterParameters;

        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $fields     = array('customer_bills.id', 'customer_bills.id as customer_bill_id', 'customer_bills.customer_date', 'customer_bills.customer_ledger_id', 'customer_ledgers.name as customer_name', 'agent_ledgers.name as agent_name', 'customer_bills.place','customer_bills.c_no', 'customer_bills.lorry_no', 'customer_bills.nett_amount', 'customer_bills.total_expenses_amount', 'customer_bills.customer_total_amount', DB::raw("case when customer_bills.bill_type=1 then 'Consignment' when customer_bills.bill_type=2 then 'Direct'  else '' end as customer_bill_type"), DB::raw('true as setActive'),'customer_bills.consignment_invoice',DB::raw('true as max_id'));
        
        $query      = CustomerBill::leftjoin("customer_bill_details", "customer_bill_details.customer_bill_id", "=", "customer_bills.id")
                                  ->leftjoin('items','items.id', '=', 'customer_bill_details.item_id')
                                  ->leftjoin('ledgers as customer_ledgers','customer_ledgers.id', '=', 'customer_bills.customer_ledger_id')
                                  ->leftjoin('ledgers as agent_ledgers','agent_ledgers.id', '=', 'customer_bills.agent_id')
                                  ->groupBy('customer_bills.id')
                                  ->orderBy('customer_bills.id', 'ASC')
                                  ->orderBy('customer_bills.customer_date', 'ASC');
        
         
        $query = $this->reportSearchCriteria($request, $query);

        //Here we take count of records for pagination in frontend html page
        $totalRows = collect($query->get($fields))->count();

        $totalValues = array();

        $totalValues['total_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->customer_total_amount;

              return $value;
        }), 2, ".", "");

        $totalValues['total_expenses_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->total_expenses_amount;

              return $value;
        }), 2, ".", "");
        
        $totalValues['customer_bal_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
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
        $filter = $request->filterParameters;
        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

         $fields     = array('customer_bill_details.id', 'customer_bill_details.id as customer_bill_detail_id', 'customer_bill_details.customer_bill_id', 'customer_bills.customer_date', 'customer_bills.customer_ledger_id', 'customer_ledgers.name as customer_name', 'customer_bill_details.item_id', 'items.name as item_name', 'items.regional_name', 'customer_bill_details.no', 'customer_bill_details.vilasam', 'customer_bill_details.weight', 'customer_bill_details.qty', 'customer_bill_details.rate', 'customer_bill_details.total', DB::raw('true as setActive'),'customer_bills.consignment_invoice',DB::raw('true as max_id'));
        
        $query      = CustomerBill::leftjoin("customer_bill_details", "customer_bill_details.customer_bill_id", "=", "customer_bills.id")
                                  ->leftjoin('items','items.id', '=', 'customer_bill_details.item_id')
                                  ->leftjoin('ledgers as customer_ledgers','customer_ledgers.id', '=', 'customer_bills.customer_ledger_id')
                                  //->leftjoin('farmer_bill_details', 'farmer_bill_details.id', '=', 'customer_bill_details.farmer_id')
                                  //->leftjoin('farmer_bill_weight_details', 'farmer_bill_weight_details.farmer_bill_detail_id', '=', 'farmer_bill_details.id')
                                  ->groupBy('customer_bill_details.id')
                                  ->orderBy('customer_bills.id', 'ASC');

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

        //Here we take record per page for html page
        //if(!$request->has("exclude_pagination") && $request->exclude_pagination == false)
        if(isset($this->excludePagination) == false)
        {
            $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);
        }

        $result     = $query->get($fields);

        //dd($result);
   
        return array(   
            'index'         => $result,
            'totalRows'     => $totalRows,
            'totalValues'     => $totalValues,
            'filterParameters' =>$filter,
        );       
    }   

    public function doReportExpenseDetail($request)
    {
        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $filter = $request->filterParameters;

        $fields     = array('customer_bill_expenses.id', 'customer_bill_expenses.transaction_id', 'customer_bills.customer_date', 'customer_bill_expenses.ledger_id', 'ledgers.name as expense_name', 'customer_bill_expenses.amount', 'customer_bill_expenses.add_or_less','customer_bill_expenses.exp_bags', 'customer_bill_expenses.no_of_bags', DB::raw('true as setActive'), DB::raw("'EDIT' as DB_ACTION"));

        $query       = CustomerBillExpense::leftjoin('ledgers','ledgers.id', '=', 'customer_bill_expenses.ledger_id')
                                        ->leftjoin("customer_bills", "customer_bills.id", "=", "customer_bill_expenses.transaction_id")
                                        ->orderBy('customer_bills.id', 'ASC')
                                        ->groupBy('customer_bill_expenses.id'); 


        if(isset($filter['customer_no_from']) && isset($filter['customer_no_to']))
        {
            $query->whereBetween('customer_bills.id', array($filter['customer_no_from'], $filter['customer_no_to']));
        }else if(isset($filter['customer_no_from']) || isset($filter['customer_no_to']))
        {
            $assigned_value = (isset($filter['customer_no_from']) ? $filter['customer_no_from'] : '').(isset($filter['customer_no_to']) ? $filter['customer_no_to'] : '');
            $query->whereBetween('customer_bills.id', array($assigned_value, $assigned_value));
        } 

        if(isset($filter['customer_date_from']) && isset($filter['customer_date_to']))
        {
            $query->whereBetween('customer_bills.customer_date', array($filter['customer_date_from'], $filter['customer_date_to']));
        }else if(isset($filter['customer_date_from']) || isset($filter['customer_date_to']))
        {
            $assigned_value = (isset($filter['customer_date_from']) ? $filter['customer_date_from'] : '').(isset($filter['customer_date_to']) ? $filter['customer_date_to'] : '');
            $query->whereBetween('customer_bills.customer_date', array($assigned_value, $assigned_value));
        }

        if(isset($filter['expenses']['id']))
        {

            $query->where('customer_bill_expenses.ledger_id', $filter['expenses']['id']);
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

    public function doReportVilasamSalesRateWise($request)
    {
        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;
        $filter         = $request->filterParameters;
       
        if($filter['cumulate_rate_wise'] == 0)
        {
            DB::statement(DB::raw('set @rownum=0'));
     
            $fields = array('customer_bill_details.vilasam', 'items.name as item_name','customer_bill_details.no as nos' , 'customer_bill_details.qty', 'customer_bill_details.rate', 'customer_bill_details.total',DB::raw("@rownum  := @rownum  + 1 AS id, true as setActive"));
     

            $query = CustomerBill::leftjoin('customer_bill_details','customer_bill_details.customer_bill_id','=','customer_bills.id')
                                     ->leftjoin('items','items.id','=','customer_bill_details.item_id')
                                     ->where('customer_bill_details.vilasam',$filter['vilasam']['vilasam'])
                                     ->orderBy('customer_bill_details.id', 'ASC');
        }
        else
        {
             DB::statement(DB::raw('set @rownum=0'));
     
             $fields = array('customer_bill_details.vilasam', 'items.name as item_name', 'customer_bill_details.rate', DB::raw("@rownum  := @rownum  + 1 AS id, IFNULL(SUM(customer_bill_details.qty),0) as qty,  IFNULL(SUM(customer_bill_details.no),0) as nos, IFNULL(SUM(customer_bill_details.total),0) as total, true as setActive"));
     

             $query = CustomerBill::leftjoin('customer_bill_details','customer_bill_details.customer_bill_id','=','customer_bills.id')
                                     ->leftjoin('items','items.id','=','customer_bill_details.item_id')
                                     ->groupBy('customer_bill_details.rate')
                                     ->where('customer_bill_details.vilasam',$filter['vilasam']['vilasam'])
                                     ->orderBy('customer_bill_details.id', 'ASC');
        }        

        if(isset($filter['date_from']) && isset($filter['date_to']))
        {
            $query->whereBetween('customer_bills.customer_date', array($filter['date_from'], $filter['date_to']));
        }else if(isset($filter['date_from']) || isset($filter['date_to']))
        {
            $assigned_value = (isset($filter['date_from']) ? $filter['date_from'] : '').(isset($filter['date_to']) ? $filter['date_to'] : '');
            $query->whereBetween('customer_bills.customer_date', array($assigned_value, $assigned_value));
        }
                                   
 

        //Here we take count of records for pagination in frontend html page
        $totalRows = $query->get($fields)->count();//$query->count();

        $totalValues = array();
 
        $totalValues['total_nos'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->nos;

              return $value;
        }), 0, ".", "");

        $totalValues['total_qty'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->qty;

              return $value;
        }), 2, ".", "");

        $totalValues['total_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->total;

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
            'totalValues' =>$totalValues,
            'filterparameters' =>$filter,
        );  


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
        
    
        Excel::create('customer_bill', function($excel) use ($result,  $filter, $totalValue , $request){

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
                $sheet->setCellValueByColumnAndRow($col,$row,"Customer Bill Report");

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

                if(!empty($filter['customer_no_from']) &&  !empty($filter['customer_no_to']))
                {
                    
                   $search_data .= 'No : ' .$filter['customer_no_from']. " - ".$filter['customer_no_to'].",";
                   
                }elseif(!empty($filter['customer_no_from']))
                {
                    $search_data .= 'No : ' .$filter['customer_no_from'].","; 
                }
                elseif(!empty($filter['customer_no_to']))
                {
                    $search_data .= 'No : ' .$filter['customer_no_to'].","; 
                }
            

                if(!empty($filter['customer_date_from']) && !empty($filter['customer_date_to']))
                {
                     
                    $search_data .= 'date : ' .(date('d-m-Y', strtotime($filter['customer_date_from']))). " - ".(date('d-m-Y', strtotime($filter['customer_date_to'])).",");
                   
                }elseif(!empty($filter['customer_date_from']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['customer_date_from'])).","); 
                }
                elseif(!empty($filter['customer_date_to']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['customer_date_to'])).","); 
                }

                if(!empty($filter['customer_ledger']['name']))
                {
                    
                    $search_data .=   'Customer : ' .$filter['customer_ledger']['name'].",";
                   
                }

                if(!empty($filter['agent']['name']))
                {
                    
                    $search_data .=   'Agent : ' .$filter['agent']['name'].",";
                   
                }


                if(!empty($filter['c_no']))
                {
                    
                    $search_data .=   'C.No : ' .$filter['c_no'].",";
                   
                }


                if(!empty($filter['item']['name']))
                {
                    
                   $search_data .=   'Item : ' .$filter['item']['name'].",";
                   
                }


                if(!empty($filter['vilasam']))
                {
                    
                   $search_data .=   'Vilasam : ' .$filter['vilasam']['vilasam'].",";
                   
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
                $sheet->setWidth('E', 25);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Bill Type");
                
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });     
                $sheet->setWidth('F', 25);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Customer");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });     
                $sheet->setWidth('G', 20);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Agent");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });  
                $sheet->setWidth('H', 20);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"Place");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });  
                $sheet->setWidth('I', 20);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Lorry No");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });  
                $sheet->setWidth('J', 15);    
                $sheet->setCellValueByColumnAndRow($col,$row,"C. No.");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('K', 15);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Amount");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('L', 15);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Expenses");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('M', 15);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Nett Total");

               
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                    
                 

                $sheet->row($row, function($cell){
                   $cell->setFontSize(12);
                   $cell->setFontWeight('bold'); 
                });
                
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
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['customer_bill_id']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['customer_date'])));
                     
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['customer_bill_type']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['customer_name']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['agent_name']);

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
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['c_no']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['customer_total_amount']); 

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
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                     

                    $sheet->setColumnFormat(array(    
                         'K'.$row => '0.00',
                         'L'.$row => '0.00',
                         'M'.$row => '0.00',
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
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_amount']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_expenses_amount']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['customer_bal_amount']);
               
                $sheet->setColumnFormat(array(    
                         'K'.$row => '0.00',
                         'L'.$row => '0.00',
                         'M'.$row => '0.00',
                    ));

                  
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/customer_bill.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'customer_bill', $contents);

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
        
    
        Excel::create('customer_bill_detail', function($excel) use ($result,  $filter, $totalValue , $request){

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
                $sheet->setCellValueByColumnAndRow($col,$row,"Customer Bill Detail Report");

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
          
               
 
                $row = $row + 2;
                $search_data = "";

              
                if(!empty($filter['customer_no_from']) &&  !empty($filter['customer_no_to']))
                {
                    
                   $search_data .= 'No : ' .$filter['customer_no_from']. " - ".$filter['customer_no_to'].",";
                   
                }elseif(!empty($filter['customer_no_from']))
                {
                    $search_data .= 'No : ' .$filter['customer_no_from'].","; 
                }
                elseif(!empty($filter['customer_no_to']))
                {
                    $search_data .= 'No : ' .$filter['customer_no_to'].","; 
                }
            

                if(!empty($filter['customer_date_from']) && !empty($filter['customer_date_to']))
                {
                     
                    $search_data .= 'date : ' .(date('d-m-Y', strtotime($filter['customer_date_from']))). " - ".(date('d-m-Y', strtotime($filter['customer_date_to'])).",");
                   
                }elseif(!empty($filter['customer_date_from']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['customer_date_from'])).","); 
                }
                elseif(!empty($filter['customer_date_to']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['customer_date_to'])).","); 
                }

                if(!empty($filter['customer_ledger']['name']))
                {
                    
                    $search_data .=   'Customer : ' .$filter['customer_ledger']['name'].",";
                   
                }

                if(!empty($filter['agent']['name']))
                {
                    
                    $search_data .=   'Agent : ' .$filter['agent']['name'].",";
                   
                }

                if(!empty($filter['c_no']))
                {
                    
                    $search_data .=   'C.No : ' .$filter['c_no'].",";
                   
                }

                if(!empty($filter['item']['name']))
                {
                    
                   $search_data .=   'Item : ' .$filter['item']['name'].",";
                   
                }


                if(!empty($filter['vilasam']))
                {
                    
                   $search_data .=   'Vilasam : ' .$filter['vilasam']['vilasam'].",";
                   
                }

                /*$this->Cell(0,0, $search_data, 0, 0, 'L' ); */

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
                $sheet->setWidth('E', 30);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Customer");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });  
                $sheet->setWidth('F', 25);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Item");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                }); 
                 $sheet->setWidth('G', 12);                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Vilasam");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('H', 10);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Nos");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('I', 10);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Weight");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('J', 12);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Qty");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('K', 12);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Rate");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('L', 14);    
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
                
                
                $sheet->cell('H'.$row.':L'.$row,function($cell){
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
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['customer_bill_id']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['customer_date'])));
                     
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['customer_name']);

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
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['no']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['weight']); 
 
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
                        'H'.$row.':'.'J'.$row => '0.00'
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

                $sheet->cells("B$row:L$row", function($cells){
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                });

                $col = $col + 8;                     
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
                        'J'.$row.':'.'L'.$row => '0.00'
                    ));
                  
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/customer_bill_detail.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'customer_bill_detail', $contents);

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
        
    
        Excel::create('customer_bill_expenses', function($excel) use ($result,  $filter, $totalValue , $request){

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
                $sheet->setCellValueByColumnAndRow($col,$row,"Customer Bill Expense Detail Report");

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

               if(!empty($filter['customer_no_from']) &&  !empty($filter['customer_no_to']))
                {
                    
                   $search_data .= 'No : ' .$filter['customer_no_from']. " - ".$filter['customer_no_to'].",";
                   
                }elseif(!empty($filter['customer_no_from']))
                {
                    $search_data .= 'No : ' .$filter['customer_no_from'].","; 
                }
                elseif(!empty($filter['customer_no_to']))
                {
                    $search_data .= 'No : ' .$filter['customer_no_to'].","; 
                }
            

                if(!empty($filter['customer_date_from']) && !empty($filter['customer_date_to']))
                {
                     
                    $search_data .= 'date : ' .(date('d-m-Y', strtotime($filter['customer_date_from']))). " - ".(date('d-m-Y', strtotime($filter['customer_date_to'])).",");
                   
                }elseif(!empty($filter['customer_date_from']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['customer_date_from'])).","); 
                }
                elseif(!empty($filter['customer_date_to']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['customer_date_to'])).","); 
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
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['customer_date'])));

                                                       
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

        $contents = file_get_contents(storage_path('exports').'/customer_bill_expenses.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'customer_bill_expenses', $contents);

        return Response::json(array('path' => $file_path));  

     }  

    public function doReportVilasamSalesRateWiseExcel($request)
    {
         $this->excludePagination = true;
       
        $result = $this->doReportVilasamSalesRateWise($request);
        $totalValue = $this->doReportVilasamSalesRateWise($request);
        
        $result = $result['index'];
        $totalValue  = $totalValue['totalValues'];
     
        $filter = $request->filterParameters;
        
    
        Excel::create('vilasam_sales_rate_wise_enquiry', function($excel) use ($result,  $filter, $totalValue , $request){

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
                $sheet->setCellValueByColumnAndRow($col,$row,"Vilasam Sales Rate Wise Enquiry");

                //$sheet->mergeCells('A1:F1');

                $sheet->row(1, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });

               
               $row = $row + 2;

               if(isset($filter['search_string']))
               {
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
               
                $col =  1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });  
                $sheet->setWidth('B', 8); 
                $sheet->setCellValueByColumnAndRow($col,$row,"S.No");

                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('left');
                });  
                $sheet->setWidth('C', 25);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Item Name");

                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('left');
                });  
                $sheet->setWidth('D', 20);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Lot No");

                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('right');
                });  
                $sheet->setWidth('E', 12);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Nos");
                
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });     
                $sheet->setWidth('F', 15);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Qty");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });     
                $sheet->setWidth('G', 15);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Rate");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });     
                $sheet->setWidth('H', 15);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Amount");

               
               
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
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['nos']);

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
                        'F'.$row  => '0.00',
                        'G'.$row  => '0.00',
                        'H'.$row  => '0.00',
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

                $col = $col + 3;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_nos']);
               
                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_qty']);

                $col = $col + 2;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_amount']);

             
                $sheet->setColumnFormat(array(    
                        'F'.$row  => '0.00',
                        'G'.$row  => '0.00',
                        'H'.$row  => '0.00',
                ));


                  
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/vilasam_sales_rate_wise_enquiry.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'vilasam_sales_rate_wise_enquiry', $contents);

        return Response::json(array('path' => $file_path));  

     }

    public function doReportSummaryPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\CustomerBillSummary";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\CustomerBillSummary";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doReportSummary($request);
        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs['index'];

        $fpdf->filter = $request->filterParameters;

        $fpdf->rsTenantDetails = $rsTenantDetails;

        $fpdf->AliasNbPages();
        $fpdf->AddPage('L');
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/customer_bill_summary", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }

    public function doReportDetailPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\CustomerBillDetail";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\CustomerBillDetail";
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
        $fpdf->AddPage();
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/customer_bill_detail", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }

    public function doReportExpenseDetailPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\CustomerBillExpenseDetail";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\CustomerBillExpenseDetail";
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
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/customer_bill_expense_detail", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    } 

    public function doReportConsolidatedCustomerExcel($request)
    {

          $this->excludePagination = true;
       
        $result = $this->doConsolidatedCustomer($request);
        $filter = $this->doConsolidatedCustomer($request);
        $totalValue = $this->doConsolidatedCustomer($request);
        
        $result = $result['index'];
        $totalValue  = $totalValue['total_sum_values'];
     
        $filter = $filter['filterParameters'];
        
    
        Excel::create('consolidated_customer', function($excel) use ($result,  $filter, $totalValue , $request){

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
                $sheet->setCellValueByColumnAndRow($col,$row,"Consolidated Customer Report");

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

                if(!empty($filter['consolidated_date_from']) && !empty($filter['consolidated_date_to']))
                {
                    
                   $search_data .= ' Date : ' .(date('d-m-Y', strtotime($filter['consolidated_date_from']))). " - ".(date('d-m-Y', strtotime($filter['consolidated_date_to'])).",");
                   
                }elseif(!empty($filter['consolidated_date_from']))
                {
                    $search_data .= ' Date : ' .(date('d-m-Y', strtotime($filter['consolidated_date_from'])).","); 
                }
                elseif(!empty($filter['consolidated_date_to']))
                {
                    $search_data .= ' Date : ' .(date('d-m-Y', strtotime($filter['consolidated_date_to'])).","); 
                }

                if(!empty($filter['customer_ledger']['name']))
                {
                    
                   $search_data .= ' Customer : ' .$filter['customer_ledger']['name'].",";
                   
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
                $sheet->setCellValueByColumnAndRow($col,$row,"Transaction Type");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });  
                $sheet->setWidth('F', 25);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"Debit");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('G', 30);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Credit");

 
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
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['transaction_date'])));
                     
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['transaction_name']);

                     $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('lerightft');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['cash_debit']); 

                     $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['cash_credit']); 

 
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
                 $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_cash_debit']);
               
   
                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_cash_credit']);
 

                    $sheet->setColumnFormat(array(    
                        'F'.$row.':'.'G'.$row => '0.00'
                    ));

                  
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/consolidated_customer.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'consolidated_customer', $contents);

        return Response::json(array('path' => $file_path));  


    }
       

    public function doReportConsolidatedCustomerPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        //$class_name = "App\\Libraries\\Tenant\\Practice_1\\Pdf\\Reports\\TrialBalance";

        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\ConsolidatedCustomer";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\ConsolidatedCustomer";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;

        $rs        = $this->doConsolidatedCustomer($request);
        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs['index'];

    
        $fpdf->rsTenantDetails = $rsTenantDetails;
        

        $fpdf->AliasNbPages();
        //$fpdf->AddPage();
        $fpdf->AddPage();
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/consolidated_customer", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    } 

    public function doReportVilasamSalesRateWisePrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        //$class_name = "App\\Libraries\\Tenant\\Practice_1\\Pdf\\Reports\\TrialBalance";

        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\VilasamSalesRateWise";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\VilasamSalesRateWise";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;

        $rs        = $this->doReportVilasamSalesRateWise($request);
        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs['index'];
        $fpdf->rsTotal = $rs['totalValues'];
        $fpdf->filter = $request->filterParameters;

    
        $fpdf->rsTenantDetails = $rsTenantDetails;
        

        $fpdf->AliasNbPages();
        //$fpdf->AddPage();
        $fpdf->AddPage();
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/vilasam_sales_rate_wise", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    } 

    public function doPrint($request)
    { 
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $rsGeneralSettings  = $this->generalSettingRepo->index(0);        
        //if($rsGeneralSettings['index']['print_format'] == 1){
            $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\CustomerBillPlainPaperWithoutHeader";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            } else{
                $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\CustomerBillPlainPaperWithoutHeader";
                if (class_exists($class_name)) {
                    $fpdf = App::make($class_name);
                }
            }
       // }
        // else if($rsGeneralSettings['index']['print_format'] == 2)
        // {
        //     $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\CustomerBillPlainPaperWithoutHeaderA5";
        //     if (class_exists($class_name)) {
        //         $fpdf = App::make($class_name);
        //     } else{
        //         $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\CustomerBillPlainPaperWithoutHeaderA5";
        //         if (class_exists($class_name)) {
        //             $fpdf = App::make($class_name);
        //         }
        //     }
        // }
 

        $this->excludePagination = true;
        $rs        = $this->loadPreFormData($request['id']);

        $rsDetail  = $this->LoadCustomerDetails($request['id']);

        $rsExpenseDetail  = $this->LoadExpenseDetailList($request['id']);

        //$rsGeneralSettings  = $this->generalSettingRepo->index(0);

        CustomerBill::where('id',$request['id'])->update(['copy_bill'=>1]);
       
        $company                = Company::first();

        $rsTenantDetails    = TenantDetail::first();

        $fpdf->rs = $rs;
        $fpdf->rsDetail = $rsDetail;
        $fpdf->rsExpenseDetail = $rsExpenseDetail;


        $fpdf->rsGeneralSettings = $rsGeneralSettings['index'];

        $fpdf->rsTenantDetails = $rsTenantDetails;
        
        $fpdf->rsCompanyDetails = $company;
        $fpdf->include_bag_weight = isset($request->include_bag_weight)? $request->include_bag_weight : 0;
        $fpdf->print_expenses = isset($request->print_expenses) ? $request->print_expenses : 0;
        $fpdf->previous_balance = isset($request->previous_balance) ? $request->previous_balance : 0;


        if($request['print_type'] == "bulk_print")
        {
            //$fpdf->printOption = $request['print_option'];
        }
        else
        {
            $fpdf->printOption = $request->print_option;
        }

        $fpdf->AliasNbPages();
        
        //$fpdf->AddPage('L');

        $fpdf->AddPage('P', array(148, 210));

        // if($rsGeneralSettings['index']['print_format'] == 1)
        // {
        //     $fpdf->SetMargins(2,0,10);//$fpdf->SetMargins(5,0,5);
        // }
        // else if($rsGeneralSettings['index']['print_format'] == 2)
        // {
            
            $fpdf->SetMargins(5,0,5);//$fpdf->SetMargins(5,0,5);
      //  }
        
        //$fpdf->AddFont('mtcorsva','','mtcorsva.php');
        $fpdf->SetAutoPageBreak(true,10);
        
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/customer_bill", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }      

    public function doCoverNotePrint($request,$color)
    { 
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
 
 
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\CustomerBillCoverPrint";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\CustomerBillCoverPrint";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;

        $rs        = $this->loadPreFormData($request['id']);

        $rsDetail  = $this->LoadCustomerDetails($request['id'],1);

        $rsCoverDetail  = $this->LoadCoverNotesDetailList($request['id']);
 
        $company                = Company::first();

        $rsTenantDetails    = TenantDetail::first();

        $fpdf->rs = $rs;

        $fpdf->rsDetail = $rsDetail;

        $fpdf->rsCoverDetail = $rsCoverDetail;

        $fpdf->rsTenantDetails = $rsTenantDetails;
        
        $fpdf->rsCompanyDetails = $company;

        $fpdf->color = $color;



        $fpdf->AliasNbPages();
        
        //$fpdf->AddPage('L');

        $fpdf->AddPage('P', array(105, 170));

 
        $fpdf->SetMargins(5,0,5);//$fpdf->SetMargins(5,0,5);
         
        //$fpdf->AddFont('mtcorsva','','mtcorsva.php');
        $fpdf->SetAutoPageBreak(true,10);
        
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/customer_bill_cover_print", $contents);
        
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

        $bulk_data = $this->index($request);
        $result = $bulk_data['index'];
       
        $customer_bill_value_id = [];

        if(count($data_list)>0)
        {
            foreach ($data_list as $key => $value) 
            {   
                if($request['type']['print_type'] == "bulk_print")
                {
                    $value['print_type'] = $request['type']['print_type'];
                    //$value['print_option'] = $request['type']['print_option'];
                }
                $id = $value;
                
                $customer_bill_print_path = $this->doPrint($id);

                $path = $customer_bill_print_path->getContent();
                $customer_bill_path_decode = json_decode($path, true);
                $customer_bill_path = public_path().$customer_bill_path_decode['tenant_path'];

                $customer_bill_value_id[] = $customer_bill_path;
            }
        }
        else
        {
            foreach ($result as $key => $value) 
            {  
                if($request['type']['print_type'] == "bulk_print")
                {
                    $value['print_type'] = $request['type']['print_type'];
                    $value['print_option'] = $request['type']['print_option'];
                }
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
                    $customer_bill_print_path = $this->doPrint($id);

                    $path = $customer_bill_print_path->getContent();
                    $customer_bill_path_decode = json_decode($path, true);
                    $customer_bill_path = public_path().$customer_bill_path_decode['tenant_path'];

                    $customer_bill_value_id[] = $customer_bill_path;
                }
            }
        }

        $detail_value = $customer_bill_value_id;

        $file_path_arr = AppStorage::mergeBulkPDFFiles($detail_value,"transaction/customer_bill_bulk_print"); 

        //dd($file_path_arr);

        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));         
        
    }      

}