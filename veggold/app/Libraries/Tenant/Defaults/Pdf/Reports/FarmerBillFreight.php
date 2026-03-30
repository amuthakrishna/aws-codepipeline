<?php namespace App\Libraries\Tenant\Defaults\Pdf\Reports;

use App;

use App\Libraries\AppUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class FarmerBillFreight extends PDFview
{

	function header()
	{
        $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\ReportCommonHeaderFooter";
        $cls = App::make($class_name);  
        $cls->header($this);

        $filter = $this->filter;

		$fontName = "ARIAL";

		$this->SetFont($fontName,'B',12);						
		$this->Cell(0,0,utf8_decode("Farmer Bill Freight Enquiry"), 0, 0, 'L');
		$this->ln(4);

        $this->SetFont($fontName,'',9);

        $search_data = "";

        if(!empty($filter['report_for']))
        {
            $search_data .= 'Report for : ' .$filter['report_for'].","; 
        }


        if(!empty($filter['farmer_no_from']) &&  !empty($filter['farmer_no_to']))
        {
            
           $search_data .= 'No : ' .$filter['farmer_no_from']. " - ".$filter['farmer_no_to'].",";
           
        }elseif(!empty($filter['farmer_no_from']))
        {
            $search_data .= 'No : ' .$filter['farmer_no_from'].","; 
        }
        elseif(!empty($filter['farmer_no_to']))
        {
            $search_data .= 'No : ' .$filter['farmer_no_to'].","; 
        }
    

        if(!empty($filter['farmer_date_from']) && !empty($filter['farmer_date_to']))
        {
             
            $search_data .= 'date : ' .(date('d-m-Y', strtotime($filter['farmer_date_from']))). " - ".(date('d-m-Y', strtotime($filter['farmer_date_to'])).",");
           
        }elseif(!empty($filter['farmer_date_from']))
        {
            $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['farmer_date_from'])).","); 
        }
        elseif(!empty($filter['farmer_date_to']))
        {
            $search_data .=  'Date : ' .(date('d-m-Y', strtotime($filter['farmer_date_to'])).","); 
        }

        if(!empty($filter['farmer_ledger']['name']))
        {
            $search_data .=   'Farmer : ' .$filter['farmer_ledger']['name'].",";
        }

        if(!empty($filter['cash_credit_type']['name']))
        {
            $search_data .=  'Type : ' .$filter['cash_credit_type']['name'].",";
        }

        if(!empty($filter['bill_group']['name']))
        {
            $search_data .=  'Bill Group : ' .$filter['bill_group']['name'].",";
        }

        /*$this->Cell(0,0, $search_data, 0, 0, 'L' ); */

        $search_data = rtrim($search_data,',');

        if(!empty($search_data))
        {
            $this->Cell(0,0, $search_data.'.', 0, 0, 'L' );
        }

        $this->ln(5);

        $rsGeneralSettings = $this->rsGeneralSettings;

            if($rsGeneralSettings['show_cooly_farmer_freight_enquiry'] == 1)
            {
                $this->SetFont($fontName,'',9);

                $this->field_title = array('S.No', 'No', 'Date', 'Farmer', 'Freight', 'Cooly', 'Nett');
                $this->field_position = array('L', 'L', 'L', 'L', 'R', 'R', 'R'); //field position       
                $this->field_width = array(20, 20, 25, 50, 25, 25, 25);
            }
            else{
                $this->SetFont($fontName,'',9);

                $this->field_title = array('S.No', 'No', 'Date', 'Farmer', 'Freight', 'Nett');
                $this->field_position = array('L', 'L', 'L', 'L', 'R', 'R'); //field position       
                $this->field_width = array(20, 20, 30, 60, 30, 30);
            }


		$this->print_field_header();
	}

	private function print_field_header() //Width array
	{
		$y_pos = $this->y;
		$this->SetDrawColor(0,0,0);
		$this->SetLineWidth(0.2);
		$this->Line(200,$y_pos,10,$y_pos);
		$this->ln(1);
        foreach($this->field_title as $key=>$value)
        {
            $this->Cell($this->field_width[$key], 8, $value, 0, 0, $this->field_position[$key]);
        }
        $this->ln(8);

		$y_pos = $this->y;
		$this->SetDrawColor(0,0,0);
		$this->SetLineWidth(0.2);
		$this->Line(200,$y_pos,10,$y_pos);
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
		$index = 1;
        foreach ($rs as $key=>$value) 
        {
            $col = 0;
            $rec_value = $index; //S.No
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $sno = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['farmer_bill_id'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $farmer_bill_id = explode("\n", $rec_value);

            $col++;
            $rec_value = date('d-m-Y', strtotime($value['farmer_date'])); 
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $farmer_date = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['farmer_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $farmer_name = explode("\n", $rec_value);


            $col++;
            $rec_value = $value['freight_value'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $freight_value = explode("\n", $rec_value);

            if($rsGeneralSettings['show_cooly_farmer_freight_enquiry'] == 1)
            {
                $col++;
                $rec_value = $value['colly_value'];
                $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
                $colly_value = explode("\n", $rec_value);
            }

            $col++;
            $rec_value = $value['nett_amount'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $nett_amount = explode("\n", $rec_value);

            if($rsGeneralSettings['show_cooly_farmer_freight_enquiry'] == 1)
            {
                $data[] = array("sno"=>$sno, "farmer_bill_id"=>$farmer_bill_id, "farmer_date"=>$farmer_date, "farmer_name"=>$farmer_name, "freight_value"=>$freight_value, "colly_value"=>$colly_value, "nett_amount"=>$nett_amount);
                $index++;
            } else
            {
                $data[] = array("sno"=>$sno, "farmer_bill_id"=>$farmer_bill_id, "farmer_date"=>$farmer_date, "farmer_name"=>$farmer_name, "freight_value"=>$freight_value, "nett_amount"=>$nett_amount);
                $index++; 
            }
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
                $this->Cell($this->field_width[$col],5,isset($tmp_value['farmer_bill_id'][$i]) ? $tmp_value['farmer_bill_id'][$i] : '', 0, 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['farmer_date'][$i]) ? $tmp_value['farmer_date'][$i] : '', 0, 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['farmer_name'][$i]) ? $tmp_value['farmer_name'][$i] : '', 0, 0, $this->field_position[$col]);                      

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['freight_value'][$i]) ? $tmp_value['freight_value'][$i] : '', 0, 0, $this->field_position[$col]); 

                if($rsGeneralSettings['show_cooly_farmer_freight_enquiry'] == 1)
                {
                    $col++;
                    $this->Cell($this->field_width[$col],5,isset($tmp_value['colly_value'][$i]) ? $tmp_value['colly_value'][$i] : '', 0, 0, $this->field_position[$col]); 
                }

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['nett_amount'][$i]) ? $tmp_value['nett_amount'][$i] : '', 0, 0, $this->field_position[$col]); 


                $this->Ln(5);

                if(!array_key_exists("freight_value", $total_array)) $total_array['freight_value'] = 0;
                $total_array['freight_value'] += isset($tmp_value['freight_value'][$i]) ? $tmp_value['freight_value'][$i] : 0 ;

                if($rsGeneralSettings['show_cooly_farmer_freight_enquiry'] == 1)
                {
                    if(!array_key_exists("colly_value", $total_array)) $total_array['colly_value'] = 0;
                    $total_array['colly_value'] += isset($tmp_value['colly_value'][$i]) ? $tmp_value['colly_value'][$i] : 0 ;
                }

                if(!array_key_exists("nett_amount", $total_array)) $total_array['nett_amount'] = 0;
                $total_array['nett_amount'] += isset($tmp_value['nett_amount'][$i]) ? $tmp_value['nett_amount'][$i] : 0 ;
            }
        }   

        $this->Line(200, $this->y, 10, $this->y);
        //$this->SetY($tmpYpos+2);

        if($rsGeneralSettings['show_cooly_farmer_freight_enquiry'] == 1)
        {
            $this->SetFont($fontName,'B',9); 
            $col = 0;
            $this->Cell(115,5, "Total", 0, 0, 'L' ); 

            $col++;
            $this->Cell(25,5, number_format($total_array['freight_value'], 2, ".", ""), 0, 0, 'R' ); 

            $col++;
            $this->Cell(25,5, number_format($total_array['colly_value'], 2, ".", ""), 0, 0, 'R' );

            $col++;
            $this->Cell(25,5, number_format($total_array['nett_amount'], 2, ".", ""), 0, 0, 'R' );       
        }
        else
        {
            $this->SetFont($fontName,'B',9); 
            $col = 0;
            $this->Cell(150,5, "Total", 0, 0, 'L' ); 

            $col++;
            $this->Cell(10,5, number_format($total_array['freight_value'], 2, ".", ""), 0, 0, 'R' ); 

            $col++;
            $this->Cell(30,5, number_format($total_array['nett_amount'], 2, ".", ""), 0, 0, 'R' );
        }         

        $this->Ln(5);
        $this->Line(200, $this->y, 10, $this->y);        
        return;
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