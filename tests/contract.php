<?php
/**
 * Contract test against the real upstream TekstTV and Streekomroep APIs.
 *
 * @package TekstTV_WP_Extensions
 */

declare(strict_types=1);

use Brain\Monkey;
use Brain\Monkey\Functions;
use TekstTV\BlockRegistry;
use ZuidWest\TekstTVExtensions\Schedule;
use ZuidWest\TekstTVExtensions\ScheduleTickerBlocks;

$root = dirname(__DIR__);
$teksttv_path = getenv('TEKSTTV_PATH') ?: $root . '/upstream/teksttv';
$streekomroep_path = getenv('STREEKOMROEP_PATH') ?: $root . '/upstream/streekomroep';

/**
 * Fail the contract test with a useful error.
 *
 * @param bool   $condition Whether the contract condition is satisfied.
 * @param string $message   Failure description.
 */
function teksttv_wp_extensions_contract_assert(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, 'Contract failure: ' . $message . "\n");
        exit(1);
    }
}

require_once $root . '/vendor/autoload.php';
Monkey\setUp();
Functions\stubEscapeFunctions();
Functions\when('sanitize_html_class')->returnArg();
Functions\when('sanitize_text_field')->alias('trim');
Functions\when('wp_parse_args')->alias(static fn (array $args, array $defaults): array => array_merge($defaults, $args));

$upstream_files = [
    $teksttv_path . '/src/AdminPage.php',
    $teksttv_path . '/src/BlockRegistry.php',
    $teksttv_path . '/src/Helpers.php',
    $streekomroep_path . '/src/BroadcastSchedule.php',
];
foreach ($upstream_files as $upstream_file) {
    teksttv_wp_extensions_contract_assert(
        is_readable($upstream_file),
        'required upstream file is missing: ' . $upstream_file
    );
    require_once $upstream_file;
}

foreach (['getCurrentRadioBroadcast', 'getNextRadioBroadcast', 'getToday', 'getTomorrow'] as $method) {
    teksttv_wp_extensions_contract_assert(
        method_exists(\Streekomroep\BroadcastSchedule::class, $method),
        'Streekomroep\\BroadcastSchedule::' . $method . '() is unavailable'
    );
}

require_once $root . '/src/Schedule.php';
require_once $root . '/src/ScheduleTickerBlocks.php';

$schedule = new class () implements Schedule {
    public function get_current_radio_broadcast(): object
    {
        return new class () {
            public function getName(): string
            {
                return 'Morning Show';
            }
        };
    }

    public function get_next_radio_broadcast(): null
    {
        return null;
    }

    public function get_today(): object
    {
        return (object) ['television' => [(object) ['name' => 'News']]];
    }

    public function get_tomorrow(): object
    {
        return (object) ['television' => []];
    }
};

(new ScheduleTickerBlocks(static fn (): Schedule => $schedule))->register();

$expected_types = [
    'streekomroep_ticker_current_fm',
    'streekomroep_ticker_next_fm',
    'streekomroep_ticker_today_tv',
    'streekomroep_ticker_tomorrow_tv',
];
teksttv_wp_extensions_contract_assert(
    array_keys(BlockRegistry::all('ticker')) === $expected_types,
    'the real TekstTV registry did not receive exactly four ticker types'
);

$saved = BlockRegistry::save('streekomroep_ticker_current_fm', []);
teksttv_wp_extensions_contract_assert(
    $saved === ['type' => 'streekomroep_ticker_current_fm'],
    'the real TekstTV registry save contract changed'
);
teksttv_wp_extensions_contract_assert(
    BlockRegistry::build('streekomroep_ticker_current_fm', [], 'tv1') === [
        ['message' => 'Nu op FM: Morning Show'],
    ],
    'the current FM ticker output no longer matches the real registry contract'
);
teksttv_wp_extensions_contract_assert(
    BlockRegistry::build('streekomroep_ticker_today_tv', [], 'tv1') === [
        ['message' => 'Vandaag op TV: News'],
    ],
    'the television ticker output no longer matches the real registry contract'
);

ob_start();
BlockRegistry::render('streekomroep_ticker_current_fm', 3, [], 'teksttv_ticker');
teksttv_wp_extensions_contract_assert(
    str_contains((string) ob_get_clean(), '<label for="teksttv-ticker-3-prefix">Voorvoegsel</label>'),
    'the prefix field no longer renders through the TekstTV section and field helpers'
);

fwrite(STDOUT, "Upstream contract verified.\n");
