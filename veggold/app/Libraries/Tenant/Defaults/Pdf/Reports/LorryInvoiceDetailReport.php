<?php namespace App\Libraries\Tenant\Defaults\Pdf\Reports;

use App;

use App\Libraries\AppUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class LorryInvoiceDetailReport extends PDFview
{

	function header()
	{
        $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\ReportCommonHeaderFooter";
        $cls = App::make($class_name);  
        $cls->header($this);

        $filter = $this->filter;

        $report_type = $this->report_type;

		$fontName = "ARIAL";

		$this->SetFont($fontName,'B',12);

        if($report_type ==2)
            $name ="Customer";
        else
            $name ="Supplier";

		$this->Cell(0,0,utf8_decode($name." Lorry Invoice Detail"), 0, 0, 'L');      
		$this->ln(6);

        $this->SetFont($fontName,'',9);

        if(isset($filter['search_string']))
        {
            $this->Cell(0,0, $filter['search_string'].'.', 0, 0, 'L' );
        }

        $this->ln(4);

		$this->SetFont($fontName,'',9);

		$this->field_title = array('S.No', 'Date', 'Lorry No', 'Agent', 'Driver', $name, 'Lemon', 'Thar', 'Box','B.O.',  'Full', 'Half', 'Amount');
        $this->field_position = array('L', 'L', 'L', 'L', 'L', 'L', 'R', 'R', 'R', 'R', 'R', 'R', 'R'); //field position		
		$this->field_width = array(12, 20, 35, 37, 37, 37, 12, 12, 12, 12, 12, 12, 20);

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
        $rsTotal = $this->rsTotal;
        $report_type = $this->report_type;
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
            $rec_value = date('d-m-Y', strtotime($value['invoice_date'])); 
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $invoice_date = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['lorry_no'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $lorry_no = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['agent_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $agent_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['driver_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $driver_name = explode("\n", $rec_value);

            $col++;
            if($report_type ==2)
              $rec_value = $value['customer_name'];
            else
              $rec_value = $value['supplier_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $ledger_name = explode("\n", $rec_value);


            $col++;
            $rec_value = $value['lemon'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $lemon = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['thar'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $thar = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['box'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $box = explode("\n", $rec_value);


            $col++;
            $rec_value = $value['bo'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $bo = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['full'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $full = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['half'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $half = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['total_amount'];
            //$nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $amount = explode("\n", $rec_value);

            // "farmer_bill_id"=>$farmer_bill_id,

            $data[] = array("sno"=>$sno, "invoice_date"=>$invoice_date, "lorry_no"=>$lorry_no, "agent_name"=>$agent_name, "driver_name"=>$driver_name, "ledger_name"=>$ledger_name, "lemon"=>$lemon, "thar"=>$thar, "box"=>$box, "bo"=>$bo, "full"=>$full, "half"=>$half, "amount"=>$amount);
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
                $this->Cell($this->field_width[$col],5,isset($tmp_value['invoice_date'][$i]) ? $tmp_value['invoice_date'][$i] : '', 0, 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['lorry_no'][$i]) ? $tmp_value['lorry_no'][$i] : '', 0, 0, $this->field_position[$col]);
 
                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['agent_name'][$i]) ? $tmp_value['agent_name'][$i] : '', 0, 0, $this->field_position[$col]);                      

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['driver_name'][$i]) ? $tmp_value['driver_name'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['ledger_name'][$i]) ? $tmp_value['ledger_name'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['lemon'][$i]) ? $tmp_value['lemon'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['thar'][$i]) ? $tmp_value['thar'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['box'][$i]) ? $tmp_value['box'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['bo'][$i]) ? $tmp_value['bo'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['full'][$i]) ? $tmp_value['full'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['half'][$i]) ? $tmp_value['half'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['amount'][$i]) ? $tmp_value['amount'][$i] : '', 0, 0, $this->field_position[$col]);

 
                $this->Ln(5);
 
            }
        }   

        $this->Line(282, $this->y, 10, $this->y);
        //$this->SetY($tmpYpos+2);

        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(178,5, "Total", 0, 0, 'R' ); 

        $col++;
        $this->Cell(12,5, number_format($rsTotal['total_lemon'], 0, ".", ""), 0, 0, 'R' );  

        $col++;
        $this->Cell(12,5, number_format($rsTotal['total_thar'], 0, ".", ""), 0, 0, 'R' ); 

        $col++;
        $this->Cell(12,5, number_format($rsTotal['total_box'], 0, ".", ""), 0, 0, 'R' );  

        $col++;
        $this->Cell(12,5, number_format($rsTotal['total_bo'], 0, ".", ""), 0, 0, 'R' );  

        $col++;
        $this->Cell(12,5, number_format($rsTotal['total_full'], 0, ".", ""), 0, 0, 'R' ); 

        $col++;
        $this->Cell(12,5, number_format($rsTotal['total_half'], 0, ".", ""), 0, 0, 'R' );  

        $col++;
        $this->Cell(20,5, number_format($rsTotal['total_amount'], 2, ".", ""), 0, 0, 'R' );            
 
        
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