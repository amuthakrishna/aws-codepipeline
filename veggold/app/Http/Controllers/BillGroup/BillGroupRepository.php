<?php

namespace App\Http\Controllers\BillGroup;

use DB;
use Response;
use App;
use Session;
use Exception;
use Config;

use App\Libraries\AppUtils;

//Models
use App\Models\BillGroup;

class BillGroupRepository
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

        $fields     = array('bill_groups.id', 'bill_groups.name', 'bill_groups.is_archive', 'bill_groups.is_default', DB::raw('true as setActive'));
        
        $query      = BillGroup::orderBy('bill_groups.is_archive', 'ASC')
                                  ->orderBy('bill_groups.name', 'ASC');
        
        $query = AppUtils::searchIndex($request, $query);

        //Here we take count of records for pagination in frontend html page
        $totalRows = $query->count();

        //Here we take record per page for html page
        $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);

        $result     = $query->get($fields);

        return array('index'         => $result,
                      'totalRows'     => $totalRows,
                    );       
    }

    public function dropDownList($id){
        $fields     = array('bill_groups.id', 'bill_groups.name', 'bill_groups.is_default');
        $query      = BillGroup::where('bill_groups.is_archive', '=', 0)
                                ->orwhere(function($query) use($id)
                                {
                                    $query->whereIn('id', explode(",",$id));
                                })
                                ->orderBy('bill_groups.name', 'ASC');
        $result     = $query->get($fields);

        return $result;
    }

    public function loadPreFormData($id)
    {
        $fields     = array('bill_groups.id', 'bill_groups.name', 'bill_groups.is_default', 'bill_groups.is_archive');
        $query      = BillGroup::where('bill_groups.id', $id);        

        $result     = $query->first($fields);

        return $result;
    }

    public function store($request){
        $id = isset($request->id) ? $request->id : 0;

        DB::beginTransaction();
        try 
        {
          if ($id > 0 ) 
          {
              $rs = BillGroup::find($id);
              $rs->updated_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
          } 
          else 
          {               
              $rs = new BillGroup;
              $rs->created_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
          }
    
          $rs->name             = $request->name;
          $rs->is_default       = isset($request->default) ? $request->default : 0;

          $rs->save();

          DB::commit();
          return Response::json(array('rs' =>  $rs));       
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['rs' =>  null, 'message' => 'Record not added/updated successfully.'], 400);
        }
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
        $id = isset($request->id) ? $request->id : 0;        

        if ($id > 0 ) 
        {
            DB::beginTransaction();
            try 
            {
                // if($this->checkReferredTable()){
                //     //This will check id is exist to other table.
                // }
                
                $rs = BillGroup::find($id);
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
        $id = isset($request->id) ? $request->id : 0; 

        if ($id > 0 ) 
        {
            $rs = BillGroup::find($id);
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