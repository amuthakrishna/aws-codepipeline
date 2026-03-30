<?php namespace App\Libraries\Tenant\Defaults\Pdf\Reports;

use App;

use App\Libraries\KmmUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class ConsolidatedCustomer extends PDFview
{

	function header()
	{
        $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\ReportCommonHeaderFooter";
        $cls = App::make($class_name);  
        $cls->header($this);

		$fontName = "ARIAL";

		$this->SetFont($fontName,'B',12);						
		$this->Cell(0,0,utf8_decode("Consolidated Customer Enquiry"), 0, 0, 'L');
		$this->ln(4);

		$this->SetFont($fontName,'',9);

		$this->field_title = array('S.no','Tr. No', 'Date', 'Transaction Type', 'Debit', 'Credit');
        $this->field_position = array('L', 'L', 'L', 'L', 'R', 'R'); //field position		
		$this->field_width = array(20, 20, 20, 60, 35, 35);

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
            $rec_value = $value['transaction_id']; 
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $transaction_id = explode("\n", $rec_value);

            $col++;
            $rec_value = date('d-m-Y', strtotime($value['transaction_date'])); 
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $transaction_date = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['transaction_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $transaction_name = explode("\n", $rec_value);


            $col++;
            $rec_value = $value['cash_debit'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $cash_debit = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['cash_credit'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $cash_credit = explode("\n", $rec_value);


            $data[] = array("sno"=>$sno, "transaction_id"=>$transaction_id, "transaction_date"=>$transaction_date, "transaction_name"=>$transaction_name, "cash_debit"=>$cash_debit, "cash_credit"=>$cash_credit);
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
                $this->Cell($this->field_width[$col],5,isset($tmp_value['transaction_id'][$i]) ? $tmp_value['transaction_id'][$i] : '', 0, 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['transaction_date'][$i]) ? $tmp_value['transaction_date'][$i] : '', 0, 0, $this->field_position[$col]);  

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['transaction_name'][$i]) ? $tmp_value['transaction_name'][$i] : '', 0, 0, $this->field_position[$col]);                      

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['cash_debit'][$i]) ? $tmp_value['cash_debit'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['cash_credit'][$i]) ? $tmp_value['cash_credit'][$i] : '', 0, 0, $this->field_position[$col]);                                            
                
                $this->Ln(5);

                if(!array_key_exists("cash_debit", $total_array)) $total_array['cash_debit'] = 0;
                $total_array['cash_debit'] += isset($tmp_value['cash_debit'][$i]) ? $tmp_value['cash_debit'][$i] : 0;

                if(!array_key_exists("cash_credit", $total_array)) $total_array['cash_credit'] = 0;
                $total_array['cash_credit'] += isset($tmp_value['cash_credit'][$i]) ? $tmp_value['cash_credit'][$i] : 0;
            }
        }   

        $this->Line(200, $this->y, 10, $this->y);
        //$this->SetY($tmpYpos+2);

        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(120,5, "Total", 0, 0, 'L' );

        $col++;
        $this->Cell(35,5, number_format($total_array['cash_debit'], 2, ".", ""), 0, 0, 'R' );    

        $col++;
        $this->Cell(35,5, number_format($total_array['cash_credit'], 2, ".", ""), 0, 0, 'R' );    

        $this->Ln(5);
        $this->Line(200, $this->y, 10, $this->y); 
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