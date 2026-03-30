<?php namespace App\Libraries\Tenant\Defaults\Pdf\Reports;

use App;
use Session;

use App\Libraries\KmmUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class VilasamEnquiryReport extends PDFview
{
	function header()
	{
        $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\ReportCommonHeaderFooter";
        $cls = App::make($class_name);  
        $cls->header($this);
        $rsfilter = $this->filter;
		$fontName = "ARIAL";

		$this->SetFont($fontName,'B',12);						
		$this->Cell(0,0,utf8_decode("Vilasam Enquiry"), 0, 0, 'L');
		$this->ln(8);

		$this->SetFont($fontName,'',10);                       
        $this->MultiCell(0,5, $rsfilter['search_string'], 0, 'L', false );
        $this->ln(5);

		$this->field_title = array('S.No', 'Supplier', 'Item Name', 'Lot No', 'Rec qty', 'Rec Bags', 'Rec Value','Iss qty', 'Iss Bags', 'Iss Value');
        $this->field_position = array('L', 'L', 'L', 'L', 'R', 'R', 'R', 'R', 'R', 'R'); //field position		
		$this->field_width = array(10, 35, 25, 20, 17, 17, 20 , 15, 15, 20);

		$this->print_field_header();

	}

	private function print_field_header() //Width array
	{
		$y_pos = $this->y;
        $this->Line(203,$y_pos,10,$y_pos);
		$this->ln(1);

        foreach($this->field_title as $key=>$value)
        {
            $this->Cell($this->field_width[$key], 8, $value, 0, 0, $this->field_position[$key]);
        }
        $this->ln(8);
        
        $y_pos = $this->y;
		$this->Line(203,$y_pos,10,$y_pos);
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
            $rec_value = $value['farmer_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $farmer_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['item_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $item_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['vilasam'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $vilasam = explode("\n", $rec_value);
 
            $col++;
            $rec_value = $value['received_qty']; 
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $received_qty = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['received_nos'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $received_nos = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['received_value'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $received_value = explode("\n", $rec_value);
 
            $col++;
            $rec_value = $value['issued_qty'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $issued_qty = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['issued_nos'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $issued_nos = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['issued_value'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $issued_value = explode("\n", $rec_value);


            $data[] = array("sno"=>$sno,  "farmer_name"=>$farmer_name, "item_name"=>$item_name, "vilasam"=>$vilasam,   "received_qty"=>$received_qty,  "received_nos"=>$received_nos,  "received_value"=>$received_value,  "issued_qty"=>$issued_qty,"issued_nos"=>$issued_nos,"issued_value"=>$issued_value);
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
                $this->Cell($this->field_width[$col],5,isset($tmp_value['farmer_name'][$i]) ? $tmp_value['farmer_name'][$i] : '', 0, 0, $this->field_position[$col]); 

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['item_name'][$i]) ? $tmp_value['item_name'][$i] : '', 0, 0, $this->field_position[$col]); 

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['vilasam'][$i]) ? $tmp_value['vilasam'][$i] : '', 0, 0, $this->field_position[$col]); 

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['received_qty'][$i]) ? $tmp_value['received_qty'][$i] : '', 0, 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['received_nos'][$i]) ? $tmp_value['received_nos'][$i] : '', 0, 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['received_value'][$i]) ? $tmp_value['received_value'][$i] : '', 0, 0, $this->field_position[$col]);                      

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['issued_qty'][$i]) ? $tmp_value['issued_qty'][$i] : '', 0, 0, $this->field_position[$col]);  


                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['issued_nos'][$i]) ? $tmp_value['issued_nos'][$i] : '', 0, 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['issued_value'][$i]) ? $tmp_value['issued_value'][$i] : '', 0, 0, $this->field_position[$col]);   
                                     

                $this->Ln(5);
            }
        }   
        $this->Line(203, $this->y, 10, $this->y);
        //$this->SetY($tmpYpos+2);

        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(90,5, "Total", 0, 0, 'L' ); 

        $col++;
        $this->Cell(17,5, number_format($rsTotal['received_qty'], 2, ".", ""), 0, 0, 'R' );     

       $col++;
        $this->Cell(17,5, number_format($rsTotal['received_nos'], 0, ".", ""), 0, 0, 'R' );     

        $col++;
        $this->Cell(20,5, number_format($rsTotal['received_value'], 2, ".", ""), 0, 0, 'R' );     

        $col++;
        $this->Cell(15,5, number_format($rsTotal['issued_qty'], 2, ".", ""), 0, 0, 'R' );     


        $col++;
        $this->Cell(15,5, number_format($rsTotal['issued_nos'], 0, ".", ""), 0, 0, 'R' );     

        $col++;
        $this->Cell(20,5, number_format($rsTotal['issued_value'], 2, ".", ""), 0, 0, 'R' );     


        $this->Ln(5);
        $this->Line(203, $this->y, 10, $this->y);  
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