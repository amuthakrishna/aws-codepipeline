<?php

namespace App\Http\Controllers\ConsignmentInvoice;

use Illuminate\Http\Request;

use Validator;
use Response;

use App\Libraries\AppUtils;

use App\Http\Requests;
use App\Http\Controllers\Controller;

//Repositories
use App\Http\Controllers\ConsignmentInvoice\ConsignmentInvoiceRepository;
use App\Http\Controllers\Ledger\LedgerRepository;
use App\Http\Controllers\Item\ItemRepository;
use App\Http\Controllers\FarmerBill\FarmerBillRepository;

use App\Http\Controllers\GeneralSetting\GeneralSettingRepository;

use App\Http\Controllers\DefaultList\DefaultListRepository;

class ConsignmentInvoiceController extends Controller
{
    protected $repository;
    protected $ledgerRepo;
    protected $itemRepo;    
    protected $farmerBillRepo;    
    protected $generalSettingRepo;
    protected $defaultListRepo;


    public function __construct(ConsignmentInvoiceRepository $repository, FarmerBillRepository $farmerBillRepo, ItemRepository $itemRepo, LedgerRepository $ledgerRepo, GeneralSettingRepository $generalSettingRepo, DefaultListRepository $defaultListRepo)
    {
        $this->repository   = $repository;
        $this->farmerBillRepo   = $farmerBillRepo;
        $this->itemRepo  = $itemRepo;
        $this->ledgerRepo  = $ledgerRepo;
        $this->generalSettingRepo   = $generalSettingRepo;
        $this->defaultListRepo  = $defaultListRepo;
                
    }

    public function index(Request $request)
    {
        $data =  $this->repository->index($request);
        $parameters = $this->generalSettingRepo->index(0); 
        $items = $this->itemRepo->dropDownList(0);
        return Response::json(array('index'     => $data['index'], 
                                    'totalRows' => $data['totalRows'],
                                    'items' => $items,
                                    'parameters' => $parameters['index']
                                    ));
    }

    public function loadPreFormData(Request $request)
    {
        $id = isset($request->id) ? $request->id : 0;

        $data = $this->repository->loadPreFormData($id);

        $consignment_invoice_detail_list = $this->repository->LoadConsignmentInvoiceDetails($id);

        $consignment_invoices = $this->farmerBillRepo->LoadConsignmentInvoices($id);

        $expenses = $this->ledgerRepo->farmerDropDownList(4);

        $find_id = 0;    
        if($data['ledger_id']){
            $find_id = $data['ledger_id'];
        }

        $find_id = 0;    
        if($data['item_id']){
            $find_id = $data['item_id'];
        }
        $items = $this->itemRepo->dropDownList($find_id);
 

        $expense_detail_list = $this->repository->LoadExpenseDetailList($id);

        $vilasam_lists  = $this->farmerBillRepo->vilasamDropDownList(0);

        return Response::json(array(
                                'data' => $data,
                                'items' => $items,
                                'consignment_invoice_detail_list' => $consignment_invoice_detail_list,
                                'expense_detail_list' => $expense_detail_list, 
                                'consignment_invoices' => $consignment_invoices, 
                                'expenses'  =>$expenses,
                                'vilasam_lists' => $vilasam_lists,
                                )); 
    }

    public function dropDownList($id){
        return $this->repository->dropDownList($id);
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
        if($request['print_type'] == "print")
        {
            return $this->repository->doPrint($request);
        }
        else
        {
            return $this->repository->doBulkPrint($request);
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


}