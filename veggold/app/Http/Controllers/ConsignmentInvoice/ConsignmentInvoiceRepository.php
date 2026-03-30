<?php

namespace App\Http\Controllers\ConsignmentInvoice;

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
use App\Models\ConsignmentInvoice;
use App\Models\ConsignmentInvoiceDetail;
use App\Models\CustomerBillWeightDetail;
use App\Models\FarmerBillDetail;
use App\Models\FarmerBill;
use App\Models\CustomerBillDetail;
use App\Models\CustomerBill;
use App\Models\TenantDetail;
use App\Models\Ledger;
use App\Models\DayBook;
use App\Models\Receipt;
use App\Models\ConsignmentInvoiceExpense;
use App\Models\Company;
use App\Models\GeneralSetting;

use App\Http\Controllers\DefaultList\DefaultListRepository;
use App\Http\Controllers\DayBook\DayBookRepository;

use App\Http\Controllers\GeneralSetting\GeneralSettingRepository;


class ConsignmentInvoiceRepository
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

        $this->transaction_type = "CONSIGNMENT INVOICE";
        $this->transaction_name = "CONSIGNMENT INVOICE";
    }

    public function index($request, $print_flag=0)
    {
        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $fields     = array('consignment_invoices.id', 'consignment_invoices.id as consignment_invoice_id', 'consignment_invoices.consignment_date', 'consignment_invoices.consignment_date as transaction_date', 'consignment_invoices.bill_no', 'consignment_invoices.farmer_ledger_id', 'farmer_ledgers.name as farmer_name', 'consignment_invoices.place',  'consignment_invoices.nett_amount', DB::raw('true as setActive'));
        
        $query      = ConsignmentInvoice::leftjoin("consignment_invoice_details", "consignment_invoice_details.consignment_invoice_id", "=", "consignment_invoices.id")
                                   ->leftjoin('items','items.id', '=', 'consignment_invoice_details.item_id')
                                   ->leftjoin('ledgers as farmer_ledgers','farmer_ledgers.id', '=', 'consignment_invoices.farmer_ledger_id')
                                   ->groupBy('consignment_invoices.id');
                                   if($print_flag==1)
                                        $query = $query->orderBy('consignment_invoices.id', 'ASC')
                                                   ->orderBy('consignment_invoices.consignment_date', 'ASC');
                                    else
                                        $query = $query->orderBy('consignment_invoices.id', 'DESC')
                                                       ->orderBy('consignment_invoices.consignment_date', 'DESC');
                                   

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
        $fields     = array('consignment_invoices.id', 'consignment_invoices.bill_no', 'consignment_invoices.id as transaction_id', 'consignment_invoices.consignment_date', 'consignment_invoices.farmer_bill_date',   'consignment_invoices.farmer_ledger_id', 'farmer_ledgers.name as farmer_ledger',  'farmer_ledgers.address1', 'farmer_ledgers.address2', 'farmer_ledgers.place as farmer_place',    'consignment_invoices.place', 'consignment_invoices.total_no',   'consignment_invoices.total_invoice_nos','consignment_invoices.total_qty', 'consignment_invoices.total_amount',   'consignment_invoices.nett_amount',  'consignment_invoices.total_expenses_amount', 'consignment_invoices.total_weight', 'consignment_invoices.total_farmer_no',  'consignment_invoices.total_farmer_weight', 'consignment_invoices.total_farmer_qty',  'consignment_invoices.total_act_qty', 'consignment_invoices.total_act_amount', 'consignment_invoices.total_closing_bags', 'consignment_invoices.vilasam', 'farmer_bills.lorry_no', 'farmer_bills.farmer_date',   DB::raw('true as setActive'));
        
        $query      = ConsignmentInvoice::leftjoin('ledgers as farmer_ledgers','farmer_ledgers.id', '=', 'consignment_invoices.farmer_ledger_id')
                                    ->leftjoin('farmer_bills','farmer_bills.id', '=', 'consignment_invoices.bill_no')
                                    ->where('consignment_invoices.id', $id); 

        $result     = $query->first($fields);

        return $result;
    }

    public function LoadConsignmentInvoiceDetails($id,$print=0)
    {
        $fields     = array('consignment_invoice_details.id',  'consignment_invoice_details.consignment_invoice_id', 'consignment_invoice_details.farmer_bill_id','consignment_invoice_details.customer_bill_id', 'consignment_invoice_details.item_id', 'items.name as item_name', 'items.regional_name',  'items.unit_id', 'items.standard_weight', 'items.weight as item_standard_weight', 'consignment_invoice_details.unit', 'consignment_invoice_details.no',  DB::raw('sum(consignment_invoice_details.no) as no'),  DB::raw('sum(consignment_invoice_details.qty) as qty'),  DB::raw('sum(consignment_invoice_details.invoice_nos) as invoice_nos'),  DB::raw('sum(consignment_invoice_details.weight) as weight'), DB::raw('sum(consignment_invoice_details.total) as total'), 'consignment_invoice_details.rate', 'consignment_invoice_details.vilasam',  DB::raw('true as setActive'), DB::raw("'EDIT' as DB_ACTION"),  DB::raw('sum(consignment_invoice_details.act_weight) as act_weight'),  DB::raw('sum(consignment_invoice_details.act_no) as act_no'),  DB::raw('sum(consignment_invoice_details.act_qty) as act_qty'),  DB::raw('sum(consignment_invoice_details.act_total) as act_total'),'consignment_invoice_details.act_rate');

        $query       = ConsignmentInvoiceDetail::leftjoin('items','items.id', '=', 'consignment_invoice_details.item_id')
                                            ->where('consignment_invoice_details.consignment_invoice_id', '=', $id)
                                            ->orderBy('consignment_invoice_details.rate','DESC');

        if($print ==1)
        {
            $query = $query->groupBy('consignment_invoice_details.rate');
        }
        else
        {
            $query = $query->groupBy('consignment_invoice_details.id');
        }

        // foreach ($result as $key => $value) {
        //     $result[$key]['sales_details'] = $this->LoadCustomerWeightDetails($value['id']);
        // }

        $result = $query->get($fields);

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
        $fields     = array('consignment_invoice_expenses.id', 'consignment_invoice_expenses.id as detail_id', 'consignment_invoice_expenses.farmer_bill_expense_id', 'consignment_invoice_expenses.transaction_id',  'consignment_invoice_expenses.ledger_id', 'ledgers.name as ledger_name', 'consignment_invoice_expenses.amount', 'consignment_invoice_expenses.exp_bags', 'consignment_invoice_expenses.no_of_bags','consignment_invoice_expenses.farmer_bill_generated', DB::raw('true as setActive'),'farmer_bills.commission' , DB::raw("'EDIT' as DB_ACTION"));

        $query       = ConsignmentInvoiceExpense::leftjoin('ledgers','ledgers.id', '=', 'consignment_invoice_expenses.ledger_id')
                                                  ->leftjoin('farmer_bills','farmer_bills.id', '=', 'consignment_invoice_expenses.farmer_bill_expense_id')
                                                  ->where('consignment_invoice_expenses.transaction_id', '=', $id);
                                        
        $query       =  $query->groupBy('consignment_invoice_expenses.id');
        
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

        $maxID = ConsignmentInvoice::max('id');
        
        if($id > 0)
        {
            $maxID = ConsignmentInvoice::where('id', '<', $id)->max('id');
        }    

    
        DB::beginTransaction();
        try 
        {

            if ($id > 0 ) 
            {
                $rs = ConsignmentInvoice::find($id);
                $rs->updated_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
            } 
            else 
            {               
                $rs = new ConsignmentInvoice;
                  
                $rs->created_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
            }

            $rs->consignment_date           = $request->consignment_date;
            $rs->bill_no                    = $request->bill_no;
            $rs->farmer_ledger_id           = $request->farmer_ledger_id;
            $rs->place                      = $request->place;
            $rs->farmer_bill_date           = $request->farmer_bill_date;
            $rs->vilasam                    = $request->vilasam;
        
            $rs->total_no                   = $request->total_no;
            $rs->total_qty                  = $request->total_qty;
            $rs->total_act_qty              = $request->total_act_qty;
            $rs->total_weight               = $request->total_weight;
            $rs->total_act_amount           = $request->total_act_amount;
            $rs->total_invoice_nos          = $request->total_invoice_nos;
            $rs->total_amount               = $request->total_amount;
            $rs->nett_amount                = $request->nett_amount;
            $rs->total_expenses_amount = isset($request->total_expenses_amount) ? $request->total_expenses_amount : 0;
            $rs->total_farmer_no            = $request->total_farmer_no;
            $rs->total_farmer_weight        = $request->total_farmer_weight;
            $rs->total_farmer_qty           = $request->total_farmer_qty;
            $rs->total_closing_bags         = $request->total_closing_bags;
            $rs->save();


            if ($id > 0 )   
            {
                foreach ($request['consignment_invoice_detail_list_delete'] as $item)
                {                    
                    if(isset($item['id']))
                    {
 
                        $rsDet = ConsignmentInvoiceDetail::where("id", $item['id']);
                        $rsDet->delete(); 

 
                        FarmerBill::where('id',$item['farmer_bill_id'])->update(['consignment_invoice'=>0]);
                        FarmerBillDetail::where('vilasam',$item['vilasam'])->update(['consignment_invoice'=>0]);
                        CustomerBill::where('id',$item['customer_bill_id'])->update(['consignment_invoice'=>0]);
                        CustomerBillDetail::where('vilasam',$item['vilasam'])->update(['consignment_invoice'=>0]);
                        
                    }
                }
              
            }

            foreach ($request['consignment_invoice_detail_list'] as $item)
            {

                log::info($item);

                $DB_ACTION = isset($item['id']) ? 'EDIT' : 'ADD';
                if($DB_ACTION == 'EDIT')
                    $rsDet = ConsignmentInvoiceDetail::find($item['id']);
                else 
                    $rsDet = new ConsignmentInvoiceDetail;
 
        
                $rsDet->consignment_invoice_id = $rs->id;
             
                $rsDet->farmer_bill_id         = $item['farmer_bill_id'];
                $rsDet->customer_bill_id       = $item['customer_bill_id'];
                $rsDet->item_id                = $item['item_id'];
                $rsDet->unit                   = $item['unit'];
                $rsDet->act_no                 = $item['act_no'];
                $rsDet->no                     = $item['no'];
                $rsDet->act_weight             = $item['act_weight'];
                $rsDet->weight                 = $item['weight'];
                $rsDet->qty                    = $item['qty'];
                $rsDet->vilasam                = isset($item['vilasam']) ? $item['vilasam'] : NULL;
                $rsDet->invoice_nos            = $item['invoice_nos'];
                $rsDet->rate                   = $item['rate'];
                $rsDet->total                  = $item['total'];
                $rsDet->act_qty                = $item['act_qty'];
                $rsDet->act_rate               = $item['act_rate'];
                $rsDet->act_total              = $item['act_total'];
        
                $rsDet->save();


                 FarmerBillDetail::where('vilasam','=',$item['vilasam'])->update(['consignment_invoice'=>1]);

                 FarmerBill::where('id',$item['farmer_bill_id'])->update(['consignment_invoice'=>1]);

                 CustomerBillDetail::where('vilasam',$item['vilasam'])->update(['consignment_invoice'=>1]);

                 CustomerBill::where('id',$item['customer_bill_id'])->update(['consignment_invoice'=>1]);

             
                
            }

            $general_settings = GeneralSetting::first();

            if ($id > 0 )   
            {   
                foreach ($request['expense_detail_list_delete'] as $data)
                {                    
                    if(isset($data['id']))
                    {   
                        if($data['id'] > 0){                     
                            $rsExpDet = ConsignmentInvoiceExpense::where("id", $data['id']);
                            $rsExpDet->delete();
                          
                        }
                    }
                }               
            }

            $expense_detail_array = array();

            foreach ($request['expense_detail_list'] as $key => $data)
            {
            
                $DB_ACTION = (isset($data['detail_id'])) ? 'EDIT' : 'ADD';
                
                if($DB_ACTION == 'EDIT')
                    $rsExpDet = ConsignmentInvoiceExpense::find($data['id']);
                else 
                    $rsExpDet = new ConsignmentInvoiceExpense;
                
                $rsExpDet->transaction_id            = $rs->id;               
                $rsExpDet->farmer_bill_expense_id    = isset($data['farmer_bill_expense_id']) ? $data['farmer_bill_expense_id'] : null; 
                $rsExpDet->ledger_id                 = $data['ledger_id']; 
                // $rsExpDet->exp_bags                  = $data['exp_bags'];
                // $rsExpDet->no_of_bags                = $data['no_of_bags'];
                $rsExpDet->amount                    = $data['amount'];
                $rsExpDet->farmer_bill_generated     = isset($data['farmer_bill_generated']) ? $data['farmer_bill_generated'] : 0;

                $rsExpDet->save();

                if($rsExpDet->farmer_bill_generated ==0)
                    array_push($expense_detail_array,$rsExpDet);
                else if($rsExpDet->farmer_bill_generated ==1 && ($general_settings['commission_account_id'] == $rsExpDet->ledger_id))
                    array_push($expense_detail_array,$rsExpDet);
            } 

            if($id>0)
            {
                $this->dayBookRepo->dayBookDelete($this->transaction_name, $rs->id);
            }

            $general_settings = GeneralSetting::first();

            $dataBookData = array();
            $dataBookData['transaction_id']   = $rs->id;
            $dataBookData['transaction_name'] = $this->transaction_name;
            $dataBookData['date']             = $rs->consignment_date;
            $dataBookData['from_ledger_id']   = $rs->farmer_ledger_id;
            $dataBookData['to_ledger_id']     = $general_settings['purchase_account_id'];
            $dataBookData['cash_credit']      = $rs->total_amount;
            $dataBookData['cash_debit']       = 0.00;
           
            $this->dayBookRepo->dayBookAdd($dataBookData);
            //purchase a/c
            $dataBookData = array();
            $dataBookData['transaction_id']   = $rs->id;
            $dataBookData['transaction_name'] = $this->transaction_name;
            $dataBookData['date']             = $rs->consignment_date;
            $dataBookData['from_ledger_id']   = $general_settings['purchase_account_id'];
            $dataBookData['to_ledger_id']     = $rs->farmer_ledger_id;
            $dataBookData['cash_credit']      = 0.00;
            $dataBookData['cash_debit']       = $rs->total_amount;
            
            $this->dayBookRepo->dayBookAdd($dataBookData);


            if(count($expense_detail_array) >0)
            {
                foreach($expense_detail_array as $data)  
                {
                     
                    $dataBookData = array();
                    $dataBookData['transaction_id']   = $rs->id;
                    $dataBookData['transaction_name'] = $this->transaction_name;
                    $dataBookData['date']             = $rs->consignment_date;
                    $dataBookData['from_ledger_id']   = $rs->farmer_ledger_id;
                    $dataBookData['to_ledger_id']     = $data['ledger_id'];
                    $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
                    $dataBookData['cash_credit']      = 0.00;
                    $dataBookData['cash_debit']       = $data['amount'];
                    $this->dayBookRepo->dayBookAdd($dataBookData);

                    $dataBookData = array();
                    $dataBookData['transaction_id']   = $rs->id;
                    $dataBookData['transaction_name'] = $this->transaction_name;
                    $dataBookData['date']             = $rs->consignment_date;
                    $dataBookData['from_ledger_id']   = $data['ledger_id'];
                    $dataBookData['to_ledger_id']     = $rs->farmer_ledger_id;
                    $dataBookData['ledger_id']        = $rs->farmer_ledger_id;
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
                
                $rsTmp = ConsignmentInvoiceDetail::where("consignment_invoice_id", $id)->get();
                //dd(json_encode($rsTmp));
                foreach ($rsTmp as $item) {
                    FarmerBill::where('id',$item['farmer_bill_id'])->update(['consignment_invoice'=>0]);
                    FarmerBillDetail::where('vilasam',$item['vilasam'])->update(['consignment_invoice'=>0]);
                    CustomerBill::where('id',$item['customer_bill_id'])->update(['consignment_invoice'=>0]);
                    CustomerBillDetail::where('vilasam',$item['vilasam'])->update(['consignment_invoice'=>0]);

                }  

 
                ConsignmentInvoiceDetail::where('consignment_invoice_id', '=', $id)->delete();

                ConsignmentInvoiceExpense::where('transaction_id', '=', $id)->delete();
 

               $rs = ConsignmentInvoice::find($id);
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

        if(isset($filter['consignment_invoice_no']) && isset($filter['consignment_invoice_to']))
        {
            $query->whereBetween('consignment_invoices.id', array($filter['consignment_invoice_no'], $filter['consignment_invoice_to']));
        }else if(isset($filter['consignment_invoice_no']) || isset($filter['consignment_invoice_to']))
        {
            $assigned_value = (isset($filter['consignment_invoice_no']) ? $filter['consignment_invoice_no'] : '').(isset($filter['consignment_invoice_to']) ? $filter['consignment_invoice_to'] : '');
            $query->whereBetween('consignment_invoices.id', array($assigned_value, $assigned_value));
        } 

        if(isset($filter['consignment_invoice_date_from']) && isset($filter['consignment_invoice_date_to']))
        {
            $query->whereBetween('consignment_invoices.consignment_date', array($filter['consignment_invoice_date_from'], $filter['consignment_invoice_date_to']));
        }else if(isset($filter['consignment_invoice_date_from']) || isset($filter['consignment_invoice_date_to']))
        {
            $assigned_value = (isset($filter['consignment_invoice_date_from']) ? $filter['consignment_invoice_date_from'] : '').(isset($filter['consignment_invoice_date_to']) ? $filter['consignment_invoice_date_to'] : '');
            $query->whereBetween('consignment_invoices.consignment_date', array($assigned_value, $assigned_value));
        }

        
        if(isset($filter['farmer_ledger']['id']))
        {

            $query->where('consignment_invoices.farmer_ledger_id', $filter['farmer_ledger']['id']);
        }

        
        if(isset($filter['item']['id']))
        {

            $query->where('consignment_invoice_details.item_id', $filter['item']['id']);
        }


        if(isset($filter['bill_no']))
        {

            $query->where('consignment_invoices.bill_no', $filter['bill_no']);
        }


        if(isset($filter['vilasam']))
        {

            $query->where('consignment_invoices.vilasam', $filter['vilasam']['vilasam']);
        }


        // $print = isset($filter['print'])?$filter['print'] : 3; 
        // if($print <= 2) 
        //    $query = $query->where('customer_bills.copy_bill', ($print==2)? 1:0);
       
        return $query;
    }  

    public function doReportSummary($request)
    {
        $filter = $request->filterParameters;

        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $fields     = array('consignment_invoices.id', 'consignment_invoices.id as consignment_invoice_id', 'consignment_invoices.consignment_date', 'consignment_invoices.farmer_ledger_id', 'farmer_ledgers.name as farmer_name', 'consignment_invoices.place', 'consignment_invoices.bill_no', 'consignment_invoices.total_amount', 'consignment_invoices.total_act_amount', 'consignment_invoices.vilasam', 'consignment_invoices.total_expenses_amount', 'consignment_invoices.nett_amount', DB::raw('true as setActive'), DB::raw('(consignment_invoices.total_act_amount - consignment_invoices.total_amount) as difference_amount'));
        
        $query      = ConsignmentInvoice::leftjoin("consignment_invoice_details", "consignment_invoice_details.consignment_invoice_id", "=", "consignment_invoices.id")
                                  ->leftjoin('items','items.id', '=', 'consignment_invoice_details.item_id')
                                  ->leftjoin('ledgers as farmer_ledgers','farmer_ledgers.id', '=', 'consignment_invoices.farmer_ledger_id')
                                  ->groupBy('consignment_invoices.id')
                                  ->orderBy('consignment_invoices.id', 'ASC')
                                  ->orderBy('consignment_invoices.consignment_date', 'ASC');
        
         
        $query = $this->reportSearchCriteria($request, $query);

        //Here we take count of records for pagination in frontend html page
        $totalRows = collect($query->get($fields))->count();

        $totalValues = array();

        $totalValues['total_act_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->total_act_amount;

              return $value;
        }), 2, ".", "");

        $totalValues['total_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->total_amount;

              return $value;
        }), 2, ".", "");

        $totalValues['total_difference_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->difference_amount;

              return $value;
        }), 2, ".", "");

        $totalValues['total_expenses_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->total_expenses_amount;

              return $value;
        }), 2, ".", "");
        
        $totalValues['nett_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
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

        $fields     = array('consignment_invoice_details.id', 'consignment_invoice_details.id as consignment_invoice_detail_id', 'consignment_invoice_details.consignment_invoice_id', 'consignment_invoices.consignment_date', 'consignment_invoices.farmer_ledger_id', 'consignment_ledgers.name as consignment_farmer_name', 'items.name as item_name', 'consignment_invoice_details.no', 'consignment_invoice_details.weight', 'consignment_invoice_details.vilasam', 'consignment_invoice_details.qty',  'consignment_invoice_details.act_qty','consignment_invoice_details.rate','consignment_invoice_details.act_rate', 'consignment_invoice_details.total', 'consignment_invoice_details.act_total', DB::raw('true as setActive'), DB::raw('(consignment_invoice_details.act_qty - consignment_invoice_details.qty) as diff_qty'), DB::raw('(consignment_invoice_details.act_rate - consignment_invoice_details.rate) as diff_rate'), DB::raw('(consignment_invoice_details.act_total - consignment_invoice_details.total) as diff_total'));
        
        $query      = ConsignmentInvoice::leftjoin("consignment_invoice_details", "consignment_invoice_details.consignment_invoice_id", "=", "consignment_invoices.id")
                                  ->leftjoin('items','items.id', '=', 'consignment_invoice_details.item_id')
                                  ->leftjoin('ledgers as consignment_ledgers','consignment_ledgers.id', '=', 'consignment_invoices.farmer_ledger_id')
                                 // ->leftjoin('ledgers as customer_ledgers','customer_ledgers.id', '=', 'farmer_bill_details.customer_ledger_id')
                                  //->leftjoin('farmer_bill_weight_details', 'farmer_bill_weight_details.farmer_bill_detail_id', '=', 'farmer_bill_details.id')
                                  //->groupBy('farmer_bill_details.id')
                                  ->orderBy('consignment_invoices.id', 'ASC');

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

        $totalValues['total_act_qty'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->act_qty ;

              return $value;
        }), 2, ".", "");

        $totalValues['total_act_amount_detail'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->act_total;

              return $value;
        }), 2, ".", "");

        $totalValues['diff_total_qty'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->diff_qty ;

              return $value;
        }), 2, ".", "");

        $totalValues['diff_total_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->diff_total;

              return $value;
        }), 2, ".", "");

 
 

        if(isset($this->excludePagination) == false)
        {
            $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);
        }

        $result = $query->get($fields);

        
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

        $fields     = array('consignment_invoice_expenses.id', 'consignment_invoice_expenses.transaction_id', 'consignment_invoices.consignment_date', 'consignment_invoice_expenses.ledger_id', 'ledgers.name as expense_name', 'consignment_invoice_expenses.amount',  'consignment_invoice_expenses.exp_bags', 'consignment_invoice_expenses.no_of_bags', DB::raw('true as setActive'), DB::raw("'EDIT' as DB_ACTION"));

        $query       = ConsignmentInvoiceExpense::leftjoin('ledgers','ledgers.id', '=', 'consignment_invoice_expenses.ledger_id')
                                        ->leftjoin("consignment_invoices", "consignment_invoices.id", "=", "consignment_invoice_expenses.transaction_id")
                                        ->orderBy('consignment_invoices.id', 'ASC')
                                        ->groupBy('consignment_invoice_expenses.id'); 


        if(isset($filter['consignment_invoice_no_from']) && isset($filter['consignment_invoice_no_to']))
        {
            $query->whereBetween('consignment_invoices.id', array($filter['consignment_invoice_no_from'], $filter['consignment_invoice_no_to']));
        }else if(isset($filter['consignment_invoice_no_from']) || isset($filter['consignment_invoice_no_to']))
        {
            $assigned_value = (isset($filter['consignment_invoice_no_from']) ? $filter['consignment_invoice_no_from'] : '').(isset($filter['consignment_invoice_no_to']) ? $filter['consignment_invoice_no_to'] : '');
            $query->whereBetween('consignment_invoices.id', array($assigned_value, $assigned_value));
        } 

        if(isset($filter['consignment_invoice_date_from']) && isset($filter['consignment_invoice_date_to']))
        {
            $query->whereBetween('consignment_invoices.consignment_date', array($filter['consignment_invoice_date_from'], $filter['consignment_invoice_date_to']));
        }else if(isset($filter['consignment_invoice_date_from']) || isset($filter['consignment_invoice_date_to']))
        {
            $assigned_value = (isset($filter['consignment_invoice_date_from']) ? $filter['consignment_invoice_date_from'] : '').(isset($filter['consignment_invoice_date_to']) ? $filter['consignment_invoice_date_to'] : '');
            $query->whereBetween('consignment_invoices.consignment_date', array($assigned_value, $assigned_value));
        }

        if(isset($filter['expenses']['id']))
        {

            $query->where('consignment_invoice_expenses.ledger_id', $filter['expenses']['id']);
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

     public function doReportSummaryExcel($request)
     {
         $this->excludePagination = true;
       
        $result = $this->doReportSummary($request);
        $filter = $this->doReportSummary($request);
        $totalValue = $this->doReportSummary($request);
        
        $result = $result['index'];
        $totalValue  = $totalValue['totalValues'];
     
        $filter = $filter['filterParameters'];
        
    
        Excel::create('consignment_invoice', function($excel) use ($result,  $filter, $totalValue , $request){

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
                $sheet->setCellValueByColumnAndRow($col,$row,"Consignment Invoice Report");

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

                if(!empty($filter['bill_no']))
                {
                    
                   $search_data .=   'Bill No : ' .$filter['bill_no'].",";
                   
                }

                if(!empty($filter['vilasam']))
                {
                    
                   $search_data .=   'Vilasam : ' .$filter['vilasam']['vilasam'].",";
                   
                }

                if(!empty($filter['item']['name']))
                {
                    
                   $search_data .=   'Item : ' .$filter['item']['name'].",";
                   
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
                $sheet->setWidth('E', 30);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Farmer");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });  
                $sheet->setWidth('F', 30);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"Place");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });  
                $sheet->setWidth('G', 20);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Vilasam");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('H', 15);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Sales Amount");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('I', 15);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Amount");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('J', 15);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Difference");

                 $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('K', 16);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Total Expenses");

                 $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('L', 15);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Nett Total");

               
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                    
                 

                $sheet->row($row, function($cell){
                   $cell->setFontSize(12);
                   $cell->setFontWeight('bold'); 
                });
                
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
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['bill_no']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['consignment_date'])));
                     
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['farmer_name']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['place']); 


                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['vilasam']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['total_act_amount']); 


                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['total_amount']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['difference_amount']); 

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
                         'H'.$row => '0.00',
                         'I'.$row => '0.00',
                         'J'.$row => '0.00',
                         'K'.$row => '0.00',
                         'L'.$row => '0.00',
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

                $col = $col + 6;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_act_amount']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_amount']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_difference_amount']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_expenses_amount']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['nett_amount']);
               
                $sheet->setColumnFormat(array(    
                         'H'.$row => '0.00',
                         'I'.$row => '0.00',
                         'J'.$row => '0.00',
                         'K'.$row => '0.00',
                         'L'.$row => '0.00',
                ));
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/consignment_invoice.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'consignment_invoice', $contents);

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
        
    
        Excel::create('consignment_invoice_detail', function($excel) use ($result,  $filter, $totalValue , $request){

            $excel->sheet('Records', function($sheet) use ($result, $filter, $totalValue, $request){
     
                $sheet->setWidth('A', 5);
                 
                $row = 1;
                $col = 0;
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Consignment Invoice Detail Report");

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

               $sheet->cells('N5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('O5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('P5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               // $sheet->cells('K5', function($cells){
               // $cells->setBorder('thin','thin','thin','thin');
               // });
          
               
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

                if(!empty($filter['bill_no']))
                {
                    
                   $search_data .=   'Bill No : ' .$filter['bill_no'].",";
                   
                }

                if(!empty($filter['vilasam']))
                {
                    
                   $search_data .=   'Vilasam : ' .$filter['vilasam']['vilasam'].",";
                   
                }

                if(!empty($filter['item']['name']))
                {
                    
                   $search_data .=   'Item : ' .$filter['item']['name'].",";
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

                // $col = $col + 1;    
                // $sheet->cells($row, function($cells) {
                //     $cells->setAlignment('Left');
                // }); 
                //  $sheet->setWidth('C', 8);                  
                // $sheet->setCellValueByColumnAndRow($col,$row,"No");

                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('left');
                });  
                $sheet->setWidth('C', 15);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Date");
                
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });     
                $sheet->setWidth('D', 20);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Farmer");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });  
                $sheet->setWidth('E', 20);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"Item");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });
                $sheet->setWidth('F', 10);    
                $sheet->setCellValueByColumnAndRow($col,$row,"No's");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('G', 15);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Weight");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('H', 15);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Sale Qty");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('I', 15);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Sale Rate");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('J', 18);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Sale Amount");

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
                $sheet->setCellValueByColumnAndRow($col,$row,"Rate");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('M', 18);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Amount");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('N', 15);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Diff Qty");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('O', 15);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Diff Rate");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('P', 18);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Diff Amount");

                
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
                
                
                $sheet->cell('F'.$row.':P'.$row,function($cell){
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

                    // $col = $col + 1;                     
                    // $sheet->cells($row, function($cells) {
                    //     $cells->setAlignment('left');
                    // });                   
                    // $sheet->setCellValueByColumnAndRow($col,$row,$data['bill_no']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['consignment_date'])));
                     
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['consignment_farmer_name']);

                     $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['item_name']); 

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
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['act_qty']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['act_rate']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['act_total']); 
 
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

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['diff_qty']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['diff_rate']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['diff_total']); 

                    $sheet->setColumnFormat(array(   
                        'G'.$row => '0.000', 
                        'H'.$row.':'.'P'.$row => '0.00'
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

                $sheet->cells("B$row:J$row", function($cells){
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                });

                $col = $col + 6;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_act_qty']);
               
   
                $col = $col + 2;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_act_amount_detail']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_qty']);
               
   
                $col = $col + 2;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_amount_detail']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['diff_total_qty']);
               
   
                $col = $col + 2;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['diff_total_amount']);

                $sheet->setColumnFormat(array(    
                        'H'.$row.':'.'P'.$row => '0.00'
                    ));
                  
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/consignment_invoice_detail.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'consignment_invoice_detail', $contents);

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
        
    
        Excel::create('consignment_bill_expenses', function($excel) use ($result,  $filter, $totalValue , $request){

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
                $sheet->setCellValueByColumnAndRow($col,$row,"Consignment Invoice Expense Detail Report");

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

               if(!empty($filter['consignment_invoice_no_from']) &&  !empty($filter['consignment_invoice_no_to']))
                {
                    
                   $search_data .= 'No : ' .$filter['consignment_invoice_no_from']. " - ".$filter['consignment_invoice_no_to'].",";
                   
                }elseif(!empty($filter['consignment_invoice_no_from']))
                {
                    $search_data .= 'No : ' .$filter['consignment_invoice_no_from'].","; 
                }
                elseif(!empty($filter['consignment_invoice_no_to']))
                {
                    $search_data .= 'No : ' .$filter['consignment_invoice_no_to'].","; 
                }
            

                if(!empty($filter['consignment_invoice_date_from']) && !empty($filter['consignment_invoice_date_to']))
                {
                     
                    $search_data .= 'date : ' .(date('d-m-Y', strtotime($filter['consignment_invoice_date_from']))). " - ".(date('d-m-Y', strtotime($filter['consignment_invoice_date_to'])).",");
                   
                }elseif(!empty($filter['consignment_invoice_date_from']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['consignment_invoice_date_from'])).","); 
                }
                elseif(!empty($filter['consignment_invoice_date_to']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['consignment_invoice_date_to'])).","); 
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
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['consignment_date'])));

                                                       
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

        $contents = file_get_contents(storage_path('exports').'/consignment_bill_expenses.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'consignment_bill_expenses', $contents);

        return Response::json(array('path' => $file_path));  

     }  

    public function doReportSummaryPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\ConsignmentInvoiceReport";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\ConsignmentInvoiceReport";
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
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/consignment_invoice_report", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }

    public function doReportDetailPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\ConsignmentInvoiceDetailReport";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\ConsignmentInvoiceDetailReport";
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
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/consignment_invoice_detail", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }  

    public function doReportExpenseDetailPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\ConsignmentInvoiceExpenseDetail";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\ConsignmentInvoiceExpenseDetail";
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
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/consignment_expense_detail", $contents);
        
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

    public function doPrint($request)
    { 
 
        $rsGeneralSettings  = $this->generalSettingRepo->index(0); 
 
        if($rsGeneralSettings['index']['consignment_invoice_print'] ==1)     
        {

            $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\ConsignmentInvoiceA4";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            } else{
                $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\ConsignmentInvoiceA4";
                if (class_exists($class_name)) {
                    $fpdf = App::make($class_name);
                }
            }

        }
        else
        {
            $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\ConsignmentInvoice";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            } else{
                $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\ConsignmentInvoice";
                if (class_exists($class_name)) {
                    $fpdf = App::make($class_name);
                }
            }
        }
        
        $this->excludePagination = true;
        $rs        = $this->loadPreFormData($request['id']);
        $rsDetail  = $this->LoadConsignmentInvoiceDetails($request['id'],1);
        $rsExpDetail  = $this->LoadExpenseDetailList($request['id']);

     
        $company                = Company::first();
        $rsTenantDetails    = TenantDetail::first();

        $fpdf->rs = $rs;
        $fpdf->rsDetail    = $rsDetail;
        $fpdf->rsExpDetail = $rsExpDetail;
        $fpdf->rsGeneralSettings = $rsGeneralSettings['index'];
        $fpdf->rsTenantDetails = $rsTenantDetails; 
        $fpdf->rsCompanyDetails = $company;


        if($request['print_type'] == "bulk_print")
        {
            $fpdf->printOption = $request['print_option'];
        }
        else
        {
            $fpdf->printOption = $request->print_option;
        }

        $fpdf->AliasNbPages();
        
        if($rsGeneralSettings['index']['consignment_invoice_print'] ==1)     
        {
            $fpdf->AddPage('P');
            $fpdf->SetMargins(8,0,8);//$fpdf->SetMargins(5,0,5);
        }
        else
        {
            $fpdf->AddPage('P', array(148, 210));
            $fpdf->SetMargins(5,0,5);//$fpdf->SetMargins(5,0,5);
        }


      
       
        //$fpdf->AddFont('mtcorsva','','mtcorsva.php');
        $fpdf->SetAutoPageBreak(true,10);
        
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/consignment_bill", $contents);
        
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
                    $value['print_option'] = $request['type']['print_option'];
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