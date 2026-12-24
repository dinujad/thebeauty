<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Sets the store's contact details: hotline and WhatsApp support 071 122 1222, address Hikkaduwa.
 * Runs once (e.g. from the /setup URL); the values can still be changed later in Admin → Settings.
 */
return new class extends Migration
{
    public function up(): void
    {
        $values = [
            'contact_phone' => '071 122 1222',
            'contact_whatsapp' => '94711221222',
            'contact_address' => 'Hikkaduwa, Sri Lanka',
        ];

        foreach ($values as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value]);
        }

        Cache::forget('settings');
    }

    public function down(): void
    {
        // Contact details are business data; nothing to roll back.
    }
};
