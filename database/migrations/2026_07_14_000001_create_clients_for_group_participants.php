<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('appointment_participants')
            ->join('appointments', 'appointments.id', '=', 'appointment_participants.appointment_id')
            ->whereNotNull('appointment_participants.name')
            ->where('appointment_participants.name', '<>', '')
            ->orderBy('appointment_participants.id')
            ->select([
                'appointment_participants.name',
                'appointment_participants.position',
                'appointments.full_name',
                'appointments.contact_number',
                'appointments.email',
            ])
            ->chunk(200, function ($participants) {
                foreach ($participants as $participant) {
                    $contact = $this->normalizeContactNumber((string) $participant->contact_number);
                    $name = trim((string) $participant->name);

                    $exists = DB::table('clients')
                        ->where('full_name', $name)
                        ->where('contact_number', $contact)
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    DB::table('clients')->insert([
                        'full_name' => $name,
                        'contact_number' => $contact,
                        'email' => (int) $participant->position === 1 ? $participant->email : null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        // Historical client creation is intentionally not reversed.
    }

    private function normalizeContactNumber(string $contact): string
    {
        $contact = preg_replace('/\s+/', '', $contact);

        return str_starts_with($contact, '+63') ? '0'.substr($contact, 3) : $contact;
    }
};
