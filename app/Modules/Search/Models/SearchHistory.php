<?php

namespace App\Modules\Search\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'query'])]
class SearchHistory extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'search_histories';

    public const KEEP = 10;

    public static function remember(int $userId, string $query): void
    {
        try {
            static::where('user_id', $userId)->where('query', $query)->delete();
            static::create(['user_id' => $userId, 'query' => $query]);

            $keep = static::where('user_id', $userId)->orderByDesc('id')->limit(self::KEEP)->pluck('id');
            static::where('user_id', $userId)->whereNotIn('id', $keep)->delete();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public static function recent(int $userId): \Illuminate\Support\Collection
    {
        return static::where('user_id', $userId)->orderByDesc('id')->limit(self::KEEP)->pluck('query');
    }
}
