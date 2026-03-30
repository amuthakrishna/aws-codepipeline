<?php namespace App\Libraries\Tenant\Defaults\Pdf;

use App;

use App\Libraries\KmmUtils;

//use Anouar\Fpdf\PDFview;
use App\Libraries\Tenant\PDFview;

class AllLorryInvoice extends PDFview
{
	function header(){
       

	}

	public function body_content()
	{	
		$rs = $this->rs;
		$rsTenantDetails = $this->rsTenantDetails;
		$rsDetail = $this->rsDetail;
		$company = $this->rsCompanyDetails;
 
		$fontName = "ARIAL";

		$this->SetY(20);
		$this->SetX(10);

		$this->SetFont($fontName,'B',16);
		$this->Cell(0,5,$company['name'],0,0,'C',0);
		$this->ln(8);

		$this->SetFont($fontName,'B',16);
		$this->Cell(0,5,'INVOICE',0,0,'C',0);
		$this->ln(8);

		$count =0;
        $total_cooly_value =0;
		foreach($rs as $item)
		{
			if($count >=1)
			  $this->ln(8);

            $this->SetX(5);
			$this->SetFont($fontName,'B',12);
			$this->Cell(0,7,$item['agent_name'],'LRTB',0,'C',0);
			$this->ln();


			$this->SetFont($fontName,'B',12);
			$this->SetX(5);
			$this->Cell(70,7,'Lorry No - '.$item['lorry_no'],'LRTB',0,'L',0);
			$this->Cell(80,7,'Driver Name - '.$item['driver_name'],'LRTB',0,'L',0);
			$this->Cell(50,7,'Date - '.date('d-m-Y', strtotime($item['invoice_date'])),'LRTB',0,'L',0);
			$this->ln(15);
	 

			$this->SetTextColor(0,0,0);//black

			$this->SetX(75);
			$this->SetFont($fontName,'B',13);
			$this->Cell(20,7, "Lemon", 0, 0, 'C');
			$this->Cell(15,7, "Thar", 0, 0, 'C');
			$this->Cell(15,7, "Box", 0, 0, 'C');
			$this->Cell(15,7, "Bo", 0, 0, 'C');
			$this->Cell(15,7, "Full", 0, 0, 'C');
			$this->Cell(15,7, "Half", 0, 0, 'C');
			$this->Cell(35,7, "Total Amount", 0, 0, 'C');

			$this->ln(7);

			$this->SetFont($fontName,'B',12);

			$total_array = array();

			$record = $rsDetail[$count];
 
			foreach($record as $data)
		    {
		    	
               if($item['id'] ==$data['invoice_id'])
               {

			    	$this->SetTextColor(0,0,0);//black
			    	$this->SetX(5);
			    	$this->Cell(70,7, $data['name'],'LTRB',0,'L',0);
			    	$this->Cell(20,7, $data['lemon'],'TRB',0,'R',0);
			    	$this->Cell(15,7, $data['thar'],'TRB',0,'R',0);
			    	$this->Cell(15,7, $data['box'],'TRB',0,'R',0);
			    	$this->Cell(15,7, $data['bo'],'TRB',0,'R',0);
			    	$this->Cell(15,7, $data['full'],'TRB',0,'R',0);
			    	$this->Cell(15,7, $data['half'],'TRB',0,'R',0);
			    	$this->Cell(35,7, $data['total_amount'],'TRB',0,'R',0);

			    	if(!array_key_exists("lemon", $total_array)) $total_array['lemon'] = 0;
		            $total_array['lemon'] += isset($data['lemon']) ? $data['lemon'] : 0;

		            if(!array_key_exists("thar", $total_array)) $total_array['thar'] = 0;
		            $total_array['thar'] += isset($data['thar']) ? $data['thar'] : 0; 

		            if(!array_key_exists("box", $total_array)) $total_array['box'] = 0;
		            $total_array['box'] += isset($data['box']) ? $data['box'] : 0;

		            if(!array_key_exists("bo", $total_array)) $total_array['bo'] = 0;
		            $total_array['bo'] += isset($data['bo']) ? $data['bo'] : 0;

		            if(!array_key_exists("full", $total_array)) $total_array['full'] = 0;
		            $total_array['full'] += isset($data['full']) ? $data['full'] : 0;

		            if(!array_key_exists("half", $total_array)) $total_array['half'] = 0;
		            $total_array['half'] += isset($data['half']) ? $data['half'] : 0;

		            if(!array_key_exists("total_amount", $total_array)) $total_array['total_amount'] = 0;
		            $total_array['total_amount'] += isset($data['total_amount']) ? $data['total_amount'] : 0;
			 
			    	$this->ln(7);
			    }
		     }

				$this->ln(8);
                if(isset($total_array))
                {
               
			        $this->SetX(5);
					$this->Cell(70,7,'Total','LTRB',0,'L',0);   // empty cell with left,top, and right borders
					$this->Cell(20,7,$total_array['lemon'],'LTRB',0,'R',0);   // empty cell with left,top, and right borders
					$this->Cell(15,7,$total_array['thar'],'LTRB',0,'R',0);   // empty cell with left,top, and right borders
					$this->Cell(15,7,$total_array['box'],'LTRB',0,'R',0);   // empty cell with left,top, and right borders
					$this->Cell(15,7,$total_array['bo'],'LTRB',0,'R',0);   // empty cell with left,top, and right borders
					$this->Cell(15,7,$total_array['full'],'LTRB',0,'R',0);   // empty cell with left,top, and right borders
					$this->Cell(15,7,$total_array['half'],'LTRB',0,'R',0); 
					$this->Cell(35,7,number_format($total_array['total_amount'],2,'.',""),'LTRB',0,'R',0);
					$this->ln(7);
				}

				// if($item['cooly'] >0)
				// { 
				//    $this->SetX(5);  
				//    $this->Cell(165,7,'Loading Cooly','LTRB',0,'L',0);	
				//    $this->Cell(35,7,number_format($item['cooly'],2,'.',""),'LTRB',0,'R',0);
				// }

				$total_cooly_value += isset($item['cooly']) ? $item['cooly'] : 0;

				$count ++;

				$this->ln(7);
		}

		if($total_cooly_value >0)
		{ 
		   $this->SetX(5);  
		   $this->Cell(165,7,'Loading Cooly','LTRB',0,'L',0);	
		   $this->Cell(35,7,number_format($total_cooly_value,2,'.',""),'LTRB',0,'R',0);
		}


		// $total_lemon = 0;
		// $total_thar  = 0;
		// $total_box   = 0;
		// $total_bo    = 0;
		// $total_full  = 0;
		// $total_half  = 0;
		// $total_lorry_fright  = 0;

		// foreach($rsCoverDetail as $data)
		// {
        //     if($data['name'] == 'Lemon')
        //     {
		//       $total_lemon += $data['bags'];
		//       $total_lorry_fright += $data['value'];
        //     }
		//     if($data['name'] == 'Thar')
		//     {
		//       $total_thar += $data['bags'];
		//       $total_lorry_fright += $data['value'];
		//     }
		//     if($data['name'] == 'Box')
		//     {
		//       $total_box += $data['bags'];
		//       $total_lorry_fright += $data['value'];
		//     }
		//     if($data['name'] == 'B.O.')
		//     {
		//       $total_bo += $data['bags'];
		//       $total_lorry_fright += $data['value'];
		//     }
		//     if($data['name'] == 'Full')
		//     {
		//       $total_full += $data['bags'];
		//       $total_lorry_fright += $data['value'];
		//     }
		//     if($data['name'] == 'Half')
		//     {
		//       $total_half += $data['bags'];
		//       $total_lorry_fright += $data['value'];
		//     }

		// }

		// if($color ==1)
		//    $this->SetTextColor(0,0,255);
		// else
		//    $this->SetTextColor(0,0,0);//black

		// $this->SetX(10);
		// $this->Cell(10,5,$total_lemon,'LTRB',0,'C',0);   // empty cell with left,top, and right borders
		// $this->Cell(10,5,$total_thar,'LTRB',0,'C',0);   // empty cell with left,top, and right borders
		// $this->Cell(10,5,$total_box,'LTRB',0,'C',0);   // empty cell with left,top, and right borders
		// $this->Cell(10,5,$total_bo,'LTRB',0,'C',0);   // empty cell with left,top, and right borders
		// $this->Cell(10,5,$total_full,'LTRB',0,'C',0);   // empty cell with left,top, and right borders
		// $this->Cell(10,5,$total_half,'LTRB',0,'C',0); 
		// $this->Cell(20,5,number_format($total_lorry_fright, 2, ".", ""),'LTRB',0,'C',0);
 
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