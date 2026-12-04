<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('packages') && !Schema::hasColumn('packages', 'renewal_price')) {
            Schema::table('packages', function (Blueprint $table) {
                $table->decimal('renewal_price', 10, 2)->nullable()->after('price');
            });
        }

        if (Schema::hasTable('packages') && Schema::hasColumn('packages', 'renewal_price')) {
            DB::table('packages')
                ->whereRaw('LOWER(term) = ?', ['yearly'])
                ->whereRaw('LOWER(title) LIKE ?', ['%standard%'])
                ->whereNull('renewal_price')
                ->update(['renewal_price' => 2999.00]);

            DB::table('packages')
                ->whereRaw('LOWER(term) = ?', ['yearly'])
                ->whereRaw('LOWER(title) LIKE ?', ['%premium%'])
                ->whereNull('renewal_price')
                ->update(['renewal_price' => 4500.00]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('packages') && Schema::hasColumn('packages', 'renewal_price')) {
            Schema::table('packages', function (Blueprint $table) {
                $table->dropColumn('renewal_price');
            });
        }
    }
};

