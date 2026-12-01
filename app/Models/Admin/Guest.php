<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;



class Guest extends Model
{
    use HasFactory;

    protected $casts = ['party_size' => 'integer', 'rsvp_at' => 'datetime'];

    protected $fillable = [
        'main_category_id',
        'name',
        'phone',
        'note',
        'tag',
        'link',
        'is_attending',
        'table_group_id',
        'lang',
        'party_size',
        'invitation_token',
        'rsvp_at',
    ];
    
    // 👇 Add this
    protected static function booted()
    {
        static::creating(function ($guest) {
            $guest->invitation_token ??= Str::random(64);
            $guest->party_size ??= 1;
            $guest->is_attending ??= 'pending';
        });

        static::saving(function ($guest) {
            if ($guest->isDirty('is_attending')) {
                $guest->rsvp_at = in_array($guest->is_attending, ['yes', 'no'], true) ? now() : null;
            }

            if ((int) $guest->party_size < 1) {
                throw ValidationException::withMessages([
                    'party_size' => 'Party size must be at least one person.',
                ]);
            }

            if (! $guest->table_group_id) {
                return;
            }

            $table = TableGroup::query()
                ->where('main_category_id', $guest->main_category_id)
                ->lockForUpdate()
                ->find($guest->table_group_id);
            if (! $table) {
                throw ValidationException::withMessages([
                    'table_group_id' => 'Choose a table belonging to this event.',
                ]);
            }

            $alreadyAssigned = static::query()
                ->where('table_group_id', $table->id)
                ->where('main_category_id', $guest->main_category_id)
                ->when($guest->exists, fn ($query) => $query->where('id', '!=', $guest->getKey()))
                ->sum('party_size');

            if ($alreadyAssigned + (int) $guest->party_size > (int) $table->capacity) {
                throw ValidationException::withMessages([
                    'table_group_id' => __('messages.table_seats_available', [
                        'count' => max(0, $table->capacity - $alreadyAssigned),
                    ]),
                ]);
            }
        });

        static::deleting(function ($guest) {
            $guest->donations()->delete();
        });
    }

    public function save(array $options = []): bool
    {
        return DB::transaction(fn (): bool => parent::save($options));
    }

    public function mainCategory(): BelongsTo
    {
        return $this->belongsTo(MainCategory::class);
    }
    // ✅ Replace with
    public function donation(): HasOne
    {
        return $this->hasOne(Donation::class);
    }
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class, 'guest_id');
    }
    public function tableGroup(): BelongsTo
    {
        return $this->belongsTo(TableGroup::class, 'table_group_id');
    }

    public function getInvitationUrlAttribute(): string
    {
        $domain = rtrim((string) once(fn () => Configuration::where('slug', 'domain')->value('link')), '/');
        $slug = $this->mainCategory?->slug;
        $themeId = $this->mainCategory?->default_theme_id ?? 1;

        return $domain . '/events/' . $slug . '/template/' . $themeId . '/?invite=' . $this->invitation_token . '&lang=' . $this->lang;
    }
    
}
