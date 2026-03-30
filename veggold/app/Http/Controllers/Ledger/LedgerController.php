<?php

namespace App\Http\Controllers\Ledger;

use Illuminate\Http\Request;

use Validator;
use Response;

use App\Libraries\AppUtils;

use App\Http\Requests;
use App\Http\Controllers\Controller;

//Repositories
use App\Http\Controllers\Ledger\LedgerRepository;

use App\Http\Controllers\Group\GroupRepository;
use App\Http\Controllers\BillGroup\BillGroupRepository;

use App\Http\Controllers\DefaultList\DefaultListRepository;

use App\Http\Controllers\GeneralSetting\GeneralSettingRepository;

class LedgerController extends Controller
{
    protected $repository;

    protected $groupRepo;
    protected $billGroupRepo;

    protected $defaultListRepo;

    protected $generalSettingRepo;

    /**
     * Create a new controller instance.
     *
     * @param  LedgerRepository $repository
     * @return void
     */
    public function __construct(LedgerRepository $repository, GroupRepository $groupRepo, BillGroupRepository $billGroupRepo, DefaultListRepository $defaultListRepo, GeneralSettingRepository $generalSettingRepo)
    {
        $this->repository   = $repository;
        
        $this->groupRepo  = $groupRepo;
        $this->billGroupRepo  = $billGroupRepo;

        $this->defaultListRepo  = $defaultListRepo;

        $this->generalSettingRepo   = $generalSettingRepo;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $data =  $this->repository->index($request);
  
        return Response::json(array('index'     => $data['index'], 
                                    'totalRows' => $data['totalRows'], 
                                    'totalValues' => $data['totalValues'],
                                    ));
    }

    /**
     * Display the specified resource. And other values for display select dropdown values.
     *
     * @param  int  $id or $request
     * @return \Illuminate\Http\Response
     */
    public function loadPreFormData(Request $request)
    {
        $id = isset($request->id) ? $request->id : 0;

        $data = $this->repository->loadPreFormData($id);

        //$ledgers = $this->repository->dropDownList($id);

        $find_id = 0;    
        if($data['group_id']){
            $find_id = $data['group_id'];
        }
        $groups = $this->groupRepo->dropDownList($find_id);

        $find_id = 0;    
        if($data['bill_group_id']){
            $find_id = $data['bill_group_id'];
        }
        $bill_groups = $this->billGroupRepo->dropDownList($find_id);

        $account_types = $this->defaultListRepo->accountTypeDropDownList();   

        $account_crdrs = $this->defaultListRepo->crDrDropDownList();    

        $general_settings = $this->generalSettingRepo->index(0);  
              

        return Response::json(array(
                                'data' => $data, 
                                'account_types' => $account_types,
                                'groups' => $groups,
                                'bill_groups' => $bill_groups,
                                'account_crdrs'=>$account_crdrs,
                                //'ledgers' =>$ledgers,
                                'general_settings' => $general_settings['index'],
                                )); 
    }

    /**
     * Get all of the data for Select2 List Box or List Box.
     *
     * @param  int/string id ex: 1 or (1,2,3)
     * @return JSON response
     */
    //We call any other module/form we use for the drop down list
    public function dropDownList($id){
        return $this->repository->dropDownList($id);
    }

    private function validation($data)
    {
       // create the validation rules ------------------------
        $rules = array(
            'id'                => 'required',
            'name'         => 'required|unique:ledgers,name,'.$data['id'],  // just a normal required validation
        );

      $messages = [
            'name.unique'           => 'The name has already been taken.',
            'name.required'         => 'You can\'t leave name field empty.',
        ];

        // do the validation ----------------------------------
        // validate against the inputs from our form
        return $validator = Validator::make($data, $rules, $messages);
    }

    /**
     * Store a newly created resource in storage.  Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validator = $this->validation($request->input());
        if ($validator->fails()) {
            return response()->json(['message' => $validator->messages()], 400);            
        }

        $data = $this->repository->store($request);

        return $data;
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request)
    {
        $validator = AppUtils::validationOthers($request->input());
        if ($validator->fails()) {
            return response()->json(['message' => $validator->messages()], 400);            
        }
        
        return $this->repository->destroy($request);        
    }

    /**
     * Archive the specified resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function archive(Request $request)
    {
        $validator = AppUtils::validationArchive($request->input());
        if ($validator->fails()) {
            return response()->json(['message' => $validator->messages()], 400);            
        }

        return $this->repository->archive($request);        
    }

    public function doTrialBalance(Request $request)
    {
        return $this->repository->doTrialBalance($request);
    }

    public function doTrialBalanceDetail(Request $request)
    {
        return $this->repository->doTrialBalanceDetail($request);
    } 

    public function doCustomerBalanceList(Request $request)
    {
        return $this->repository->doCustomerBalanceList($request);
    }

    public function doCustomerBalanceListPrint(Request $request)
    {
        return $this->repository->doCustomerBalanceListPrint($request);
    }

    public function doCustomerBalanceListExcel(Request $request)
    {
        return $this->repository->doCustomerBalanceListExcel($request);
    }

    public function doFarmerBalanceList(Request $request)
    {
        return $this->repository->doFarmerBalanceList($request);
    }

    public function doFarmerBalanceListPrint(Request $request)
    {

        if($request->print_type ==1)
           return $this->repository->doFarmerBalanceListPrint($request);
        else
           return $this->repository->doFarmerBalanceListSleekPrint($request); 
    }

    public function doFarmerBalanceListExcel(Request $request)
    {
        return $this->repository->doFarmerBalanceListExcel($request);
    }


    public function doCustomerCollectionList(Request $request)
    {
        return $this->repository->doCustomerCollectionList($request);
    }

    public function doCustomerCollectionListPrint(Request $request)
    {
        return $this->repository->doCustomerCollectionListPrint($request);
    }

    public function doCustomerCollectionListExcel(Request $request)
    {
        return $this->repository->doCustomerCollectionListExcel($request);
    }


    public function doReportPrint(Request $request)
    {
        return $this->repository->doReportPrint($request);
    }  

    public function doReportExcel(Request $request)
    {
        return $this->repository->doReportExcel($request);
    }  

    public function doReportDetailExcel(Request $request)
    {
        return $this->repository->doReportDetailExcel($request);
    }  

    public function doReportDetailPrint(Request $request)
    {
        return $this->repository->doReportDetailPrint($request);
    }

    public function doDropDownByFarmer(Request $request)
    {   
        if($request['user_type'] == 2)
        {
        return $this->repository->doDropDownByFarmer($request);        
        }
        else
        {
        return $this->repository->farmerDropDownListDate(5); 
        }
    } 

    public function doDailyReport(Request $request)
    {
        return $this->repository->doDailyReport($request); 
    }
    
    public function updatePriceList(Request $request)
    {
        return $this->repository->updatePriceList($request); 
    }

    public function doUpdateRate(Request $request)
    {
        return $this->repository->doUpdateRate($request); 
    }

    public function doDailyStatementPrint(Request $request)
    {
        return $this->repository->doDailyStatementPrint($request); 
    }

    public function doDailyStatementExcel(Request $request)
    {
        return $this->repository->doDailyStatementExcel($request); 
    }

    public function doListByClosingBalance(Request $request)
    {
        //return $this->repository->doListByClosingBalance($request);
        $data = $this->repository->doListByClosingBalance($request);
        $print_pending_bill = $this->repository->doPrintPendingBill($request);

        return Response::json(array('index'     => $data, 
                                    'print_pending_bill' => $print_pending_bill, 
                                    ));
    }

    public function doPrint(Request $request)
    {        
        return $this->repository->doPrint($request);        
    }

    public function getLedger(Request $request)
    {
        return $this->repository->getLedger($request);
    }

    public function doCustomerWeeklyStatement(Request $request)
    {
        return $this->repository->doCustomerWeeklyStatement($request); 
    }

    public function doShowCustomerBalanceList(Request $request)
    {
        return $this->repository->doShowCustomerBalanceList($request); 
    }

    public function doCustomerWeeklyStatementPrint(Request $request)
    {
        return $this->repository->doCustomerWeeklyStatementPrint($request); 
    }

    public function doCustomerWeeklyStatementExcel(Request $request)
    {
        return $this->repository->doCustomerWeeklyStatementExcel($request); 
    }

    public function doShowCustomerBalanceListPrint(Request $request)
    {
        return $this->repository->doShowCustomerBalanceListPrint($request); 
    }

    public function doShowCustomerBalanceListExcel(Request $request)
    {
        return $this->repository->doShowCustomerBalanceListExcel($request); 
    }
}