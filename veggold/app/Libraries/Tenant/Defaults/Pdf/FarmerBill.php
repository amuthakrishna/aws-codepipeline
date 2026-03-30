<?php namespace App\Libraries\Tenant\Defaults\Pdf;

use App;

use App\Libraries\KmmUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class FarmerBill extends PDFview
{
    function header()
    {
        $rsGeneralSettings = $this->rsGeneralSettings;
        
        if($rsGeneralSettings['with_space'] == 0)
        {
        
            $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\CommonHeaderFooterCustom";
            $cls = App::make($class_name);  
            $cls->header($this);

        }
        else
        {
            for($i=0;$i<$rsGeneralSettings['farmer_bill_print_header'];$i++)
            {
                $this->ln(6);
            }  
        }        

    }

    private function print_field_header() //Width array
    {
    $rsGeneralSettings = $this->rsGeneralSettings;
        
    $custom_font = $rsGeneralSettings['font_name'];

    $custom_font_size = $rsGeneralSettings['font_size'];

    $fontName= "$custom_font";
    //$this->SetX(10);
    //$this->SetLeftMargin(2);
    $this->SetFont($fontName,'',$custom_font_size); 

    $this->field_title = array('', '', '', '', '', '', '');
    $this->field_position = array('L', 'L', 'L', 'R', 'R', 'R', 'R'); //field position    
    $this->field_width = array(1, 17, 28, 15, 12, 24, 25);

        $y_pos = $this->y;
        $this->SetDrawColor(0,0,0);
        $this->SetLineWidth(0.2);
        //$this->Line(140,$y_pos,2,$y_pos);
        $this->ln(1);
        foreach($this->field_title as $key=>$value)
        {
            $this->Cell($this->field_width[$key], 5, $value, 0, 0, $this->field_position[$key]);
        }
        $this->ln();

        $y_pos = $this->y;
        $this->SetDrawColor(0,0,0);
        $this->SetLineWidth(0.2);
        //$this->Line(140,$y_pos,2,$y_pos);
        $this->ln(1);        
         
    }

    public function body_content()
    {   
        $rs = $this->rs;
        $rsDet = $this->rsDetail;
        $rsGeneralSettings = $this->rsGeneralSettings;

        $custom_font = $rsGeneralSettings['font_name'];

        $custom_font_size = $rsGeneralSettings['font_size'];

        $fontName = "$custom_font";

        $tmpYpos = $this->y;
        
        //Left Side Part
        $this->SetY($tmpYpos);

        $this->SetFont($fontName,'',$custom_font_size);
        //$this->Cell(0,0,utf8_decode("Name"), 0, 0);
        $this->SetX(8);    
        $farmer_name = isset($rs->farmer_name) ? $rs->farmer_name : '';
        $this->Cell(0,0,utf8_decode($farmer_name), 0, 0);
        $this->ln(8);
        
        $this->SetFont($fontName,'',$custom_font_size);
        //$this->Cell(0,0,utf8_decode("Place"), 0, 0);
        $this->SetX(8);    
        $place = isset($rs->place) ? $rs->place : '';
        $this->Cell(0,0,utf8_decode($place), 0, 0);
        $this->ln(5);


        $tmp1Ypos = $this->y;

        //Right Side Part
        $this->SetY($tmpYpos);

        /*$this->SetX(85);
        $this->SetFont($fontName,'',10);
        
        $this->Cell(20,0,'Bill No','',0,'R',0);
        $this->ln(3);*/
        $this->SetX(94);
        $this->SetFont($fontName,'',$custom_font_size);
        $this->Cell(0,0,utf8_decode($rs->transaction_id), 0, 0);
        $this->ln(5);

        /*$this->SetX(85);
        $this->SetFont($fontName,'',10);
        $this->Cell(20,0,utf8_decode("Date"),'',0,'R',0);*/
        $this->SetX(94);
        $this->Cell(0,0,utf8_decode(date('d-m-Y', strtotime($rs->farmer_date))), 0, 0);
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

            $col++;
            $rec_value = $value['rate'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $rate = explode("\n", $rec_value);

            if($rsGeneralSettings['print_regional_name'] == 1)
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
            $rec_value = $value['act_qty'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $act_qty = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['no'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $no = explode("\n", $rec_value);

            $col++;
            $value['test'] = "";
            $rec_value = $value['test'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $test = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['total'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $total = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['farmer_weight'];
            if($rsGeneralSettings['print_weight_farmer_bill'] == 1)
            {
                $nb=$this->WordWrap($rec_value, 28, $this);
            }
            $farmer_weight = explode("\n", $rec_value);

            if($rsGeneralSettings['print_regional_name'] == 1)
            {
                $data[] = array("sno"=>$sno, "rate"=>$rate, "regional_name"=>$regional_name, "act_qty"=>$act_qty, "no"=>$no, "test"=>$test, "total"=>$total, "farmer_weight"=>$farmer_weight);                
            }
            else
            {
                $data[] = array("sno"=>$sno, "rate"=>$rate, "item_name"=>$item_name, "act_qty"=>$act_qty, "no"=>$no, "test"=>$test, "total"=>$total, "farmer_weight"=>$farmer_weight);                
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
                                "rate"=>isset($tmp_value['rate'][$i]) ? $tmp_value['rate'][$i] : '', 
                                "item_name"=>isset($tmp_value['item_name'][$i]) ? $tmp_value['item_name'][$i] : '', 
                                "regional_name"=>isset($tmp_value['regional_name'][$i]) ? $tmp_value['regional_name'][$i] : '',
                                "farmer_weight"=>isset($tmp_value['farmer_weight'][$i]) ? $tmp_value['farmer_weight'][$i] : '',
                                "act_qty"=>isset($tmp_value['act_qty'][$i]) ? $tmp_value['act_qty'][$i] : '', 
                                "no"=>isset($tmp_value['no'][$i]) ? $tmp_value['no'][$i] : '',
                                "test"=>isset($tmp_value['test'][$i]) ? $tmp_value['test'][$i] : '', 
                                "total"=>isset($tmp_value['total'][$i]) ? $tmp_value['total'][$i] : '' );  


                if(!array_key_exists("act_qty", $total_array)) $total_array['act_qty'] = 0;
                $total_array['act_qty'] += isset($tmp_value['act_qty'][$i]) ? $tmp_value['act_qty'][$i] : 0;  

                if(!array_key_exists("no", $total_array)) $total_array['no'] = 0;
                $total_array['no'] += isset($tmp_value['no'][$i]) ? $tmp_value['no'][$i] : 0;         
       

                if(!array_key_exists("total", $total_array)) $total_array['total'] = 0;
                $total_array['total'] += isset($tmp_value['total'][$i]) ? $tmp_value['total'][$i] : 0;

            }
        }   
        //dd($rsList);
        $totalRecords = count($rsList);
        $extraPrint = 0;
        foreach ($rsList as $value)
        {      
            
            $col = 0;

            //$this->Cell($this->field_width[$col],5,$value['sno'], 0, 0, $this->field_position[$col] );   

            $col++;
            $this->Cell($this->field_width[$col],5,$value['rate'], 0, 0, $this->field_position[$col]);  
            $col++;
            if($rsGeneralSettings['print_regional_name'] == 1)
            { 
                $this->AddFont('Lohit-Tamil','','Lohit-Tamil.php');

                $fontName = 'Lohit-Tamil';
               
                $this->SetFont($fontName,'',$custom_font_size);
/*
                $test = utf8_encode($value['regional_name']);

                $test1 = utf8_decode($test);*/

                $this->Cell($this->field_width[$col],5,$value['regional_name'], 0, 0, $this->field_position[$col]);   

                $fontName = "$custom_font";

                $this->SetFont($fontName,'',$custom_font_size);

                /*dd($value['regional_name']);*/
            }
            else   
            {
                $this->Cell($this->field_width[$col],5,$value['item_name'], 0, 0, $this->field_position[$col]);   
            }

            $col++;
            $this->Cell($this->field_width[$col],5,$value['act_qty'], 0, 0, $this->field_position[$col]);  

            $col++;
            $this->Cell($this->field_width[$col],5,$value['no'], 0, 0, $this->field_position[$col]);                                          

            $col++;
            $this->Cell($this->field_width[$col],5,$value['test'], 0, 0, $this->field_position[$col]);                      

            $col++;
            $this->Cell($this->field_width[$col],5,$value['total'], 0, 0, $this->field_position[$col]); 

            if($rsGeneralSettings['print_weight_farmer_bill'] == 1)
            {
                if($value['rate']!='') { 
                    //dd($value['rate']); 
                    $this->Ln(4); 
                }   
                $col++;
                $this->SetX(20);
                $this->Cell(67,5,$value['farmer_weight'], 0, 0, 'L'); 
                if($value['rate']!='') { 
                    //dd($value['rate']); 
                    $this->Ln(4); 
                }   
            }
                if($value['rate']=='') { 
                    //dd($value['rate']); 
                    $this->Ln(4); 
                }     

            $totalRecords--;
            if($this->y > 110)
            {
              if($totalRecords > 3 && $extraPrint < 3)
              {
                $extraPrint++;
              } else {
                if($totalRecords > 0)
                {
                    //$this->Line(140, $this->y, 2, $this->y);
                    $this->Ln(2);
                    $this->Cell(92,5, "Continued...", 0, 0, 'R' ); 

                    $extraPrint = 0;

                    //$this->AddPage('P', array(145, 210));
                    $this->AddPage('P', array(152, 152));
                    $this->SetMargins(2,0,10);//$this->SetMargins(5,0,5);

                    $rsGeneralSettings = $this->rsGeneralSettings;

                    if($rsGeneralSettings['with_space'] == 1)
                    {                    
                       $this->ln(7);
                    }
                    
                    $this->print_field_header();
                }
              }
            }
        }

            if($rsGeneralSettings['print_weight_farmer_bill'] == 0)
            {
                $this->ln(5);
            }

            //$this->ln(20);
            $this->SetFont($fontName,'', $custom_font_size); 
            $this->Cell(73, 5, "Commission", 0, 0, 'R' ); 
            $this->Cell(24,5, number_format($rs->commission_amount, 2, ".", ""), 0, 0, 'R' ); 
            $this->ln(5);

            $this->SetFont($fontName,'', $custom_font_size); 
            $this->Cell(73, 5, "Cess", 0, 0, 'R' ); 
            $this->Cell(24,5, number_format($rs->cess_value, 2, ".", ""), 0, 0, 'R' ); 
            $this->ln(5);
        
         
            $this->SetFont($fontName,'', $custom_font_size); 
            $this->Cell(73, 5, "Cooly", 0, 0, 'R' ); 
            $this->Cell(24,5, number_format($rs->colly_value, 2, ".", ""), 0, 0, 'R' ); 
            $this->ln(5);

            $this->SetFont($fontName,'', $custom_font_size); 
            $this->Cell(73, 5, "Advance", 0, 0, 'R' ); 
            $this->Cell(24,5, number_format($rs->advance_amount, 2, ".", ""), 0, 0, 'R' ); 
            $this->ln(5);

            $this->SetFont($fontName,'', $custom_font_size); 
            $this->Cell(73, 5, "Freight", 0, 0, 'R' ); 
            $this->Cell(24,5, number_format($rs->freight_value, 2, ".", ""), 0, 0, 'R' ); 
            $this->ln(5);

       

        $this->SetY(120);//(86)//$tmpYpos+2);
        //$this->Line(140, $this->y+1, 2, $this->y+1);
        $this->Ln(1);
        $this->SetFont($fontName,'', $custom_font_size); //8
        $col = 0;
        $this->Cell(45, 5, "", 0, 0, 'R' ); 

        $col++;
        $this->Cell(15,5, number_format($total_array['act_qty'], 2, ".", ""), 0, 0, 'R' );  

        $col++;
        $this->Cell(12,5, number_format($total_array['no']), 0, 0, 'R' ); 

        $sum_of_debit = $rs->commission_amount + $rs->cess_value + $rs->colly_value + $rs->advance_amount + $rs->freight_value; 
 
        $col++;
        $this->Cell(25,5, number_format($sum_of_debit, 2, ".", ""), 0, 0, 'R' ); 

        $col++;
        $this->Cell(24,5, number_format($total_array['total'], 2, ".", ""), 0, 0, 'R' );   

        if($rs->cash_credit_type_id == 2)
        {
            $this->Ln(3); 
            $this->SetFont($fontName,'', $custom_font_size);
            $col = 0;
            $this->Cell(97, 5, "Previous Balance", 0, 0, 'R' ); 
            $this->Cell(24,5,$this->doCustomCrDrNumber($rs->previous_balance), 0, 0, 'R' );  
            $this->Ln(5);

            //$this->Line(140, $this->y, 2, $this->y);        
            $this->Ln(3);

        
            $this->SetFont($fontName,'', $custom_font_size); 
            $this->Cell(97, 5, "Closing Balance", 0, 0, 'R' ); 
            
            $this->SetFont($fontName,'B', $custom_font_size); 
            $this->Cell(24,5,$this->doCustomCrDrNumber($rs->closing_balance), 0, 0, 'R' ); 
            $this->ln(3);
        }  
        else
        {
            $this->Ln(3);
            //$this->Line(140, $this->y, 2, $this->y);        
            $this->Ln(2);
        }        

        $this->SetFont($fontName,'', $custom_font_size); 
        $this->Cell(97, 5, "Balance", 0, 0, 'R' ); 

        $this->Cell(24,5, number_format($rs->bal_amount, 2, ".", ""), 0, 0, 'R' ); 
        $this->ln(4);
    
                   

        $this->SetFont($fontName,'', $custom_font_size); 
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
            //$this->Cell(0,10,"Page " . $this->PageNo() . "/{nb}", 0, 0,'R');
        }
     }      
}