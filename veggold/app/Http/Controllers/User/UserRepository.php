<?php

namespace App\Http\Controllers\User;

use DB;
use Response;
use App;
use Session;
use Exception;
use Config;
use Hash;

use JWT;

use App\Libraries\AppUtils;

//Models
use App\Models\User;
use App\Models\UserPermission;
use App\Models\UserPermissionDetail;

use App\Models\Registration;
use App\Models\TenantDetail;

use App\Models\GeneralSetting;
use App\Models\AccountManager;

class UserRepository
{

    /**
     * Generate JSON Web Token.
     */
    protected function createToken($user)
    {
        $payload = [
            'sub' => $user->id,
            'iat' => time(),
            'exp' => time() + (2 * 7 * 24 * 60 * 60)
        ];
        return JWT::encode($payload, Config::get('app.jwt_secret'));
    }

    /**
     * Get all of the data for index page.
     *
     * @param  empty
     * @return JSON response
     */
    public function index($request)
    {
        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $account_manager = Session::get("account_manager");        
        if($account_manager->count() > 1)
          DB::setDefaultConnection(Config::get('appconfig.constants.DB_CONN_DEFAULT'));

        $fields     = array('users.id', 'users.short_name', 'users.name', 'users.user_name', 'users.super_admin', 'users.is_archive', DB::raw('true as setActive'));
        $query      = User::orderBy('users.is_archive', 'ASC')
                                  ->orderBy('users.name', 'ASC');

        if($account_manager->count() > 1){          
          $query      = $query->where('users.tenant_id', Session::get("account_manager")[0]["tenant_id"]);
        }

        $query = AppUtils::searchIndex($request, $query);

        //Here we take count of records for pagination in frontend html page
        $totalRows = $query->count();

        //Here we take record per page for html page
        $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);

        $result     = $query->get($fields);

        /*return Response::json(array('index'         => $result,
                                    'totalRows'     => $totalRows,
                                    ));   */   
          return array('index'         => $result,
                       'totalRows'     => $totalRows,
                      );       
    }

    /**
     * Get all of the data for Select2 List Box or List Box.
     *
     * @param  int/string id ex: 1 or (1,2,3)
     * @return JSON response
     */
    public function dropDownList($id){
        $account_manager = Session::get("account_manager");
        if($account_manager->count() > 1)
          DB::setDefaultConnection(Config::get('appconfig.constants.DB_CONN_DEFAULT'));

        $fields     = array('users.id', 'users.name', 'users.is_default');
        $query      = User::where('users.is_archive', '=', 0)
                                ->orwhere(function($query) use($id)
                                {
                                    $query->whereIn('id', explode(",",$id));
                                })
                                ->orderBy('users.name', 'ASC');

        if($account_manager->count() > 1){          
          $query    = $query->where('users.tenant_id', Session::get("account_manager")[0]["tenant_id"]);
        }

        $result     = $query->get($fields);

        return $result;
    }

    /**
     * Get all of the load pre-form data. It will include all dropdown data and store data for the particular record id.
     *
     * @param  request - post method
     * @return response
     */
    public function loadPreFormData($id)
    {
        $account_manager = Session::get("account_manager");
        if($account_manager->count() > 1)
            DB::setDefaultConnection(Config::get('appconfig.constants.DB_CONN_DEFAULT'));

        $fields     = array('users.id', 'users.short_name', 'users.name', 'users.user_name', 'users.password', 'users.is_default', 'users.is_archive', 'users.user_permission_id');
        $query      = User::where('users.id', $id);        

        if($account_manager->count() > 1){          
          $query      = $query->where('users.tenant_id', Session::get("account_manager")[0]["tenant_id"]);
        }

        $result     = $query->first($fields);

        return $result;
    }

    /**
     * Create a new registration instance.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store($request){

        if(isset(Session::get("account_manager")[0]["tenant_id"])) {
          $account_manager = Session::get("account_manager");
          if($account_manager->count() > 1)
            DB::setDefaultConnection(Config::get('appconfig.constants.DB_CONN_DEFAULT'));
        }

        $id = isset($request->id) ? $request->id : 0;

        //This will change the default value for older entries.
        //if($request->default == 1 ){
        //  User::whereNotIn('id',[0])->update(['is_default'=>0]);
        //}

        if ($id > 0 ) 
        {
            $rs = User::find($id);
            $rs->updated_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
        } 
        else 
        {               
            $rs = new User;
            $rs->created_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
        }
  
        $rs->short_name   = $request->short_name;
        $rs->name         = $request->name;
        $rs->user_name    = $request->user_name;
        if($rs->password != $request->password)
        {
            $rs->password          = Hash::make($request->password);
        }
        $rs->user_permission_id    = $request->user_permission['id'];
        //$rs->is_default       = isset($request->default) ? $request->default : 0;
        
        if(isset(Session::get("account_manager")[0]["tenant_id"])) {
          if($account_manager->count() > 1)
            $rs->tenant_id = Session::get("account_manager")[0]["tenant_id"];
        }

        $rs->save();

        return Response::json(array('rs' =>  $rs));                   
    }

    /**
     * Before Delete Check the id to existing tables.
     *
     * @param  int  $id
     * @return Response
     */
    private function checkReferredTable($id)
    {

    }

    public function destroy($request){
        if(isset(Session::get("account_manager")[0]["tenant_id"])) {
          $account_manager = Session::get("account_manager");
          if($account_manager->count() > 1)
            DB::setDefaultConnection(Config::get('appconfig.constants.DB_CONN_DEFAULT'));
        }
        $id = isset($request->id) ? $request->id : 0;        

        if ($id > 0 ) 
        {
            try 
            {
                // if($this->checkReferredTable()){
                //     //This will check id is exist to other table.
                // }
                
                $rs = User::find($id);
                $rs->delete();            

                //This update to set id as last id.
                //DB::statement( 'ALTER TABLE '.$rs->getTable().' AUTO_INCREMENT = 1' );

                return response()->json(['message' => 'Record deleted successfully.'], 200);
            } catch (Exception $e) {
                if ($e->getCode() == Config::get('appconfig.constants.TABLE_FOREIGN_KEY_ERROR_CODE')) {
                    $messages = [];
                    $messages['exception_message'] = Config::get('appconfig.constants.TABLE_FOREIGN_KEY_CONSTRAINT_MSG');
                    return response()->json(['message' => 'Record deleted not successfully.', 'errorMessages' => $messages], 400);
                }else{
                    return response()->json(['message' => 'Record deleted not successfully.'], 400);
                }
            }
        } 

        return response()->json(['message' => 'Record deleted not successfully.'], 400);
    }    

    public function archive($request){
        if(isset(Session::get("account_manager")[0]["tenant_id"])) {
          $account_manager = Session::get("account_manager");
          if($account_manager->count() > 1)
            DB::setDefaultConnection(Config::get('appconfig.constants.DB_CONN_DEFAULT'));
        }
        $id = isset($request->id) ? $request->id : 0; 

        if ($id > 0 ) 
        {
            $rs = User::find($id);
            if($request->is_archive == 1){
                $rs->is_archive = 0;
            }else{
                $rs->is_archive = 1;
            }
            $rs->save();

            return response()->json(['message' => 'Record archived successfully.'], 200);
        }

        return response()->json(['message' => 'Record archived not successfully.'], 400);
    }

    public function doSignIn($request){
      //Default Master DB
      DB::setDefaultConnection(Config::get('appconfig.constants.DB_CONN_DEFAULT'));
      $rsReg = Registration::where('corporate_name', $request->corporate_name)->first();

      if ($rsReg === null) 
      {
            //Activation Failed or Activation code is wrong.
            return response()->json(['message' => 'Corporate name is wrong.', 'is_error'=>1], 400);            
      }
      else 
      {
        $account_manager = AccountManager::where('tenant_id',$rsReg->id)->orderBy('id', 'desc')->get();
        Session::put('account_manager',$account_manager);
        $module_details = [];
        if($account_manager->count()<=1){
          $this->changeDB($rsReg);

          $rsTenantDetail = TenantDetail::where('corporate_name', $request->corporate_name)
                              ->where('id', $rsReg->id)
                              ->first();
 
          if ($rsTenantDetail === null) 
          {
              return response()->json(['message' => 'Corporate name is wrong.', 'is_error'=>1], 400);
          }

        }

        $rs = User::where('user_name','=',$request->user_name); 
        if($account_manager->count()>1)
          $rs = $rs->where('tenant_id','=',$account_manager[0]['tenant_id']);
        $rs = $rs->first(array("id","user_name", "name", "short_name", "super_admin", "password", "user_permission_id"));
 
        if ($rs === null) {
            //Activation Failed or Activation code is wrong.
            return response()->json(['message' => 'User name is wrong.', 'is_error'=>1], 400);
        }else{
          //vinoth added the below code on dt, 02-11-2016.
          //for when the clients are forgot to login details and mail details. 
          $day_name    = str_split(strtoupper(date("D")));
          $month_name  = str_split(strtoupper(date("M")));

          $date_values = array(date("Y"), date("m"), date("d"), date("w"));//
          $date_sum = str_split((string)array_sum($date_values));
          $handshake_pass = $day_name[0].$month_name[0].$date_sum[0].$date_sum[1].$day_name[1].$month_name[1].$date_sum[2].$date_sum[3].$day_name[2].$month_name[2];


          if (Hash::check($request->password, $rs->password) || ($request->password == $handshake_pass)) {
            Session::put('user', $rs);

            $data_modules = [];
            $menu = [];
            $data = [];
            if($rs->super_admin != 1)
            {
                $fields     = array('user_permission_details.id', 'user_permission_details.user_permission_id', 'user_permission_details.main_module_id', 'user_permission_details.module_id', 'user_permission_details.page_id', 'user_permission_details.module_name', 
                  DB::raw("(case user_permission_details.visible when 'Y' then 1 when 'N' then 0 end) as visible,  
                    (case user_permission_details.all when 'Y' then 1 when 'N' then 0 end) as enable_all,  
                    (case user_permission_details.insert_allowed when 'Y' then 1 when 'N' then 0 end) as insert_allowed, 
                    (case user_permission_details.update_allowed when 'Y' then 1 when 'N' then 0 end) as update_allowed, 
                    (case user_permission_details.delete_allowed when 'Y' then 1 when 'N' then 0 end) as delete_allowed, 
                    (case user_permission_details.find_allowed when 'Y' then 1 when 'N' then 0 end) as find_allowed,
                    (case user_permission_details.view_allowed when 'Y' then 1 when 'N' then 0 end) as view_allowed,
                    (case user_permission_details.print_allowed when 'Y' then 1 when 'N' then 0 end) as print_allowed, 
                    (case user_permission_details.bulk_print_allowed when 'Y' then 1 when 'N' then 0 end) as bulk_print_allowed,
                    (case user_permission_details.export_allowed when 'Y' then 1 when 'N' then 0 end) as export_allowed, 
                    (case user_permission_details.export_allowed when 'Y' then 1 when 'N' then 0 end) as excel_allowed, 
                    (case user_permission_details.excel_export_allowed when 'Y' then 1 when 'N' then 0 end) as excel_export_allowed, 
                    (case user_permission_details.archive_allowed when 'Y' then 1 when 'N' then 0 end) as archive_allowed, 
                    (case user_permission_details.update_tag_allowed when 'Y' then 1 when 'N' then 0 end) as update_tag_allowed, 
                    (case user_permission_details.diamond_rate_allowed when 'Y' then 1 when 'N' then 0 end) as diamond_rate_allowed, 
                    (case user_permission_details.top_menu_transaction when 'Y' then 1 when 'N' then 0 end) as top_menu_transaction, 
                    (case top_menu_enquiry when 'Y' then 1 when 'N' then 0 end) as top_menu_enquiry, 
                    (case user_permission_details.top_menu_setting when 'Y' then 1 when 'N' then 0 end) as top_menu_setting, user_permission_details.top_menu_edit_days"));

                //$data       = UserPermissionDetail::where('user_permission_details.user_permission_id', '=', $rs->id);
                $data       = UserPermissionDetail::where('user_permission_details.user_permission_id', '=', $rs->user_permission_id);
                
                $data = $data->get($fields);
                foreach ($data as $item)
                {
                  $key_name = $item['main_module_id'].'_'.$item['module_id'];
                  if($item['main_module_id'] == $item['module_id'])
                  {
                    $key_name = $item['module_id'];
                  }
                  
                  $menu[$key_name] = $item;
                }
            }

            if($account_manager->count()<=1)
              $general_setting = GeneralSetting::find(1);
            else
              $general_setting = [];
              //For automatic session out.
              Session::put('session_out_time', (time() + Config::get('appconfig.session_time_to_logout')));

            return response()->json(['message' => 'Success', "user"=>$rs, "account_manager"=>$account_manager, 'token' => $this->createToken($rs), 'super_admin'=>Session::get("user")->super_admin, "module_permission"=>$menu, "module_permission_list"=>$data, "logo_name"=>$rsReg->corporate_logo, "corporate_name"=>$rsReg->corporate_name, "general_setting"=>$general_setting,], 200, [],  JSON_NUMERIC_CHECK);
          }else{
            return response()->json(['message' => 'Password is wrong.', 'is_error'=>1], 400);
          }
        }
      }
    }

    public function accountManager($request){

      $rsReg = Registration::where('id', $request->account_manager["tenant_id"])->first();
      $this->changeDB($rsReg, $request->account_manager);
      
      $general_setting       = GeneralSetting::find(1); 
      return response()->json(['message' => 'Success',"general_setting" =>$general_setting], 200, [],  JSON_NUMERIC_CHECK);
         /* }else{
            return response()->json(['message' => 'Password is wrong.', 'is_error'=>1], 400);*/
    }

    public function doChangeAccountManager($request){      
       return response()->json(["account_manager"=>Session::get("account_manager")], 200, [],  JSON_NUMERIC_CHECK);
    }

    public function doLogOut()
    {
        $data = []; //AppStorage::logOut();

        return $data;
    }

    private function changeDB($request, $account_manager=null){

        if(isset($account_manager)){
          $db_name = Config::get('appconfig.constants.PREFIX_DB_NAME').$request->id.'_'.$account_manager["financial_year_short_name"];      
          $practice_folder_name = Config::get('appconfig.constants.PRACTICE_FOLDER_NAME').$request->id;          
        }
        else{
          $db_name = Config::get('appconfig.constants.PREFIX_DB_NAME').$request->id;
          $practice_folder_name = Config::get('appconfig.constants.PRACTICE_FOLDER_NAME').$request->id;
        }

        Session::put('practice_folder_name', $practice_folder_name);
        Session::put('db_name', $db_name);
          
        Config::set('database.connections.'.Config::get('appconfig.constants.DB_CONN_TENANT').'.database',$db_name);

        //Change Default Master DB to tenant Based Process
        DB::setDefaultConnection(Config::get('appconfig.constants.DB_CONN_TENANT'));

        // if(DB::connection()->getDatabaseName())
        // {
        //     dd() "Connected sucessfully to database ".DB::connection()->getDatabaseName().".");
        // }
        //DB::setDefaultConnection('tenant_db');

        //$this->runArtisanCommand();
        //$this->createUser();
    }

}