<?php

namespace App\Http\Controllers\Payment;

use DB;
use Response;
use App;
use Session;
use Exception;
use Config;

use Excel;

use App\Libraries\AppUtils;
use App\Libraries\AppStorage;

//Models
use App\Models\Payment;
use App\Models\TenantDetail;
use App\Models\Company;
use App\Models\GeneralSetting;

use App\Http\Controllers\DefaultList\DefaultListRepository;

use App\Http\Controllers\DayBook\DayBookRepository;

use App\Http\Controllers\GeneralSetting\GeneralSettingRepository;

use App\Http\Controllers\Ledger\LedgerRepository;

class PaymentRepository
{

    protected $defaultListRepo;
    protected $dayBookRepo;
    private $transaction_type;
    private $transaction_name;

    protected $generalSettingRepo;

    protected $ledgerRepo;

    public function __construct(DefaultListRepository $defaultListRepo, DayBookRepository $dayBookRepo, GeneralSettingRepository $generalSettingRepo, LedgerRepository $ledgerRepo)
    {
        $this->defaultListRepo      = $defaultListRepo;

        $this->dayBookRepo      = $dayBookRepo;

        $this->generalSettingRepo      = $generalSettingRepo;

        $this->ledgerRepo      = $ledgerRepo;

        $this->transaction_type = "PAYMENT";
        $this->transaction_name = "PAYMENT";
    
}
    public function index($request)
    {
        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $fields     = array('payments.id', 'payments.id as payment_id', 'payments.payment_date', 'payments.payment_date as transaction_date', 'payments.from_ledger_id', 'from_ledgers.name as from_ledger', 'payments.to_ledger_id', 'to_ledgers.name as to_ledger', 'payments.amount', 'payments.nett_amount', 'payments.farmer_bill_id', DB::raw('true as setActive'),  DB::raw('true as max_id'));
        
        $query      = Payment::leftjoin('ledgers as from_ledgers','from_ledgers.id', '=', 'payments.from_ledger_id')
                                ->leftjoin('ledgers as to_ledgers','to_ledgers.id', '=', 'payments.to_ledger_id')
                                ->orderBy('payments.id', 'DESC')
                                ->orderBy('payments.payment_date', 'DESC');

        $query = $this->reportSearchCriteria($request, $query);
                                        
        $query = AppUtils::searchIndex($request, $query);

        //Here we take count of records for pagination in frontend html page
        $totalRows = collect($query->get($fields))->count();

        //Here we take record per page for html page
        if($request['type']['print_type'] != "bulk_print")
        {
            $query  = $query->skip($recordPerPage * ($curPage-1))
                            ->take($recordPerPage);
        }

        $result     = $query->get($fields);

        return array('index'         => $result,
                     'totalRows'     => $totalRows,
                  );       
    }

    public function loadPreFormData($id)
    {
        $fields     = array('payments.id', 'payments.payment_date', 'payments.from_ledger_id', 'from_ledgers.name as from_ledger', 'payments.to_ledger_id', 'to_ledgers.name as to_ledger', 'payments.amount', 'payments.nett_amount', 'payments.discount', 'payments.discount_amount', 'payments.remarks', 'payments.previous_balance',  'payments.closing_balance', DB::raw('true as setActive'));
        
        $query      = Payment::leftjoin('ledgers as from_ledgers','from_ledgers.id', '=', 'payments.from_ledger_id')
                                ->leftjoin('ledgers as to_ledgers','to_ledgers.id', '=', 'payments.to_ledger_id')
                                ->where('payments.id', $id);        
        
        $result     = $query->first($fields);

        if($id > 0)
        {
            $currentDate = date('Y-m-d');

            $from_array = array('current_date' => $currentDate , 'ledger' => $result['from_ledger_id']);
        
            $from =     $this->ledgerRepo->doListByClosingBalance($from_array);

            $to_array = array('current_date' => $currentDate , 'ledger' => $result['to_ledger_id']);
        
            $to =     $this->ledgerRepo->doListByClosingBalance($to_array);

            $result['from'] = $from[0]['closing_balance'];
            $result['to'] = $to[0]['closing_balance'];      

        }

        return $result;
    }

    public function store($request){
        $id = isset($request->id) ? $request->id : 0;

        $maxID = Payment::max('id');
        
        if($id > 0)
        {
            $maxID = Payment::where('id', '<', $id)->max('id');
        }

        $rsDetails = Payment::find($maxID);
        
        // if($rsDetails->payment_date >= $request->payment_date)
        // {
        //     return response()->json(['message' => 'date_lessthan'], 400);     
        // }

        DB::beginTransaction();
        try 
        {
            if ($id > 0 ) 
            {
                $rs = Payment::find($id);
                $rs->updated_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
            } 
            else 
            {               
                $rs = new Payment;
                $rs->created_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
            }

            $rs->payment_date       = $request->payment_date;
            $rs->from_ledger_id     = $request->from_ledger['id'];
            $rs->to_ledger_id       = isset($request->to_ledger['id']) ? $request->to_ledger['id'] : $request->to_ledger_id;
            $rs->amount             = $request->amount;
            $rs->nett_amount        = $request->nett_amount;
            $rs->discount           = $request->discount;
            $rs->discount_amount    = $request->discount_amount;
            $rs->previous_balance   = $request->previous_balance;
            $rs->closing_balance    = $request->closing_balance;
            $rs->remarks            = $request->remarks;

            $rs->save();

            if($id>0)
            {
                $this->dayBookRepo->dayBookDelete($this->transaction_name, $rs->id);
            }
            
//payment 
            $dataBookData = array();

            $dataBookData['transaction_id']   = $rs->id;
            $dataBookData['transaction_name'] = $this->transaction_name;
            $dataBookData['date']             = $rs->payment_date;
            $dataBookData['from_ledger_id']   = $rs->from_ledger_id;
            $dataBookData['to_ledger_id']     = $rs->to_ledger_id;
            $dataBookData['cash_credit']      = $rs->amount;
            $dataBookData['cash_debit']       = 0.00;
           
            $this->dayBookRepo->dayBookAdd($dataBookData);

            $dataBookData = array();
            $dataBookData['transaction_id']   = $rs->id;
            $dataBookData['transaction_name'] = $this->transaction_name;
            $dataBookData['date']             = $rs->payment_date;
            $dataBookData['from_ledger_id']   = $rs->to_ledger_id;
            $dataBookData['to_ledger_id']     = $rs->from_ledger_id;
            $dataBookData['cash_credit']      = 0.00;
            $dataBookData['cash_debit']       = $rs->amount;
            
            $this->dayBookRepo->dayBookAdd($dataBookData);
          
           $generalSetting = GeneralSetting::find(1);

//discount a/c 
            if($rs->discount_amount > 0){
                $dataBookData = array();

                $dataBookData['transaction_id']   = $rs->id;
                $dataBookData['transaction_name'] = $this->transaction_name;
                $dataBookData['date']             = $rs->payment_date;
                $dataBookData['from_ledger_id']   = $generalSetting['discount_account_id'];
                $dataBookData['to_ledger_id']     = $rs->to_ledger_id;
                $dataBookData['cash_credit']      = $rs->discount_amount;
                $dataBookData['cash_debit']       = 0.00;
               
                $this->dayBookRepo->dayBookAdd($dataBookData);

                $dataBookData = array();
                $dataBookData['transaction_id']   = $rs->id;
                $dataBookData['transaction_name'] = $this->transaction_name;
                $dataBookData['date']             = $rs->payment_date;
                $dataBookData['from_ledger_id']   = $rs->to_ledger_id;
                $dataBookData['to_ledger_id']     = $generalSetting['discount_account_id'];
                $dataBookData['cash_credit']      = 0.00;
                $dataBookData['cash_debit']       = $rs->discount_amount;
                
                $this->dayBookRepo->dayBookAdd($dataBookData);
            }
            DB::commit();
            return response()->json(['data' =>  $rs, 'message' => 'Record added/updated successfully.'], 200);
            
            //return Response::json(array('rs' =>  $rs));       
        } catch (Exception $e) {
            //dd($e);
            DB::rollback();
            return response()->json(['data' =>  null, 'message' => 'Record not added/updated successfully.'], 400);
        }              
    }

    private function checkReferredTable($id)
    {

    }

    public function destroy($request){
        $id = isset($request->id) ? $request->id : 0;        

        if ($id > 0 ) 
        {
            try 
            {
                // if($this->checkReferredTable()){
                //     //This will check id is exist to other table.
                // }

                $this->dayBookRepo->dayBookDelete($this->transaction_name, $id);

                $rs = Payment::find($id);
                $rs->delete();            

                //This update to set id as last id.
                DB::statement( 'ALTER TABLE '.$rs->getTable().' AUTO_INCREMENT = 1' );

                return response()->json(['message' => 'Record deleted successfully.'], 200);
            } catch (Exception $e) {
                //dd($e);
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

    private function reportSearchCriteria($request, $query)
    {
        $filter = $request->filterParameters;

        if(isset($filter['payment_no_from']) && isset($filter['payment_no_to']))
        {
            $query->whereBetween('payments.id', array($filter['payment_no_from'], $filter['payment_no_to']));
        }else if(isset($filter['payment_no_from']) || isset($filter['payment_no_to']))
        {
            $assigned_value = (isset($filter['payment_no_from']) ? $filter['payment_no_from'] : '').(isset($filter['payment_no_to']) ? $filter['payment_no_to'] : '');
            $query->whereBetween('payments.id', array($assigned_value, $assigned_value));
        }

        if(isset($filter['payment_date_from']) && isset($filter['payment_date_to']))
        {
            $query->whereBetween('payments.payment_date', array($filter['payment_date_from'], $filter['payment_date_to']));
        }else if(isset($filter['payment_date_from']) || isset($filter['payment_date_to']))
        {
            $assigned_value = (isset($filter['payment_date_from']) ? $filter['payment_date_from'] : '').(isset($filter['payment_date_to']) ? $filter['payment_date_to'] : '');
            $query->whereBetween('payments.payment_date', array($assigned_value, $assigned_value));
        }

       if(isset($filter['from_ledger']['id']))
        {
            $query->where('payments.from_ledger_id', $filter['from_ledger']['id']);
        }

        if(isset($filter['to_ledger']['id']))
        {
            $query->where('payments.to_ledger_id', $filter['to_ledger']['id']);
        }

        return $query;
    }              

    public function doReportSummary($request)
    {
        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;
        $filter         = $request->filterParameters;
 
       $fields     = array('payments.id', 'payments.id as payment_id', 'payments.payment_date', 'payments.from_ledger_id', 'from_ledgers.name as from_ledger', 'payments.to_ledger_id', 'to_ledgers.name as to_ledger', 'payments.amount', 'payments.nett_amount', DB::raw('true as setActive'));
        
        $query      = Payment::leftjoin('ledgers as from_ledgers','from_ledgers.id', '=', 'payments.from_ledger_id')
                                ->leftjoin('ledgers as to_ledgers','to_ledgers.id', '=', 'payments.to_ledger_id')
                                ->orderBy('payments.id', 'ASC');

        $query = $this->reportSearchCriteria($request, $query);

        //Here we take count of records for pagination in frontend html page
        $totalRows = $query->count();

        $totalValues = array();
        $totalValues['total_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->amount;

              return $value;
        }), 2, ".", "");

        $totalValues['total_nett_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->nett_amount;

              return $value;
        }), 2, ".", "");

        //Here we take record per page for html page
        //if(!$request->has("exclude_pagination") && $request->exclude_pagination == false)
        if(isset($this->excludePagination) == false)
        {
            $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);
        }

        $result     = $query->get($fields);
   
        return array(   
            'index'         => $result,
            'totalRows'     => $totalRows,
            'totalValues'   => $totalValues,
            'filterParameters' => $filter,
        );       
    }   

      public function doReportSummaryExcel($request)
     {
         $this->excludePagination = true;
       
        $result = $this->doReportSummary($request);
        $filter = $this->doReportSummary($request);
        $totalValue = $this->doReportSummary($request);
        
        $result = $result['index'];
        $totalValue  = $totalValue['totalValues'];
     
        $filter = $filter['filterParameters'];
        
    
        Excel::create('payment_report', function($excel) use ($result,  $filter, $totalValue , $request){

            $excel->sheet('Records', function($sheet) use ($result, $filter, $totalValue, $request){
     
                //$row_header = array("Purchase Report");
                //$sheet->row(1, $row_header);
                $sheet->setWidth('A', 5);
                 
                $row = 1;
                $col = 0;
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Payment Report");

                //$sheet->mergeCells('A1:F1');

                $sheet->row(1, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
            
               $sheet->cells('B5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
                $sheet->cells('C5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('D5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('E5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('F5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('G5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
               $sheet->cells('H5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
                 
           
                $row = $row + 2;
                $search_data = "";

                if(!empty($filter['payment_no_from']) &&  !empty($filter['payment_no_to']))
                {
                    
                 $search_data .= ' No : ' .$filter['payment_no_from']. " - ".$filter['payment_no_to'].",";
                   
                }elseif(!empty($filter['payment_no_from']))
                {
                   $search_data .= ' No : ' .$filter['payment_no_from'].","; 
                }
                elseif(!empty($filter['payment_no_to']))
                {
                    $search_data .= ' No : ' .$filter['payment_no_to'].","; 
                }
            

                if(!empty($filter['payment_date_from']) && !empty($filter['payment_date_to']))
                {
                    
                   $search_data .= ' Date : ' .(date('d-m-Y', strtotime($filter['payment_date_from']))). " - ".(date('d-m-Y', strtotime($filter['payment_date_to'])).",");
                   
                }elseif(!empty($filter['payment_date_from']))
                {
                    $search_data .= ' Date : ' .(date('d-m-Y', strtotime($filter['payment_date_from'])).","); 
                }
                elseif(!empty($filter['payment_date_to']))
                {
                    $search_data .= ' Date : ' .(date('d-m-Y', strtotime($filter['payment_date_to'])).","); 
                }

                if(!empty($filter['from_ledger']['name']))
                {
                    
                   $search_data .= ' From : ' .$filter['from_ledger']['name'].",";
                   
                }

                if(!empty($filter['to_ledger']['name']))
                {
                    
                   $search_data .= ' To : ' .$filter['to_ledger']['name'].",";
                   
                }

               

                $search_data = rtrim($search_data,',');

          

               
              if(!empty($search_data))
               {
                $col = 0;
                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });   
                $sheet->setCellValueByColumnAndRow($col,$row,$search_data);
               }

          
 
                $row = $row + 2;
                $col =  1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });  
                $sheet->setWidth('B', 8); 
                $sheet->setCellValueByColumnAndRow($col,$row,"S.No");

                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                }); 
                 $sheet->setWidth('C', 8);                  
                $sheet->setCellValueByColumnAndRow($col,$row,"No");



                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('left');
                });  
                $sheet->setWidth('D', 12);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Date");
                
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });     
                $sheet->setWidth('E', 30);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"From");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('left');
                });  
                $sheet->setWidth('F', 30);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"To");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('G', 14);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Amount");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('H', 14);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Nett Amount");

               
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                    
                 

                $sheet->row($row, function($cell){
                   $cell->setFontSize(12);
                   $cell->setFontWeight('bold'); 
                });
                
                $sheet->cell('G'.$row.':H'.$row,function($cell){
                    $cell->setAlignment('right');    
                    $cell->setFontSize(12);
                    $cell->setFontWeight('bold');            
                });
                     
                       
                $s_no = 1;
                $row = $row + 1;   
                foreach($result as $key=>$data){
                    $col = 1; 
                    $sheet->cells($row, function($cells) {
                           $cells->setAlignment('left');
                        });

                    $sheet->setCellValueByColumnAndRow($col,$row,$s_no);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['payment_id']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['payment_date'])));
                     
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['from_ledger']);

                     $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['to_ledger']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['amount']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['nett_amount']); 
              

                    $sheet->setColumnFormat(array(    
                         'G'.$row => '0.00','H'.$row => '0.00'
                    ));

                $row++;
                $s_no++;                    
                }
                $col = 1;  
                $row = $row + 1;
                $sheet->row($row, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });
            
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Total");

                $sheet->cells("B$row:H$row", function($cells){
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                });

                $col = $col + 5;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_amount']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_nett_amount']);
               
                $sheet->setColumnFormat(array(    
                         'G'.$row => '0.00','H'.$row => '0.00'
                    ));
                  
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/payment_report.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'payment_report', $contents);

        return Response::json(array('path' => $file_path));  

     }
  

    public function doReportSummaryPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\PaymentSummary";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\PaymentSummary";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doReportSummary($request);
        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs['index'];
        
        $fpdf->filter = $request->filterParameters;

        $fpdf->rsTenantDetails = $rsTenantDetails;

        $fpdf->AliasNbPages();
        $fpdf->AddPage();
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/payment_summary", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    } 

    public function doPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Payment";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Payment";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->loadPreFormData($request['id']);

        $rsGeneralSettings  = $this->generalSettingRepo->index(0);

        $rsTenantDetails    = TenantDetail::first();

        $fpdf->rs = $rs;

        $company                = Company::first();
        
        $fpdf->rsGeneralSettings = $rsGeneralSettings['index'];

        $fpdf->rsTenantDetails = $rsTenantDetails;
        $fpdf->rsCompanyDetails = $company;

        $fpdf->AliasNbPages();
        
        //$fpdf->AddPage('L');

        $fpdf->AddPage('P', array(148, 210));

        $fpdf->SetMargins(10,0,10);//$fpdf->SetMargins(5,0,5);
        //$fpdf->AddFont('mtcorsva','','mtcorsva.php');
        $fpdf->SetAutoPageBreak(true,10);
        
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/payment", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    } 

    public function doBulkPrint($request)
    {
        $this->excludePagination = true;

        $bulk_data = $this->index($request);
        $result = $bulk_data['index'];
       
        $payment_value_id = [];

        foreach ($result as $key => $value) 
        {  
            $id = $value;
            
            $payment_print_path = $this->doPrint($id);

            $path = $payment_print_path->getContent();
            $payment_path_decode = json_decode($path, true);
            $payment_path = public_path().$payment_path_decode['tenant_path'];

            $payment_value_id[] = $payment_path;
        }

        $detail_value = $payment_value_id;

        $file_path_arr = AppStorage::mergeBulkPDFFiles($detail_value,"transaction/payment_bulk_print"); 

        //dd($file_path_arr);

        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));         
        
    }                     

}