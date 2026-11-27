<?php

namespace App\Support;

use Illuminate\Contracts\Database\Eloquent\Builder as EloquentContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Search and paging for list tables, done in the database. Every word the person types must appear in at least one of the columns.
 * Use with a plain GET form (name "q"); the views keep the query string on the page links.
 */
class TableSearch
{
    public const PER_PAGE = 25;

    /** The cleaned search text of this request ('' when none). */
    public static function term(Request $request, string $name = 'q'): string
    {
        return trim(preg_replace('/\s+/', ' ', (string) $request->query($name, '')) ?? '');
    }

    /**
     * Narrow a query to rows matching the search text.
     *
     * @template TQuery of Builder|QueryBuilder|EloquentContract
     *
     * @param  TQuery  $query
     * @param  list<string>  $columns  qualified column names ("users.name") or "relation.column" for a relation of an Eloquent model
     * @return TQuery
     */
    public static function apply($query, Request|string $input, array $columns)
    {
        $term = is_string($input) ? trim($input) : self::term($input);
        if ($term === '' || $columns === []) {
            return $query;
        }
        foreach (array_slice(array_filter(explode(' ', $term)), 0, 6) as $word) {
            // "!" is the escape character, so the same search is literal on MySQL and on SQLite
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($word, 0, 60)).'%';
            $query->where(function ($q) use ($columns, $like) {
                foreach ($columns as $column) {
                    if ($q instanceof Builder && str_contains($column, '.') && method_exists($q->getModel(), explode('.', $column)[0])) {
                        [$relation, $field] = explode('.', $column, 2);
                        $q->orWhereHas($relation, fn ($r) => $r->whereRaw($r->getQuery()->getGrammar()->wrap($field)." like ? escape '!'", [$like]));
                    } else {
                        $q->orWhereRaw(($q instanceof Builder ? $q->getQuery() : $q)->getGrammar()->wrap($column)." like ? escape '!'", [$like]);
                    }
                }
            });
        }

        return $query;
    }

    /** Search then page, keeping the search and filters in the page links. */
    public static function paginate($query, Request $request, array $columns, int $perPage = self::PER_PAGE)
    {
        return self::apply($query, $request, $columns)->paginate($perPage)->withQueryString();
    }

    /**
     * The same search and paging for a list that is built in code rather than read from one query (reports, rosters).
     * Still done on the server: only the page that is asked for is sent to the browser.
     *
     * @param  iterable<int|string, mixed>  $rows
     * @param  callable(mixed): string  $haystack  the text of a row that the search looks in
     */
    public static function collection(iterable $rows, Request $request, callable $haystack, int $perPage = self::PER_PAGE, string $qName = 'q', string $pageName = 'page'): LengthAwarePaginator
    {
        $rows = collect($rows);
        $words = array_slice(array_filter(explode(' ', mb_strtolower(self::term($request, $qName)))), 0, 6);
        if ($words !== []) {
            $rows = $rows->filter(function ($row) use ($words, $haystack) {
                $text = mb_strtolower($haystack($row));

                return collect($words)->every(fn ($w) => str_contains($text, $w));
            });
        }
        $page = max(1, (int) $request->query($pageName, 1));

        return (new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page, ['path' => $request->url(), 'pageName' => $pageName]))->withQueryString();
    }
}
