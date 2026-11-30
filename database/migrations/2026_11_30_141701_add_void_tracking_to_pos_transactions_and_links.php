<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pos_transactions', function (Blueprint $table): void {
            $table->softDeletes();
            $table->foreignId('voided_by')->nullable()->after('deleted_at')->constrained('users')->nullOnDelete();
            $table->text('void_reason')->nullable()->after('voided_by');
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->foreignId('pos_transaction_id')->nullable()->after('visitor_id')->constrained('pos_transactions')->nullOnDelete();
        });

        Schema::table('tickets', function (Blueprint $table): void {
            $table->foreignId('pos_transaction_id')->nullable()->after('reservation_id')->constrained('pos_transactions')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('pos_transaction_id');
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('pos_transaction_id');
        });

        Schema::table('pos_transactions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('voided_by');
            $table->dropColumn(['deleted_at', 'void_reason']);
        });
    }
};
