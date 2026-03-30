<?php 

namespace App\Libraries\Tenant\Defaults\Pdf\Reports;

use App\Libraries\Utils;
use App\Libraries\KmmUtils;

use App\Libraries\Tenant\PDFview;

class ReportCommonHeaderFooter 
{
	public function __construct()
	{
//		parent::__construct();
	}

	public function header($fpdf)
	{
		$rsTenantDetails = $fpdf->rsTenantDetails;
		$fontName = "ARIAL";
		$fpdf->SetFont($fontName,'B',14);						
		$fpdf->Cell(0,0,utf8_decode($rsTenantDetails->report_general_header), 0, 0, 'L');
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