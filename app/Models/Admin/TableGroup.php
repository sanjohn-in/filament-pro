<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TableGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'main_category_id',
        'user_id',
        'name',
        'status',
        'note',
        'tag',
        'capacity',
        'number',
        'sort_order',
        'name_is_auto',
    ];
    protected $casts = ['capacity' => 'integer', 'sort_order' => 'integer', 'name_is_auto' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(function (self $table): void {
            if (! $table->sort_order) {
                $table->sort_order = static::nextNumberForCategory((int) $table->main_category_id);
            }

            if (blank($table->number)) {
                $table->number = (string) $table->sort_order;
            }

            if (blank($table->name)) {
                $table->name = static::suggestedName($table->number);
                $table->name_is_auto = true;
            }
        });

        static::saving(function (self $table): void {
            if (! $table->exists) {
                return;
            }

            static::query()->whereKey($table->getKey())->lockForUpdate()->first();

            if ((int) $table->capacity < (int) $table->guests()->sum('party_size')) {
                throw ValidationException::withMessages([
                    'capacity' => 'Capacity cannot be lower than the number of seats already assigned.',
                ]);
            }
        });

        static::deleted(function (self $table): void {
            if ($table->main_category_id) {
                static::renumberForCategory((int) $table->main_category_id);
            }
        });
    }

    public function save(array $options = []): bool
    {
        return DB::transaction(fn (): bool => parent::save($options));
    }

    public static function nextNumberForCategory(int $categoryId): int
    {
        $highestNumber = static::query()
            ->where('main_category_id', $categoryId)
            ->pluck('number')
            ->filter(fn ($number) => ctype_digit((string) $number))
            ->map(fn ($number) => (int) $number)
            ->max() ?? 0;

        return $highestNumber + 1;
    }

    public static function suggestedName(int|string $number): string
    {
        $number = trim((string) $number);

        return 'Table ' . (ctype_digit($number) ? static::numberInWords((int) $number) : $number);
    }

    public static function renumberForCategory(int $categoryId): void
    {
        DB::transaction(function () use ($categoryId): void {
            $tables = static::query()
                ->where('main_category_id', $categoryId)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            foreach ($tables as $table) {
                static::query()->where('main_category_id', $categoryId)->whereKey($table->id)
                    ->update(['number' => '__reorder__' . $table->id]);
            }

            foreach ($tables as $index => $table) {
                $number = $index + 1;
                $updates = ['number' => (string) $number, 'sort_order' => $number];

                if ($table->name_is_auto) {
                    $updates['name'] = static::suggestedName($number);
                }

                static::query()->where('main_category_id', $categoryId)->whereKey($table->id)->update($updates);
            }
        });
    }

    private static function numberInWords(int $number): string
    {
        $ones = [
            0 => 'Zero', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five',
            6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten', 11 => 'Eleven',
            12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen', 15 => 'Fifteen', 16 => 'Sixteen',
            17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen',
        ];
        $tens = [2 => 'Twenty', 3 => 'Thirty', 4 => 'Forty', 5 => 'Fifty', 6 => 'Sixty', 7 => 'Seventy', 8 => 'Eighty', 9 => 'Ninety'];

        if ($number < 20) {
            return $ones[$number];
        }

        if ($number < 100) {
            return $tens[intdiv($number, 10)] . (($number % 10) ? ' ' . $ones[$number % 10] : '');
        }

        foreach ([1_000_000_000 => 'Billion', 1_000_000 => 'Million', 1_000 => 'Thousand', 100 => 'Hundred'] as $value => $label) {
            if ($number >= $value) {
                $high = intdiv($number, $value);
                $remainder = $number % $value;

                return static::numberInWords($high) . ' ' . $label . ($remainder ? ' ' . static::numberInWords($remainder) : '');
            }
        }

        return (string) $number;
    }

    public function mainCategory(): BelongsTo
    {
        return $this->belongsTo(MainCategory::class);
    }

    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class, 'table_group_id');
    }

    public function getOccupiedSeatsAttribute(): int
    {
        if (array_key_exists('people_count', $this->attributes)) {
            return (int) $this->attributes['people_count'];
        }

        if ($this->relationLoaded('guests')) {
            return (int) $this->guests->sum('party_size');
        }

        return (int) $this->guests()->sum('party_size');
    }

    public function getAvailableSeatsAttribute(): int
    {
        return max(0, (int) $this->capacity - $this->occupied_seats);
    }
 
}
