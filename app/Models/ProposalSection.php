<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Lang;

class ProposalSection extends Model
{
    protected $fillable = [
        'proposal_id',
        'type',
        'title',
        'content',
        'sort_order',
    ];

    /**
     * The type in the current language, or as typed when it is a custom one.
     */
    public function typeLabel(): string
    {
        $type = $this->type ?: 'custom';

        return Lang::has("client.types.{$type}") ? __("client.types.{$type}") : $type;
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }
}
