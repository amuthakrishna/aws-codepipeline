<?php namespace App\Libraries\Tenant\Practice_2\Pdf;

use App;

use App\Libraries\KmmUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class Ledger extends PDFview
{
	function header()
	{
        $this->ln(10);
  		// $class_name = "App\\Libraries\\Tenant\\Practice_2\\Pdf\\CommonHeaderFooter";
		// $cls = App::make($class_name);  
		// $cls->header($this);       
		$fontName = "ARIAL";
        $this->SetFont($fontName,'',12);
       
        
		$this->Cell(0,0,utf8_decode("Ledger List"), 0, 0, 'L');
		$this->ln(10);
		


		$fontName = "ARIAL";
        $this->SetFont($fontName,'',9);
		$this->field_title = array('S.No', 'Name', 'Regional Name');
        $this->field_position = array('L', 'L', 'L'); //field position		
		$this->field_width = array(15, 75, 150);

		$this->print_field_header();
		
		
	}

	private function print_field_header() //Width array
	{	
		
		

		$y_pos = $this->y;
		$this->SetDrawColor(0,0,0);
		$this->SetLineWidth(0.2);
		$this->Line(190,$y_pos,10,$y_pos);
		$this->ln(1);
        foreach($this->field_title as $key=>$value)
        {
            $this->Cell($this->field_width[$key], 8, $value, 0, 0, $this->field_position[$key]);
        }
        $this->ln(8);

		$y_pos = $this->y;
		$this->SetDrawColor(0,0,0);
		$this->SetLineWidth(0.2);
		$this->Line(190,$y_pos,10,$y_pos);
		$this->ln(1);        
         
	}

	public function body_content()
	{	
		$rs = $this->rs;
        $rsDetail = $this->rsDetail;

        $fontName = "ARIAL";

        $tmp1Ypos = $this->y;

        $tmp2Ypos = $this->y;

        $tmpYpos = $tmp2Ypos;
        if($tmp1Ypos > $tmp2Ypos)
        {
            $tmpYpos = $tmp1Ypos;
        }
        $this->SetY($tmpYpos);

    
        //$this->print_field_header();
        //$this->Ln();

        $total_array = array();
        $data = array();
        $index = 1;

        foreach ($rsDetail as $key=>$value) 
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
            $rec_value = iconv('UTF-8', 'windows-1252//TRANSLIT',$value['regional_name']);
            //$rec_value = $value['regional_name'];
            $nb=$this->WordWrap($rec_value, $this->field_width[$col], $this);
            $regional_name = explode("\n", $rec_value);

            

            $data[] = array("sno"=>$sno, "name"=>$name, "regional_name"=>$regional_name);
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
                                "name"=>isset($tmp_value['name'][$i]) ? $tmp_value['name'][$i] : '', 
                                "regional_name"=>isset($tmp_value['regional_name'][$i]) ? $tmp_value['regional_name'][$i] : '',); 

            }
        }   

        $totalRecords = count($rsList);
        $extraPrint = 0;
        foreach ($rsList as $value)
        {      
            
            $col = 0;

            $this->Cell($this->field_width[$col],5,$value['sno'], 0, 0, $this->field_position[$col] );   

            $col++;
            $this->Cell($this->field_width[$col],5,$value['name'], 0, 0, $this->field_position[$col]);  

            $this->AddFont('TSCu_SaiIndira','','TSCu_SaiIndira.php');
            $fontName = 'TSCu_SaiIndira';               
            $this->SetFont($fontName,'',8);

            $col++;
            $this->Cell($this->field_width[$col],5,$value['regional_name'], 0, 0, $this->field_position[$col]);  

            $this->Ln(5);

        }

        $this->Ln(5);

        // $this->Line(190, $this->y, 10, $this->y);
        // //$this->SetY($tmpYpos+2);

        // $this->SetFont($fontName,'B',9); 
        // $col = 0;
        // $this->Cell(130,5, "Total", 0, 0, 'L' ); 

        // $col++;
        // $this->Cell(25,5, number_format($total_array['amount'], 2, ".", ""), 0, 0, 'R' ); 

        // $col++;
        // $this->Cell(25,5, number_format($total_array['nett_amount'], 2, ".", ""), 0, 0, 'R' );         

        // $this->Ln(5);
        // $this->Line(190, $this->y, 10, $this->y);        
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
        $this->Cell(0,10,"Page " . $this->PageNo() . "/{nb}", 0, 0,'L');
    }    	
}