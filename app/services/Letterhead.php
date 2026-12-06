<?php

namespace app\services;

use app\models\SiwesSetting;

/**
 * Reads the letterhead configuration: the Director's identity, the uploaded
 * signature and stamp images, the mission and vision statements.
 *
 * Everything is stored in siwes_settings so it can be edited from the
 * Management console without touching code.
 */
class Letterhead
{
    public const DEFAULTS = [
        'director_name'        => 'ENGR. ADEYEMI, Festus Oluwasogo',
        'director_credentials' => 'MNSE, COREN REG.',
        'unit_name'            => 'STUDENTS INDUSTRIAL WORK EXPERIENCE SCHEME UNIT',
        'signature_path'       => null,
        'stamp_path'           => null,
        'mission_statement'    => 'To equip students with practical, industry-relevant skills by facilitating well-supervised experiential learning placements that bridge the gap between classroom theory and the world of work.',
        'vision_statement'     => 'To be a top-class institution in the pursuit of knowledge and scholarship through teaching, learning, research and exemplary service to humanity.',
    ];

    public static function get(string $key, ?string $default = null): string
    {
        $value = SiwesSetting::get('letterhead_' . $key);
        if ($value === null || $value === '') {
            $value = self::DEFAULTS[$key] ?? $default;
        }
        return (string) ($value ?? '');
    }

    public static function root(): string
    {
        return \core\Application::$ROOT_DIR ?? dirname(__DIR__, 2);
    }

    /** Relative path of the signature image, or null when not uploaded. */
    public static function signaturePath(): ?string
    {
        $path = self::get('signature_path');
        if ($path === '') {
            return null;
        }
        return is_file(self::root() . '/' . ltrim($path, '/')) ? $path : null;
    }

    /** Relative path of the stamp image, or null when not uploaded. */
    public static function stampPath(): ?string
    {
        $path = self::get('stamp_path');
        if ($path === '') {
            return null;
        }
        return is_file(self::root() . '/' . ltrim($path, '/')) ? $path : null;
    }

    /** All values the letter/portal views need, in one array. */
    public static function all(): array
    {
        return [
            'director_name'        => self::get('director_name'),
            'director_credentials' => self::get('director_credentials'),
            'unit_name'            => self::get('unit_name'),
            'signature_path'       => self::signaturePath(),
            'stamp_path'           => self::stampPath(),
            'mission_statement'    => self::get('mission_statement'),
            'vision_statement'     => self::get('vision_statement'),
        ];
    }
}
