<?php namespace App\Libraries\Tenant\Defaults\Pdf\Reports;

use App;
use Session;

use App\Libraries\KmmUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class VilasamSalesRateWise extends PDFview
{
	function header()
	{
        $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\ReportCommonHeaderFooter";
        $cls = App::make($class_name);  
        $cls->header($this);
        $rsfilter = $this->filter;
		$fontName = "ARIAL";

		$this->SetFont($fontName,'B',12);						
		$this->Cell(0,0,utf8_decode("Vilasam Sales Rate Wise Enquiry"), 0, 0, 'L');
		$this->ln(8);

		$this->SetFont($fontName,'',10);                       
        $this->MultiCell(0,5, $rsfilter['search_string'], 0, 'L', false );
        $this->ln(5);

		$this->field_title = array('S.No', 'Item Name', 'Lot No', 'Nos', 'Qty', 'Rate','Amount');
        $this->field_position = array('L', 'L', 'L', 'R', 'R', 'R', 'R'); //field position		
		$this->field_width = array(10, 50, 30, 15, 20, 20, 20 );

		$this->print_field_header();

	}

	private function print_field_header() //Width array
	{
		$y_pos = $this->y;
        $this->Line(175,$y_pos,10,$y_pos);
		$this->ln(1);

        foreach($this->field_title as $key=>$value)
        {
            $this->Cell($this->field_width[$key], 8, $value, 0, 0, $this->field_position[$key]);
        }
        $this->ln(8);
        
        $y_pos = $this->y;
		$this->Line(175,$y_pos,10,$y_pos);
		$this->ln(1);        
	}

	public function body_content()
	{	
		$rs = $this->rs;

        $rsTotal = $this->rsTotal;

		$fontName = "ARIAL";

		$this->SetFont($fontName,'',10); //9 is old

		$tmpYpos = $this->y;
		
		//$this->SetWidths($this->field_width);
		$data = array();
		$index = 1;
        foreach ($rs as $key=>$value) 
        {
            $col = 0;
            $rec_value = $index;
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $sno = explode("\n", $rec_value);
 
            $col++;
            $rec_value = $value['item_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $item_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['vilasam'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $vilasam = explode("\n", $rec_value);
 
            $col++;
            $rec_value = $value['nos']; 
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $nos = explode("\n", $rec_value);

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
 
            $data[] = array("sno"=>$sno,  "item_name"=>$item_name, "vilasam"=>$vilasam,   "nos"=>$nos,  "qty"=>$qty,  "rate"=>$rate,  "total"=>$total);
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
                $this->Cell($this->field_width[$col],5,isset($tmp_value['vilasam'][$i]) ? $tmp_value['vilasam'][$i] : '', 0, 0, $this->field_position[$col]); 

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['nos'][$i]) ? $tmp_value['nos'][$i] : '', 0, 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['qty'][$i]) ? $tmp_value['qty'][$i] : '', 0, 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['rate'][$i]) ? $tmp_value['rate'][$i] : '', 0, 0, $this->field_position[$col]);                      

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['total'][$i]) ? $tmp_value['total'][$i] : '', 0, 0, $this->field_position[$col]);  

                $this->Ln(5);
            }
        }   
        $this->Line(175, $this->y, 10, $this->y);
        //$this->SetY($tmpYpos+2);

        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(90,5, "Total", 0, 0, 'L' ); 


        $col++;
        $this->Cell(15,5, number_format($rsTotal['total_nos'], 0, ".", ""), 0, 0, 'R' );     


        $col++;
        $this->Cell(20,5, number_format($rsTotal['total_qty'], 2, ".", ""), 0, 0, 'R' );     

        $col++;
        $this->Cell(40,5, number_format($rsTotal['total_amount'], 2, ".", ""), 0, 0, 'R' );     
 
        $this->Ln(5);
        $this->Line(175, $this->y, 10, $this->y);  
        return;
	}

    private function doCustomCrDrNumber($valueAmount)
    {
        $amount_value = number_format($valueAmount, 2, ".", "");

        $cr_dr = " Dr";
        if($amount_value < 0)
        {
            $cr_dr = " Cr";

            $amount_value = $amount_value * -1;
        }

        if($amount_value == 0)
        {
            $cr_dr = "";
        }

        return number_format($amount_value, 2, ".", "").$cr_dr;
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