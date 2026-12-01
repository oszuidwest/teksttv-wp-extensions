<?php

declare(strict_types=1);

namespace ZuidWest\TekstTVExtensions\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Actions;
use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ZuidWest\TekstTVExtensions\Plugin;

final class PluginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_init_registers_hooks_at_the_expected_priorities(): void
    {
        Actions\expectAdded('init')
            ->once()
            ->with([Plugin::class, 'register_ticker_blocks'], 10);
        Actions\expectAdded('admin_notices')
            ->once()
            ->with([Plugin::class, 'render_dependency_notice']);

        Plugin::init();
        $this->addToAssertionCount(2);
    }

    // The bootstrap loads both dependency stubs; the namespaced class_exists stub hides them and outlives the test, hence the separate process.
    #[RunInSeparateProcess]
    public function test_dependency_notice_is_hidden_from_unauthorised_users(): void
    {
        Functions\when('ZuidWest\\TekstTVExtensions\\class_exists')->justReturn(false);
        Functions\when('esc_html')->returnArg();
        Functions\expect('current_user_can')
            ->once()
            ->with('activate_plugins')
            ->andReturn(false);

        ob_start();
        Plugin::render_dependency_notice();
        $output = ob_get_clean();

        $this->assertSame('', $output);
    }

    public function test_dependency_notice_is_empty_when_dependencies_are_available(): void
    {
        Functions\expect('current_user_can')
            ->once()
            ->with('activate_plugins')
            ->andReturn(true);

        ob_start();
        Plugin::render_dependency_notice();
        $output = ob_get_clean();

        $this->assertSame('', $output);
    }
}
