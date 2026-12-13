<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Driver details recorded by the destination PUDO when it receives a
     * parcel. Kept separate from the origin dispatch details so both legs of
     * the handover remain auditable (they may be different drivers).
     */
    public function up(): void
    {
        Schema::table('parcels', function (Blueprint $table) {
            if (! Schema::hasColumn('parcels', 'received_driver_name')) {
                $table->string('received_driver_name')->nullable()->after('dispatch_driver_id_number');
            }
            if (! Schema::hasColumn('parcels', 'received_driver_phone')) {
                $table->string('received_driver_phone')->nullable()->after('received_driver_name');
            }
            if (! Schema::hasColumn('parcels', 'received_driver_id_number')) {
                $table->string('received_driver_id_number')->nullable()->after('received_driver_phone');
            }
        });
    }

    public function down(): void
    {
        Schema::table('parcels', function (Blueprint $table) {
            $table->dropColumn([
                'received_driver_name',
                'received_driver_phone',
                'received_driver_id_number',
            ]);
        });
    }
};
