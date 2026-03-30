<?php

namespace App\Http\Controllers\User;

use Illuminate\Http\Request;

use Validator;
use Response;

use App\Libraries\AppUtils;

use App\Http\Requests;
use App\Http\Controllers\Controller;

//Repositories
use App\Http\Controllers\User\UserRepository;
use App\Http\Controllers\UserPermission\UserPermissionRepository;

class UserController extends Controller
{
    protected $repository;
    protected $userPermissionRepo;

    /**
     * Create a new controller instance.
     *
     * @param  UserRepository $repository
     * @return void
     */
    public function __construct(UserRepository $repository, UserPermissionRepository $userPermissionRepo)
    {
        $this->repository = $repository;
        $this->userPermissionRepo   = $userPermissionRepo;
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

        $find_id = 0;    
        if(isset($data['user_permission_id'])) {
            $find_id = $data['user_permission_id'];
        }
        $user_permissions = $this->userPermissionRepo->dropDownList($find_id);

        return Response::json(array('data' => $data, 'user_permissions'=>$user_permissions )); 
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
            'user_name'              => 'required|unique:users,user_name,'.$data['id'],  // just a normal required validation
            'short_name'         => 'required|unique:users,short_name,'.$data['id'],  // just a normal required validation
            'name'              => 'required|unique:users,name,'.$data['id'],  // just a normal required validation
            'password'              => 'required|unique:users,password,'.$data['id'],  // just a normal required validation
        );

      $messages = [
            'short_name.unique'     => 'The short name has already been taken.',
            'short_name.required'   => 'You can\'t leave short name field empty.',
            'name.unique'           => 'The name has already been taken.',
            'name.required'         => 'You can\'t leave name field empty.',
            'user_name.unique'           => 'The user name has already been taken.',
            'user_name.required'         => 'You can\'t leave user name field empty.',
            'password.unique'           => 'The password has already been taken.',
            'password.required'         => 'You can\'t leave password field empty.',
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

    private function signInValidation($data)
    {
       // create the validation rules ------------------------
        $rules = array(
            //'practice_name'      => 'required|max:200',  // just a normal required validation
            'user_name'         => 'required|max:200',
            'password'          => 'required',
        );

        // do the validation ----------------------------------
        // validate against the inputs from our form
        return $validator = Validator::make($data, $rules);
    }

    public function doSignIn(Request $request){
        $validator = $this->signInValidation($request->input());
        if ($validator->fails()) {
            return response()->json(['message' => $validator->messages()], 400);            
        }
        
        $data = $this->repository->doSignIn($request);

        return $data;
    }    

    public function accountManager(Request $request){        
        $data = $this->repository->accountManager($request);
        return $data;
    }

    public function doChangeAccountManager(Request $request){        
        $data = $this->repository->doChangeAccountManager($request);
        return $data;
    }

    public function doLogOut()
    {
        //$this->userLoginProcessClose();
        $data = $this->repository->doLogOut();

        return response()->json(['message' => 'User Logout Successfully.', 'data'=>$data], 200);
    }
}