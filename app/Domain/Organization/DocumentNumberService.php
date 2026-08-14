<?php

namespace App\Domain\Organization;

use App\Models\DocumentNumberSequence;
use App\Models\Lpj;
use Illuminate\Support\Carbon;

final class DocumentNumberService
{
    public function next(Lpj $lpj): string
    {
        $year = (int) $lpj->fiscalYear->year;
        $sequence = DocumentNumberSequence::query()
            ->where('organization_id', $lpj->organization_id)
            ->where('unit_id', $lpj->unit_id)
            ->where('document_type', 'LPJ')
            ->where('fiscal_year', $year)
            ->lockForUpdate()
            ->first();

        if (! $sequence) {
            DocumentNumberSequence::query()->firstOrCreate([
                'organization_id' => $lpj->organization_id,
                'unit_id' => $lpj->unit_id,
                'document_type' => 'LPJ',
                'fiscal_year' => $year,
            ], [
                'prefix_pattern' => 'LPJ/{UNIT}/{NUMBER}/{ROMAN_MONTH}/{YEAR}',
                'last_number' => 0,
            ]);
            $sequence = DocumentNumberSequence::query()
                ->where('organization_id', $lpj->organization_id)
                ->where('unit_id', $lpj->unit_id)
                ->where('document_type', 'LPJ')
                ->where('fiscal_year', $year)
                ->lockForUpdate()
                ->firstOrFail();
        }

        $sequence->increment('last_number');
        $number = (int) $sequence->fresh()->last_number;
        $month = Carbon::parse($lpj->starts_at)->month;

        return strtr($sequence->prefix_pattern, [
            '{UNIT}' => $lpj->unit->code,
            '{TYPE}' => 'LPJ',
            '{NUMBER}' => str_pad((string) $number, 4, '0', STR_PAD_LEFT),
            '{MONTH}' => str_pad((string) $month, 2, '0', STR_PAD_LEFT),
            '{ROMAN_MONTH}' => $this->romanMonth($month),
            '{YEAR}' => (string) $year,
        ]);
    }

    private function romanMonth(int $month): string
    {
        return ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$month] ?? 'I';
    }
}
