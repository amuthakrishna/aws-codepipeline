<?php

namespace App\Http\Controllers\CustomerBill;

use Illuminate\Http\Request;

use Validator;
use Response;

use App\Libraries\AppUtils;

use App\Http\Requests;
use App\Http\Controllers\Controller;

//Repositories
use App\Http\Controllers\CustomerBill\CustomerBillRepository;

use App\Http\Controllers\FarmerBill\FarmerBillRepository;

use App\Http\Controllers\Ledger\LedgerRepository;
use App\Http\Controllers\Item\ItemRepository;

use App\Http\Controllers\GeneralSetting\GeneralSettingRepository;

use App\Http\Controllers\DefaultList\DefaultListRepository;

class CustomerBillController extends Controller
{
    protected $repository;
    protected $ledgerRepo;
    protected $itemRepo;    
    protected $generalSettingRepo;
    protected $defaultListRepo;
    protected $farmerBillRepo;


    public function __construct(CustomerBillRepository $repository, FarmerBillRepository $farmerBillRepo, ItemRepository $itemRepo, LedgerRepository $ledgerRepo, GeneralSettingRepository $generalSettingRepo, DefaultListRepository $defaultListRepo)
    {
        $this->repository   = $repository;
        $this->itemRepo  = $itemRepo;
        $this->ledgerRepo  = $ledgerRepo;
        $this->generalSettingRepo   = $generalSettingRepo;
        $this->defaultListRepo  = $defaultListRepo;
        $this->farmerBillRepo  = $farmerBillRepo;
                
    }

    public function index(Request $request)
    {
        $data =  $this->repository->index($request);
        $parameters = $this->generalSettingRepo->index(0); 
        $items = $this->itemRepo->dropDownList(0);
        $vilasam_lists  = $this->farmerBillRepo->vilasamDropDownList(0);

        return Response::json(array('index'     => $data['index'], 
                                    'totalRows' => $data['totalRows'],
                                    'items' => $items,
                                    'parameters' => $parameters['index'],
                                    'vilasam_lists' => $vilasam_lists,
                                    ));
    }

    public function loadPreFormData(Request $request)
    {
        $id = isset($request->id) ? $request->id : 0;

        $data = $this->repository->loadPreFormData($id);

        $customer_detail_list = $this->repository->LoadCustomerDetails($id);

        $find_id = 0;    
        if($data['ledger_id']){
            $find_id = $data['ledger_id'];
        }

        $customers = $this->ledgerRepo->farmerDropDownList(3);

        $agents = $this->ledgerRepo->farmerDropDownList(10);

        $expenses = $this->ledgerRepo->farmerDropDownList(4);

        $find_id = 0;    
        if($data['item_id']){
            $find_id = $data['item_id'];
        }
        $items = $this->itemRepo->dropDownList($find_id);

        $delete_parameters = $this->generalSettingRepo->index(0);        

        $expense_detail_list = $this->repository->LoadExpenseDetailList($id);

        $find_id = 0;    
        if($data['id']){
            $find_id = $data['id'];
        }
        if($find_id ==0)
        {
           $cover_notes = $this->defaultListRepo->doLoadCoverNoteList();
        }
        else
        {
            $cover_notes = $this->repository->LoadCoverNotesDetailList($find_id);
        }

        $vilasam_lists  = $this->farmerBillRepo->vilasamDropDownList(0);

        return Response::json(array(
                                'data' => $data,
                                'customers' => $customers,
                                'agents' => $agents,
                                'expenses' => $expenses,
                                'items' => $items,
                                'customer_detail_list' => $customer_detail_list,
                                'delete_parameters' => $delete_parameters['index'],
                                'expense_detail_list' => $expense_detail_list,   
                                'cover_notes'=>$cover_notes,
                                'vilasam_lists' => $vilasam_lists,
                                )); 
    }

    public function dropDownList($id){
        return $this->repository->dropDownList($id);
    }

    public function LoadCustomerCoverNoteDetails(Request $request){
        return $this->repository->LoadCustomerCoverNoteDetails($request);
    }

    private function validation($data)
    {
       // create the validation rules ------------------------
        $rules = array(
            'id'                => 'required',
        );

      $messages = [];

        // do the validation ----------------------------------
        // validate against the inputs from our form
        return $validator = Validator::make($data, $rules, $messages);
    }

    public function store(Request $request)
    {
        $validator = $this->validation($request->input());
        if ($validator->fails()) {
            return response()->json(['message' => $validator->messages()], 400);            
        }

        $data = $this->repository->store($request);

        return $data;
    }

    public function destroy(Request $request)
    {
        $validator = AppUtils::validationOthers($request->input());
        if ($validator->fails()) {
            return response()->json(['message' => $validator->messages()], 400);            
        }
        
        return $this->repository->destroy($request);        
    }

    public function doListByCustomerFromItem(Request $request)
    {
        return $this->repository->doListByCustomerFromItem($request);        
    }

    public function doConsolidatedCustomer(Request $request)
    {
        return $this->repository->doConsolidatedCustomer($request);
    }

    public function doReportConsolidatedCustomerPrint(Request $request)
    {
        return $this->repository->doReportConsolidatedCustomerPrint($request);
    }

    public function doReportConsolidatedCustomerExcel(Request $request)
    {
        return $this->repository->doReportConsolidatedCustomerExcel($request);
    }


    public function doReportSummary(Request $request)
    {
        return $this->repository->doReportSummary($request);
    }

    public function doReportDetail(Request $request)
    {
        return $this->repository->doReportDetail($request);
    } 

    public function doReportSummaryPrint(Request $request)
    {
        return $this->repository->doReportSummaryPrint($request);
    }

    public function doReportSummaryExcel(Request $request)
    {
        return $this->repository->doReportSummaryExcel($request);
    }
    
    
    public function doReportDetailPrint(Request $request)
    {
        return $this->repository->doReportDetailPrint($request);
    }

    public function doReportDetailExcel(Request $request)
    {
        return $this->repository->doReportDetailExcel($request);
    }

    public function doPrint(Request $request)
    {     
        if($request['print_type'] == 1)
        {
            return $this->repository->doPrint($request);
        }
        else if($request['print_type'] == "bulk_print")
        { 
            return $this->repository->doBulkPrint($request);
        }
        else
        {

            if($request['print_type'] ==2)
              return $this->repository->doCoverNotePrint($request,1);
            else
              return $this->repository->doCoverNotePrint($request,0);

            //return $this->repository->doBulkPrint($request);
        }
    }

    public function doExcel(Request $request)
    {
        return $this->repository->doExcel($request);
    }

    public function doDropDownByCustomerList(Request $request)
    {   
       return $this->repository->doDropDownByCustomerList($request);               
    }

    public function doGetVilasamSalesList(Request $request)
    {   
       return $this->repository->doGetVilasamSalesList($request);               
    }

    public function doReportExpenseDetail(Request $request)
    {   
       return $this->repository->doReportExpenseDetail($request);               
    }

    public function doReportExpenseDetailPrint(Request $request)
    {   
       return $this->repository->doReportExpenseDetailPrint($request);               
    }

    public function doReportExpenseDetailExcel(Request $request)
    {   
       return $this->repository->doReportExpenseDetailExcel($request);               
    }

    public function doReportVilasamSalesRateWise(Request $request)
    {   
       return $this->repository->doReportVilasamSalesRateWise($request);               
    }

    public function doReportVilasamSalesRateWisePrint(Request $request)
    {   
       return $this->repository->doReportVilasamSalesRateWisePrint($request);               
    }

    public function doReportVilasamSalesRateWiseExcel(Request $request)
    {   
       return $this->repository->doReportVilasamSalesRateWiseExcel($request);               
    }



}