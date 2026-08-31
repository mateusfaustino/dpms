<?php

namespace App\Modules\PatientManagement\Application\Services;

use App\Modules\PatientManagement\Domain\Entities\Paciente;
use App\Modules\PatientManagement\Domain\Repositories\PacienteRepositoryInterface;
use App\Modules\PatientManagement\Domain\ValueObjects\Endereco;
use App\Modules\PatientManagement\Domain\ValueObjects\PacienteListFilters;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class ExportPacientesUseCase
{
    public function __construct(
        private PacienteRepositoryInterface $pacienteRepository,
    ) {}

    /**
     * @param  array<int, string>|null  $ids
     * @return array{content: string, filename: string, mime: string}
     */
    public function execute(string $format, PacienteListFilters $filters, ?array $ids = null): array
    {
        $pacientes = $this->pacienteRepository->findForExport($filters, $ids);
        $rows = $this->rows($pacientes);
        $date = now()->format('Y-m-d');
        $scope = $ids === null ? 'filtrados' : 'selecionados';
        $filename = "pacientes-{$scope}-{$date}.{$format}";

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

    /**
     * @param  array<int, Paciente>  $pacientes
     * @return array<int, array<int, string>>
     */
    private function rows(array $pacientes): array
    {
        $rows = [[
            'Nome',
            'CPF',
            'E-mail',
            'Data de nascimento',
            'Status',
            'Primeiro caso',
            'Endereco',
            'Data de cadastro',
            'Data de atualizacao',
        ]];

        foreach ($pacientes as $paciente) {
            $rows[] = [
                $paciente->getNome(),
                $this->formatCpf($paciente->getCpf()),
                $paciente->getEmail() ?? '',
                $paciente->getDataNascimento()?->format('d/m/Y') ?? '',
                $paciente->isActive() ? 'Ativo' : 'Inativo',
                $paciente->getPrimeiroCaso() ?? '',
                $this->formatEndereco($paciente->getEndereco()),
                $paciente->getCreatedAt()?->format('d/m/Y H:i') ?? '',
                $paciente->getUpdatedAt()?->format('d/m/Y H:i') ?? '',
            ];
        }

        return $rows;
    }

    private function formatEndereco(?Endereco $endereco): string
    {
        if ($endereco === null) {
            return '';
        }

        $ruaComNumero = $this->join([$endereco->rua, $endereco->numero], ', ');

        return $this->join([$ruaComNumero, $endereco->bairro, $endereco->cidade], ' - ');
    }

    /**
     * @param  array<int, string|null>  $parts
     */
    private function join(array $parts, string $separator): string
    {
        $filtered = array_values(array_filter(
            array_map(static fn (?string $part): ?string => $part === null ? null : trim($part), $parts),
            static fn (?string $part): bool => $part !== null && $part !== '',
        ));

        return implode($separator, $filtered);
    }

    private function formatCpf(?string $cpf): string
    {
        if ($cpf === null || $cpf === '') {
            return '';
        }

        $digits = preg_replace('/\D/', '', $cpf);

        if ($digits === null || strlen($digits) !== 11) {
            return $cpf;
        }

        return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $digits) ?? $cpf;
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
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

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function toXlsx(array $rows): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw ValidationException::withMessages([
                'format' => ['Exportacao XLSX indisponivel: extensao ZipArchive nao instalada.'],
            ]);
        }

        $path = tempnam(sys_get_temp_dir(), 'patients-xlsx-');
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

    /**
     * @param  array<int, array<int, string>>  $rows
     */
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
            .'<sheets><sheet name="Pacientes" sheetId="1" r:id="rId1"/></sheets></workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'</Relationships>';
    }
}
