<?php namespace App\Libraries\Tenant\Defaults\Pdf\Reports;

use App;

use App\Libraries\AppUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class TrialBalanceDetail extends PDFview
{

	function header()
	{

        $filter = $this->filter;

        $rsopening_values = $this->rsopening_values;

        $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\ReportCommonHeaderFooter";
        $cls = App::make($class_name);  
        $cls->header($this);

		$fontName = "ARIAL";

		$this->SetFont($fontName,'B',12);						
		$this->Cell(0,0,utf8_decode("Trial Balance Detail"), 0, 0, 'L');
		$this->ln(4);

        $this->SetFont($fontName,'',9);

        $search_data = "";

        if(!empty($filter['date_from']) && !empty($filter['date_to']))
        {
            
           $search_data .= ' Date : ' .(date('d-m-Y', strtotime($filter['date_from']))). " - ".(date('d-m-Y', strtotime($filter['date_to'])).",");
        }

        $search_data .= ' Ledger : ' .$filter['ledger_name'].",";

        $search_data = rtrim($search_data,',');

        if(!empty($search_data))
        {
            $this->Cell(0,0, $search_data.'.', 0, 0, 'L' );
        }

        $this->ln(4);

        // $this->Line(280, $this->y, 10, $this->y);

        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(140,5, "Opening", 'LT', 0, 'R' ); 

        $col++;
        $this->Cell(25,5, number_format($rsopening_values['cash_credit'], 2, ".", ""), 'LT', 0, 'R' );    

        $col++;
        $this->Cell(25,5, number_format($rsopening_values['cash_debit'], 2, ".", ""), 'LRT', 0, 'R' );  
    

        $this->Ln(5);
        // $this->Line(280, $this->y, 10, $this->y);  

		$this->SetFont($fontName,'',9);

		$this->field_title = array('S.No', 'Date', 'Transaction', 'No', 'Name', 'Cash Cr', 'Cash Dr');
        $this->field_position = array('L', 'L', 'L', 'L', 'L', 'R', 'R'); //field position		
		$this->field_width = array(15, 20, 40, 15, 50, 25, 25);

		$this->print_field_header();
	}

	private function print_field_header() //Width array
	{
		$y_pos = $this->y;
		$this->SetDrawColor(0,0,0);
		$this->SetLineWidth(0.2);
		$this->Line(200,$y_pos,10,$y_pos);
		//$this->ln(1);
        foreach($this->field_title as $key=>$value)
        {
            $this->Cell($this->field_width[$key], 8, $value, 'LRB', 0, $this->field_position[$key]);
        }
        $this->ln(8);

		// $y_pos = $this->y;
		// $this->SetDrawColor(0,0,0);
		// $this->SetLineWidth(0.2);
		// $this->Line(280,$y_pos,10,$y_pos);
		// $this->ln(1);        
         
	}

	public function body_content()
	{	
		$rs = $this->rs;

        $rsclosing_values   = $this->rsclosing_values;
        $rstotal_values     = $this->rstotal_values;
        $transaction_values = $this->transaction_values;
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

            /*$col++;
            $rec_value = $value['$index'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $index = explode("\n", $rec_value);*/

            $col++;
            $rec_value = date('d-m-Y', strtotime($value['transaction_date'])); 
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $transaction_date = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['transaction_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $transaction_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['transaction_id'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $transaction_id = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $name = explode("\n", $rec_value);

            $col++;
            if($value['cash_credit'] == 0)
                $rec_value = '';
            else
                $rec_value = $value['cash_credit']; 

            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $cash_credit = explode("\n", $rec_value);

            $col++;
            if($value['cash_debit'] == 0)
                $rec_value = '';
            else
                $rec_value = $value['cash_debit']; 

            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $cash_debit = explode("\n", $rec_value);


            $data[] = array("sno"=>$sno, "transaction_date"=>$transaction_date, "transaction_name"=>$transaction_name, "transaction_id"=>$transaction_id, "name"=>$name, "cash_credit"=>$cash_credit, "cash_debit"=>$cash_debit);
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
                $this->Cell($this->field_width[$col],5,isset($tmp_value['sno'][$i]) ? $tmp_value['sno'][$i] : '', 'LB', 0, $this->field_position[$col] );   

                /*$col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['$index'][$i]) ? $tmp_value['$index'][$i] : '', 0, 0, $this->field_position[$col]);   
*/
                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['transaction_date'][$i]) ? $tmp_value['transaction_date'][$i] : '', 'LB', 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['transaction_name'][$i]) ? $tmp_value['transaction_name'][$i] : '', 'LB', 0, $this->field_position[$col]);                      

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['transaction_id'][$i]) ? $tmp_value['transaction_id'][$i] : '', 'LB', 0, $this->field_position[$col]);                      

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['name'][$i]) ? $tmp_value['name'][$i] : '', 'LB', 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['cash_credit'][$i]) ? $tmp_value['cash_credit'][$i] : '', 'LB', 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['cash_debit'][$i]) ? $tmp_value['cash_debit'][$i] : '', 'LBR', 0, $this->field_position[$col]);


                $this->Ln(5);

           
            }
        }   

        //$this->Line(280, $this->y, 10, $this->y);
        //$this->SetY($tmpYpos+2);

        
        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(140,5, "Transaction Total", 'LTB', 0, 'R' ); 

        $col++;
        $this->Cell(25,5, number_format($transaction_values['cash_credit'], 2, ".", ""), 'LRTB', 0, 'R' );    

        $col++;
        $this->Cell(25,5, number_format($transaction_values['cash_debit'], 2, ".", ""), 'RTB', 0, 'R' );  
        $this->Ln(5);
     
        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(140,5, "Current Total", 'LTB', 0, 'R' ); 

        $col++;
        $this->Cell(25,5, number_format($rstotal_values['cash_credit'], 2, ".", ""), 'LRTB', 0, 'R' );    

        $col++;
        $this->Cell(25,5, number_format($rstotal_values['cash_debit'], 2, ".", ""), 'RTB', 0, 'R' );  
        $this->Ln(5);

        // $this->Line(280, $this->y, 10, $this->y);     
        //$this->Line(280, $this->y, 10, $this->y);
        //$this->SetY($tmpYpos+2);

        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(140,5, "Closing", 'LTB', 0, 'R' ); 

        $col++;
        $this->Cell(25,5, number_format($rsclosing_values['cash_credit'], 2, ".", ""), 'LRTB', 0, 'R' );    

        $col++;
        $this->Cell(25,5, number_format($rsclosing_values['cash_debit'], 2, ".", ""), 'RTB', 0, 'R' );           
     
        
        $this->Ln(5);
        //$this->Line(280, $this->y, 10, $this->y);     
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