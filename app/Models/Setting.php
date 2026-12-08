<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Key/value settings. A college-specific value overrides the global (college_id = null) value.
 */
class Setting extends Model
{
    protected $guarded = ['id'];

    protected static array $cache = [];

    public static function get(string $key, $default = null, ?int $collegeId = null)
    {
        $ck = ($collegeId ?? 0).'|'.$key;
        if (! array_key_exists($ck, static::$cache)) {
            $value = null;
            if ($collegeId) {
                $value = static::where('college_id', $collegeId)->where('key', $key)->value('value');
            }
            if ($value === null) {
                $value = static::whereNull('college_id')->where('key', $key)->value('value');
            }
            static::$cache[$ck] = $value;
        }

        return static::$cache[$ck] ?? $default;
    }

    public static function put(string $key, $value, ?int $collegeId = null, string $group = 'general'): void
    {
        static::updateOrCreate(['college_id' => $collegeId, 'key' => $key], ['value' => $value, 'group' => $group]);
        static::$cache = [];
    }

    public static function flushCache(): void
    {
        static::$cache = [];
    }
}
