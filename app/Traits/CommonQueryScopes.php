<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait CommonQueryScopes
{
    /**
     * Scope a query to filter records by a date column.
     */
    public function scopeFilterByDate(Builder $query, ?string $date, string $column = 'date'): Builder
    {
        if (!$date) {
            return $query;
        }

        return $query->whereDate($column, $date);
    }

    /**
     * Scope a query to search by a title-like column.
     */
    public function scopeSearchByTitle(Builder $query, ?string $term, string $column = 'title'): Builder
    {
        if (!$term) {
            return $query;
        }

        return $query->where($column, 'like', "%{$term}%");
    }
}


