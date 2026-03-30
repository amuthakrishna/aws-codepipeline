<?php namespace App\Libraries\Tenant\Practice_5\Pdf;

use App;

use App\Libraries\KmmUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class Transfer extends PDFview
{
	function header()
	{
        $rsGeneralSettings = $this->rsGeneralSettings;
        
        if($rsGeneralSettings['with_space'] == 0)
        {
		
            $class_name = "App\\Libraries\\Tenant\\Practice_5\\Pdf\\CommonHeaderFooterCustom";
    		$cls = App::make($class_name);  
    		$cls->header($this);

        }
        else
        {
            for($i=0;$i<$rsGeneralSettings['farmer_bill_print_header'];$i++)
            {
                $this->ln(5);
            }  
        }        

	}

	private function print_field_header() //Width array
	{
    $rsPrintOption = $this->printOption;
    $fontName='times';
    //$this->SetX(10);
    //$this->SetLeftMargin(2);
    $this->SetFont($fontName,'',10);
    if($rsPrintOption == "from")
    {
        $this->Cell(0,0,utf8_decode("Transfer From"), 0, 0);
    }
    else
    {
        $this->Cell(0,0,utf8_decode("Transfer To"), 0, 0);
    }
    $this->ln(2);

    $this->SetFont($fontName,'',10); 

    $y_pos = $this->y;
    $this->Line(10,$y_pos,10,181);
    $this->Line(23,$y_pos,23,181);
    $this->Line(40,$y_pos,40,181);
    $this->Line(75,$y_pos,75,181);
    $this->Line(90,$y_pos,90,181);
    $this->Line(102,$y_pos,102,181);
    $this->Line(121,$y_pos,121,181);
    $this->Line(140,$y_pos,140,181);

    $this->Line(140,181,10,181);

    $this->field_title = array('S.No', 'Rate', 'Particular', 'Qty', 'Nos', 'Debit', 'Credit');
    $this->field_position = array('L', 'L', 'L', 'R', 'R', 'R', 'R'); //field position    
    $this->field_width = array(13, 17, 35, 15, 12, 19, 19);

		$y_pos = $this->y;
		$this->SetDrawColor(0,0,0);
		$this->SetLineWidth(0.2);
		$this->Line(140,$y_pos,10,$y_pos);
		$this->ln(1);
        foreach($this->field_title as $key=>$value)
        {
            $this->Cell($this->field_width[$key], 5, $value, 0, 0, $this->field_position[$key]);
        }
        $this->ln();

		$y_pos = $this->y;
		$this->SetDrawColor(0,0,0);
		$this->SetLineWidth(0.2);
		$this->Line(140,$y_pos,10,$y_pos);
		$this->ln(1);        
         
	}

	public function body_content()
	{	
		$rs = $this->rs;
		$rsDet = $this->rsDetail;
        $rsGeneralSettings = $this->rsGeneralSettings;

        $rsPrintOption = $this->printOption;

        $fontName = "times";

		$tmpYpos = $this->y;
		
		//Left Side Part
		$this->SetY($tmpYpos);

		$this->SetFont($fontName,'',10);
		$this->Cell(0,0,utf8_decode("Name"), 0, 0);
        $this->SetX(20); 
        if($rsPrintOption == "from")
        {
            if($rsGeneralSettings['transfer_bill_tamil'] == 1)
            {
                $this->AddFont('TSCu_SaiIndira','','TSCu_SaiIndira.php');
                $fontName = 'TSCu_SaiIndira';               
                $this->SetFont($fontName,'',10);
                $from_regional_name = isset($rs->from_regional_name) ? $rs->from_regional_name : '';
                $this->Cell(0,0,utf8_decode(": ".$from_regional_name), 0, 0);
                $fontName = "times";
                $this->SetFont($fontName,'',10);
            }
            else
            {
                $from_name = isset($rs->from_name) ? $rs->from_name : '';
                $this->Cell(0,0,utf8_decode(": ".$from_name), 0, 0);
            }
        }   
        else
        {
            if($rsGeneralSettings['transfer_bill_tamil'] == 1)
            {
                $this->AddFont('TSCu_SaiIndira','','TSCu_SaiIndira.php');
                $fontName = 'TSCu_SaiIndira';               
                $this->SetFont($fontName,'',10);
                $to_regional_name = isset($rs->to_regional_name) ? $rs->to_regional_name : '';
                $this->Cell(0,0,utf8_decode(": ".$to_regional_name), 0, 0);
                $fontName = "times";
                $this->SetFont($fontName,'',10);
            }
            else
            {
                $to_name = isset($rs->to_name) ? $rs->to_name : '';
                $this->Cell(0,0,utf8_decode(": ".$to_name), 0, 0);
            }
        }           
        $this->ln(5);
		
		$tmp1Ypos = $this->y;

		//Right Side Part
		$this->SetY($tmpYpos);

		$this->SetX(100);
		$this->SetFont($fontName,'',10);
		
		$this->Cell(20,0,'Bill No','',0,'R',0);
		$this->SetX(120);
		$this->SetFont($fontName,'',10);
		$this->Cell(0,0,utf8_decode(": " . $rs->id), 0, 0);
		$this->ln(5);

		$this->SetX(97);
		$this->SetFont($fontName,'',10);
		$this->Cell(20,0,utf8_decode("Date"),'',0,'R',0);
		$this->SetX(120);
		$this->Cell(0,0,utf8_decode(": " . date('d-m-Y', strtotime($rs->transfer_date))), 0, 0);
		$this->ln(5);


		$tmp2Ypos = $this->y;

		$tmpYpos = $tmp2Ypos;
		if($tmp1Ypos > $tmp2Ypos)
		{
			$tmpYpos = $tmp1Ypos;
		}
		$this->SetY($tmpYpos);

	
		$this->print_field_header();
        //$this->Ln();

        $total_array = array();
		$data = array();
		$index = 1;
        foreach ($rsDet as $key=>$value) 
        {

            $col = 0;
            $rec_value = $index;
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $sno = explode("\n", $rec_value);

            if($rsPrintOption == "from")
            {
                $col++;
                $rec_value = $value['from_rate_value'];
                $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
                $from_rate_value = explode("\n", $rec_value);
            }
            else
            {
                $col++;
                $rec_value = $value['rate_value'];
                $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
                $rate_value = explode("\n", $rec_value);
            }

            if($rsGeneralSettings['transfer_bill_tamil'] == 1)
            {
                $col++;
                $rec_value = $value['regional_name'];
                $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
                $regional_name = explode("\n", $rec_value);
            }
            else
            {
                $col++;
                $rec_value = $value['item_name'];
                $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
                $item_name = explode("\n", $rec_value);
            }

            $col++;
            $rec_value = $value['qty'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $qty = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['no'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $no = explode("\n", $rec_value);

            if($rsPrintOption == "from")
            {
                $col++;
                $rec_value = $value['from_amount'];
                $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
                $from_amount = explode("\n", $rec_value);
            }
            else
            {
                $col++;
                $rec_value = $value['amount'];
                $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
                $amount = explode("\n", $rec_value);
            }

            if($rsGeneralSettings['transfer_bill_tamil'] == 1 && $rsPrintOption == "from")
            {
                $data[] = array("sno"=>$sno, "from_rate_value"=>$from_rate_value, "regional_name"=>$regional_name, "no"=>$no, "qty"=>$qty, "from_amount"=>$from_amount);                
            }
            else if($rsGeneralSettings['transfer_bill_tamil'] == 0 && $rsPrintOption == "from")
            {
                $data[] = array("sno"=>$sno, "from_rate_value"=>$from_rate_value, "item_name"=>$item_name, "no"=>$no,"qty"=>$qty, "from_amount"=>$from_amount);                
            }
            else if($rsGeneralSettings['transfer_bill_tamil'] == 1 && $rsPrintOption == "to")
            {
                $data[] = array("sno"=>$sno, "rate_value"=>$rate_value, "regional_name"=>$regional_name, "no"=>$no,"qty"=>$qty, "amount"=>$amount);                
            }
            else if($rsGeneralSettings['transfer_bill_tamil'] == 0 && $rsPrintOption == "to")
            {
                $data[] = array("sno"=>$sno, "rate_value"=>$rate_value, "item_name"=>$item_name, "no"=>$no,"qty"=>$qty, "amount"=>$amount);                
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
              $rsList[] = array(
                                "sno"=>isset($tmp_value['sno'][$i]) ? $tmp_value['sno'][$i] : '', 
                                "from_rate_value"=>isset($tmp_value['from_rate_value'][$i]) ? $tmp_value['from_rate_value'][$i] : '',
                                "rate_value"=>isset($tmp_value['rate_value'][$i]) ? $tmp_value['rate_value'][$i] : '', 
                                "item_name"=>isset($tmp_value['item_name'][$i]) ? $tmp_value['item_name'][$i] : '', 
                                "regional_name"=>isset($tmp_value['regional_name'][$i]) ? $tmp_value['regional_name'][$i] : '',
                                "qty"=>isset($tmp_value['qty'][$i]) ? $tmp_value['qty'][$i] : '', 
                                "no"=>isset($tmp_value['no'][$i]) ? $tmp_value['no'][$i] : '',
                                "from_amount"=>isset($tmp_value['from_amount'][$i]) ? $tmp_value['from_amount'][$i] : '',
                                "amount"=>isset($tmp_value['amount'][$i]) ? $tmp_value['amount'][$i] : '' );  

                if(!array_key_exists("qty", $total_array)) $total_array['qty'] = 0;
                $total_array['qty'] += isset($tmp_value['qty'][$i]) ? $tmp_value['qty'][$i] : 0; 

                if(!array_key_exists("no", $total_array)) $total_array['no'] = 0;
                $total_array['no'] += isset($tmp_value['no'][$i]) ? $tmp_value['no'][$i] : 0;

                if(!array_key_exists("from_amount", $total_array)) $total_array['from_amount'] = 0;
                $total_array['from_amount'] += isset($tmp_value['from_amount'][$i]) ? $tmp_value['from_amount'][$i] : 0;

                if(!array_key_exists("amount", $total_array)) $total_array['amount'] = 0;
                $total_array['amount'] += isset($tmp_value['amount'][$i]) ? $tmp_value['amount'][$i] : 0;

            }
        }   

        $totalRecords = count($rsList);
        $extraPrint = 0;
        foreach ($rsList as $value)
        {        
            $col = 0;
            $this->Cell($this->field_width[$col],5,$value['sno'], 0, 0, $this->field_position[$col] );   

            if($rsPrintOption == "from")
            {
                $col++;
                $this->Cell($this->field_width[$col],5,$value['from_rate_value'], 0, 0, $this->field_position[$col]);  
            }
            else
            {
                $col++;
                $this->Cell($this->field_width[$col],5,$value['rate_value'], 0, 0, $this->field_position[$col]);
            }
            
            $col++;
            if($rsGeneralSettings['transfer_bill_tamil'] == 1)
            { 
                $this->AddFont('TSCu_SaiIndira','','TSCu_SaiIndira.php');
                $fontName = 'TSCu_SaiIndira';               
                $this->SetFont($fontName,'',8);
                $this->Cell($this->field_width[$col],5,utf8_decode($value['regional_name']), 0, 0, $this->field_position[$col]);
                $fontName = "times";
                $this->SetFont($fontName,'',10);
            }
            else   
            {
                $this->Cell($this->field_width[$col],5,$value['item_name'], 0, 0, $this->field_position[$col]);   
            }

            $col++;
            $this->Cell($this->field_width[$col],5,$value['qty'], 0, 0, $this->field_position[$col]);    

            $col++;
            $this->Cell($this->field_width[$col],5,$value['no'], 0, 0, $this->field_position[$col]);  

            if($rsPrintOption != "from")
            {                                      
                $col++;
                $this->Cell($this->field_width[$col],5,$value['amount'], 0, 0, $this->field_position[$col]); 
                $col++;
                $this->Cell($this->field_width[$col],5,$value['from_amount'], 0, 0, $this->field_position[$col]); 
            }
            else
            {
                $col++;
                $this->Cell($this->field_width[$col],5,$value['amount'], 0, 0, $this->field_position[$col]);
                $col++;
                $this->Cell($this->field_width[$col],5,$value['from_amount'], 0, 0, $this->field_position[$col]); 
            }

           
            $this->Ln(4);

            $totalRecords--;
            if($this->y > 190)
            {
              if($totalRecords > 5 && $extraPrint < 5)
              {
                $extraPrint++;
              } else {
                if($totalRecords > 0)
                {
                    $this->Line(140, $this->y, 2, $this->y);
                    $this->Ln(2);
                    $this->Cell(92,5, "Continued...", 0, 0, 'R' ); 

                    $extraPrint = 0;

                    //$this->AddPage('P', array(145, 210));
                    $this->AddPage('P', array(148, 210));
                    $this->SetMargins(10,0,10);//$this->SetMargins(5,0,5);

                    $this->print_field_header();
                }
              }
            }
        }

            if($rsPrintOption == 0)
            {
                $this->ln(5);
            }

                 

        $this->SetY(175);//(86)//$tmpYpos+2);
        $this->Line(140, $this->y+1, 10, $this->y+1);
        $this->Ln(1);
        $this->SetFont($fontName,'', 10); //8
        $col = 0;
        $this->Cell(65, 5, "Total", 0, 0, 'R' ); 

        $col++;
        $this->Cell(15,5, number_format($total_array['qty'], 2, ".", ""), 0, 0, 'R' );

        $col++;
        $this->Cell(12,5, number_format($total_array['no']), 0, 0, 'R' ); 

        if($rsPrintOption == "from")
        {
            $col++;
            $this->Cell(19,5, '', 0, 0, 'R' );       
            $col++;
            $this->Cell(19,5, number_format($total_array['from_amount'], 2, ".", ""), 0, 0, 'R' );       
        }
        else
        {
            $col++;
            $this->Cell(19,5, number_format($total_array['amount'], 2, ".", ""), 0, 0, 'R' );
            $col++;
            $this->Cell(19,5, '', 0, 0, 'R' );
        }

        $this->Ln(5);
        //$this->Line(140, $this->y, 10, $this->y);        
        

        $this->Ln(5); 
        $this->SetFont($fontName,'', 10);
        $col = 0;
        $this->Cell(91, 5, "Previous Balance", 0, 0, 'R' ); 
        if($rsPrintOption == "from")
        {
            $this->Cell(42,5,$this->doCustomCrDrNumber($rs->opening_balance_from), 0, 0, 'R' );  
        }
        else
        {
            $this->Cell(42,5,$this->doCustomCrDrNumber($rs->opening_balance_to), 0, 0, 'R' ); 
        }
        $this->Ln(5);

	    // $this->Line(140, $this->y, 10, $this->y);        
     //    $this->Ln(3);

    
        $this->SetFont($fontName,'', 10); 
        $this->Cell(91, 5, "Closing Balance", 0, 0, 'R' ); 
        
        $this->SetFont($fontName,'B', 15); 
        if($rsPrintOption == "from")
        {
            $this->Cell(42,5,$this->doCustomCrDrNumber($rs->closing_balance_from), 0, 0, 'R' ); 
        }
        else
        {
            $this->Cell(42,5,$this->doCustomCrDrNumber($rs->closing_balance_to), 0, 0, 'R' );    
        }
        $this->ln(4);
    
        	       

        $this->SetFont($fontName,'', 10); 
        $tmp2Ypos = $this->y;
        $default_xpos = 15;

        
        $tmp1Ypos = $this->y;

        $this->SetY($tmp2Ypos);
		 
		$tmp2Ypos = $this->y;
		if($tmp1Ypos > $tmp2Ypos)
		{
			$tmpYpos = $tmp1Ypos;
		}

		$this->SetY($tmpYpos+3);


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
      // $total_pages = "{nb}";
      // if($total_pages == $this->PageNo() )
      // {
      //  $this->SetY(140);
//
  //      $this->footer_data();
    //  }
        
        // Go to 1.5 cm from bottom
        $this->SetY(-15);
        // Select Arial italic 8
        $this->SetFont('Arial','I',8);
        // Print centered page number
        $dont_show_page_no = isset($this->dont_show_page_no) ? $this->dont_show_page_no : false;
        if(!$dont_show_page_no)
        {
            $this->Cell(0,10,"Page " . $this->PageNo() . "/{nb}", 0, 0,'L');
        }
     }    	
}