<?php namespace App\Libraries\Tenant\Defaults\Pdf\Reports;

use App;

use App\Libraries\AppUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class CustomerBillSummary extends PDFview
{

	function header()
	{
        $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\ReportCommonHeaderFooter";
        $cls = App::make($class_name);  
        $cls->header($this);

        $filter = $this->filter;

		$fontName = "ARIAL";

		$this->SetFont($fontName,'B',12);						
		$this->Cell(0,0,utf8_decode("Customer Bill Summary Enquiry"), 0, 0, 'L');
		$this->ln(6);

        $this->SetFont($fontName,'',9);

        $search_data = "";

        if(!empty($filter['customer_no_from']) &&  !empty($filter['customer_no_to']))
        {
            
           $search_data .= 'No : ' .$filter['customer_no_from']. " - ".$filter['customer_no_to'].",";
           
        }elseif(!empty($filter['customer_no_from']))
        {
            $search_data .= 'No : ' .$filter['customer_no_from'].","; 
        }
        elseif(!empty($filter['customer_no_to']))
        {
            $search_data .= 'No : ' .$filter['customer_no_to'].","; 
        }
    

        if(!empty($filter['customer_date_from']) && !empty($filter['customer_date_to']))
        {
             
            $search_data .= 'date : ' .(date('d-m-Y', strtotime($filter['customer_date_from']))). " - ".(date('d-m-Y', strtotime($filter['customer_date_to'])).",");
           
        }elseif(!empty($filter['customer_date_from']))
        {
            $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['customer_date_from'])).","); 
        }
        elseif(!empty($filter['customer_date_to']))
        {
            $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['customer_date_to'])).","); 
        }

        if(!empty($filter['customer_ledger']['name']))
        {
            
            $search_data .=   'Customer : ' .$filter['customer_ledger']['name'].",";
           
        }

        if(!empty($filter['agent']['name']))
        {
            
            $search_data .=   'Agent : ' .$filter['agent']['name'].",";
           
        }

        if(!empty($filter['c_no']))
        {
            
            $search_data .=   'C.No : ' .$filter['c_no'].",";
           
        }

        if(!empty($filter['item']['name']))
        {
            
           $search_data .=   'Item : ' .$filter['item']['name'].",";
           
        }

        if(!empty($filter['vilasam']))
        {
            
           $search_data .=   'Vilasam : ' .$filter['vilasam']['vilasam'].",";
           
        }

        /*$this->Cell(0,0, $search_data, 0, 0, 'L' ); */

        $search_data = rtrim($search_data,',');

        if(!empty($search_data))
        {
            $this->Cell(0,0, $search_data.'.', 0, 0, 'L' );
        }

        $this->ln(5);

		$this->SetFont($fontName,'',9);

		$this->field_title = array('S.No', 'No', 'Date','Bill Type', 'Customer', 'Agent', 'Place', 'Lorry No', 'C. No.', 'Amount','Expenses','Nett Total');
        $this->field_position = array('L', 'L', 'L', 'L', 'L', 'L', 'L', 'L', 'L','R','R','R'); //field position		
		$this->field_width = array(10, 10, 20, 25, 40, 40, 25, 20, 20,  20, 20, 20);

		$this->print_field_header();
	}

	private function print_field_header() //Width array
	{
		$y_pos = $this->y;
		$this->SetDrawColor(0,0,0);
		$this->SetLineWidth(0.2);
		$this->Line(280,$y_pos,10,$y_pos);
		$this->ln(1);
        foreach($this->field_title as $key=>$value)
        {
            $this->Cell($this->field_width[$key], 8, $value, 0, 0, $this->field_position[$key]);
        }
        $this->ln(8);

		$y_pos = $this->y;
		$this->SetDrawColor(0,0,0);
		$this->SetLineWidth(0.2);
		$this->Line(280,$y_pos,10,$y_pos);
		$this->ln(1);        
         
	}

	public function body_content()
	{	
		$rs = $this->rs;
        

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
            $rec_value = $value['customer_bill_id'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $customer_bill_id = explode("\n", $rec_value);

            $col++;
            $rec_value = date('d-m-Y', strtotime($value['customer_date'])); 
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $customer_date = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['customer_bill_type'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $customer_bill_type = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['customer_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $customer_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['agent_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $agent_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['place'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $place = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['lorry_no'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $lorry_no = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['c_no'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $c_no = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['customer_total_amount'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $customer_total_amount = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['total_expenses_amount'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $total_expenses_amount = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['nett_amount'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $nett_amount = explode("\n", $rec_value);

            $data[] = array("sno"=>$sno, "customer_bill_id"=>$customer_bill_id, "customer_date"=>$customer_date,"customer_bill_type"=>$customer_bill_type, "customer_name"=>$customer_name,"agent_name"=>$agent_name, "place"=>$place,"lorry_no"=>$lorry_no, "c_no"=>$c_no, "customer_total_amount"=>$customer_total_amount, "total_expenses_amount"=>$total_expenses_amount, "nett_amount"=>$nett_amount);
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

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['customer_bill_id'][$i]) ? $tmp_value['customer_bill_id'][$i] : '', 0, 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['customer_date'][$i]) ? $tmp_value['customer_date'][$i] : '', 0, 0, $this->field_position[$col]); 

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['customer_bill_type'][$i]) ? $tmp_value['customer_bill_type'][$i] : '', 0, 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['customer_name'][$i]) ? $tmp_value['customer_name'][$i] : '', 0, 0, $this->field_position[$col]); 

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['agent_name'][$i]) ? $tmp_value['agent_name'][$i] : '', 0, 0, $this->field_position[$col]);                      

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['place'][$i]) ? $tmp_value['place'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['lorry_no'][$i]) ? $tmp_value['lorry_no'][$i] : '', 0, 0, $this->field_position[$col]); 

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['c_no'][$i]) ? $tmp_value['c_no'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['customer_total_amount'][$i]) ? $tmp_value['customer_total_amount'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['total_expenses_amount'][$i]) ? $tmp_value['total_expenses_amount'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['nett_amount'][$i]) ? $tmp_value['nett_amount'][$i] : '', 0, 0, $this->field_position[$col]); 


                $this->Ln(5);

                if(!array_key_exists("total_amount", $total_array)) $total_array['total_amount'] = 0;
                $total_array['total_amount'] += isset($tmp_value['customer_total_amount'][$i]) ? $tmp_value['customer_total_amount'][$i] : 0 ;

                if(!array_key_exists("total_expenses_amount", $total_array)) $total_array['total_expenses_amount'] = 0;
                $total_array['total_expenses_amount'] += isset($tmp_value['total_expenses_amount'][$i]) ? $tmp_value['total_expenses_amount'][$i] : 0 ;

                if(!array_key_exists("nett_amount", $total_array)) $total_array['nett_amount'] = 0;
                $total_array['nett_amount'] += isset($tmp_value['nett_amount'][$i]) ? $tmp_value['nett_amount'][$i] : 0 ;
            }
        }   

        $this->Line(280, $this->y, 10, $this->y);
        //$this->SetY($tmpYpos+2);

        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(200,5, "Total", 0, 0, 'L' ); 

        $col++;
        $this->Cell(30,5, number_format($total_array['total_amount'], 2, ".", ""), 0, 0, 'R' ); 

        $col++;
        $this->Cell(20,5, number_format($total_array['total_expenses_amount'], 2, ".", ""), 0, 0, 'R' );

        $col++;
        $this->Cell(20,5, number_format($total_array['nett_amount'], 2, ".", ""), 0, 0, 'R' );

        $this->Ln(5);
        $this->Line(280, $this->y, 10, $this->y);        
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