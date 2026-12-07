<?php

namespace App\Services;

use App\Models\Event;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExportService
{
    /**
     * Export registrations iterable (supports LazyCollection) to downloadable .xlsx spreadsheet.
     */
    public function exportParticipants(iterable $registrations, ?Event $event = null): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Peserta');

        $headers = [
            'No',
            'Kode Registrasi',
            'Kegiatan',
            'Nama Peserta',
            'NIM / NIP',
            'Email',
            'No. Telepon',
            'Institusi',
            'Status Pendaftaran',
            'Status Kehadiran',
            'Status Pembayaran',
            'Nomor Sertifikat',
            'Tanggal Daftar',
        ];

        $sheet->fromArray($headers, null, 'A1');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ];
        $sheet->getStyle('A1:M1')->applyFromArray($headerStyle);

        $row = 2;
        $index = 1;
        foreach ($registrations as $reg) {
            $sheet->fromArray([
                $index++,
                $this->sanitizeCell($reg->registration_code),
                $this->sanitizeCell($reg->event?->title),
                $this->sanitizeCell($reg->user?->name),
                $this->sanitizeCell($reg->user?->nim_nip),
                $this->sanitizeCell($reg->user?->email),
                $this->sanitizeCell($reg->user?->phone),
                $this->sanitizeCell($reg->user?->institution),
                strtoupper($reg->registration_status),
                strtoupper($reg->attendance_status),
                strtoupper($reg->payment?->payment_status ?? 'unpaid'),
                $this->sanitizeCell($reg->certificate?->certificate_number),
                $reg->registered_at?->format('Y-m-d H:i') ?? '-',
            ], null, 'A'.$row);
            $row++;
        }

        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = $event
            ? 'peserta-'.$event->slug.'-'.now()->format('Ymd-His').'.xlsx'
            : 'semua-peserta-'.now()->format('Ymd-His').'.xlsx';

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function sanitizeCell(?string $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        if ($value !== '-' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
