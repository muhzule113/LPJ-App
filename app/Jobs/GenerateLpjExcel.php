<?php

namespace App\Jobs;

use App\Domain\Audit\AuditLogger;
use App\Enums\ExportStatus;
use App\Models\DocumentExport;
use App\Models\File;
use App\Notifications\LpjStatusNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class GenerateLpjExcel implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(public int $exportId) {}

    public function handle(AuditLogger $audit): void
    {
        $export = DocumentExport::with('version.lpj', 'requester')->findOrFail($this->exportId);
        if ($export->status === ExportStatus::Completed) {
            return;
        }
        $export->update(['status' => 'processing', 'started_at' => now('UTC')]);
        try {
            $snapshot = $export->version->snapshot_json;
            $book = new Spreadsheet;
            $summary = $book->getActiveSheet()->setTitle('Ringkasan');
            $summary->fromArray([['Sistem LPJ', $snapshot['organization']['name'] ?? ''], ['Nomor', $snapshot['identity']['official_number'] ?: $snapshot['identity']['draft_number']], ['Judul', $snapshot['identity']['title']], ['Versi', $snapshot['version_number']], ['Checksum', $export->version->checksum_sha256], ['Anggaran', null], ['Realisasi', null]], null, 'A1');
            $summary->setCellValueExplicit('B6', (string) ($snapshot['financial_totals']['budget'] ?? '0.00'), DataType::TYPE_NUMERIC);
            $summary->setCellValueExplicit('B7', (string) ($snapshot['financial_totals']['realization'] ?? '0.00'), DataType::TYPE_NUMERIC);
            $budget = $book->createSheet()->setTitle('Anggaran vs Realisasi');
            $budget->fromArray([['Kategori', 'Uraian', 'Volume', 'Satuan', 'Harga Satuan', 'Subtotal']], null, 'A1');
            foreach ($snapshot['budget'] ?? [] as $row => $item) {
                $line = $row + 2;
                $budget->fromArray([[$item['category'], $item['description'], null, $item['unit'], null, null]], null, 'A'.$line);
                $budget->setCellValueExplicit('C'.$line, (string) $item['volume'], DataType::TYPE_NUMERIC);
                $budget->setCellValueExplicit('E'.$line, (string) $item['unit_price'], DataType::TYPE_NUMERIC);
                $budget->setCellValueExplicit('F'.$line, (string) $item['subtotal'], DataType::TYPE_NUMERIC);
            }
            $transactions = $book->createSheet()->setTitle('Transaksi');
            $transactions->fromArray([['Tanggal', 'Nomor Bukti', 'Penerima', 'Uraian', 'Kategori', 'Bruto', 'Pajak', 'Potongan', 'Netto']], null, 'A1');
            foreach ($snapshot['transactions'] ?? [] as $row => $item) {
                $line = $row + 2;
                $transactions->fromArray([[$item['date'], $item['receipt_number'], $item['payee'], $item['description'], $item['category'], null, null, null, null]], null, 'A'.$line);
                foreach (['F' => 'gross', 'G' => 'tax', 'H' => 'other_deduction', 'I' => 'net'] as $column => $key) {
                    $transactions->setCellValueExplicit($column.$line, (string) $item[$key], DataType::TYPE_NUMERIC);
                }
            }
            $attachments = $book->createSheet()->setTitle('Daftar Lampiran');
            $attachments->fromArray([['Jenis', 'Judul/Nama', 'Deskripsi']], null, 'A1');
            foreach ($snapshot['attachments'] ?? [] as $row => $item) {
                $attachments->fromArray([['Lampiran', $item['title'], $item['description']]], null, 'A'.($row + 2));
            }
            foreach ($book->getAllSheets() as $sheet) {
                $sheet->getColumnDimension('A')->setAutoSize(true);
                $sheet->freezePane('A2');
            }
            $tmp = tempnam(storage_path('app/private'), 'lpj-xlsx-');
            (new Xlsx($book))->save($tmp);
            $contents = file_get_contents($tmp);
            @unlink($tmp);
            $path = 'exports/'.$export->version->public_id.'/lpj-'.$export->version->version_number.'.xlsx';
            Storage::disk('local')->put($path, $contents);
            $file = File::create(['disk' => 'local', 'path' => $path, 'original_name' => 'LPJ-'.$export->version->version_number.'.xlsx', 'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'extension' => 'xlsx', 'size_bytes' => strlen($contents), 'sha256' => hash('sha256', $contents), 'uploaded_by' => $export->requested_by, 'scan_status' => 'clean', 'scanned_at' => now('UTC')]);
            $export->update(['status' => 'completed', 'file_id' => $file->id, 'completed_at' => now('UTC'), 'expires_at' => now('UTC')->addDays(7)]);
            $audit->record('export.completed', $export, ['status' => 'processing'], ['status' => 'completed', 'format' => 'xlsx'], $export->requested_by);
            $export->requester?->notify(new LpjStatusNotification('Ekspor Excel selesai', 'Ekspor Excel untuk LPJ '.$export->version->lpj->title.' telah selesai dan dapat diunduh.', $export->version->lpj->public_id));
        } catch (Throwable $exception) {
            $export->update(['status' => 'failed', 'error_code' => 'XLSX_GENERATION_FAILED', 'error_message' => Str::limit($exception->getMessage(), 500)]);
            $audit->record('export.failed', $export, ['status' => 'processing'], ['status' => 'failed', 'error_code' => 'XLSX_GENERATION_FAILED'], $export->requested_by);
            if (! $this->job || $this->attempts() >= $this->tries) {
                $export->requester?->notify(new LpjStatusNotification('Ekspor Excel gagal', 'Ekspor Excel untuk LPJ '.$export->version->lpj->title.' gagal dibuat. Periksa antrean atau coba lagi.', $export->version->lpj->public_id));
            }
            throw $exception;
        }
    }
}
