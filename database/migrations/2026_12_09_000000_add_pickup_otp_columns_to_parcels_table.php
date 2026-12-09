<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Store the recipient's pickup code on the parcel after the destination
     * PUDO receives it from the driver.
     *
     * ParcelBookingController@receiveFromDriver writes a hashed 6-digit code
     * (bcrypt, 60 chars) plus an expiry, and confirmPickup reads them back.
     * These columns were missing from `parcels` (they only existed on
     * `parcel_statuses`), causing every receive to fail with
     * "Unknown column 'otp' in 'SET'".
     */
    public function up(): void
    {
        Schema::table('parcels', function (Blueprint $table) {
            if (! Schema::hasColumn('parcels', 'otp')) {
                $table->string('otp')->nullable()->after('current_status');
            }
            if (! Schema::hasColumn('parcels', 'otp_expires_at')) {
                $table->timestamp('otp_expires_at')->nullable()->after('otp');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('parcels', function (Blueprint $table) {
            $table->dropColumn(['otp', 'otp_expires_at']);
        });
    }
};
