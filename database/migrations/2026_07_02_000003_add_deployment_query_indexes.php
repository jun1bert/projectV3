<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->index(['client_id', 'date', 'status'], 'appointments_client_date_status_idx');
            $table->index(['status', 'date'], 'appointments_status_date_idx');
            $table->index(['service_package_id', 'status'], 'appointments_package_status_idx');
        });
        Schema::table('appointment_participant_service', function (Blueprint $table) {
            $table->index(['scheduled_date', 'status'], 'participant_service_schedule_status_idx');
        });
        Schema::table('service_packages', function (Blueprint $table) {
            $table->index(['client_id', 'status'], 'service_packages_client_status_idx');
        });
        Schema::table('invoice_payments', function (Blueprint $table) {
            $table->index(['created_at', 'invoice_id'], 'invoice_payments_created_invoice_idx');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_payments', fn (Blueprint $table) => $table->dropIndex('invoice_payments_created_invoice_idx'));
        Schema::table('service_packages', fn (Blueprint $table) => $table->dropIndex('service_packages_client_status_idx'));
        Schema::table('appointment_participant_service', fn (Blueprint $table) => $table->dropIndex('participant_service_schedule_status_idx'));
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex('appointments_client_date_status_idx');
            $table->dropIndex('appointments_status_date_idx');
            $table->dropIndex('appointments_package_status_idx');
        });
    }
};
