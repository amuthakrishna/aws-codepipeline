<?php

namespace App\Http\Controllers\FarmerFreight;

use DB;
use Response;
use App;
use Session;
use Exception;
use Config;
use Log;
use App\Libraries\AppUtils;
use App\Libraries\AppStorage;

//Models
use App\Models\FarmerFreight;
use App\Models\TenantDetail;
use App\Models\Ledger;

use App\Http\Controllers\DefaultList\DefaultListRepository;

use App\Http\Controllers\GeneralSetting\GeneralSettingRepository;


class FarmerFreightRepository
{

    protected $defaultListRepo;
    private $transaction_type;
    private $our_reference_transaction_type;

    protected $generalSettingRepo;

    public function __construct(DefaultListRepository $defaultListRepo, GeneralSettingRepository $generalSettingRepo)
    {
        $this->defaultListRepo      = $defaultListRepo;

        $this->generalSettingRepo      = $generalSettingRepo;

        $this->transaction_type = "FARMER FREIGHT";
        
        $this->our_reference_transaction_type = "FARMER FREIGHT";
    }

    public function index($request)
    {
        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $fields     = array('farmer_freights.id', 'farmer_freights.id as transaction_id', 'farmer_freights.transaction_date', 'farmer_freights.farmer_ledger_id', 'farmer_ledgers.name as farmer_name', 'farmer_freights.freight','farmer_freights.status', DB::raw('true as setActive'));
        
        $query      = FarmerFreight::leftjoin('ledgers as farmer_ledgers','farmer_ledgers.id', '=', 'farmer_freights.farmer_ledger_id')
                            ->orderBy('farmer_freights.id', 'DESC')
                            ->orderBy('farmer_freights.transaction_date', 'DESC');

        //$query = $this->reportSearchCriteria($request, $query);
        
        $query = AppUtils::searchIndex($request, $query);


        //dd($query->toSql());
        //Here we take count of records for pagination in frontend html page
        $totalRows = $query->get($fields)->count();

        //Here we take record per page for html page
        $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);

        $result     = $query->get($fields);

        return array('index'         => $result,
                     'totalRows'     => $totalRows,
                  );       
    }

    public function loadPreFormData($id)
    {
        $fields     = array('farmer_freights.id', 'farmer_freights.id as transaction_id', 'farmer_freights.transaction_date', 'farmer_freights.farmer_ledger_id', 'farmer_ledgers.name as farmer_name', 'farmer_freights.freight', 'farmer_freights.status', DB::raw('true as setActive'));
        
        $query      = FarmerFreight::leftjoin('ledgers as farmer_ledgers','farmer_ledgers.id', '=', 'farmer_freights.farmer_ledger_id')
                            ->where('farmer_freights.id', $id); 

        $result     = $query->first($fields);

        return $result;
    }

    // public function doFindFarmer($request)
    // {
    //     $farmer_name = $request->farmer_name;

    //     $fields     = array('ledgers.id', 'ledgers.name', 'ledgers.place', 'ledgers.is_default');
        
    //     $query      = Ledger::where('ledgers.account_type_id', 5)
    //                         ->where('ledgers.is_archive', '=', 0); 
    //                 if($farmer_name != null)
    //                 {
    //                     $query->where('ledgers.name', 'like', $farmer_name.'%');
    //                 }

    //     $result     = $query->get($fields);
        
    //     return $result;
    // }

    // public function doFindCustomer($request)
    // {
    //     $customer_name = $request->customer_name;

    //     $fields     = array('ledgers.id', 'ledgers.name', 'ledgers.place', 'ledgers.is_default');
        
    //     $query      = Ledger::where('ledgers.account_type_id', 5)
    //                         ->where('ledgers.is_archive', '=', 0); 
    //                 if($customer_name != null)
    //                 {
    //                     $query->where('ledgers.name', 'like', $customer_name.'%');
    //                 }

    //     $result     = $query->get($fields);
        
    //     return $result;
    // }

  /*  public function LoadSaleDetails($id)
    {
        $fields     = array('sale_details.id', 'sale_details.sale_id', 'sale_details.weight', DB::raw('true as setActive'));

        $data       = SaleDetail::where('sale_details.sale_id', '=', $id)
                                    ->get($fields);

        $totalRows = $data->count();

        //dd($totalRows);
        return $data;
    }

    public function doListByFarmer($request)
    {
        $fields     = array('sales.id', 'sales.id as sale_id', 'sales.transaction_date', 'sales.farmer_ledger_id', 'sales.unit', 'sales.unit_id', 'sales.customer_ledger_id', 'customer_ledgers.name as customer_name', 'sales.bill_group_id', 'bill_groups.name as bill_group_name', 'sales.item_id', 'items.name as item_name', 'sales.no', 'sales.qty', 'sales.rate', 'sales.total', 'farmer_ledgers.place', DB::raw('sales.qty as act_qty'));
        $query      = Sale::leftjoin('ledgers as customer_ledgers', 'customer_ledgers.id' , '=', 'sales.customer_ledger_id')
                            ->leftjoin('ledgers as farmer_ledgers', 'farmer_ledgers.id' , '=', 'sales.farmer_ledger_id')
                            ->leftjoin('bill_groups','bill_groups.id', '=', 'sales.bill_group_id')
                            ->leftjoin('items','items.id', '=', 'sales.item_id')
                            ->where('sales.farmer_ledger_id', '=', $request['farmer_ledger']['id'])
                            ->where('sales.transaction_date', '=', $request['farmer_date'])
                            ->where('sales.status', '=', 0)
                            ->orderBy('sales.bill_group_id', 'ASC');
        
        $result     = $query->get($fields);

        foreach ($result as $key => $value) {
            $result[$key]['sales_details'] = $this->LoadSaleDetails($value['id']);
        }

        //return $result; 

        return array('farmers'         => $result,
                    );   
    } */

    public function store($request){

        
        $id = isset($request->id) ? $request->id : 0;

        $maxID = FarmerFreight::max('id');       
        if($id > 0)
        {
            $maxID = FarmerFreight::where('id', '<', $id)->max('id');
        }

        $rsDetails = FarmerFreight::find($maxID);
        
        if($rsDetails!=null)
        {
            if($rsDetails->transaction_date >= $request->transaction_date)
            {
                return response()->json(['message' => 'date_lessthan'], 400);     
            }
            // else if($id > 0 && $rsDetails->transaction_date >= $request->transaction_date)
            // {
            //     return response()->json(['message' => 'Record1'], 400);     
            // }   
        }    

        DB::beginTransaction();
        try 
        {

            if ($id > 0 ) 
            {
                $rs = FarmerFreight::find($id);
                $rs->updated_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
            } 
            else 
            {               
                $rs = new FarmerFreight;
                $rs->created_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
            }

            $rs->transaction_date    = $request->transaction_date;  
            $rs->farmer_ledger_id    = $request->farmer_ledger['id'];
            $rs->freight             = $request->freight;

            $rs->save();

           /* if ($id > 0 )   
            {
                SaleDetail::where('sale_id', '=', $rs->id)->delete();
            }

            if($request['sales_details'] != null)
            {
                     foreach ($request['sales_details'] as $item)
                    {
                        if(isset($item['id']))
                        {
                            $rsDet = SaleDetail::find($item['id']);
                        } else {
                            $rsDet = new SaleDetail;
                        }

                        if(!$rsDet)
                        {
                            $rsDet = new SaleDetail;
                        }

                        $rsDet->sale_id = $rs->id;

                     
                        $rsDet->weight = $item['weight'];

                        $rsDet->save();

                    }
            } */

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
                // if($this->checkReferredTable()){
                //     //This will check id is exist to other table.
                // }
                
                //$this->defaultListRepo->voucherDelete($this->our_reference_transaction_type, $id);
               // SaleDetail::where('sale_id', '=', $id)->delete();

               $rs = FarmerFreight::find($id);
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

    /*private function reportSearchCriteria($request, $query)
    {
        $filter = $request->filterParameters;


        if(isset($filter['sale_no_from']) && isset($filter['sale_no_to']))
        {
            $query->whereBetween('sales.id', array($filter['sale_no_from'], $filter['sale_no_to']));
        }else if(isset($filter['sale_no_from']) || isset($filter['sale_no_to']))
        {
            $assigned_value = (isset($filter['sale_no_from']) ? $filter['sale_no_from'] : '').(isset($filter['sale_no_to']) ? $filter['sale_no_to'] : '');
            $query->whereBetween('sales.id', array($assigned_value, $assigned_value));
        } 

        if(isset($filter['sale_date_from']) && isset($filter['sale_date_to']))
        {
            $query->whereBetween('sales.transaction_date', array($filter['sale_date_from'], $filter['sale_date_to']));
        }else if(isset($filter['sale_date_from']) || isset($filter['sale_date_to']))
        {
            $assigned_value = (isset($filter['sale_date_from']) ? $filter['sale_date_from'] : '').(isset($filter['sale_date_to']) ? $filter['sale_date_to'] : '');
            $query->whereBetween('sales.transaction_date', array($assigned_value, $assigned_value));
        }

        if(isset($filter['farmer_ledger']['id']))
        {

            $query->where('sales.farmer_ledger_id', $filter['farmer_ledger']['id']);
        }

        if(isset($filter['customer_ledger']['id']))
        {

            $query->where('sales.customer_ledger_id', $filter['customer_ledger']['id']);
        }

        if(isset($filter['item']['id']))
        {

            $query->where('sales.item_id', $filter['item']['id']);
        }

        if(isset($filter['bill_group']['id']))
        {

            $query->where('sales.bill_group_id', $filter['bill_group']['id']);
        }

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


        return $query;
    }   */

   /* public function doReportSummary($request)
    {
        $filter = $request->filterParameters;

        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $fields     = array('sales.id', 'sales.id as transaction_id', 'sales.transaction_date', 'sales.farmer_ledger_id', 'sales.customer_ledger_id', 'farmer_ledgers.name as farmer_name', 'customer_ledgers.name as customer_name', 'sales.bill_group_id', 'sales.item_id', 'items.name as item_name', 'sales.no', 'sales.qty', 'sales.rate', 'sales.total', 'sales.status', DB::raw('group_concat(sale_details.weight) as sale_weight'), DB::raw('true as setActive'));
        
        $query      = Sale::leftjoin('bill_groups','bill_groups.id', '=', 'sales.bill_group_id')
                            ->leftjoin('sale_details', 'sale_details.sale_id', '=', 'sales.id')
                            ->leftjoin('items','items.id', '=', 'sales.item_id')
                            ->leftjoin('ledgers as farmer_ledgers','farmer_ledgers.id', '=', 'sales.farmer_ledger_id')
                            ->leftjoin('ledgers as customer_ledgers', 'customer_ledgers.id' , '=', 'sales.customer_ledger_id')
                            ->groupBy('sales.id')
                            //->orderBy('sales.id', 'ASC')
                            ->orderBy('sales.transaction_date', 'ASC')
                            ->orderBy('sales.farmer_ledger_id', 'ASC')
                            ->orderBy('sales.item_id', 'ASC')
                            ->orderBy('sales.customer_ledger_id', 'ASC');

        $fields_farmer     = array('sales.transaction_date', 'sales.farmer_ledger_id', 'farmer_ledgers.name as farmer_name', 'sales.item_id', 'items.name as item_name', 'sales.customer_ledger_id', 'customer_ledgers.name as customer_name',  DB::raw('sum(sales.no) as no'), DB::raw('sum(sales.qty) as qty'), DB::raw('sum(sales.total) as total'), DB::raw('true as setActive'));
        
        $query_farmer      = Sale::leftjoin('ledgers as farmer_ledgers','farmer_ledgers.id', '=', 'sales.farmer_ledger_id')
                                ->leftjoin('ledgers as customer_ledgers', 'customer_ledgers.id' , '=', 'sales.customer_ledger_id')
                                ->leftjoin('items','items.id', '=', 'sales.item_id')
                                ->groupBy('sales.transaction_date')
                                ->groupBy('sales.farmer_ledger_id')
                                ->groupBy('sales.item_id')
                                ->groupBy('sales.customer_ledger_id')
                                ->orderBy('sales.transaction_date', 'ASC')
                                ->orderBy('sales.farmer_ledger_id', 'ASC')
                                ->orderBy('sales.item_id', 'ASC')
                                ->orderBy('sales.customer_ledger_id', 'ASC');
       
         
        $query = $this->reportSearchCriteria($request, $query);

        $query_farmer = $this->reportSearchCriteria($request, $query_farmer);

        //Here we take count of records for pagination in frontend html page
        $totalRows = collect($query->get($fields))->count();

        $totalRows_print = collect($query_farmer->get($fields_farmer))->count();

        $totalValues = array();

        $totalValues['total_qty'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->qty;

              return $value;
        }), 2, ".", "");

        $totalValues['sales_total'] = number_format(collect($query->get($fields))->sum(function ($item) {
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
        
        $result_farmer_wise     = $query_farmer->get($fields_farmer);


        return array(   
            'index'         => $result,
            'totalRows'     => $totalRows,
            'totalValues'   => $totalValues,
            'farmer_index'  => $result_farmer_wise,
        );       

    }

    public function doReportSummaryPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\SaleSummary";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\SaleSummary";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doReportSummary($request);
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
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/sale_summary", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }  

    public function doReportPrintFarmerWise($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\FarmerWisePrint";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\FarmerWisePrint";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doReportSummary($request);
        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs['farmer_index'];

        $rsGeneralSettings  = $this->generalSettingRepo->index(0);

        $fpdf->filter = $request->filterParameters;

        $fpdf->rsGeneralSettings = $rsGeneralSettings['index'];
        
        $fpdf->rsTenantDetails = $rsTenantDetails;

        $fpdf->AliasNbPages();
        $fpdf->AddPage();
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/farmer_wise_print", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }  

    public function doReportWeighmentIssue($request)
    {
        $filter = $request->filterParameters;

        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $fields     = array('sales.id', 'sales.transaction_date', 'sales.farmer_ledger_id', 'farmer_ledgers.name as farmer_name', 'sales.item_id', 'items.name as item_name', DB::raw('true as setActive'),DB::raw('ifnull(sum(sales.no),0) as no, ifnull(sum(farmer_bill_details.no),0) as customer_no, ifnull(sum(sales.qty),0) as qty, ifnull(sum(farmer_bill_details.act_qty),0) as act_qty, group_concat(sales.customer_ledger_id) as customer_ledger_id, group_concat(DISTINCT (customer_ledgers.name)) as customer_name, IFNULL(group_concat(DISTINCT(farmer_bill_details.rate)), group_concat(DISTINCT(sales.rate))) as rate'), DB::raw('(ifnull(sum(sales.no),0) - ifnull(sum(farmer_bill_details.no),0)) as difference_bags'), DB::raw('(ifnull(sum(sales.qty),0) - ifnull(sum(farmer_bill_details.act_qty),0)) as difference_qty'));
        
        $query      = Sale::leftjoin('items','items.id', '=', 'sales.item_id')
                            ->leftjoin('ledgers as farmer_ledgers','farmer_ledgers.id', '=', 'sales.farmer_ledger_id')
                            ->leftjoin('farmer_bill_details','farmer_bill_details.sale_id', '=', 'sales.id')
                            ->leftjoin('ledgers as customer_ledgers', 'customer_ledgers.id' , '=', 'sales.customer_ledger_id')
                            ->leftjoin('customer_bill_details','customer_bill_details.farmer_id', '=', 'farmer_bill_details.id')
                            ->groupBy('sales.farmer_ledger_id')
                            ->groupBy('sales.item_id')
                            ->orderBy('sales.id', 'ASC');

        $query = $this->reportSearchCriteria($request, $query);

        $totalRows = collect($query->get($fields))->count();

        $totalValues = array();
        $totalValues['total_rec_bags'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->no;

              return $value;
        }), 0, ".", "");

        $totalValues['total_rec_qty'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->qty;

              return $value;
        }), 2, ".", "");

        $totalValues['total_no_bags'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->customer_no;

              return $value;
        }), 0, ".", "");


        $totalValues['total_issue_qty'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->act_qty;

              return $value;
        }), 2, ".", "");
        

        $totalValues['total_difference_bags'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->difference_bags;

              return $value;
        }), 0, ".", "");

        $totalValues['total_difference_qty'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->difference_qty;

              return $value;
        }), 2, ".", "");

        if(isset($this->excludePagination) == false)
        {
            $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);
        }
        
        $result     = $query->get($fields);

        /*dd($result);*/

     //  return array(   
     //       'index'         => $result,
     //       'totalRows'     => $totalRows,
     //       'totalValues'     => $totalValues,
    //    ); 
  //  }

   /* public function doReportWeighmentIssuePrint($request)
    {

        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\WeighmentIssue";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\WeighmentIssue";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doReportWeighmentIssue($request);

        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs['index'];

        //$rsGeneralSettings  = $this->generalSettingRepo->index(0);

        $fpdf->filter = $request->filterParameters;

        //$fpdf->rsGeneralSettings = $rsGeneralSettings['index'];
        $fpdf->rsTenantDetails = $rsTenantDetails;

        $fpdf->AliasNbPages();
        $fpdf->AddPage('L');
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/weighment_issue", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    } */
} 