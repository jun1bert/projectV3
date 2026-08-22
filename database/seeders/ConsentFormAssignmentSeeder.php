<?php

namespace Database\Seeders;

use App\Models\ConsentTemplate;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ConsentFormAssignmentSeeder extends Seeder
{
    public function run(): void
    {
        $templates = collect(config('consent-forms'))
            ->mapWithKeys(function (array $form, string $key) {
                $template = ConsentTemplate::updateOrCreate(
                    ['form_key' => $key],
                    [
                        'name' => $form['name'],
                        'terms' => $form['terms'],
                        'is_active' => true,
                    ]
                );

                return [$key => $template];
            });

        Service::query()->each(function (Service $service) use ($templates) {
            $key = $this->formKeyFor($service);

            if (! $key || ! $templates->has($key)) {
                return;
            }

            $service->update([
                'requires_consent' => true,
                'consent_template_id' => $templates[$key]->id,
            ]);
        });
    }

    private function formKeyFor(Service $service): ?string
    {
        $text = Str::lower($service->name.' '.$service->category);

        return match (true) {
            Str::contains($text, ['glutathione', 'beauty drip']) => 'glutathione-treatment-consent',
            Str::contains($text, ['lash extension']) => 'lash-extensions-consent',
            Str::contains($text, ['laser', 'pico diode']) => 'laser-treatment-consent',
            Str::contains($text, ['lash lift', 'brow lamination']) => 'lash-lift-brow-lamination-consent',
            Str::contains($text, ['massage', 'reflex']) => 'massage-waiver-health-declaration',
            Str::contains($text, ['nail', 'manicure', 'pedicure']) => 'nail-services-consent',
            Str::contains($text, ['sauna']) => 'sauna-consent-waiver',
            Str::contains($text, ['tca chemical peel', 'chemical peel']) => 'tca-chemical-peel-consent',
            Str::contains($text, ['wax']) => 'waxing-consent',
            Str::contains($text, ['facial']) => 'facial-treatment',
            default => null,
        };
    }
}
