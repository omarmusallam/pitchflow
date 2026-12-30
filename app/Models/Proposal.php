<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proposal extends Model
{
    protected $fillable = [
        'workspace_id',
        'client_id',
        'title',
        'status',
        'intro_message',
        'valid_until',
        'subtotal',
        'discount',
        'total',
        'notes',
        'public_token',
        'sent_at',
        'follow_up_note',
        'followed_up_at',
        'follow_up_remind_at',
    ];

    protected function casts(): array
    {
        return [
            'valid_until' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'followed_up_at' => 'datetime',
            'follow_up_remind_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function isFinalized(): bool
    {
        return in_array($this->status, ['accepted', 'rejected'], true);
    }

    /**
     * The last valid day still counts in full.
     */
    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->copy()->endOfDay()->isPast();
    }

    public function isAwaitingDecision(): bool
    {
        return in_array($this->status, ['sent', 'viewed'], true) && ! $this->isExpired();
    }

    /**
     * Identifies exactly what the client was shown, so that an answer
     * cannot be applied to terms or prices that changed in the meantime.
     */
    public function contentFingerprint(): string
    {
        return hash('sha256', json_encode([
            $this->title,
            $this->intro_message,
            $this->valid_until?->toDateString(),
            $this->subtotal,
            $this->discount,
            $this->total,
            $this->sections->map->only(['type', 'title', 'content'])->all(),
            $this->items->map->only(['name', 'description', 'quantity', 'unit_price', 'total'])->all(),
        ]));
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(ProposalSection::class)->orderBy('sort_order');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProposalItem::class)->orderBy('sort_order');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ProposalActivity::class)->latest();
    }
}
