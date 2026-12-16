<?php
require('../fpdf186/fpdf.php');
require('../fpdf186/makefont/makefont.php');
require('../datos.php');

session_start();
$codigos = array();

$codigosOriginal = $_SESSION['codigos'];
//sacar lo que está adelante de *
foreach($codigosOriginal AS $val){
    $b = explode('*',$val);
    array_push($codigos,$b[1]);
}
//contar
$codigos = array_count_values($codigos);

$detalle = $_SESSION['listaRecibidos'];
foreach ($detalle as $key => $value) {

    $detalle = str_replace("*", " ", $detalle );
    // print_r($detalle);
}


$fecha =  getdate();

$encabezado1 = urldecode(caracteresLatinos('Departamento Técnico'));
$encabezado2 = urldecode(caracteresLatinos('Dardo Rocha 1172'));
$encabezado3 = '(1640) Acassuso-BsAs-Rep, Argentina';
$encabezado4 = 'Tel (011) 4793-0700 Fax:0800-555-1515';
$encabezado5 = 'IVA RESPONSABLE INSCRIPTO';

$nro = sprintf( '%08d', $_SESSION['remitoNro'] ).' ';

$nombreTaller = $_SESSION['taller'];

$cantidadGeneral = 5; //cantidad de tipo de herramientas distintas


$pdf = new FPDF('P','mm','A4');
$pdf->AddPage();
$pdf->SetFont('Arial','',9);


$pdf->Image('../../img/industrias_saladillo.png', 0, 6, -120);
$pdf->Cell(30);

$y = $pdf->GetY();
$x = $pdf->GetX();
$width = 60;
$pdf->MultiCell($width, 5, $encabezado1."\n".$encabezado2."\n".$encabezado3."\n".$encabezado4, 1, 'L', FALSE);
$pdf->SetXY($x + $width, $y);

$pdf->SetFont('Arial','B',18);
$pdf->Cell(20,20, 'X', 1, 0, "C");
$pdf->SetXY($x + $width, $y);

$pdf->MultiCell($width + 34, 20, $nro, 1, "R");

$pdf->Cell(30);

$pdf->SetFont('Arial','B',9);
$y = $pdf->GetY();
$x = $pdf->GetX();
$width = 60;
$pdf->MultiCell($width, 5, $encabezado5, 1, 'L', FALSE);
$pdf->SetXY($x + $width, $y);

$pdf->Multicell(20, 5, '.    ', 0, "C");
$pdf->SetXY($x + $width, $y);

$pdf->MultiCell($width + 34, 5, 'DOCUMENTO NO VALIDO COMO FACTURA', 1, "R");


$pdf->Cell(30);
$pdf->SetFont('Arial','B',14);
$pdf->MultiCell(154, 10, 'FECHA: '.$fecha['mday']."/".$fecha['mon']."/".$fecha['year'], 0, "R");

$pdf->Ln(10);

$pdf->SetFont('Arial', '', 12);
$pdf->Cell(30, 10, 'SR '.$nombreTaller);

$pdf->Ln(7);
$pdf->Cell(100, 10, 'SE HACEN ENTREGA PARA REPARACION LOS SIGUIENTES ARTICULOS');

$pdf->Ln(10);
$y = $pdf->GetY();
$x = $pdf->GetX();
$width = 145;
$pdf->SetFont('Arial','B',11);
$pdf->MultiCell($width, 10, 'DESCRIPCION', 1, 'C', FALSE);
$pdf->SetXY($x + $width, $y);
$pdf->MultiCell(40, 10, 'CANTIDAD', 1, 'C', FALSE);

foreach($codigos as $key => $value) {
    $y = $pdf->GetY();
    $x = $pdf->GetX();
    $width = 145;
    $pdf->SetFont('Arial','',11);
    $pdf->MultiCell($width, 7, $key , 1, 'L', FALSE);
    $pdf->SetXY($x + $width, $y);
    $pdf->MultiCell(40, 7, $value , 1, 'R', FALSE);
}

$pdf->Ln(10);
$pdf->SetFont('Arial','B',10);
$pdf->MultiCell(185, 7, 'DETALLE' , 1, 'L', FALSE);
foreach($detalle as $key => $value) {
    $y = $pdf->GetY();
    $x = $pdf->GetX();
    $width = 185;
    $pdf->SetFont('Arial','',10);
    
    // $pdf->MultiCell($width, 5, $key , 1, 'L', FALSE);
    // $pdf->SetXY($x + $width, $y);
    $pdf->MultiCell($width, 5, $value , 1, 'L', FALSE);
}


// $pdf->Output();
$pdf->Output('D', 'IndustriasSaladillo-remito.pdf');

?>