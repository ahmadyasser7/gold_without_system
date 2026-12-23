<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Remove the unused 2206, 2207, and 56 account trees from every workspace.
     *
     * The database foreign keys deliberately remain enabled. If any account in
     * these trees is used by the system, the transaction rolls back completely.
     */
    public function up(): void
    {
        DB::transaction(function () {
            $accounts = DB::table('accounting_accounts')
                ->whereIn('code', ['2206', '2207', '56'])
                ->get(['id', 'level']);

            $frontier = $accounts->pluck('id');

            while ($frontier->isNotEmpty()) {
                $children = DB::table('accounting_accounts')
                    ->whereIn('parent_id', $frontier)
                    ->get(['id', 'level']);

                $accounts = $accounts->merge($children);
                $frontier = $children->pluck('id');
            }

            $accounts
                ->unique('id')
                ->groupBy('level')
                ->sortKeysDesc()
                ->each(function ($levelAccounts) {
                    DB::table('accounting_accounts')
                        ->whereIn('id', $levelAccounts->pluck('id'))
                        ->delete();
                });
        });
    }

    /**
     * This cleanup cannot reconstruct deleted account records.
     */
    public function down(): void
    {
        // Intentionally irreversible.
    }
};
