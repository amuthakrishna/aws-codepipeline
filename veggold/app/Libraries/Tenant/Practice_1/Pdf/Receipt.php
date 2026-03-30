<?php namespace App\Libraries\Tenant\Practice_1\Pdf;

use App;

use App\Libraries\KmmUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class Receipt extends PDFview
{
	function header()
	{
        $rsGeneralSettings = $this->rsGeneralSettings;
        
        if($rsGeneralSettings['with_space'] == 0)
        {
		
            $class_name = "App\\Libraries\\Tenant\\Practice_1\\Pdf\\CommonHeaderFooterCustom";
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

	function SetDash($black=null, $white=null)
    {
        if($black!==null)
            $s=sprintf('[%.3F %.3F] 0 d',$black*$this->k,$white*$this->k);
        else
            $s='[] 0 d';
        $this->_out($s);
    }

	public function body_content()
	{	
		$rs = $this->rs;
		$rsTenantDetails = $this->rsTenantDetails;

		$fontName = "ARIAL";

		$this->SetFont($fontName,'B',16);						
		$this->Cell(0,0,utf8_decode("RECEIPT"), 0, 0, 'C');
		$this->ln(10);

		$tmpYpos = $this->y;
		
		//Left Side Part
		$this->SetY($tmpYpos);

		$this->SetFont($fontName,'',10);
		$this->Cell(0,0,utf8_decode("From"), 0, 0);
		$this->SetX(30);
		$this->Cell(0,0,": ".utf8_decode($rs->from_ledger), 0, 0);
		$this->ln(6);

		$this->Cell(0,0,utf8_decode("To"), 0, 0);
		$this->SetX(30);
		$this->Cell(0,0,": ".utf8_decode($rs->to_ledger), 0, 0);
		$this->ln(6);

		$tmp1Ypos = $this->y;

		//Right Side Part
		$this->SetY($tmpYpos);
		$this->SetX(100);

		$this->SetFont($fontName,'',10);
		$this->Cell(0,0,utf8_decode("Receipt No"), 0, 0);
		$this->SetX(120);
		$this->SetFont($fontName,'B',10);
		$this->Cell(0,0,utf8_decode(":  " . $rs->id), 0, 0);
		$this->ln(6);

		$this->SetX(100);
		$this->SetFont($fontName,'',10);
		$this->Cell(0,0,utf8_decode("Date"), 0, 0);
		$this->SetX(120);
		$this->Cell(0,0,utf8_decode(":  " . date('d-m-Y', strtotime($rs->receipt_date))), 0, 0);
		$this->ln(6);

		$tmp2Ypos = $this->y;

		$tmpYpos = $tmp2Ypos;
		if($tmp1Ypos > $tmp2Ypos)
		{
			$tmpYpos = $tmp1Ypos;
		}
		$this->SetY($tmpYpos);

		$this->Line(140, $this->y, 10, $this->y);
		$this->ln(5);
		
		$this->SetX(50);
		$this->SetFont($fontName,'',10);
		$this->Cell(0,0,utf8_decode("Opening Balance"), 0, 0);
		$this->SetX(120);
		$this->Cell(0,0,utf8_decode($this->doCustomCrDrNumber($rs->closing_balance_from)), 0, 0, 'R' );
		$this->ln(6);

		$this->SetX(50);
		$this->SetFont($fontName,'',10);
		$this->Cell(0,0,utf8_decode(""), 0, 0);
		$this->SetX(120);
		$this->Cell(0,0,utf8_decode($rs->amount), 0, 0, 'R');
		$this->ln(6);

		$this->SetX(50);
		$this->SetFont($fontName,'',10);
		$this->Cell(0,0,utf8_decode(""), 0, 0);
		$this->SetX(120);
		$this->Cell(0,0,utf8_decode($rs->discount_amount), 0, 0, 'R');
		$this->ln(4);

		//$this->SetLineWidth(0.1);
		//$this->SetDash(1,1); //1mm on, 1mm off

		$this->Line(140, $this->y, 10, $this->y);
		$this->ln(3);

		$sum_of_amount = $rs->amount + $rs->discount_amount; 

		$this->SetX(50);
		$this->SetFont($fontName,'',10);
		$this->Cell(0,0,utf8_decode(""), 0, 0);
		$this->SetX(120);
		//$this->Cell(0,0,utf8_decode($sum_of_amount), 0, 0, 'R');
		$this->Cell(0,0, number_format($sum_of_amount, 2, ".", ""), 0, 0, 'R' ); 
		$this->ln(4);

		//$this->SetLineWidth(0.1);
		//$this->SetDash(1,1); //1mm on, 1mm off
		
		$this->Line(140, $this->y, 10, $this->y);
		$this->ln(3);

		$sum_of_closing_balance = $rs->closing_balance_from - $sum_of_amount; 

		$this->SetX(50);
		$this->SetFont($fontName,'',10);
		$this->Cell(0,0,utf8_decode("Closing Balance"), 0, 0);
		$this->SetX(120);
		$this->Cell(0,0,utf8_decode($this->doCustomCrDrNumber($sum_of_closing_balance)), 0, 0, 'R');
		$this->ln(6);

		$tmp1Ypos = $this->y;

		$this->ln(2);

		$this->Cell(30,4, "Amount in Words :",'',0,'C',0);   // empty cell with left,bottom, and right borders

		$amount_array = explode(".", number_format($sum_of_amount, 2, ".", ""));

		$amount_in_cash = trim($this->convert_digit_to_words($amount_array[0]));
		$amount_in_decimal_part = trim($this->convert_digit_to_words($amount_array[1]));
		
		$amount_in_words = (strlen(trim($amount_in_decimal_part))>0) ? ' And '.$amount_in_decimal_part . ' Paise Only' : ' Only';
		$amount_in_rupees = ucwords("Rupees ".($amount_in_cash) . ($amount_in_words));

		//$this->Cell(0,10,$amount_in_rupees,'',0,'L',0);

		$amount_words = $this->WordWrap($amount_in_rupees, 75);
		
		$this->MultiCell(0,4,$amount_words['text']);	


		$this->SetY($tmpYpos+2);

		$this->SetFont($fontName,'',8);
		$this->SetFont($fontName,'B',9);
		//$this->Cell(195,5,'For '.$rsTenantDetails->for_sign_name,'',0,'R',0);
		$this->ln(8);

		$this->SetFont($fontName,'',9);

		//$this->Cell(10,5,'E & O.E','',0,'L',0);
		$this->ln(15);
		//$this->Cell(70,5,'Subject to Coimbatore Jurisdication','',0,'L',0);
		$this->Cell(240,70,'Signature','',0,'C',0);
		//$this->Cell(55,5,'Authorised Person','',0,'R',0);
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

	function WordWrap(&$text, $maxwidth)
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