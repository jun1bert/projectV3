<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consent_templates', function (Blueprint $table) {
            $table->string('form_key')->nullable()->after('name')->index();
        });

        DB::table('consent_templates')->where('name', 'Facial Treatment Consent Form')
            ->update(['form_key' => 'facial-treatment']);
    }

    public function down(): void
    {
        Schema::table('consent_templates', fn (Blueprint $table) => $table->dropColumn('form_key'));
    }
};
