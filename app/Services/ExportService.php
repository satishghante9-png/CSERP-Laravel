<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Support\Tenancy;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * PDF and Excel exports used by reports and documents.
 *
 * Every export is written to the audit log (v1.0.1, approved decision P6) with NON-PERSONAL metadata only:
 * user ID and role, timestamp, export type (route name / report key), format, authorised college ID(s),
 * course ID where applicable, date range and row count.
 * Never logged: search text, student names, mobile numbers, other personal data, file names
 * (they can contain receipt or student numbers) or the exported records themselves.
 */
class ExportService
{
    /** Only these request fields may be logged, and only when they match the expected non-personal format. */
    protected const DATE_FIELDS = ['from', 'to', 'date', 'month', 'year'];

    public function pdf(string $view, array $data, string $filename, string $orientation = 'portrait', bool $download = false)
    {
        $data['college'] ??= Tenancy::activeCollege() ?? auth()->user()?->college;
        $this->audit('pdf', $this->countRows($data));
        $pdf = Pdf::loadView($view, $data)->setPaper('a4', $orientation)->setOption(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false, 'isFontSubsettingEnabled' => true]);

        return $download ? $pdf->download($filename) : $pdf->stream($filename);
    }

    public function excel(string $title, array $columns, iterable $rows, string $filename, array $totals = []): StreamedResponse
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $title), 0, 31) ?: 'Report');
        $college = Tenancy::activeCollege() ?? auth()->user()?->college;
        $sheet->setCellValue('A1', $college?->name ?? config('app.name'));
        $sheet->setCellValue('A2', $title.'  (Generated '.now()->format('d-m-Y H:i').')');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $r = 4;
        $c = 1;
        foreach ($columns as $label) {
            $sheet->setCellValue([$c++, $r], $label);
        }
        $last = count($columns);
        $headerRange = 'A4:'.\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(max(1, $last)).'4';
        $sheet->getStyle($headerRange)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('172554');
        $rowCount = 0;
        foreach ($rows as $row) {
            $r++;
            $rowCount++;
            $c = 1;
            foreach (array_values((array) $row) as $v) {
                // prevent spreadsheet formula injection
                if (is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) && ! is_numeric($v)) {
                    $v = "'".$v;
                }
                $sheet->setCellValue([$c++, $r], $v);
            }
        }
        if ($totals) {
            $r++;
            $c = 1;
            foreach ($totals as $v) {
                $sheet->setCellValue([$c++, $r], $v);
            }
            $sheet->getStyle("A{$r}:".\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(max(1, $last)).$r)->getFont()->setBold(true);
        }
        for ($i = 1; $i <= $last; $i++) {
            $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
        }

        $this->audit('xlsx', $rowCount);

        return new StreamedResponse(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /** Row count of a PDF export: report rows, result lists, merit-list entries, or 1 for a single document. */
    protected function countRows(array $data): int
    {
        foreach (['rows', 'results'] as $k) {
            if (isset($data[$k]) && (is_array($data[$k]) || $data[$k] instanceof \Countable)) {
                return count($data[$k]);
            }
        }
        if (isset($data['list']) && method_exists($data['list'], 'entries')) {
            return (int) $data['list']->entries()->count();
        }

        return 1;
    }

    /** Writes the export audit entry. Never breaks the export itself. */
    protected function audit(string $format, int $rows): void
    {
        try {
            $user = auth()->user();
            $request = request();
            $route = $request?->route();
            $type = $route?->getName() ?? 'unnamed';
            $key = $route?->parameter('key');
            if (is_string($key) && preg_match('/^[a-z0-9-]{1,60}$/', $key)) {
                $type .= ':'.$key; // fixed report keys such as "student-register", never user text
            }
            $scope = Tenancy::scopeIds();
            $collegeIds = $scope === null ? 'all' : array_values(array_filter(array_map('intval', $scope)));
            $range = [];
            foreach (self::DATE_FIELDS as $f) {
                $v = (string) $request?->query($f, $request?->input($f, ''));
                if ($v !== '' && preg_match('/^\d{4}(-\d{2}){0,2}$|^\d{1,2}$/', $v)) {
                    $range[$f] = $v;
                }
            }
            $courseId = $request?->input('course_id');
            ActivityLog::create([
                'user_id' => $user?->id,
                'college_id' => is_array($collegeIds) && count($collegeIds) === 1 ? $collegeIds[0] : null,
                'module' => 'export',
                'action' => $format,
                'description' => "Export {$type} ({$format}), {$rows} row(s)",
                'properties' => [
                    'role' => $user?->roles->pluck('slug')->implode(','),
                    'export_type' => $type,
                    'format' => $format,
                    'college_ids' => $collegeIds,
                    'course_id' => is_numeric($courseId) ? (int) $courseId : null,
                    'date_range' => $range ?: null,
                    'rows' => $rows,
                ],
                'ip_address' => null,
                'user_agent' => null,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
