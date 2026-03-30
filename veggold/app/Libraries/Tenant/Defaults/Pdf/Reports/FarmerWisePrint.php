<?php namespace App\Libraries\Tenant\Defaults\Pdf\Reports;

use App;

use App\Libraries\AppUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class FarmerWisePrint extends PDFview
{

	function header()
	{
        $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\ReportCommonHeaderFooter";
        $cls = App::make($class_name);  
        $cls->header($this);

        $filter = $this->filter;

		$fontName = "ARIAL";

		$this->SetFont($fontName,'B',12);						
		$this->Cell(0,0,utf8_decode("Weighment Summary"), 0, 0, 'L');
		$this->ln(4);

        $this->SetFont($fontName,'',9);

        $search_data = "";

        if(!empty($filter['sale_no_from']) &&  !empty($filter['sale_no_to']))
        {
            
         $search_data .= ' No : ' .$filter['sale_no_from']. " - ".$filter['sale_no_to'].",";
           
        }elseif(!empty($filter['sale_no_from']))
        {
           $search_data .= ' No : ' .$filter['sale_no_from'].","; 
        }
        elseif(!empty($filter['sale_no_to']))
        {
            $search_data .= ' No : ' .$filter['sale_no_to'].","; 
        }
    

        if(!empty($filter['sale_date_from']) && !empty($filter['sale_date_to']))
        {
            
           $search_data .= ' Date : ' .(date('d-m-Y', strtotime($filter['sale_date_from']))). " - ".(date('d-m-Y', strtotime($filter['sale_date_to'])).",");
           
        }elseif(!empty($filter['sale_date_from']))
        {
            $search_data .= ' Date : ' .(date('d-m-Y', strtotime($filter['sale_date_from'])).","); 
        }
        elseif(!empty($filter['sale_date_to']))
        {
            $search_data .= ' Date : ' .(date('d-m-Y', strtotime($filter['sale_date_to'])).","); 
        }

        if(!empty($filter['farmer_ledger']['name']))
        {
            
           $search_data .= ' Farmer : ' .$filter['farmer_ledger']['name'].",";
           
        }

        if(!empty($filter['customer_ledger']['name']))
        {
            
           $search_data .= ' Customer : ' .$filter['customer_ledger']['name'].",";
           
        }

        if(!empty($filter['item']['name']))
        {
            
           $search_data .= ' Item : ' .$filter['item']['name'].",";
           
        }

        if(!empty($filter['bill_group']['name']))
        {
            
           $search_data .= ' Bill Group : ' .$filter['bill_group']['name'].",";
           
        }

        /*$this->Cell(0,0, $search_data, 0, 0, 'L' );*/ 

        $search_data = rtrim($search_data,',');

        if(!empty($search_data))
        {
            $this->Cell(0,0, $search_data.'.', 0, 0, 'L' );
        }

        $this->ln(5);

		$this->SetFont($fontName,'',9);

		$this->field_title = array('', 'Date', 'Farmer', 'Item', 'Customer', 'No. of Bags', 'Qty', 'Total');
        $this->field_position = array('L', 'L', 'L', 'L', 'L', 'R', 'R', 'R'); //field position		
		$this->field_width = array(1, 20, 40, 40, 40, 10, 20, 20);

		$this->print_field_header();
	}

	private function print_field_header() //Width array
	{
		$y_pos = $this->y;
		$this->SetDrawColor(0,0,0);
		$this->SetLineWidth(0.2);
		$this->Line(200,$y_pos,10,$y_pos);
		$this->ln(1);
        foreach($this->field_title as $key=>$value)
        {
            $this->Cell($this->field_width[$key], 8, $value, 0, 0, $this->field_position[$key]);
        }
        $this->ln(8);

		$y_pos = $this->y;
		$this->SetDrawColor(0,0,0);
		$this->SetLineWidth(0.2);
		$this->Line(200,$y_pos,10,$y_pos);
		$this->ln(1);        
         
	}

	public function body_content()
	{	
		$rs = $this->rs;

        $rsGeneralSettings = $this->rsGeneralSettings;

        $fontName = "ARIAL";

		$this->SetFont($fontName,'',9);	
            				

		$tmpYpos = $this->y;
		
		//$this->SetWidths($this->field_width);
        $total_array = array();
		$data = array();
		$index = 1;

        foreach ($rs as $key=>$value) 
        {
            $col = 0;
            $rec_value = $index; //S.No
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $sno = explode("\n", $rec_value);

            $col++;
            $rec_value = date('d-m-Y', strtotime($value['transaction_date'])); 
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $transaction_date = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['farmer_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $farmer_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['item_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $item_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['customer_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $customer_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['no'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $no = explode("\n", $rec_value);


            $col++;
            $rec_value = $value['qty'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $qty = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['total'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $total = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['sale_weight'];
            //$nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $sale_weight = explode("\n", $rec_value);

            $data[] = array("transaction_date"=>$transaction_date, "farmer_name"=>$farmer_name, "item_name"=>$item_name, "customer_name"=>$customer_name, "no"=>$no, "qty"=>$qty, "total"=>$total, "sale_weight"=>$sale_weight);
            $index++;
        }

        $old_name = ""; 
        $old_farmer_name = "";
        $old_date = "";
        $total_qty = 0;  
        $total_no = 0;
        $total_amount = 0;      

        for($i=0;$i<=count($data) - 1;$i++)
        {
           
            $col = 0;
            $this->Cell($this->field_width[$col],5,isset($data[$i]['sno'][0]) ? $data[$i]['sno'][0] : '', 0, 0, $this->field_position[$col] );   

            $col++;
            $this->Cell($this->field_width[$col],5,isset($data[$i]['transaction_date'][0]) ? ($data[$i]['transaction_date'][0] == $old_date) ? '' : $data[$i]['transaction_date'][0] : '', 0, 0, $this->field_position[$col]);   

            $col++;
            $this->Cell($this->field_width[$col],5,isset($data[$i]['farmer_name'][0]) ? ($data[$i]['farmer_name'][0] == $old_farmer_name) ? '' : $data[$i]['farmer_name'][0] : '', 0, 0, $this->field_position[$col]); 

            $col++;

            $this->Cell($this->field_width[$col],5,isset($data[$i]['item_name'][0]) ? ($data[$i]['item_name'][0] == $old_name) ? '' : $data[$i]['item_name'][0] : '', 0, 0, $this->field_position[$col]); 

            $col++;
            $this->Cell($this->field_width[$col],5,isset($data[$i]['customer_name'][0]) ? $data[$i]['customer_name'][0] : '', 0, 0, $this->field_position[$col]);                      

            $col++;
            $this->Cell($this->field_width[$col],5,isset($data[$i]['no'][0]) ? $data[$i]['no'][0] : '', 0, 0, $this->field_position[$col]);                                           

            $col++;
            $this->Cell($this->field_width[$col],5,isset($data[$i]['qty'][0]) ? $data[$i]['qty'][0] : '', 0, 0, $this->field_position[$col]); 

            $col++;
            $this->Cell($this->field_width[$col],5,isset($data[$i]['total'][0]) ? $data[$i]['total'][0] : '', 0, 0, $this->field_position[$col]); 
        

            $this->Ln(5);

            $total_no = $total_no + $data[$i]['no'][0];
            $total_qty = $total_qty + $data[$i]['qty'][0];
            $total_amount = $total_amount + $data[$i]['total'][0];

            if($old_name == "")
            {
                $old_name = $data[$i]['item_name'][0];      
                $old_farmer_name = $data[$i]['farmer_name'][0];
                $old_date = $data[$i]['transaction_date'][0]; 
                                        
            }

            if(isset($data[$i+1]['item_name'][0])){
                if($data[$i+1]['item_name'][0] != $old_name || $data[$i+1]['farmer_name'][0] != $old_farmer_name || $data[$i+1]['transaction_date'][0] != $old_date)
                {

                    $this->Ln(2);
                    $this->Line(200, $this->y, 112, $this->y);
                    //$this->SetY($tmpYpos+2);

                    $this->SetFont($fontName,'',9); 
                    $col = 0;
                    $this->Cell(115,5, "Total", 0, 0, 'R' ); 

                    $col++;
                    $this->Cell(36,5,number_format($total_no), 0, 0, 'R' ); 

                    $col++;
                    $this->Cell(20,5, number_format($total_qty, 2, ".", ""), 0, 0, 'R' ); 

                    $col++;
                    $this->Cell(20,5, number_format($total_amount, 2, ".", ""), 0, 0, 'R' );         

                    $this->Ln(5);
                    $this->Line(200, $this->y, 112, $this->y); 

                    $old_name = "";  
                    $old_farmer_name = "";   
                    $old_date = "";    
                    $total_qty = 0;
                    $total_no = 0;
                    $total_amount = 0;
                    $this->Ln(5);
                }
            }
            else{
                    $this->Ln(2);
                    $this->Line(200, $this->y, 112, $this->y);
                    //$this->SetY($tmpYpos+2);

                    $this->SetFont($fontName,'',9); 
                    $col = 0;
                    $this->Cell(115,5, "Total", 0, 0, 'R' ); 

                    $col++;
                    $this->Cell(36,5,number_format($total_no), 0, 0, 'R' );  

                    $col++;
                    $this->Cell(20,5, number_format($total_qty, 2, ".", ""), 0, 0, 'R' ); 

                    $col++;
                    $this->Cell(20,5, number_format($total_amount, 2, ".", ""), 0, 0, 'R' );         

                    $this->Ln(5);
                    $this->Line(200, $this->y, 112, $this->y); 

                    $old_name = "";      
                    $old_farmer_name = ""; 
                    $old_date = "";  
                    $total_qty = 0;
                    $total_no = 0;
                    $total_amount = 0;
                    $this->Ln(5);
            }          
            
        }           
    
        return;
	}

    private function WordWrap(&$text, $maxwidth, $fpdf)
    {
        $text = trim($text);
        if ($text==='')
            return 0;
        $space = $fpdf->GetStringWidth(' ');
        $lines = explode("\n", $text);
        $text = '';
        $count = 0;

        foreach ($lines as $line)
        {
            $words = preg_split('/ +/', $line);
            $width = 0;

            foreach ($words as $word)
            {
                $wordwidth = $fpdf->GetStringWidth($word);
                if ($wordwidth > $maxwidth)
                {
                    // Word is too long, we cut it
                    for($i=0; $i<strlen($word); $i++)
                    {
                        $wordwidth = $fpdf->GetStringWidth(substr($word, $i, 1));
                        if($width + $wordwidth <= $maxwidth)
                        {
                            $width += $wordwidth;
                            $text .= substr($word, $i, 1);
                        }
                        else
                        {
                            $width = $wordwidth;
                            $text = rtrim($text)."\n".substr($word, $i, 1);
                            $count++;
                        }
                    }
                }
                elseif($width + $wordwidth <= $maxwidth)
                {
                    $width += $wordwidth + $space;
                    $text .= $word.' ';
                }
                else
                {
                    $width = $wordwidth + $space;
                    $text = rtrim($text)."\n".$word.' ';
                    $count++;
                }
            }
            //Vinoth added on 25-03-2017. for add Past Medical History.
            //CODE START HERE
            $count_replaced = 0;
            $text = str_replace("<<INSERT_NEWLINE>>", "\n", $text, $count_replaced);
            if($count_replaced>0)
            {
                $count++;    
            }
            //CODE END HERE
            $text = rtrim($text)."\n";
            $count++;
        }
        $text = rtrim($text);
        return $count;
    }	

    function Footer()
    {
        // Go to 1.5 cm from bottom
        $this->SetY(-15);
        // Select Arial italic 8
        $this->SetFont('Arial','I',8);
        // Print centered page number
        $this->Cell(0,10,"Page " . $this->PageNo() . "/{nb}", 0, 0,'R');
    }    
}