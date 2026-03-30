<?php

namespace App\Http\Controllers\FarmerBill;

use Illuminate\Http\Request;

use Validator;
use Response;

use App\Libraries\AppUtils;

use App\Http\Requests;
use App\Http\Controllers\Controller;

//Repositories
use App\Http\Controllers\FarmerBill\FarmerBillRepository;
use App\Http\Controllers\BillGroup\BillGroupRepository;
use App\Http\Controllers\Ledger\LedgerRepository;
use App\Http\Controllers\Item\ItemRepository;

use App\Http\Controllers\GeneralSetting\GeneralSettingRepository;

use App\Http\Controllers\DefaultList\DefaultListRepository;

class FarmerBillController extends Controller
{
    protected $repository;
    protected $ledgerRepo;
    protected $billGroupRepo;
    protected $itemRepo;    
    protected $generalSettingRepo;
    protected $defaultListRepo;


    public function __construct(FarmerBillRepository $repository, BillGroupRepository $billGroupRepo, ItemRepository $itemRepo, LedgerRepository $ledgerRepo, GeneralSettingRepository $generalSettingRepo, DefaultListRepository $defaultListRepo)
    {
        $this->repository   = $repository;
        $this->billGroupRepo  = $billGroupRepo;
        $this->itemRepo  = $itemRepo;
        $this->ledgerRepo  = $ledgerRepo;
        $this->generalSettingRepo   = $generalSettingRepo;
        $this->defaultListRepo  = $defaultListRepo;
                
    }

    public function index(Request $request)
    {
        $data =  $this->repository->index($request);
        
        $cash_credit_types = $this->defaultListRepo->cashCreditTypeDropDownList(); 
        
        $bill_groups = $this->billGroupRepo->dropDownList(0);

        $items = $this->itemRepo->dropDownList(0);

         $vilasam_lists  = $this->repository->vilasamDropDownList(0);


        return Response::json(array('index'     => $data['index'], 
                                    'bill_groups' => $bill_groups,
                                    'cash_credit_types' => $cash_credit_types,
                                    'items' => $items,
                                    'totalRows' => $data['totalRows'],
                                    'vilasam_lists' => $vilasam_lists,
                                    ));
    }

    public function loadPreFormData(Request $request)
    {
        $id = isset($request->id) ? $request->id : 0;

        $data = $this->repository->loadPreFormData($id);

        $cash_credit_types = $this->defaultListRepo->cashCreditTypeDropDownList(); 

        $find_id = 0;    
        if($data['bill_group_id']){
            $find_id = $data['bill_group_id'];
        }
        $bill_groups = $this->billGroupRepo->dropDownList($find_id);

        $find_id = 0;    
        if($data['ledger_id']){
            $find_id = $data['ledger_id'];
        }

        $ledgers = $this->ledgerRepo->dropDownList($data["farmer_ledger_id"],5);

        $customers = $this->ledgerRepo->farmerDropDownList(3);

        $expenses = $this->ledgerRepo->farmerDropDownList(4);

        $cash_ac_ledgers = $this->ledgerRepo->farmerDropDownList(2);

        $farmer_detail_list = $this->repository->LoadFarmerDetails($id);

        $farmer_weight_list = $this->repository->LoadWeightLists($id);

        $user_edit_details = $this->defaultListRepo->userEditDropDownList();

        $units = $this->defaultListRepo->unitValueTypeDownList();

        $find_id = 0;    
        if($data['item_id']){
            $find_id = $data['item_id'];
        }
        $items = $this->itemRepo->dropDownList($find_id);

        $parameters = $this->generalSettingRepo->index(0); 

        $expense_detail_list = $this->repository->LoadExpenseDetailList($id);

        $vilasam_lists  = $this->repository->vilasamDropDownList(0);
        
        return Response::json(array(
                                'data' => $data,
                                'bill_groups' => $bill_groups,
                                'ledgers' => $ledgers,
                                'expenses' => $expenses,
                                'cash_credit_types' => $cash_credit_types,
                                'farmer_detail_list' => $farmer_detail_list,
                                'farmer_weight_list' => $farmer_weight_list,
                                'customers' => $customers,
                                'items' => $items,
                                'cash_ac_ledgers' => $cash_ac_ledgers,
                                'user_edit_details' => $user_edit_details,
                                'units' => $units,
                                'vilasam_lists' => $vilasam_lists,
                                'parameters' => $parameters['index'],
                                'expense_detail_list' => $expense_detail_list,   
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

    public function doListByCustomer(Request $request)
    {
        return $this->repository->doListByCustomer($request);        
    }

    public function doDropDownByCustomer(Request $request)
    {   
       return $this->repository->doDropDownByCustomer($request);               
    }

    public function doReportSummary(Request $request)
    {
        return $this->repository->doReportSummary($request);

    }

    public function doReportDetail(Request $request)
    {
        return $this->repository->doReportDetail($request);
    } 

     public function doReportSummaryExcel(Request $request)
    {
        return $this->repository->doReportSummaryExcel($request);

    }

    public function doReportDetailExcel(Request $request)
    {
        return $this->repository->doReportDetailExcel($request);
    } 

    public function doReportSummaryPrint(Request $request)
    {
        return $this->repository->doReportSummaryPrint($request);
    }
    
    public function doReportDetailPrint(Request $request)
    {
        return $this->repository->doReportDetailPrint($request);
    }

    public function doReportFarmerBillFreight(Request $request)
    {
        return $this->repository->doReportFarmerBillFreight($request);
    }
    
    public function doReportFarmerBillFreightPrint(Request $request)
    {
        return $this->repository->doReportFarmerBillFreightPrint($request);
    }

    public function doReportFarmerBillFreightExcel(Request $request)
    {
        return $this->repository->doReportFarmerBillFreightExcel($request);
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

    public function doGetConsignmentInvoiceDetails(Request $request)
    {   
       return $this->repository->doGetConsignmentInvoiceDetails($request);               
    }


    public function doGetConsignmentInvoiceExpenseDetails(Request $request)
    {   
       return $this->repository->doGetConsignmentInvoiceExpenseDetails($request);               
    }

    public function doGetVilasam(Request $request)
    {   
       return $this->repository->doGetVilasam($request);               
    }

    public function doDuplicateCheckVilasam(Request $request)
    {   
       return $this->repository->doDuplicateCheckVilasam($request);               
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

    public function doReportLotStock(Request $request)
    {   
       return $this->repository->doReportLotStock($request);               
    }

    public function doReportLotStockPrint(Request $request)
    {   
       return $this->repository->doReportLotStockPrint($request);               
    }

    public function doReportLotStockExcel(Request $request)
    {   
       return $this->repository->doReportLotStockExcel($request);               
    }

    public function doReportVilasamEnquiry(Request $request)
    {   
       return $this->repository->doReportVilasamEnquiry($request);               
    }

    public function doReportVilasamEnquiryPrint(Request $request)
    {   
       return $this->repository->doReportVilasamEnquiryPrint($request);               
    }

    public function doReportVilasamEnquiryExcel(Request $request)
    {   
       return $this->repository->doReportVilasamEnquiryExcel($request);               
    }

    public function doConsolidatedConsignmentReport(Request $request)
    {   
       return $this->repository->doConsolidatedConsignmentReportExcel($request);               
    }


}