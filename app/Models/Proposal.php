<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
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
        'currency',
        'language',
        'tax_rate',
        'tax_total',
        'notes',
        'public_token',
        'sent_at',
        'follow_up_note',
        'followed_up_at',
        'follow_up_remind_at',
        'follow_up_reminded_at',
        'decided_at',
        'decided_by_name',
        'decision_note',
    ];

    protected function casts(): array
    {
        return [
            'valid_until' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'decided_at' => 'datetime',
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

    /**
     * @return Collection<string, string> total amounts by currency
     */
    public function scopeTotalsByCurrency(Builder $query): Collection
    {
        return $query->groupBy('currency')->selectRaw('currency, sum(total) as amount')->pluck('amount', 'currency');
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
            $this->items()->exists() && (float) $this->subtotal === 0.0
                ? 'Enter the prices first: every pricing item is 0.' : null,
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
        $subtotal = round((float) $this->items()->sum('total'), 2);
        $taxable = max($subtotal - (float) $this->discount, 0);
        $tax = round($taxable * (float) $this->tax_rate / 100, 2);

        if (max($subtotal, $taxable + $tax) > self::MAX_AMOUNT) {
            throw ValidationException::withMessages([
                'proposal' => 'The proposal total cannot be higher than '.number_format(self::MAX_AMOUNT, 2).'.',
            ]);
        }

        $this->update([
            'subtotal' => $subtotal,
            'tax_total' => $tax,
            'total' => $taxable + $tax,
        ]);
    }

    /**
     * Run something in the language of the client, then switch back.
     */
    public function inClientLanguage(callable $callback): mixed
    {
        $previous = app()->getLocale();
        app()->setLocale($this->language);

        try {
            return $callback();
        } finally {
            app()->setLocale($previous);
        }
    }

    /**
     * "Accepted by Sara on 5 January 2027", in the current language.
     */
    public function decisionSummary(): ?string
    {
        if (! $this->isFinalized() || ! $this->decided_at) {
            return null;
        }

        $date = $this->decided_at->translatedFormat('j F Y');

        return $this->decided_by_name
            ? __("client.{$this->status}_by", ['name' => $this->decided_by_name, 'date' => $date])
            : __("client.{$this->status}_on", ['date' => $date]);
    }

    public function money(float|string|null $amount): string
    {
        return Money::format($amount, $this->currency);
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
            $this->currency,
            $this->tax_rate,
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
