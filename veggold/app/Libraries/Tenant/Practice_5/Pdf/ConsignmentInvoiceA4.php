<?php namespace App\Libraries\Tenant\Practice_5\Pdf;

use App;

use App\Libraries\KmmUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class ConsignmentInvoiceA4 extends PDFview
{
    function header()
    {
        $this->ln(5);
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
    $this->SetFont($fontName,'B',14); 

    $this->field_title = array('Product', 'Bags', 'Weight', 'Rate', 'Debit', 'Credit');
    $this->field_position = array('L', 'C', 'R', 'R',  'R',  'R'); //field position    
    $this->field_width = array(80, 15, 22, 19, 28, 28);

        $y_pos = $this->y;
        $this->SetDrawColor(0,0,0);
        $this->SetLineWidth(0.2);
        //$this->Line(140,$y_pos,5,$y_pos);
        $this->ln(1);
        foreach($this->field_title as $key=>$value)
        {
            $this->Cell($this->field_width[$key], 7, $value, 'LTRB', 0,'C');
        }
        $this->ln();

        $y_pos = $this->y;
        $this->SetDrawColor(0,0,0);
        $this->SetLineWidth(0.2);
        //$this->Line(140,$y_pos,5,$y_pos);
       // $this->ln(1);        
    $this->SetFont($fontName,'',12);   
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

        $this->SetFont($fontName,'B',16); 
        $this->Cell(0,0,'Bill','',0,'C',0);
        $this->ln(7);

        $tmpYpos = $this->y;
        
        //Left Side Part
        $this->SetY($tmpYpos);
        $this->SetFont($fontName,'B',12);
        $this->Cell(20,7,'Bill No', 'LTRB', 0, "L");
        $this->ln(7);
        $this->Cell(20,7,'Date', 'LTRB', 0, "L");
        $this->ln(7);
        $this->Cell(20,7,'Lorry No', 'LTRB', 0, "L");
        $this->ln(7);
        $this->SetFont($fontName,'',12);
        $this->Cell(80,7,'Lorry Arrival Date : '.utf8_decode(date('d/m/Y', strtotime($rs->farmer_date))), 'LTRB', 0, "L");
        $this->ln(7);
        $this->Cell(80,7,'Consignment Invoice No : '.$rs->transaction_id, 'LTRB', 0, "L");
        $this->ln(7);

        $this->SetY($tmpYpos);
        $this->SetX(28);
        $this->SetFont($fontName,'',12);
        $this->Cell(60,7,$rs->bill_no, 'LTRB', 0, "L");
        $this->ln(7);
        $this->SetX(28);
        $this->Cell(60,7,utf8_decode(date('d/m/Y', strtotime($rs->consignment_date))),'LTRB', 0, "L");
        $this->ln(7);
        $this->SetX(28);
        $this->Cell(60,7,$rs->lorry_no, 'LTRB', 0, "L");
        $this->ln(7);

        $this->SetY($tmpYpos);
        $this->SetX(88);
        $this->SetFont($fontName,'B',12);
        $this->Cell(112,7,'Supplier Name && Address', 'LTRB', 0, "L");
        $this->ln(7);
        $this->SetX(88);
        $this->SetFont($fontName,'B',12);
        $farmer_ledger = isset($rs->farmer_ledger) ? $rs->farmer_ledger : '';
        $this->Cell(112,7,$farmer_ledger, 'LTRB', 0, "L");
        $this->ln(7);
        $this->SetX(88);
        $this->SetFont($fontName,'',12);
        $this->Cell(112,7,$rs->address1, 'LTRB', 0, "L");
        $this->ln(7);
        $this->SetX(88);
        $this->Cell(112,7,$rs->address2, 'LTRB', 0, "L");
        $this->ln(7);
        $this->SetX(88);
        $this->Cell(112,7,$rs->farmer_place, 'LTRB', 0, "L");
        $this->ln(7);

        $this->ln(7);

        $tmp2Ypos = $this->y;
        $this->SetY($tmp2Ypos);

    
        $this->print_field_header();
        //$this->Ln();
        $this->SetFont($fontName,'',12);
        $total_array = array();
        $data = array();
        $index = 1;
        foreach ($rsDet as $key=>$value) 
        {

            $col =0;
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
            $rec_value = $value['rate'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $rate = explode("\n", $rec_value);
            
            $col++;
            $rec_value = "";
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $debit = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['total'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $credit = explode("\n", $rec_value);

 
            $data[] = array("item_name"=>$item_name,  "no"=>$no,  "weight"=>$weight, "rate"=>$rate,  "debit"=>$debit,"credit"=>$credit);                
            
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

                                "debit"=>isset($tmp_value['debit'][$i]) ? $tmp_value['debit'][$i] : '',

                                "credit"=>isset($tmp_value['credit'][$i]) ? $tmp_value['credit'][$i] : '' );  

                if(!array_key_exists("no", $total_array)) $total_array['no'] = 0;
                $total_array['no'] += isset($tmp_value['no'][$i]) ? $tmp_value['no'][$i] : 0;

                if(!array_key_exists("weight", $total_array)) $total_array['weight'] = 0;
                $total_array['weight'] += isset($tmp_value['weight'][$i]) ? $tmp_value['weight'][$i] : 0; 

                if(!array_key_exists("credit", $total_array)) $total_array['credit'] = 0;
                $total_array['credit'] += isset($tmp_value['credit'][$i]) ? $tmp_value['credit'][$i] : 0;

            }
        }   

        $totalRecords = count($rsList) + count($rsExpDetail) ;
 
        $totalList = count($rsList);

        $totalExepDetail = count($rsExpDetail) + 6 ;
        
        if($totalRecords >30)
            $total_row = 37;
        else if($totalRecords >20 && $totalRecords <30)
            $total_row = 29;
        else
            $total_row = 26;  

        $extraPrint = 0;
        
        $count =0;

        foreach ($rsList as $value)
        {   
            $col = 0;
            $this->Cell($this->field_width[$col],7,$value['item_name'], 'LTR', 0, $this->field_position[$col]);   

            $col++;
            $this->Cell($this->field_width[$col],7,$value['no'], 'LTR', 0, $this->field_position[$col]);    

            $col++;
            $this->Cell($this->field_width[$col],7,number_format($value['weight'], 3, ".", ""), 'LTR', 0, $this->field_position[$col]);  

            $col++;
            $this->Cell($this->field_width[$col],7,$value['rate'], 'LTR', 0, $this->field_position[$col]);

            $col++;
            $this->Cell($this->field_width[$col],7,$value['debit'], 'LTR', 0, $this->field_position[$col]); 
                                      

            $col++;
            $this->Cell($this->field_width[$col],7,$value['credit'], 'LTR', 0, $this->field_position[$col]); 

            $this->Ln(7);
            

            $totalRecords--;


            if($totalRecords > 25)
              $ypos = 260;
            else
              $ypos = 240;


            if($this->y > $ypos)
            { 
                  if($totalRecords >0 && $extraPrint < 2)
                  {
                    $extraPrint++;
                  } else {
                    if($totalRecords > 0)
                    {   
                        $this->SetY($this->y);
                        $total_row =35; 
                        $count =0;

                        //$this->Ln(2);
                        $this->Line(200, $this->y, 8, $this->y);
                        $this->Ln(2);
                        $this->Cell(180,5, "Continued...", 0, 0, 'R' ); 

                        $extraPrint = 0;

                        //$this->AddPage('P', array(145, 210));
                        $this->AddPage('P');
                        $this->SetMargins(8,0,8);//$this->SetMargins(5,0,5);

                        $rsGeneralSettings = $this->rsGeneralSettings;

                        if($rsGeneralSettings['with_space'] == 1)
                        {                    
                           $this->ln(10);
                        }
                        
                        $this->print_field_header();
                    }
                    else
                    {   $this->SetY(280);
                        
                        if($totalRecords == 0)
                        {
                          //$this->Ln(2);
                          $this->Line(200, $this->y, 8, $this->y);
                          $this->Ln(2);
                          $this->Cell(180,5, "Continued...", 0, 0, 'R' );    
                        }              
                        $this->ln($tmpYpos+10);
                        
                        $total_row =35;
                        $count =0;
         
                        $extraPrint = 0;

                        //$this->AddPage('P', array(145, 210));
                        $this->AddPage('P');
                        $this->SetMargins(8,0,8);//$this->SetMargins(5,0,5);

                        $rsGeneralSettings = $this->rsGeneralSettings;

                        if($rsGeneralSettings['with_space'] == 1)
                        {                    
                           $this->ln(10);
                        }
                        
                        $this->print_field_header();
                    }
                }
            }
           
           $count ++; 

           $total_row --;

            if($total_row < $totalExepDetail)
            {

                $this->SetY($this->y);
                $total_row =35; 
                $count =0;

                //$this->Ln(2);
                $this->Line(200, $this->y, 8, $this->y);
                $this->Ln(2);
                $this->Cell(180,5, "Continued...", 0, 0, 'R' ); 

                $extraPrint = 0;

                //$this->AddPage('P', array(145, 210));
                $this->AddPage('P');
                $this->SetMargins(8,0,8);//$this->SetMargins(5,0,5);

                $rsGeneralSettings = $this->rsGeneralSettings;

                if($rsGeneralSettings['with_space'] == 1)
                {                    
                   $this->ln(10);
                }
                
                $this->print_field_header();
            }
        }


        if($total_row > $totalExepDetail)
        {

            for($l=0;$l<($total_row - $totalExepDetail);$l++)
            {
                $col = 0;
                $this->Cell($this->field_width[$col],7,"", 'LTR', 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],7,"", 'LTR', 0, $this->field_position[$col]);    

                $col++;
                $this->Cell($this->field_width[$col],7,"", 'LTR', 0, $this->field_position[$col]);  

                $col++;
                $this->Cell($this->field_width[$col],7,"", 'LTR', 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],7,"", 'LTR', 0, $this->field_position[$col]); 
                                          

                $col++;
                $this->Cell($this->field_width[$col],7,"", 'LTR', 0, $this->field_position[$col]); 

                $this->Ln(7);

            }
 
 
            $this->SetFont($fontName,'B', 12); //8
            $col = 0;
            $this->Cell(80, 7, "Total", 'LTR', 0, 'R' ); 

            $col++;
            $this->Cell(15,7, number_format($total_array['no'], 0, ".", ""), 'LTR', 0, 'C' );

            $col++;
            $this->Cell(22,7, number_format($total_array['weight'], 3, ".", ""), 'LTR', 0, 'R' );

            $col++;
            $this->Cell(19,7, "", 'LTR', 0, 'R' );

            $col++;
            $this->Cell(28,7, "", 'LTR', 0, 'R' );

            $col++;
            $this->Cell(28,7, "", 'LTR', 0, 'R' );

            $this->Ln(7);
            
            $this->SetFont($fontName,'', 12); //8
            foreach($rsExpDetail as $data)
            {

                $col = 0;
                $this->Cell(80,7,"", 'LTR', 0, 'L'); 

                $col++;
                $this->Cell(56,7,$data['ledger_name'], 'LTR', 0,'L'); 

                $col++;
                $this->Cell(28,7,$data['amount'], 'LTR', 0, 'R'); 

                $col++;
                $this->Cell(28,7,"", 'LTR', 0, 'R'); 

                $this->Ln(7);

                if(!array_key_exists("debit", $total_array)) $total_array['debit'] = 0;
                $total_array['debit'] += isset($data['amount']) ? $data['amount'] : 0;

 
            }

            $this->SetFont($fontName,'B', 12); //8
            $col = 0;
            $this->Cell(136, 7, "Total", 'LTR', 0, 'R' ); 

            $col++;
            $this->Cell(28,7, number_format(isset($total_array['debit']) ? $total_array['debit'] : 0, 2, ".", ""), 'LTR', 0, 'R' );

            $col++;
            $this->Cell(28,7, number_format($total_array['credit'], 2, ".", ""), 'LTR', 0, 'R' );

            $this->Ln(7);

            $col = 0;
            $this->Cell(80, 7, "", 'LTR', 0, 'R' ); 

            $this->SetFont($fontName,'B', 13); //8
            $col++;
            $this->Cell(56,7, "Grand Total", 'LTR', 0, 'L' );

            $col++;
            $this->Cell(56,7, number_format($rs->nett_amount, 2, ".", ""), 'LTR', 0, 'R' );

            $this->Ln(7);

            $col++;
            $this->Cell(192,7, "", 'LTRB', 0, 'R' );

            $this->Ln(7);

            $col++;
            $this->Cell(192,7, "", 'LTRB', 0, 'R' );

            $this->Ln(7);

            $this->SetFont($fontName,'B', 12); //8

            $amount_array = explode(".", number_format($rs->nett_amount, 2, ".", ""));

            $amount_in_cash = trim($this->convert_digit_to_words($amount_array[0]));
            $amount_in_decimal_part = trim($this->convert_digit_to_words($amount_array[1]));
            
            $amount_in_words = (strlen(trim($amount_in_decimal_part))>0) ? ' And '.$amount_in_decimal_part . ' Paise Only' : ' Only';
            $amount_in_rupees = ucwords("Rupees ".($amount_in_cash) . ($amount_in_words));
           
            $col++;
            $this->Cell(192,7, $amount_in_rupees, 'LTRB', 0, 'L' );
            $this->Ln(7);
 
        }
        else
        {
            for($l=0;$l<$total_row;$l++)
            {
                $col = 0;
                $this->Cell($this->field_width[$col],7,"", 'LTR', 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],7,"", 'LTR', 0, $this->field_position[$col]);    

                $col++;
                $this->Cell($this->field_width[$col],7,"", 'LTR', 0, $this->field_position[$col]);  

                $col++;
                $this->Cell($this->field_width[$col],7,"", 'LTR', 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],7,"", 'LTR', 0, $this->field_position[$col]); 
                                          

                $col++;
                $this->Cell($this->field_width[$col],7,"", 'LTR', 0, $this->field_position[$col]); 

                $this->Ln(7);


            }

     }

        $this->Ln(10);
    
        $this->SetFont($fontName,'B', 12); 
        $this->Cell(185, 7, "for ".$company['name'].' - '.date("Y"), 0, 0, 'R' );           
        $this->ln(5);
    
                   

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
                $minus = '';
            if($no < 0) { $no = abs($no); $minus='Minus (-) ';}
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
                      return $minus.$words["$highno"]." ".$novalue." ".$this->convert_digit_to_words($remainno).$decimalstr;  //recursion
                  else {
                     $unit=$highno%10;
                     $ten =(int)($highno/10)*10;
                     return $minus.$words["$ten"]." ".$words["$unit"]." ".$novalue." ".$this->convert_digit_to_words($remainno
                     ).$decimalstr; //recursion
                   }
            }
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