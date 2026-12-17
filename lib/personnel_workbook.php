<?php
// Explicit text cells preserve leading zeros in IDs and keep user text out of formulas.
function reportWorkbook(array $columns, array $groups, string $title, string $summary): void
{
    if (!class_exists('ZipArchive')) {
        http_response_code(503);
        exit('Excel export requires the PHP ZIP extension. Print preview is still available.');
    }
    $file = tempnam(sys_get_temp_dir(), 'hris');
    if (!$file) throw new RuntimeException('Cannot create the report file.');
    try {
        $zip = new ZipArchive();
        if ($zip->open($file, ZipArchive::OVERWRITE) !== true) throw new RuntimeException('Cannot open the report file.');
        $rels = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $package = 'http://schemas.openxmlformats.org/package/2006/relationships';
        $sheet = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
            <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
            <Default Extension="xml" ContentType="application/xml"/>
            <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
            <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
        </Types>');
        $zip->addFromString('_rels/.rels', '<Relationships xmlns="'.$package.'"><Relationship Id="rId1" Type="'.$rels.'/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns="'.$sheet.'" xmlns:r="'.$rels.'"><sheets><sheet name="Personnel" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="'.$package.'"><Relationship Id="rId1" Type="'.$rels.'/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $xml = '<worksheet xmlns="'.$sheet.'"><sheetViews><sheetView workbookViewId="0"><pane ySplit="3" topLeftCell="A4" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
        $xml .= '<cols><col min="1" max="1" width="36" customWidth="1"/><col min="2" max="64" width="24" customWidth="1"/></cols><sheetData>';
        $write = static function (array $values, bool $data = false) use (&$xml) {
            $xml .= '<row>';
            foreach ($values as $key => $value) {
                if ($data && is_numeric($value) && in_array($key, ['age','monthly_salary','daily_rate','actual_annual_salary','auth_annual_salary'], true)) {
                    $xml .= '<c><v>'.$value.'</v></c>';
                } else {
                    $text = htmlspecialchars((string)$value, ENT_XML1 | ENT_DISALLOWED | ENT_SUBSTITUTE, 'UTF-8');
                    $xml .= '<c t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
                }
            }
            $xml .= '</row>';
        };
        $write([$title]);
        $write([$summary]);
        $write($columns);
        foreach ($groups as $group => $rows) {
            if ($group !== '') $write([$group.' ('.count($rows).')']);
            foreach ($rows as $row) $write($row, true);
        }
        if (!$groups) $write(['No matching personnel']);
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml.'</sheetData></worksheet>');
        if (!$zip->close()) throw new RuntimeException('Cannot finish the report file.');
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="Personnel-'.date('Y-m-d').'.xlsx"');
        readfile($file);
    } finally {
        unlink($file);
    }
}
