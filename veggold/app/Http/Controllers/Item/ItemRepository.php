<?php

namespace App\Http\Controllers\Item;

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
use App\Models\Item;
use App\Models\TenantDetail;

class ItemRepository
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

        $fields     = array('items.id', 'items.name', 'items.regional_name', 'items.unit_id', 'items.rate',  'items.opening_qty', 'items.is_archive', 'items.is_default', DB::raw('true as setActive'));
        $query      = Item::orderBy('items.is_archive', 'ASC')
                            ->orderBy('items.name', 'ASC');
        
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
        $fields     = array('items.id', 'items.name', 'items.rate', 'items.unit_id',  'items.check_half_or_full', 'units.name as unit_name',  'items.standard_weight',  'items.weight', 'items.is_default');
        $query      = Item::where('items.is_archive', '=', 0)
                                /*->orwhere(function($query) use($id)
                                {
                                    $query->whereIn('id', explode(",",$id));
                                })*/
                                ->leftjoin('units','units.id', '=', 'items.unit_id')
                                ->orderBy('items.name', 'ASC');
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
        $fields     = array('items.id', 'items.regional_name',  'items.name', 'items.unit_id', 'units.name as unit_name', 'items.rate', 'items.check_half_or_full',  'items.opening_qty',  'items.standard_weight',  'items.weight', 'items.is_default', 'items.is_archive');
        $query      = Item::where('items.id', $id)
                          ->leftjoin('units','units.id', '=', 'items.unit_id');        

        $result     = $query->first($fields);

        return $result;
    }

    public function LoadItemDetails($request)
    {
        
        $fields     = array('items.id', 'items.name', 'items.regional_name', 'items.unit_id', 'items.rate',  'items.opening_qty',  'items.standard_weight',  'items.weight', 'items.is_archive', 'items.is_default', DB::raw('true as setActive'));
        $query      = Item::orderBy('items.is_archive', 'ASC')
                            ->orderBy('items.name', 'ASC');
        
        //$query = AppUtils::searchIndex($request, $query);

        //Here we take count of records for pagination in frontend html page
        $totalRows = $query->count();


        $result     = $query->get($fields);

        return array('index'         => $result,
                       'totalRows'     => $totalRows,
                      );       
    }

    /**
     * Create a new registration instance.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store($request){
        $id = isset($request->id) ? $request->id : 0;

        DB::beginTransaction();
        try 
        {
          if ($id > 0 ) 
          {
              $rs = Item::find($id);
              $rs->updated_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
          } 
          else 
          {               
              $rs = new Item;
              $rs->created_user_id = isset(Session::get('user')->id) ? Session::get('user')->id : 0;
          }
    
          $rs->regional_name       = $request->regional_name;
          $rs->name                = $request->name;
          $rs->unit_id             = $request->unit['id'];
          //$rs->rate              = $request->rate;
          $rs->rate                = isset($request->rate) ? $request->rate : 0;
          $rs->opening_qty         = isset($request->opening_qty) ? $request->opening_qty : 0;
          $rs->check_half_or_full  = isset($request->check_half_or_full) ? $request->check_half_or_full : 0;
          $rs->standard_weight     = isset($request->standard_weight) ? $request->standard_weight : 0;
          $rs->weight              = isset($request->weight) ? $request->weight : 0.000;
          $rs->is_default          = isset($request->default) ? $request->default : 0;

          $rs->save();
          $rs = $this->loadPreFormData($rs->id);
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
                
                $rs = Item::find($id);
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

    public function doPrint($request)
    { 
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
                
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Item";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Item";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

       
        $this->excludePagination = true;
        $rs        = $this->loadPreFormData($request['id']);

        $rsDetail  = $this->LoadItemDetails($request);

        $rsTenantDetails    = TenantDetail::first();

        $fpdf->rs = $rs;
        $fpdf->rsDetail = $rsDetail['index'];

        $fpdf->rsTenantDetails = $rsTenantDetails;


        $fpdf->AliasNbPages();
        
        //$fpdf->AddPage('L');

        $fpdf->AddPage('P');
        $fpdf->SetMargins(10,0,10);       
        
        //$fpdf->AddFont('mtcorsva','','mtcorsva.php');
        $fpdf->SetAutoPageBreak(true,10);        
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("master/item", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    }   

    public function archive($request){
        $id = isset($request->id) ? $request->id : 0; 

        if ($id > 0 ) 
        {
            $rs = Item::find($id);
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

    public function doReportItemStock($request)
    {
        $curPage        = $request->CurrentPageNumber;
        $recordPerPage  = $request->PageSize;
        $filter         = $request->filterParameters;

        $sum_total_opn = "((IFNULL(items.opening_qty, 0) + IFNULL(j.opn_rec_qty, 0)) - (IFNULL(j.opn_iss_qty, 0)))";

        $sum_total = "((IFNULL(j.rec_qty, 0)) - (IFNULL(j.iss_qty, 0)))";

        $fields = array(DB::raw("items.id, items.name as item_name,  {$sum_total_opn} as opening_qty, IFNULL(j.rec_qty, 0) as received_qty, IFNULL(j.iss_qty, 0) as issued_qty,   ({$sum_total_opn}+{$sum_total})as closing_qty, true as setActive"));

        $filter = $request->filterParameters;

        $filter_details = "Search Parameters: ";

        if(isset($filter['item']))
        {
            $item_condition = " = ".$filter['item']['id'];
            $filter_details .=  "Item = ".$filter['item']['id'].", ";
        } else{
            $item_condition = "> -1";
        }
 
        $from_date = "";
        $to_date = "";
        if(isset($filter['date_from']) && isset($filter['date_to']))
        {
            $from_date = $filter['date_from'];
            $to_date = $filter['date_to'];

            $filter_details .=  "Date between ".date("d-m-Y", strtotime($filter['date_from']))." and ".date("d-m-Y", strtotime($filter['date_to'])).", ";
        }else if(isset($filter['date_from']) || isset($filter['date_to']))
        {
            $from_value = (isset($filter['date_from']) ? $filter['date_from'] : '').(isset($filter['date_to']) ? $filter['date_to'] : '');
            $to_date = (isset($filter['date_from']) ? $filter['date_from'] : '').(isset($filter['date_to']) ? $filter['date_to'] : '');
        }

        $join_query= "select items.id, items.name,

        (select IFNULL(sum( farmer_bill_details.qty), 0) from farmer_bills, farmer_bill_details where farmer_bills.id = farmer_bill_details.farmer_bill_id and farmer_bill_details.item_id = items.id and farmer_bill_details.item_id {$item_condition} and farmer_bills.farmer_date < '{$from_date}') as opn_rec_qty, 

        (select IFNULL(sum( customer_bill_details.qty), 0) from customer_bills, customer_bill_details where customer_bills.id = customer_bill_details.customer_bill_id and customer_bill_details.item_id = items.id and customer_bill_details.item_id {$item_condition} and customer_bills.customer_date < '{$from_date}') as opn_iss_qty,

        (select IFNULL(sum( customer_bill_details.qty), 0) from customer_bills, customer_bill_details where customer_bills.id = customer_bill_details.customer_bill_id and customer_bill_details.item_id = items.id and customer_bill_details.item_id {$item_condition} and customer_bills.customer_date between '{$from_date}' and '{$to_date}') as iss_qty,

        (select IFNULL(sum( farmer_bill_details.qty), 0) from farmer_bills, farmer_bill_details where farmer_bills.id = farmer_bill_details.farmer_bill_id and farmer_bill_details.item_id = items.id and farmer_bill_details.item_id {$item_condition} and farmer_bills.farmer_date between '{$from_date}' and '{$to_date}') as rec_qty

        

        from items group by items.id";

        $query = Item::whereRaw("({$sum_total_opn}+{$sum_total}) != 0")
                        ->groupBy(['items.id'])
                        ->orderBy('items.name', 'ASC');

        $query->leftjoin(DB::raw('('.$join_query.') j'), function ($join) use($filter)
        {
            $join->on('j.id', '=', 'items.id');   
        });

        if(isset($filter['item']))
        {
            $query->where('items.id', $filter['item']['id']);
        }
 

        //Here we take count of records for pagination in frontend html page
        $totalRows = $query->get($fields)->count();//$query->count();

        //Here we take record per page for html page
        if(!$request->has("exclude_pagination") && $request->exclude_pagination == false)
        {
            $query  = $query->skip($recordPerPage * ($curPage-1))
                        ->take($recordPerPage);
        }

      

        $result     = $query->get($fields);

        /*foreach ($result as $key => $value) {
            $rs = Item::find($value->id);
            $rs->stock_ob = $value->closing_balance;
            $rs->save();
            //Log::info("update items set opening = ".$value->closing_balance." Where id = ".$value->id);
        }*/

        return array(   
            'index'         => $result,
            'totalRows'     => $totalRows,
            'filter_details'     => $filter_details,
            'filterparameters' =>$filter,
        );  


    }

    public function doReportItemStockPrint($request)
    {
        //Here We check practice found and default pdf header not assign then we check default.
        //$class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\TagPrint";
        $class_name = "App\\Libraries\\Tenant\\".Session::get("practice_folder_name")."\\Pdf\\Reports\\StockReport";
        if (class_exists($class_name)) {
            $fpdf = App::make($class_name);
        } else{
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\StockReport";
            if (class_exists($class_name)) {
                $fpdf = App::make($class_name);
            }
        }

        $this->excludePagination = true;
        $rs        = $this->doReportItemStock($request, 1);
        $rsTenantDetails        = TenantDetail::first();

        $fpdf->rs                 = $rs['index'];
       
        $fpdf->filter             = $request->filterParameters;
       
        $fpdf->rsTenantDetails = $rsTenantDetails;

        $fpdf->AliasNbPages();
        $fpdf->AddPage('P');
        
        $fpdf->body_content();          
        
        $contents = $fpdf->Output('', 'S');
        
        $file_path_arr = AppStorage::saveTempFolderPDF("report/stock_report", $contents);
        
        return Response::json(array(
            'path' =>$file_path_arr['file_path'], 'tenant_path'=> $file_path_arr['tenant_path']
            
        ));
    } 

    public function doReportItemStockExcel($request)
    {

        $this->excludePagination = true;

        $result = $this->doReportItemStock($request);
             
        $result = $result['index'];

        $filter = $request->filterParameters;

        Excel::create('stock_report', function($excel) use ($result, $request, $filter){

            $excel->sheet('Records', function($sheet) use ($result, $request, $filter){
     
                //$row_header = array("Purchase Report");
                //$sheet->row(1, $row_header);
                $sheet->setWidth('A', 5);
                 
                $row = 1;
                $col = 0;
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('Left');
                });                
                $sheet->setCellValueByColumnAndRow($col,$row,"Stock Report");
               
                //$sheet->mergeCells('A1:F1');

                $sheet->row(1, function($row){
                    $row->setFontSize(12);
                    $row->setFontWeight('bold');
                });

 
                $row = $row + 2;

                if(isset($filter['search_string']))
                {
                    $col =  1;    
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('Left');
                    });  
                    $sheet->setCellValueByColumnAndRow($col,$row,$filter['search_string']);

                    $row = $row + 2;
                }


                   $sheet->cells('B'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
                    $sheet->cells('C'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
                   $sheet->cells('D'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });

                   $sheet->cells('E'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
                   $sheet->cells('F'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
                   $sheet->cells('G'.$row, function($cells){
                   $cells->setBorder('thin','thin','thin','thin');
                   });
                     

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
                 $sheet->setWidth('C', 30);                  
                $sheet->setCellValueByColumnAndRow($col,$row,"Item Name");



                $col = $col + 1; 
                $sheet->cells($row, function($cells) {
                $cells->setAlignment('right');
                });  
                $sheet->setWidth('D', 18);               
                $sheet->setCellValueByColumnAndRow($col,$row,"Opening qty");
                
                $col = $col + 1;    
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });     
                $sheet->setWidth('E', 18);                      
                $sheet->setCellValueByColumnAndRow($col,$row,"Received qty");
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });  
                $sheet->setWidth('F', 18);    
                  $sheet->setCellValueByColumnAndRow($col,$row,"Issued qty");

                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                }); 
                $sheet->setWidth('G', 18);    
                $sheet->setCellValueByColumnAndRow($col,$row,"Closing qty");
                
 
                $col = $col + 1;     
                $sheet->cells($row, function($cells) {
                    $cells->setAlignment('right');
                });                    
                 

                $sheet->row($row, function($cell){
                   $cell->setFontSize(12);
                   $cell->setFontWeight('bold'); 
                });
 
                              
                $sheet->cell('D'.$row.':G'.$row,function($cell){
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
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['item_name']);
                    
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['opening_qty']);
                     
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['received_qty']);

                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['issued_qty']); 
 
                    $col = $col + 1;                     
                    $sheet->cells($row, function($cells) {
                        $cells->setAlignment('right');
                    });                   
                    $sheet->setCellValueByColumnAndRow($col,$row,$data['closing_qty']); 


                    $sheet->setColumnFormat(array(    
                        'D'.$row.':'.'G'.$row => '0.00'
                    ));
 

                   $row++;
                   $s_no++;                    
                 }
            
                    
            });

        })->store('xls', storage_path('exports'));

        $contents = file_get_contents(storage_path('exports').'/stock_report.xls');

        $file_path  = AppStorage::saveTempFolderExport("EXPORT", Session::get('db_name'), 'stock_report', $contents);

        return Response::json(array('path' => $file_path));  

     }

}