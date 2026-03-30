<?php namespace App\Libraries\Tenant\Defaults\Pdf\Reports;

use App;

use App\Libraries\KmmUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class FarmerBalance extends PDFview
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
		$this->ln(4);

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

        if($rsGeneralSettings['sleek_farmer_balance_list'] == 1)
        {
            $this->SetFont($fontName,'',9);

            $this->field_title = array('S.no','Farmer', 'Closing');
            $this->field_position = array('L', 'L', 'R'); //field position       
            $this->field_width = array(20, 50, 30);
        }
        else{

            $this->SetFont($fontName,'',9);

            $this->field_title = array('S.no','Farmer', 'Opening', 'Credit', 'Debit', 'Closing');
            $this->field_position = array('L', 'L', 'R', 'R', 'R', 'R'); //field position       
            $this->field_width = array(20, 50, 30, 30, 30, 30);

        }    		

		$this->print_field_header();
	}

	private function print_field_header() //Width array
	{
        $rsGeneralSettings = $this->rsGeneralSettings;

		$y_pos = $this->y;
		$this->SetDrawColor(0,0,0);
		$this->SetLineWidth(0.2);
        if($rsGeneralSettings['sleek_farmer_balance_list'] == 0)
        {
		  $this->Line(200,$y_pos,10,$y_pos);
        }
        else
        {
            $this->Line(110,$y_pos,10,$y_pos);
        }
		$this->ln(1);
        foreach($this->field_title as $key=>$value)
        {
            $this->Cell($this->field_width[$key], 8, $value, 0, 0, $this->field_position[$key]);
        }
        $this->ln(8);

		$y_pos = $this->y;
		$this->SetDrawColor(0,0,0);
		$this->SetLineWidth(0.2);
		//$this->Line(200,$y_pos,10,$y_pos);
        if($rsGeneralSettings['sleek_farmer_balance_list'] == 0)
        {
          $this->Line(200,$y_pos,10,$y_pos);
        }
        else
        {
            $this->Line(110,$y_pos,10,$y_pos);
        }
		$this->ln(1);        
         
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

            if($rsGeneralSettings['sleek_farmer_balance_list'] == 0)
            {
           
                $col++;
                $opening[] =  $value['cash_opening'];
                $rec_value = $this->doCustomCrDrNumber($value['cash_opening']);
                $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
                $cash_opening = explode("\n", $rec_value);

                $col++;
                $rec_value = $value['cash_credit'];
                $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
                $cash_credit = explode("\n", $rec_value);


                $col++;
                $rec_value = $value['cash_debit'];
                $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
                $cash_debit = explode("\n", $rec_value);
            }
            
            $col++;
            $closing[] =  $value['cash_closing'];
            $rec_value = $this->doCustomCrDrNumber($value['cash_closing']);
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $cash_closing = explode("\n", $rec_value);
            


            if($rsGeneralSettings['sleek_farmer_balance_list'] == 1)
            {
                $data[] = array("sno"=>$sno, "name"=>$name, "cash_closing"=>$cash_closing);
                $index++;
            }
            else
            {
                $data[] = array("sno"=>$sno, "name"=>$name, "cash_opening"=>$cash_opening, "cash_credit"=>$cash_credit, "cash_debit"=>$cash_debit, "cash_closing"=>$cash_closing);
                $index++;
            }
        }
        


        $total_opening = (array_sum($opening));

        $total_opening_value = isset($total_opening) ? $total_opening : 0;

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
                $this->Cell($this->field_width[$col],5,isset($tmp_value['sno'][$i]) ? $tmp_value['sno'][$i] : '', 0, 0, $this->field_position[$col] );      

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['name'][$i]) ? $tmp_value['name'][$i] : '', 0, 0, $this->field_position[$col]);

                if($rsGeneralSettings['sleek_farmer_balance_list'] == 0)
                {

                    $col++;
                    $this->Cell($this->field_width[$col],5,isset($tmp_value['cash_opening'][$i]) ? $tmp_value['cash_opening'][$i] : '', 0, 0, $this->field_position[$col]);  

                    $col++;
                    $this->Cell($this->field_width[$col],5,isset($tmp_value['cash_credit'][$i]) ? $tmp_value['cash_credit'][$i] : '', 0, 0, $this->field_position[$col]); 

                    $col++;
                    $this->Cell($this->field_width[$col],5,isset($tmp_value['cash_debit'][$i]) ? $tmp_value['cash_debit'][$i] : '', 0, 0, $this->field_position[$col]);
                }

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['cash_closing'][$i]) ? $tmp_value['cash_closing'][$i] : '', 0, 0, $this->field_position[$col]);

                
   
                $this->Ln(5);

                /*if(!array_key_exists("cash_opening", $total_array)) $total_array['cash_opening'] = 0;
                $total_array['cash_opening'] += isset($tmp_value['cash_opening'][$i]) ? $tmp_value['cash_opening'][$i] : 0;*/

                if(!array_key_exists("cash_credit", $total_array)) $total_array['cash_credit'] = 0;
                $total_array['cash_credit'] += isset($tmp_value['cash_credit'][$i]) ? $tmp_value['cash_credit'][$i] : 0;

                if(!array_key_exists("cash_debit", $total_array)) $total_array['cash_debit'] = 0;
                $total_array['cash_debit'] += isset($tmp_value['cash_debit'][$i]) ? $tmp_value['cash_debit'][$i] : 0;

                /*if(!array_key_exists("cash_closing", $total_array)) $total_array['cash_closing'] = 0;
                $total_array['cash_closing'] += isset($tmp_value['cash_closing'][$i]) ? $tmp_value['cash_closing'][$i] : 0;*/
            }
        }   

        if($rsGeneralSettings['sleek_farmer_balance_list'] == 0)
        {
            $this->Line(200, $this->y, 10, $this->y);
        }
        else
        {
            $this->Line(110, $this->y, 10, $this->y);
        }
        /*$this->Line(200, $this->y, 10, $this->y);*/
        //$this->SetY($tmpYpos+2);

        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(70,5, "Total", 0, 0, 'L' );

        if($rsGeneralSettings['sleek_farmer_balance_list'] == 0)
        {

            $col++;
            $this->Cell(30,5,$this->doCustomCrDrNumber($total_opening_value), 0, 0, 'R' );   

            $col++;
            $this->Cell(30,5, number_format($total_array['cash_credit'], 2, ".", ""), 0, 0, 'R' );   

            $col++;
            $this->Cell(30,5, number_format($total_array['cash_debit'], 2, ".", ""), 0, 0, 'R' );   
        }

        $col++;
        $this->Cell(30,5,$this->doCustomCrDrNumber($total_closing_value), 0, 0, 'R' );      
  

        $this->Ln(5);
        //$this->Line(200, $this->y, 10, $this->y); 
        if($rsGeneralSettings['sleek_farmer_balance_list'] == 0)
        {
            $this->Line(200, $this->y, 10, $this->y);
        }
        else
        {
            $this->Line(110, $this->y, 10, $this->y);
        }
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