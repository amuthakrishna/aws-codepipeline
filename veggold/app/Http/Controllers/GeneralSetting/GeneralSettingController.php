<?php

namespace App\Http\Controllers\GeneralSetting;

use Illuminate\Http\Request;

use Validator;
use Response;

use App\Libraries\AppUtils;

use App\Http\Requests;
use App\Http\Controllers\Controller;

//Repositories
use App\Http\Controllers\Ledger\LedgerRepository;
use App\Http\Controllers\GeneralSetting\GeneralSettingRepository;

class GeneralSettingController extends Controller
{
    protected $repository;
    protected $ledgerRepo;


    /**
     * Create a new controller instance.
     *
     * @param  GeneralSettingRepository $repository
     * @return void
     */
    public function __construct(GeneralSettingRepository $repository,LedgerRepository $ledgerRepo)
    {
        $this->repository = $repository;
        $this->ledgerRepo  = $ledgerRepo;

    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $data =  $this->repository->index($request);

        $receipt_ledgers   = $this->ledgerRepo->farmerDropDownList(2);
        $payment_ledgers   = $this->ledgerRepo->farmerDropDownList(2);
        $purchase_accounts = $this->ledgerRepo->farmerDropDownList(7);
        $sales_accounts    = $this->ledgerRepo->farmerDropDownList(8);
        $income_accounts   = $this->ledgerRepo->farmerDropDownList(6);
        $expense_accounts  = $this->ledgerRepo->farmerDropDownList(4); 
        $discount_accounts = $this->ledgerRepo->farmerDropDownList(4); 

        return Response::json(array('data'     => $data['index'],
                                    'payment_ledgers'   => $payment_ledgers,
                                    'receipt_ledgers'   => $receipt_ledgers,
                                    'purchase_accounts' => $purchase_accounts,
                                    'sales_accounts'    => $sales_accounts,
                                    'income_accounts'   => $income_accounts,
                                    'expense_accounts'  => $expense_accounts,
                                    'discount_accounts'  => $discount_accounts,
                                    ));
    }

    /**
     * Store a newly created resource in storage.  Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        // $validator = $this->validation($request->input());
        // if ($validator->fails()) {
        //     return response()->json(['message' => $validator->messages()], 400);            
        // }

        $data = $this->repository->store($request);

        return $data;
    }
}