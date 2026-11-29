<?php

namespace App\Modules\Reports\Services;

use Carbon\Carbon;
use Symfony\Component\HttpFoundation\Response;

/** Ekspor CSV, Excel (.xlsx), dan PDF dari tabel yang sudah disusun ReportBuilder. */
class ReportExporter
{
    public const FORMATS = ['csv', 'xlsx', 'pdf'];

    public static function available(string $format): bool
    {
        return match ($format) {
            'csv' => true,
            'xlsx' => class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class),
            'pdf' => class_exists(\Barryvdh\DomPDF\Facade\Pdf::class),
            default => false,
        };
    }

    /**
     * @param  array{title:string, tables:list<array<string, mixed>>}  $report
     * @param  array{period:string, group:string, user:string}  $meta
     */
    public function download(string $format, array $report, array $meta, string $basename): Response
    {
        return match ($format) {
            'csv' => $this->csv($report, $meta, $basename),
            'xlsx' => $this->xlsx($report, $meta, $basename),
            'pdf' => $this->pdf($report, $meta, $basename),
        };
    }

    /** Cegah rumus Excel dari teks yang berawalan = + - @. */
    private function safe(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        return $value;
    }

    private function csv(array $report, array $meta, string $basename): Response
    {
        return response()->streamDownload(function () use ($report, $meta) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['KARAKSA WASTE — Kelompok KKN 30 UNTARA']);
            fputcsv($out, [$report['title']]);
            fputcsv($out, [__('Periode'), $meta['period']]);
            fputcsv($out, [__('Dibuat'), now()->format('d/m/Y H:i'), $meta['user']]);

            foreach ($report['tables'] as $t) {
                fputcsv($out, []);
                fputcsv($out, [$t['title']]);
                fputcsv($out, array_map(fn ($c) => $c['label'], $t['columns']));

                foreach ($t['rows'] as $row) {
                    fputcsv($out, array_map(fn ($v) => $this->safe($v), $row));
                }

                if ($t['total']) {
                    fputcsv($out, array_map(fn ($v) => $this->safe($v), $t['total']));
                }
            }

            fclose($out);
        }, $basename.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function xlsx(array $report, array $meta, string $basename): Response
    {
        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $book->getProperties()->setCreator('KARAKSA WASTE')->setTitle($report['title']);
        $formats = ['int' => '#,##0', 'dec' => '#,##0.00', 'rp' => '#,##0'];

        foreach ($report['tables'] as $i => $t) {
            $sheet = $i === 0 ? $book->getActiveSheet() : $book->createSheet();
            $sheet->setTitle(mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $t['title']), 0, 31));

            $sheet->setCellValue('A1', 'KARAKSA WASTE — Kelompok KKN 30 UNTARA');
            $sheet->setCellValue('A2', $report['title'].' · '.$t['title']);
            $sheet->setCellValue('A3', __('Periode').': '.$meta['period']);
            $sheet->setCellValue('A4', __('Dibuat').': '.now()->format('d/m/Y H:i').' · '.$meta['user']);
            $sheet->getStyle('A1:A2')->getFont()->setBold(true);

            $headRow = 6;

            foreach ($t['columns'] as $c => $col) {
                $letter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c + 1);
                $sheet->setCellValue($letter.$headRow, $col['label']);
            }

            $last = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($t['columns']));
            $sheet->getStyle("A{$headRow}:{$last}{$headRow}")->getFont()->setBold(true);

            $r = $headRow + 1;
            $all = $t['rows'];

            if ($t['total']) {
                $all[] = $t['total'];
            }

            foreach ($all as $row) {
                foreach ($row as $c => $value) {
                    $letter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c + 1);
                    $type = $t['columns'][$c]['type'];

                    if ($value === null) {
                        continue;
                    }

                    if ($type === 'text') {
                        $sheet->setCellValueExplicit($letter.$r, (string) $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    } else {
                        $sheet->setCellValue($letter.$r, (float) $value);
                        $sheet->getStyle($letter.$r)->getNumberFormat()->setFormatCode($formats[$type] ?? '#,##0.00');
                    }
                }

                $r++;
            }

            if ($t['total']) {
                $sheet->getStyle('A'.($r - 1).':'.$last.($r - 1))->getFont()->setBold(true);
            }

            foreach (range(1, count($t['columns'])) as $n) {
                $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($n))->setAutoSize(true);
            }
        }

        $book->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($book) {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
        }, $basename.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function pdf(array $report, array $meta, string $basename): Response
    {
        $wide = collect($report['tables'])->contains(fn ($t) => count($t['columns']) > 5);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.pdf', ['report' => $report, 'meta' => $meta, 'generatedAt' => Carbon::now()])
            ->setPaper('a4', $wide ? 'landscape' : 'portrait')
            ->download($basename.'.pdf');
    }
}
