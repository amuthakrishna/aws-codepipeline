<?php

namespace App\Http\Controllers\Sale;

use Illuminate\Http\Request;

use Validator;
use Response;

use App\Libraries\AppUtils;

use App\Http\Requests;
use App\Http\Controllers\Controller;

//Repositories
use App\Http\Controllers\Sale\SaleRepository;
use App\Http\Controllers\BillGroup\BillGroupRepository;
use App\Http\Controllers\Item\ItemRepository;
use App\Http\Controllers\Ledger\LedgerRepository;

use App\Http\Controllers\DefaultList\DefaultListRepository;

use App\Http\Controllers\GeneralSetting\GeneralSettingRepository;

class SaleController extends Controller
{
    protected $repository;
    protected $billGroupRepo;
    protected $itemRepo;
    protected $ledgerRepo;
    protected $defaultListRepo;


    public function __construct(SaleRepository $repository, BillGroupRepository $billGroupRepo, ItemRepository $itemRepo, LedgerRepository $ledgerRepo, DefaultListRepository $defaultListRepo, GeneralSettingRepository $generalSettingRepo)
    {
        $this->repository   = $repository;
        $this->billGroupRepo  = $billGroupRepo;
        $this->itemRepo  = $itemRepo;
        $this->ledgerRepo  = $ledgerRepo;
        $this->defaultListRepo  = $defaultListRepo;
        $this->generalSettingRepo   = $generalSettingRepo;
                
    }

    public function index(Request $request)
    {
        $data =  $this->repository->index($request);
  
        return Response::json(array('index'     => $data['index'], 
                                    'totalRows' => $data['totalRows']
                                    ));
    }

    public function loadPreFormData(Request $request)
    {
        $id = isset($request->id) ? $request->id : 0;

        $data = $this->repository->loadPreFormData($id);

        $sale_detail_list = $this->repository->LoadSaleDetails($id);

        $find_id = 0;    
        if($data['bill_group_id']){
            $find_id = $data['bill_group_id'];
        }
        $bill_groups = $this->billGroupRepo->dropDownList($find_id);

        $find_id = 0;    
        if($data['item_id']){
            $find_id = $data['item_id'];
        }
        $items = $this->itemRepo->dropDownList($find_id);
        /*$customers = $this->ledgerRepo->farmerDropDownList(3);
        $find_id = 0;    
        if($data['ledger_id']){
            $find_id = $data['ledger_id'];
        }*/

        // $ledgers = $this->ledgerRepo->dropDownList($data['farmer_ledger_id'],5);

        // if(isset($request->from))
        //     $customers = $this->ledgerRepo->dropDownList($request->farmer_detail_list['customer_ledger_id'] ,3);
        // else
        //     $customers = $this->ledgerRepo->dropDownList($data['customer_ledger_id'],3);

        $general_settings = $this->generalSettingRepo->index(0);

        return Response::json(array(
                                'data' => $data,
                                'bill_groups' => $bill_groups,
                                'items' => $items,
                                //'ledgers' => $ledgers,
                                //'customers' => $customers,
                                'sale_detail_list' => $sale_detail_list,
                                'general_settings' => $general_settings['index'],
                                //'farmers' => $farmers,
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

    public function doListByFarmer(Request $request)
    {
        return $this->repository->doListByFarmer($request);        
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
    
    public function doReportPrintFarmerWise(Request $request)
    {
        return $this->repository->doReportPrintFarmerWise($request);
    }

    public function doReportWeighmentIssue(Request $request)
    {
        return $this->repository->doReportWeighmentIssue($request);
    }

    public function doReportWeighmentIssuePrint(Request $request)
    {
        return $this->repository->doReportWeighmentIssuePrint($request);
    }

    
    public function doReportWeighmentIssueExcel(Request $request)
    {
        return $this->repository->doReportWeighmentIssueExcel($request);
    }

    // public function doFindFarmer(Request $request)
    // {
    //     return $this->repository->doFindFarmer($request);
    // }

    // public function doFindCustomer(Request $request)
    // {
    //     return $this->repository->doFindCustomer($request);
    // }

}