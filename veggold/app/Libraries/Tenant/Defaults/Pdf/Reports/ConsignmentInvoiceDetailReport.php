<?php namespace App\Libraries\Tenant\Defaults\Pdf\Reports;

use App;

use App\Libraries\AppUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class ConsignmentInvoiceDetailReport extends PDFview
{

	function header()
	{
        $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\ReportCommonHeaderFooter";
        $cls = App::make($class_name);  
        $cls->header($this);

        $filter = $this->filter;

		$fontName = "ARIAL";

		$this->SetFont($fontName,'B',12);						
		$this->Cell(0,0,utf8_decode("Consignment Invoice Detail Enquiry"), 0, 0, 'L');
		$this->ln(6);

        $this->SetFont($fontName,'',9);

        $search_data = "";

        if(!empty($filter['farmer_no_from']) &&  !empty($filter['farmer_no_to']))
        {
            
           $search_data .= 'No : ' .$filter['farmer_no_from']. " - ".$filter['farmer_no_to'].",";
           
        }elseif(!empty($filter['farmer_no_from']))
        {
            $search_data .= 'No : ' .$filter['farmer_no_from'].","; 
        }
        elseif(!empty($filter['farmer_no_to']))
        {
            $search_data .= 'No : ' .$filter['farmer_no_to'].","; 
        }
    

        if(!empty($filter['consignment_date_from']) && !empty($filter['consignment_date_to']))
        {
            
            $search_data .= 'date : ' .(date('d-m-Y', strtotime($filter['consignment_date_from']))). " - ".(date('d-m-Y', strtotime($filter['consignment_date_to'])).",");
           
        }elseif(!empty($filter['consignment_date_from']))
        {
            $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['consignment_date_from'])).","); 
        }
        elseif(!empty($filter['consignment_date_to']))
        {
            $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['consignment_date_to'])).","); 
        }

        if(!empty($filter['farmer_ledger']['name']))
        {
            
            $search_data .=   'Farmer : ' .$filter['farmer_ledger']['name'].",";
           
        }

        // if(!empty($filter['customer_ledger']['name']))
        // {
            
        //    $search_data .= 'Customer : ' .$filter['customer_ledger']['name'].",";
           
        // }

        // if(!empty($filter['cash_credit_type']['name']))
        // {
            
        //     $search_data .=  'Type : ' .$filter['cash_credit_type']['name'].",";
           
        // }

        if(!empty($filter['bill_no']))
        {
            
           $search_data .=   'Bill No : ' .$filter['bill_no'].",";
           
        }

        if(!empty($filter['vilasam']))
        {
            
           $search_data .=   'Vilasam : ' .$filter['vilasam']['vilasam'].",";
           
        }

        if(!empty($filter['item']['name']))
        {
            
           $search_data .=   'Item : ' .$filter['item']['name'].",";
           
        }

        // if(!empty($filter['bill_group']['name']))
        // {
            
        //    $search_data .=  'Bill Group : ' .$filter['bill_group']['name'].",";
           
        // }

        /*$this->Cell(0,0, $search_data, 0, 0, 'L' ); */

        $search_data = rtrim($search_data,',');

        if(!empty($search_data))
        {
            $this->Cell(0,0, $search_data.'.', 0, 0, 'L' );
        }

        $this->ln(5);

		$this->SetFont($fontName,'',9);

		$this->field_title = array('S.No', 'Date', 'Farmer', 'Item', 'No','Weight', 'Sales Qty', 'Sales Rate', 'Sales Amount','Qty', 'Rate', 'Amount');
        $this->field_position = array('L', 'L', 'L', 'L', 'L', 'R', 'R', 'R', 'R', 'R', 'R', 'R'); //field position		
		$this->field_width = array(12, 20, 50, 40, 15, 15, 20, 20, 20, 20, 20, 20);

		$this->print_field_header();
	}

	private function print_field_header() //Width array
	{
		$y_pos = $this->y;
		$this->SetDrawColor(0,0,0);
		$this->SetLineWidth(0.2);
		$this->Line(282,$y_pos,10,$y_pos);
		$this->ln(1);
        foreach($this->field_title as $key=>$value)
        {
            $this->Cell($this->field_width[$key], 8, $value, 0, 0, $this->field_position[$key]);
        }
        $this->ln(8);

		$y_pos = $this->y;
		$this->SetDrawColor(0,0,0);
		$this->SetLineWidth(0.2);
		$this->Line(282,$y_pos,10,$y_pos);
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

            // $col++;
            // $rec_value = $value['farmer_bill_id'];
            // $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            // $farmer_bill_id = explode("\n", $rec_value);

            $col++;
            $rec_value = date('d-m-Y', strtotime($value['consignment_date'])); 
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $consignment_date = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['consignment_farmer_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $farmer_name = explode("\n", $rec_value);

            // $col++;
            // $rec_value = $value['customer_name'];
            // $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            // $customer_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['item_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $item_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['no'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $no = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['weight'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $weight = explode("\n", $rec_value);


            $col++;
            $rec_value = $value['act_qty'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $act_qty = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['act_rate'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $act_rate = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['act_total'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $act_total = explode("\n", $rec_value);


            $col++;
            $rec_value = $value['qty'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $qty = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['rate'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $rate = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['total'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $total = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['farmer_weight'];
            //$nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $farmer_weight = explode("\n", $rec_value);

            // "farmer_bill_id"=>$farmer_bill_id,

            $data[] = array("sno"=>$sno, "consignment_date"=>$consignment_date, "farmer_name"=>$farmer_name, "item_name"=>$item_name, "no"=>$no, "weight"=>$weight, "act_qty"=>$act_qty, "act_rate"=>$act_rate, "act_total"=>$act_total, "qty"=>$qty, "rate"=>$rate, "total"=>$total, "farmer_weight"=>$farmer_weight);
            $index++;
        }

        foreach ($data as $key=>$value) 
        {
            $tmp_value = $value;
            $max_lines=0;
            foreach ($tmp_value as $key=>$value) 
            {
                $max_lines = max($max_lines,count($value));
            }

            for($i=0;$i<$max_lines;$i++)
            {
                $col = 0;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['sno'][$i]) ? $tmp_value['sno'][$i] : '', 0, 0, $this->field_position[$col] );   

                // $col++;
                // $this->Cell($this->field_width[$col],5,isset($tmp_value['farmer_bill_id'][$i]) ? $tmp_value['farmer_bill_id'][$i] : '', 0, 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['consignment_date'][$i]) ? $tmp_value['consignment_date'][$i] : '', 0, 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['farmer_name'][$i]) ? $tmp_value['farmer_name'][$i] : '', 0, 0, $this->field_position[$col]);

                // $col++;
                // $this->Cell($this->field_width[$col],5,isset($tmp_value['customer_name'][$i]) ? $tmp_value['customer_name'][$i] : '', 0, 0, $this->field_position[$col]);                      

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['item_name'][$i]) ? $tmp_value['item_name'][$i] : '', 0, 0, $this->field_position[$col]);                      

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['no'][$i]) ? $tmp_value['no'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['weight'][$i]) ? $tmp_value['weight'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['act_qty'][$i]) ? $tmp_value['act_qty'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['act_rate'][$i]) ? $tmp_value['act_rate'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['act_total'][$i]) ? $tmp_value['act_total'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['qty'][$i]) ? $tmp_value['qty'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['rate'][$i]) ? $tmp_value['rate'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['total'][$i]) ? $tmp_value['total'][$i] : '', 0, 0, $this->field_position[$col]);



                $this->Ln(5);

                if(!array_key_exists("act_qty", $total_array)) $total_array['act_qty'] = 0;
                $total_array['act_qty'] += isset($tmp_value['act_qty'][$i]) ? $tmp_value['act_qty'][$i] : 0 ;

                if(!array_key_exists("act_total", $total_array)) $total_array['act_total'] = 0;
                $total_array['act_total'] += isset($tmp_value['act_total'][$i]) ? $tmp_value['act_total'][$i] : 0 ;

                if(!array_key_exists("qty", $total_array)) $total_array['qty'] = 0;
                $total_array['qty'] += isset($tmp_value['qty'][$i]) ? $tmp_value['qty'][$i] : 0 ;

                if(!array_key_exists("total", $total_array)) $total_array['total'] = 0;
                $total_array['total'] += isset($tmp_value['total'][$i]) ? $tmp_value['total'][$i] : 0 ;

            }
        }   

        $this->Line(282, $this->y, 10, $this->y);
        //$this->SetY($tmpYpos+2);

        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(152,5, "Total", 0, 0, 'R' ); 

        $col++;
        $this->Cell(20,5, number_format($total_array['act_qty'], 2, ".", ""), 0, 0, 'R' );  

        $col++;
        $this->Cell(40,5, number_format($total_array['act_total'], 2, ".", ""), 0, 0, 'R' ); 

        $col++;
        $this->Cell(20,5, number_format($total_array['qty'], 2, ".", ""), 0, 0, 'R' );  

        $col++;
        $this->Cell(40,5, number_format($total_array['total'], 2, ".", ""), 0, 0, 'R' );            
 
        
        $this->Ln(5);
        $this->Line(282, $this->y, 10, $this->y);     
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