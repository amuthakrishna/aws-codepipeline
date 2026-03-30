<?php

namespace App\Http\Controllers\LorryInvoice;

use Illuminate\Http\Request;

use Validator;
use Response;

use App\Libraries\AppUtils;

use App\Http\Requests;
use App\Http\Controllers\Controller;

//Repositories
use App\Http\Controllers\LorryInvoice\LorryInvoiceRepository;
use App\Http\Controllers\Ledger\LedgerRepository;
use App\Http\Controllers\Item\ItemRepository;
use App\Http\Controllers\CustomerBill\CustomerBillRepository;

use App\Http\Controllers\GeneralSetting\GeneralSettingRepository;

use App\Http\Controllers\DefaultList\DefaultListRepository;

class LorryInvoiceController extends Controller
{
    protected $repository;
    protected $ledgerRepo;
    protected $itemRepo;    
    protected $customerBiiRepo;    
    protected $generalSettingRepo;
    protected $defaultListRepo;


    public function __construct(LorryInvoiceRepository $repository, CustomerBillRepository $customerBiiRepo, ItemRepository $itemRepo, LedgerRepository $ledgerRepo, GeneralSettingRepository $generalSettingRepo, CustomerBillRepository $defaultListRepo)
    {
        $this->repository   = $repository;
        $this->customerBiiRepo   = $customerBiiRepo;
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

        $supplier_lorry_invoice_details = $this->repository->LoadSupplierLorryInvoiceDetails($id);

        $customer_lorry_invoice_details = $this->repository->LoadCustomerLorryInvoiceDetails($id);

        $agents =[];

        $lorryNumbers =[];

        $drivers = [];

        $suppliers = [];
       
        if($id >0)
        {
            $agents = $this->ledgerRepo->farmerDropDownList(10);

            $lorryNumbers = $this->ledgerRepo->farmerDropDownList(11);

            $drivers = $this->ledgerRepo->farmerDropDownList(12);

            $suppliers = $this->ledgerRepo->farmerDropDownList(5);
        }

        //$customer_cover_notes = $this->customerBiiRepo->LoadCustomerCoverNoteDetails($request);

        return Response::json(array(
                                'data' => $data,
                                'supplier_lorry_invoice_details' => $supplier_lorry_invoice_details,
                                'customer_lorry_invoice_details' => $customer_lorry_invoice_details,
                                'agents' => $agents,
                                'lorryNumbers' => $lorryNumbers,
                                'drivers' => $drivers, 
                                'suppliers'=>$suppliers,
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
        if($request['print_type'] == 1)
        {
            return $this->repository->doPrint($request);
        }
        else
        {
            return $this->repository->doPrintAllInvoiceLorryNo($request);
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