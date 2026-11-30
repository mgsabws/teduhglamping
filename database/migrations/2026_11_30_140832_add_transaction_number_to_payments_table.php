<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->string('transaction_number')->nullable()->unique()->after('reservation_id');
        });

        foreach (DB::table('payments')->select('id')->orderBy('id')->cursor() as $payment) {
            DB::table('payments')->where('id', $payment->id)->update([
                'transaction_number' => 'TRX-'.str_pad((string) $payment->id, 10, '0', STR_PAD_LEFT),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropUnique(['transaction_number']);
            $table->dropColumn('transaction_number');
        });
    }
};
