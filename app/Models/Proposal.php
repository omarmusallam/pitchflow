<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

/**
 * Deleting a proposal archives it: its public link stops working and it can be restored.
 */
class Proposal extends Model
{
    use SoftDeletes;

    /** The largest amount the money columns can hold. */
    public const MAX_AMOUNT = 99999999.99;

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
        'follow_up_reminded_at',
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
            'follow_up_reminded_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function scopeAwaitingAnswer(Builder $query): void
    {
        $query->whereIn('status', ['sent', 'viewed']);
    }

    /**
     * A reminder the owner set has arrived and was not handled yet.
     */
    public function scopeFollowUpDue(Builder $query): void
    {
        $query->awaitingAnswer()->where('follow_up_remind_at', '<=', now());
    }

    /**
     * Snoozing a proposal keeps it out of the automatic alerts until then.
     */
    public function scopeNotSnoozed(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereNull('follow_up_remind_at')
            ->orWhere('follow_up_remind_at', '<=', now()));
    }

    public function scopeExpiringSoon(Builder $query): void
    {
        $query->whereIn('status', ['draft', 'sent', 'viewed'])
            ->whereDate('valid_until', '>=', today())
            ->whereDate('valid_until', '<=', today()->addDays(5));
    }

    public function scopeViewedPending(Builder $query): void
    {
        $query->notSnoozed()->where('status', 'viewed')->where('updated_at', '<', now()->subDays(3));
    }

    public function scopeStaleSent(Builder $query): void
    {
        $query->notSnoozed()->where('status', 'sent')->where('updated_at', '<', now()->subDays(7));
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

    /**
     * Reasons why the content cannot be put in front of a client.
     *
     * @return list<string>
     */
    public function contentProblems(): array
    {
        return array_values(array_filter([
            $this->sections()->doesntExist() && $this->items()->doesntExist()
                ? 'Add at least one section or pricing item first.' : null,
            (float) $this->discount > (float) $this->subtotal
                ? 'The discount is higher than the subtotal.' : null,
        ]));
    }

    /**
     * @return list<string>
     */
    public function sendingProblems(): array
    {
        return array_values(array_filter([
            ...$this->contentProblems(),
            $this->isExpired() ? 'The valid-until date has passed. Choose a new date first.' : null,
        ]));
    }

    public function recalculateTotals(): void
    {
        $subtotal = (float) $this->items()->sum('total');

        if ($subtotal > self::MAX_AMOUNT) {
            throw ValidationException::withMessages([
                'proposal' => 'The proposal total cannot be higher than '.number_format(self::MAX_AMOUNT, 2).'.',
            ]);
        }

        $this->update([
            'subtotal' => $subtotal,
            'total' => max($subtotal - (float) $this->discount, 0),
        ]);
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
        // An archived client is still the client of its proposals.
        return $this->belongsTo(Client::class)->withTrashed();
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
