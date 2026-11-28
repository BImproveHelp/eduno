<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OrganisationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'organization_name' => ['required', 'string', 'max:255'],
            'organization_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'about_organization' => ['nullable', 'string', 'max:5000'],
            'organization_type' => ['required', 'string', 'max:255'],
            'website_url' => ['nullable', 'url:http,https', 'max:2048'],
            'pan_number' => ['nullable', 'string', 'regex:/^[A-Za-z]{5}[0-9]{4}[A-Za-z]$/'],
            'gstin_number' => ['nullable', 'string', 'regex:/^[0-9]{2}[A-Za-z]{5}[0-9]{4}[A-Za-z][1-9A-Za-z][Zz][0-9A-Za-z]$/'],
            'msme_registration_number' => ['nullable', 'string', 'max:100'],
            'iso_certificate_number' => ['nullable', 'string', 'max:100'],
            'official_email' => ['required', 'email', 'max:255'],
            'phone_number' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'alternative_phone_number' => ['nullable', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'whatsapp_number' => ['nullable', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'address_line_1' => ['required', 'string', 'max:500'],
            'district' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:20'],
            'facebook_url' => ['nullable', 'url:http,https', 'max:2048'],
            'instagram_url' => ['nullable', 'url:http,https', 'max:2048'],
            'x_twitter_url' => ['nullable', 'url:http,https', 'max:2048'],
            'linkedin_url' => ['nullable', 'url:http,https', 'max:2048'],
            'youtube_url' => ['nullable', 'url:http,https', 'max:2048'],
            'google_map_url' => ['nullable', 'url:http,https', 'max:2048'],
            'opening_time' => ['nullable', 'required_with:closing_time', 'date_format:H:i'],
            'closing_time' => ['nullable', 'required_with:opening_time', 'date_format:H:i'],
            'contact_person_name' => ['required', 'string', 'max:255'],
            'contact_person_phone' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'organization_name' => 'organisation name',
            'organization_logo' => 'organisation logo',
            'organization_type' => 'organisation type',
            'about_organization' => 'about organisation',
            'address_line_1' => 'address',
            'pan_number' => 'PAN number',
            'gstin_number' => 'GSTIN',
        ];
    }
}
