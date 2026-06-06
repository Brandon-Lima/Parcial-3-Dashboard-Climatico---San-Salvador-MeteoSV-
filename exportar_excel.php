<?php

require_once 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

$input = json_decode(file_get_contents('php://input'), true);
$datos = $input['datos'] ?? [];

if (empty($datos)) {
    http_response_code(400);
    exit('No hay datos para exportar');
}

date_default_timezone_set('America/El_Salvador');
$fechaReporte = date('d/m/Y H:i:s');
$count = count($datos);

// Calcular estadísticas
$temps  = array_column($datos, 'temp');
$hums   = array_column($datos, 'humedad');
$winds  = array_column($datos, 'viento');

$tMax = max($temps);
$tMin = min($temps);
$tAvg = round(array_sum($temps) / $count, 1);
$hAvg = round(array_sum($hums)  / $count, 1);
$wAvg = round(array_sum($winds) / $count, 1);

// ==========================================
// SPREADSHEET
// ==========================================
$spreadsheet = new Spreadsheet();
$spreadsheet->getProperties()
    ->setTitle('Reporte Climático El Salvador')
    ->setSubject('Datos Meteorológicos')
    ->setDescription('Reporte generado por MeteoSV Dashboard')
    ->setCreator('MeteoSV');

// ==========================================
// HOJA 1: DATOS HORARIOS
// ==========================================
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Datos Horarios');

// --- TÍTULO ---
$sheet->setCellValue('A1', 'REPORTE CLIMÁTICO — SAN SALVADOR, EL SALVADOR');
$sheet->mergeCells('A1:E1');
$sheet->getStyle('A1')->applyFromArray([
    'font'      => ['bold'=>true,'size'=>14,'color'=>['argb'=>'FF0369A1'],'name'=>'Calibri'],
    'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
    'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['argb'=>'FFEFF6FF']],
]);
$sheet->getRowDimension(1)->setRowHeight(30);

$sheet->setCellValue('A2', "Generado: $fechaReporte  |  Fuente: Open-Meteo API");
$sheet->mergeCells('A2:E2');
$sheet->getStyle('A2')->applyFromArray([
    'font'      => ['italic'=>true,'size'=>9,'color'=>['argb'=>'FF64748B']],
    'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER],
]);

$sheet->getRowDimension(3)->setRowHeight(5); // espacio

// --- CABECERA TABLA ---
$headers = ['Hora','Temperatura (°C)','Humedad (%)','Viento (km/h)','Condición'];
$cols    = ['A','B','C','D','E'];

foreach ($headers as $idx => $h) {
    $col = $cols[$idx];
    $sheet->setCellValue("{$col}4", $h);
}

$sheet->getStyle('A4:E4')->applyFromArray([
    'font'      => ['bold'=>true,'color'=>['argb'=>'FFFFFFFF'],'size'=>10,'name'=>'Calibri'],
    'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['argb'=>'FF0369A1']],
    'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER],
    'borders'   => ['allBorders'=>['borderStyle'=>Border::BORDER_THIN,'color'=>['argb'=>'FFE2E8F0']]],
]);
$sheet->getRowDimension(4)->setRowHeight(22);

// --- DATOS ---
$row = 5;
foreach ($datos as $d) {
    $sheet->setCellValue("A{$row}", $d['hora']);
    $sheet->setCellValue("B{$row}", $d['temp']);
    $sheet->setCellValue("C{$row}", $d['humedad']);
    $sheet->setCellValue("D{$row}", $d['viento']);
    $sheet->setCellValue("E{$row}", $d['clima']);

    // Color de fila según condición
    $bgColor = 'FFFFFFFF';
    switch ($d['claseW']) {
        case 'tormenta': $bgColor = 'FFFFF0F0'; break;
        case 'lluvia':   $bgColor = 'FFF0F8FF'; break;
        case 'soleado':  $bgColor = 'FFFFFFF8'; break;
        case 'nublado':  $bgColor = 'FFF8F9FA'; break;
    }

    $sheet->getStyle("A{$row}:E{$row}")->applyFromArray([
        'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['argb'=>$bgColor]],
        'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER],
        'borders'   => ['allBorders'=>['borderStyle'=>Border::BORDER_THIN,'color'=>['argb'=>'FFE2E8F0']]],
        'font'      => ['size'=>9,'name'=>'Calibri'],
    ]);

    // Temperatura en negrita
    $sheet->getStyle("B{$row}")->getFont()->setBold(true);

    $row++;
}

// --- FILA TOTALES ---
$lastRow = $row;
$sheet->setCellValue("A{$lastRow}", 'PROMEDIOS');
$sheet->setCellValue("B{$lastRow}", $tAvg);
$sheet->setCellValue("C{$lastRow}", $hAvg);
$sheet->setCellValue("D{$lastRow}", $wAvg);
$sheet->setCellValue("E{$lastRow}", '—');

$sheet->getStyle("A{$lastRow}:E{$lastRow}")->applyFromArray([
    'font'      => ['bold'=>true,'color'=>['argb'=>'FF0369A1'],'size'=>9],
    'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['argb'=>'FFEFF6FF']],
    'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER],
    'borders'   => ['allBorders'=>['borderStyle'=>Border::BORDER_MEDIUM,'color'=>['argb'=>'FF0369A1']]],
]);

// Auto-size columns
foreach (['A','B','C','D','E'] as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}
$sheet->getColumnDimension('A')->setWidth(10);

// Auto-filter
$sheet->setAutoFilter("A4:E{$lastRow}");

// Freeze panes
$sheet->freezePane('A5');

// ==========================================
// HOJA 2: RESUMEN ESTADÍSTICO
// ==========================================
$sheet2 = $spreadsheet->createSheet();
$sheet2->setTitle('Resumen');

$sheet2->setCellValue('A1', 'RESUMEN ESTADÍSTICO');
$sheet2->mergeCells('A1:C1');
$sheet2->getStyle('A1')->applyFromArray([
    'font'      => ['bold'=>true,'size'=>13,'color'=>['argb'=>'FF0369A1']],
    'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER],
    'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['argb'=>'FFEFF6FF']],
]);
$sheet2->getRowDimension(1)->setRowHeight(26);

$stats = [
    ['Parámetro','Valor','Unidad'],
    ['Temperatura Promedio',$tAvg,'°C'],
    ['Temperatura Máxima',$tMax,'°C'],
    ['Temperatura Mínima',$tMin,'°C'],
    ['Humedad Promedio',$hAvg,'%'],
    ['Viento Promedio',$wAvg,'km/h'],
    ['Total de Horas Analizadas',$count,'horas'],
];

$r = 3;
foreach ($stats as $i => $row_data) {
    foreach (['A','B','C'] as $ci => $col) {
        $sheet2->setCellValue("{$col}{$r}", $row_data[$ci]);
    }
    if ($i === 0) {
        $sheet2->getStyle("A{$r}:C{$r}")->applyFromArray([
            'font'  => ['bold'=>true,'color'=>['argb'=>'FFFFFFFF'],'size'=>10],
            'fill'  => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['argb'=>'FF0369A1']],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER],
        ]);
    } else {
        $bg = ($i % 2 === 0) ? 'FFF8FAFC' : 'FFFFFFFF';
        $sheet2->getStyle("A{$r}:C{$r}")->applyFromArray([
            'fill'      => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['argb'=>$bg]],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders'=>['borderStyle'=>Border::BORDER_THIN,'color'=>['argb'=>'FFE2E8F0']]],
        ]);
        $sheet2->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
    }
    $r++;
}

foreach (['A','B','C'] as $col) {
    $sheet2->getColumnDimension($col)->setAutoSize(true);
}

// Activar la hoja 1 al abrir
$spreadsheet->setActiveSheetIndex(0);

// ==========================================
// OUTPUT
// ==========================================
$filename = 'reporte_clima_' . date('Y-m-d') . '.xlsx';

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"{$filename}\"");
header('Cache-Control: max-age=0');

if (ob_get_length()) ob_end_clean();

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
?>
