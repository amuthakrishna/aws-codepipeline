<?php

namespace App\Http\Controllers\UserPermission;

use DB;
use Response;
use App;
use Session;
use Exception;
use Config;

use App\Libraries\AppUtils;

//Models
use App\Models\UserPermission;
use App\Models\UserPermissionDetail;

class UserPermissionRepository
{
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
        if(isset(Session::get("account_manager")[0]["tenant_id"])) {
            $account_manager = Session::get("account_manager");
            if($account_manager->count() > 1)
                DB::setDefaultConnection(Config::get('appconfig.constants.DB_CONN_DEFAULT'));
        }
        $fields     = array('user_permissions.id', 'user_permissions.name', 'user_permissions.is_archive', 'user_permissions.is_default', DB::raw('true as setActive'));
        $query      = UserPermission::orderBy('user_permissions.is_archive', 'ASC')
                                  ->orderBy('user_permissions.name', 'ASC');
        
        $query = AppUtils::searchIndex($request, $query);
        if(isset(Session::get("account_manager")[0]["tenant_id"])) {
            if($account_manager->count() > 1){          
                $query      = $query->where('user_permissions.tenant_id', Session::get("account_manager")[0]["tenant_id"]);
            }
        }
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
        if(isset(Session::get("account_manager")[0]["tenant_id"])) {
            $account_manager = Session::get("account_manager");
            if($account_manager->count() > 1)
                DB::setDefaultConnection(Config::get('appconfig.constants.DB_CONN_DEFAULT'));
        }
        $fields     = array('user_permissions.id', 'user_permissions.name', 'user_permissions.is_default');
        $query      = UserPermission::where('user_permissions.is_archive', '=', 0);
        if(isset(Session::get("account_manager")[0]["tenant_id"])) {
            if($account_manager->count() > 1){          
                $query      = $query->where('user_permissions.tenant_id', Session::get("account_manager")[0]["tenant_id"]);
            }
        }
                 $query      = $query->orwhere(function($query) use($id)
                                {
                                    $query->whereIn('id', explode(",",$id));
                                })
                                ->orderBy('user_permissions.name', 'ASC');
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
        if(isset(Session::get("account_manager")[0]["tenant_id"])) {
            $account_manager = Session::get("account_manager");
            if($account_manager->count() > 1)
                DB::setDefaultConnection(Config::get('appconfig.constants.DB_CONN_DEFAULT'));
        }
        $fields     = array('user_permissions.id', 'user_permissions.name', 'user_permissions.is_default', 'user_permissions.is_archive');
        $query      = UserPermission::where('user_permissions.id', $id);        
        if(isset(Session::get("account_manager")[0]["tenant_id"])) {
            if($account_manager->count() > 1){          
                $query      = $query->where('user_permissions.tenant_id', Session::get("account_manager")[0]["tenant_id"]);
            }
        }
        $result     = $query->first($fields);

        return $result;
    }

    public function loadDetails($id)
    {
        if(isset(Session::get("account_manager")[0]["tenant_id"])) {
            $account_manager = Session::get("account_manager");
            if($account_manager->count() > 1)
                DB::setDefaultConnection(Config::get('appconfig.constants.DB_CONN_DEFAULT'));
        }
        $fields     = array('user_permission_details.id', 'user_permission_details.user_permission_id', 'user_permission_details.main_module_id', 'user_permission_details.module_id', 'user_permission_details.page_id', 'user_permission_details.module_name', 'user_permission_details.visible', 'user_permission_details.all', 'user_permission_details.insert_allowed', 'user_permission_details.update_allowed', 'user_permission_details.delete_allowed', 'user_permission_details.find_allowed', 'user_permission_details.view_allowed', 'user_permission_details.print_allowed', 'user_permission_details.bulk_print_allowed', 'user_permission_details.export_allowed',  'user_permission_details.export_allowed as excel_allowed', 'user_permission_details.excel_export_allowed', 'user_permission_details.archive_allowed', 'user_permission_details.update_tag_allowed', 'user_permission_details.diamond_rate_allowed', 'user_permission_details.top_menu_transaction', 'user_permission_details.top_menu_enquiry', 'user_permission_details.top_menu_setting','user_permission_details.top_menu_edit_days');

        $data       = UserPermissionDetail::where('user_permission_details.user_permission_id', '=', $id);
        
        if(isset(Session::get("account_manager")[0]["tenant_id"])) {
            if($account_manager->count() > 1){          
              $data     = $data->where('user_permission_details.tenant_id', Session::get("account_manager")[0]["tenant_id"]);
            }
        }
        $data = $data->get($fields);        

        return $data;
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
        //  UserPermission::whereNotIn('id',[0])->update(['is_default'=>0]);
        //}

        if ($id > 0 ) 
        {
            $rs = UserPermission::find($id);
            $rs->updated_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
        } 
        else 
        {               
            $rs = new UserPermission;
            $rs->created_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
        }
  
        $rs->name             = $request->name;
        $rs->is_default       = isset($request->default) ? $request->default : 0;
        if(isset(Session::get("account_manager")[0]["tenant_id"])) {
            if($account_manager->count() > 1)          
                $rs->tenant_id = Session::get("account_manager")[0]["tenant_id"];
        }
        // $rs->top_menu_transaction = isset($request->top_menu_list[0]['top_menu_transaction']) ? $request->top_menu_list[0]['top_menu_transaction'] : 'N';
        // $rs->top_menu_report = isset($request->top_menu_list[0]['top_menu_report']) ? $request->top_menu_list[0]['top_menu_report'] : 'N';
        // $rs->top_menu_setting = isset($request->top_menu_list[0]['top_menu_setting']) ? $request->top_menu_list[0]['top_menu_setting'] : 'N';

        // $rs->diamond_rate_allowed = isset($request->other_setting_list[0]['diamond_rate_allowed']) ? $request->other_setting_list[0]['diamond_rate_allowed'] : 'N';
        // $rs->update_tag_allowed = isset($request->other_setting_list[0]['update_tag_allowed']) ? $request->other_setting_list[0]['update_tag_allowed'] : 'N';

        $rs->save();

        if ($id > 0 ) 
        {
          UserPermissionDetail::where('user_permission_id', '=', $rs->id)->delete();          
        }        

        foreach ($request['transaction_list'] as $item)
        {
            $rsDet = new UserPermissionDetail;

            $rsDet->user_permission_id = $rs->id;
            $rsDet->main_module_id = $item['main_module_id'];
            $rsDet->module_id = $item['module_id'];
            $rsDet->page_id = $item['page_id'];
            $rsDet->module_name = $item['module_name'];

            //$rsDet->visible = isset($item['visible']) ? $item['visible'] : 'N';
            $rsDet->all = isset($item['all']) ? $item['all'] : 'N';

            if($item['insert_allowed'] == 'N' && $item['update_allowed'] == 'N' && $item['delete_allowed'] == 'N' && $item['find_allowed'] == 'N'  && $item['print_allowed'] == 'N' && $item['bulk_print_allowed'] == 'N'){
                $rsDet->visible = 'N';
            }else{
                 $rsDet->visible = 'Y';
            }

            $rsDet->insert_allowed = isset($item['insert_allowed']) ? $item['insert_allowed'] : 'N';
            $rsDet->update_allowed = isset($item['update_allowed']) ? $item['update_allowed'] : 'N';
            $rsDet->delete_allowed = isset($item['delete_allowed']) ? $item['delete_allowed'] : 'N';
            $rsDet->find_allowed   = isset($item['find_allowed']) ? $item['find_allowed'] : 'N';
            $rsDet->view_allowed   = isset($item['view_allowed']) ? $item['view_allowed'] : 'N';
            $rsDet->print_allowed  = isset($item['print_allowed']) ? $item['print_allowed'] : 'N';
            $rsDet->bulk_print_allowed = isset($item['bulk_print_allowed']) ? $item['bulk_print_allowed'] : 'N';
            $rsDet->export_allowed     = isset($item['export_allowed']) ? $item['export_allowed'] : 'N';
            $rsDet->excel_export_allowed = isset($item['excel_export_allowed']) ? $item['excel_export_allowed'] : 'N';
            $rsDet->archive_allowed      = isset($item['archive_allowed']) ? $item['archive_allowed'] : 'N';
            if(isset(Session::get("account_manager")[0]["tenant_id"])) {
                if($account_manager->count() > 1)        
                    $rsDet->tenant_id = Session::get("account_manager")[0]["tenant_id"];
            }
            $rsDet->save();
        }

        foreach ($request['report_list'] as $item)
        {
            $rsDet = new UserPermissionDetail;

            $rsDet->user_permission_id = $rs->id;
            $rsDet->main_module_id = $item['main_module_id'];
            $rsDet->module_id = $item['module_id'];
            $rsDet->page_id = $item['page_id'];
            $rsDet->module_name = $item['module_name'];

            //$rsDet->visible = isset($item['visible']) ? $item['visible'] : 'N';
            $rsDet->all = isset($item['all']) ? $item['all'] : 'N';

            if($item['excel_allowed'] == 'N' && $item['print_allowed'] == 'N' && $item['update_allowed'] == 'N'){
                $rsDet->visible = 'N';
            }else{
                $rsDet->visible = 'Y';
            }

            $rsDet->insert_allowed = isset($item['insert_allowed']) ? $item['insert_allowed'] : 'N';
            $rsDet->update_allowed = isset($item['update_allowed']) ? $item['update_allowed'] : 'N';
            $rsDet->delete_allowed = isset($item['delete_allowed']) ? $item['delete_allowed'] : 'N';
            $rsDet->find_allowed   = isset($item['find_allowed']) ? $item['find_allowed'] : 'N';
            $rsDet->view_allowed   = isset($item['view_allowed']) ? $item['view_allowed'] : 'N';
            $rsDet->print_allowed  = isset($item['print_allowed']) ? $item['print_allowed'] : 'N';
            $rsDet->bulk_print_allowed = isset($item['bulk_print_allowed']) ? $item['bulk_print_allowed'] : 'N';
            $rsDet->export_allowed     = isset($item['excel_allowed']) ? $item['excel_allowed'] : 'N';
            $rsDet->excel_export_allowed = isset($item['excel_export_allowed']) ? $item['excel_export_allowed'] : 'N';
            $rsDet->archive_allowed      = isset($item['archive_allowed']) ? $item['archive_allowed'] : 'N';
            if(isset(Session::get("account_manager")[0]["tenant_id"])) {
                if($account_manager->count() > 1)        
                    $rsDet->tenant_id = Session::get("account_manager")[0]["tenant_id"];
            }
            $rsDet->save();
        }

        foreach ($request['setting_list'] as $item)
        {
            $rsDet = new UserPermissionDetail;

            $rsDet->user_permission_id = $rs->id;
            $rsDet->main_module_id = $item['main_module_id'];
            $rsDet->module_id = $item['module_id'];
            $rsDet->page_id = $item['page_id'];
            $rsDet->module_name = $item['module_name'];

            //$rsDet->visible = isset($item['visible']) ? $item['visible'] : 'N';
            $rsDet->all = isset($item['all']) ? $item['all'] : 'N';

            // if($item['insert_allowed'] == 'N' && $item['update_allowed'] == 'N' && $item['delete_allowed'] == 'N' && $item['view_allowed'] == 'N' && $item['archive_allowed'] == 'N'){
            //     $rsDet->visible = 'N';
            // }else{
            //      $rsDet->visible = 'Y';
            // }

            if($item['page_id'] != 'master.general_setting' && $item['page_id'] != 'master.company')
            {
                if($item['insert_allowed'] == 'N' && $item['update_allowed'] == 'N' && $item['delete_allowed'] == 'N'  && $item['archive_allowed'] == 'N'){
                    $rsDet->visible = 'N';
                }else{
                     $rsDet->visible = 'Y';
                }
            }
            elseif($item['page_id'] == 'master.company'){
             
                if($item['update_allowed'] == 'N'){
                    $rsDet->visible = 'N';
                }else{
                     $rsDet->visible = 'Y';
                }
            }
            elseif($item['page_id'] == 'master.general_setting'){
             
                if($item['update_allowed'] == 'N'){
                    $rsDet->visible = 'N';
                }else{
                     $rsDet->visible = 'Y';
                }
            }

            $rsDet->insert_allowed = isset($item['insert_allowed']) ? $item['insert_allowed'] : 'N';
            $rsDet->update_allowed = isset($item['update_allowed']) ? $item['update_allowed'] : 'N';
            $rsDet->delete_allowed = isset($item['delete_allowed']) ? $item['delete_allowed'] : 'N';
            $rsDet->find_allowed   = isset($item['find_allowed']) ? $item['find_allowed'] : 'N';
            $rsDet->view_allowed   = isset($item['view_allowed']) ? $item['view_allowed'] : 'N';
            $rsDet->print_allowed  = isset($item['print_allowed']) ? $item['print_allowed'] : 'N';
            $rsDet->bulk_print_allowed = isset($item['bulk_print_allowed']) ? $item['bulk_print_allowed'] : 'N';
            $rsDet->export_allowed     = isset($item['export_allowed']) ? $item['export_allowed'] : 'N';
            $rsDet->excel_export_allowed = isset($item['excel_export_allowed']) ? $item['excel_export_allowed'] : 'N';
            $rsDet->archive_allowed      = isset($item['archive_allowed']) ? $item['archive_allowed'] : 'N';
            if(isset(Session::get("account_manager")[0]["tenant_id"])) {
                if($account_manager->count() > 1)        
                    $rsDet->tenant_id = Session::get("account_manager")[0]["tenant_id"];
            }
            $rsDet->save();
        }

        foreach ($request['other_setting_list'] as $item)
        {
            $rsDet = new UserPermissionDetail;

            $rsDet->user_permission_id = $rs->id;
            $rsDet->main_module_id = $item['main_module_id'];
            $rsDet->module_id = $item['module_id'];
            $rsDet->page_id = $item['page_id'];
            $rsDet->module_name = $item['module_name'];

            $rsDet->diamond_rate_allowed = isset($item['diamond_rate_allowed']) ? $item['diamond_rate_allowed'] : 'N';
            $rsDet->update_tag_allowed = isset($item['update_tag_allowed']) ? $item['update_tag_allowed'] : 'N';
            if(isset(Session::get("account_manager")[0]["tenant_id"])) {
                if($account_manager->count() > 1)        
                    $rsDet->tenant_id = Session::get("account_manager")[0]["tenant_id"];
            }
            $rsDet->save();
        }

        foreach ($request['top_menu_list'] as $item)
        {
            $rsDet = new UserPermissionDetail;

            $rsDet->user_permission_id = $rs->id;
            $rsDet->main_module_id = $item['main_module_id'];
            $rsDet->module_id = $item['module_id'];
            $rsDet->page_id = $item['page_id'];
            $rsDet->module_name = $item['module_name'];

            $rsDet->top_menu_transaction  = isset($item['top_menu_transaction']) ? $item['top_menu_transaction'] : 'N';
            $rsDet->top_menu_enquiry      = isset($item['top_menu_enquiry']) ? $item['top_menu_enquiry'] : 'N';
            $rsDet->top_menu_setting      = isset($item['top_menu_setting']) ? $item['top_menu_setting'] : 'N';

            $rsDet->top_menu_edit_days = $item['top_menu_edit_days'];
            
            if(isset(Session::get("account_manager")[0]["tenant_id"])) {
                if($account_manager->count() > 1)        
                    $rsDet->tenant_id = Session::get("account_manager")[0]["tenant_id"];

            }
            $rsDet->save();
        }        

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
            DB::beginTransaction();
            try 
            {
                // if($this->checkReferredTable()){
                //     //This will check id is exist to other table.
                // }
                
                UserPermissionDetail::where('user_permission_id', '=', $id)->delete();

                $rs = UserPermission::find($id);
                $rs->delete();            

                //This update to set id as last id.
                //DB::statement( 'ALTER TABLE '.$rs->getTable().' AUTO_INCREMENT = 1' );
                DB::commit();
                return response()->json(['message' => 'Record deleted successfully.'], 200);
            } catch (Exception $e) {
                DB::rollback();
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
            $rs = UserPermission::find($id);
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
}