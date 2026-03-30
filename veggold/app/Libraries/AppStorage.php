<?php namespace App\Libraries;

use Storage;
use Response;
use URL;
use Config;
use Log;
use File;
use Session;
use ZipArchive;
use date;
use Anouar\Fpdf\PDFview;

class AppStorage
{
    public static $rootFolder               = "/data/";
    public static $forAvatarFolder          = "/avatar/";
    public static $forTemplateFolder        = "/templates/";
    public static $forTempFilesFolder       = "/tmp/";

    public static $forExportFolder                  = "/exports/";

    public static function saveFile($file_save_path, $file_ext, $id, $contents)
    {
        $tenant_name = '';   //dms
        $dest = static::$rootFolder.$tenant_name.$file_save_path.$id.'.'.$file_ext;

        $data = Storage::disk(env('APP_STORAGE', 'local'))->put($dest, $contents);
        
        return $dest;//$data;
    }
    
    public static function getFile($file_save_path)
    {
        $tenant_name = '';   //dms

        $dest = static::$rootFolder.$tenant_name.$file_save_path;
        $file_path = static::getUrlAddress($dest, 0); //Include Unique ID

        return $file_path;
    }

    public static function deleteFile($file_save_path)
    {
        $tenant_name = '';   //dms

        $dest = static::$rootFolder.$tenant_name.$file_save_path;

        $exists = Storage::disk(env('APP_STORAGE', 'local'))->has($dest);
        if($exists){
            return Storage::disk(env('APP_STORAGE', 'local'))->delete($dest);
        }
        return false;
    }

    public static function deleteAllFile($file_save_path)
    {
        $tenant_name = '';   //dms

        $dest = static::$rootFolder.$tenant_name.$file_save_path;

        $exists = Storage::disk(env('APP_STORAGE', 'local'))->has($dest);
        if($exists){
             return Storage::disk(env('APP_STORAGE', 'local'))->deleteDirectory($dest);            
        }
        return false;
    }

    public static function saveTempFolderExport($module, $tenant_name, $name, $contents){
        $ext= ".xls";
        $session_id= Session::getId();
        if($module == 'EXPORT')
        {
            $dest = static::$rootFolder.$tenant_name.static::$forTempFilesFolder.$session_id.'/'.uniqid().static::$forExportFolder.$name.$ext;
            
            $delete_operation = static::DeleteFile($dest);

            Storage::disk(env('APP_STORAGE', 'local'))->put($dest, $contents);
    
            $file_path = static::getUrlAddress($dest);
            
            return $file_path;
        }
    }

    public static function saveTempFolderPDF($folderName, $contents){
        $tenant_name = Session::get('db_name');
        $ext= ".pdf";
        $session_id= Session::getId();

        $prefix = static::$rootFolder.$tenant_name.static::$forTempFilesFolder.$session_id.'/';
        $dest = $prefix.$folderName.'/'.uniqid().'/'.$folderName.$ext;

        $delete_operation = static::DeleteFile($prefix);

        Storage::disk(env('APP_STORAGE', 'local'))->put($dest, $contents);

        $file_path = static::getUrlAddress($dest);
        
       // return $file_path;
       return array('file_path'=>$file_path, 'tenant_path'=>$dest);
    }

    public static function mergeBulkPDFFiles($detail_value, $folderName){

        $tenant_name = Session::get('db_name');
        $ext= ".pdf";
        $session_id= Session::getId();

        $prefix = static::$rootFolder.$tenant_name.static::$forTempFilesFolder.$session_id.'/'.$folderName.'/'.uniqid().'/';
        $dest = $prefix.'combined'.$ext;
        
        $exists = Storage::disk(env('APP_STORAGE', 'local'))->has($prefix);

        if(!$exists){
            Storage::disk(env('APP_STORAGE', 'local'))->makeDirectory($prefix);
        }

        $delete_operation = static::DeleteFile($prefix);

        $string = implode(',', $detail_value);

        $path = str_replace( ',', ' ', $string);
            
        exec("pdftk $path cat output ".public_path()."$dest");   

        $file_path = static::getUrlAddress($dest);

        return array('file_path'=>$file_path, 'tenant_path'=>$dest);
    }
    
    public static function uploadAvatarFile($id, $tenant_name, $contents, $ext){
        $dest = static::$rootFolder.$tenant_name.static::$forAvatarFolder.$id.'.'.$ext;

        // $mv_folder  = static::getMoveFolderName($id);//'backup/'.$data->document_id.'/'.date("Y-m-d h-i-s").'-'.uniqid().'/';
        // $move       = static::$rootFolder.$tenant_name.static::$forTemplateFolder.$mv_folder.$id.'.doc';

        $exists = Storage::disk(env('APP_STORAGE', 'local'))->has($dest);
        if($exists){
            Storage::disk(env('APP_STORAGE', 'local'))->delete($dest);
            //Storage::disk(env('APP_STORAGE', 'local'))->move($dest, $move);
        }

        $data = Storage::disk(env('APP_STORAGE', 'local'))->put($dest, $contents);
        
        //return $data;
        return $dest;
        //Storage::disk(env('APP_STORAGE', 'local'))->setVisibility($dest, 'public');
    }

    public static function getAvatarFilePath($path)
    {
        $exists = Storage::disk(env('APP_STORAGE', 'local'))->has($path);
        if($exists)
        {
            return static::getUrlAddress($path);
        }else{
            return 'assets/images/default-user.png';
        }
    }
        
    public static function getUrlAddress($file_path,  $include_unique_id = 1, $manual_time = 0, $manual_timeout = 0)
    {
        $file_path = str_replace("//", "/", $file_path);
        
        $stoage = env('APP_STORAGE', 'local');//'local' or 's3',

        $getConfiguration = Config::get('appconfig.storage');

        switch ($stoage) {
            case 's3':
                $config = $getConfiguration['s3'];

                $fileUrl = static::aws($config['cloudfront-url'].$file_path, $config, $manual_time, $manual_timeout);
                //$fileUrl = $config['cloudfront-url'];//$this->aws($config['cloudfront-url'], $config);
                break;
            case 'local':
                $fileUrl = URL::to('/').$file_path;
                if($include_unique_id == 1)
                {
                    $fileUrl = URL::to('/').$file_path.'?'.uniqid();
                }
                break;
        }

        return $fileUrl;
    }

    public static function getConversionServer()
    {
        $storage = env('APP_STORAGE', 'local');//'local' or 's3',

        $cs = "";

        switch ($storage) {
            case 'local':
                $cs = Config::get('appconfig.conversion_server_local');
                break;
            case 's3':
                $cs = Config::get('appconfig.conversion_server_production');
                break;
        }
        return $cs;
    }

    // public function gtExpiryDetail()
    // {
    //     $stoage = env('APP_STORAGE', 'local');//'local' or 's3',

    //     $getConfiguration = Config::get('appconfig.storage');

    //     switch ($stoage) {
    //         case 's3':
    //             $config = $getConfiguration['s3'];

    //             $fileUrl = $this->aws('', $config);
    //             break;
    //         case 'local':
    //             $fileUrl = "";
    //             break;
    //     }

    //     return $fileUrl;
    // }

    public static function aws($resource, $config, $manual_time = 0, $manual_timeout = 2222)
    {
        $keyPairId = $config['key-pair-id'];

        $timeout = $config['timeout'];

        if($manual_time == 0)
        {
            $expires = time() + $timeout;
        }else{
            $expires = time() + $manual_timeout;
        }

        $policy = '{"Statement":[{"Resource":"'.$resource.'","Condition":{"DateLessThan":{"AWS:EpochTime":'.$expires.'}}}]}';
        
        $key_path = base_path($config['private-key']);
        $priv_key = file_get_contents($key_path);

        //$priv_key = file_get_contents(app_path() . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . $config['private-key']);

        //Create the private key
        $key = openssl_get_privatekey($priv_key);
        if(!$key)
        {
            echo "<p>Failed to load private key!</p>";
            return;
        }
     
        //Sign the policy with the private key
        if(!openssl_sign($policy, $signed_policy, $key))
        {
            echo '<p>Failed to sign policy: '.openssl_error_string().'</p>';
            return;
        }
        
        //Create url safe signed policy
        $base64_signed_policy = base64_encode($signed_policy);
        $signature = strtr($base64_signed_policy, '+=/', '-_~'); 

        //Construct the URL
        $url = $resource.'?Expires='.$expires.'&Signature='.$signature.'&Key-Pair-Id='.$keyPairId;
        //$url = '?Expires='.$expires.'&Signature='.$signature.'&Key-Pair-Id='.$keyPairId;
        
        return $url;
    }

    public static function createPath($path){
        if (!file_exists($path)) {
            File::makeDirectory($path, $mode = 0777, true, true);
        }
    }    

    //The below function is clear all local cache files.
    public static function local_LogOut()
    {
        $session_id     = Session::getId();
        $tenant_name    = Session::get("db_name");

        $dest = static::$rootFolder.$tenant_name.static::$forTempFilesFolder.$session_id."/";

        //Check the file is existing. If the file is exist then delete first. and create
        $exists = Storage::disk(env('local', 'local'))->has($dest);
        if($exists){
            $success = Storage::disk(env('local', 'local'))->deleteDirectory($dest);            
        }

        return "Success";
    }

    //The below function is clear all aws cloud cache files.
    public static function logOut()
    {
        $session_id     = Session::getId();
        $tenant_name    = Session::get("db_name");

        $dest = static::$rootFolder.$tenant_name.static::$forTempFilesFolder.$session_id."/";

        //Check the file is existing. If the file is exist then delete first. and create
        $exists = Storage::disk(env('APP_STORAGE', 'local'))->has($dest);
        if($exists){
            $success = Storage::disk(env('APP_STORAGE', 'local'))->deleteDirectory($dest);            
        }

        return "Success";
    }
}