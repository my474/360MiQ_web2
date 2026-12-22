'use strict';

const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const test = require('node:test');

const root = path.resolve(__dirname, '..');
const php = process.env.PHP_BINARY || 'php';
const skip = spawnSync(php, ['-v']).error ? 'Set PHP_BINARY to run Market feed tests' : false;
const breadth = 'db_market_get.php';
const summaries = ['db_market_trendgauge_get.php', 'db_index_get.php', 'db_sectorperformance_get.php'];
const memberFeeds = [
  'db_valuationbandsIndex_get.php', 'db_get_SP500_ratio.php', 'db_get_CCASS_market.php',
  'db_get_HKHousing.php', 'db_SurpriseIndex_get.php', 'db_treemap_index_get.php', 'db_chartcomposer_get.php',
];
const exchanges = {
  NYSE: ['SPY', 'N'], NASDAQ: ['QQQ', 'O'], HKEX: ['2800.HK', 'K'],
  SHSE: ['510500.SH', 'M'], SZSE: ['159903.SZ', 'L'], LSE: ['ISF.L', 'J'],
  ASX: ['STW.AX', 'I'], TSX: ['XIC.TO', 'H'], NSE: ['NIFTYIETF.N', '#'], TYO: ['1306.T', '0'],
};

// Run the endpoints including exit/401 in fresh PHP processes. The mock database
// deliberately returns extra rows even for a narrow query to test both layers.
const bootstrap = `<?php
function miq_account_is_authenticated() { return getenv('TEST_MEMBER') === '1'; }
function miq_stock_db() {
    if (getenv('TEST_ROWS') === '') {
        header('Content-Type: text/plain');
        echo 'database reached';
        exit;
    }
    return true;
}
define('MYSQLI_ASSOC', 1);
function mysqli_query($connection, $sql) {
    fwrite(STDERR, $sql);
    return json_decode(getenv('TEST_ROWS'), true);
}
function mysqli_fetch_array(&$rows, $mode) { return array_shift($rows); }
function mysqli_close($connection) {}
`;

function fixture(t, prefix) {
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'miq-market-'));
  t.after(() => fs.rmSync(dir, { recursive: true, force: true }));
  const cwd = path.join(dir, prefix);
  fs.mkdirSync(path.join(cwd, 'account'), { recursive: true });
  fs.writeFileSync(path.join(cwd, 'account/bootstrap.php'), bootstrap);
  for (const file of [breadth, ...summaries, ...memberFeeds, 'account/market-access.php']) {
    fs.copyFileSync(path.join(root, file), path.join(cwd, file));
  }
  return (file, query, member = false, rows) => {
    const phpCode = `
      $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
      $_SERVER['HTTP_REFERER'] = 'https://360miq.com/${prefix}market';
      $_SERVER['SCRIPT_FILENAME'] = realpath($argv[1]);
      $_COOKIE['session'] = 'unverified';
      parse_str($argv[2], $_GET);
      $_POST = ['type' => 'mb', 'code' => 'NYSEClose>20dSMA'];
      register_shutdown_function(function () { fwrite(STDERR, "\nSTATUS=" . (http_response_code() ?: 200)); });
      require $argv[1];
    `;
    const r = spawnSync(php, ['-n', '-r', phpCode, file, query], {
      cwd, encoding: 'utf8',
      env: { ...process.env, TEST_MEMBER: member ? '1' : '0', TEST_ROWS: rows ? JSON.stringify(rows) : '' },
    });
    assert.equal(r.status, 0, r.stderr + r.stdout);
    const [sql, status] = r.stderr.split('\nSTATUS=');
    return { status: Number(status), body: r.stdout, sql };
  };
}

for (const prefix of ['', 'full/']) {
  test('/' + prefix + 'Market guest queries and serializes only the five first-chart series', { skip }, t => {
    const request = fixture(t, prefix);
    for (const [exchange, [symbol, code]] of Object.entries(exchanges)) {
      const long = ['HKEX', 'SHSE', 'SZSE'].includes(exchange) ? 250 : 200;
      const names = ['3dSMA>18dSMA', '10dSMA>50dSMA', '50dSMA>' + long + 'dSMA', 'Hindenburg']
        .map(name => exchange + name);
      const rows = [...names, symbol, exchange + 'Close>20dSMA', exchange + 'McClellanOsc', 'unknown']
        .map(data_name => ({ data_name, tradedate: '2026-01-02', value: 0.5 }));
      const result = request(breadth, 'data=' + exchange + '&member=1', false, rows);
      assert.equal(result.status, 200);
      assert.ok(result.sql.includes("data_name IN ('" + names.join("','") + "')"));
      assert.ok(result.sql.includes("code = '" + symbol + "'"));
      assert.doesNotMatch(result.sql, /like/i);
      assert.deepEqual(result.body.trim().split('\n').map(line => line.split(',')[0]),
        ['1', '2', long === 250 ? '4' : '3', 'Hindenburg', code]);
      if (exchange === 'NYSE') {
        const full = request(breadth, 'data=NYSE', true, rows);
        assert.match(full.sql, /like 'NYSE%'/);
        assert.match(full.body, /^5,/m);
        assert.match(full.body, /^G,/m);
      }
    }
  });

  test('/' + prefix + 'Market denies detail requests before opening the data connection', { skip }, t => {
    const request = fixture(t, prefix);
    const denied = { status: 401, body: '', sql: '' };
    for (const suffix of ['NYSEAdv', 'NYSEMarginDebt', 'HKEXShortSelling', 'SZSEShortMargin', 'SHSEShortMargin']) {
      assert.deepEqual(request(breadth, 'data=' + suffix), denied);
      assert.equal(request(breadth, 'data=' + suffix, true).body, 'database reached');
    }
    for (const query of ['', 'data[]=NYSE', 'data=NYSE%20', 'data=UNKNOWN']) {
      assert.deepEqual(request(breadth, query), denied);
    }
    for (const file of [...summaries, ...memberFeeds]) {
      assert.deepEqual(request(file, 'data=NYSE'), denied, file);
      assert.equal(request(file, 'data=NYSE', true).body, 'database reached', file);
      if (summaries.includes(file)) assert.equal(request(file, '').body, 'database reached', file);
      else assert.deepEqual(request(file, ''), denied, file);
    }
  });
}

test('Market data URLs stay in the current installation', () => {
  const page = fs.readFileSync(path.join(root, 'market.php'), 'utf8');
  const script = fs.readFileSync(path.join(root, 'assets/js/pages/market-main.js'), 'utf8');
  assert.match(page, /url: "db_market_get\.php\?data=/);
  assert.doesNotMatch(page + script, /["']\/db_/);
});
