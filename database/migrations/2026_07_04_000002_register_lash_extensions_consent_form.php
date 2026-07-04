<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        $name='Lash Extensions Consent & Waiver'; $terms=config('consent-forms.lash-extensions-consent.terms');
        $id=DB::table('consent_templates')->where('form_key','lash-extensions-consent')->value('id');
        if($id) DB::table('consent_templates')->where('id',$id)->update(compact('name','terms')+['is_active'=>true,'updated_at'=>now()]);
        else $id=DB::table('consent_templates')->insertGetId(compact('name','terms')+['form_key'=>'lash-extensions-consent','is_active'=>true,'created_at'=>now(),'updated_at'=>now()]);
        DB::table('services')->where(fn($q)=>$q->where('name','like','%lash extension%')->orWhere('category','like','%lash extension%'))->update(['requires_consent'=>true,'consent_template_id'=>$id]);
    }
    public function down(): void {}
};
