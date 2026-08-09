<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Transaction;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * TransferService — D-4, §6.3, INV-2.
 *
 * Una transferencia es dos filas en `transactions` que comparten transfer_group_id,
 * se crean y borran en la misma transacción de base de datos (D-4).
 *
 * -Sin cubre moneda distinta: persiste los dos montos nativos del usuario y
 *  la tasa congelada en cada lado.
 *
 * CA-0.6: probable sin render.
 */
class TransferService
{
    public function __construct(private ConversionService $conversion) {}

    /**
     * Crea una transferencia entre dos cuentas, en el mismo DB::transaction().
     *
     * @param  Account  $from  cuenta origen
     * @param  Account  $to  cuenta destino
     * @param  int  $fromAmountMinor  monto que sale de $from (positivo en el argumento)
     * @param  int  $toAmountMinor  monto que entra en $to (positivo en el argumento)
     * @param  string|null  $occurredAt  ISO-8601 timestamp
     * @return string el transfer_group_id generado
     */
    public function create(
        Account $from,
        Account $to,
        int $fromAmountMinor,
        int $toAmountMinor,
        ?string $occurredAt = null,
    ): string {
        if ($from->id === $to->id) {
            throw new \DomainException('La cuenta origen y destino deben ser distintas.');
        }
        if ($fromAmountMinor <= 0 || $toAmountMinor <= 0) {
            throw new \DomainException('Los montos de transferencia deben ser positivos.');
        }

        $occurredAt ??= now()->toIso8601String();
        $groupId = Str::uuid()->toString();
        $base = $this->baseCurrency();

        DB::transaction(function () use ($from, $to, $fromAmountMinor, $toAmountMinor, $occurredAt, $groupId, $base): void {
            $this->insertTransferRow($from, -$fromAmountMinor, $occurredAt, $groupId, $base);
            $this->insertTransferRow($to, $toAmountMinor, $occurredAt, $groupId, $base);
        });

        return $groupId;
    }

    /**
     * Borra los dos lados de la transferencia identificado por su group_id,
     * en el mismo DB::transaction (D-4, §6.5).
     */
    public function delete(string $transferGroupId): void
    {
        DB::transaction(function () use ($transferGroupId): void {
            Transaction::where('transfer_group_id', $transferGroupId)->delete();
        });
    }

    /**
     * Inserta un lado de la transferencia, calculando la conversión a la moneda
     * base y la tasa congelada correspondientes (D-2). §4.6 últimos [DEBE]:
     * si currency == base, rate = 1e6 y ambos codes = base.
     */
    private function insertTransferRow(Account $acct, int $amountMinor, string $at, string $groupId, string $base): void
    {
        if ($acct->currency_code === $base) {
            $rateMicro = (string) 1_000_000;
            $baseCode = $base;
            $quoteCode = $base;
            $baseAmount = $amountMinor;
        } else {
            $rate = $this->conversion->resolveRate($acct->currency_code, $base, $at);
            $rateMicro = (string) $rate->rate_micro;
            $baseCode = $rate->base_code;
            $quoteCode = $rate->quote_code;
            $baseAmount = (int) Money::toBase(
                $amountMinor,
                $acct->currency_code,
                $rateMicro,
                $baseCode,
                $quoteCode,
            );
        }

        Transaction::create([
            'type' => 'transfer',
            'account_id' => $acct->id,
            'category_id' => null,
            'amount_minor' => $amountMinor,
            'currency_code' => $acct->currency_code,
            'base_amount_minor' => $baseAmount,
            'rate_micro' => $rateMicro,
            'rate_base_code' => $baseCode,
            'rate_quote_code' => $quoteCode,
            'transfer_group_id' => $groupId,
            'occurred_at' => $at,
        ]);
    }

    private function baseCurrency(): string
    {
        return (string) DB::table('settings')->where('key', 'base_currency')->value('value');
    }
}
