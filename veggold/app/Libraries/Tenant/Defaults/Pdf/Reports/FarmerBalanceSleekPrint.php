<?php namespace App\Libraries\Tenant\Defaults\Pdf\Reports;

use App;

use App\Libraries\KmmUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class FarmerBalanceSleekPrint extends PDFview
{
	function header()
	{
        $rsGeneralSettings = $this->rsGeneralSettings;

        $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\ReportCommonHeaderFooter";
        $cls = App::make($class_name);  
        $cls->header($this);

        $filter = $this->filter;

        $fontName = "ARIAL";

		$this->SetFont($fontName,'B',12);						
		$this->Cell(0,0,utf8_decode("Supplier/Farmer Balance List"), 0, 0, 'L');
		$this->ln(5);

        $this->SetFont($fontName,'',9);

        $search_data = "";

        if(!empty($filter['date_from']) && !empty($filter['date_to']))
        {
            
            $search_data .= 'Date : ' .(date('d-m-Y', strtotime($filter['date_from']))). " to ".(date('d-m-Y', strtotime($filter['date_to'])));
           
        }

        if(!empty($filter['group']))
        {
            if($search_data != "")
                 $search_data =  $search_data.'/';
                
                 $search_data .= 'Group : ' .$filter['group']['name'];
           
        }

        if(!empty($search_data))
        {
            $this->Cell(0,0, $search_data.'.', 0, 0, 'L' );
        }

        $this->ln(5);
        $this->SetFont($fontName,'',9);

        //$this->field_title = array('S.no','Farmer', 'Closing','Signature');
        $this->field_position = array('L', 'L', 'R','C', 'C'); //field position       
        $this->field_width = array(15, 60, 30, 30, 40);
         
		$this->print_field_header();
	}

	private function print_field_header() //Width array
	{
        $rsGeneralSettings = $this->rsGeneralSettings;

		   $y_pos = $this->y;
		   $this->SetDrawColor(0,0,0);
		   $this->SetLineWidth(0.2);
        // $this->Line(150,$y_pos,10,$y_pos);
		// $this->ln(1);
        // foreach($this->field_title as $key=>$value)
        // {
        //     $this->Cell($this->field_width[$key], 8, $value, 0, 0, $this->field_position[$key]);
        // }
        // $this->ln(8);

		// $y_pos = $this->y;
		// $this->SetDrawColor(0,0,0);
		// $this->SetLineWidth(0.2);
		// //$this->Line(200,$y_pos,10,$y_pos);
        // //$this->Line(150,$y_pos,10,$y_pos);
		// //$this->ln(1);   
        
        $col =0;
        $this->Cell($this->field_width[$col],8,'S.No', 'LTB', 0, $this->field_position[$col] ); 

        $col++;
        $this->Cell($this->field_width[$col],8,'Farmer', 'LTB', 0, $this->field_position[$col] );

        $col++;
        $this->Cell($this->field_width[$col],8,'Closing', 'LTB', 0, $this->field_position[$col] );


        $col++;
        $this->Cell($this->field_width[$col],8,'Payment', 'LTB', 0, $this->field_position[$col] );

        $col++;
        $this->Cell($this->field_width[$col],8,'Signature', 'LRTB', 0, $this->field_position[$col] );
        
        $this->ln(8);

         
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

        $opening = array();
        $closing = array();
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
            $closing[] =  $value['cash_closing'];
            $rec_value = $this->doCustomCrDrNumber($value['cash_closing']);
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $cash_closing = explode("\n", $rec_value);

            $col++;
            $payment = [];

            $col++;
            $signature = [];
            

            $data[] = array("sno"=>$sno, "name"=>$name, "cash_closing"=>$cash_closing, "payment"=>$payment,"signature"=>$signature);
            $index++;


        }
        
        $total_closing = (array_sum($closing));

        $total_closing_value = isset($total_closing) ? $total_closing : 0;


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
                $this->Cell($this->field_width[$col],6,isset($tmp_value['sno'][$i]) ? $tmp_value['sno'][$i] : '', 'LTB', 0, $this->field_position[$col] );      

                $col++;
                $this->Cell($this->field_width[$col],6,isset($tmp_value['name'][$i]) ? $tmp_value['name'][$i] : '', 'LTB', 0, $this->field_position[$col]);
 

                $col++;
                $this->Cell($this->field_width[$col],6,isset($tmp_value['cash_closing'][$i]) ? $tmp_value['cash_closing'][$i] : '', 'LTB', 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],6,isset($tmp_value['payment'][$i]) ? $tmp_value['payment'][$i] : '', 'LTB', 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],6,isset($tmp_value['signature'][$i]) ? $tmp_value['signature'][$i] : '', 'LRTB', 0, $this->field_position[$col]);

                
   
                $this->Ln(6);
            }
        }   

 
        //$this->Line(150, $this->y, 10, $this->y);

        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(75,6, "Total", 'LTB', 0, 'L' );

        $col++;
        $this->Cell(30,6,$this->doCustomCrDrNumber($total_closing_value), 'LTB', 0, 'R' );      
  
        $col++;
        $this->Cell(30,6,"", 'LTB', 0, 'R' );  

        $col++;
        $this->Cell(40,6,"", 'LRTB', 0, 'R' );  
  

        //$this->Ln(5);
        //$this->Line(150, $this->y, 10, $this->y);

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