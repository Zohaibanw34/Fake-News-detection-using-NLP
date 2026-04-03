<?php

namespace App\Services;

/**
 * Mirrors Python nlp_util preprocessing so Laravel cache keys match FastAPI.
 * Profile must match .env NLP_TEXT_PROFILE and model_meta.json from training.
 */
final class NewsTextNormalizer
{
    public static function textProfile(): string
    {
        $p = (string) config('services.ml_api.text_profile', 'default');

        return in_array($p, ['default', 'pakistan'], true) ? $p : 'default';
    }

    public static function combineForModel(string $text, ?string $title = null, ?string $subject = null): string
    {
        $parts = [];
        foreach ([$subject, $title, $text] as $p) {
            if ($p === null || $p === '') {
                continue;
            }
            $t = trim($p);
            if ($t !== '') {
                $parts[] = $t;
            }
        }

        return implode(' ', $parts);
    }

    public static function preprocess(string $combined): string
    {
        $profile = self::textProfile();
        if ($profile === 'pakistan' && class_exists(\Normalizer::class)) {
            $n = \Normalizer::normalize($combined, \Normalizer::FORM_KC);
            if (is_string($n)) {
                $combined = $n;
            }
        }
        $s = mb_strtolower($combined, 'UTF-8');
        $s = preg_replace('/\s+/u', ' ', $s) ?? $s;

        return trim($s);
    }

    public static function fingerprint(string $text, ?string $title = null, ?string $subject = null): string
    {
        $raw = self::combineForModel($text, $title, $subject);

        return hash('sha256', self::preprocess($raw));
    }
}
