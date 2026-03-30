<?php namespace App\Libraries\Tenant\Defaults\Pdf\Reports;

use App;

use App\Libraries\AppUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class DailyStatement extends PDFview
{

	function header()
	{
        $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\ReportCommonHeaderFooter";
        $cls = App::make($class_name);  
        $cls->header($this);

        //$filter = $this->filter;

        $heading1 = $this->heading1;

        $heading2 = $this->heading2;

		$fontName = "ARIAL";

		$this->SetFont($fontName,'B',12);						
		$this->Cell(0,0,utf8_decode("Daily Statement"), 0, 0, 'L');
		$this->ln(4);

        $this->SetFont($fontName,'B',9);   
        $this->Cell(80,0,utf8_decode($heading1), 0, 0, 'R');

        $this->Cell(50,0,utf8_decode($heading2), 0, 0, 'R');

         $this->Cell(40,0,utf8_decode("Difference"), 0, 0, 'R');

        $this->SetFont($fontName,'',9);




       /* $search_data = "";

        if(!empty($filter['journal_no_from']) &&  !empty($filter['journal_no_to']))
        {
            
         $search_data .= ' No : ' .$filter['journal_no_from']. " - ".$filter['journal_no_to'].",";
           
        }elseif(!empty($filter['journal_no_from']))
        {
           $search_data .= ' No : ' .$filter['journal_no_from'].","; 
        }
        elseif(!empty($filter['journal_no_to']))
        {
            $search_data .= ' No : ' .$filter['journal_no_to'].","; 
        }
    

        if(!empty($filter['journal_date_from']) && !empty($filter['journal_date_to']))
        {
            
           $search_data .= ' Date : ' .(date('d-m-Y', strtotime($filter['journal_date_from']))). " - ".(date('d-m-Y', strtotime($filter['journal_date_to'])).",");
           
        }elseif(!empty($filter['journal_date_from']))
        {
            $search_data .= ' Date : ' .(date('d-m-Y', strtotime($filter['journal_date_from'])).","); 
        }
        elseif(!empty($filter['journal_date_to']))
        {
            $search_data .= ' Date : ' .(date('d-m-Y', strtotime($filter['journal_date_to'])).","); 
        }

        if(!empty($filter['from_ledger']['name']))
        {
            
           $search_data .= ' From : ' .$filter['from_ledger']['name'].",";
           
        }

        if(!empty($filter['to_ledger']['name']))
        {
            
           $search_data .= ' To : ' .$filter['to_ledger']['name'].",";
           
        }

        /*$this->Cell(0,0, $search_data, 0, 0, 'L' );*/ 

        /*$search_data = rtrim($search_data,',');

        if(!empty($search_data))
        {
            $this->Cell(0,0, $search_data.'.', 0, 0, 'L' );
        }*/

        $this->ln(5);

		$this->SetFont($fontName,'',9);

		$this->field_title = array('S.no', 'Item', 'Nos', 'Qty', 'Amount', 'Nos', 'Qty', 'Amount','Nos', 'Qty', 'Amount');
        $this->field_position = array('L', 'L', 'R', 'R', 'R', 'R', 'R', 'R','R', 'R', 'R'); //field position		
		$this->field_width = array(9, 40, 10, 15, 22, 15, 10, 22, 10, 15, 22);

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

        $total = $this->total;

        $income_total = $total['income_total'];

        $expense_total = $total['expense_total'];

        $income = $this->income;

        $expense = $this->expense;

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
            $rec_value = $value['item_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $item_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['n1'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $n1 = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['n2'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $n2 = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['n3'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $n3 = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['n4'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $n4 = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['n5'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $n5 = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['n6'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $n6 = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['n7'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $n7 = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['n8'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $n8 = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['n9'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $n9 = explode("\n", $rec_value);

            $data[] = array("sno"=>$sno, "item_name"=>$item_name, "n1"=>$n1, "n2"=>$n2, "n3"=>$n3, "n4"=>$n4, "n5"=>$n5, "n6"=>$n6, "n7"=>$n7, "n8"=>$n8, "n9"=>$n9);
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
                $this->Cell($this->field_width[$col],5,isset($tmp_value['item_name'][$i]) ? $tmp_value['item_name'][$i] : '', 0, 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['n1'][$i]) ? $tmp_value['n1'][$i] : '', 0, 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['n2'][$i]) ? $tmp_value['n2'][$i] : '', 0, 0, $this->field_position[$col]); 

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['n3'][$i]) ? $tmp_value['n3'][$i] : '', 0, 0, $this->field_position[$col]);                                                            
                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['n4'][$i]) ? $tmp_value['n4'][$i] : '', 0, 0, $this->field_position[$col]); 

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['n5'][$i]) ? $tmp_value['n5'][$i] : '', 0, 0, $this->field_position[$col]); 

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['n6'][$i]) ? $tmp_value['n6'][$i] : '', 0, 0, $this->field_position[$col]); 

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['n7'][$i]) ? $tmp_value['n7'][$i] : '', 0, 0, $this->field_position[$col]); 

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['n8'][$i]) ? $tmp_value['n8'][$i] : '', 0, 0, $this->field_position[$col]); 

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['n9'][$i]) ? $tmp_value['n9'][$i] : '', 0, 0, $this->field_position[$col]); 


                $this->Ln(5);

                /*if(!array_key_exists("amount", $total_array)) $total_array['amount'] = 0;
                $total_array['amount'] += isset($tmp_value['amount'][$i]) ? $tmp_value['amount'][$i] : 0 ;*/
            }
        }   

        $this->Line(200, $this->y, 10, $this->y);
        //$this->SetY($tmpYpos+2);

        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(49,5, "Total", 0, 0, 'L' ); 

        $col++;
        $this->Cell(10,5, $total['n1'], 0, 0, 'R' );   

        $col++;
        $this->Cell(15,5, $total['n2'], 0, 0, 'R' );   

        $col++;
        $this->Cell(22,5, $total['n3'], 0, 0, 'R' );     

        $col++;
        $this->Cell(10,5, $total['n4'], 0, 0, 'R' );   

        $col++;
        $this->Cell(15,5, $total['n5'], 0, 0, 'R' ); 

        $col++;
        $this->Cell(22,5, $total['n6'], 0, 0, 'R' );

        $col++;
        $this->Cell(10,5, $total['n7'], 0, 0, 'R' );   

        $col++;
        $this->Cell(15,5, $total['n8'], 0, 0, 'R' ); 

        $col++;
        $this->Cell(22,5, $total['n9'], 0, 0, 'R' );              

        $this->Ln(5);
        $this->Line(200, $this->y, 10, $this->y);        


        $this->Cell(30,10, "Excess Nos", 0, 0, 'L' ); 

        $this->Cell(30,10, $total['n4'] - $total['n1'], 0, 0, 'L' ); 


        $this->Cell(30,10, "Excess Qty", 0, 0, 'L' ); 

        $this->Cell(30,10, $total['n5'] - $total['n2'], 0, 0, 'L' ); 

        $this->Cell(30,10, "Excess Value", 0, 0, 'L' ); 

        $this->Cell(30,10, $total['n6'] - $total['n3'], 0, 0, 'L' ); 

        $this->ln(6);

        $this->SetFont($fontName,'',9); 

        $this->ln(8);

        $this->SetFont($fontName,'B',9); 

        $this->Cell(30,5, "Income", 0, 0, 'L' ); 

        $this->SetFont($fontName,'',9); 

        $this->ln(6);
        
        
        //Left Side Part

        $tmpYpos = $this->y;

        $this->SetY($tmpYpos);

        $this->field_title1 = array('S.no', 'Ledger', 'Amount');
        $this->field_position1 = array('L', 'L', 'R'); //field position     
        $this->field_width1 = array(20, 35, 20); 


        $this->print_field_header1();


        $tmp1Ypos = $this->y;
        $data1 = array();
        $index = 1;
        foreach ($income as $key=>$value) 
        {
            $col = 0;
            $rec_value = $index; //S.No
            $nb=$this->WordWrap($rec_value, $this->field_width1[$col], $this);
            $sno = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['ledger_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width1[$col], $this);
            $ledger_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['total'];
            $nb=$this->WordWrap($rec_value, $this->field_width1[$col], $this);
            $total = explode("\n", $rec_value);

            $data1[] = array("sno"=>$sno, "ledger_name"=>$ledger_name, "total"=>$total);
            $index++;
        }
        
        if(count($data1) >0)
        {
            foreach ($data1 as $key=>$value) 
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
                    $this->Cell($this->field_width1[$col],5,isset($tmp_value['sno'][$i]) ? $tmp_value['sno'][$i] : '', 0, 0, $this->field_position1[$col] );   

                    $col++;
                    $this->Cell($this->field_width1[$col],5,isset($tmp_value['ledger_name'][$i]) ? $tmp_value['ledger_name'][$i] : '', 0, 0, $this->field_position1[$col]);   

                    $col++;
                    $this->Cell($this->field_width1[$col],5,isset($tmp_value['total'][$i]) ? $tmp_value['total'][$i] : '', 0, 0, $this->field_position1[$col]);   

                    $this->Ln(5);


                }
            }
        } 

        $this->Line(100, $this->y, 10, $this->y);
        //$this->SetY($tmpYpos+2);

        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(30,5, "Total", 0, 0, 'L' ); 

        $col++;
        $this->Cell(45,5, $income_total, 0, 0, 'R' );

        $this->Ln(5);
        $this->Line(100, $this->y, 10, $this->y);    


        $this->SetFont($fontName,'',9); 

        //Right Side Part
        $tmpYpos = $this->y;
        
        $this->SetY($tmpYpos);

        $this->Ln(5); 
        //$this->Line(100, $this->y, 10, $this->y);


        $this->SetFont($fontName,'B',9); 

        $this->Ln(5); 

        $this->Cell(30,0, "Expense", 0, 0, 'L' ); 

        $this->Ln(5); 

        $this->SetFont($fontName,'',9); 

        $this->field_title2 = array('S.no', 'Ledger', 'Amount');
        $this->field_position2 = array('L', 'L', 'R'); //field position     
        $this->field_width2 = array(20, 35, 20); 

        $this->print_field_header2();


        $tmp1Ypos = $this->y;

        $index = 1;
        $data2 = array();
        foreach ($expense as $key=>$value) 
        {
            $col = 0;
            $rec_value = $index; //S.No
            $nb=$this->WordWrap($rec_value, $this->field_width2[$col], $this);
            $sno = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['ledger_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width2[$col], $this);
            $ledger_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['total'];
            $nb=$this->WordWrap($rec_value, $this->field_width2[$col], $this);
            $total = explode("\n", $rec_value);

            $data2[] = array("sno"=>$sno, "ledger_name"=>$ledger_name, "total"=>$total);
            $index++;
        }

        foreach ($data2 as $key=>$value) 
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
                $this->Cell($this->field_width2[$col],5,isset($tmp_value['sno'][$i]) ? $tmp_value['sno'][$i] : '', 0, 0, $this->field_position2[$col] );   

                $col++;
                $this->Cell($this->field_width2[$col],5,isset($tmp_value['ledger_name'][$i]) ? $tmp_value['ledger_name'][$i] : '', 0, 0, $this->field_position2[$col]);   

                $col++;
                $this->Cell($this->field_width2[$col],5,isset($tmp_value['total'][$i]) ? $tmp_value['total'][$i] : '', 0, 0, $this->field_position2[$col]);   

                $this->Ln(5);


            }
        } 

         $this->Line(100, $this->y, 10, $this->y);
        //$this->SetY($tmpYpos+2);

        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(30,5, "Total", 0, 0, 'L' ); 

        $col++;
        $this->Cell(45,5, $expense_total, 0, 0, 'R' );

        $this->Ln(5);
        $this->Line(100, $this->y, 10, $this->y);

        return;
	}

    private function print_field_header1() //Width array
    {
        $y_pos = $this->y;
        $this->SetDrawColor(0,0,0);
        $this->SetLineWidth(0.2);
        $this->Line(100,$y_pos,10,$y_pos);
        $this->ln(1);
        foreach($this->field_title1 as $key=>$value)
        {
            $this->Cell($this->field_width1[$key], 8, $value, 0, 0, $this->field_position1[$key]);
        }
        $this->ln(8);

        $y_pos = $this->y;
        $this->SetDrawColor(0,0,0);
        $this->SetLineWidth(0.2);
        $this->Line(100,$y_pos,10,$y_pos);
        $this->ln(1);        
         
    }

    private function print_field_header2() //Width array
    {
        $y_pos = $this->y;
        $this->SetDrawColor(0,0,0);
        $this->SetLineWidth(0.2);
        $this->Line(100,$y_pos,10,$y_pos);
        $this->ln(1);
        foreach($this->field_title2 as $key=>$value)
        {
            $this->Cell($this->field_width2[$key], 8, $value, 0, 0, $this->field_position2[$key]);
        }
        $this->ln(8);

        $y_pos = $this->y;
        $this->SetDrawColor(0,0,0);
        $this->SetLineWidth(0.2);
        $this->Line(100,$y_pos,10,$y_pos);
        $this->ln(1);        
         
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