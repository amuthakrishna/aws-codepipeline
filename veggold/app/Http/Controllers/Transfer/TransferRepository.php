<?php

namespace App\Http\Controllers\Transfer;

use DB;
use Response;
use App;
use Session;
use Exception;
use Config;
use Log;

use Excel;

use App\Libraries\AppUtils;
use App\Libraries\AppStorage;

//Models
use App\Models\Transfer;
use App\Models\TransferDetail;
use App\Models\TenantDetail;

use App\Http\Controllers\DefaultList\DefaultListRepository;

use App\Http\Controllers\DayBook\DayBookRepository;

use App\Http\Controllers\GeneralSetting\GeneralSettingRepository;


class TransferRepository
{

    protected $defaultListRepo;
    protected $dayBookRepo;
    private $transaction_type;
    private $transaction_name;

    protected $generalSettingRepo;

    public function __construct(DefaultListRepository $defaultListRepo, DayBookRepository $dayBookRepo, GeneralSettingRepository $generalSettingRepo)
    {
        $this->defaultListRepo      = $defaultListRepo;

        $this->dayBookRepo      = $dayBookRepo;

        $this->generalSettingRepo      = $generalSettingRepo;
        
        $this->transaction_type = "TRANSFER";
        $this->transaction_name = "TRANSFER";
    }

    public function index($request)
    {
        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $fields     = array('transfers.id', 'transfers.id as transfer_id', 'transfers.transfer_date', 'transfers.from_ledger_id', 'from_ledgers.name as from_name', 'transfers.to_ledger_id', 'to_ledgers.name as to_name', 'transfers.nett_amount', DB::raw('true as setActive'));
        
        $query      = Transfer::leftjoin('transfer_details', 'transfer_details.transfer_id', '=', 'transfers.id')
                                ->leftjoin('ledgers as from_ledgers','from_ledgers.id', '=', 'transfers.from_ledger_id')
                                ->leftjoin('ledgers as to_ledgers', 'to_ledgers.id', '=', 'transfers.to_ledger_id')
                                ->groupBy('transfers.id')
                                ->orderBy('transfers.id', 'DESC')
                                ->orderBy('transfers.transfer_date', 'DESC');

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
        $fields     = array('transfers.id', 'transfers.transfer_date', 'transfers.from_ledger_id', 'from_ledgers.name as from_name', 'from_ledgers.regional_name as from_regional_name', 'transfers.to_ledger_id', 'to_ledgers.name as to_name', 'to_ledgers.regional_name as to_regional_name', 'transfers.add_amount', 'transfers.less_amount', 'transfers.add_description',  'transfers.less_description', 'transfers.total_no', 'transfers.total_qty', 'transfers.total_amount', 'transfers.nett_amount', 'transfers.opening_balance_from', 'transfers.opening_balance_to', 'transfers.closing_balance_from', 'transfers.closing_balance_to', 'transfers.from_total_amount', DB::raw('true as setActive'));
        
        $query      = Transfer::leftjoin('ledgers as from_ledgers','from_ledgers.id', '=', 'transfers.from_ledger_id')
                                ->leftjoin('ledgers as to_ledgers', 'to_ledgers.id', '=', 'transfers.to_ledger_id')
                                ->where('transfers.id', $id); 

        $result     = $query->first($fields);

        return $result;
    }

    public function LoadDetailLists($id)
    {
        $fields     = array('transfer_details.id', 'transfer_details.id as transfer_detail_id',  'transfer_details.transfer_id', 'transfer_details.item_id', 'items.name as item_name', 'items.regional_name', 'transfer_details.unit', 'transfer_details.no', 'transfer_details.qty', 'transfer_details.rate as rate_value', 'transfer_details.amount', 'transfer_details.from_rate as from_rate_value', 'transfer_details.from_amount', DB::raw("'EDIT' as DB_ACTION"));

        $data       = TransferDetail::leftjoin('items', 'items.id', '=', 'transfer_details.item_id')
                                     ->where('transfer_details.transfer_id', '=', $id);
        
        $data = $data->get($fields);

        return $data;
    }

    public function store($request){

        /*dd($request);*/
        $id = isset($request->id) ? $request->id : 0;

        $maxID = Transfer::max('id');       
        if($id > 0)
        {
            $maxID = Transfer::where('id', '<', $id)->max('id');
        }

        $rsDetails = Transfer::find($maxID);        

        // if($rsDetails->transfer_date >= $request->transfer_date)
        // {
        //     return response()->json(['message' => 'date_lessthan'], 400);     
        // }
        
        DB::beginTransaction();
        try 
        {

            if ($id > 0 ) 
            {
                $rs = Transfer::find($id);
                $rs->updated_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
            } 
            else 
            {               
                $rs = new Transfer;
                $rs->created_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
            }

            $rs->transfer_date              = $request->transfer_date;
            $rs->from_ledger_id             = $request->from_ledger['id'];
            $rs->to_ledger_id               = $request->to_ledger['id'];
            
            $rs->add_amount             = $request->add_amount;
            $rs->less_amount            = $request->less_amount;
            $rs->add_description        = $request->add_description;
            $rs->less_description       = $request->less_description;
            $rs->total_no               = $request->total_no;
            $rs->total_qty              = $request->total_qty;
            $rs->total_amount           = $request->total_amount;
            $rs->from_total_amount      = $request->from_total_amount;
            $rs->nett_amount            = $request->nett_amount;

            // opening value
            $rs->opening_balance_from   = $request->opening_balance_from;
            $rs->opening_balance_to     = $request->opening_balance_to;

            //closing value
            $rs->closing_balance_from   = $request->closing_balance_from;
            $rs->closing_balance_to     = $request->closing_balance_to;


            $rs->save();

            if ($id > 0)
            {
                foreach ($request['transaction_detail_list_delete'] as $item)
                {
                    if(isset($item['transfer_detail_id']))
                    {
                        $rsDet = TransferDetail::where("id", $item['transfer_detail_id']);
                        $rsDet->delete();                           
                    }
                }
            }

            foreach ($request['transaction_detail_list'] as $item)
            {

                $DB_ACTION = isset($item['transfer_detail_id']) ? 'EDIT' : 'ADD';
                if($DB_ACTION == 'EDIT')
                {
                    $rsDet = TransferDetail::find($item['transfer_detail_id']);
                } else 
                { 
                    $rsDet = new TransferDetail;
                }

                $rsDet->transfer_id = $rs->id;

                $rsDet->item_id     = $item['item_id'];
                $rsDet->unit        = $item['unit'];
                $rsDet->no          = $item['no'];
                $rsDet->qty         = $item['qty'];
                $rsDet->rate        = $item['rate_value'];
                $rsDet->amount      = $item['amount'];
                $rsDet->from_rate   = $item['from_rate_value'];
                $rsDet->from_amount = $item['from_amount'];

                $rsDet->save();
            }

            if($id>0)
            {
                $this->dayBookRepo->dayBookDelete($this->transaction_name, $rs->id);
            }

            $dataBookData = array();

            $dataBookData['transaction_id']   = $rs->id;
            $dataBookData['transaction_name'] = $this->transaction_name;
            $dataBookData['date']             = $rs->transfer_date;
            $dataBookData['from_ledger_id']   = $rs->from_ledger_id;
            $dataBookData['to_ledger_id']     = $rs->to_ledger_id;
            $dataBookData['cash_credit']      = $rs->nett_amount;
            $dataBookData['cash_debit']       = 0.00;
           
            $this->dayBookRepo->dayBookAdd($dataBookData);

            $dataBookData = array();
            $dataBookData['transaction_id']   = $rs->id;
            $dataBookData['transaction_name'] = $this->transaction_name;
            $dataBookData['date']             = $rs->transfer_date;
            $dataBookData['from_ledger_id']   = $rs->to_ledger_id;
            $dataBookData['to_ledger_id']     = $rs->from_ledger_id;
            $dataBookData['cash_credit']      = 0.00;
            $dataBookData['cash_debit']       = $rs->nett_amount;
            
            $this->dayBookRepo->dayBookAdd($dataBookData);


        
            DB::commit();        
            return response()->json(['data' =>  $rs, 'message' => 'Record added/updated successfully.'], 200);
            //return Response::json(array('rs' =>  $rs));    
        }   catch (Exception $e) {
            Log::info($e);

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
            DB::beginTransaction();
            try 
            {
                $this->dayBookRepo->dayBookDelete($this->transaction_name, $id);

                TransferDetail::where('transfer_id', '=', $id)->delete();

               $rs = Transfer::find($id);
               $rs->delete();            

                //This update to set id as last id.
                DB::statement( 'ALTER TABLE '.$rs->getTable().' AUTO_INCREMENT = 1' );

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

    private function reportSearchCriteria($request, $query)
    {
        $filter = $request->filterParameters;


        if(isset($filter['transfer_no_from']) && isset($filter['transfer_no_to']))
        {
            $query->whereBetween('transfers.id', array($filter['transfer_no_from'], $filter['transfer_no_to']));
        }else if(isset($filter['transfer_no_from']) || isset($filter['transfer_no_to']))
        {
            $assigned_value = (isset($filter['transfer_no_from']) ? $filter['transfer_no_from'] : '').(isset($filter['transfer_no_to']) ? $filter['transfer_no_to'] : '');
            $query->whereBetween('transfers.id', array($assigned_value, $assigned_value));
        } 

        if(isset($filter['transfer_date_from']) && isset($filter['transfer_date_to']))
        {
            $query->whereBetween('transfers.transfer_date', array($filter['transfer_date_from'], $filter['transfer_date_to']));
        }else if(isset($filter['transfer_date_from']) || isset($filter['transfer_date_to']))
        {
            $assigned_value = (isset($filter['transfer_date_from']) ? $filter['transfer_date_from'] : '').(isset($filter['transfer_date_to']) ? $filter['transfer_date_to'] : '');
            $query->whereBetween('transfers.transfer_date', array($assigned_value, $assigned_value));
        }

        // if(isset($filter['from_customer']['id']))
        // {

        //     $query->where('transfers.from_ledger_id', $filter['from_customer']['id']);
        // }

        // if(isset($filter['to_customer']['id']))
        // {

        //     $query->where('transfers.to_ledger_id', $filter['to_customer']['id']);
        // }

        if(isset($filter['from_ledger']['id']))
        {

            $query->where('transfers.from_ledger_id', $filter['from_ledger']['id']);
        }

        if(isset($filter['to_ledger']['id']))
        {

            $query->where('transfers.to_ledger_id', $filter['to_ledger']['id']);
        }

        if(isset($filter['item']['id']))
        {

            $query->where('transfer_details.item_id', $filter['item']['id']);
        }

        return $query;
    }

    public function doReportSummary($request)
    {
        $filter = $request->filterParameters;

        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;

        $fields     = array('transfers.id', 'transfers.id as transfer_id', 'transfers.transfer_date', 'transfers.from_ledger_id', 'from_ledgers.name as from_name', 'transfers.to_ledger_id', 'to_ledgers.name as to_name', 'transfers.total_amount', 'transfers.add_amount', 'transfers.less_amount', 'transfers.nett_amount', DB::raw('true as setActive'));
        
        $query      = Transfer::leftjoin('transfer_details', 'transfer_details.transfer_id', '=', 'transfers.id')
                                ->leftjoin('ledgers as from_ledgers','from_ledgers.id', '=', 'transfers.from_ledger_id')
                                ->leftjoin('ledgers as to_ledgers','to_ledgers.id', '=', 'transfers.to_ledger_id')
                                ->groupBy('transfers.id')
                                ->orderBy('transfers.id', 'ASC')
                                ->orderBy('transfers.transfer_date', 'ASC');
        
         
        $query = $this->reportSearchCriteria($request, $query);

        //Here we take count of records for pagination in frontend html page
        $totalRows = collect($query->get($fields))->count();

        $totalValues = array();
        $totalValues['amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->total_amount;

              return $value;
        }), 2, ".", "");

        $totalValues['add_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->add_amount;

              return $value;
        }), 2, ".", "");

        $totalValues['less_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->less_amount;

              return $value;
        }), 2, ".", "");

        $totalValues['nett_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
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
            'totalValues'     => $totalValues,
            'filterParameters' =>$filter,
        );       

    }

    public function doReportDetail($request)
    {
        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;
        $filter = $request->filterParameters;

        $fields     = array('transfer_details.id', 'transfer_details.id as transfer_detail_id', 'transfer_details.transfer_id', 'transfers.transfer_date', 'transfers.from_ledger_id', 'from_ledgers.name as from_name', 'transfers.to_ledger_id', 'to_ledgers.name as to_name', 'items.name as item_name', 'items.regional_name', 'transfer_details.no', 'transfer_details.qty', 'transfer_details.amount', DB::raw('true as setActive'));
        
        $query      = Transfer::leftjoin("transfer_details", "transfer_details.transfer_id", "=", "transfers.id")
                                  ->leftjoin('items','items.id', '=', 'transfer_details.item_id')
                                  ->leftjoin('ledgers as from_ledgers','from_ledgers.id', '=', 'transfers.from_ledger_id')
                                  ->leftjoin('ledgers as to_ledgers','to_ledgers.id', '=', 'transfers.to_ledger_id')
                                  ->orderBy('transfers.id', 'ASC');

        $query = $this->reportSearchCriteria($request, $query);

        //Here we take count of records for pagination in frontend html page
        $totalRows = $query->count();

        $totalValues = array();
        $totalValues['total_qty'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->qty ;

              return $value;
        }), 2, ".", "");

         $totalValues['total_amount'] = number_format(collect($query->get($fields))->sum(function ($item) {
              $value = $item->amount;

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
            'totalValues'     => $totalValues,
            'filterParameters' =>$filter,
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
        
    
        Excel::create('transfer_report', function($excel) use ($result,  $filter, $totalValue , $request){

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
                $sheet->setCellValueByColumnAndRow($col,$row,"Transfer Report");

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

               $sheet->cells('I5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('J5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
                 
           
                $row = $row + 2;
                $search_data = "";
                
                if(!empty($filter['transfer_no_from']) &&  !empty($filter['transfer_no_to']))
                {
                    
                   $search_data .= 'No : ' .$filter['transfer_no_from']. " - ".$filter['transfer_no_to'].",";
                   
                }elseif(!empty($filter['transfer_no_from']))
                {
                    $search_data .= 'No : ' .$filter['transfer_no_from'].","; 
                }
                elseif(!empty($filter['transfer_no_to']))
                {
                    $search_data .= 'No : ' .$filter['transfer_no_to'].","; 
                }
            

                if(!empty($filter['transfer_date_from']) && !empty($filter['transfer_date_to']))
                {
                     
                    $search_data .= 'date : ' .(date('d-m-Y', strtotime($filter['transfer_date_from']))). " - ".(date('d-m-Y', strtotime($filter['transfer_date_to'])).",");
                   
                }elseif(!empty($filter['transfer_date_from']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['transfer_date_from'])).","); 
                }
                elseif(!empty($filter['transfer_date_to']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['transfer_date_to'])).","); 
                }

                if(!empty($filter['from_customer']['name']))
                {
                    
                    $search_data .=   'From Customer : ' .$filter['from_customer']['name'].",";
                   
                }

                if(!empty($filter['to_customer']['name']))
                {
                    
                    $search_data .= 'To Customer : ' .$filter['to_customer']['name'].",";
                   
                }

                if(!empty($filter['item']['name']))
                {
                    
                   $search_data .=   'Item : ' .$filter['item']['name'].",";
                   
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
                $sheet->setCellValueByColumnAndRow($col,$row,"Add Amt");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('I', 14);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Less Amt");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('J', 14);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Nett Amt");

  
                $sheet->row($row, function($cell){
                   $cell->setFontSize(12);
                   $cell->setFontWeight('bold'); 
                });
                
                $sheet->cell('G'.$row.':'.'J'.$row,function($cell){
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
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['transfer_id']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['transfer_date'])));
                     
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['from_name']);

                     $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['to_name']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['total_amount']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['add_amount']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['less_amount']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['nett_amount']);  
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                     

                    $sheet->setColumnFormat(array(    
                        'G'.$row.':'.'J'.$row => '0.00'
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

                $sheet->cells("B$row:J$row", function($cells){
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                });

                $col = $col + 5;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['amount']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['add_amount']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['less_amount']);

                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['nett_amount']);
               
                $sheet->setColumnFormat(array(    
                        'G'.$row.':'.'J'.$row => '0.00'
                    ));

                  
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/transfer_report.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'transfer_report', $contents);

        return Response::json(array('path' => $file_path));  

     }

   public function doReportDetailExcel($request)
    {
         $this->excludePagination = true;
       
        $result = $this->doReportDetail($request);
        $filter = $this->doReportDetail($request);
        $totalValue = $this->doReportDetail($request);
        
        $result = $result['index'];
        $totalValue  = $totalValue['totalValues'];
     
        $filter = $filter['filterParameters'];
        
    
        Excel::create('transfer_detail', function($excel) use ($result,  $filter, $totalValue , $request){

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
                $sheet->setCellValueByColumnAndRow($col,$row,"Transfer Detail Report");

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

               $sheet->cells('I5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });

               $sheet->cells('J5', function($cells){
               $cells->setBorder('thin','thin','thin','thin');
               });
          
               
 
                $row = $row + 2;
                $search_data = "";

              
                if(!empty($filter['transfer_no_from']) &&  !empty($filter['transfer_no_to']))
                {
                    
                   $search_data .= 'No : ' .$filter['transfer_no_from']. " - ".$filter['transfer_no_to'].",";
                   
                }elseif(!empty($filter['transfer_no_from']))
                {
                    $search_data .= 'No : ' .$filter['transfer_no_from'].","; 
                }
                elseif(!empty($filter['transfer_no_to']))
                {
                    $search_data .= 'No : ' .$filter['transfer_no_to'].","; 
                }
            

                if(!empty($filter['transfer_date_from']) && !empty($filter['transfer_date_to']))
                {
                     
                    $search_data .= 'date : ' .(date('d-m-Y', strtotime($filter['transfer_date_from']))). " - ".(date('d-m-Y', strtotime($filter['transfer_date_to'])).",");
                   
                }elseif(!empty($filter['transfer_date_from']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['transfer_date_from'])).","); 
                }
                elseif(!empty($filter['transfer_date_to']))
                {
                    $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['transfer_date_to'])).","); 
                }

                if(!empty($filter['from_customer']['name']))
                {
                    
                    $search_data .=   'From Customer : ' .$filter['from_customer']['name'].",";
                   
                }

                if(!empty($filter['to_customer']['name']))
                {
                    
                    $search_data .= 'To Customer : ' .$filter['to_customer']['name'].",";
                   
                }

                if(!empty($filter['item']['name']))
                {
                    
                   $search_data .=   'Item : ' .$filter['item']['name'].",";
                   
                   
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


               // $sheet->cells($row, function($cells) {
               // $cells->setAlignment('Right');
              //  }); 
 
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
                    $cells->setAlignment('left');
                }); 
                $sheet->setWidth('G', 25);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Item");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('H', 10);    
                $sheet->setCellValueByColumnAndRow($col,$row,"No");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('I', 12);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Qty");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('J', 14);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Amount");

                
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                    
                 

                $sheet->row($row, function($cell){
                   $cell->setFontSize(12);
                   $cell->setFontWeight('bold'); 
                });

               // $sheet->cells("B5:K5", function($cells){
                //$cells->setBorder('thin', 'thin', 'thin', 'thin');
                    
                //});
                
                
                $sheet->cell('H'.$row.':J'.$row,function($cell){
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
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['transfer_id']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,date('d/m/Y',strtotime($data['transfer_date'])));
                     
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['from_name']);

                     $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['to_name']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('left');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['item_name']); 

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['no']);
 
 
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['qty']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['amount']); 

                    

                    $sheet->setColumnFormat(array(    
                        'I'.$row.':'.'J'.$row => '0.00'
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

                $sheet->cells("B$row:J$row", function($cells){
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                });

                $col = $col + 7;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 

                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_qty']);
               
   
                $col = $col + 1;                     
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('Right');
                }); 
                $sheet->setCellValueByColumnAndRow($col,$row,$totalValue['total_amount']);
                
                $sheet->setColumnFormat(array(    
                        'I'.$row.':'.'J'.$row => '0.00'
                    ));

                  
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/transfer_detail.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'transfer_detail', $contents);

        return Response::json(array('path' => $file_path));  

     }

      

    public function doReportSummaryPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\TransferSummary";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\TransferSummary";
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
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/transfer_summary", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }

    public function doReportDetailPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\TransferDetail";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\TransferDetail";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doReportDetail($request);
        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs = $rs['index'];

        $fpdf->filter = $request->filterParameters;
        $fpdf->rsTenantDetails = $rsTenantDetails;

        $fpdf->AliasNbPages();
        $fpdf->AddPage();
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/transfer_detail", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    } 

    public function doPrint($request)
    {   
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Transfer";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Transfer";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;

        $rs        = $this->loadPreFormData($request['id']);

        $rsDetail  = $this->LoadDetailLists($request['id']);

        $rsGeneralSettings  = $this->generalSettingRepo->index(0);

        $rsTenantDetails    = TenantDetail::first();

        $fpdf->rs = $rs;

        $fpdf->rsDetail = $rsDetail;

        $fpdf->rsGeneralSettings = $rsGeneralSettings['index'];

        $fpdf->rsTenantDetails = $rsTenantDetails;

        if($request['print_type'] == "bulk_print")
        {
            $fpdf->printOption = $request['print_option'];
        }
        else
        {
            $fpdf->printOption = $request->type;
        }

        $fpdf->AliasNbPages();
        
        //$fpdf->AddPage('L');

        $fpdf->AddPage('P', array(148, 210));

        $fpdf->SetMargins(10,0,10);//$fpdf->SetMargins(5,0,5);
        //$fpdf->AddFont('mtcorsva','','mtcorsva.php');
        $fpdf->SetAutoPageBreak(true,10);
        
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/transfer", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    } 

    public function doBulkPrint($request)
    {   
        $this->excludePagination = true;

        $bulk_data = $this->index($request);
        $result = $bulk_data['index'];
       
        $transfer_value_id = [];

        foreach ($result as $key => $value) 
        {  
            if($request['type']['print_type'] == "bulk_print")
            {
                $value['print_type'] = $request['type']['print_type'];
                $value['print_option'] = $request['type']['type'];
            }
            $id = $value;
            
            $transfer_print_path = $this->doPrint($id);

            $path = $transfer_print_path->getContent();
            $transfer_path_decode = json_decode($path, true);
            $transfer_path = public_path().$transfer_path_decode['tenant_path'];

            $transfer_value_id[] = $transfer_path;
        }

        $detail_value = $transfer_value_id;

        $file_path_arr = AppStorage::mergeBulkPDFFiles($detail_value,"transaction/transfer_bulk_print"); 

        //dd($file_path_arr);

        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));         
        
    }             
}

