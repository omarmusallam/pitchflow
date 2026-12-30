<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workspace extends Model
{
    protected $fillable = [
        'owner_id',
        'name',
        'slug',
        'brand_name',
        'logo_path',
        'primary_color',
        'accent_color',
        'company_email',
        'company_phone',
        'company_website',
        'company_address',
        'company_city',
        'company_country',
        'email_signature',
        'proposal_footer',
        'default_validity_days',
        'show_branding_on_public_pages',
        'show_branding_on_pdf',
    ];

    protected $casts = [
        'show_branding_on_public_pages' => 'boolean',
        'show_branding_on_pdf' => 'boolean',
        'default_validity_days' => 'integer',
    ];

    public const DEFAULT_PRIMARY_COLOR = '#4F46E5';

    public const DEFAULT_ACCENT_COLOR = '#A5B4FC';

    public function displayName(): string
    {
        return $this->brand_name ?: $this->name;
    }

    /**
     * Colors end up inside style attributes, so only real hex colors pass.
     *
     * @return array{primary: string, accent: string}
     */
    public function brandColors(): array
    {
        $isHex = fn (?string $color) => preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', (string) $color) === 1;

        return [
            'primary' => $isHex($this->primary_color) ? $this->primary_color : self::DEFAULT_PRIMARY_COLOR,
            'accent' => $isHex($this->accent_color) ? $this->accent_color : self::DEFAULT_ACCENT_COLOR,
        ];
    }

    /**
     * @return list<string>
     */
    public function contactLines(): array
    {
        return array_values(array_filter([
            $this->company_email,
            $this->company_phone,
            $this->company_website,
            implode(', ', array_filter([$this->company_address, $this->company_city, $this->company_country])),
        ]));
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class);
    }
}
