<?php

/**
 * Raw PHP unit-test runner – no PHPUnit, no Composer.
 *
 * Usage:
 *   php run-tests.php          run every tests/*Test.php file
 *   php run-tests.php Cart     run only files whose name contains "Cart"
 *
 * Output:
 *   - results in the terminal
 *   - HTML report: reports/report.html
 *   - exit code 0 = all passed, 1 = something failed (for CI)
 */

declare(strict_types=1);

require __DIR__ . '/bootstrap/autoload.php';   // load the app classes
require __DIR__ . '/tests/framework.php';      // test(), assertSame(), ...

$filter = $argv[1] ?? '';
$started = microtime(true);

// 1. Discover and run the test files --------------------------------------------
$files = glob(__DIR__ . '/tests/*Test.php') ?: [];
sort($files);


foreach ($files as $file) {
    if ($filter !== '' && stripos(basename($file), $filter) === false) {
        continue;
    }
    // Include inside a function so each test file has its own variable scope.
    (static function (string $__file): void {
        require $__file;
    })($file);
}

$totalMs = (microtime(true) - $started) * 1000;
$passed  = count(array_filter($results, fn(array $result): bool => $result['passed']));
$failed  = count($results) - $passed;

// 2. Terminal output -------------------------------------------------------------
$useColor = stream_isatty(STDOUT);
$paint = fn(string $text, string $code): string => $useColor ? "\033[{$code}m{$text}\033[0m" : $text;

echo "Raw PHP Unit Tests (PHP " . PHP_VERSION . ")\n\n";

$currentGroup = null;
foreach ($results as $result) {
    if ($result['group'] !== $currentGroup) {
        $currentGroup = $result['group'];
        echo $currentGroup . "\n";
    }
    if ($result['passed']) {
        echo '  ' . $paint('✔', '32') . ' ' . $result['name'] . "\n";
    } else {
        echo '  ' . $paint('✘', '31') . ' ' . $result['name'] . "\n";
        echo '      ' . $paint('→ ' . $result['message'], '31') . "  ({$result['where']})\n";
    }
}

$summary = sprintf('%d tests, %d passed, %d failed (%.1f ms)', count($results), $passed, $failed, $totalMs);
echo "\n" . ($failed === 0 ? $paint("OK – $summary", '32') : $paint("FAILURES! – $summary", '31')) . "\n";

// 3. HTML report -----------------------------------------------------------------
$h = fn(string $s): string => htmlspecialchars($s);

$groups = [];
foreach ($results as $result) {
    $groups[$result['group']][] = $result;
}

$sections = '';
foreach ($groups as $group => $rows) {
    $groupFailed = count(array_filter($rows, fn(array $result): bool => !$result['passed']));
    $badge = $groupFailed === 0
        ? '<span class="badge pass">' . count($rows) . ' passed</span>'
        : '<span class="badge fail">' . $groupFailed . ' failed</span>';

    $items = '';
    foreach ($rows as $result) {
        $items .= '<tr class="' . ($result['passed'] ? 'pass' : 'fail') . '">'
            . '<td class="icon">' . ($result['passed'] ? '✔' : '✘') . '</td>'
            . '<td>' . $h($result['name'])
            . ($result['passed'] ? '' : '<div class="msg">' . $h($result['message']) . '<span class="where">' . $h($result['where']) . '</span></div>')
            . '</td>'
            . '<td class="ms">' . number_format($result['ms'], 2) . ' ms</td></tr>';
    }

    $sections .= "<section><h2>{$h($group)} {$badge}</h2><table>{$items}</table></section>";
}

$status  = $failed === 0 ? 'pass' : 'fail';
$title   = $failed === 0 ? 'All tests passed' : "$failed test(s) failed";
$pct     = count($results) > 0 ? round($passed / count($results) * 100) : 0;
$date    = date('Y-m-d H:i:s');
$phpVer  = PHP_VERSION;
$total   = count($results);

$html = <<<HTML
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Raw PHP Unit Test Report</title>
<style>
  :root { --pass:#1a7f37; --pass-bg:#dafbe1; --fail:#cf222e; --fail-bg:#ffebe9; --muted:#6e7781; --line:#e6e8eb; }
  * { box-sizing: border-box; }
  body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color:#1f2328; max-width: 860px; margin: 32px auto; padding: 0 16px; }
  h1 { margin: 0 0 4px; font-size: 1.6rem; }
  .sub { color: var(--muted); margin: 0 0 20px; font-size: .9rem; }
  .summary { display:flex; align-items:center; gap:16px; padding:16px 20px; border-radius:10px; margin-bottom:24px; }
  .summary.pass { background: var(--pass-bg); color: var(--pass); }
  .summary.fail { background: var(--fail-bg); color: var(--fail); }
  .summary strong { font-size: 1.2rem; }
  .stats { margin-left:auto; display:flex; gap:20px; font-weight:600; }
  .bar { height:8px; background: var(--fail-bg); border-radius:4px; overflow:hidden; margin:-12px 0 24px; }
  .bar span { display:block; height:100%; background: var(--pass); }
  section { margin-bottom: 24px; }
  h2 { font-size: 1.05rem; display:flex; align-items:center; gap:10px; border-bottom:2px solid var(--line); padding-bottom:6px; }
  .badge { font-size:.75rem; padding:2px 8px; border-radius:999px; font-weight:600; }
  .badge.pass { background: var(--pass-bg); color: var(--pass); }
  .badge.fail { background: var(--fail-bg); color: var(--fail); }
  table { border-collapse: collapse; width:100%; }
  td { padding: 7px 8px; border-bottom: 1px solid var(--line); vertical-align: top; }
  td.icon { width: 28px; font-weight: 700; }
  tr.pass td.icon { color: var(--pass); }
  tr.fail td.icon { color: var(--fail); }
  tr.fail { background: #fff8f7; }
  td.ms { width: 90px; text-align:right; color: var(--muted); font-size:.85rem; font-variant-numeric: tabular-nums; }
  .msg { color: var(--fail); font-family: ui-monospace, Menlo, Consolas, monospace; font-size: .85rem; margin-top: 4px; }
  .where { color: var(--muted); margin-left: 10px; }
  footer { color: var(--muted); font-size: .8rem; margin-top: 32px; }
</style>
</head>
<body>
  <h1>Raw PHP Unit Test Report</h1>
  <p class="sub">Shopping Cart app</p>

  <div class="summary {$status}">
    <strong>{$title}</strong>
    <div class="stats"><span>{$total} tests</span><span>✔ {$passed}</span><span>✘ {$failed}</span></div>
  </div>
  <div class="bar"><span style="width: {$pct}%"></span></div>

  {$sections}

  <footer>Generated by run-tests.php on {$date} · PHP {$phpVer} · {$h(number_format($totalMs, 1))} ms</footer>
</body>
</html>
HTML;

if (!is_dir(__DIR__ . '/reports')) {
    mkdir(__DIR__ . '/reports');
}
file_put_contents(__DIR__ . '/reports/report.html', $html);
echo "HTML report: reports/report.html\n";

// 4. Exit code for CI ------------------------------------------------------------
exit($failed === 0 ? 0 : 1);
