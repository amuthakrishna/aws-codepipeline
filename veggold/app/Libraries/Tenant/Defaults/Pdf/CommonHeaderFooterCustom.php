<?php 

namespace App\Libraries\Tenant\Defaults\Pdf;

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
			$fpdf->setY(4);
			$fontName = "times";	
			$rsCompanyDetails= $fpdf->rsCompanyDetails;		 //Arial
			//$fpdf->SetFont($fontName,'',8);

			$fpdf->AddFont('mtcorsva','','mtcorsva.php');
			//$fpdf->SetFont('mtcorsva','',9);

			$fontName = "mtcorsva";
		
			$fontName = "times";			
			$fpdf->SetFont($fontName,'',14);
			$fpdf->Cell(0,0,utf8_decode($rsCompanyDetails->name), 0, 0, 'C');
			$fpdf->ln(5);

			$fpdf->SetFont($fontName,'',10);
			$fpdf->Cell(0,0,utf8_decode($rsCompanyDetails->address1), 0, 0, 'C');
			$fpdf->ln(5);

			$fpdf->SetFont($fontName,'',10);
			$fpdf->Cell(0,0,utf8_decode($rsCompanyDetails->address2), 0, 0, 'C');
			$fpdf->ln(5);

			$fpdf->SetFont($fontName,'',10);
			$fpdf->Cell(0,0,utf8_decode($rsCompanyDetails->address3), 0, 0, 'C');
			$fpdf->ln(6);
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