<?php

namespace App\Http\Controllers\Transfer;

use Illuminate\Http\Request;

use Validator;
use Response;

use App\Libraries\AppUtils;

use App\Http\Requests;
use App\Http\Controllers\Controller;

//Repositories
use App\Http\Controllers\Transfer\TransferRepository;
use App\Http\Controllers\Ledger\LedgerRepository;
use App\Http\Controllers\Item\ItemRepository;

use App\Http\Controllers\GeneralSetting\GeneralSettingRepository;

use App\Http\Controllers\DefaultList\DefaultListRepository;

class TransferController extends Controller
{
    protected $repository;
    protected $ledgerRepo;
    protected $itemRepo;    
    protected $generalSettingRepo;
    protected $defaultListRepo;


    public function __construct(TransferRepository $repository, ItemRepository $itemRepo, LedgerRepository $ledgerRepo, GeneralSettingRepository $generalSettingRepo, DefaultListRepository $defaultListRepo)
    {
        $this->repository   = $repository;
        $this->itemRepo  = $itemRepo;
        $this->ledgerRepo  = $ledgerRepo;
        $this->generalSettingRepo   = $generalSettingRepo;
        $this->defaultListRepo  = $defaultListRepo;
                
    }

    public function index(Request $request)
    {
        $data =  $this->repository->index($request);
        
        $items = $this->itemRepo->dropDownList(0);   

        return Response::json(array('index'     => $data['index'], 
                                    'totalRows' => $data['totalRows'],
                                    'items' => $items,
                                    ));
    }

    public function loadPreFormData(Request $request)
    {
        $detail_list = [];

        $id = isset($request->id) ? $request->id : 0;

        $data = $this->repository->loadPreFormData($id); 

        $detail_list = $this->repository->LoadDetailLists($id);

        $customers = $this->ledgerRepo->dropDownList($data["from_ledger_id"].",".$data["to_ledger_id"],3);  

        $find_id = 0;    
        if($data['item_id']){
            $find_id = $data['item_id'];
        }
        $items = $this->itemRepo->dropDownList($find_id);   

        $general_settings = $this->generalSettingRepo->index(0);  

        return Response::json(array(
                                'data' => $data,
                                'customers' => $customers,
                                'detail_list' => $detail_list,
                                'items' => $items,
                                'general_settings' => $general_settings['index'],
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
        return $this->repository->doPrint($request);
    }

    public function doBulkPrint(Request $request)
    {
        return $this->repository->doBulkPrint($request);
    }

}