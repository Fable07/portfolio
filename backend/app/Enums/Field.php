<?php

namespace App\Enums;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * The professional "fields" of the 3-in-1 portfolio (see docs/DESIGN-3IN1.md).
 * Each field has its own projects, certifications, timeline, profile and resume.
 *
 * Stored as a plain string column, so adding a case here is enough to add a field.
 * Keep in sync with frontend/src/config/fields.js.
 */
enum Field: string
{
    case Developer = 'developer';
    case Network = 'network';
    case Security = 'security';
    case Iot = 'iot';

    /** A request without a field means the original (Developer) portfolio. */
    public const DEFAULT = self::Developer;

    /** Validation rule for a `field` input. */
    public static function rule(): Enum
    {
        return Rule::enum(self::class);
    }
}
