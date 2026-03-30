<?php namespace App\Libraries\Tenant\Defaults\Pdf\Reports;

use App;

use App\Libraries\AppUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class WeighmentIssue extends PDFview
{

	function header()
	{
        $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\ReportCommonHeaderFooter";
        $cls = App::make($class_name);  
        $cls->header($this);

        $filter = $this->filter;

		$fontName = "ARIAL";

		$this->SetFont($fontName,'B',12);						
		$this->Cell(0,0,utf8_decode("Weighment Vs Farmer Bill"), 0, 0, 'L');
		$this->ln(4);

        $this->SetFont($fontName,'',9);

        $search_data = "";

        if(!empty($filter['sale_date_from']) && !empty($filter['sale_date_to']))
        {
            
           $search_data .= ' Date : ' .(date('d-m-Y', strtotime($filter['sale_date_from']))). " - ".(date('d-m-Y', strtotime($filter['sale_date_to'])).",");
           
        }elseif(!empty($filter['sale_date_from']))
        {
            $search_data .= ' Date : ' .(date('d-m-Y', strtotime($filter['sale_date_from'])).","); 
        }
        elseif(!empty($filter['sale_date_to']))
        {
            $search_data .= ' Date : ' .(date('d-m-Y', strtotime($filter['sale_date_to'])).","); 
        }

        if(!empty($filter['farmer_ledger']['name']))
        {
            
           $search_data .= ' Farmer : ' .$filter['farmer_ledger']['name'].",";
           
        }

        if(!empty($filter['item']['name']))
        {
            
           $search_data .= ' Item : ' .$filter['item']['name'].",";
        }

        /*$this->Cell(0,0, $search_data, 0, 0, 'L' ); */

        $search_data = rtrim($search_data,',');

        if(!empty($search_data))
        {
            $this->Cell(0,0, $search_data.'.', 0, 0, 'L' );
        }

        $this->ln(5);

		$this->SetFont($fontName,'',9);

		$this->field_title = array('S.No', 'Farmer', 'Item', 'Customer', 'Rec. Bags', 'Rec. Qty', 'Iss. Bags', 'Iss. Qty', 'Diff. Bags', 'Diff. Qty');
        $this->field_position = array('L', 'L', 'L', 'L', 'R', 'R', 'R', 'R', 'R', 'R'); //field position		
		$this->field_width = array(10, 30, 30, 70, 22, 22, 22, 22, 22, 22);

		$this->print_field_header();
	}

	private function print_field_header() //Width array
	{
		$y_pos = $this->y;
		$this->SetDrawColor(0,0,0);
		$this->SetLineWidth(0.2);
		$this->Line(282,$y_pos,10,$y_pos);
		$this->ln(1);
        foreach($this->field_title as $key=>$value)
        {
            $this->Cell($this->field_width[$key], 8, $value, 0, 0, $this->field_position[$key]);
        }
        $this->ln(8);

		$y_pos = $this->y;
		$this->SetDrawColor(0,0,0);
		$this->SetLineWidth(0.2);
		$this->Line(282,$y_pos,10,$y_pos);
		$this->ln(1);        
         
	}

	public function body_content()
	{	
		$rs = $this->rs;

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
            $rec_value = $value['farmer_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $farmer_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['item_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $item_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['customer_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $customer_name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['no'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $no = explode("\n", $rec_value);
            

            $col++;
            $rec_value = $value['qty'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $qty = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['customer_no'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $customer_no = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['act_qty'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $act_qty = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['difference_bags'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $difference_bags = explode("\n", $rec_value);  

            $col++;
            $rec_value = $value['difference_qty'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $difference_qty = explode("\n", $rec_value);            

            $data[] = array("sno"=>$sno, "farmer_name"=>$farmer_name, "item_name"=>$item_name, "customer_name"=>$customer_name, "no"=>$no, "qty"=>$qty, "customer_no"=>$customer_no, "act_qty"=>$act_qty, "difference_bags"=>$difference_bags, "difference_qty"=>$difference_qty);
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
                $col = 0;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['sno'][$i]) ? $tmp_value['sno'][$i] : '', 0, 0, $this->field_position[$col] );   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['farmer_name'][$i]) ? $tmp_value['farmer_name'][$i] : '', 0, 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['item_name'][$i]) ? $tmp_value['item_name'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['customer_name'][$i]) ? $tmp_value['customer_name'][$i] : '', 0, 0, $this->field_position[$col]);                         

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['no'][$i]) ? $tmp_value['no'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['qty'][$i]) ? $tmp_value['qty'][$i] : '', 0, 0, $this->field_position[$col]);                      

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['customer_no'][$i]) ? $tmp_value['customer_no'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['act_qty'][$i]) ? $tmp_value['act_qty'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['difference_bags'][$i]) ? $tmp_value['difference_bags'][$i] : '', 0, 0, $this->field_position[$col]);

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['difference_qty'][$i]) ? $tmp_value['difference_qty'][$i] : '', 0, 0, $this->field_position[$col]);

                $this->Ln(5);

                if(!array_key_exists("no", $total_array)) $total_array['no'] = 0;
                $total_array['no'] += isset($tmp_value['no'][$i]) ? $tmp_value['no'][$i] : 0 ;

                if(!array_key_exists("qty", $total_array)) $total_array['qty'] = 0;
                $total_array['qty'] += isset($tmp_value['qty'][$i]) ? $tmp_value['qty'][$i] : 0 ;

                if(!array_key_exists("customer_no", $total_array)) $total_array['customer_no'] = 0;
                $total_array['customer_no'] += isset($tmp_value['customer_no'][$i]) ? $tmp_value['customer_no'][$i] : 0 ;

                if(!array_key_exists("act_qty", $total_array)) $total_array['act_qty'] = 0;
                $total_array['act_qty'] += isset($tmp_value['act_qty'][$i]) ? $tmp_value['act_qty'][$i] : 0 ;

                if(!array_key_exists("difference_bags", $total_array)) $total_array['difference_bags'] = 0;
                $total_array['difference_bags'] += isset($tmp_value['difference_bags'][$i]) ? $tmp_value['difference_bags'][$i] : 0 ;

                if(!array_key_exists("difference_qty", $total_array)) $total_array['difference_qty'] = 0;
                $total_array['difference_qty'] += isset($tmp_value['difference_qty'][$i]) ? $tmp_value['difference_qty'][$i] : 0 ;

            }
        }   

        $this->Line(282, $this->y, 10, $this->y);
        //$this->SetY($tmpYpos+2);

        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(110,5, "Total", 0, 0, 'R' ); 

        $col++;
        $this->Cell(52,5, number_format($total_array['no']), 0, 0, 'R' );  

        $col++;
        $this->Cell(22,5, number_format($total_array['qty'], 2, ".", ""), 0, 0, 'R' );

        $col++;
        $this->Cell(22,5, number_format($total_array['customer_no']), 0, 0, 'R' );  

        $col++;
        $this->Cell(22,5, number_format($total_array['act_qty'], 2, ".", ""), 0, 0, 'R' );      

        $col++;
        $this->Cell(22,5, number_format($total_array['difference_bags']), 0, 0, 'R' );  

        $col++;
        $this->Cell(22,5, number_format($total_array['difference_qty'], 2, ".", ""), 0, 0, 'R' );          
 
        
        $this->Ln(5);
        $this->Line(282, $this->y, 10, $this->y);     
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