<?php

namespace App\Domain\Finance;

use App\Models\Lpj;
use InvalidArgumentException;

final class FinancialCalculator
{
    public function normalize(string|int|float|null $value, int $scale = 2): string
    {
        if ($value === null || $value === '') {
            return number_format(0, $scale, '.', '');
        }

        $value = trim((string) $value);
        $value = str_replace(['Rp', 'rp', ' '], '', $value);

        if (str_contains($value, ',') && str_contains($value, '.')) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } elseif (str_contains($value, ',')) {
            $value = str_replace(',', '.', $value);
        }

        if (! preg_match('/^-?\d+(?:\.\d+)?$/', $value)) {
            throw new InvalidArgumentException('Nilai keuangan tidak valid.');
        }

        return bcadd($value, '0', $scale);
    }

    public function add(string ...$values): string
    {
        $result = '0.00';
        foreach ($values as $value) {
            $result = bcadd($result, $this->normalize($value), 2);
        }

        return $result;
    }

    public function subtract(string $left, string $right): string
    {
        return bcsub($this->normalize($left), $this->normalize($right), 2);
    }

    public function multiply(string $left, string $right): string
    {
        return bcmul($this->normalize($left, 4), $this->normalize($right, 4), 2);
    }

    public function greaterThan(string $left, string $right): bool
    {
        return bccomp($this->normalize($left), $this->normalize($right), 2) === 1;
    }

    public function greaterThanOrEqual(string $left, string $right): bool
    {
        return bccomp($this->normalize($left), $this->normalize($right), 2) >= 0;
    }

    public function totalBudget(Lpj $lpj): string
    {
        $items = $lpj->relationLoaded('budgetItems') ? $lpj->budgetItems : $lpj->budgetItems()->get();
        $total = '0.00';
        foreach ($items as $item) {
            $total = bcadd($total, $this->normalize((string) $item->budgeted_amount), 2);
        }

        return $total;
    }

    public function totalRealization(Lpj $lpj): string
    {
        $transactions = $lpj->relationLoaded('transactions') ? $lpj->transactions : $lpj->transactions()->get();
        $total = '0.00';
        foreach ($transactions as $transaction) {
            $total = bcadd($total, $this->normalize((string) $transaction->net_amount), 2);
        }

        return $total;
    }

    public function budgetSubtotal(string $volume, string $unitPrice): string
    {
        $volume = $this->normalize($volume, 2);
        $unitPrice = $this->normalize($unitPrice, 2);
        if (bccomp($volume, '0', 2) <= 0 || bccomp($unitPrice, '0', 2) < 0) {
            throw new InvalidArgumentException('Volume harus lebih besar dari nol dan harga satuan tidak boleh negatif.');
        }

        return bcmul($volume, $unitPrice, 2);
    }

    public function netAmount(string $gross, string $tax, string $otherDeduction): string
    {
        $gross = $this->normalize($gross);
        $tax = $this->normalize($tax);
        $otherDeduction = $this->normalize($otherDeduction);
        if (bccomp($gross, '0', 2) <= 0 || bccomp($tax, '0', 2) < 0 || bccomp($otherDeduction, '0', 2) < 0) {
            throw new InvalidArgumentException('Bruto harus lebih besar dari nol dan potongan tidak boleh negatif.');
        }
        if (bccomp(bcadd($tax, $otherDeduction, 2), $gross, 2) === 1) {
            throw new InvalidArgumentException('Total pajak dan potongan tidak boleh melebihi bruto.');
        }

        return bcsub($gross, bcadd($tax, $otherDeduction, 2), 2);
    }

    public function percentage(string $value, string $total): string
    {
        if (bccomp($this->normalize($total), '0.00', 2) === 0) {
            return '0.00';
        }

        return bcmul(bcdiv($this->normalize($value, 4), $this->normalize($total, 4), 6), '100', 2);
    }
}
