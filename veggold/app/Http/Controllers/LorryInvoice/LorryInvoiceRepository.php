<?php

namespace App\Http\Controllers\LorryInvoice;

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
use App\Models\LorryInvoice;
use App\Models\CustomerLorryInvoiceDetail;
use App\Models\SupplierLorryInvoiceDetail;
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

use App\Http\Controllers\DefaultList\DefaultListRepository;
use App\Http\Controllers\DayBook\DayBookRepository;

use App\Http\Controllers\GeneralSetting\GeneralSettingRepository;


class LorryInvoiceRepository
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

        $this->transaction_type = "LORRY INVOICE";
        $this->transaction_name = "LORRY INVOICE";
    }

    public function index($request, $print_flag=0)
    {
        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $fields     = array('lorry_invoices.id', 'lorry_invoices.id as invoice_id', 'lorry_invoices.invoice_date',  'lorry_invoices.invoice_date as transaction_date', 'lorry_invoices.agent_id', 'agents.name as agent_name', 'lorry_invoices.driver_id',  'drivers.name as driver_name',  'lorry_invoices.lorry_id',  'lorry.name as lorry_no', 'lorry_invoices.cooly', 'lorry_invoices.supplier_total_amount',  'lorry_invoices.customer_total_amount', 'lorry_invoices.total_gross_amount', 'lorry_invoices.total_nett_amount', DB::raw('true as setActive'));
        
        $query      = LorryInvoice:: leftjoin('ledgers as agents','agents.id', '=', 'lorry_invoices.agent_id')
                                   ->leftjoin('ledgers as drivers','drivers.id', '=', 'lorry_invoices.driver_id')
                                   ->leftjoin('ledgers as lorry','lorry.id', '=', 'lorry_invoices.lorry_id')
                                   ->groupBy('lorry_invoices.id')
                                   ->orderBy('lorry_invoices.id', 'DESC');
                                  
      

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
        $fields     = array('lorry_invoices.id', 'lorry_invoices.id as invoice_id', 'lorry_invoices.invoice_date', 'lorry_invoices.agent_id', 'agents.name as agent_name', 'lorry_invoices.driver_id',  'drivers.name as driver_name',  'lorry_invoices.lorry_id',  'lorry.name as lorry_no', 'lorry_invoices.cooly', 'lorry_invoices.supplier_total_amount',  'lorry_invoices.customer_total_amount', 'lorry_invoices.total_gross_amount', 'lorry_invoices.total_nett_amount', DB::raw('true as setActive'));
        
        $query      = LorryInvoice::leftjoin('ledgers as agents','agents.id', '=', 'lorry_invoices.agent_id')
                                   ->leftjoin('ledgers as drivers','drivers.id', '=', 'lorry_invoices.driver_id')
                                   ->leftjoin('ledgers as lorry','lorry.id', '=', 'lorry_invoices.lorry_id')
                                   ->where('lorry_invoices.id', $id); 

        $result     = $query->first($fields);

        return $result;
    }

    public function LoadSupplierLorryInvoiceDetails($id)
    {
        $fields     = array('supplier_lorry_invoice_details.id as detail_id',  'supplier_lorry_invoice_details.invoice_id', 'supplier_lorry_invoice_details.supplier_id','suppliers.name as supplier_name', 'supplier_lorry_invoice_details.lemon', 'supplier_lorry_invoice_details.thar', 'supplier_lorry_invoice_details.box', 'supplier_lorry_invoice_details.bo', 'supplier_lorry_invoice_details.full', 'supplier_lorry_invoice_details.half',  'supplier_lorry_invoice_details.total_amount');

        $result       = SupplierLorryInvoiceDetail::leftjoin('ledgers as suppliers','suppliers.id', '=', 'supplier_lorry_invoice_details.supplier_id')
                                            ->where('supplier_lorry_invoice_details.invoice_id', '=', $id)
                                            ->groupBy('supplier_lorry_invoice_details.id')
                                            ->get($fields);

 
        return $result;
    }

    public function LoadCustomerLorryInvoiceDetails($id)
    {
        $fields     = array('customer_lorry_invoice_details.id as detail_id',  'customer_lorry_invoice_details.invoice_id', 'customer_lorry_invoice_details.customer_id','customers.name as customer_name', 'customer_lorry_invoice_details.lemon', 'customer_lorry_invoice_details.thar', 'customer_lorry_invoice_details.box', 'customer_lorry_invoice_details.bo', 'customer_lorry_invoice_details.full', 'customer_lorry_invoice_details.half',  'customer_lorry_invoice_details.total_amount');

        $result       = CustomerLorryInvoiceDetail::leftjoin('ledgers as customers','customers.id', '=', 'customer_lorry_invoice_details.customer_id')
                                            ->where('customer_lorry_invoice_details.invoice_id', '=', $id)
                                            ->groupBy('customer_lorry_invoice_details.id')
                                            ->get($fields);

 
        return $result;
    }

    public function LoadAllLorryInvoice($request)
    {
        $fields     = array('lorry_invoices.id', 'lorry_invoices.id as invoice_id', 'lorry_invoices.invoice_date', 'lorry_invoices.agent_id', 'agents.name as agent_name', 'lorry_invoices.driver_id',  'drivers.name as driver_name',  'lorry_invoices.lorry_id',  'lorry.name as lorry_no', 'lorry_invoices.cooly', 'lorry_invoices.supplier_total_amount',  'lorry_invoices.customer_total_amount', 'lorry_invoices.total_gross_amount', 'lorry_invoices.total_nett_amount', DB::raw('true as setActive'));
        
        $query      = LorryInvoice::leftjoin('ledgers as agents','agents.id', '=', 'lorry_invoices.agent_id')
                                   ->leftjoin('ledgers as drivers','drivers.id', '=', 'lorry_invoices.driver_id')
                                   ->leftjoin('ledgers as lorry','lorry.id', '=', 'lorry_invoices.lorry_id')
                                   ->where('lorry_invoices.lorry_id', $request['lorry_id'])
                                   ->where('invoice_date',$request['invoice_date']);

        $result     = $query->get($fields);

        return $result;

    }

    public function LoadLorryInvoiceDetails($id,$request,$type)
    {
        if($type ==1)
        {

            $customers        = CustomerLorryInvoiceDetail::selectRaw("customer_lorry_invoice_details.id,  customer_lorry_invoice_details.invoice_id, customers.name as name, customer_lorry_invoice_details.lemon, customer_lorry_invoice_details.thar, customer_lorry_invoice_details.box, customer_lorry_invoice_details.bo, customer_lorry_invoice_details.full, customer_lorry_invoice_details.half, customer_lorry_invoice_details.total_amount, true as setActive,true as customers")      
                                            ->leftjoin('ledgers as customers','customers.id', '=', 'customer_lorry_invoice_details.customer_id')
                                            ->where('customer_lorry_invoice_details.invoice_id', '=', $id)
                                            ->groupBy('customer_lorry_invoice_details.id');

 
            $suppliers        = SupplierLorryInvoiceDetail::selectRaw("supplier_lorry_invoice_details.id,  supplier_lorry_invoice_details.invoice_id, suppliers.name as name, supplier_lorry_invoice_details.lemon, supplier_lorry_invoice_details.thar, supplier_lorry_invoice_details.box, supplier_lorry_invoice_details.bo, supplier_lorry_invoice_details.full, supplier_lorry_invoice_details.half, supplier_lorry_invoice_details.total_amount, true as setActive, false as customers")      
                                            ->leftjoin('ledgers as suppliers','suppliers.id', '=', 'supplier_lorry_invoice_details.supplier_id')
                                            ->where('supplier_lorry_invoice_details.invoice_id', '=', $id)
                                            ->groupBy('supplier_lorry_invoice_details.id');
 
           $query = $customers->union($suppliers)->orderBy('customers','DESC')->orderBy('id');

           $result     = $query->get();
       }
       else
       {

            $rs = LorryInvoice::where('lorry_id',$request['lorry_id'])->where('invoice_date',$request['invoice_date'])->get();
           
            $result = array();
 
            foreach($rs as $data)
            {
                $customers        = CustomerLorryInvoiceDetail::selectRaw("customer_lorry_invoice_details.id,  customer_lorry_invoice_details.invoice_id, customers.name as name, customer_lorry_invoice_details.lemon, customer_lorry_invoice_details.thar, customer_lorry_invoice_details.box, customer_lorry_invoice_details.bo, customer_lorry_invoice_details.full, customer_lorry_invoice_details.half, customer_lorry_invoice_details.total_amount, true as setActive,true as customers")      
                                                ->leftjoin('ledgers as customers','customers.id', '=', 'customer_lorry_invoice_details.customer_id')
                                                ->where('customer_lorry_invoice_details.invoice_id', '=', $data['id'])
                                                ->groupBy('customer_lorry_invoice_details.id');

     
                $suppliers        = SupplierLorryInvoiceDetail::selectRaw("supplier_lorry_invoice_details.id,  supplier_lorry_invoice_details.invoice_id, suppliers.name as name, supplier_lorry_invoice_details.lemon, supplier_lorry_invoice_details.thar, supplier_lorry_invoice_details.box, supplier_lorry_invoice_details.bo, supplier_lorry_invoice_details.full, supplier_lorry_invoice_details.half, supplier_lorry_invoice_details.total_amount, true as setActive, false as customers")      
                                                ->leftjoin('ledgers as suppliers','suppliers.id', '=', 'supplier_lorry_invoice_details.supplier_id')
                                                ->where('supplier_lorry_invoice_details.invoice_id', '=', $data['id'])
                                                ->groupBy('supplier_lorry_invoice_details.id');
     
                $query = $customers->union($suppliers)->orderBy('customers','DESC')->orderBy('id');

 

                $record  = $query->get();

                array_push($result,$record);
            }

         
       }
 
 
        return $result;
    }


    public function store($request){

        /*dd($request);*/
        $id = isset($request->id) ? $request->id : 0;

        $maxID = LorryInvoice::max('id');
        
        if($id > 0)
        {
            $maxID = LorryInvoice::where('id', '<', $id)->max('id');
        }    

    
        DB::beginTransaction();
        try 
        {

            if ($id > 0 ) 
            {
                $rs = LorryInvoice::find($id);
                $rs->updated_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
            } 
            else 
            {               
                $rs = new LorryInvoice;
                  
                $rs->created_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
            }

            $rs->invoice_date               = $request->invoice_date;
            $rs->lorry_id                   = $request->lorry['id'];
            $rs->agent_id                   = $request->agent['id'];
            $rs->driver_id                  = $request->driver['id'];
            $rs->supplier_total_amount      = $request->supplier_total_amount;
            $rs->customer_total_amount      = $request->customer_total_amount;        
            $rs->cooly                      = $request->cooly;
            $rs->total_nett_amount          = $request->total_nett_amount;
            $rs->save();


            if ($id > 0 )   
            {
                foreach ($request['customer_lorry_invoice_detail_list_delete'] as $item)
                {                    
                    if(isset($item['detail_id']))
                    {
 
                        $rsDet = CustomerLorryInvoiceDetail::where("id", $item['detail_id']);
                        $rsDet->delete(); 

 
                        CustomerBill::where('customer_ledger_id',$item['customer_id'])->where('customer_date', $rs->invoice_date)->update(['lorry_invoice'=>0]);                    
                    }
                }
              
            }

            foreach ($request['customer_lorry_invoice_detail_list'] as $item)
            {

                $DB_ACTION = isset($item['detail_id']) ? 'EDIT' : 'ADD';
                if($DB_ACTION == 'EDIT')
                    $rsCusDet = CustomerLorryInvoiceDetail::find($item['detail_id']);
                else 
                    $rsCusDet = new CustomerLorryInvoiceDetail;
 
        
                $rsCusDet->invoice_id             = $rs->id;
                $rsCusDet->customer_id            = $item['customer_id'];
                $rsCusDet->lemon                  = $item['lemon'];
                $rsCusDet->thar                   = $item['thar'];
                $rsCusDet->box                    = $item['box'];
                $rsCusDet->bo                     = $item['bo'];
                $rsCusDet->full                   = $item['full'];
                $rsCusDet->half                   = $item['half'];
                $rsCusDet->total_amount           = $item['total_amount'];
        
                $rsCusDet->save();

                $date = date('Y-m-d', strtotime($rs->invoice_date));

               CustomerBill::where('customer_ledger_id',$rsCusDet->customer_id)->where('customer_date', $date)->update(['lorry_invoice'=>1]);  
   
            }

            if ($id > 0 )   
            {   
                foreach ($request['supplier_lorry_invoice_detail_list_delete'] as $data)
                {                    
                    if(isset($data['detail_id']))
                    {   
                        if($data['detail_id'] > 0){                     
                            $rsSupDet = SupplierLorryInvoiceDetail::where("id", $data['detail_id']);
                            $rsSupDet->delete();
                          
                        }
                    }
                }               
            }

            foreach ($request['supplier_lorry_invoice_detail_list'] as $key => $item)
            {
            
                $DB_ACTION = (isset($item['detail_id'])) ? 'EDIT' : 'ADD';
                
                if($DB_ACTION == 'EDIT')
                    $rsSupDet = SupplierLorryInvoiceDetail::find($item['detail_id']);
                else 
                    $rsSupDet = new SupplierLorryInvoiceDetail;

                $rsSupDet->invoice_id             = $rs->id;
                $rsSupDet->supplier_id            = $item['supplier']['id'];
                $rsSupDet->lemon                  = $item['lemon'];
                $rsSupDet->thar                   = $item['thar'];
                $rsSupDet->box                    = $item['box'];
                $rsSupDet->bo                     = $item['bo'];
                $rsSupDet->full                   = $item['full'];
                $rsSupDet->half                   = $item['half'];
                $rsSupDet->total_amount           = $item['total_amount'];
        
                $rsSupDet->save();
            
            } 

            if($id>0)
            {
                $this->dayBookRepo->dayBookDelete($this->transaction_name, $rs->id);
            }
            
            $amount =  $rs->supplier_total_amount + $rs->customer_total_amount;

            $dataBookData = array();
            $dataBookData['transaction_id']   = $rs->id;
            $dataBookData['transaction_name'] = $this->transaction_name;
            $dataBookData['date']             = $rs->invoice_date;
            $dataBookData['from_ledger_id']   = $rs->agent_id;
            $dataBookData['to_ledger_id']     = $rs->lorry_id;
            $dataBookData['cash_credit']      = 0.00;
            $dataBookData['cash_debit']       = $amount;
            $this->dayBookRepo->dayBookAdd($dataBookData);

            $dataBookData = array();
            $dataBookData['transaction_id']   = $rs->id;
            $dataBookData['transaction_name'] = $this->transaction_name;
            $dataBookData['date']             = $rs->invoice_date;
            $dataBookData['from_ledger_id']   = $rs->lorry_id;
            $dataBookData['to_ledger_id']     = $rs->agent_id;
            $dataBookData['cash_credit']      = $amount;
            $dataBookData['cash_debit']       = 0.00;
            $this->dayBookRepo->dayBookAdd($dataBookData);

         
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

                $rs = LorryInvoice::find($id);
                
                $rsCusDet = CustomerLorryInvoiceDetail::where("invoice_id", $id)->get();
                foreach($rsCusDet as $item)
                {
                    CustomerBill::where('customer_ledger_id',$item['customer_id'])->where('customer_date', $rs->invoice_date)->update(['lorry_invoice'=>0]);

                }
                  
                CustomerLorryInvoiceDetail::where('invoice_id', '=', $id)->delete();

                SupplierLorryInvoiceDetail::where('invoice_id', '=', $id)->delete();
 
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

        if(isset($filter['invoice_no_from']) && isset($filter['invoice_no_to']))
        {
            $query->whereBetween('lorry_invoices.id', array($filter['invoice_no_from'], $filter['invoice_no_to']));
        }else if(isset($filter['invoice_no_from']) || isset($filter['invoice_no_to']))
        {
            $assigned_value = (isset($filter['invoice_no_from']) ? $filter['invoice_no_from'] : '').(isset($filter['invoice_no_to']) ? $filter['invoice_no_to'] : '');
            $query->whereBetween('lorry_invoices.id', array($assigned_value, $assigned_value));
        } 

        if(isset($filter['invoice_date_from']) && isset($filter['invoice_date_to']))
        {
            $query->whereBetween('lorry_invoices.invoice_date', array($filter['invoice_date_from'], $filter['invoice_date_to']));
        }else if(isset($filter['invoice_date_from']) || isset($filter['invoice_date_to']))
        {
            $assigned_value = (isset($filter['invoice_date_from']) ? $filter['invoice_date_from'] : '').(isset($filter['invoice_date_to']) ? $filter['invoice_date_to'] : '');
            $query->whereBetween('lorry_invoices.invoice_date', array($assigned_value, $assigned_value));
        }

        
        if(isset($filter['agent']['id']))
        {

            $query->where('lorry_invoices.agent_id', $filter['agent']['id']);
        }

        
        if(isset($filter['lorry']['id']))
        {

            $query->where('lorry_invoices.lorry_id', $filter['lorry']['id']);
        }

        if(isset($filter['driver']['id']))
        {

            $query->where('lorry_invoices.driver_id', $filter['driver']['id']);
        }


        if(isset($filter['customer']['id']))
        {

            $query->where('customer_lorry_invoice_details.customer_id', $filter['customer']['id']);
        }


        if(isset($filter['farmer_ledger']['id']))
        {

            $query->where('supplier_lorry_invoice_details.supplier_id', $filter['farmer_ledger']['id']);
        }


        return $query;
    }  

    public function doReportSummary($request)
    {
        $filter = $request->filterParameters;

        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $fields     = array('lorry_invoices.id', 'lorry_invoices.id as invoice_id', 'lorry_invoices.invoice_date', 'lorry_invoices.driver_id', 'drivers.name as driver_name',  'lorry_invoices.agent_id', 'agents.name as agent_name', 'lorry_invoices.lorry_id', 'lorry_numbers.name as lorry_no', 'lorry_invoices.customer_total_amount', 'lorry_invoices.supplier_total_amount', 'lorry_invoices.cooly', 'lorry_invoices.total_nett_amount' , DB::raw('true as setActive'));
        
        $query      = LorryInvoice::leftjoin("customer_lorry_invoice_details", "customer_lorry_invoice_details.invoice_id", "=", "lorry_invoices.id")
                                  ->leftjoin("supplier_lorry_invoice_details", "supplier_lorry_invoice_details.invoice_id", "=", "lorry_invoices.id")
                                  ->leftjoin('ledgers as agents','agents.id', '=', 'lorry_invoices.agent_id')
                                  ->leftjoin('ledgers as drivers','drivers.id', '=', 'lorry_invoices.driver_id')
                                  ->leftjoin('ledgers as lorry_numbers','lorry_numbers.id', '=', 'lorry_invoices.lorry_id')
                                  ->groupBy('lorry_invoices.id')
                                  ->orderBy('lorry_invoices.id', 'ASC')
                                  ->orderBy('lorry_invoices.invoice_date', 'ASC');
        
         
        $query = $this->reportSearchCriteria($request, $query);

        //Here we take count of records for pagination in frontend html page
        $totalRows = collect($query->get($fields))->count();

        $totalValues = array();

        $totalValues['customer_total_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->customer_total_amount;

              return $value;
        }), 2, ".", "");

        $totalValues['supplier_total_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->supplier_total_amount;

              return $value;
        }), 2, ".", "");

        $totalValues['total_cooly'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->cooly;

              return $value;
        }), 2, ".", "");
        
        $totalValues['total_nett_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->total_nett_amount;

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

        if($request->report_type ==2)
        {
            $fields     = array('customer_lorry_invoice_details.id', 'customer_lorry_invoice_details.invoice_id', 'lorry_invoices.invoice_date', 'lorry_invoices.driver_id', 'drivers.name as driver_name',  'lorry_invoices.agent_id', 'agents.name as agent_name', 'lorry_invoices.lorry_id', 'lorry_numbers.name as lorry_no',  'customers.id as customer_id', 'customers.name as customer_name',  'customer_lorry_invoice_details.lemon', 'customer_lorry_invoice_details.thar', 'customer_lorry_invoice_details.box', 'customer_lorry_invoice_details.bo', 'customer_lorry_invoice_details.half', 'customer_lorry_invoice_details.full', 'customer_lorry_invoice_details.total_amount',DB::raw('true as setActive'));
            
            $query      = CustomerLorryInvoiceDetail::leftjoin("lorry_invoices", "lorry_invoices.id", "=", "customer_lorry_invoice_details.invoice_id")
                                      ->leftjoin('ledgers as agents','agents.id', '=', 'lorry_invoices.agent_id')
                                      ->leftjoin('ledgers as drivers','drivers.id', '=', 'lorry_invoices.driver_id')
                                      ->leftjoin('ledgers as lorry_numbers','lorry_numbers.id', '=', 'lorry_invoices.lorry_id')
                                      ->leftjoin('ledgers as customers','customers.id', '=', 'customer_lorry_invoice_details.customer_id')
                                      ->orderBy('lorry_invoices.id', 'ASC');
        }
        if($request->report_type ==3)
        {
            $fields     = array('supplier_lorry_invoice_details.id', 'supplier_lorry_invoice_details.invoice_id', 'lorry_invoices.invoice_date', 'lorry_invoices.driver_id', 'drivers.name as driver_name',  'lorry_invoices.agent_id', 'agents.name as agent_name', 'lorry_invoices.lorry_id', 'lorry_numbers.name as lorry_no',  'suppliers.id as supplier_id', 'suppliers.name as supplier_name',  'supplier_lorry_invoice_details.lemon', 'supplier_lorry_invoice_details.thar', 'supplier_lorry_invoice_details.box', 'supplier_lorry_invoice_details.bo', 'supplier_lorry_invoice_details.half', 'supplier_lorry_invoice_details.full', 'supplier_lorry_invoice_details.total_amount',DB::raw('true as setActive'));
            
            $query      = SupplierLorryInvoiceDetail::leftjoin("lorry_invoices", "lorry_invoices.id", "=", "supplier_lorry_invoice_details.invoice_id")
                                      ->leftjoin('ledgers as agents','agents.id', '=', 'lorry_invoices.agent_id')
                                      ->leftjoin('ledgers as drivers','drivers.id', '=', 'lorry_invoices.driver_id')
                                      ->leftjoin('ledgers as lorry_numbers','lorry_numbers.id', '=', 'lorry_invoices.lorry_id')
                                      ->leftjoin('ledgers as suppliers','suppliers.id', '=', 'supplier_lorry_invoice_details.supplier_id')
                                      ->orderBy('lorry_invoices.id', 'ASC');
        }
        $query = $this->reportSearchCriteria($request, $query);

        //Here we take count of records for pagination in frontend html page  DB::raw('group_concat(farmer_bill_weight_details.weight) as farmer_weight'),
        $totalRows = collect($query->get($fields))->count();

        $totalValues = array();
        $totalValues['total_lemon'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->lemon ;

              return $value;
        }), 0, ".", "");

        $totalValues['total_thar'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->thar;

              return $value;
        }), 0, ".", "");

        $totalValues['total_box'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->box ;

              return $value;
        }), 0, ".", "");

        $totalValues['total_bo'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->bo;

              return $value;
        }), 0, ".", "");

        $totalValues['total_half'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->half;

              return $value;
        }), 0, ".", "");

        $totalValues['total_full'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->full ;

              return $value;
        }), 0, ".", "");

        $totalValues['total_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->total_amount;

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
        
    
        Excel::create('lorry_invoice', function($excel) use ($result,  $filter, $totalValue , $request){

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
                $sheet->setCellValueByColumnAndRow($col,$row,"Lorry Invoice Report");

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
                    $sheet->setCellValueByColumnAndRow($col,$row, $filter['search_string']);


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
                $sheet->setWidth('B', 8); 
                $sheet->setCellValueByColumnAndRow($col,$row,"S.No");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                }); 
                 $sheet->setWidth('C', 10);                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Inv No");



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
                $sheet->setCellValueByColumnAndRow($col,$row,"Lorry No");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });  
                $sheet->setWidth('F', 30);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"Agent Name");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });  
                $sheet->setWidth('G', 30);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"Driver Name");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('H', 16);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Tot.Cus.Amt");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('I', 16);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Tot.Supp.Amt");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('J', 15);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Cooly");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('K', 15);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Nett Total");

               
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                    
                 

                $sheet->row($row, function($cell){
                   $cell->setFontSize(12);
                   $cell->setFontWeight('bold'); 
                });
                
                 $sheet->cell('H'.$row.':K'.$row,function($cell){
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
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['invoice_id']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['invoice_date'])));
                     
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['lorry_no']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['agent_name']); 


                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['driver_name']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['customer_total_amount']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['supplier_total_amount']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['cooly']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['total_nett_amount']); 
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                     

                    $sheet->setColumnFormat(array(    
                         'H'.$row => '0.00',
                         'I'.$row => '0.00',
                         'J'.$row => '0.00',
                         'k'.$row => '0.00'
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
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['customer_total_amount']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['supplier_total_amount']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_cooly']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_nett_amount']);
               
                $sheet->setColumnFormat(array(    
                         'H'.$row => '0.00',
                         'I'.$row => '0.00',
                         'J'.$row => '0.00',
                         'k'.$row => '0.00'
                ));
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/lorry_invoice.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'lorry_invoice', $contents);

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
        
    
        Excel::create('lorry_invoice_detail', function($excel) use ($result,  $filter, $totalValue , $request){

            $excel->sheet('Records', function($sheet) use ($result, $filter, $totalValue, $request){
     
                $sheet->setWidth('A', 5);
                 
                $row = 1;
                $col = 0;
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });    
                if($request->report_type ==2)              
                   $sheet->setCellValueByColumnAndRow($col,$row,"Customer Invoice Detail Report");
                else             
                   $sheet->setCellValueByColumnAndRow($col,$row,"Supplier Invoice Detail Report");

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
               $sheet->cells('I'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('J'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('K'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('L'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('M'.$row, function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('N'.$row, function($cells){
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
                $sheet->setWidth('C', 15);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Date");
                
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });     
                $sheet->setWidth('D', 20);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Lorry No");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });  
                $sheet->setWidth('E', 25);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"Agent");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });
                $sheet->setWidth('F', 25);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Driver");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                }); 
                $sheet->setWidth('G', 25);  
                if($request->report_type==2)  
                  $sheet->setCellValueByColumnAndRow($col,$row,"Customer");
                else
                  $sheet->setCellValueByColumnAndRow($col,$row,"Supplier");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('H', 10);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Lemon");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('I', 10);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Thar");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('J', 10);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Box");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('K', 10);    
                $sheet->setCellValueByColumnAndRow($col,$row,"B.O.");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('L', 10);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Full");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('M', 10);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Half");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('N', 18);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Amount");

                
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                    
                 

                $sheet->row($row, function($cell){
                   $cell->setFontSize(12);
                   $cell->setFontWeight('bold'); 
                });
                
                $sheet->cell('H'.$row.':N'.$row,function($cell){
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
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['invoice_date'])));
                     
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['lorry_no']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['agent_name']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['driver_name']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });     
                    if($request->report_type ==2)              
                      $sheet->setCellValueByColumnAndRow($col,$row,$data['customer_name']);
                    else
                      $sheet->setCellValueByColumnAndRow($col,$row,$data['supplier_name']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['lemon']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['thar']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['box']); 
 
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['bo']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['full']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['half']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['total_amount']); 

                    $sheet->setColumnFormat(array(   
                        'N'.$row => '0.00', 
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

                $sheet->cells("B$row:N$row", function($cells){
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                });

                $col = $col + 6;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_lemon']);
               
                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_thar']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_box']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_bo']);
               
                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_full']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_half']);
               
   
                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_amount']);
                $sheet->setColumnFormat(array(    
                     'N'.$row => '0.00'
                    ));
                  
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/lorry_invoice_detail.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'lorry_invoice_detail', $contents);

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
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\LorryInvoiceReport";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\LorryInvoiceReport";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doReportSummary($request);
        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs['index'];
        $fpdf->rsTotal = $rs['totalValues'];

        $fpdf->filter = $request->filterParameters;

        $fpdf->rsTenantDetails = $rsTenantDetails;

        $fpdf->AliasNbPages();
        $fpdf->AddPage('L');
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/lorry_invoice", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }

    public function doReportDetailPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\LorryInvoiceDetailReport";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\LorryInvoiceDetailReport";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doReportDetail($request);
        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs['index'];
        $fpdf->rsTotal = $rs['totalValues'];

        $fpdf->report_type = $request->report_type;

        $rsGeneralSettings  = $this->generalSettingRepo->index(0);

        $fpdf->filter = $request->filterParameters;

        $fpdf->rsGeneralSettings = $rsGeneralSettings['index'];
        $fpdf->rsTenantDetails = $rsTenantDetails;

        $fpdf->AliasNbPages();
        $fpdf->AddPage('L');
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/lorry_invoice_detail", $contents);
        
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
   
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\LorryInvoice";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\LorryInvoice";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }
 
        $this->excludePagination = true;
       
        $rs        = $this->loadPreFormData($request['id']);
        $rsDetail  = $this->LoadLorryInvoiceDetails($request['id'],$request,1);

         
        $company                = Company::first();

        $rsTenantDetails    = TenantDetail::first();

        $fpdf->rs = $rs;
        $fpdf->rsDetail = $rsDetail;

        $fpdf->rsGeneralSettings = $rsGeneralSettings['index'];

        $fpdf->rsTenantDetails = $rsTenantDetails;
        
        $fpdf->rsCompanyDetails = $company;


        $fpdf->AliasNbPages();


        $fpdf->AddPage('P');

        $fpdf->SetMargins(5,0,5);//$fpdf->SetMargins(5,0,5);
        
        
        //$fpdf->AddFont('mtcorsva','','mtcorsva.php');
        $fpdf->SetAutoPageBreak(true,10);
        
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/lorry_invoice", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }      

    public function doPrintAllInvoiceLorryNo($request)
    { 
        $rsGeneralSettings  = $this->generalSettingRepo->index(0);        
   
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\AllLorryInvoice";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\AllLorryInvoice";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }
 
        $this->excludePagination = true;
 
        $rs        = $this->LoadAllLorryInvoice($request);
        $rsDetail  = $this->LoadLorryInvoiceDetails($request['id'],$request,2);
        
        $company                = Company::first();

        $rsTenantDetails    = TenantDetail::first();

        $fpdf->rs = $rs;
        $fpdf->rsDetail = $rsDetail;

        $fpdf->rsGeneralSettings = $rsGeneralSettings['index'];

        $fpdf->rsTenantDetails = $rsTenantDetails;
        
        $fpdf->rsCompanyDetails = $company;


        $fpdf->AliasNbPages();


        $fpdf->AddPage('P');

        $fpdf->SetMargins(5,0,5);//$fpdf->SetMargins(5,0,5);
        
        
        //$fpdf->AddFont('mtcorsva','','mtcorsva.php');
        $fpdf->SetAutoPageBreak(true,10);
        
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/all_lorry_invoice", $contents);
        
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