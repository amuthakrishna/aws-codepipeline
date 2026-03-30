<?php namespace App\Libraries\Tenant\Defaults\Pdf;

use App;

use App\Libraries\KmmUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class CustomerBillPlainPaperWithoutHeader extends PDFview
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
                $this->ln(5);
            }  
        }        

    }

    private function print_field_header() //Width array
    {
    $fontName='times';
    //$this->SetX(10);
    //$this->SetLeftMargin(2);
    $this->SetFont($fontName,'',10); 

    $this->field_title = array('S.No', 'Rate', 'Particular', 'Nos', 'Qty', 'Amount');
    $this->field_position = array('L', 'L', 'L', 'R', 'R', 'R'); //field position    
    $this->field_width = array(18, 20, 35, 15, 21, 21);

        $y_pos = $this->y;
        $this->SetDrawColor(0,0,0);
        $this->SetLineWidth(0.2);
        $this->Line(140,$y_pos,5,$y_pos);
        $this->ln(1);
        foreach($this->field_title as $key=>$value)
        {
            $this->Cell($this->field_width[$key], 5, $value, 0, 0, $this->field_position[$key]);
        }
        $this->ln();

        $y_pos = $this->y;
        $this->SetDrawColor(0,0,0);
        $this->SetLineWidth(0.2);
        $this->Line(140,$y_pos,5,$y_pos);
        $this->ln(1);        
         
    }

    public function body_content()
    {   
        $rs = $this->rs;
        $rsDet = $this->rsDetail;
        $rsExpenseDetail = $this->rsExpenseDetail;
        $rsGeneralSettings = $this->rsGeneralSettings;

        $include_bag_weight = $this->include_bag_weight;
        $print_expenses = $this->print_expenses;
        $previous_balance = $this->previous_balance;


        $rsPrintOption = $this->printOption;

        $fontName = "times";

        $tmpYpos = $this->y;
        
        //Left Side Part
        $this->SetY($tmpYpos);

        $this->SetFont($fontName,'B',10);
        $this->Cell(0,0,utf8_decode("Name"), 0, 0);
        $this->SetX(20);    
        $customer_name = isset($rs->customer_name) ? $rs->customer_name : '';
        $this->Cell(0,0,utf8_decode(": ".$customer_name), 0, 0);
        $this->ln(5);
        
        $this->SetFont($fontName,'B',10);

        $this->Cell(0,0,utf8_decode("Place"), 0, 0);
        $this->SetX(20);    
        $place = isset($rs->place) ? $rs->place : '';
        $this->Cell(0,0,utf8_decode(": ".$place), 0, 0);
        $this->ln(5);


        $tmp1Ypos = $this->y;

        //Right Side Part
        $this->SetY($tmpYpos);

        $this->SetX(100);
        $this->SetFont($fontName,'',10);
        
        $this->Cell(20,0,'Bill No','B',0,'R',0);
        $this->SetX(120);
        $this->SetFont($fontName,'',10);
        $this->Cell(0,0,utf8_decode(": " . $rs->transaction_id), 0, 0);
        $this->ln(5);

        $this->SetX(97);
        $this->SetFont($fontName,'',10);
        $this->Cell(20,0,utf8_decode("Date"),'B',0,'R',0);
        $this->SetX(120);
        $this->Cell(0,0,utf8_decode(": " . date('d-m-Y', strtotime($rs->customer_date))), 0, 0);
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

         
            $data[] = array("sno"=>$sno, "rate"=>$rate, "item_name"=>$item_name, "no"=>$no,"qty"=>$qty, "total"=>$total);                
             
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
                                "qty"=>isset($tmp_value['qty'][$i]) ? $tmp_value['qty'][$i] : '', 
                                "total"=>isset($tmp_value['total'][$i]) ? $tmp_value['total'][$i] : '' );  


                if(!array_key_exists("no", $total_array)) $total_array['no'] = 0;
                $total_array['no'] += isset($tmp_value['no'][$i]) ? $tmp_value['no'][$i] : 0;

                if(!array_key_exists("qty", $total_array)) $total_array['qty'] = 0;
                $total_array['qty'] += isset($tmp_value['qty'][$i]) ? $tmp_value['qty'][$i] : 0; 

                if(!array_key_exists("total", $total_array)) $total_array['total'] = 0;
                $total_array['total'] += isset($tmp_value['total'][$i]) ? $tmp_value['total'][$i] : 0;

            }
        }   

        $totalRecords = count($rsList);
        $extraPrint = 0;
        foreach ($rsList as $value)
        {        
            $col = 0;
            $this->Cell($this->field_width[$col],5,$value['sno'], 0, 0, $this->field_position[$col] );   

            $col++;
            $this->Cell($this->field_width[$col],5,$value['rate'], 0, 0, $this->field_position[$col]);  
            $col++;
            $this->Cell($this->field_width[$col],5,$value['item_name'], 0, 0, $this->field_position[$col]);

            $col++;
            $this->Cell($this->field_width[$col],5,$value['qty'], 0, 0, $this->field_position[$col]);    

            $col++;
            $this->Cell($this->field_width[$col],5,$value['no'], 0, 0, $this->field_position[$col]);                                        

            $col++;
            $this->Cell($this->field_width[$col],5,$value['total'], 0, 0, $this->field_position[$col]); 
            
            $this->Ln(4);


            // $totalRecords--;
            // if($this->y > $ypos)
            // {
            //   if($totalRecords > 5 && $extraPrint < 5)
            //   {
            //     $extraPrint++;
            //   } else {
            //     if($totalRecords > 0)
            //     {
            //         $this->Line(140, $this->y, 5, $this->y);
            //         $this->Ln(2);
            //         $this->Cell(92,5, "Continued...", 0, 0, 'R' ); 

            //         $extraPrint = 0;

            //         //$this->AddPage('P', array(145, 210));
            //         $this->AddPage('P', array(148, 210));
            //         $this->SetMargins(5,0,5);//$this->SetMargins(5,0,5);

            //         $rsGeneralSettings = $this->rsGeneralSettings;

            //         if($rsGeneralSettings['with_space'] == 1)
            //         {                    
            //            $this->ln(7);
            //         }
                    
            //         $this->print_field_header();
            //     }
            //   }
            // }
        }

            if($rsPrintOption == 0)
            {
                $this->ln(5);
            }

            if($rs->add_amount > 0)
            {
                $this->SetFont($fontName,'', 10); 
                $this->Cell(109, 5, "Add", 0, 0, 'R' ); 
                $this->Cell(21,5, number_format($rs->add_amount, 2, ".", ""), 0, 0, 'R' ); 
                $this->ln(5);
            }

            if($rs->less_amount > 0)
            {
                $this->SetFont($fontName,'', 10); 
                $this->Cell(109, 5, "Less", 0, 0, 'R' ); 
                $this->Cell(21,5, number_format($rs->less_amount, 2, ".", ""), 0, 0, 'R' ); 
                $this->ln(5);
            }

       

        $this->SetY(180);//(86)//$tmpYpos+2);
        $this->Line(140, $this->y+1, 5, $this->y+1);
        $this->Ln(1);
        $this->SetFont($fontName,'', 10); //8
        $col = 0;
        $this->Cell(73, 5, "Total", 0, 0, 'R' ); 

        $col++;
        $this->Cell(21,5, number_format($total_array['act_qty'], 2, ".", ""), 0, 0, 'R' );

        $col++;
        $this->Cell(15,5, number_format($total_array['no']), 0, 0, 'R' ); 

        $col++;
        $this->Cell(21,5, number_format($total_array['total'], 2, ".", ""), 0, 0, 'R' ); 
        
        $this->Ln(5);
        $this->Line(140, $this->y, 5, $this->y);    

        if($print_expenses ==1)
        { 

            $this->SetFont($fontName,'B', 10); //8 
            $this->SetX(20);
            $this->Cell(10, 5, "Expenses:", 0, 0, 'L' );
            $this->Ln(5);   

            $this->SetFont($fontName,'', 10); //8 
            foreach($rsExpenseDetail as $data)    
            {
                $this->SetX(20);
                $this->Cell(10, 5, $data['ledger_name'], 0, 0, 'L' );
                $this->SetX(125);
                $this->Cell(10, 5, $data['amount'], 0, 0, 'R' );
                $this->Ln(5);
            }    

        }

        $this->Line(83, $this->y+1, 103, $this->y+1);
        $this->Ln(4); 
        $this->SetFont($fontName,'', 10);
        $this->Cell(73, 5, "Grand Total: ", 0, 0, 'L' ); 
        $this->SetX(125);
        $this->Cell(10,5,$rs->nett_amount, 0, 0, 'R' ); 
        //$this->Cell(10,5,$this->doCustomCrDrNumber($rs->previous_balance), 0, 0, 'R' );  
        $this->Ln(5);
        if($previous_balance ==1)
        {
            $this->SetFont($fontName,'', 10);
            $this->Cell(73, 5, "Previous Balance: ", 0, 0, 'L' ); 
            $this->SetX(125);
            $this->Cell(10,5,$rs->previous_balance, 0, 0, 'R' ); 
            //$this->Cell(10,5,$this->doCustomCrDrNumber($rs->previous_balance), 0, 0, 'R' );  
            $this->Ln(5);
            $this->Line(83, $this->y+1, 103, $this->y+1);
            $this->Ln(4); 
        
            $this->Cell(73, 5, "Closing Balance: ", 0, 0, 'L' );         
            $this->SetX(125);
            $this->Cell(10,5,$rs->closing_balance, 0, 0, 'R' ); 
            //$this->Cell(10,5,$this->doCustomCrDrNumber($rs->closing_balance), 0, 0, 'R' ); 
            $this->ln(5);
        }
    

        // $this->Ln(2); 
        // $this->SetFont($fontName,'', 10);
        // $col = 0;
        // $this->Cell(109, 5, "Previous Balance", 0, 0, 'R' ); 
        // $this->Cell(26,5,$this->doCustomCrDrNumber($rs->previous_balance), 0, 0, 'R' );  
        // $this->Ln(5);
    
        // $this->SetFont($fontName,'', 10); 
        // $this->Cell(109, 5, "Closing Balance", 0, 0, 'R' );         
        // $this->SetFont($fontName,'B', 10); 
        // $this->Cell(26,5,$this->doCustomCrDrNumber($rs->closing_balance), 0, 0, 'R' ); 
        // $this->ln(4);
    
                   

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
            $this->Cell(0,10,"Page " . $this->PageNo() . "/{nb}", 0, 0,'R');
        }
     }      
}