<?php

namespace Database\Seeders;

use App\Models\ConsentTemplate;
use App\Models\Service;
use Illuminate\Database\Seeder;

class ConsentFormAssignmentSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            'facial-treatment' => ['facial'],
            'glutathione-treatment-consent' => ['glutathione'],
            'lash-extensions-consent' => ['lash extension'],
            'laser-treatment-consent' => ['laser'],
            'lash-lift-brow-lamination-consent' => ['lash lift', 'brow lamination'],
            'massage-waiver-health-declaration' => ['massage'],
            'nail-services-consent' => ['nail', 'manicure', 'pedicure'],
            'sauna-consent-waiver' => ['sauna'],
            'waxing-consent' => ['wax'],
        ];

        foreach ($rules as $formKey => $needles) {
            $template = ConsentTemplate::where('form_key', $formKey)->first();
            if (! $template) continue;

            Service::withTrashed()->get()->filter(function ($service) use ($needles) {
                $haystack = mb_strtolower($service->name.' '.$service->category);
                return collect($needles)->contains(fn ($needle) => str_contains($haystack, $needle));
            })->each->update([
                'requires_consent' => true,
                'consent_template_id' => $template->id,
            ]);
        }
    }
}
