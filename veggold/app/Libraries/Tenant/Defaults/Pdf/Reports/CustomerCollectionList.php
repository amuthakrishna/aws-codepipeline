<?php namespace App\Libraries\Tenant\Defaults\Pdf\Reports;

use App;

use App\Libraries\KmmUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class CustomerCollectionList extends PDFview
{

	function header()
	{
        $class_name = "App\\Libraries\\Tenant\\Defaults\\Pdf\\Reports\\ReportCommonHeaderFooter";
        $cls = App::make($class_name);  
        $cls->header($this);

		$fontName = "ARIAL";

		$this->SetFont($fontName,'B',12);						
		$this->Cell(0,0,utf8_decode("Customer Collection List Enquiry"), 0, 0, 'L');
		$this->ln(4);

        $general_settings = $this->rsGeneralSettings;

		$this->SetFont($fontName,'',9);


		$this->field_title = array('S.no','Customer', 'Closing Balance');
        $this->field_position = array('L', 'L', 'R'); //field position		
		$this->field_width = array(30, 110, 50);

        if(!$general_settings['customer_collection_list']){
		  $this->print_field_header();
        }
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


    public function BasicTable($header, $data)
    {
        // Header

        $this->field_title = array('S.no','Customer', 'Closing Balance', 'Discount', 'Collection Amount');
        $this->field_position = array('L', 'C', 'R', 'C', 'C', 'C'); //field position , 'Signature' ,50     
        $this->field_width = array(10, 80, 30, 30, 30);
         foreach($this->field_title as $key=>$value)
        {
            $this->Cell($this->field_width[$key], 8, $value, 1, 0, $this->field_position[$key]);
        }

        $this->Ln();
        // Data
        $index = 1;
        $total = 0;
        foreach($data as $row)
        {   
                $this->Cell(10,6,$index,1,0);
                $this->Cell(80,6,$row['name'],1,0);
                $this->Cell(30,6,$row['cash_debit'],1,0,'R');
                $this->Cell(30,6,"",1,0);
                $this->Cell(30,6,"",1,0);
                //$this->Cell(50,6,"",1,0,'R');
                $this->Ln();
                $index++;
                $total += $row['cash_debit'];   
        }

        $fontName = "ARIAL";
        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(10,6, "", 1, 0, 'L' );
        $this->Cell(80,6, "Total", 1, 0, 'R' );
        $this->Cell(30,6, number_format($total, 2, ".", ""), 1, 0, 'R' );
        $this->Cell(30,6, "", 1, 0, 'L' );
        $this->Cell(30,6, "", 1, 0, 'L' );

        //$this->Cell(50,6,"",1,0,'R');
    }


	public function body_content()
	{	
		$rs = $this->rs;

        $general_settings = $this->rsGeneralSettings;
        
		$fontName = "ARIAL";

        if($general_settings['customer_collection_list']){

            $this->BasicTable($this->field_title,$rs);

        }else{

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
            $rec_value = $value['name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $name = explode("\n", $rec_value);

            $col++;
            $rec_value = $value['cash_debit'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $cash_debit = explode("\n", $rec_value);


            $data[] = array("sno"=>$sno, "name"=>$name, "cash_debit"=>$cash_debit);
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
                $this->Cell($this->field_width[$col],5,isset($tmp_value['name'][$i]) ? $tmp_value['name'][$i] : '', 0, 0, $this->field_position[$col]);   

                $col++;
                $this->Cell($this->field_width[$col],5,isset($tmp_value['cash_debit'][$i]) ? $tmp_value['cash_debit'][$i] : '', 0, 0, $this->field_position[$col]);
   
                $this->Ln(5);

                if(!array_key_exists("cash_debit", $total_array)) $total_array['cash_debit'] = 0;
                $total_array['cash_debit'] += isset($tmp_value['cash_debit'][$i]) ? $tmp_value['cash_debit'][$i] : 0;
            }
        }   

        $this->Line(200, $this->y, 10, $this->y);
       

        $this->SetFont($fontName,'B',9); 
        $col = 0;
        $this->Cell(140,5, "Total", 0, 0, 'L' );


        $col++;
        $this->Cell(50,5, number_format($total_array['cash_debit'], 2, ".", ""), 0, 0, 'R' );

          
  

        $this->Ln(5);
        $this->Line(200, $this->y, 10, $this->y); 
        return;

        }

		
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