<?php

namespace App\Support;

use ZipArchive;

/**
 * Lector mínimo de hojas de cálculo sin dependencias externas.
 * Soporta .xlsx (formato Office Open XML) y .csv / .txt.
 * Devuelve un array de filas; cada fila es un array de celdas (string).
 */
class SimpleSheetReader
{
    public static function read(string $path, ?string $ext = null): array
    {
        $ext = strtolower($ext ?: pathinfo($path, PATHINFO_EXTENSION));

        if (in_array($ext, ['csv', 'txt'], true)) {
            return self::readCsv($path);
        }

        return self::readXlsx($path);
    }

    protected static function readCsv(string $path): array
    {
        $content = file_get_contents($path);
        // Quitar BOM UTF-8 si existe
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        // Detectar delimitador (Excel en español suele usar ';')
        $firstLine = strtok($content, "\n");
        $delim = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

        $rows = [];
        $tmp = fopen('php://temp', 'r+');
        fwrite($tmp, $content);
        rewind($tmp);
        while (($data = fgetcsv($tmp, 0, $delim)) !== false) {
            $rows[] = array_map(fn ($c) => is_string($c) ? trim($c) : (string) $c, $data);
        }
        fclose($tmp);

        return $rows;
    }

    protected static function readXlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('No se pudo abrir el archivo. ¿Es un .xlsx válido?');
        }

        // 1) Cadenas compartidas
        $shared = [];
        if (($ss = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $xml = @simplexml_load_string($ss);
            if ($xml !== false) {
                foreach ($xml->si as $si) {
                    $shared[] = self::nodeText($si);
                }
            }
        }

        // 2) Primera hoja
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name)) {
                    $sheetXml = $zip->getFromName($name);
                    break;
                }
            }
        }
        $zip->close();

        if (empty($sheetXml)) {
            throw new \RuntimeException('El archivo Excel no contiene hojas legibles.');
        }

        $xml = @simplexml_load_string($sheetXml);
        if ($xml === false) {
            throw new \RuntimeException('No se pudo leer el contenido del Excel.');
        }

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $colIdx = self::colIndex((string) $c['r']);
                $type   = (string) $c['t'];

                if ($type === 's') {
                    $val = $shared[(int) $c->v] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = self::nodeText($c->is);
                } else {
                    $val = isset($c->v) ? (string) $c->v : '';
                }

                $cells[$colIdx] = trim($val);
            }

            if ($cells) {
                $max  = max(array_keys($cells));
                $line = [];
                for ($i = 0; $i <= $max; $i++) {
                    $line[] = $cells[$i] ?? '';
                }
                $rows[] = $line;
            } else {
                $rows[] = [];
            }
        }

        return $rows;
    }

    /** Texto de un nodo <si>/<is> (soporta texto directo y "rich text" en <r>). */
    protected static function nodeText($node): string
    {
        $text = '';
        if (isset($node->t)) {
            $text .= (string) $node->t;
        }
        if (isset($node->r)) {
            foreach ($node->r as $r) {
                $text .= (string) $r->t;
            }
        }
        return $text;
    }

    /** "B3" → 1 (índice de columna 0-based). */
    protected static function colIndex(string $ref): int
    {
        if (!preg_match('/^([A-Z]+)/', $ref, $m)) {
            return 0;
        }
        $n = 0;
        foreach (str_split($m[1]) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }
        return $n - 1;
    }
}
