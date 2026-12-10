<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Free-text driver details recorded by the origin PUDO when it hands a
     * fully paid parcel to the driver sent by the transport partner.
     */
    public function up(): void
    {
        Schema::table('parcels', function (Blueprint $table) {
            if (! Schema::hasColumn('parcels', 'dispatch_driver_name')) {
                $table->string('dispatch_driver_name')->nullable()->after('driver_id');
            }
            if (! Schema::hasColumn('parcels', 'dispatch_driver_phone')) {
                $table->string('dispatch_driver_phone')->nullable()->after('dispatch_driver_name');
            }
            if (! Schema::hasColumn('parcels', 'dispatch_driver_id_number')) {
                $table->string('dispatch_driver_id_number')->nullable()->after('dispatch_driver_phone');
            }
        });
    }

    public function down(): void
    {
        Schema::table('parcels', function (Blueprint $table) {
            $table->dropColumn([
                'dispatch_driver_name',
                'dispatch_driver_phone',
                'dispatch_driver_id_number',
            ]);
        });
    }
};
