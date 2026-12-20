<?php

declare(strict_types=1);

namespace TekstTV;

if (!class_exists(AdminPage::class)) {
    final class AdminPage
    {
        public static function render_block_section_start(string $title, string $description = '', string $modifier = ''): void
        {
        }

        public static function render_block_section_end(): void
        {
        }
    }
}
