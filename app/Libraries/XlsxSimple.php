<?php

namespace App\Libraries;

/**
 * Generador mínimo de archivos .xlsx (una hoja) sin dependencias:
 * no requiere PhpSpreadsheet ni la extensión zip.
 *
 * Estilos de celda: 'titulo', 'encabezado', 'moneda', 'moneda_negrita', 'negrita'.
 */
class XlsxSimple
{
    private const ESTILOS = [
        ''               => 0,
        'encabezado'     => 1,
        'moneda'         => 2,
        'moneda_negrita' => 3,
        'negrita'        => 4,
        'titulo'         => 5,
    ];

    /** @var array<int, array<int, array{0:mixed,1:string}>> */
    private array $filas = [];

    /** @var array<int, float> */
    private array $anchos = [];

    private string $nombreHoja;

    public function __construct(string $nombreHoja = 'Hoja1')
    {
        $this->nombreHoja = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $nombreHoja), 0, 31) ?: 'Hoja1';
    }

    /**
     * Agrega una fila. Cada celda es un valor o [valor, estilo].
     * Los números (int/float) se guardan como número; lo demás como texto.
     */
    public function fila(array $celdas = []): self
    {
        $fila = [];
        foreach ($celdas as $celda) {
            $fila[] = is_array($celda) ? [$celda[0], (string) ($celda[1] ?? '')] : [$celda, ''];
        }
        $this->filas[] = $fila;

        return $this;
    }

    public function anchos(array $anchos): self
    {
        $this->anchos = array_values($anchos);

        return $this;
    }

    /** Contenido binario del .xlsx. */
    public function generar(): string
    {
        $archivos = [
            '[Content_Types].xml'        => $this->contentTypes(),
            '_rels/.rels'                => $this->relsRaiz(),
            'xl/workbook.xml'            => $this->workbook(),
            'xl/_rels/workbook.xml.rels' => $this->relsWorkbook(),
            'xl/styles.xml'              => $this->estilos(),
            'xl/worksheets/sheet1.xml'   => $this->hoja(),
        ];

        return $this->zip($archivos);
    }

    /* ---------------------------------------------------------------
       XML del libro
    --------------------------------------------------------------- */

    private function hoja(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';

        if ($this->anchos) {
            $xml .= '<cols>';
            foreach ($this->anchos as $i => $ancho) {
                $n = $i + 1;
                $xml .= '<col min="' . $n . '" max="' . $n . '" width="' . (float) $ancho . '" customWidth="1"/>';
            }
            $xml .= '</cols>';
        }

        $xml .= '<sheetData>';
        foreach ($this->filas as $r => $fila) {
            $numFila = $r + 1;
            $xml .= '<row r="' . $numFila . '">';
            foreach ($fila as $c => [$valor, $estilo]) {
                if ($valor === null || $valor === '') {
                    if ($estilo === '') {
                        continue;
                    }
                    $valor = '';
                }

                $ref = $this->columna($c) . $numFila;
                $s = self::ESTILOS[$estilo] ?? 0;
                $atrS = $s ? ' s="' . $s . '"' : '';

                if (is_int($valor) || is_float($valor)) {
                    $xml .= '<c r="' . $ref . '"' . $atrS . '><v>' . $valor . '</v></c>';
                } else {
                    $texto = $this->limpiar((string) $valor);
                    $xml .= '<c r="' . $ref . '"' . $atrS . ' t="inlineStr"><is><t xml:space="preserve">' . $texto . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData></worksheet>';

        return $xml;
    }

    private function estilos(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="&quot;$&quot;#,##0.00"/></numFmts>'
            . '<fonts count="3">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF191642"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="6">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="164" fontId="2" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $this->limpiar($this->nombreHoja) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private function relsWorkbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function relsRaiz(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    /* ---------------------------------------------------------------
       Utilidades
    --------------------------------------------------------------- */

    private function columna(int $indice): string
    {
        $letras = '';
        for ($n = $indice + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $letras = chr(65 + (($n - 1) % 26)) . $letras;
        }

        return $letras;
    }

    private function limpiar(string $texto): string
    {
        // Quita caracteres de control no válidos en XML.
        $texto = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $texto) ?? '';

        return htmlspecialchars($texto, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** ZIP sin compresión (método "stored"), suficiente para Excel. */
    private function zip(array $archivos): string
    {
        $datos = '';
        $central = '';
        $hora = (int) ((date('H') << 11) | (date('i') << 5) | (intdiv((int) date('s'), 2)));
        $fecha = (int) (((date('Y') - 1980) << 9) | (date('n') << 5) | date('j'));

        foreach ($archivos as $nombre => $contenido) {
            $crc = crc32($contenido);
            $tam = strlen($contenido);
            $offset = strlen($datos);

            $datos .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, 0, $hora, $fecha, $crc, $tam, $tam, strlen($nombre), 0)
                . $nombre . $contenido;

            $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, 0, $hora, $fecha, $crc, $tam, $tam, strlen($nombre), 0, 0, 0, 0, 0, $offset)
                . $nombre;
        }

        $fin = pack('VvvvvVVv', 0x06054b50, 0, 0, count($archivos), count($archivos), strlen($central), strlen($datos), 0);

        return $datos . $central . $fin;
    }
}
