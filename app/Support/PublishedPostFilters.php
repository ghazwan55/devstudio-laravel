<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Safe search/category filters for public published post listing.
 */
final class PublishedPostFilters
{
    private const MAX_SEARCH_LENGTH = 100;

    private const MAX_CATEGORY_LENGTH = 80;

    /** @var array<string, list<string>> */
    private const CATEGORY_ALIASES = [
        'Flutter & Dart' => ['Flutter & Dart', 'Flutter'],
        'Node.js & Backend' => ['Node.js & Backend'],
        'Databases' => ['Databases'],
        'Artificial Intelligence' => ['Artificial Intelligence'],
        'Web Development' => ['Web Development'],
        'Programming Tips' => ['Programming Tips'],
    ];

    /**
     * @return array{0: Builder, 1: array{search: string, category: string}}
     */
    public static function apply(Builder $query, Request $request): array
    {
        $search = self::normalizeSearch($request->query('search'));
        $category = self::normalizeCategory($request->query('category'));

        if ($category !== '') {
            $aliases = self::CATEGORY_ALIASES[$category] ?? null;
            if ($aliases !== null) {
                $query->whereIn('category', $aliases);
            } else {
                $query->whereRaw('LOWER(category) = ?', [mb_strtolower($category)]);
            }
        }

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function (Builder $inner) use ($like): void {
                $inner->where('title', 'like', $like)
                    ->orWhere('excerpt', 'like', $like);
            });
        }

        return [$query, ['search' => $search, 'category' => $category]];
    }

    private static function normalizeSearch(mixed $raw): string
    {
        if (! is_string($raw)) {
            return '';
        }

        return mb_substr(trim($raw), 0, self::MAX_SEARCH_LENGTH);
    }

    private static function normalizeCategory(mixed $raw): string
    {
        if (! is_string($raw)) {
            return '';
        }

        $category = mb_substr(trim($raw), 0, self::MAX_CATEGORY_LENGTH);
        if ($category === '' || strcasecmp($category, 'all') === 0) {
            return '';
        }

        return $category;
    }
}
