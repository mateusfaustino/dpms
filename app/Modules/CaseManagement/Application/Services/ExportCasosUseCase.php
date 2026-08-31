<?php

namespace App\Modules\CaseManagement\Application\Services;

use App\Modules\CaseManagement\Domain\Entities\Caso;
use App\Modules\CaseManagement\Domain\Repositories\CasoRepositoryInterface;
use App\Modules\CaseManagement\Domain\ValueObjects\CasoListFilters;
use App\Modules\DentistManagement\Domain\Repositories\DentistaRepositoryInterface;
use App\Modules\PatientManagement\Domain\Repositories\PacienteRepositoryInterface;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class ExportCasosUseCase
{
    public function __construct(
        private CasoRepositoryInterface $casos,
        private DentistaRepositoryInterface $dentistas,
        private PacienteRepositoryInterface $pacientes,
    ) {}

    /** @param array<int, string>|null $ids
     * @return array{content: string, filename: string, mime: string}
     */
    public function execute(string $format, CasoListFilters $filters, ?array $ids = null): array
    {
        $rows = $this->rows($this->casos->findForExport($filters, $ids));
        $date = now()->format('Y-m-d');
        $scope = $ids === null ? 'filtrados' : 'selecionados';
        $filename = "casos-{$scope}-{$date}.{$format}";

        if ($format === 'csv') {
            return [
                'content' => $this->toCsv($rows),
                'filename' => $filename,
                'mime' => 'text/csv; charset=UTF-8',
            ];
        }

        return [
            'content' => $this->toXlsx($rows),
            'filename' => $filename,
            'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ];
    }

    /** @param array<int, Caso> $casos
     * @return array<int, array<int, string>>
     */
    private function rows(array $casos): array
    {
        $rows = [[
            'Tratamento',
            'Paciente',
            'Dentista',
            'Valor',
            'Forma de pagamento',
            'Prazo de entrega',
            'Nota fiscal',
            'Status',
            'Observacoes',
            'Data de cadastro',
            'Data de atualizacao',
        ]];

        foreach ($casos as $caso) {
            $rows[] = [
                $caso->getTratamento(),
                $this->pacientes->findById($caso->getPacienteId())?->getNome() ?? '',
                $this->dentistas->findById($caso->getDentistaId())?->getNome() ?? '',
                $caso->getValor(),
                $caso->getFormaPagamento()->label(),
                $caso->getPrazoEntrega()->format('d/m/Y'),
                $caso->getNotaFiscal() ?? '',
                $caso->isActive() ? 'Ativo' : 'Inativo',
                $caso->getObservacoes() ?? '',
                $caso->getCreatedAt()?->format('d/m/Y H:i') ?? '',
                $caso->getUpdatedAt()?->format('d/m/Y H:i') ?? '',
            ];
        }

        return $rows;
    }

    /** @param array<int, array<int, string>> $rows */
    private function toCsv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');

        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn (string $value): string => $this->sanitizeSpreadsheetValue($value), $row), ';');
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return "\xEF\xBB\xBF".$content;
    }

    /** @param array<int, array<int, string>> $rows */
    private function toXlsx(array $rows): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw ValidationException::withMessages([
                'format' => ['Exportacao XLSX indisponivel: extensao ZipArchive nao instalada.'],
            ]);
        }

        $path = tempnam(sys_get_temp_dir(), 'cases-xlsx-');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->relsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheetXml($rows));
        $zip->close();

        $content = file_get_contents($path);
        unlink($path);

        return $content === false ? '' : $content;
    }

    /** @param array<int, array<int, string>> $rows */
    private function sheetXml(array $rows): string
    {
        $xmlRows = [];

        foreach ($rows as $rowIndex => $row) {
            $cells = [];

            foreach ($row as $columnIndex => $value) {
                $reference = $this->columnName($columnIndex + 1).($rowIndex + 1);
                $safeValue = htmlspecialchars($this->sanitizeSpreadsheetValue($value), ENT_XML1 | ENT_COMPAT, 'UTF-8');
                $cells[] = '<c r="'.$reference.'" t="inlineStr"><is><t>'.$safeValue.'</t></is></c>';
            }

            $xmlRows[] = '<row r="'.($rowIndex + 1).'">'.implode('', $cells).'</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetData>'.implode('', $xmlRows).'</sheetData></worksheet>';
    }

    private function sanitizeSpreadsheetValue(string $value): string
    {
        $value = str_replace(["\r\n", "\r", "\n"], ' ', $value);
        $trimmed = ltrim($value);

        if ($trimmed !== '' && preg_match('/^[=+\-@]/', $trimmed) === 1) {
            return "'".$value;
        }

        return $value;
    }

    private function columnName(int $index): string
    {
        $name = '';

        while ($index > 0) {
            $index--;
            $name = chr(65 + ($index % 26)).$name;
            $index = intdiv($index, 26);
        }

        return $name;
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>';
    }

    private function relsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Casos" sheetId="1" r:id="rId1"/></sheets></workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'</Relationships>';
    }
}
