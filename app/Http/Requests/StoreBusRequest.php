<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

/**
 * Validation for creating a new bus
 */
class StoreBusRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'bus_number' => 'required|string|unique:buses',
            'total_capacity' => 'required|integer|min:0',
            'hwid' => 'required|string|unique:buses',
            'merchant_id' => 'nullable|exists:users,id',
            'route_id' => 'nullable|exists:routes,id',
            'status' => 'required|in:active,inactive',
            'vehicle_type' => ['required', 'string', Rule::exists('vehicle_types', 'key')],
            'featured_image' => 'nullable|image|max:10240',
            'gallery_images.*' => 'nullable|image|max:10240',
        ];
    }
}
