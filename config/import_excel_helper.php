<?php
/**
 * Universal Excel & CSV Parser Helper
 * Mendukung pembacaan file:
 * 1. .xlsx (Office Open XML melalui unzip & SimpleXML)
 * 2. .xls  (Microsoft XML Spreadsheet 2003 & HTML Table Export)
 * 3. .csv  (Delimiter otomatis: koma, titik-koma, tab, dengan penanganan UTF-8 BOM)
 */

if (!function_exists('parse_csv_file')) {
    function parse_csv_file($filepath) {
        $rows = [];
        $content = file_get_contents($filepath);
        if ($content === false) return $rows;

        // Bersihkan UTF-8 BOM jika ada
        if (substr($content, 0, 3) === "\xEF\xBB\xBF") {
            $content = substr($content, 3);
        }

        // Deteksi pemisah (delimiter) dari baris pertama
        $first_line = strtok($content, "\r\n");
        $delimiters = [
            ';'  => substr_count($first_line, ';'),
            ','  => substr_count($first_line, ','),
            "\t" => substr_count($first_line, "\t")
        ];
        arsort($delimiters);
        $delimiter = key($delimiters) ?: ',';

        $handle = fopen('php://memory', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        while (($data = fgetcsv($handle, 10000, $delimiter)) !== false) {
            $cleaned = array_map(function($v) {
                return trim((string)$v);
            }, $data);

            if (array_filter($cleaned, fn($v) => $v !== '')) {
                $rows[] = $cleaned;
            }
        }
        fclose($handle);
        return $rows;
    }
}

if (!function_exists('parse_xml_spreadsheet')) {
    function parse_xml_spreadsheet($filepath) {
        $content = file_get_contents($filepath);
        if ($content === false) return [];
        $rows = [];

        // 1. Format XML Spreadsheet 2003 (.xls)
        if (strpos($content, 'urn:schemas-microsoft-com:office:spreadsheet') !== false) {
            $clean_xml = preg_replace('/xmlns[^=]*="[^"]*"/i', '', $content);
            $clean_xml = preg_replace('/[a-zA-Z0-9]+:([a-zA-Z0-9]+)/', '$1', $clean_xml);
            
            $xml = @simplexml_load_string($clean_xml);
            if ($xml && isset($xml->Worksheet->Table->Row)) {
                foreach ($xml->Worksheet->Table->Row as $row) {
                    $row_data = [];
                    $col_idx = 0;
                    foreach ($row->Cell as $cell) {
                        $attrs = $cell->attributes();
                        if (isset($attrs['Index'])) {
                            $target_idx = (int)$attrs['Index'] - 1;
                            while ($col_idx < $target_idx) {
                                $row_data[] = '';
                                $col_idx++;
                            }
                        }
                        $val = isset($cell->Data) ? (string)$cell->Data : '';
                        $row_data[] = trim($val);
                        $col_idx++;
                    }
                    if (array_filter($row_data, fn($v) => $v !== '')) {
                        $rows[] = $row_data;
                    }
                }
                return $rows;
            }
        }

        // 2. Format HTML Table yang disimpan sebagai .xls
        if (stripos($content, '<table') !== false) {
            $dom = new DOMDocument();
            @$dom->loadHTML(mb_convert_encoding($content, 'HTML-ENTITIES', 'UTF-8'));
            $table_rows = $dom->getElementsByTagName('tr');
            foreach ($table_rows as $tr) {
                $row_data = [];
                foreach ($tr->getElementsByTagName('th') as $th) {
                    $row_data[] = trim($th->textContent);
                }
                foreach ($tr->getElementsByTagName('td') as $td) {
                    $row_data[] = trim($td->textContent);
                }
                if (array_filter($row_data, fn($v) => $v !== '')) {
                    $rows[] = $row_data;
                }
            }
            return $rows;
        }

        // Jika bukan XML / HTML, coba parse sebagai CSV biasa
        return parse_csv_file($filepath);
    }
}

if (!function_exists('parse_xlsx_file')) {
    function parse_xlsx_file($filepath) {
        $rows = [];
        $temp_dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'xlsx_' . uniqid();
        if (!mkdir($temp_dir, 0777, true)) {
            return $rows;
        }

        $cmd = 'tar -xf ' . escapeshellarg($filepath) . ' -C ' . escapeshellarg($temp_dir) . ' 2>&1';
        exec($cmd, $output, $return_code);

        $sheet_file = $temp_dir . DIRECTORY_SEPARATOR . 'xl' . DIRECTORY_SEPARATOR . 'worksheets' . DIRECTORY_SEPARATOR . 'sheet1.xml';
        if ($return_code !== 0 || !file_exists($sheet_file)) {
            @exec('rmdir /s /q ' . escapeshellarg($temp_dir));
            // Coba fallback dengan parser XML Spreadsheet jika file sebenarnya berkas XML yang diberi ekstensi .xlsx
            return parse_xml_spreadsheet($filepath);
        }

        // Baca sharedStrings.xml jika ada
        $shared_strings = [];
        $shared_file = $temp_dir . DIRECTORY_SEPARATOR . 'xl' . DIRECTORY_SEPARATOR . 'sharedStrings.xml';
        if (file_exists($shared_file)) {
            $s_xml = @simplexml_load_file($shared_file);
            if ($s_xml && isset($s_xml->si)) {
                foreach ($s_xml->si as $val) {
                    if (isset($val->t)) {
                        $shared_strings[] = (string)$val->t;
                    } elseif (isset($val->r)) {
                        $text = '';
                        foreach ($val->r as $r) {
                            $text .= (string)$r->t;
                        }
                        $shared_strings[] = $text;
                    } else {
                        $shared_strings[] = '';
                    }
                }
            }
        }

        // Baca sheet1.xml
        $w_xml = @simplexml_load_file($sheet_file);
        if ($w_xml && isset($w_xml->sheetData->row)) {
            foreach ($w_xml->sheetData->row as $r) {
                $row_data = [];
                $current_col = 0;
                foreach ($r->c as $c) {
                    $ref = (string)$c['r'];
                    preg_match('/^([A-Z]+)/', $ref, $matches);
                    $col_letters = $matches[1] ?? 'A';
                    
                    $target_col = 0;
                    for ($i = 0; $i < strlen($col_letters); $i++) {
                        $target_col = $target_col * 26 + (ord($col_letters[$i]) - ord('A') + 1);
                    }
                    $target_col--;

                    while ($current_col < $target_col) {
                        $row_data[] = '';
                        $current_col++;
                    }

                    $type = (string)$c['t'];
                    $val = isset($c->v) ? (string)$c->v : '';

                    if ($type === 's' && isset($shared_strings[(int)$val])) {
                        $val = $shared_strings[(int)$val];
                    } elseif ($type === 'inlineStr' && isset($c->is->t)) {
                        $val = (string)$c->is->t;
                    }

                    $row_data[] = trim($val);
                    $current_col++;
                }
                if (array_filter($row_data, fn($v) => $v !== '')) {
                    $rows[] = $row_data;
                }
            }
        }

        @exec('rmdir /s /q ' . escapeshellarg($temp_dir));
        return $rows;
    }
}

if (!function_exists('read_uploaded_spreadsheet')) {
    function read_uploaded_spreadsheet($filepath, $orig_filename) {
        $ext = strtolower(pathinfo($orig_filename, PATHINFO_EXTENSION));
        if ($ext === 'xlsx') {
            return parse_xlsx_file($filepath);
        } elseif ($ext === 'xls') {
            return parse_xml_spreadsheet($filepath);
        } else {
            return parse_csv_file($filepath);
        }
    }
}
