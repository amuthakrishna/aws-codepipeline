<?php

namespace App\Http\Controllers\Company;

use Illuminate\Http\Request;

use Validator;
use Response;

use App\Libraries\AppUtils;

use App\Http\Requests;
use App\Http\Controllers\Controller;

//Repositories
use App\Http\Controllers\Company\CompanyRepository;

class CompanyController extends Controller
{
    protected $repository;

    public function __construct(CompanyRepository $repository)
    {
        $this->repository   = $repository;
    }

    public function loadPreFormData(Request $request)
    {
        $id = isset($request->id) ? $request->id : 0;

        $data = $this->repository->loadPreFormData($id);

        return Response::json(array(
                                'data' => $data
                                )); 
    }

    private function validation($data)
    {
       // create the validation rules ------------------------
        $rules = array(
            'id'           => 'required',
            'name'         => 'required|unique:companies,name,'.$data['id'],  // just a normal required validation
            'short_name'         => 'required|unique:companies,short_name,'.$data['id'],  // just a normal required validation
        );

      $messages = [
            'name.unique'           => 'The name has already been taken.',
            'name.required'         => 'You can\'t leave name field empty.',
            'short_name.unique'           => 'The short name has already been taken.',
            'short_name.required'         => 'You can\'t leave short name field empty.',
        ];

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
}