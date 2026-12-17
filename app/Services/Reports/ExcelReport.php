<?php

namespace App\Services\Reports;

use App\Models\User;
use OpenSpout\Common\Entity\{Cell, Row};
use OpenSpout\Common\Entity\Style\{Color, Style};
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Planilha com uma aba por bloco e a aba "Controle Exportacao", como no SICODE2. */
final class ExcelReport
{
    /**
     * @param array<string, array{0: array<int, string>, 1: array<int, array<int, mixed>>}> $sheets  nome da aba => [cabeçalhos, linhas]
     * @param array<string, string>                                                          $filters rótulo => valor
     */
    public static function download(string $name, User $user, array $sheets, array $filters): BinaryFileResponse
    {
        $sheets['Controle Exportacao'] = [['Campo', 'Valor'], [
            ['Relatório', $name], ['Usuário', $user->name], ['E-mail', $user->email], ['Data/hora', now()->format('d/m/Y H:i:s')],
            ...array_map(fn ($k, $v) => [$k, $v], array_keys($filters), $filters),
        ]];

        $path   = tempnam(sys_get_temp_dir(), 'desk');
        $head   = (new Style())->withFontBold(true)->withFontColor(Color::WHITE)->withBackgroundColor('143F47');
        $writer = new Writer();
        $writer->openToFile($path);

        foreach (array_keys($sheets) as $i => $title) {
            $sheet = $i === 0 ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
            $sheet->setName(mb_substr($title, 0, 31));
            $writer->addRow(Row::fromValuesWithStyle($sheets[$title][0], $head));

            foreach ($sheets[$title][1] as $row) {
                $writer->addRow(new Row(array_map(self::cell(...), array_values($row))));
            }
        }

        $writer->close();

        return response()->download($path, str($name)->slug() . '-' . now()->format('Y-m-d') . '.xlsx')->deleteFileAfterSend();
    }

    /** Texto nunca vira fórmula, mesmo começando com "=": o conteúdo vem de chamados escritos por qualquer pessoa. */
    private static function cell(mixed $value): Cell
    {
        return match (true) {
            $value instanceof \DateTimeInterface => new Cell\DateTimeCell($value, (new Style())->withFormat('dd/mm/yyyy')),
            is_string($value)                    => new Cell\StringCell($value, null),
            default                              => Cell::fromValue($value),
        };
    }
}
