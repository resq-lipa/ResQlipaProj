<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Admin-controlled switches, read through a short cache. */
class AppSetting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    /** Automatic ID checks when residents register (on unless an admin turns it off). */
    public const ID_VERIFICATION = 'id_verification_enabled';

    /** New residents wait for their barangay (or an admin) to approve them (on unless turned off). */
    public const RESIDENT_APPROVAL = 'resident_approval_required';

    public static function bool(string $key, bool $default): bool
    {
        $value = Cache::remember("app_setting:{$key}", 300, fn () => static::find($key)?->value);

        return $value === null ? $default : $value === '1';
    }

    public static function setBool(string $key, bool $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value ? '1' : '0']);
        Cache::forget("app_setting:{$key}");
    }
}
