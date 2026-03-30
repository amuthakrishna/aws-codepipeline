<?php

namespace App\Http\Controllers\Company;

use DB;
use Response;
use App;
use Session;
use Exception;
use Config;

use App\Libraries\AppUtils;
use App\Libraries\AppStorage;

//Models
use App\Models\Company;

class CompanyRepository
{
    public function loadPreFormData($id)
    {
        $id = 1;

        $fields     = array('companies.id', 'companies.short_name', 'companies.name', 'companies.gstin_no', 'companies.pan_no', 'companies.address1', 'companies.address2', 'companies.address3', 'companies.place', 'companies.phone_no', 'companies.mobile_no', 'companies.email_id', 'companies.website');
        
        $query      = Company::where('companies.id', $id);        

        $result     = $query->first($fields);
        return $result;
    }

    public function store($request){
        // $id = isset($request->id) ? $request->id : 0;

        // if ($id > 0 ) 
        // {
        //     $rs = Company::find($id);
        //     $rs->updated_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
        // } 
        // else 
        // {               
        //     $rs = new Company;
        //     $rs->created_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
        // }
        
        DB::beginTransaction();
        try 
        {
    
            $id = 1;  
            $rs = Company::find($id);
            if(!$rs)
            {
                $rs = new Company;
            }

            $rs->id = $id;

            $rs->short_name       = $request->short_name;
            $rs->name             = $request->name;
            $rs->gstin_no         = isset($request->gstin_no) ? $request->gstin_no : '';
            $rs->pan_no           = isset($request->pan_no) ? $request->pan_no : '';
            $rs->address1         = $request->address1;
            $rs->address2         = $request->address2;
            $rs->address3         = $request->address3;
            $rs->place            = $request->place;
            
            $rs->phone_no         = $request->phone_no;
            $rs->mobile_no        = $request->mobile_no;
            $rs->email_id        = $request->email_id;
            $rs->website    = $request->website;

            $rs->save();

          DB::commit();
          return Response::json(array('rs' =>  $rs));       
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['rs' =>  null, 'message' => 'Record not added/updated successfully.'], 400);
        }
    }
}