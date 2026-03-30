<?php namespace App\Libraries\Tenant\Defaults\Pdf\Reports;

use App;

use App\Libraries\AppUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class CustomerWeeklyStatement extends PDFview
{

	function header()
	{
        $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\ReportCommonHeaderFooter";
        $cls = App::make($class_name);  
        $cls->header($this);

        $filter = $this->filter;

        $agent = $this->agent;

		$fontName = "ARIAL";

		$this->SetFont($fontName,'B',12);	
        if($agent ==0)					
		 $this->Cell(0,0,utf8_decode("Customer Weekly Statement Report"), 0, 0, 'L');
        else
         $this->Cell(0,0,utf8_decode("Agent Weekly Statement Report"), 0, 0, 'L'); 
		$this->ln(4);

        $this->SetFont($fontName,'',9);

        $search_data = "";

        if(!empty($filter['date_from']))
        {
            
         $search_data .= ' Date : ' .$filter['date_from'].",";
           
        }
        if(!empty($filter['customer_ledger']['name']))
        {
            
           $search_data .= ' Customer : ' .$filter['customer_ledger']['name'].",";
           
        }
 
        /*$this->Cell(0,0, $search_data, 0, 0, 'L' );*/ 

        $search_data = rtrim($search_data,',');

        if(!empty($search_data))
        {
            $this->Cell(0,0, $search_data.'.', 0, 0, 'L' );
        }

        $this->ln(5);

		$this->SetFont($fontName,'',9);

        if($agent ==0)
        {
    		$this->field_title = array('S.No', 'Customer', 'Opening', $filter['date1'],  $filter['date2'], $filter['date3'], $filter['date4'], $filter['date5'], $filter['date6'],  $filter['date7'], 'Bill Total', 'Cash Paid', 'Cur Balance');
            $this->field_position = array('L', 'L', 'R', 'R', 'R', 'R', 'R','R', 'R', 'R','R', 'R', 'R'); //field position		
    		$this->field_width = array(10, 40, 20, 20, 20, 20, 20, 20, 20, 20, 20, 20, 20);
        }
        else
        {
            $this->field_title = array('S.No', 'Customer',   $filter['date1'],  $filter['date2'], $filter['date3'], $filter['date4'], $filter['date5'], $filter['date6'],  $filter['date7'], 'Bill Total');
            $this->field_position = array('L', 'L', 'R', 'R', 'R', 'R', 'R','R', 'R', 'R'); //field position      
            $this->field_width = array(10, 40, 20, 20, 20, 20, 20, 20, 20, 20);
        }

		$this->print_field_header();
	}

	private function print_field_header() //Width array
	{
		$y_pos = $this->y;
		$this->SetDrawColor(0,0,0);
		$this->SetLineWidth(0.2);
        if($this->agent ==0)
		  $this->Line(280,$y_pos,10,$y_pos);
        else
          $this->Line(220,$y_pos,10,$y_pos);  
		$this->ln(1);
        foreach($this->field_title as $key=>$value)
        {
            $this->Cell($this->field_width[$key], 8, $value, 0, 0, $this->field_position[$key]);
        }
        $this->ln(8);

		$y_pos = $this->y;
		$this->SetDrawColor(0,0,0);
		$this->SetLineWidth(0.2);
		if($this->agent ==0)
          $this->Line(280,$y_pos,10,$y_pos);
        else
          $this->Line(220,$y_pos,10,$y_pos);  
		$this->ln(1);        
         
	}

	public function body_content()
	{	
		$rs = $this->rs;
        $rsTotal = $this->rsTotal;

        $agent = $this->agent;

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
            $rec_value = $value['customer_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $customer_name = explode("\n", $rec_value);

            if($agent ==0)
            {
                $col++;
                $rec_value = $value['cash_opening']; 
                $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
                $cash_opening = explode("\n", $rec_value);
            }

            $col++;
            $rec_value = $value['date1'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $date1 = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['date2'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $date2 = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['date3'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $date3 = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['date4'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $date4 = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['date5'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $date5 = explode("\n", $rec_value);


            $col++;
            $rec_value = $value['date6'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $date6 = explode("\n", $rec_value);


            $col++;
            $rec_value = $value['date7'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $date7 = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['bill_total'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $bill_total = explode("\n", $rec_value);

            if($agent ==0)
            {
                $col++;
                $rec_value = $value['cash_paid'];
                $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
                $cash_paid = explode("\n", $rec_value);

                $col++;
                $rec_value = $value['cur_balance'];
                $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
                $cur_balance = explode("\n", $rec_value);
            }

           if($agent ==0)
           {
             $data[] = array("sno"=>$sno, "customer_name"=>$customer_name, "cash_opening"=>$cash_opening, "date1"=>$date1, "date2"=>$date2, "date3"=>$date3,"date4"=>$date4,"date5"=>$date5,"date6"=>$date6, "date7"=>$date7, "bill_total"=>$bill_total, "cash_paid"=>$cash_paid, "cur_balance"=>$cur_balance);
           }
           else
           {
             $data[] = array("sno"=>$sno, "customer_name"=>$customer_name,  "date1"=>$date1, "date2"=>$date2, "date3"=>$date3,"date4"=>$date4,"date5"=>$date5,"date6"=>$date6, "date7"=>$date7, "bill_total"=>$bill_total);
          }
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
                $this->Cell($this->field_width[$col],5,isset($tmp_value['customer_name'][$i]) ? $tmp_value['customer_name'][$i] : '', 0, 0, $this->field_position[$col]);   
               
               if($agent ==0)
               {
                    $col++;
                    $this->Cell($this->field_width[$col],5,isset($tmp_value['cash_opening'][$i]) ? $tmp_value['cash_opening'][$i] : '', 0, 0, $this->field_position[$col]); 
               }  

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['date1'][$i]) ? $tmp_value['date1'][$i] : '', 0, 0, $this->field_position[$col]); 

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['date2'][$i]) ? $tmp_value['date2'][$i] : '', 0, 0, $this->field_position[$col]);                                                            

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['date3'][$i]) ? $tmp_value['date3'][$i] : '', 0, 0, $this->field_position[$col]); 

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['date4'][$i]) ? $tmp_value['date4'][$i] : '', 0, 0, $this->field_position[$col]); 

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['date5'][$i]) ? $tmp_value['date5'][$i] : '', 0, 0, $this->field_position[$col]); 

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['date6'][$i]) ? $tmp_value['date6'][$i] : '', 0, 0, $this->field_position[$col]); 

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['date7'][$i]) ? $tmp_value['date7'][$i] : '', 0, 0, $this->field_position[$col]); 

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['bill_total'][$i]) ? $tmp_value['bill_total'][$i] : '', 0, 0, $this->field_position[$col]);


               if($agent ==0)
               { 

                    $col++;
                    $this->Cell($this->field_width[$col],5,isset($tmp_value['cash_paid'][$i]) ? $tmp_value['cash_paid'][$i] : '', 0, 0, $this->field_position[$col]); 

                    $col++;
                    $this->Cell($this->field_width[$col],5,isset($tmp_value['cur_balance'][$i]) ? $tmp_value['cur_balance'][$i] : '', 0, 0, $this->field_position[$col]); 
                }


                $this->Ln(5);
  
 
            }
        }   

        if($this->agent ==0)
          $this->Line(280,$this->y,10,$this->y);
        else
          $this->Line(220,$this->y,10,$this->y);
        //$this->SetY($tmpYpos+2);

        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(50,5, "Total", 0, 0, 'L' ); 

        if($agent ==0)
        { 
            $col++;
            $this->Cell(20,5, number_format($rsTotal['cash_opening'], 2, ".", ""), 0, 0, 'R' );
        } 

        $col++;
        $this->Cell(20,5, number_format($rsTotal['date1'], 2, ".", ""), 0, 0, 'R' ); 

        $col++;
        $this->Cell(20,5, number_format($rsTotal['date2'], 2, ".", ""), 0, 0, 'R' ); 

        $col++;
        $this->Cell(20,5, number_format($rsTotal['date3'], 2, ".", ""), 0, 0, 'R' ); 

        $col++;
        $this->Cell(20,5, number_format($rsTotal['date4'], 2, ".", ""), 0, 0, 'R' ); 

        $col++;
        $this->Cell(20,5, number_format($rsTotal['date5'], 2, ".", ""), 0, 0, 'R' ); 

        $col++;
        $this->Cell(20,5, number_format($rsTotal['date6'], 2, ".", ""), 0, 0, 'R' ); 

        $col++;
        $this->Cell(20,5, number_format($rsTotal['date7'], 2, ".", ""), 0, 0, 'R' ); 

        $col++;
        $this->Cell(20,5, number_format($rsTotal['bill_total'], 2, ".", ""), 0, 0, 'R' ); 

        if($agent ==0)
        { 

            $col++;
            $this->Cell(20,5, number_format($rsTotal['cash_paid'], 2, ".", ""), 0, 0, 'R' ); 

            $col++;
            $this->Cell(20,5, number_format($rsTotal['cur_balance'], 2, ".", ""), 0, 0, 'R' ); 
        }    
     
        $this->Ln(5);
        if($this->agent ==0)
          $this->Line(280,$this->y,10,$this->y);
        else
          $this->Line(220,$this->y,10,$this->y);       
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