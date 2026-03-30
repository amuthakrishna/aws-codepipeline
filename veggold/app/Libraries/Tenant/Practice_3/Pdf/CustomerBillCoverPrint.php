<?php namespace App\Libraries\Tenant\Practice_3\Pdf;

use App;

use App\Libraries\KmmUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class CustomerBillCoverPrint extends PDFview
{
	function header(){
       

	}

	public function body_content()
	{	
		$rs = $this->rs;
		$rsTenantDetails = $this->rsTenantDetails;
		$rsDetail = $this->rsDetail;
        $company = $this->rsCompanyDetails;
		$rsCoverDetail = $this->rsCoverDetail;

		$color = $this->color;

		$fontName = "ARIAL";

		$this->SetY(5);
		$this->SetX(10);

		// $this->SetFillColor(228, 228, 228);
		// $this->Rect(10, $this->y, 170, 10, 'F');

		$this->SetFont($fontName,'B',10);
		if($color ==1)	
		{
		  $this->SetTextColor(255,0,0);//red
		  //$this->set_text_color(255,0,0);
		  $this->Cell(80,5, $company['name'],'LTRB',0,'C',0);
		}
		else
		  $this->Cell(80,5,$company['name'],'LTRB',0,'C',0);

		$this->ln(5);
		$this->SetX(10);
		$this->SetTextColor(0,0,0);//black
		$this->Cell(80,5,'Ph: '.$company['phone_no'],'LTRB',0,'C',0);
		$this->ln(5);
		$this->SetX(10);
		if($color ==1)	
		{
		  $this->SetTextColor(0,0,255);//blue
		  $this->Cell(80,5,$rs->customer_name,'LTRB',0,'C',0); 
		}
		else
		  $this->Cell(80,5,$rs->customer_name,'LTRB',0,'C',0);

		$this->ln(5);
		$this->SetX(10);
		if($color ==1)	
		{
		  $this->SetTextColor(0,128,0);//green
		  $this->Cell(80,5,date('d/m/Y', strtotime($rs->customer_date)),'LTRB',0,'C',0);
		}
		else
		$this->Cell(80,5,date('d/m/Y', strtotime($rs->customer_date)),'LTRB',0,'C',0);					
		$this->ln(10);

		$this->SetTextColor(0,0,0);//black

		$this->SetX(30);
		$this->SetFont($fontName,'B',10);
		$this->Cell(10,0,utf8_decode("Item"), 0, 0, 'C');
		$this->SetX(65);
		$this->Cell(10,0,utf8_decode("Full"), 0, 0, 'C');
		$this->SetX(78);
		$this->Cell(10,0,utf8_decode("Half"), 0, 0, 'C');
		$this->ln(5);

		$this->SetFont($fontName,'',10);

		foreach($rsDetail as $data)
	    {
	    	$this->SetTextColor(0,0,0);//black
	    	$this->SetX(10);
	    	$this->Cell(50,5, $data['item_name'],'LTRB',0,'C',0);
	    	$this->SetX(60);
	    	if($color ==1)
	    	{
	    	  $this->SetTextColor(255,0,0);//red
	    	  $this->Cell(15,5, $data['full'],'TRB',0,'R',0);
	    	}
	    	else
	    	  $this->Cell(15,5, $data['full'],'TRB',0,'R',0);
	    	
	    	$this->SetX(75);
	    	if($color ==1)
	    	{
	    	  $this->SetTextColor(0,128,0);//red
	    	  $this->Cell(15,5, $data['full'],'TRB',0,'R',0);
	    	}
	    	else
	    	  $this->Cell(15,5, $data['half'],'TRB',0,'R',0);

	    	$this->ln(5);
	    }

		$this->ln(10);
        $this->SetTextColor(0,0,0);//black
        $this->SetX(10);
		$this->Cell(10,5,'Lemo','LTRB',0,'C',0);   // empty cell with left,top, and right borders
		$this->Cell(10,5,'Thar','LTRB',0,'C',0);   // empty cell with left,top, and right borders
		$this->Cell(10,5,'Box','LTRB',0,'C',0);   // empty cell with left,top, and right borders
		$this->Cell(10,5,'B.O.','LTRB',0,'C',0);   // empty cell with left,top, and right borders
		$this->Cell(10,5,'Full','LTRB',0,'L',0);   // empty cell with left,top, and right borders
		$this->Cell(10,5,'Half','LTRB',0,'L',0); 
		$this->Cell(20,5,'Lorry freight','LTRB',0,'L',0);
		$this->ln(5);

		$total_lemon = 0;
		$total_thar  = 0;
		$total_box   = 0;
		$total_bo    = 0;
		$total_full  = 0;
		$total_half  = 0;
		$total_lorry_fright  = 0;

		foreach($rsCoverDetail as $data)
		{
            if($data['name'] == 'Lemon')
            {
		      $total_lemon += $data['bags'];
		      $total_lorry_fright += $data['value'];
            }
		    if($data['name'] == 'Thar')
		    {
		      $total_thar += $data['bags'];
		      $total_lorry_fright += $data['value'];
		    }
		    if($data['name'] == 'Box')
		    {
		      $total_box += $data['bags'];
		      $total_lorry_fright += $data['value'];
		    }
		    if($data['name'] == 'B.O.')
		    {
		      $total_bo += $data['bags'];
		      $total_lorry_fright += $data['value'];
		    }
		    if($data['name'] == 'Full')
		    {
		      $total_full += $data['bags'];
		      $total_lorry_fright += $data['value'];
		    }
		    if($data['name'] == 'Half')
		    {
		      $total_half += $data['bags'];
		      $total_lorry_fright += $data['value'];
		    }

		}

		if($color ==1)
		   $this->SetTextColor(0,0,255);
		else
		   $this->SetTextColor(0,0,0);//black

		$this->SetX(10);
		$this->Cell(10,5,$total_lemon,'LTRB',0,'C',0);   // empty cell with left,top, and right borders
		$this->Cell(10,5,$total_thar,'LTRB',0,'C',0);   // empty cell with left,top, and right borders
		$this->Cell(10,5,$total_box,'LTRB',0,'C',0);   // empty cell with left,top, and right borders
		$this->Cell(10,5,$total_bo,'LTRB',0,'C',0);   // empty cell with left,top, and right borders
		$this->Cell(10,5,$total_full,'LTRB',0,'C',0);   // empty cell with left,top, and right borders
		$this->Cell(10,5,$total_half,'LTRB',0,'C',0); 
		$this->Cell(20,5,number_format($total_lorry_fright, 2, ".", ""),'LTRB',0,'C',0);
 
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
        
    }    	
}