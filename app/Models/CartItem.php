<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CartItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'session_id',
        'product_id',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public static function forCurrentActor(): Builder
    {
        if (Auth::check()) {
            return static::query()->where('user_id', Auth::id());
        }

        return static::query()->where('session_id', session()->getId());
    }

    /**
     * Moves a guest's cart to their account. Logging in changes the session id, so callers must read it beforehand.
     */
    public static function claimGuestCart(string $guestSessionId, User $user): void
    {
        DB::transaction(function () use ($guestSessionId, $user): void {
            $guestItems = static::query()
                ->whereNull('user_id')
                ->where('session_id', $guestSessionId)
                ->with('product')
                ->lockForUpdate()
                ->get();

            foreach ($guestItems as $guestItem) {
                $existing = static::query()
                    ->where('user_id', $user->id)
                    ->where('product_id', $guestItem->product_id)
                    ->lockForUpdate()
                    ->first();

                if (! $existing) {
                    $guestItem->update(['user_id' => $user->id, 'session_id' => null]);
                    continue;
                }

                $available = (int) floor($guestItem->product->available_stock);
                $combined = $existing->quantity + $guestItem->quantity;

                $existing->update(['quantity' => max($existing->quantity, min($combined, $available))]);
                $guestItem->delete();
            }
        });
    }

    /**
     * Total weight of the given items, or null when no weight is known. Items must have their product loaded.
     */
    public static function weightSummary(Collection $items): ?string
    {
        $weighed = $items->filter(fn (self $item) => (float) $item->product->net_weight_kg > 0);

        if ($weighed->isEmpty()) {
            return null;
        }

        $total = Product::formatWeight($weighed->sum(fn (self $item) => (float) $item->product->net_weight_kg * $item->quantity));
        $unweighed = $items->count() - $weighed->count();

        return $unweighed > 0
            ? "{$total}, plus {$unweighed} " . Str::plural('product', $unweighed) . ' with no listed weight'
            : $total;
    }

    public static function totalCountForCurrentActor(): int
    {
        return (int) static::forCurrentActor()->sum('quantity');
    }
}
