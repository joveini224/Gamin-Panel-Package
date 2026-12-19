<?php

namespace Gamino\Panel\Modules\Core\DataTable;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TableExporter
{
    /**
     * @param  array<int, Column>  $columns
     * @param  Collection<int, mixed>  $records
     */
    public function export(
        string $format,
        string $title,
        array $columns,
        Collection $records,
    ): StreamedResponse|Response|View {
        $exportColumns = array_values(array_filter(
            $columns,
            static fn (Column $col): bool => $col->isExportable,
        ));

        $rows = $records->map(static function (mixed $record) use ($exportColumns): array {
            return array_map(
                static fn (Column $col): string => $col->resolvePlainValue($record),
                $exportColumns,
            );
        })->all();

        $headers = array_map(static fn (Column $col): string => $col->label, $exportColumns);
        $slug = Str::slug($title) ?: 'export';
        $timestamp = now()->format('Y-m-d_H-i');

        return match (strtolower($format)) {
            'csv' => $this->streamCsv("{$slug}_{$timestamp}.csv", $headers, $rows),
            'excel', 'xls' => $this->downloadExcelHtml("{$slug}_{$timestamp}.xls", $title, $headers, $rows),
            'pdf', 'print' => view('core::datatable.print', [
                'title' => $title,
                'headers' => $headers,
                'rows' => $rows,
                'autoPrint' => strtolower($format) === 'print' || strtolower($format) === 'pdf',
                'isPdfHint' => strtolower($format) === 'pdf',
            ]),
            default => abort(404),
        };
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, string>>  $rows
     */
    private function streamCsv(string $filename, array $headers, array $rows): StreamedResponse
    {
        return response()->streamDownload(static function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for proper Persian/Unicode rendering in Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, string>>  $rows
     */
    private function downloadExcelHtml(string $filename, string $title, array $headers, array $rows): Response
    {
        $dir = (string) config('locales.supported.'.app()->getLocale().'.dir', 'rtl');
        $html = view('core::datatable.excel', [
            'title' => $title,
            'headers' => $headers,
            'rows' => $rows,
            'dir' => $dir,
        ])->render();

        return response("\xEF\xBB\xBF".$html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }
}
