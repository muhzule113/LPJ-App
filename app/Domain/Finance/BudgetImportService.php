<?php

namespace App\Domain\Finance;

use App\Models\ExpenseCategory;
use App\Models\MeasurementUnit;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

final class BudgetImportService
{
    private const MAX_BYTES = 10 * 1024 * 1024;

    private const MAX_ROWS = 500;

    /**
     * Read an XLSX/XLS/CSV file without persisting it and return a server-validated preview.
     * Financial values remain strings until the workflow calculates their DECIMAL values.
     *
     * @return array{rows: list<array<string, mixed>>, errors: list<array{row:int, message:string}>, headers:list<string>}
     */
    public function preview(UploadedFile $upload): array
    {
        $this->assertUpload($upload);

        try {
            $readerType = match (strtolower($upload->getClientOriginalExtension())) {
                'xlsx' => 'Xlsx',
                'xls' => 'Xls',
                'csv' => 'Csv',
            };
            $reader = IOFactory::createReader($readerType);
            $reader->setReadDataOnly(true);
            $sheet = $reader->load($upload->getRealPath())->getActiveSheet();
            $rawRows = $sheet->toArray(null, true, true, true);
        } catch (Throwable $exception) {
            throw ValidationException::withMessages(['file' => 'File Excel/CSV tidak dapat dibaca. Pastikan format dan isinya valid.']);
        }

        if (count($rawRows) < 2) {
            throw ValidationException::withMessages(['file' => 'File impor harus memiliki header dan minimal satu baris data.']);
        }

        $headerRow = array_shift($rawRows);
        $columns = $this->mapColumns($headerRow);
        $missing = collect(['category', 'description', 'volume', 'unit_price'])
            ->reject(fn (string $key): bool => array_key_exists($key, $columns))
            ->map(fn (string $key): string => match ($key) {
                'category' => 'Kategori',
                'description' => 'Uraian',
                'volume' => 'Volume',
                'unit_price' => 'Harga Satuan',
            })->values()->all();

        if ($missing !== []) {
            throw ValidationException::withMessages(['file' => 'Header wajib tidak lengkap: '.implode(', ', $missing).'.']);
        }

        $errors = [];
        $rows = [];
        $dataRowNumber = 1;
        foreach ($rawRows as $rawRow) {
            $dataRowNumber++;
            if ($this->isBlankRow($rawRow)) {
                continue;
            }
            if (count($rows) >= self::MAX_ROWS) {
                $errors[] = ['row' => $dataRowNumber, 'message' => 'Maksimum '.self::MAX_ROWS.' baris per impor.'];
                break;
            }

            $rowErrors = [];
            $categoryLabel = $this->value($rawRow, $columns['category']);
            $description = $this->value($rawRow, $columns['description']);
            $unitLabel = array_key_exists('unit', $columns) ? $this->value($rawRow, $columns['unit']) : '';
            $code = array_key_exists('code', $columns) ? $this->value($rawRow, $columns['code']) : null;
            $volumeRaw = $this->value($rawRow, $columns['volume']);
            $unitPriceRaw = $this->value($rawRow, $columns['unit_price']);

            $category = $this->findCategory($categoryLabel);
            if (! $category) {
                $rowErrors[] = 'Kategori tidak aktif/tidak ditemukan: '.$categoryLabel;
            }
            $measurementUnit = $unitLabel === '' ? null : $this->findMeasurementUnit($unitLabel);
            if ($unitLabel !== '' && ! $measurementUnit) {
                $rowErrors[] = 'Satuan tidak aktif/tidak ditemukan: '.$unitLabel;
            }
            if ($description === '') {
                $rowErrors[] = 'Uraian wajib diisi.';
            }

            try {
                $volume = app(FinancialCalculator::class)->normalize($volumeRaw);
                $unitPrice = app(FinancialCalculator::class)->normalize($unitPriceRaw);
                $subtotal = app(FinancialCalculator::class)->budgetSubtotal($volume, $unitPrice);
            } catch (Throwable $exception) {
                $rowErrors[] = $exception->getMessage();
                $volume = $unitPrice = $subtotal = '0.00';
            }

            if ($rowErrors !== []) {
                $errors[] = ['row' => $dataRowNumber, 'message' => implode(' ', array_unique($rowErrors))];

                continue;
            }

            $rows[] = [
                'code' => $code !== '' ? $code : null,
                'description' => $description,
                'expense_category_id' => $category->id,
                'category_label' => $category->code.' · '.$category->name,
                'measurement_unit_id' => $measurementUnit?->id,
                'unit_label' => $measurementUnit?->code.' · '.$measurementUnit?->name,
                'volume' => $volume,
                'unit_price' => $unitPrice,
                'subtotal' => $subtotal,
            ];
        }

        return ['rows' => $rows, 'errors' => $errors, 'headers' => array_values(array_filter(array_map($this->stringValue(...), $headerRow)))];
    }

    private function assertUpload(UploadedFile $upload): void
    {
        $extension = strtolower($upload->getClientOriginalExtension());
        if ($upload->getSize() > self::MAX_BYTES || ! in_array($extension, ['xlsx', 'xls', 'csv'], true)) {
            throw ValidationException::withMessages(['file' => 'Gunakan file XLSX, XLS, atau CSV maksimum 10 MB.']);
        }
    }

    /** @param array<string|int, mixed> $headerRow */
    private function mapColumns(array $headerRow): array
    {
        $aliases = [
            'code' => ['kode', 'code', 'kode item'],
            'category' => ['kategori', 'category', 'kode kategori'],
            'description' => ['uraian', 'deskripsi', 'description'],
            'volume' => ['volume', 'qty', 'kuantitas'],
            'unit' => ['satuan', 'unit'],
            'unit_price' => ['harga satuan', 'unit price', 'harga'],
        ];
        $columns = [];
        foreach ($headerRow as $column => $header) {
            $normalized = $this->normalizeHeader($this->stringValue($header));
            foreach ($aliases as $key => $accepted) {
                if (in_array($normalized, $accepted, true)) {
                    $columns[$key] = $column;
                    break;
                }
            }
        }

        return $columns;
    }

    private function normalizeHeader(string $header): string
    {
        return trim((string) preg_replace('/\s+/', ' ', mb_strtolower($header)));
    }

    private function stringValue(mixed $value): string
    {
        return trim((string) ($value ?? ''));
    }

    /** @param array<string|int, mixed> $row */
    private function value(array $row, string|int $column): string
    {
        return $this->stringValue($row[$column] ?? null);
    }

    /** @param array<string|int, mixed> $row */
    private function isBlankRow(array $row): bool
    {
        return collect($row)->every(fn (mixed $value): bool => $this->stringValue($value) === '');
    }

    private function findCategory(string $label): ?ExpenseCategory
    {
        return ExpenseCategory::query()->where('is_active', true)->where(function ($query) use ($label): void {
            $query->where('code', $label)->orWhere('name', $label);
        })->first();
    }

    private function findMeasurementUnit(string $label): ?MeasurementUnit
    {
        return MeasurementUnit::query()->where('is_active', true)->where(function ($query) use ($label): void {
            $query->where('code', $label)->orWhere('name', $label);
        })->first();
    }
}
