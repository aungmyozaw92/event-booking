<?php

namespace App\Models;

use App\Traits\CommonQueryScopes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use CommonQueryScopes;
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'description',
        'date',
        'location',
        'created_by',
    ];

    protected $casts = [
        'date' => 'datetime',
    ];

    /**
     * Scope a query to search across title, description, and location.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (!$term) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($term) {
            $builder
                ->searchByTitle($term)
                ->orWhere('description', 'like', "%{$term}%")
                ->orWhere('location', 'like', "%{$term}%");
        });
    }

    /**
     * Scope a query to filter by location.
     */
    public function scopeAtLocation(Builder $query, ?string $location): Builder
    {
        if (!$location) {
            return $query;
        }

        return $query->where('location', 'like', "%{$location}%");
    }

    /**
     * Scope a query to order by a given column.
     */
    public function scopeSortByColumn(Builder $query, ?string $column, ?string $direction = null): Builder
    {
        $allowedColumns = ['date', 'title', 'created_at'];

        $column = $column && in_array($column, $allowedColumns, true) ? $column : 'date';
        $direction = strtolower($direction ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return $query->orderBy($column, $direction);
    }

    /**
     * Get the user that created the event.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the tickets for the event.
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
