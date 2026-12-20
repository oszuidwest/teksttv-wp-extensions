<?php

declare(strict_types=1);

namespace TekstTV;

if (!class_exists(Helpers::class)) {
    final class Helpers
    {
        public static function field_for(string $prefix, int|string $index, string $field): void
        {
        }

        public static function field_attrs(string $prefix, int|string $index, string $field): void
        {
            echo 'name="' . esc_attr($prefix . '[' . $index . '][' . $field . ']') . '"';
        }
    }
}
