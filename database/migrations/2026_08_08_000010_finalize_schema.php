<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fase 0 — Paso final del esquema (§4.11, B-7, B-8):
 *   - índice parcial idx_tx_date (no expresable con Schema Builder)
 *   - vista v_account_balances (no existe Schema::createView)
 *   - semilla de los ajustes obligatorios de settings (idempotente)
 *
 * En dispositivo corre migrate --force; nunca db:seed (N-4).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Índice parcial — solo sobre filas vivas (deleted_at IS NULL).
        DB::statement(
            'CREATE INDEX idx_tx_date ON transactions(occurred_at DESC) WHERE deleted_at IS NULL'
        );

        // Vista de saldos derivada (D-3): nunca es fuente de verdad.
        DB::statement(<<<'SQL'
            CREATE VIEW v_account_balances AS
            SELECT
              a.id                AS account_id,
              a.currency_code     AS currency_code,
              a.initial_balance_minor + COALESCE(SUM(t.amount_minor), 0) AS balance_minor
            FROM accounts a
            LEFT JOIN transactions t
              ON t.account_id = a.id AND t.deleted_at IS NULL
            GROUP BY a.id
        SQL);

        // Semilla de settings (§4.1) — idempotente vía INSERT OR IGNORE.
        $now = now()->toIso8601String();
        $defaults = [
            // B-8 / DP-9: schema_version = versión del formato de datos del usuario
            // que sirve para validar respaldos importados (CA-2.5). No espejo de
            // la tabla migrations.
            ['key' => 'schema_version',  'value' => '1'],
            ['key' => 'base_currency',   'value' => 'USD'],
            ['key' => 'decimal_separator', 'value' => ','],
            ['key' => 'group_separator', 'value' => '.'],
            ['key' => 'locale',          'value' => 'es_VE'],
            ['key' => 'first_run_completed', 'value' => '0'],
        ];

        foreach ($defaults as $row) {
            DB::table('settings')->insertOrIgnore($row);
        }
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_account_balances');
        DB::statement('DROP INDEX IF EXISTS idx_tx_date');
    }
};
