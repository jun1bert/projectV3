<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        $name = 'Glutathione Treatment Consent & Waiver Form';
        $terms = config('consent-forms.glutathione-treatment-consent.terms');
        $id = DB::table('consent_templates')->where('form_key', 'glutathione-treatment-consent')->value('id');
        if ($id) DB::table('consent_templates')->where('id', $id)->update(compact('name', 'terms') + ['is_active'=>true, 'updated_at'=>now()]);
        else $id = DB::table('consent_templates')->insertGetId(compact('name', 'terms') + ['form_key'=>'glutathione-treatment-consent', 'is_active'=>true, 'created_at'=>now(), 'updated_at'=>now()]);
        DB::table('services')->where(fn($q) => $q->where('name','like','%glutathione%')->orWhere('category','like','%glutathione%'))->update(['requires_consent'=>true, 'consent_template_id'=>$id]);
    }
    public function down(): void {}
};
