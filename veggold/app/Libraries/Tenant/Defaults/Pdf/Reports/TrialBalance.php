<?php namespace App\Libraries\Tenant\Defaults\Pdf\Reports;

use App;

use App\Libraries\KmmUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class TrialBalance extends PDFview
{

	function header()
	{
        $filter = $this->filter;

        $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\ReportCommonHeaderFooter";
        $cls = App::make($class_name);  
        $cls->header($this);

		$fontName = "ARIAL";

		$this->SetFont($fontName,'B',12);						
		$this->Cell(0,0,utf8_decode("Trial Balance"), 0, 0, 'L');
		$this->ln(4);

		$this->SetFont($fontName,'',9);

        $search_data = "";

        if(!empty($filter['date_from']))
        {
            $search_data .= ' Date : ' .(date('d-m-Y', strtotime($filter['date_from'])).","); 
        }

        if(!empty($filter['ledger_type']['name']))
        {
            
           $search_data .= ' Ledger : ' .$filter['ledger_type']['name'].",";
           
        }

        if(!empty($filter['account_type']['name']))
        {
            
           $search_data .= ' Ledger Type : ' .$filter['account_type']['name'].",";
           
        }

        $search_data = rtrim($search_data,',');

        if(!empty($search_data))
        {
            $this->Cell(0,0, $search_data.'.', 0, 0, 'L' );
        }

        $this->ln(4);

        // $y_pos = $this->y;
        // $this->Line(10,$y_pos,10,191);
        // $this->Line(50,$y_pos,50,191);
        // $this->Line(130,$y_pos,130,191);
        // $this->Line(170,$y_pos,170,191);
        // $this->Line(228,$y_pos,228,191);
        // $this->Line(286,$y_pos,286,191);

        // $this->Line(138,191,5,191);

        $this->SetFont($fontName,'B',10);
		$this->field_title = array('S.no','Name', 'Ledger Group', 'Cash Cr', 'Cash Dr');
        $this->field_position = array('L', 'L', 'L', 'R', 'R'); //field position		
		$this->field_width = array(20, 60, 35, 38, 38);

		$this->print_field_header();
	}

	private function print_field_header() //Width array
	{
		// $y_pos = $this->y;
		// $this->SetDrawColor(0,0,0);
		// $this->SetLineWidth(0.2);
		// $this->Line(285,$y_pos,10,$y_pos);
		// $this->ln(1);
        $fontName = "ARIAL";
        $this->SetFont($fontName,'',9);
        foreach($this->field_title as $key=>$value)
        {   
            $this->Cell($this->field_width[$key], 8, $value, 'LRTB', 0, $this->field_position[$key]);
        }
        $this->ln(8);

		// $y_pos = $this->y;
		// $this->SetDrawColor(0,0,0);
		// $this->SetLineWidth(0.2);
		// $this->Line(285,$y_pos,10,$y_pos);
		// $this->ln(1);        
         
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
            $rec_value = $value['name']; 
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['account_type_name']; 
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $account_type_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['cash_credit'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $cash_credit = explode("\n", $rec_value);


            $col++;
            $rec_value = $value['cash_debit'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $cash_debit = explode("\n", $rec_value);


            $data[] = array("sno"=>$sno, "name"=>$name, "account_type_name"=>$account_type_name, "cash_credit"=>$cash_credit, "cash_debit"=>$cash_debit);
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

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['name'][$i]) ? $tmp_value['name'][$i] : '', 'LB', 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['account_type_name'][$i]) ? $tmp_value['account_type_name'][$i] : '', 'LB', 0, $this->field_position[$col]);  

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['cash_credit'][$i]) ? $tmp_value['cash_credit'][$i] : '', 'LB', 0, $this->field_position[$col]);                      

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['cash_debit'][$i]) ? $tmp_value['cash_debit'][$i] : '', 'LBR', 0, $this->field_position[$col]);                      
                
                $this->Ln(5);

                if(!array_key_exists("cash_credit", $total_array)) $total_array['cash_credit'] = 0;
                $total_array['cash_credit'] += isset($tmp_value['cash_credit'][$i]) ? $tmp_value['cash_credit'][$i] : 0;

                if(!array_key_exists("cash_debit", $total_array)) $total_array['cash_debit'] = 0;
                $total_array['cash_debit'] += isset($tmp_value['cash_debit'][$i]) ? $tmp_value['cash_debit'][$i] : 0;
            }
        }   

        //$this->Line(285, $this->y, 10, $this->y);
        //$this->SetY($tmpYpos+2);

        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(115,5, "Total", 'LTB', 0, 'L' ); 

        $col++;
        $this->Cell(38,5, number_format($total_array['cash_credit'], 2, ".", ""), 'LTB', 0, 'R' );

        $col++;
        $this->Cell(38,5, number_format($total_array['cash_debit'], 2, ".", ""), 'LRTB', 0, 'R' );       

        $this->Ln(5);
        //$this->Line(285, $this->y, 10, $this->y); 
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