<?php 

namespace App\Libraries\Tenant\Practice_4\Pdf;

use App\Libraries\Utils;
use App\Libraries\KmmUtils;

use App\Libraries\Tenant\PDFview;

class CommonHeaderFooter 
{
	public function __construct()
	{
//		parent::__construct();
	}

	public function header($fpdf)
	{
			/***PDF HEADER***/	
			//$fpdf->ImagePDF(app_path().'/Libraries/Tenant/Practice_4/Images/logo.png',145,1,40,25);

			$fpdf->AddFont('mtcorsva','','mtcorsva.php');
			//$fpdf->SetFont('mtcorsva','',9);

			$fontName = "mtcorsva";
			$fpdf->SetFont($fontName,'',22);						
			$fpdf->Cell(0,0,utf8_decode(""), 0, 0, 'C');
			$fpdf->ln(10);
			
			$fpdf->SetFont($fontName,'',22);
			$fpdf->Cell(0,0,utf8_decode(""), 0, 0, 'C');
			$fpdf->ln(8);

			$fontName = "ARIAL";
			$fpdf->SetFont($fontName,'',10);						
			$fpdf->Cell(0,0,utf8_decode(""), 0, 0, 'C');
			$fpdf->ln(6);			

			$fpdf->Cell(0,0,utf8_decode(""), 0, 0, 'C');
			$fpdf->ln(6);			

			$fpdf->Cell(0,0,utf8_decode(""), 0, 0, 'C');
			$fpdf->ln(4);			
			
			$y_pos = $fpdf->y;
			$fpdf->SetDrawColor(0,0,0);
			$fpdf->SetLineWidth(0.2);
			$fpdf->Line(200,$y_pos,10,$y_pos);
			$fpdf->ln(8);

			//$fpdf->SetLeftMargin(15);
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