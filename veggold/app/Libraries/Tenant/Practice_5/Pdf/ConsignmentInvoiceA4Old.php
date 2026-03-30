<?php namespace App\Libraries\Tenant\Practice_5\Pdf;

use App;

use App\Libraries\KmmUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class ConsignmentInvoiceA4Old extends PDFview
{
    function header()
    {
        $rsGeneralSettings = $this->rsGeneralSettings;

        if($rsGeneralSettings['print_header_in_consignment_invoice'] ==1)
        {
            $class_name = "App\\Libraries\\Tenant\\Practice_5\\Pdf\\CommonHeaderFooterCustom";
            $cls = App::make($class_name);  
            $cls->header($this);
        }         

    }

    private function print_field_header() //Width array
    {
    $fontName='times';
    //$this->SetX(10);
    //$this->SetLeftMargin(2);
    $this->SetFont($fontName,'B',11); 

    $this->field_title = array('Rate', 'Particulars', 'Nos', 'Weight', 'Amount');
    $this->field_position = array('R', 'L', 'R', 'R', 'R'); //field position    
    $this->field_width = array(25, 65, 30, 30, 35);

        $y_pos = $this->y;
        $this->SetDrawColor(0,0,0);
        $this->SetLineWidth(0.2);
        //$this->Line(140,$y_pos,5,$y_pos);
        $this->ln(1);
        foreach($this->field_title as $key=>$value)
        {
            $this->Cell($this->field_width[$key], 5, $value, 'LTRB', 0, $this->field_position[$key]);
        }
        $this->ln();

        $y_pos = $this->y;
        $this->SetDrawColor(0,0,0);
        $this->SetLineWidth(0.2);
        //$this->Line(140,$y_pos,5,$y_pos);
       // $this->ln(1);        
         
    }

    public function body_content()
    {   
        $rs = $this->rs;
        $rsDet = $this->rsDetail;
        $rsExpDetail = $this->rsExpDetail;
        $rsGeneralSettings = $this->rsGeneralSettings;
        $company = $this->rsCompanyDetails;

        $rsPrintOption = $this->printOption;

        $fontName = "times";

        $this->SetFont($fontName,'B',12); 
        $this->Cell(0,0,'CONSIGNMENT INVOICE','',0,'C',0);
        $this->ln(7);

        $tmpYpos = $this->y;
        
        //Left Side Part
        $this->SetY($tmpYpos);

        $this->SetFont($fontName,'B',10);
        $this->Cell(0,0,utf8_decode("Name"), 0, 0);
        $this->SetX(20);    
        $farmer_ledger = isset($rs->farmer_ledger) ? $rs->farmer_ledger : '';
        $this->Cell(0,0,utf8_decode(": ".$farmer_ledger), 0, 0);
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

        $this->SetX(155);
        $this->SetFont($fontName,'B',10);
        
        $this->Cell(20,0,'No','',0,'R',0);
        $this->SetX(175);
        $this->SetFont($fontName,'B',10);
        $this->Cell(0,0,utf8_decode(": " . $rs->transaction_id), 0, 0);
        $this->ln(5);

        $this->SetX(155);
        $this->SetFont($fontName,'B',10);
        $this->Cell(20,0,utf8_decode("Date"),'',0,'R',0);
        $this->SetX(175);
        $this->Cell(0,0,utf8_decode(": " . date('d-m-Y', strtotime($rs->consignment_date))), 0, 0);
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
        $this->SetFont($fontName,'',10);
        $total_array = array();
        $data = array();
        $index = 1;
        foreach ($rsDet as $key=>$value) 
        {

 
            $col =0;
            $rec_value = $value['rate'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $rate = explode("\n", $rec_value);
 
            $col++;
            $rec_value = $value['item_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $item_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['invoice_nos'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $no = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['qty'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $weight = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['total'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $total = explode("\n", $rec_value);

 
            $data[] = array("rate"=>$rate, "item_name"=>$item_name, "no"=>$no,"weight"=>$weight, "total"=>$total);                
            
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
                                "rate"=>isset($tmp_value['rate'][$i]) ? $tmp_value['rate'][$i] : '', 
                                "item_name"=>isset($tmp_value['item_name'][$i]) ? $tmp_value['item_name'][$i] : '', 
                                "no"=>isset($tmp_value['no'][$i]) ? $tmp_value['no'][$i] : '',
                                "weight"=>isset($tmp_value['weight'][$i]) ? $tmp_value['weight'][$i] : '',
                                "total"=>isset($tmp_value['total'][$i]) ? $tmp_value['total'][$i] : '' );  

                if(!array_key_exists("no", $total_array)) $total_array['no'] = 0;
                $total_array['no'] += isset($tmp_value['no'][$i]) ? $tmp_value['no'][$i] : 0;

                if(!array_key_exists("weight", $total_array)) $total_array['weight'] = 0;
                $total_array['weight'] += isset($tmp_value['weight'][$i]) ? $tmp_value['weight'][$i] : 0; 

                if(!array_key_exists("total", $total_array)) $total_array['total'] = 0;
                $total_array['total'] += isset($tmp_value['total'][$i]) ? $tmp_value['total'][$i] : 0;

            }
        }   

        $totalRecords = count($rsList) + count($rsExpDetail) ;
        $extraPrint = 0;

        foreach ($rsList as $value)
        {        
            $col = 0;
            $this->Cell($this->field_width[$col],5,$value['rate'], 'LTR', 0, $this->field_position[$col]);  

            $col++;
            $this->Cell($this->field_width[$col],5,$value['item_name'], 'LTR', 0, $this->field_position[$col]);   

            $col++;
            $this->Cell($this->field_width[$col],5,$value['no'], 'LTR', 0, $this->field_position[$col]);    

            $col++;
            $this->Cell($this->field_width[$col],5,number_format($value['weight']), 'LTR', 0, $this->field_position[$col]);                                        

            $col++;
            $this->Cell($this->field_width[$col],5,$value['total'], 'LTR', 0, $this->field_position[$col]); 

            $this->Ln(5);

            $ypos = 180;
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
 
        }

        $this->SetFont($fontName,'B', 10); //8
        $col = 0;
        $this->Cell(90, 5, "Total", 'LTRB', 0, 'R' ); 

        $col++;
        $this->Cell(30,5, number_format($total_array['no'], 0, ".", ""), 'LTRB', 0, 'R' );

        $col++;
        $this->Cell(30,5, number_format($total_array['weight']), 'LTRB', 0, 'R' ); 

        $col++;
        $this->Cell(35,5, number_format($total_array['total'], 2, ".", ""), 'LTRB', 0, 'R' ); 
        
        //$this->Ln(5);
        //$this->Line(140, $this->y, 5, $this->y);   

        $this->Ln(10);

        if(isset($rsExpDetail))
        {
            $this->setX(60);
            $this->Cell(0, 0, "Expenses List",  0, 0, 'L' ); 
            $this->Ln(5);

            $this->field_exp_title = array('Expenses', 'Amount');
            $this->field_exp_position = array('L', 'R'); //field position    
            $this->field_exp_width = array(100, 35);

            $y_pos_1 = $this->y;
            $this->SetDrawColor(0,0,0);
            $this->SetLineWidth(0.2);
            $this->ln(1);
            $this->setX(60);
            foreach($this->field_exp_title as $key=>$value)
            {
                $this->Cell($this->field_exp_width[$key], 5, $value, 'LTRB', 0, $this->field_exp_position[$key]);
            }
            $this->ln();

            $y_pos_1 = $this->y;
            $this->SetDrawColor(0,0,0);
            $this->SetLineWidth(0.2);
            $this->SetFont($fontName,'',10);
            foreach($rsExpDetail as $data)
            {
                $this->setX(60);
                $col = 0;
                $this->Cell($this->field_exp_width[$col],5,$data['ledger_name'], 'LTR', 0, $this->field_exp_position[$col]);  

                $col++;
                $this->Cell($this->field_exp_width[$col],5,$data['amount'], 'LTR', 0, $this->field_exp_position[$col]); 

                $this->Ln(5);


                    $ypos = 180;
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

            }
                $this->setX(60);
                $this->SetFont($fontName,'B', 10); //8
                $col = 0;
                $this->Cell(100, 5, "Total", 'LTRB', 0, 'R' ); 


                $col++;
                $this->Cell(35,5, number_format($rs->total_expenses_amount, 2, ".", ""), 'LTRB', 0, 'R' ); 
                
 

                $this->Ln(10);
        }   

        $this->SetFont($fontName,'', 11);
        $col = 0;
        $this->Cell(150, 5, "Nett Amount", 0, 0, 'R' ); 
        $this->SetFont($fontName,'B', 15); 
        $this->Cell(35,5,number_format($rs->nett_amount, 2, ".", ""), 0, 0, 'R' );  
        $this->Ln(6);

        $this->ln(2);       

        $this->Ln(10); 
        $this->SetFont($fontName,'', 10);
        $col = 0;
        $this->Cell(185, 5, "-------------------------------", 0, 0, 'R' );  
        $this->Ln(15);
    
        $this->SetFont($fontName,'B', 10); 
        $this->Cell(185, 5, "for ".$company['name'], 0, 0, 'R' );           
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
            $this->Cell(0,10,"Page " . $this->PageNo() . "/{nb}", 0, 0,'R');
        }
     }      
}