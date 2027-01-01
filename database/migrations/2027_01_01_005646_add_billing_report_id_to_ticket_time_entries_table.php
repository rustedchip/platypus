<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_time_entries', function (Blueprint $table) {
            $table->foreignId('billing_report_id')->nullable()->after('user_id')->constrained('billing_reports')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ticket_time_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('billing_report_id');
        });
    }
};
