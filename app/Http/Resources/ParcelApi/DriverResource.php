<?php

namespace App\Http\Resources\ParcelApi;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DriverResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'phone_number' => $this->phone_number,
            'email' => $this->email,
            'id_number' => $this->id_number,
            'driving_license_number' => $this->driving_license_number,
            'license_class' => $this->license_class,
            'status' => $this->status,
            'is_available' => (bool) $this->is_available,
        ];
    }
}
