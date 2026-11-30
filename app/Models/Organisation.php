<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $user_id
 * @property string $organization_name
 * @property string|null $application_slug
 * @property bool $accepting_applications
 * @property string|null $organization_logo
 * @property string|null $opening_time
 * @property string|null $closing_time
 * @property bool $is_verified
 * @property string $status
 */
#[Fillable([
    'organization_name', 'organization_logo', 'about_organization', 'organization_type', 'website_url',
    'pan_number', 'gstin_number', 'msme_registration_number', 'iso_certificate_number',
    'official_email', 'phone_number', 'alternative_phone_number', 'whatsapp_number',
    'address_line_1', 'district', 'state', 'country', 'postal_code',
    'facebook_url', 'instagram_url', 'x_twitter_url', 'linkedin_url', 'youtube_url', 'google_map_url',
    'opening_time', 'closing_time', 'contact_person_name', 'contact_person_phone',
])]
class Organisation extends Model
{
    protected static function booted(): void
    {
        static::creating(function (Organisation $organisation) {
            $organisation->application_slug ??= self::newApplicationSlug($organisation->organization_name);
        });
        static::saved(fn (Organisation $organisation) => Cache::forget('users:'.$organisation->user_id.':organisation:attributes'));
        static::deleted(fn (Organisation $organisation) => Cache::forget('users:'.$organisation->user_id.':organisation:attributes'));
    }

    public static function newApplicationSlug(string $name): string
    {
        $base = Str::slug(Str::limit($name, 60, '')) ?: 'institute';

        return $base.'-'.Str::lower(Str::random(6));
    }

    protected function casts(): array
    {
        return ['is_verified' => 'boolean', 'accepting_applications' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
