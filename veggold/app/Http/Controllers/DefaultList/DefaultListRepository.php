<?php

namespace App\Http\Controllers\DefaultList;

use App;
use DB;
use URL;
use Response;
use Config;
use Session;
use Log;

use App\Libraries\AppUtils;
use App\Libraries\AppStorage;

//Models
use App\Models\AccountType;
use App\Models\CashCreditType;
use App\Models\Unit;
use App\Models\CreditDebitType;
use App\Models\UserEditDetail;
use App\Models\TenantDetail;
use App\Models\CoverNote;

use SoapClient;

use GuzzleHttp\Client;

class DefaultListRepository
{
    /**
     * Get all of the data for Select2 List Box or List Box.
     *
     * @param  int/string id ex: 1 or (1,2,3)
     * @return JSON response
     */


    public function getTenantDetail(){
        $data       =  TenantDetail::first();
        return $data;
    }

    public function accountTypeDropDownList(){
        $data       =  AccountType::orderBy('name')->get();
        return $data;
    }

    public function unitDropDownList(){
        $data       =  Unit::orderBy('name')->get();
        return $data;
    }

    public function crDrDropDownList(){
        $data       =  CreditDebitType::orderBy('name')->get();
        return $data;
    }

    public function cashCreditTypeDropDownList(){
        $data       =  CashCreditType::orderBy('name')->get();
        return $data;
    }

    public function userEditDropDownList(){
        $data       =  UserEditDetail::orderBy('name')->get();
        return $data;
    }

    public function unitValueTypeDownList(){
        $data       =  array(array('id'=>1, 'name'=>'Kgs'), 
                             array('id'=>2, 'name'=>'Nos')
                        );
        return $data;
    }

    public function doLoadCoverNoteList(){

        $fields = array('cover_notes.id', 'cover_notes.id as item_id', 'cover_notes.name',DB::raw('0 as bags'), DB::raw('0.00 as freight') ,DB::raw('0.00 as value'));

        $data       =  CoverNote::orderBy('id')->get($fields);
        return $data;
    }


    public function userPermissionModuleList(){
        $id=0;
        $data       =   array(

                        array('id'=>$id++, 'main_module_id'=>'transaction', 'module_id'=>'farmer_bill', 'page_id'=>'transaction.farmer_bill', 'module_name'=>'Purchase/Farmer Bill', 'visible'=>'Y', 'all'=>'Y', 'insert_allowed'=>'Y', 'update_allowed'=>'Y', 'delete_allowed'=>'Y', 'find_allowed'=>'Y', 'view_allowed'=>'Y', 'print_allowed'=>'Y', 'bulk_print_allowed'=>'Y'), 

                        array('id'=>$id++, 'main_module_id'=>'transaction', 'module_id'=>'customer_bill', 'page_id'=>'transaction.customer_bill', 'module_name'=>'Sales', 'visible'=>'Y', 'all'=>'Y', 'insert_allowed'=>'Y', 'update_allowed'=>'Y', 'delete_allowed'=>'Y', 'find_allowed'=>'Y', 'view_allowed'=>'Y', 'print_allowed'=>'Y', 'bulk_print_allowed'=>'Y'), 

                        array('id'=>$id++, 'main_module_id'=>'transaction', 'module_id'=>'consignment_invoice', 'page_id'=>'transaction.consignment_invoice', 'module_name'=>'Consignment Invoice', 'visible'=>'Y', 'all'=>'Y', 'insert_allowed'=>'Y', 'update_allowed'=>'Y', 'delete_allowed'=>'Y', 'find_allowed'=>'Y', 'view_allowed'=>'Y', 'print_allowed'=>'Y', 'bulk_print_allowed'=>'Y'),

                        array('id'=>$id++, 'main_module_id'=>'transaction', 'module_id'=>'lorry_invoice', 'page_id'=>'transaction.lorry_invoice', 'module_name'=>'Lorry Invoice', 'visible'=>'Y', 'all'=>'Y', 'insert_allowed'=>'Y', 'update_allowed'=>'Y', 'delete_allowed'=>'Y', 'find_allowed'=>'Y', 'view_allowed'=>'Y', 'print_allowed'=>'Y', 'bulk_print_allowed'=>'Y'),

                        array('id'=>$id++, 'main_module_id'=>'transaction', 'module_id'=>'payment', 'page_id'=>'transaction.payment', 'module_name'=>'Payment', 'visible'=>'Y', 'all'=>'Y', 'insert_allowed'=>'Y', 'update_allowed'=>'Y', 'delete_allowed'=>'Y', 'find_allowed'=>'Y', 'view_allowed'=>'Y', 'print_allowed'=>'Y', 'bulk_print_allowed'=>'Y'), 

                        array('id'=>$id++, 'main_module_id'=>'transaction', 'module_id'=>'receipt', 'page_id'=>'transaction.receipt', 'module_name'=>'Receipt', 'visible'=>'Y', 'all'=>'Y', 'insert_allowed'=>'Y', 'update_allowed'=>'Y', 'delete_allowed'=>'Y', 'find_allowed'=>'Y', 'view_allowed'=>'Y', 'print_allowed'=>'Y', 'bulk_print_allowed'=>'Y'), 

                        array('id'=>$id++, 'main_module_id'=>'transaction', 'module_id'=>'journal', 'page_id'=>'transaction.journal', 'module_name'=>'Journal', 'visible'=>'Y', 'all'=>'Y', 'insert_allowed'=>'Y', 'update_allowed'=>'Y', 'delete_allowed'=>'Y', 'find_allowed'=>'Y', 'view_allowed'=>'Y', 'print_allowed'=>'Y', 'bulk_print_allowed'=>'Y'), 

                        array('id'=>$id++, 'main_module_id'=>'transaction', 'module_id'=>'update_price', 'page_id'=>'transaction.update_price', 'module_name'=>'Update Price', 'visible'=>'Y', 'all'=>'Y', 'insert_allowed'=>'N', 'update_allowed'=>'Y', 'delete_allowed'=>'N', 'find_allowed'=>'Y', 'view_allowed'=>'N', 'print_allowed'=>'N', 'bulk_print_allowed'=>'N'), 
                 
                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'farmer_bill', 'page_id'=>'enquiry.transaction_details.farmer_bill', 'module_name'=>'Purchase /Farmer Bill', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'Y'), 

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'farmer_bill_detail', 'page_id'=>'enquiry.transaction_details.farmer_bill_detail', 'module_name'=>'Purchase / Farmer Bill Detail', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'Y'), 

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'farmer_bill_expense_detail', 'page_id'=>'enquiry.transaction_details.farmer_bill_expense_detail', 'module_name'=>'Farmer Bill Expense Detail', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'Y'), 

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'customer_bill', 'page_id'=>'enquiry.transaction_details.customer_bill', 'module_name'=>'Sales', 'visible'=>'Y', 'all'=>'Y','excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'Y'), 

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'customer_bill_detail', 'page_id'=>'enquiry.transaction_details.customer_bill_detail', 'module_name'=>'Sales Detail', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'Y'), 

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'customer_bill_expense_detail', 'page_id'=>'enquiry.transaction_details.customer_bill_expense_detail', 'module_name'=>'Sales Expense Detail', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'Y'), 

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'consignment_invoice', 'page_id'=>'enquiry.transaction_details.consignment_invoice', 'module_name'=>'Consignment Invoice', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'Y'), 

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'consignment_invoice_detail', 'page_id'=>'enquiry.transaction_details.consignment_invoice_detail', 'module_name'=>'Consignment Invoice Detail', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'Y'), 

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'consignment_invoice_expense_detail', 'page_id'=>'enquiry.transaction_details.consignment_invoice_expense_detail', 'module_name'=>'Consignment Invoice Expense Detail', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'Y'), 

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'lorry_invoice', 'page_id'=>'enquiry.transaction_details.lorry_invoice', 'module_name'=>'Lorry Invoice', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'Y'), 

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'customer_lorry_invoice_detail', 'page_id'=>'enquiry.transaction_details.customer_lorry_invoice_detail', 'module_name'=>'Customer Lorry Invoice Detail', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'Y'), 

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'supplier_lorry_invoice_detail', 'page_id'=>'enquiry.transaction_details.supplier_lorry_invoice_detail', 'module_name'=>'Supplier Lorry Invoice Detail', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'Y'), 

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'payment', 'page_id'=>'enquiry.account_details.payment', 'module_name'=>'Payment', 'visible'=>'Y', 'all'=>'Y','excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'Y'), 

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'receipt', 'page_id'=>'enquiry.account_details.receipt', 'module_name'=>'Receipt', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'Y'),  

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'journal', 'page_id'=>'enquiry.account_details.journal', 'module_name'=>'Journal', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'Y'), 
   

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'trial_balance', 'page_id'=>'enquiry.account_details.trial_balance', 'module_name'=>'Trial Balance', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'N'), 

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'trial_balance', 'page_id'=>'enquiry.account_details.trial_balance_detail', 'module_name'=>'Trial Balance Detail', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'N'), 

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'daily_statement', 'page_id'=>'enquiry.account_details.daily_statement', 'module_name'=>'Daily Statement', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'N'),

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'consolidated_customer', 'page_id'=>'enquiry.account_details.consolidated_customer', 'module_name'=>'Consolidated Customer', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'N'),

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'farmer_balance_list', 'page_id'=>'enquiry.account_details.farmer_balance_list', 'module_name'=>'Farmer Balance List', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'N'),

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'customer_balance_list', 'page_id'=>'enquiry.account_details.customer_balance_list', 'module_name'=>'Customer Balance List', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'N'),

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'customer_collection_list', 'page_id'=>'enquiry.account_details.customer_collection_list', 'module_name'=>'Customer Collection List', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'N'),

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'customer_weekly_statement', 'page_id'=>'enquiry.account_details.customer_weekly_statement', 'module_name'=>'Customer Weekly Statement', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'N'),

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'agent_weekly_statement', 'page_id'=>'enquiry.account_details.agent_weekly_statement', 'module_name'=>'Agent Weekly Statement', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'N'),

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'stock_report', 'page_id'=>'enquiry.stock_details.stock_report', 'module_name'=>'Stock Report', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'N'),

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'lot_stock_report', 'page_id'=>'enquiry.stock_details.lot_stock_report', 'module_name'=>'Lot Stock Report', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'N'),

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'vilasam_enquiry', 'page_id'=>'enquiry.stock_details.vilasam_enquiry', 'module_name'=>'Vilasam Enquiry', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'N'),

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'vilasam_sales_rate_wise_enquiry', 'page_id'=>'enquiry.stock_details.vilasam_sales_rate_wise_enquiry', 'module_name'=>'Vilasam Sales Rate Wise Enquiry', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'N'),

                        array('id'=>$id++, 'main_module_id'=>'enquiry', 'module_id'=>'consolidated_consignment_enquiry', 'page_id'=>'enquiry.stock_details.consolidated_consignment_enquiry', 'module_name'=>'Consolidated Consignment Enquiry', 'visible'=>'Y', 'all'=>'Y', 'excel_allowed'=>'Y', 'print_allowed'=>'Y', 'update_allowed'=>'N'),

                        array('id'=>$id++, 'main_module_id'=>'setting', 'module_id'=>'company', 'page_id'=>'master.company', 'module_name'=>'Company', 'visible'=>'Y', 'all'=>'Y', 'insert_allowed'=>'Y', 'update_allowed'=>'Y', 'delete_allowed'=>'N', 'view_allowed'=>'Y', 'print_allowed'=>'Y', 'archive_allowed'=>'Y'),


                        array('id'=>$id++, 'main_module_id'=>'setting', 'module_id'=>'item', 'page_id'=>'master.item', 'module_name'=>'Item', 'visible'=>'Y', 'all'=>'Y', 'insert_allowed'=>'Y', 'update_allowed'=>'Y', 'delete_allowed'=>'Y', 'view_allowed'=>'Y', 'archive_allowed'=>'Y'), 

                        array('id'=>$id++, 'main_module_id'=>'setting', 'module_id'=>'group', 'page_id'=>'master.group', 'module_name'=>'Group', 'visible'=>'Y', 'all'=>'Y', 'insert_allowed'=>'Y', 'update_allowed'=>'Y', 'delete_allowed'=>'Y', 'view_allowed'=>'Y', 'archive_allowed'=>'Y'),

                        array('id'=>$id++, 'main_module_id'=>'setting', 'module_id'=>'bill_group', 'page_id'=>'master.bill_group', 'module_name'=>'Bill Group', 'visible'=>'Y', 'all'=>'Y', 'insert_allowed'=>'Y', 'update_allowed'=>'Y', 'delete_allowed'=>'Y', 'view_allowed'=>'Y', 'archive_allowed'=>'Y'),

                        array('id'=>$id++, 'main_module_id'=>'setting', 'module_id'=>'ledger', 'page_id'=>'master.ledger', 'module_name'=>'Ledger', 'visible'=>'Y', 'all'=>'Y', 'insert_allowed'=>'Y', 'update_allowed'=>'Y', 'delete_allowed'=>'Y', 'view_allowed'=>'Y', 'archive_allowed'=>'Y'),

                        array('id'=>$id++, 'main_module_id'=>'setting', 'module_id'=>'general_setting', 'page_id'=>'master.general_setting', 'module_name'=>'General Setting', 'visible'=>'Y', 'all'=>'Y', 'insert_allowed'=>'N', 'update_allowed'=>'Y', 'delete_allowed'=>'N', 'view_allowed'=>'N', 'archive_allowed'=>'N'), 

                        array('id'=>$id++, 'main_module_id'=>'setting', 'module_id'=>'user_permission', 'page_id'=>'master.user_details.user_permission', 'module_name'=>'User Permissions', 'visible'=>'Y', 'all'=>'Y', 'insert_allowed'=>'Y', 'update_allowed'=>'Y', 'delete_allowed'=>'Y', 'view_allowed'=>'Y', 'archive_allowed'=>'Y'), 
                        array('id'=>$id++, 'main_module_id'=>'setting', 'module_id'=>'user', 'page_id'=>'master.user_details.user', 'module_name'=>'Users', 'visible'=>'Y', 'all'=>'Y', 'insert_allowed'=>'Y', 'update_allowed'=>'Y', 'delete_allowed'=>'Y', 'view_allowed'=>'Y', 'archive_allowed'=>'Y'), 


                        array('id'=>$id++, 'main_module_id'=>'top_menu', 'module_id'=>'top_menu', 'page_id'=>'top_menu', 'module_name'=>'Top Menu', 'top_menu_transaction'=>'Y', 'top_menu_enquiry'=>'Y', 'top_menu_setting'=>'Y'), 

                        );
        return $data;
    }

    public function proofDropDownList(){
        // $data       =  array(array('id'=>1, 'name'=>'Aadhaar Card'), 
        //                      array('id'=>2, 'name'=>'Pan Card'),
        //                      array('id'=>3, 'name'=>'Driving Licence'),
        //                      array('id'=>4, 'name'=>'Passport'),
        //                      array('id'=>5, 'name'=>'Smart Card(Ration Card)'),
        //                      array('id'=>6, 'name'=>'Others'),
        //                 );
        $data       =  Proof::orderBy('name')->get();
        return $data;
    }

    public function serviceTypeDropDownList(){
        $data       =  ServiceType::whereNotIn('id',[1])->orderBy('name')->get();
        return $data;
    }

    public function contactTypeDropDownList(){
        $data       =  ContactType::whereNotIn('id',[1])->orderBy('name')->get();
        return $data;
    }

    public function titleDropDownList(){
        $data       =  Title::whereNotIn('id',[1])->orderBy('order_by')->orderBy('name')->get();
        return $data;
    }

    public function getTenantBucketPath($data)
    {
        $file_path = AppStorage::getUrlAddress($data->file_path);        

        return $file_path;
    }

    public function guzzlePost($url, $data)
    {
        try{
            $client = new \GuzzleHttp\Client();
            //Get which environment and server
            $response = $client->post(
                $url,
                array(
                    'body' => $data
                )
            );

            $result = $response->getBody()->getContents();

            return $result;
        } catch (\GuzzleHttp\Exception\ClientException $e) {
            echo 'Caught response: ' . $e->getResponse()->getStatusCode();
            return Response::json(array("error"=>1));
        }
    }

    private function createTokenForTable($token, $data){
        $rs = new Token;

        $rs->module         = $data['module'];
        $rs->form           = $data['form'];
        $rs->patient_id     = isset($data['patient_id']) ? $data['patient_id'] : 0;

        $document_id        = AppUtils::decryptKey($data['id'], $data['enc_id']);
        
        $rs->document_id    = $document_id;
        $rs->token          = $token;
        $rs->extension      = "";
        $rs->status         = 1;

        $rs->save();
    }

    public function createToken()
    {
        $token1 = str_random(32);
        $token2 = str_random(32);
        $token3 = str_random(32);
        $uniqid1 = uniqid();
        $uniqid2 = uniqid();

        $token = $token3.$uniqid2.$token1.$uniqid1.$token2;
        return $token;
    }

    public function getUrlAddress(){
        $data = URL::to('/');
        return $data;
    }

    public function getUrlAddress1()
    {
        $storage = env('APP_STORAGE', 'local');//'local' or 's3',

        $getConfiguration = Config::get('kmm.storage');

        switch ($storage) {
            case 's3':
                $config = $getConfiguration['s3'];

                $fileUrl = $config['cloudfront-url'];//$this->aws($config['cloudfront-url'], $config);
                break;
            case 'local':
                $fileUrl = URL::to('/');
                break;
        }

        return $fileUrl;
    }

    public function getExpiryDetail()
    {
        $storage = env('APP_STORAGE', 'local');//'local' or 's3',

        $getConfiguration = Config::get('kmm.storage');

        switch ($storage) {
            case 's3':
                $config = $getConfiguration['s3'];

                $fileUrl = $this->aws('', $config);
                break;
            case 'local':
                $fileUrl = "";
                break;
        }

        return $fileUrl;
    }

    public function aws($resource, $config)
    {
        $keyPairId = $config['key-pair-id'];

        $timeout = $config['timeout'];

        $expires = time() + $timeout;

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
        //$url = $resource.'?Expires='.$expires.'&Signature='.$signature.'&Key-Pair-Id='.$keyPairId;
        $url = '?Expires='.$expires.'&Signature='.$signature.'&Key-Pair-Id='.$keyPairId;
        
        return $url;
    }
    
    private function xml_escape($s)
    {
        $s = html_entity_decode($s, ENT_QUOTES, 'UTF-8');
        $s = htmlspecialchars($s, ENT_QUOTES, 'UTF-8', false);
        return $s;
    }

    private function seo_friendly_url($string){
        $string = str_replace(array('[\', \']'), '', $string);
        $string = preg_replace('/\[.*\]/U', '', $string);
        $string = preg_replace('/&(amp;)?#?[a-z0-9]+;/i', '-', $string);
        $string = htmlentities($string, ENT_COMPAT, 'utf-8');
        $string = preg_replace('/&([a-z])(acute|uml|circ|grave|ring|cedil|slash|tilde|caron|lig|quot|rsquo);/i', '\\1', $string );
        $string = preg_replace(array('/[^a-z0-9]/i', '/[-]+/') , '-', $string);
        return trim($string, '-');// strtolower(trim($string, '-'));
    }

    public function getConversionServer()
    {
        $storage = env('APP_STORAGE', 'local');//'local' or 's3',

        $cs = "";

        switch ($storage) {
            case 'local':
                $cs = Config::get('kmm.conversion_server_local');
                break;
            case 's3':
                $cs = Config::get('kmm.conversion_server_production');
                break;
        }
        return $cs;
    }
	
	
	public function getMailServer()
    {
        $url = Config::get('kmm.imap_mail_server.local');
        if(env('APP_ENV', 'local') != 'local')
        {
            $url = Config::get('kmm.imap_mail_server.production');
        }
		
		$process_file = $url.Config::get('kmm.imap_mail_server.process_file');
		
		$mailServer = array('url'=>$url, 'process_file'=>$process_file);
		return $mailServer;
	}
	
	public function getRCUBEMailServer()
    {
        $url = Config::get('kmm.rcube_mail_server.local');
        if(env('APP_ENV', 'local') != 'local')
        {
            $url = Config::get('kmm.rcube_mail_server.production');
        }
		
		$mailServer = array('url'=>$url);
		return $mailServer;
	}
}