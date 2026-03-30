<?php namespace App\Libraries\Tenant\Practice_2\Pdf;

use App;
use Log;
use App\Libraries\KmmUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class FarmerBillPlainPaperWithoutHeader extends PDFview
{
    function header()
    {
        $rsGeneralSettings = $this->rsGeneralSettings;

        if($rsGeneralSettings['print_header_in_farmer_bill'] ==1)
        {
            $class_name = "App\\Libraries\\Tenant\\Practice_2\\Pdf\\CommonHeaderFooterCustom";
            $cls = App::make($class_name);  
            $cls->header($this);
        }
              
    }

    private function print_field_header() //Width array
    {
        $rs = $this->rs;
        $rsGeneralSettings = $this->rsGeneralSettings;
        $fontName='times';
        //$this->SetX(10);
        //$this->SetLeftMargin(2);


        $this->SetFont($fontName,'B',12); 
        $this->Cell(0,0,'PURCHASE BILL','',0,'C',0);
        $this->ln(6);
        

        $tmpYpos = $this->y;
        
        //Left Side Part
        $this->SetY($tmpYpos);

        $this->SetFont($fontName,'',11);
        $this->Cell(0,0,utf8_decode("Name"), 0, 0);
        $this->SetX(20);

        if($rsGeneralSettings['print_regional_name'] == 1)
        { 
            $this->AddFont('TSCu_SaiIndira','','TSCu_SaiIndira.php');
            $fontName = 'TSCu_SaiIndira';               
            $this->SetFont($fontName,'',11);
            try {
                $farmer_name = isset($rs->farmer_regional_name) ? $rs->farmer_regional_name : '';
                $this->Cell(0,0,iconv('UTF-8', 'windows-1252//TRANSLIT', ": ".$farmer_name), 0, 0);
            }catch(Exception $e) {
                $fontName = "times";
                $this->SetFont($fontName,'',11);
                $farmer_name = isset($rs->farmer_name) ? $rs->farmer_name : '';
                $this->Cell(0,0,utf8_decode(": ".$farmer_name), 0, 0);
            }
            
            $fontName = "times";
            $this->SetFont($fontName,'',11);
        }
        else
        {
            $farmer_name = isset($rs->farmer_name) ? $rs->farmer_name : '';
            $this->Cell(0,0,utf8_decode(": ".$farmer_name), 0, 0);
            //$this->Cell(0,0,iconv('UTF-8', 'windows-1252', ": ".$farmer_name), 0, 0);
        }
        $this->ln(5);
        
        $this->SetFont($fontName,'',11);

        $this->Cell(0,0,utf8_decode("Place"), 0, 0);
        $this->SetX(20);    
        $place = isset($rs->place) ? $rs->place : '';
        $this->Cell(0,0,utf8_decode(": ".$place), 0, 0);
        $this->ln(5);

        $this->SetFont($fontName,'',11);

        $this->Cell(0,0,utf8_decode("Bill Type"), 0, 0);
        $this->SetX(20);    
        if($rs->bill_type ==1)
           $this->Cell(0,0,utf8_decode(": Consignment"), 0, 0);
        else
           $this->Cell(0,0,utf8_decode(": Direct"), 0, 0);
        $this->ln(5);


        $tmp1Ypos = $this->y;

        //Right Side Part
        $this->SetY($tmpYpos);

        $this->SetX(96);
        $this->SetFont($fontName,'',11);
        
        $this->Cell(21,0,'Bill No','',0,'R',0);
        $this->SetX(117);
        $this->SetFont($fontName,'',11);
        $this->Cell(4,0,utf8_decode(": "), 0, 0);
        $this->SetX(120);
        $this->Cell(0,0,utf8_decode($rs->transaction_id), 0, 0);
        $this->ln(5);

        // $this->SetX(96);
        // $this->SetFont($fontName,'',11);
        // $this->Cell(20,0,utf8_decode("Date"),'',0,'R',0);
        // $this->SetX(116);
        // $this->Cell(0,0,utf8_decode(": " . date('d-m-Y', strtotime($rs->farmer_date))), 0, 0);
        // $this->ln(5);

        $this->Cell(112,0,utf8_decode("Date"),'',0,'R',0);
        $this->Cell(4, 0, " : ", 0, 0, 'R' ); 
        $this->SetFont($fontName,'',11);
        $this->Cell(20,0,utf8_decode(date('d-m-Y', strtotime($rs->farmer_date))), 0, 0);
        $this->ln(5); 
       
        // $this->SetX(96);
        // $this->SetFont($fontName,'',11);    
        // $this->Cell(20,0,'Previous Balance','',0,'R',0);
        // $this->SetX(116);
        // $this->SetFont($fontName,'',11);
        // $this->Cell(0,0,utf8_decode(": "), 0, 0);
        // $dt_cr = ltrim($this->doCustomCrDrNumber($rs->previous_balance),$rs->previous_balance." ");
        //     if($dt_cr =='Dt')
        //       $this->Cell(-2,0,utf8_decode($this->doCustomCrDrNumber($rs->previous_balance)), 0, 'R', 0);
        //     else
        //       $this->Cell(-2,0,utf8_decode(number_format(abs($rs->previous_balance),2,".","")), 0, 'R', 0);
        // $this->ln(6);

        $this->Cell(112, 0, "Previous Balance", 0, 0, 'R' ); 
        $this->Cell(4, 0, " : ", 0, 0, 'R' ); 
        $this->SetFont($fontName,'',11);
        $dt_cr = ltrim($this->doCustomCrDrNumber($rs->previous_balance),$rs->previous_balance." ");
        if($dt_cr =='Dt')
          $this->Cell(20,0,utf8_decode($this->doCustomCrDrNumber($rs->previous_balance)), 0, 'R', 0);
        else
          $this->Cell(20,0,utf8_decode(number_format(abs($rs->previous_balance),2,".","")), 0, 'R', 0);
        $this->ln(5); 


        $this->SetFont($fontName,'',11); 

        $y_pos = $this->y;

        $this->Line(5,$y_pos,5,176);
        $this->Line(18,$y_pos,18,176);
        $this->Line(35,$y_pos,35,176);
        $this->Line(75,$y_pos,75,176);
        $this->Line(85,$y_pos,85,176);
        $this->Line(102,$y_pos,102,176);
        $this->Line(121.5,$y_pos,121.5,176);
        $this->Line(141,$y_pos,141,176);

        $this->Line(141,176,5,176);

        $this->field_title = array('S.No', 'Rate', 'Particular', 'Nos', 'Weight', 'Debit', 'Credit');
        $this->field_position = array('L', 'L', 'L', 'R', 'R', 'R', 'R'); //field position    
        $this->field_width = array(13, 17, 40, 10, 17, 19.5, 19.5);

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
        $rsExpDetail = $this->rsExpDetail;
        $rsGeneralSettings = $this->rsGeneralSettings;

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
        //dd($rsDet[0]['farmer_weight']);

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
 
       
            $col++;
            $rec_value = $value['item_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $item_name = explode("\n", $rec_value);
         
            $col++;
            $rec_value = $value['no'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $no = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['weight'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $weight = explode("\n", $rec_value);
 

            $col++;
            $rec_value = $value['total'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $total = explode("\n", $rec_value);


            $data[] = array("sno"=>$sno, "rate"=>$rate, "item_name"=>$item_name, "no"=>$no,"weight"=>$weight, "total"=>$total);                
            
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
                                "no"=>isset($tmp_value['no'][$i]) ? $tmp_value['no'][$i] : '',
                                "weight"=>isset($tmp_value['weight'][$i]) ? $tmp_value['weight'][$i] : '', 
                                "total"=>isset($tmp_value['total'][$i]) ? $tmp_value['total'][$i] : '', );  

                if(!array_key_exists("no", $total_array)) $total_array['no'] = 0;
                $total_array['no'] += isset($tmp_value['no'][$i]) ? $tmp_value['no'][$i] : 0;

                if(!array_key_exists("weight", $total_array)) $total_array['weight'] = 0;
                $total_array['weight'] += isset($tmp_value['weight'][$i]) ? $tmp_value['weight'][$i] : 0;           
       

                if(!array_key_exists("total", $total_array)) $total_array['total'] = 0;
                $total_array['total'] += isset($tmp_value['total'][$i]) ? $tmp_value['total'][$i] : 0;

              
            }
            
        }   
       
        
        $totalRecords = count($rsList) + count($rsExpDetail);
        $extraPrint = 0;
        $ypos_last = $this->y;
        foreach ($rsList as $value)
        {      
            
            $col = 0;

            $this->Cell($this->field_width[$col],5,$value['sno'], 0, 0, $this->field_position[$col] );   

            $col++;
            $this->Cell($this->field_width[$col],5,$value['rate'], 0, 0, $this->field_position[$col]);  
            $col++;
            $this->Cell($this->field_width[$col],5,$value['item_name'], 0, 0, $this->field_position[$col]);
 
            $col++;
            $this->Cell($this->field_width[$col],5,$value['no'], 0, 0, $this->field_position[$col]);                      

            $col++;
            $this->Cell($this->field_width[$col],5,$value['weight'], 0, 0, $this->field_position[$col]);                      

            $col++;
            $this->Cell($this->field_width[$col],5,"", 0, 0, $this->field_position[$col]);                      

            $col++;
            $this->Cell($this->field_width[$col],5,$value['total'], 0, 0, $this->field_position[$col]); 

            $this->ln(5); 

            $ypos_last = $this->y;

 
               
            if($rs->cash_credit_type_id == 2)
            {
                $ypos = 160;
            }
            else{
                $ypos = 160;
            }
            $totalRecords--;
            if($this->y > $ypos)
            { 
                //$this->Cell(92,5, $totalRecords, 0, 0, 'R' ); 
                //$this->Cell(92,5, $extraPrint, 0, 0, 'R' ); 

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

        }


            if(count($rsExpDetail) >0)
            {
                if($rs->commission_amount >0)
                    $commission_count = -5;
                else
                    $commission_count = -0;

                $total_count = -(count($rsExpDetail) * 5) + $commission_count;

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

                foreach($rsExpDetail as $data)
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
                    $this->Cell(13, 5, "", 0, 0, 'R' ); 
                    $this->Cell(84, 5, $data['ledger_name'], 0, 0, 'L' ); 
                    $this->Cell(19.5,5, number_format($data['amount'], 2, ".", ""), 0, 0, 'R' ); 
                    $this->ln(5);


                    $i++;   

                }
            }
            else
             $this->SetY(-55);

            //$this->ln(10); // $this->SetY(-55);//(86)//$tmpYpos+2);/
            if($rs->commission_amount > 0)
            {   
                $this->Cell(30, 5, "", 0, 0, 'R' ); 
                $this->SetFont($fontName,'', 11); 
                $this->Cell(40, 5, "Commission", 0, 0, 'L' ); 
                $this->Cell(27, 5, "", 0, 0, 'R' ); 
                $this->Cell(19.5,5, number_format($rs->commission_amount, 2, ".", ""), 0, 0, 'R' ); 
                $this->ln(5);
            }

            if($rs->expenses_per_bag > 0)
            {   
                $this->Cell(30, 5, "", 0, 0, 'R' ); 
                $this->SetFont($fontName,'', 11); 
                $this->Cell(40, 5, "Expense/Bag", 0, 0, 'L' ); 
                $this->Cell(27, 5, "", 0, 0, 'R' ); 
                $this->Cell(19.5,5, number_format($rs->total_net_expenses_amount, 2, ".", ""), 0, 0, 'R' ); 
                $this->ln(5);
            }

            
 
        //$this->ln(1);

        if($rs->cash_credit_type_id == 2)
        {
            $this->SetY(-42);
        }
        else if($rs->cash_credit_type_id == 1)
        {
            $this->SetY(-42);
        }
        else
        {
            $this->SetY(-42);
        }

        //$this->SetY(-25);//(86)//$tmpYpos+2);
        $this->Line(141, $this->y+1, 5, $this->y+1);
        $this->Ln(1);
        $this->SetFont($fontName,'', 11); //8
        $col = 0;
        $this->Cell(70, 5, "Total", 0, 0, 'R' ); 

        $col++;
        $this->Cell(10,5, number_format($total_array['no'], 0, ".", ""), 0, 0, 'R' ); 

        $col++;
        $this->Cell(17,5, number_format($total_array['weight'], 2, ".", ""), 0, 0, 'R' ); 

        $sum_of_debit = $rs->commission_amount +   $rs->freight_value + $rs->total_net_expenses_amount; 
 
        $col++;
        $this->Cell(19.5,5, number_format($sum_of_debit, 2, ".", ""), 0, 0, 'R' ); 

        $col++;
        $this->Cell(19.5,5, number_format($total_array['total'], 2, ".", ""), 0, 0, 'R' );   

        $this->Ln(10);
        

        $this->SetFont($fontName,'', 11);
        $col = 0;
        $this->Cell(106, 5, "Nett Amount", 0, 0, 'R' ); 
        $this->SetFont($fontName,'B', 15); 
        $this->Cell(30,5,number_format($rs->nett_amount, 2, ".", ""), 0, 0, 'R' );  
        $this->Ln(6);

        $this->ln(2);
    

        $this->SetFont($fontName,'', 11); 
        $this->Cell(106, 5, "Closing Balance", 0, 0, 'R' ); 
        $this->SetFont($fontName,'B', 11); 

        $dt_cr = ltrim($this->doCustomCrDrNumber($rs->closing_balance),$rs->closing_balance." ");
        if($dt_cr =='Dt')
          $this->Cell(30,5, $this->doCustomCrDrNumber(number_format(abs($rs->closing_balance), 2, ".", "")), 0, 0, 'R' );
        else
          $this->Cell(30,5,number_format(abs($rs->closing_balance), 2, ".", ""), 0, 0, 'R' );

        $this->ln(4);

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

    private function WordWrapNum(&$text, $maxwidth, $fpdf)
    {
        $text = implode(", ", explode(" ", $text));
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

        function WordWrap1(&$text, $maxwidth)
        {
            $text = trim($text);
            if ($text==='')
                return 0;
            $space = $this->GetStringWidth(' ');
            $lines = explode("\n", $text);
            $text = '';
            $count = 0;

            foreach ($lines as $line)
            {
                $words = preg_split('/ +/', $line);
                $width = 0;

                foreach ($words as $word)
                {
                    $wordwidth = $this->GetStringWidth($word);
                    if ($wordwidth > $maxwidth)
                    {
                        // Word is too long, we cut it
                        for($i=0; $i<strlen($word); $i++)
                        {
                            $wordwidth = $this->GetStringWidth(substr($word, $i, 1));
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
                $text = rtrim($text)."\n";
                $count++;
            }
                $text = rtrim($text);

                $value['count'] = $count;
                $value['text'] = $text;

                return $value;
    }


    function convert_digit_to_words($no)  
    {   
    
        //creating array  of word for each digit
         $words = array('0'=> 'Zero' ,'1'=> 'one' ,'2'=> 'two' ,'3' => 'three','4' => 'four','5' => 'five','6' => 'six','7' => 'seven','8' => 'eight','9' => 'nine','10' => 'ten','11' => 'eleven','12' => 'twelve','13' => 'thirteen','14' => 'fourteen','15' => 'fifteen','16' => 'sixteen','17' => 'seventeen','18' => 'eighteen','19' => 'nineteen','20' => 'twenty','30' => 'thirty','40' => 'forty','50' => 'fifty','60' => 'sixty','70' => 'seventy','80' => 'eighty','90' => 'ninty','100' => 'hundred','1000' => 'thousand','100000' => 'lac','10000000' => 'crore');
         //$words = array('0'=> '0' ,'1'=> '1' ,'2'=> '2' ,'3' => '3','4' => '4','5' => '5','6' => '6','7' => '7','8' => '8','9' => '9','10' => '10','11' => '11','12' => '12','13' => '13','14' => '14','15' => '15','16' => '16','17' => '17','18' => '18','19' => '19','20' => '20','30' => '30','40' => '40','50' => '50','60' => '60','70' => '70','80' => '80','90' => '90','100' => '100','1000' => '1000','100000' => '100000','10000000' => '10000000');
         
         
         //for decimal number taking decimal part
         
        $cash=(int)$no;  //take number wihout decimal
        $decpart = $no - $cash; //get decimal part of number
        
        $decpart=sprintf("%01.2f",$decpart); //take only two digit after decimal
        
        $decpart1=substr($decpart,2,1); //take first digit after decimal
        $decpart2=substr($decpart,3,1);   //take second digit after decimal  
        
        $decimalstr='';
        
        //if given no. is decimal than  preparing string for decimal digit's word
        
        if($decpart>0)
        {
         $decimalstr.="point ".$numbers[$decpart1]." ".$numbers[$decpart2];
        }
     
        if($no == 0)
            return ' ';
        else {
        $novalue='';
        $highno=$no;
        $remainno=0;
        $value=100;
        $value1=1000;       
                while($no>=100)    {
                    if(($value <= $no) &&($no  < $value1))    {
                    $novalue=$words["$value"];
                    $highno = (int)($no/$value);
                    $remainno = $no % $value;
                    break;
                    }
                    $value= $value1;
                    $value1 = $value * 100;
                }       
              if(array_key_exists("$highno",$words))  //check if $high value is in $words array
                  return $words["$highno"]." ".$novalue." ".$this->convert_digit_to_words($remainno).$decimalstr;  //recursion
              else {
                 $unit=$highno%10;
                 $ten =(int)($highno/10)*10;
                 return $words["$ten"]." ".$words["$unit"]." ".$novalue." ".$this->convert_digit_to_words($remainno
                 ).$decimalstr; //recursion
               }
        }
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
        $this->SetY(-12);
        // Select Arial italic 8
        $this->SetFont('Arial','I',8);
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