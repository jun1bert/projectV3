<?php

use App\Models\Client;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_participants', function (Blueprint $table) {
            $table->foreignId('client_id')
                ->nullable()
                ->after('appointment_id')
                ->constrained()
                ->nullOnDelete();
        });

        DB::table('appointment_participants')
            ->join('appointments', 'appointments.id', '=', 'appointment_participants.appointment_id')
            ->select([
                'appointment_participants.id',
                'appointment_participants.name',
                'appointment_participants.position',
                'appointments.full_name',
                'appointments.contact_number',
                'appointments.email',
                'appointments.client_id as appointment_client_id',
            ])
            ->orderBy('appointment_participants.id')
            ->chunk(200, function ($participants) {
                foreach ($participants as $participant) {
                    if ((int) $participant->position === 1 && $participant->appointment_client_id) {
                        DB::table('appointment_participants')
                            ->where('id', $participant->id)
                            ->update(['client_id' => $participant->appointment_client_id]);
                        continue;
                    }

                    $name = trim($participant->name ?: $participant->full_name);
                    if ($name === '') {
                        continue;
                    }

                    $contact = $this->normalizeContactNumber($participant->contact_number);
                    $client = Client::firstOrCreate(
                        ['contact_number' => $contact, 'full_name' => $name],
                        ['email' => (int) $participant->position === 1 ? $participant->email : null]
                    );

                    DB::table('appointment_participants')
                        ->where('id', $participant->id)
                        ->update(['client_id' => $client->id]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('appointment_participants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_id');
        });
    }

    private function normalizeContactNumber(string $contact): string
    {
        $contact = preg_replace('/\s+/', '', $contact);

        return str_starts_with($contact, '+63') ? '0'.substr($contact, 3) : $contact;
    }
};
