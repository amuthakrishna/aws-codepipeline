<?php 
namespace App\Libraries;

use Session;
use Log;
use Config;

use Crypt;
use Validator;
use DateTimeZone;
use DateTime;

class AppUtils
{
    /*** iMedDoc public functions.
    *
    * START
    *
    ***/
    //App Key Its very secured app_key ==> SWWLliEdY3xE20lFKlI3DU9d5TyPjD6r
    public static function encrypt($value)
    {
        return $encrypted = Crypt::encrypt($value);
    }

    public static function decrypt($value)
    {
        try {
            return $decrypted = Crypt::decrypt($value);
        } catch (DecryptException $e) {
            //
        }   
    }

    public static function decryptKey($id_key, $enc_id_key){
        $id = $id_key;

        if($id_key != $enc_id_key){
            //Get Decrypt Key
			
           $id = Cryption::decrypt($enc_id_key);

            if($id != $id_key){
                $id = 0;    
            }
        }else{
            //If any problem set default is 0.
            $id = 0;
        }
        return $id;
    }

    public static function filterByDoctor($query, $table, $field_name = 'doctor_id')
    {
        if(Session::get('user')->super_admin == 1)
        {
            return $query;
        }else{
            $doctors = substr(Session::get('user')->shared_doctor, 1, -1);
            //return explode(",", $doctors);
            $filter_doctors = explode(",", $doctors);
            if(count($filter_doctors) > 0)
            {
                //$query->whereIn($table.'.'.$field_name, $filter_doctors);

                if($table == 'patients')
                {
                    //Old code is below 09-06-2016
                    //$query->orWhere(function($query) use($doctors, $table, $field_name, $filter_doctors)
                     $query->where(function($query) use($doctors, $table, $field_name, $filter_doctors)
                     {
                        $query->whereIn($table.'.'.$field_name, $filter_doctors);

                        $filter_string = "";
                        $filter_doctors = explode(",", $doctors);
                        for ($i=0; $i < count($filter_doctors); $i++) { 
                            $filter_string = $filter_doctors[$i].'|';
                        }
                        $filter_string = $filter_string.'0';
                        $query->orWhereRaw('CONCAT(",", shared_doctor, ",") REGEXP ",('.$filter_string.'),"');
                     });
                }else{
                    $query->whereIn($table.'.'.$field_name, $filter_doctors);
                }

                return $query;
            }
        }
    }

    public static function formatMoney($value, $currencyId = false)
    {
        // if (!$currencyId) {
        //     $currencyId = Session::get(SESSION_CURRENCY, DEFAULT_CURRENCY);
        // }

        // foreach (Cache::get('currencies') as $currency) {
        //     if ($currency->id == $currencyId) {
        //         break;
        //     }
        // }

        // if (!$currency) {
        //     $currency = Currency::find(1);
        // }

        // Cache::add('currency', $currency, DEFAULT_QUERY_CACHE);

        // return $currency->symbol.number_format($value, $currency->precision, $currency->decimal_separator, $currency->thousand_separator);
        return number_format($value, 2, ".", ",");
    }
    

    public static function fromSqlDate($date, $formatResult = true, $offset_value = 0)
    {
        if (!$date || $date == '0000-00-00') {
            return null;
        }

        //24/05/2016  two lines comment
        $timezone = Session::get('timezone', Config::get('kmm.constants.DEFAULT_TIMEZONE'));
        date_default_timezone_set($timezone);

        return  date(Session::get('date_format', "d-m-Y"),strtotime($date)); 
        //return  date('d-m-Y',strtotime($date)); 
    }

    public static function toSqlDate($date, $formatResult = true, $offset_value = 0)
    {
        if (!$date || $date == '0000-00-00') {
            return null;
        }
        //return  date('Y-m-d',strtotime($date));
        //echo date('Y-m-d', strtotime($Date. ' + 1 days'));
        //$timestamp = strtotime($date); - ($offset_value*60);
        $timestamp = strtotime($date);// - ($offset_value*60);
        // if($offset_value > 0)
        // {
        //     $timestamp = strtotime($date) - (1*1);
        // }else{
        //     $timestamp = strtotime($date) - (0*1);
        // }
        // if($offset_value > 0)        
        // {
        //     $timestamp = strtotime($date. ' + 1 da') - ($offset_value*60);
        // }

        $result = date("Y-m-d", $timestamp);

        $timezone = Session::get('timezone', Config::get('kmm.constants.DEFAULT_TIMEZONE'));
        date_default_timezone_set($timezone);

        // $now = new DateTime();
        // $timestamp = strtotime($date) + ($now->getOffset());
        // $result = date("Y-m-d", $timestamp);
        return  date('Y-m-d',strtotime($result));
    } 

    public static function toSqlDate1($date, $formatResult = true, $offset_value = 0)
    {
        if (!$date || $date == '0000-00-00') {
            return null;
        }

        $timestamp = strtotime($date) - ($offset_value*60);
        $date = date("Y-m-d H:i:s", $timestamp);

        //24/05/2016  two lines comment
        $timezone = Session::get('timezone', Config::get('kmm.constants.DEFAULT_TIMEZONE'));
        date_default_timezone_set($timezone);
        
        return  date('Y-m-d',strtotime($date));

        // $timestamp = (gmdate( "U", date('U',strtotime($date)))) - ($offset_value*60);
        // dd($offset_value*60);
        // dd($timestamp);
        // $date = date("Y-m-d H:i:s", $timestamp);
        // dd($date);

//         if (!$date) {
//             return;
//         }

// // $dates = [];
// //     $month = '';

// //     for ($i=1; $i <= 12; $i++) {
// //         $month = DateTime::createFromFormat('Y-n-d', date('Y')."-$i-".date('d'))->format('F');;
// //         dd($month);
// //         $dates[$i] = $month;
// //     }

// //     dd($dates);


//         $timezone = Session::get('timezone', Config::get('kmm.constants.DEFAULT_TIMEZONE'));

//         date_default_timezone_set($timezone);
//         echo date('Y-m-d',strtotime($date)); 
//         dd('a');

//         $format = 'Y-m-d';//Session::get(SESSION_DATE_FORMAT, DEFAULT_DATE_FORMAT);

//         $dateTime = DateTime::createFromFormat($format, strtotime($date));
//         dd($dateTime);

//         return $formatResult ? $dateTime->format('Y-m-d') : $dateTime;
    }

    public static function toSqlTime($date, $formatResult = true, $offset_value = 0)
    {
        //$timestamp = strtotime($date) - ($offset_value*60);
        //$result = date("Y-m-d H:i:s", $timestamp);

        $timezone = Session::get('timezone', Config::get('kmm.constants.DEFAULT_TIMEZONE'));

        date_default_timezone_set($timezone);

        $now = new DateTime();
        //$timestamp = strtotime($result) - ($now->getOffset());
        $timestamp = strtotime($date) - ($now->getOffset());
        $result = date("Y-m-d H:i:s", $timestamp);

        return  date('Y-m-d H:i:s',strtotime($result));
    }    

    public static function toSqlTime_HH_MM($date, $formatResult = true)
    {
        $timezone = Session::get('timezone', Config::get('kmm.constants.DEFAULT_TIMEZONE'));

        date_default_timezone_set($timezone);
        
        return  date('H:i',strtotime($date));
    }    

    public static function searchIndex($request, $query)
    {
        if($request->is_search && $request->is_search == 1)
        {
            if($request->search != "")
            {
                /*Log::info($request->search);*/
                $search = $request->search;
                if($request->dataType == 'date'){
                    $date = str_replace("-","/",$search);    
                    //$query->where($request->searchField, 'like', static::toSqlDate($date, true, $request->offset_value)); 
                    // 24-05-2017 $query->whereDate($request->searchField, '=', static::toSqlDate($date, true, $request->
                    //offset_value)); 
                    $query->whereDate($request->searchField, '=', $date); 
                    //$q->whereDate('created_at', '=', date('Y-m-d'));
                    /*Log::info("Test Date : ".static::toSqlDate($date, true, $request->offset_value));*/
                }else if($request->dataType == 'int'){
                    $query->where($request->searchField, '=', $search); 
                }else if($request->dataType == 'str'){
                    //Belowe is old code
                    //$query->where($request->searchField, 'like', '%'.$search.'%'); 
                        
                    //Belowe is new code . 08-07-2016
                     $query->where(function($query) use($search, $request)
                     {
                        $filter_values = explode(" ", $search);

                        for ($i=0; $i < count($filter_values); $i++) { 
                            //$query->orWhere($request->searchField, 'like', '%'.$filter_values[$i].'%'); 
                            if($request->from == 'trial_balance'){
                                $query->where($request->searchField, 'like', $filter_values[$i].'%'); 
                            }else{
                                $query->where($request->searchField, 'like', $filter_values[$i].'%'); 
                            }
                            
                        }
                     });
                }
                // else if($request->dataType == 'str-r')//String random
                // {
                //     //Belowe is new code . 08-07-2016
                //      $query->where(function($query) use($search, $request)
                //      {
                //         $filter_values = explode(" ", $search);
                //         for ($i=0; $i < count($filter_values); $i++) { 
                //             $query->orWhere($request->searchField, 'like', '%'.$filter_values[$i].'%'); 
                //         }
                //      });
                // }
            }
        }             
        
        return $query;
    }

    /**
     * This validation check other actions like delete , archive, pdf, scan, extra.
     *
     * @param  $data from another method
     * @return \Illuminate\Http\Response
     */
    public static function validationOthers($data)
    {
       // create the validation rules ------------------------
        $rules = array(
            'id'                => 'required',
            //'enc_id'            => 'required',
        );

      $messages = [
            'id.required'        => 'You cant leave id field empty.',
            //'enc_id.required'    => 'You cant leave encrypt id field empty.',
        ];
        return $validator = Validator::make($data, $rules, $messages);
    }    

    public static function validationArchive($data)
    {
       // create the validation rules ------------------------
        $rules = array(
            'id'                => 'required',
//            'enc_id'            => 'required',
            'is_archive'        => 'required|digits_between:0,1',
        );

        $messages = [
            'id.required'               => 'You cant leave id field empty.',
//            'enc_id.required'           => 'You cant leave encrypt id field empty.',
            'is_archive.required'       => 'You cant leave archive field empty.',
            'is_archive.digits_between' => 'Archive field accept only 0 or 1.',
        ];

        return $validator = Validator::make($data, $rules, $messages);
    }    
    /*** iMedDoc public functions.
    *
    * END
    *
    ***/

    public static function aaa()
    {
        // //phpinfo();
        // ini_set("display_errors", true);
        // require_once app_path().'/Libraries/Spreadsheet/Excel/Writer.php';

        // App::make($controller)
        // // We give the path to our file here
        // $workbook = App::make(Spreadsheet_Excel_Writer());//new \Spreadsheet_Excel_Writer('test.xls');

        // $worksheet =& $workbook->addWorksheet('My first worksheet');

        // $worksheet->write(0, 0, 'Name');
        // $worksheet->write(0, 1, 'Age');
        // $worksheet->write(1, 0, 'John Smith');
        // $worksheet->write(1, 1, 30);
        // $worksheet->write(2, 0, 'Johann Schmidt');
        // $worksheet->write(2, 1, 31);
        // $worksheet->write(3, 0, 'Juan Herrera');
        // $worksheet->write(3, 1, 32);

        // // We still need to explicitly close the workbook
        // $workbook->close();

    }
	
	public static function get_current_date($format='d-m-Y H:i:s')
	{
		 $timezone = Session::get('timezone', Config::get('kmm.constants.DEFAULT_TIMEZONE'));
         date_default_timezone_set($timezone);
		 return  date($format);
	}
}

