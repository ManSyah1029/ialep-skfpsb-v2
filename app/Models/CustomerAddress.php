<?php

namespace App\Models;

use Closure;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\Rule;

class CustomerAddress extends Model
{
    use HasFactory;

    /**
     * Canonical list of Malaysian states and federal territories for delivery forms.
     *
     * @var array<int, string>
     */
    public const MALAYSIAN_STATES = [
        'Sabah',
        'Sarawak',
        'W.P. Labuan',
        'Johor',
        'Kedah',
        'Kelantan',
        'Melaka',
        'Negeri Sembilan',
        'Pahang',
        'Perak',
        'Perlis',
        'Pulau Pinang',
        'Selangor',
        'Terengganu',
        'W.P. Kuala Lumpur',
        'W.P. Putrajaya',
    ];

    protected $fillable = [
        'user_id',
        'recipient_name',
        'phone',
        'address_line_1',
        'address_line_2',
        'city',
        'state',
        'postal_code',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    /**
     * Shared Malaysian address validation rules across Checkout and Address Book.
     *
     * @return array<string, mixed>
     */
    public static function validationRules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => [
                'bail',
                'required',
                'string',
                'max:30',
                'regex:/^(\+?60|0)[\d\s\-]{8,14}$/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $digits = preg_replace('/\D+/', '', (string) $value) ?? '';
                    if (strlen($digits) < 9 || strlen($digits) > 13) {
                        $fail('Enter a valid Malaysian phone number with 9 to 13 digits (e.g. +60 12-345 6789).');
                    }
                },
            ],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', Rule::in(self::MALAYSIAN_STATES)],
            'postal_code' => ['required', 'string', 'regex:/^\d{5}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function validationMessages(): array
    {
        return [
            'recipient_name.required' => 'Enter the recipient\'s full name for delivery.',
            'phone.required' => 'Enter a contact phone number for delivery coordination.',
            'phone.regex' => 'Enter a valid Malaysian phone number (e.g. +60 12-345 6789 or 012-345 6789).',
            'address_line_1.required' => 'Enter your street, estate, or lot address.',
            'city.required' => 'Enter the delivery town or city.',
            'state.required' => 'Select a Malaysian state for delivery.',
            'state.in' => 'Select a valid Malaysian state from the list.',
            'postal_code.required' => 'Enter the 5-digit delivery postcode.',
            'postal_code.regex' => 'Enter a valid 5-digit Malaysian postcode (e.g. 88000).',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
