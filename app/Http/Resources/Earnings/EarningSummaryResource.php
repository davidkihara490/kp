<?php

namespace App\Http\Resources\Earnings;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EarningSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource;
    }
    public function with(Request $request): array
    {
        return ['success' => true];
    }
}
