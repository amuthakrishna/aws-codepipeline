<?php

namespace App\Http\Controllers\Payment;

use Illuminate\Http\Request;

use Validator;
use Response;

use App\Libraries\AppUtils;

use App\Http\Requests;
use App\Http\Controllers\Controller;

//Repositories
use App\Http\Controllers\Payment\PaymentRepository;
use App\Http\Controllers\Ledger\LedgerRepository;

use App\Http\Controllers\DefaultList\DefaultListRepository;

use App\Http\Controllers\GeneralSetting\GeneralSettingRepository;

class PaymentController extends Controller
{
    protected $repository;
    protected $ledgerRepo;
    protected $defaultListRepo;
    protected $generalSettingRepo;

    public function __construct(PaymentRepository $repository, LedgerRepository $ledgerRepo, DefaultListRepository $defaultListRepo, GeneralSettingRepository $generalSettingRepo)
    {
        $this->repository   = $repository;
        $this->ledgerRepo  = $ledgerRepo;
        $this->defaultListRepo  = $defaultListRepo;
        $this->generalSettingRepo   = $generalSettingRepo;
    }

    public function index(Request $request)
    {   
        $data =  $this->repository->index($request);
        
        $to_ledgers = $this->ledgerRepo->DropDownList(0,0);
        $from_ledgers = $this->ledgerRepo->farmerDropDownList(2); 

        return Response::json(array('index'     => $data['index'], 
                                    'totalRows' => $data['totalRows'],
                                    'from_ledgers' => $from_ledgers,
                                    'to_ledgers' => $to_ledgers,
                                    ));
    }

    public function loadPreFormData(Request $request)
    {
        $id = isset($request->id) ? $request->id : 0;

        $data = $this->repository->loadPreFormData($id);

        $to_ledgers = $this->ledgerRepo->DropDownList($data["to_ledger_id"],0);

        $from_ledgers = $this->ledgerRepo->farmerDropDownList(2); 

        $general_settings = $this->generalSettingRepo->index(0); 

        return Response::json(array(
                                'data' => $data, 
                                'from_ledgers' => $from_ledgers,
                                'to_ledgers' => $to_ledgers,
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

    public function doReportSummaryPrint(Request $request)
    {
        return $this->repository->doReportSummaryPrint($request);
    }

    public function doReportSummaryExcel(Request $request)
    {
        return $this->repository->doReportSummaryExcel($request);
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
}