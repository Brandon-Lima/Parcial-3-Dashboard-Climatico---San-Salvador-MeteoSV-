<?php

require_once 'vendor/autoload.php';

if (ob_get_length()) ob_clean();

$input  = json_decode(file_get_contents('php://input'), true);
$datos  = $input['datos']  ?? [];
$imagen = $input['imagen'] ?? '';

if (empty($datos)) {
    http_response_code(400);
    exit('No hay datos para generar el PDF');
}

date_default_timezone_set('America/El_Salvador');
$fechaReporte = date('d/m/Y H:i:s');

// Estadísticas
$temps   = array_column($datos, 'temp');
$hums    = array_column($datos, 'humedad');
$winds   = array_column($datos, 'viento');

$tMax    = max($temps);
$tMin    = min($temps);
$tAvg    = number_format(array_sum($temps) / count($temps), 1);
$hAvg    = number_format(array_sum($hums)  / count($hums),  1);
$wAvg    = number_format(array_sum($winds) / count($winds), 1);

// Condiciones únicas
$condicionesCount = array_count_values(array_column($datos, 'clima'));
arsort($condicionesCount);
$condicionPred = array_key_first($condicionesCount);

// Filas de tabla
$filas = '';
foreach ($datos as $d) {
    $temp    = htmlspecialchars($d['temp']);
    $hum     = htmlspecialchars($d['humedad']);
    $viento  = htmlspecialchars($d['viento']);
    $clima   = htmlspecialchars($d['clima']);
    $hora    = htmlspecialchars($d['hora']);

    $bgRow = '';
    if ($d['claseW'] === 'tormenta') $bgRow = 'background:#fff0f0;';
    elseif ($d['claseW'] === 'lluvia') $bgRow = 'background:#f0f8ff;';
    elseif ($d['claseW'] === 'soleado') $bgRow = 'background:#fffdf0;';

    $filas .= "
    <tr style='$bgRow'>
        <td>$hora</td>
        <td style='text-align:center;'><b>{$temp} °C</b></td>
        <td style='text-align:center;'>{$hum} %</td>
        <td style='text-align:center;'>{$viento} km/h</td>
        <td style='text-align:center;'>$clima</td>
    </tr>";
}

// HTML del cuerpo
$html = "
<style>
  body { font-family: Arial, sans-serif; font-size: 12px; color: #222; }
  h2 { color: #0369a1; font-size: 16px; margin: 18px 0 8px; border-bottom: 2px solid #0369a1; padding-bottom: 4px; }
  h3 { color: #334155; font-size: 13px; margin: 14px 0 6px; }
  .kpi-grid { width: 100%; margin-bottom: 16px; }
  .kpi-grid td { padding: 12px 16px; border-radius: 6px; text-align: center; }
  .kpi-val { font-size: 22px; font-weight: bold; display: block; }
  .kpi-lbl { font-size: 10px; text-transform: uppercase; color: #64748b; letter-spacing: 1px; }
  .kpi-temp { background: #eff6ff; }
  .kpi-max  { background: #fff1f2; }
  .kpi-min  { background: #f0fdf4; }
  .kpi-hum  { background: #faf5ff; }
  table.data-table { width: 100%; border-collapse: collapse; font-size: 11px; }
  table.data-table th { background: #0369a1; color: white; padding: 8px 10px; text-align: center; }
  table.data-table td { padding: 6px 10px; border-bottom: 1px solid #e2e8f0; }
  table.data-table tr:hover { background: #f8fafc; }
  .summary-box { background: #f8fafc; border-left: 4px solid #0369a1; padding: 10px 14px; margin: 10px 0; border-radius: 0 6px 6px 0; }
</style>

<h2>Resumen Ejecutivo</h2>
<table class='kpi-grid'>
  <tr>
    <td class='kpi-temp'>
      <span class='kpi-val'>{$tAvg} °C</span>
      <span class='kpi-lbl'>Temperatura Prom.</span>
    </td>
    <td class='kpi-max'>
      <span class='kpi-val'>{$tMax} °C</span>
      <span class='kpi-lbl'>Máxima</span>
    </td>
    <td class='kpi-min'>
      <span class='kpi-val'>{$tMin} °C</span>
      <span class='kpi-lbl'>Mínima</span>
    </td>
    <td class='kpi-hum'>
      <span class='kpi-val'>{$hAvg} %</span>
      <span class='kpi-lbl'>Humedad Prom.</span>
    </td>
  </tr>
</table>

<div class='summary-box'>
  Condición predominante del día: <b>$condicionPred</b> &nbsp;|&nbsp;
  Viento promedio: <b>$wAvg km/h</b> &nbsp;|&nbsp;
  Registros analizados: <b>" . count($datos) . " horas</b>
</div>

<h2>Gráfico de Temperatura</h2>
<img src='$imagen' width='650' style='border-radius:8px; border:1px solid #e2e8f0;'>

<h2>Datos Horarios Detallados</h2>
<table class='data-table'>
  <thead>
    <tr>
      <th>Hora</th>
      <th>Temperatura</th>
      <th>Humedad</th>
      <th>Viento</th>
      <th>Condición</th>
    </tr>
  </thead>
  <tbody>
    $filas
  </tbody>
</table>
";

// Configurar mPDF
$mpdf = new \Mpdf\Mpdf([
    'format'        => 'A4',
    'margin_top'    => 48,
    'margin_bottom' => 18,
    'margin_left'   => 15,
    'margin_right'  => 15,
]);

// Header
$logoPath = __DIR__ . '/img/logo.png';
$logoTag  = file_exists($logoPath)
    ? "<img src='{$logoPath}' height='36' style='vertical-align:middle;'>"
    : "<strong style='font-size:20px;color:#0369a1;'>🌤</strong>";

$header = "
<table width='100%' style='font-family:Arial,sans-serif;'>
  <tr>
    <td width='30%' style='vertical-align:middle;'>
      $logoTag
    </td>
    <td width='70%' style='text-align:right; vertical-align:middle;'>
      <strong style='font-size:14px;color:#0369a1;'>Reporte Climático — San Salvador</strong><br>
      <small style='color:#64748b;'>Generado: $fechaReporte</small>
    </td>
  </tr>
</table>
<hr style='border:none; border-top:2px solid #0369a1; margin-top:6px;'>
";

$mpdf->SetHTMLHeader($header);

$footer = "<div style='text-align:center; font-size:10px; color:#94a3b8;'>
  Fuente: Open-Meteo API &nbsp;|&nbsp; Página {PAGENO} de {nbpg}
</div>";
$mpdf->SetHTMLFooter($footer);

$mpdf->SetTitle('Reporte Climático El Salvador');
$mpdf->SetAuthor('MeteoSV Dashboard');
$mpdf->WriteHTML($html);

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="reporte_clima_' . date('Y-m-d') . '.pdf"');
header('Cache-Control: no-cache');

echo $mpdf->Output('', 'S');
exit;
?>
