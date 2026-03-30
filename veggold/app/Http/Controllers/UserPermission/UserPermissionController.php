<?php

namespace App\Http\Controllers\UserPermission;

use Illuminate\Http\Request;

use Validator;
use Response;

use App\Libraries\AppUtils;

use App\Http\Requests;
use App\Http\Controllers\Controller;

//Repositories
use App\Http\Controllers\UserPermission\UserPermissionRepository;
use App\Http\Controllers\DefaultList\DefaultListRepository;

class UserPermissionController extends Controller
{
    protected $repository;
    protected $defaultListRepo;

    /**
     * Create a new controller instance.
     *
     * @param  UserPermissionRepository $repository
     * @return void
     */
    public function __construct(UserPermissionRepository $repository, DefaultListRepository $defaultListRepo)
    {
        $this->repository = $repository;
        $this->defaultListRepo  = $defaultListRepo;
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

        $user_permission_module_lists = [];
        if($id == 0)
        {
            $user_permission_module_lists = $this->defaultListRepo->userPermissionModuleList();            
        } else {
            $user_permission_module_lists = $this->repository->loadDetails($id);
        }
        return Response::json(array('data' => $data, 'user_permission_module_lists'=>$user_permission_module_lists)); 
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
            'name'              => 'required|unique:user_permissions,name,'.$data['id'],  // just a normal required validation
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
}