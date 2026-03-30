<?php namespace App\Libraries\Tenant\Practice_4\Pdf;

use App;

use App\Libraries\KmmUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class CustomerBillPlainPaperWithoutHeader extends PDFview
{
    function header()
    {
        $rsGeneralSettings = $this->rsGeneralSettings;
        
        if($rsGeneralSettings['print_header_in_customer_bill'] ==1)
        {
            $class_name = "App\\Libraries\\Tenant\\Practice_4\\Pdf\\CommonHeaderFooterCustom";
            $cls = App::make($class_name);  
            $cls->header($this);
        }        

    }

    private function print_field_header() //Width array
    {
        $rs = $this->rs;
        $rsGeneralSettings = $this->rsGeneralSettings;
        $fontName='times';
        $previous_balance = $this->previous_balance;
        //$this->SetX(10);
        //$this->SetLeftMargin(2);

        $fontName = "times";

        $this->SetFont($fontName,'B',12); 
        $this->Cell(0,0,'SALES','',0,'C',0);
        $this->ln(5);


        $tmpYpos = $this->y;
        
        //Left Side Part
        $this->SetY($tmpYpos);

        $this->SetFont($fontName,'',11);
        $this->Cell(0,0,utf8_decode("Name"), 0, 0);
        $this->SetX(20);    

        if($rsGeneralSettings['customer_bill_tamil'] == 1)
        { 
            $this->AddFont('TSCu_SaiIndira','','TSCu_SaiIndira.php');
            $fontName = 'TSCu_SaiIndira';               
            $this->SetFont($fontName,'',11);
            $customer_name = isset($rs->customer_regional_name) ? $rs->customer_regional_name : '';
            $this->Cell(0,0,utf8_decode(": ".$customer_name), 0, 0);
            $fontName = "times";
            $this->SetFont($fontName,'',11);
        }
        else
        {
            $customer_name = isset($rs->customer_name) ? $rs->customer_name : '';
            $this->Cell(0,0,utf8_decode(": ".$customer_name), 0, 0);
        }
        $this->ln(5);
        
        $this->SetFont($fontName,'',11);

        $this->Cell(0,0,utf8_decode("Place"), 0, 0);
        $this->SetX(20);    
        $place = isset($rs->place) ? $rs->place : '';
        $this->Cell(0,0,utf8_decode(": ".$place), 0, 0);
        $this->ln(5);
 

        $tmp1Ypos = $this->y;

        //Right Side Part
        $this->SetY($tmpYpos);

        $this->SetX(97);
        $this->SetFont($fontName,'',11);
        
        $this->Cell(20,0,'Bill No','',0,'R',0);
        $this->SetX(117);
        $this->SetFont($fontName,'',11);
        $this->Cell(0,0,utf8_decode(": " . $rs->transaction_id), 0, 0);
        $this->ln(5);

        $this->SetX(94);
        $this->SetFont($fontName,'',11);
        $this->Cell(20,0,utf8_decode("Date"),'',0,'R',0);
        $this->SetX(117);
        $this->SetFont($fontName,'B',11);
        $this->Cell(0,0,utf8_decode(": " . date('d-m-Y', strtotime($rs->customer_date))), 0, 0);
        $this->ln(5);

        if($previous_balance ==1)
        {

            // $this->SetX(94);
            // $this->SetFont($fontName,'',11);    
            // $this->Cell(20,0,'Previous Balance','',0,'R',0);
            // $this->SetX(117);
            // $this->Cell(0,0,utf8_decode(": "), 0, 0);
            // $this->SetFont($fontName,'',11);
            // $dt_cr = ltrim($this->doCustomCrDrNumber($rs->previous_balance),$rs->previous_balance." ");
            // $this->SetX(119);
            // if($dt_cr =='Dt')
            //   $this->Cell(0,0,utf8_decode($this->doCustomCrDrNumber($rs->previous_balance)), 0, 'R', 0);
            // else
            //   $this->Cell(0,0,utf8_decode(number_format(abs($rs->previous_balance),2,".","")), 0, 'R', 0);
            // $this->ln(5);
            $this->SetFont($fontName,'',11);
            $this->Cell(112, 0, "Previous Balance", 0, 0, 'R' ); 
            $this->Cell(4, 0, " : ", 0, 0, 'R' ); 
            $this->SetFont($fontName,'',11);
            $dt_cr = ltrim($this->doCustomCrDrNumber($rs->previous_balance),$rs->previous_balance." ");
            if($dt_cr =='Dt')
              $this->Cell(20,0,utf8_decode($this->doCustomCrDrNumber($rs->previous_balance)), 0, 'R', 0);
            else
              $this->Cell(20,0,utf8_decode(number_format(abs($rs->previous_balance),2,".","")), 0, 'R', 0);
            $this->ln(5); 
        }

        $tmp2Ypos = $this->y;

        $tmpYpos = $tmp2Ypos;
        if($tmp1Ypos > $tmp2Ypos)
        {
            $tmpYpos = $tmp1Ypos;
        }
        $this->SetY($tmpYpos);


        $this->SetFont($fontName,'',11); 

        $y_pos = $this->y;
        $this->Line(5,$y_pos,5,176);
        $this->Line(18,$y_pos,18,176);
        $this->Line(36,$y_pos,36,176);
        $this->Line(81,$y_pos,81,176);
        $this->Line(94,$y_pos,94,176);
        $this->Line(115,$y_pos,115,176);
        $this->Line(141,$y_pos,141,176);

        $this->Line(141,176,5,176);


    $this->field_title = array('S.No', 'Rate', 'Particular', 'Nos', 'Qty', 'Amount');
    $this->field_position = array('L', 'L', 'L', 'R', 'R', 'R'); //field position    
    $this->field_width = array(13, 18, 45, 13, 21, 26);

        $y_pos = $this->y;
        $this->SetDrawColor(0,0,0);
        $this->SetLineWidth(0.2);
        $this->Line(141,$y_pos,5,$y_pos);
        $this->ln(1);
        foreach($this->field_title as $key=>$value)
        {
            $this->Cell($this->field_width[$key], 5, $value, 0, 0, $this->field_position[$key]);
        }
        $this->ln();

        $y_pos = $this->y;
        $this->SetDrawColor(0,0,0);
        $this->SetLineWidth(0.2);
        $this->Line(141,$y_pos,5,$y_pos);
        $this->ln(1);        
         
    }

    public function body_content()
    {   
        $rs = $this->rs;
        $rsDet = $this->rsDetail;
        $rsExpenseDetail = $this->rsExpenseDetail;
        $rsGeneralSettings = $this->rsGeneralSettings;

        $rsPrintOption = $this->printOption;

        $include_bag_weight = $this->include_bag_weight;
        $print_expenses = $this->print_expenses;
        $previous_balance = $this->previous_balance;

        $fontName = "times";



        $tmp1Ypos = $this->y;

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

            if($value['standard_weight'] ==0)
            {
                $col++;
                $rec_value = $value['rate'];
                $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
                $rate = explode("\n", $rec_value);
            }
            else
            {
                $col++;
                $rate = $value['rate'] / $value['item_standard_weight'];
                $rec_value =number_format($rate,2,".", "");
                $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
                $rate = explode("\n", $rec_value);
            }

            $col++;
            $rec_value = $value['item_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $item_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['no'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $no = explode("\n", $rec_value);


            $col++;
            $rec_value = $value['qty'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $qty = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['total'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $total = explode("\n", $rec_value);

            $col++;
            $bag_weight="";
            foreach($value['sales_details'] as $item)
            {
                if($bag_weight !="")
                    $bag_weight = $bag_weight.','.number_format($item['weight'],0,".", "");
                else
                    $bag_weight = number_format($item['weight'],0,".", "");

            }
            $weight = $bag_weight;

 

            $data[] = array("sno"=>$sno, "rate"=>$rate, "item_name"=>$item_name, "no"=>$no,  "qty"=>$qty, "total"=>$total,  "bag_weight"=>$weight); 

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
                                "qty"=>isset($tmp_value['qty'][$i]) ? $tmp_value['qty'][$i] : '', 
                                "no"=>isset($tmp_value['no'][$i]) ? $tmp_value['no'][$i] : '',
                                "total"=>isset($tmp_value['total'][$i]) ? $tmp_value['total'][$i] : '' ,  
                                "bag_weight"=>isset($tmp_value['bag_weight']) ? $tmp_value['bag_weight']: '' );    

                if(!array_key_exists("qty", $total_array)) $total_array['qty'] = 0;
                $total_array['qty'] += isset($tmp_value['qty'][$i]) ? $tmp_value['qty'][$i] : 0; 

                if(!array_key_exists("no", $total_array)) $total_array['no'] = 0;
                $total_array['no'] += isset($tmp_value['no'][$i]) ? $tmp_value['no'][$i] : 0;

                if(!array_key_exists("total", $total_array)) $total_array['total'] = 0;
                $total_array['total'] += isset($tmp_value['total'][$i]) ? $tmp_value['total'][$i] : 0;

            }
        }   

        $totalRecords = count($rsList) +  count($rsExpenseDetail);
        $extraPrint = 0;
        $this->Ln(-1);
        foreach ($rsList as $value)
        {       
            $this->SetFont($fontName,'',11); 
            $col = 0;
            $this->Cell($this->field_width[$col],5,$value['sno'], 0, 0, $this->field_position[$col] );   

            $this->SetFont($fontName,'B',11); 
            $col++;
            $this->Cell($this->field_width[$col],5,$value['rate'], 0, 0, $this->field_position[$col]);  
            
            $col++;
            $this->Cell($this->field_width[$col],5,$value['item_name'], 0, 0, $this->field_position[$col]);   

            $col++;
            $this->Cell($this->field_width[$col],5,$value['no'], 0, 0, $this->field_position[$col]);    

            $col++;
            $this->Cell($this->field_width[$col],5,$value['qty'], 0, 0, $this->field_position[$col]);                                        

            $col++;
            $this->Cell($this->field_width[$col],5,$value['total'], 0, 0, $this->field_position[$col]); 

           $this->Ln(4);
                        
            if($include_bag_weight ==1)
            { 

                $rec_value = $value['bag_weight'];
                $nb=$this->WordWrap($rec_value, 73, $this);
                $tmp_weights = explode("\n", $rec_value);


                    $max_weight_lines = count($tmp_weights);
       
                    for($i=0;$i<$max_weight_lines;$i++)
                    { 
                       if($tmp_weights[$i] !="")
                       {   
                            $this->SetFont($fontName,'',11);
                            if($i ==0 && ($max_weight_lines-1) != $i)
                              $this->Cell(70,5,'('.$tmp_weights[$i], 0, 0, 'L'); 
                            elseif(($max_weight_lines-1) == $i && $i !=0)
                              $this->Cell(70,5,$tmp_weights[$i].')', 0, 0, 'L'); 
                            elseif(($max_weight_lines-1) == $i && $i ==0)
                              $this->Cell(70,5,'('.$tmp_weights[$i].')', 0, 0, 'L'); 
                            else
                              $this->Cell(70,5,$tmp_weights[$i], 0, 0, 'L');  
                            $this->Ln(5);
                        }    
                    
                    }
            }
            
                       

            if($rsPrintOption == 0)
            {
                $ypos = 163;
            }
            else{
                $ypos = 163;
            }

            $totalRecords--;
            if($this->y > $ypos)
            {
              // if($totalRecords > 5 && $extraPrint < 5)
              if($totalRecords > 0 && $extraPrint < 2)
              {
                $extraPrint++;
              } else {
                if($totalRecords > 0)
                {   
                    $this->SetY(175);

                    $this->Ln(2);
                    //$this->Line(140, $this->y, 5, $this->y);
                    $this->Ln(2);
                    $this->Cell(92,5, "Continued...", 0, 0, 'R' ); 

                    $extraPrint = 0;

                    //$this->AddPage('P', array(145, 210));
                    $this->AddPage('P', array(148, 210));
                    $this->SetMargins(5,0,5);//$this->SetMargins(5,0,5);

                    $rsGeneralSettings = $this->rsGeneralSettings;

                    if($rsGeneralSettings['with_space'] == 1)
                    {                    
                       $this->ln(7);
                    }
                    
                    $this->print_field_header();
                }
                else
                {   $this->SetY(175);
                    
                    if($totalRecords == 0)
                    {
                      $this->Ln(2);
                      //$this->Line(140, $this->y, 5, $this->y);
                      $this->Ln(2);
                      $this->Cell(92,5, "Continued...", 0, 0, 'R' );    
                    }              
                    $this->ln($tmpYpos+10);
     
                    $extraPrint = 0;

                    //$this->AddPage('P', array(145, 210));
                    $this->AddPage('P', array(148, 210));
                    $this->SetMargins(5,0,5);//$this->SetMargins(5,0,5);

                    $rsGeneralSettings = $this->rsGeneralSettings;

                    if($rsGeneralSettings['with_space'] == 1)
                    {                    
                       $this->ln(7);
                    }
                    
                    $this->print_field_header();
                }
              }
            }

            $ypos_last =$this->y;        
        }

        if($print_expenses ==1)
        { 

            
            if(count($rsExpenseDetail) >0)
            {
                $add_amount =0;
                $less_amount =0;

                if($rs->add_amount >0)
                    $add_amount = -5;
                if($rs->less_amount >0)
                    $less_amount = -5;
 

                $total_count = -(count($rsExpenseDetail) * 5) + $add_amount  + $less_amount;

                $curr_y = $ypos_last;

                $this->SetY(-45 + $total_count);

                if($this->y < $curr_y)
                {
           
                    $this->SetY(190);
                    $this->Ln(2);
                    // $this->Line(140, $this->y, 5, $this->y);
                    $this->Ln(2);
                    $this->Cell(92,5, "Continued...", 0, 0, 'R' ); 

                    $extraPrint = 0;

                    //$this->AddPage('P', array(145, 210));
                    $this->AddPage('P', array(148, 210));
                    $this->SetMargins(5,0,5);//$this->SetMargins(5,0,5);

                    $rsGeneralSettings = $this->rsGeneralSettings;

                    if($rsGeneralSettings['with_space'] == 1)
                    {                    
                       $this->ln(10);
                    }
                    
                    $this->print_field_header();
                    
                }

                $this->SetY(-45 + $total_count);

                foreach($rsExpenseDetail as $data)
                {

                    $ypos = 160;
                    $totalRecords--;

                    if($this->y > $ypos)
                    { 
               
                        if($totalRecords >0 && $extraPrint < 2)
                        {
                            $extraPrint++;
                        } else {

                            if($totalRecords > 0)
                            {   
                                $this->SetY(190);

                                $this->Ln(2);
                                // $this->Line(140, $this->y, 5, $this->y);
                                $this->Ln(2);
                                $this->Cell(92,5, "Continued...", 0, 0, 'R' ); 

                                $extraPrint = 0;

                                //$this->AddPage('P', array(145, 210));
                                $this->AddPage('P', array(148, 210));
                                $this->SetMargins(5,0,5);//$this->SetMargins(5,0,5);

                                $rsGeneralSettings = $this->rsGeneralSettings;

                                if($rsGeneralSettings['with_space'] == 1)
                                {                    
                                   $this->ln(10);
                                }
                                
                                $this->print_field_header();
                            }
                            else
                            {   $this->SetY(190);
                                
                                if($totalRecords == 0)
                                {
                                  $this->Ln(2);
                                  // $this->Line(140, $this->y, 5, $this->y);
                                  $this->Ln(2);
                                  $this->Cell(92,5, "Continued...", 0, 0, 'R' );    
                                }              
                                $this->ln($tmpYpos+10);
                 
                                $extraPrint = 0;

                                //$this->AddPage('P', array(145, 210));
                                $this->AddPage('P', array(148, 210));
                                $this->SetMargins(5,0,5);//$this->SetMargins(5,0,5);

                                $rsGeneralSettings = $this->rsGeneralSettings;

                                if($rsGeneralSettings['with_space'] == 1)
                                {                    
                                   $this->ln(10);
                                }
                                
                                $this->print_field_header();
                            }
                        }
                     }   

                    $this->SetFont($fontName,'', 11); 
                    $this->Cell(31, 5, "", 0, 0, 'R' ); 
                    $this->Cell(79, 5, $data['ledger_name'], 0, 0, 'L' ); 
                    $this->Cell(26,5, number_format($data['amount'], 2, ".", ""), 0, 0, 'R' ); 
                    $this->ln(5);


                    $i++;   

                }
            }
            else
             $this->SetY(-56);

        }
        else
             $this->SetY(-56);

            if($rs->add_amount > 0)
            {   
 
                $this->Cell(31, 5, "", 0, 0, 'R' ); 
                $this->SetFont($fontName,'', 11); 
                $this->Cell(79, 5, "Add", 0, 0, 'L' ); 
                $this->Cell(26,5, number_format($rs->add_amount, 2, ".", ""), 0, 0, 'R' ); 
                $this->ln(5);
            }

            if($rs->less_amount > 0)
            {   
 
                $this->Cell(31, 5, "", 0, 0, 'R' ); 
                $this->SetFont($fontName,'', 11); 
                $this->Cell(79, 5, "Less", 0, 0, 'L' ); 
                $this->Cell(26,5, number_format($rs->less_amount, 2, ".", ""), 0, 0, 'R' ); 
                $this->ln(5);
            }


 
            
        $this->SetY(168);//(86)//$tmpYpos+2);
        
        $this->Line(141, $this->y+1, 5, $this->y+1);
        $this->Ln(1);
        $this->SetFont($fontName,'', 11); //8
        $col = 0;
        $this->Cell(76, 5, "Total", 0, 0, 'R' ); 

        $col++;
        $this->Cell(13,5, number_format($total_array['no'], 0, ".", ""), 0, 0, 'R' );

        $col++;
        $this->Cell(21,5, number_format($total_array['qty'], 2, ".", ""), 0, 0, 'R' ); 
        
        $this->SetFont($fontName,'B',11); 
        $col++;
        $this->Cell(26,5, number_format($rs->nett_amount, 2, ".", ""), 0, 0, 'R' ); 
        
        $this->Ln(8);
                  

        $this->SetFont($fontName,'', 11);
        $col = 0;
        $this->Cell(93, 5, "Nett Amount", 0, 0, 'R' ); 
        $this->SetFont($fontName,'B', 15); 
        $this->Cell(43,5,number_format($rs->nett_amount, 2, ".", ""), 0, 0, 'R' );  
        $this->Ln(6);

        // $this->SetFont($fontName,'', 11);
        // $col = 0;
        // $this->Cell(91, 5, "Receipt Amount", 0, 0, 'R' ); 
        // $this->Cell(42,5,number_format($rs->cash_receipt_amount, 2, ".", ""), 0, 0, 'R' );  
        // $this->Ln(6);
    
        if($previous_balance ==1)
        {
            $this->SetFont($fontName,'', 11); 
            $this->Cell(93, 5, "Closing Balance", 0, 0, 'R' );         
            $this->SetFont($fontName,'B', 15); 
            $this->Cell(43,5,$this->doCustomCrDrNumber($rs->closing_balance), 0, 0, 'R' ); 
            $this->ln(4);
        }
    
                   

        $this->SetFont($fontName,'', 11); 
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

        $cr_dr = " Dt";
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
        $text = implode(", ", explode(",", $text));
        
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
        $rs = $this->rs;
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
        $this->SetFont('Arial','I',9);
        // Print centered page number

        $dont_show_page_no = isset($this->dont_show_page_no) ? $this->dont_show_page_no : false;
        if(!$dont_show_page_no)
        {
            $this->Cell(0,10,"Page " . $this->PageNo() . "/{nb}", 0, 0,'L');
        }

        if($rs->copy_bill == 1)
        {
            $this->Cell(-100, 10, "Copy Bill", 0, 0, 'R' );
        }
     }      
}