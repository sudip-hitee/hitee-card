<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

/**
 * Validation for updating an existing bus
 */
class UpdateBusRequest extends BaseRequest
{
    public function rules(): array
    {
        $bus = $this->route('bus');
        $busId = $bus ? $bus->id : null;

        $rules = [
            'name' => 'required|string|max:255',
            'total_capacity' => 'required|integer|min:0',
            'status' => 'required|in:active,inactive',
            'route_id' => 'nullable|exists:routes,id',
            'featured_image' => 'nullable|image|max:10240',
            'gallery_images.*' => 'nullable|image|max:10240',
        ];

        // Only Super Admin can update these fields usually, but we define the rules here
        // The controller will handle the authorization and which fields to update
        if (auth()->user()->hasRole('super-admin')) {
            $rules['bus_number'] = [
                'required',
                'string',
                Rule::unique('buses')->ignore($busId),
            ];
            $rules['hwid'] = [
                'required',
                'string',
                Rule::unique('buses')->ignore($busId),
            ];
            $rules['merchant_id'] = 'nullable|exists:users,id';
            // Classification drives discount policy — only super-admins
            // may reclassify, same as the other structural fields.
            $rules['vehicle_type'] = ['required', 'string', Rule::exists('vehicle_types', 'key')];
        }

        return $rules;
    }
}
