<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchoolHoliday extends Model
{
    use HasFactory;

    protected $table = 'school_holiday';

    protected $fillable = [
        'uuid',
        'start_date',
        'end_date',
        'name',
        'regional_scope',
        'temporal_scope',
        'nationwide',
        'subdivisions',
        'exception_note',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'nationwide' => 'boolean',
        'subdivisions' => 'array',
    ];

    /**
     * By default only the regular statewide dates are used. Regional or school-type
     * variants (exception_note set) are read explicitly via exceptions().
     */
    protected static function booted(): void
    {
        static::addGlobalScope('statewide', fn(Builder $query) => $query->whereNull('exception_note'));
    }

    public static function exceptions(): Builder
    {
        return static::withoutGlobalScope('statewide')->whereNotNull('exception_note');
    }

    /**
     * Note for a variant record from the OpenHolidays API, or null for the regular dates.
     * - comment: e.g. "Inseln Sylt, Föhr, Amrum, Helgoland und die Halligen"
     * - groups that only cover vocational schools (code ending in -BBS, e.g. DE-MV-BBS)
     */
    public static function exceptionNoteFromApi(array $holiday): ?string
    {
        foreach ($holiday['comment'] ?? [] as $comment) {
            if (($comment['language'] ?? null) === 'DE' && filled($comment['text'] ?? null)) {
                return $comment['text'];
            }
        }

        $groups = collect($holiday['groups'] ?? [])->pluck('code')->filter();
        if ($groups->isNotEmpty() && $groups->every(fn($code) => str_ends_with($code, '-BBS'))) {
            return 'Berufliche Schulen';
        }

        return null;
    }
}
