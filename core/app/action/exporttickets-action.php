<?php
// exporttickets-action.php
// Exporta los tickets filtrados a Excel (.xlsx vía PhpSpreadsheet / OpenXML) o PDF (.pdf vía FPDF)

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    exit("Sesión no autorizada");
}

if (!function_exists('get_magic_quotes_runtime')) {
    function get_magic_quotes_runtime() { return false; }
}
if (!function_exists('set_magic_quotes_runtime')) {
    function set_magic_quotes_runtime($new_setting) { return true; }
}

$filters = array(
    "start_date"     => isset($_GET["start_date"]) ? trim($_GET["start_date"]) : "",
    "end_date"       => isset($_GET["end_date"]) ? trim($_GET["end_date"]) : "",
    "status_id"      => isset($_GET["status_id"]) ? intval($_GET["status_id"]) : 0,
    "priority_id"    => isset($_GET["priority_id"]) ? intval($_GET["priority_id"]) : 0,
    "project_id"     => isset($_GET["project_id"]) ? intval($_GET["project_id"]) : 0,
    "category_id"    => isset($_GET["category_id"]) ? intval($_GET["category_id"]) : 0,
    "asigned_id"     => isset($_GET["asigned_id"]) ? intval($_GET["asigned_id"]) : 0,
    "assigned_member_id" => isset($_GET["assigned_member_id"]) ? intval($_GET["assigned_member_id"]) : 0,
    "kind_id"        => isset($_GET["kind_id"]) ? intval($_GET["kind_id"]) : 0,
    "q"              => isset($_GET["q"]) ? trim($_GET["q"]) : "",
    "hide_completed" => isset($_GET["hide_completed"]) ? intval($_GET["hide_completed"]) : 0
);

$format  = isset($_GET["format"]) ? strtolower($_GET["format"]) : "xlsx";
$tickets = TicketData::getFiltered($filters);
$kpis    = TicketData::getKPIs($filters);

if ($format === "pdf") {
    while (ob_get_level()) { ob_end_clean(); }
    require_once "fpdf/fpdf.php";

    class TicketPDF extends FPDF {
        function Header() {
            $this->SetFillColor(30, 41, 59);
            $this->SetTextColor(255, 255, 255);
            $this->SetFont('Arial', 'B', 14);
            $this->Cell(0, 10, utf8_decode('PSICOFARMA TECH - REPORTE EJECUTIVO DE TICKETS'), 0, 1, 'C', true);
            $this->SetFont('Arial', '', 9);
            $this->SetTextColor(80, 80, 80);
            $this->Cell(0, 6, utf8_decode('Generado el: ' . date('Y-m-d H:i:s') . ' | Área de Transformación Digital'), 0, 1, 'C');
            $this->Ln(2);
        }
        function Footer() {
            $this->SetY(-15);
            $this->SetFont('Arial', 'I', 8);
            $this->SetTextColor(128, 128, 128);
            $this->Cell(0, 10, utf8_decode('Página ') . $this->PageNo() . '/{nb} - Psicofarma Tech', 0, 0, 'C');
        }
    }

    $pdf = new TicketPDF('L', 'mm', 'A4');
    $pdf->AliasNbPages();
    $pdf->AddPage();

    // Bloque de KPIs
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetFillColor(241, 245, 249);
    $pdf->SetTextColor(0, 0, 0);
    $kpiText = sprintf(
        "Total: %d   |   Pendientes: %d   |   En Desarrollo: %d   |   Terminados: %d (%s%%)   |   Prioridad Alta: %d   |   SLA Promedio: %s hrs",
        $kpis["total"], $kpis["pendientes"], $kpis["en_desarrollo"], $kpis["terminados"], $kpis["tasa_resolucion"], $kpis["prioridad_alta"], $kpis["avg_hours"]
    );
    $pdf->Cell(0, 8, utf8_decode($kpiText), 1, 1, 'C', true);
    $pdf->Ln(3);

    // Encabezados de tabla
    $pdf->SetFillColor(50, 31, 219);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->Cell(20, 7, 'Folio', 1, 0, 'C', true);
    $pdf->Cell(18, 7, 'Estado', 1, 0, 'C', true);
    $pdf->Cell(14, 7, 'Prioridad', 1, 0, 'C', true);
    $pdf->Cell(62, 7, utf8_decode('Título / Asunto'), 1, 0, 'L', true);
    $pdf->Cell(36, 7, utf8_decode('Proyecto / Área'), 1, 0, 'L', true);
    $pdf->Cell(38, 7, utf8_decode('Categoría'), 1, 0, 'L', true);
    $pdf->Cell(20, 7, 'Horas H.', 1, 0, 'R', true);
    $pdf->Cell(26, 7, 'Ahorro Fin.', 1, 0, 'R', true);
    $pdf->Cell(24, 7, 'Asignado a', 1, 0, 'L', true);
    $pdf->Cell(19, 7, 'Fecha', 1, 1, 'C', true);

    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('Arial', '', 7.5);
    $fill = false;
    foreach ($tickets as $t) {
        $pdf->SetFillColor($fill ? 248 : 255, $fill ? 249 : 255, $fill ? 250 : 255);
        $pdf->Cell(20, 6, utf8_decode($t->code ?: '#'.$t->id), 1, 0, 'C', true);
        $pdf->Cell(18, 6, utf8_decode($t->status_name), 1, 0, 'C', true);
        $pdf->Cell(14, 6, utf8_decode($t->priority_name), 1, 0, 'C', true);
        $pdf->Cell(62, 6, utf8_decode(mb_strimwidth($t->title, 0, 38, '...')), 1, 0, 'L', true);
        $pdf->Cell(36, 6, utf8_decode(mb_strimwidth($t->project_name, 0, 22, '...')), 1, 0, 'L', true);
        $pdf->Cell(38, 6, utf8_decode(mb_strimwidth(explode(':', $t->category_name)[0], 0, 24, '...')), 1, 0, 'L', true);
        $pdf->Cell(20, 6, floatval($t->fte_hours) > 0 ? floatval($t->fte_hours).'h/sem' : '-', 1, 0, 'R', true);
        $pdf->Cell(26, 6, floatval($t->total_annual_savings) > 0 ? '$'.number_format($t->total_annual_savings, 2) : '$0.00', 1, 0, 'R', true);
        $pdf->Cell(24, 6, utf8_decode(mb_strimwidth($t->asigned_name, 0, 16, '...')), 1, 0, 'L', true);
        $pdf->Cell(19, 6, substr($t->created_at, 0, 10), 1, 1, 'C', true);
        $fill = !$fill;
    }

    $pdf->Output('reporte-tickets-' . date('Ymd-His') . '.pdf', 'I');
    exit;
}

// Exportación por defecto: Excel (.xlsx)
while (ob_get_level()) { ob_end_clean(); }

// Si existe PhpSpreadsheet en vendor/autoload.php (entorno cPanel o Composer) y es compatible con la versión actual de PHP
$usePhpSpreadsheet = false;
if (file_exists("vendor/autoload.php")) {
    require_once "vendor/autoload.php";
    if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
        $usePhpSpreadsheet = true;
    }
}

if ($usePhpSpreadsheet) {
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $spreadsheet->getProperties()
        ->setCreator("Psicofarma Tech")
        ->setLastModifiedBy("Transformación Digital")
        ->setTitle("Reporte de Tickets")
        ->setSubject("Reporte Analítico de Tickets");

    $sheet = $spreadsheet->setActiveSheetIndex(0);
    $sheet->setTitle("Reporte de Tickets");

    $sheet->setCellValue('A1', 'PSICOFARMA TECH - REPORTE ANALÍTICO DE TICKETS');
    $sheet->mergeCells('A1:Q1');
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

    $sheet->setCellValue('A2', sprintf(
        'Generado: %s | Total: %d | Pendientes: %d | En Desarrollo: %d | Resueltos: %d (%s%%) | Prioridad Alta: %d',
        date('Y-m-d H:i:s'), $kpis['total'], $kpis['pendientes'], $kpis['en_desarrollo'], $kpis['terminados'], $kpis['tasa_resolucion'], $kpis['prioridad_alta']
    ));
    $sheet->mergeCells('A2:Q2');

    $headers = array(
        'A4' => 'ID', 'B4' => 'Folio', 'C4' => 'Estado', 'D4' => 'Prioridad',
        'E4' => 'Tipo', 'F4' => 'Título / Asunto', 'G4' => 'Descripción',
        'H4' => 'Proyecto / Área', 'I4' => 'Categoría', 'J4' => 'Solicitante',
        'K4' => 'Agente Asignado', 'L4' => 'Horas Hombre (Semanal)',
        'M4' => 'Horas Hombre (Anual)', 'N4' => 'Ahorro Licencias ($)',
        'O4' => 'Mitigación Errores ($)', 'P4' => 'Ahorro Financiero Total ($)',
        'Q4' => 'Fecha Creación'
    );

    foreach ($headers as $cell => $text) {
        $sheet->setCellValue($cell, $text);
    }
    $sheet->getStyle('A4:Q4')->getFont()->setBold(true);

    $row = 5;
    foreach ($tickets as $t) {
        $fte_hrs_annual = floatval($t->fte_hours) * (intval($t->fte_people) > 0 ? intval($t->fte_people) : 1) * 52;
        $sheet->setCellValue('A' . $row, $t->id)
              ->setCellValue('B' . $row, $t->code)
              ->setCellValue('C' . $row, $t->status_name)
              ->setCellValue('D' . $row, $t->priority_name)
              ->setCellValue('E' . $row, $t->kind_name)
              ->setCellValue('F' . $row, $t->title)
              ->setCellValue('G' . $row, $t->description)
              ->setCellValue('H' . $row, $t->project_name)
              ->setCellValue('I' . $row, $t->category_name)
              ->setCellValue('J' . $row, $t->notificador ?: $t->creator_name)
              ->setCellValue('K' . $row, $t->asigned_name)
              ->setCellValue('L' . $row, floatval($t->fte_hours))
              ->setCellValue('M' . $row, $fte_hrs_annual)
              ->setCellValue('N' . $row, floatval($t->lic_net_savings))
              ->setCellValue('O' . $row, floatval($t->err_annual_savings))
              ->setCellValue('P' . $row, floatval($t->total_annual_savings))
              ->setCellValue('Q' . $row, $t->created_at);
        $row++;
    }

    foreach (range('A', 'Q') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="reporte-tickets-' . date('Ymd-His') . '.xlsx"');
    header('Cache-Control: max-age=0');

    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

// Generador nativo OpenXML (.xlsx) con ZipArchive (sin dependencias externas)
$rows = array();
$rows[] = array('PSICOFARMA TECH - REPORTE ANALÍTICO DE TICKETS');
$rows[] = array(sprintf('Generado: %s | Total: %d | Pendientes: %d | En Desarrollo: %d | Resueltos: %d (%s%%) | Prioridad Alta: %d',
    date('Y-m-d H:i:s'), $kpis['total'], $kpis['pendientes'], $kpis['en_desarrollo'], $kpis['terminados'], $kpis['tasa_resolucion'], $kpis['prioridad_alta']));
$rows[] = array();
$rows[] = array(
    'ID', 'Folio', 'Estado', 'Prioridad', 'Tipo', 'Título / Asunto', 'Descripción', 
    'Proyecto / Área', 'Categoría', 'Solicitante', 'Agente Asignado', 
    'Horas Hombre (Semanal)', 'Horas Hombre (Anual)', 'Ahorro Licencias Neto ($)', 'Mitigación Errores Anual ($)', 'Ahorro Financiero Anual ($)', 
    'Fecha Creación'
);

foreach ($tickets as $t) {
    $fte_hrs_annual = floatval($t->fte_hours) * (intval($t->fte_people) > 0 ? intval($t->fte_people) : 1) * 52;
    $rows[] = array(
        $t->id, $t->code, $t->status_name, $t->priority_name, $t->kind_name,
        $t->title, $t->description, $t->project_name, $t->category_name,
        $t->notificador ?: $t->creator_name, $t->asigned_name,
        floatval($t->fte_hours), $fte_hrs_annual, $t->lic_net_savings, $t->err_annual_savings, $t->total_annual_savings,
        $t->created_at
    );
}

$tmpFile = tempnam(sys_get_temp_dir(), 'xlsx');
$zip = new ZipArchive();
$zip->open($tmpFile, ZipArchive::OVERWRITE);

$zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
</Types>');

$zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>');

$zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets><sheet name="Reporte Tickets" sheetId="1" r:id="rId1"/></sheets>
</workbook>');

$zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
</Relationships>');

$sheetXml = '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
$rIdx = 1;
foreach ($rows as $r) {
    $sheetXml .= '<row r="' . $rIdx . '">';
    $cIdx = 0;
    foreach ($r as $val) {
        $colLetter = chr(65 + $cIdx);
        $escaped = htmlspecialchars((string)$val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $sheetXml .= '<c r="' . $colLetter . $rIdx . '" t="inlineStr"><is><t>' . $escaped . '</t></is></c>';
        $cIdx++;
    }
    $sheetXml .= '</row>';
    $rIdx++;
}
$sheetXml .= '</sheetData></worksheet>';
$zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
$zip->close();

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="reporte-tickets-' . date('Ymd-His') . '.xlsx"');
header('Content-Length: ' . filesize($tmpFile));
header('Cache-Control: max-age=0');
readfile($tmpFile);
@unlink($tmpFile);
exit;
?>
