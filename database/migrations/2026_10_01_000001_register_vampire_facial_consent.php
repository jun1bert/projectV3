<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $name = 'Vampire Facial (PRP Microneedling) Consent';
        $terms = config('consent-forms.vampire-facial.terms');

        $id = DB::table('consent_templates')
            ->where('form_key', 'vampire-facial')
            ->value('id');

        if ($id) {
            DB::table('consent_templates')->where('id', $id)->update([
                'name' => $name,
                'terms' => $terms,
                'is_active' => true,
                'updated_at' => now(),
            ]);
        } else {
            $id = DB::table('consent_templates')->insertGetId([
                'name' => $name,
                'form_key' => 'vampire-facial',
                'terms' => $terms,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('services')
            ->where(function ($query) {
                $query->where('name', 'like', '%Microneedling%')
                    ->orWhere('name', 'like', '%Vampire Facial%')
                    ->orWhere('category', 'like', '%Microneedling%');
            })
            ->update([
                'requires_consent' => true,
                'consent_template_id' => $id,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        $id = DB::table('consent_templates')
            ->where('form_key', 'vampire-facial')
            ->value('id');

        if (! $id) {
            return;
        }

        DB::table('services')
            ->where('consent_template_id', $id)
            ->update([
                'requires_consent' => false,
                'consent_template_id' => null,
                'updated_at' => now(),
            ]);

        DB::table('consent_templates')->where('id', $id)->delete();
    }
};
