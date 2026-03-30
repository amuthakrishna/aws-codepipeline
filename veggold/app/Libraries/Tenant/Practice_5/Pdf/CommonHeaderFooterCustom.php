<?php 

namespace App\Libraries\Tenant\Practice_5\Pdf;

use App\Libraries\Utils;
use App\Libraries\KmmUtils;

use App\Libraries\Tenant\PDFview;

class CommonHeaderFooterCustom
{
	public function __construct()
	{
//		parent::__construct();
	}

	public function header($fpdf)
	{
			$fpdf->setY(10);
			$fontName = "times";			 //Arial
			//$fpdf->SetFont($fontName,'',8);
			$rsCompanyDetails= $fpdf->rsCompanyDetails;		 //Arial

			$fpdf->AddFont('mtcorsva','','mtcorsva.php');
			//$fpdf->SetFont('mtcorsva','',9);

			$fontName = "mtcorsva";
		
			$fontName = "times";			
			$fpdf->SetFont($fontName,'B',14);
			$fpdf->Cell(0,0,utf8_decode($rsCompanyDetails->name), 0, 0, 'C');
			$fpdf->ln(5);

             $fpdf->SetFont($fontName,'',14);
             $address_line1 = "";
             $address_line2 = "";
             $phone ="Ph.: ";
			if($rsCompanyDetails->address1 !=null)
			 $address_line1 = $address_line1.$rsCompanyDetails->address1;
			if($rsCompanyDetails->address2 !=null)
			{  
			    if($address_line1 !="")$address_line1 = $address_line1.', ';
			    
			     $address_line1 = $address_line1.$rsCompanyDetails->address2.', ';
			}
			
			if($rsCompanyDetails->address3 !=null)
			{
			  $address_line2 = $address_line2.$rsCompanyDetails->address3;
			}
			if($rsCompanyDetails->place !=null)
			{
				 if($address_line2 !="")$address_line2 = $address_line2.', ';
			    
			     $address_line2 = $address_line2.$rsCompanyDetails->place.', ';
			}

			if($rsCompanyDetails->phone_no !=null)
			    $phone = $phone.$rsCompanyDetails->phone_no;
			if($rsCompanyDetails->mobile_no !=null)
			{
			   if($phone !="")$phone = $phone.', ';
			   
			    $phone = $phone.$rsCompanyDetails->mobile_no;
			}

			$fpdf->SetFont($fontName,'',10);
			$fpdf->Cell(0,0,utf8_decode($address_line1), 0, 0, 'C');
			$fpdf->ln(5);

			$fpdf->SetFont($fontName,'',10);
			$fpdf->Cell(0,0,utf8_decode($address_line2), 0, 0, 'C');
			$fpdf->ln(5);

			$fpdf->SetFont($fontName,'',10);
			$fpdf->Cell(0,0,utf8_decode($phone), 0, 0, 'C');
			$fpdf->ln(8);


	}

	function Footer1($fpdf)
	{
		$fpdf->SetY(-8);
		$fpdf->SetFont('TIMES','',11);
		$fpdf->SetTextColor(100, 100, 100);
		//$pdf->SetFont('Verdana','',8);
		$fpdf->SetFillColor(100, 100, 100);
		
		//$fpdf->Cell(0,8, utf8_decode('Copyright © 2004').' - '.date('Y'),0,0,'L');
		
		$fpdf->SetX(115);
		//$fpdf->Cell(0,8,'Page '.$fpdf->PageNo().' of '.$fpdf->AliasNbPages,0,0,'R');
		$fpdf->Cell(0,8,'Page '.$fpdf->PageNo(),0,0,'R');
		$fpdf->ln(4);	
		
		// Print centered page number
		
		$fpdf->AliasNbPages();
	}

	function TableHeader($fpdf)
	{
	}
}