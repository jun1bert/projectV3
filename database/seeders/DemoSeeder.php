<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\ConsentForm;
use App\Models\ConsentTemplate;
use App\Models\Invoice;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ConsentFormAssignmentSeeder::class);

        Storage::disk('local')->put('consents/demo-signature.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="240" height="80"><path d="M10 50 C70 5, 95 85, 150 35 S215 45, 230 20" fill="none" stroke="#4d4037" stroke-width="4"/></svg>');

        foreach (range(1, 9) as $index) {
            User::updateOrCreate(
                ['email' => "demo.staff{$index}@martinis.test"],
                [
                    'name' => "Demo Staff {$index}",
                    'phone' => '099900000'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                    'password' => Hash::make('password'),
                    'role' => 'staff',
                ]
            );
        }

        $service = Service::updateOrCreate(
            ['name' => 'Demo Facial'],
            [
                'category' => 'Facial',
                'price' => 1200,
                'duration' => 60,
                'session_count' => 1,
                'is_active' => true,
            ]
        );

        $clients = collect([
            ['full_name' => 'Maria Santos', 'contact_number' => '09171234567', 'email' => 'maria.primary@example.test'],
            ['full_name' => 'Maria Santos', 'contact_number' => '09170000002', 'email' => 'maria.secondary@example.test'],
            ['full_name' => 'Ana Reyes', 'contact_number' => '09170000003', 'email' => 'ana@example.test'],
            ['full_name' => 'Liza Cruz', 'contact_number' => '09170000004', 'email' => 'liza@example.test'],
            ['full_name' => 'Bea Garcia', 'contact_number' => '09170000005', 'email' => 'bea@example.test'],
            ['full_name' => 'Nina Flores', 'contact_number' => '09170000006', 'email' => 'nina@example.test'],
            ['full_name' => 'Cora Lim', 'contact_number' => '09170000007', 'email' => 'cora@example.test'],
        ])->map(fn (array $client) => Client::updateOrCreate(
            ['contact_number' => $client['contact_number']],
            $client
        ))->values();

        $appointments = collect([
            [0, '09:00', 'completed'],
            [0, '10:00', 'confirmed'],
            [1, '11:00', 'pending'],
            [2, '12:00', 'confirmed'],
            [3, '13:00', 'completed'],
            [4, '14:00', 'pending'],
            [5, '15:00', 'confirmed'],
            [6, '16:00', 'cancelled'],
        ])->map(function (array $row, int $index) use ($clients, $service) {
            [$clientIndex, $time, $status] = $row;
            $client = $clients[$clientIndex];

            $appointment = Appointment::updateOrCreate(
                [
                    'client_id' => $client->id,
                    'date' => now()->addDays($index)->toDateString(),
                    'time' => $time,
                ],
                [
                    'full_name' => $client->full_name,
                    'contact_number' => $client->contact_number,
                    'email' => $client->email,
                    'party_size' => 1,
                    'service_id' => $service->id,
                    'price_at_booking' => $service->price,
                    'status' => $status,
                    'booking_type' => 'online',
                ]
            );

            $appointment->services()->syncWithoutDetaching([$service->id => ['price_at_booking' => $service->price]]);
            $participant = $appointment->participants()->updateOrCreate(
                ['position' => 1],
                ['client_id' => $client->id, 'name' => $client->full_name]
            );
            $participant->services()->syncWithoutDetaching([$service->id => ['price_at_booking' => $service->price]]);

            return $appointment;
        });

        $appointments->take(2)->each(function (Appointment $appointment) {
            Invoice::updateOrCreate(
                ['appointment_id' => $appointment->id],
                [
                    'service_total' => 1200,
                    'discount_amount' => 0,
                    'pricing_details' => [],
                    'grand_total' => 1200,
                    'amount_paid' => 1200,
                    'payment_method' => 'cash',
                    'status' => 'paid',
                ]
            );
        });

        $template = ConsentTemplate::where('form_key', 'facial-treatment')->first();
        $appointments->take(3)->each(function (Appointment $appointment) use ($service, $template) {
            $participant = $appointment->participants()->first();
            ConsentForm::updateOrCreate(
                [
                    'appointment_id' => $appointment->id,
                    'appointment_participant_id' => $participant?->id,
                    'consent_template_id' => $template?->id,
                ],
                [
                    'service_id' => $service->id,
                    'template_name' => $template?->name,
                    'full_name' => $appointment->full_name,
                    'contact_number' => $appointment->contact_number,
                    'email' => $appointment->email,
                    'intake_details' => [],
                    'consent_text' => $template?->terms ?? 'Demo consent terms.',
                    'signature_path' => 'consents/demo-signature.svg',
                    'signed_at' => now(),
                ]
            );
        });
    }
}
