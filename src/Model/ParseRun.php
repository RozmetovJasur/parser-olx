<?php

declare(strict_types=1);

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $version
 * @property string $category_url
 * @property array|null $params
 * @property string $status
 * @property int $total_count
 * @property int $error_count
 */
class ParseRun extends Model
{
    protected $table = 'parse_runs';

    protected $fillable = [
        'version',
        'source',
        'category_url',
        'params',
        'status',
        'total_count',
        'error_count',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'params' => 'array',
        'total_count' => 'integer',
        'error_count' => 'integer',
        'version' => 'integer',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public const STATUS_RUNNING = 'running';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class, 'run_id');
    }

    /** Keyingi versiya raqami (global ketma-ket). */
    public static function nextVersion(): int
    {
        return (int) static::max('version') + 1;
    }
}
