'use strict';

const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const test = require('node:test');

const php = process.env.PHP_BINARY || 'php';
const skip = spawnSync(php, ['-v']).error ? 'Set PHP_BINARY to run feed tests' : false;
const memberOnly = [
  'db_fa_get.php', 'db_get_CCASS.php', 'db_peers_get.php', 'db_income4Sankey_get.php',
  'db_PBband_get.php', 'db_valuationbands_get.php', 'db_chartcomposer_get.php',
];
const files = [
  ...memberOnly, 'db_stockquote_get.php', 'db_stockinfo_get.php', 'db_econ_get.php',
  'db_top10_get.php', 'db_top10_name_get.php', 'account/market-access.php',
];

// Exercise the actual entry points, with only session identity and the data store stubbed.
const bootstrap = `<?php
function miq_account_is_authenticated() { return getenv('MEMBER') === '1'; }
function miq_stock_db() {
    if (getenv('ROWS') === '') exit('database reached');
    return new FixtureDB;
}
class FixtureDB {
    public $num_rows;
    private $rows;
    function __construct() {
        $this->rows = json_decode(getenv('ROWS'), true);
        $this->num_rows = count($this->rows);
    }
    function prepare($sql) { fwrite(STDERR, $sql); return $this; }
    function bind_param($types, ...$params) {
        if (strpos(basename($_SERVER['SCRIPT_FILENAME']), 'db_top10') === 0) {
            fwrite(STDERR, 'BIND=' . json_encode($params));
        }
    }
    function execute() {}
    function get_result() { return $this; }
    function close() {}
    function fetch_assoc() { return array_shift($this->rows); }
}
define('MYSQLI_ASSOC', 1);
function formatInput($value, $db) { return $value; }
function mysqli_query($db, $sql) { return $db->prepare($sql); }
function mysqli_fetch_array($result, $mode) { return $result->fetch_assoc(); }
function mysqli_close($db) {}
`;

function fixture(t, prefix) {
  const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'research-feeds-'));
  t.after(() => fs.rmSync(tmp, { recursive: true, force: true }));
  const cwd = path.join(tmp, prefix);
  fs.mkdirSync(path.join(cwd, 'account'), { recursive: true });
  fs.writeFileSync(path.join(cwd, 'account/bootstrap.php'), bootstrap);
  for (const file of files) fs.copyFileSync(path.join(__dirname, '..', file), path.join(cwd, file));
  return (file, query, member = false, rows) => {
    const setup = `
      $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
      $_SERVER['HTTP_REFERER'] = 'https://360miq.com/${prefix}stockinfo';
      $_SERVER['SCRIPT_FILENAME'] = realpath($argv[1]);
      parse_str($argv[2], $_GET);
      register_shutdown_function(function() { fwrite(STDERR, 'STATUS=' . (http_response_code() ?: 200)); });
      require $argv[1];`;
    const r = spawnSync(php, ['-n', '-r', setup, file, query], {
      cwd, encoding: 'utf8',
      env: { ...process.env, MEMBER: member ? '1' : '0', ROWS: rows ? JSON.stringify(rows) : '' },
    });
    assert.equal(r.status, 0, file + r.stdout + r.stderr);
    assert.doesNotMatch(r.stdout, /Warning:|Deprecated:|Notice:/);
    const [sql, status] = r.stderr.split('STATUS=');
    return { sql, status: Number(status), body: r.stdout };
  };
}

const denied = { sql: '', status: 401, body: '' };
const quote = { code: 'AAPL', exchange: 'NASDAQ', tradedate: '2024-01-02', open: 11, high: 13,
  low: 10, close: 12, volume: 500, name_tc: '', name_en: 'Apple', shares: 5, market_cap: 60,
  currency: 'USD', isIEX: 0, value: 91 };

for (const prefix of ['', 'full/']) {
  test('/' + prefix + 'econ only sends unemployment chart inputs to guests', { skip }, t => {
    const request = fixture(t, prefix);
    const rows = ['Unemployment Rate (%)', 'Recession', 'Employment', 'Hidden']
      .map(series => ({ series, tradedate: '2024-01-02', value: 4, citation: 'source', note: 'note' }));
    const us = request('db_econ_get.php', 'country=US&data=labor', false, rows);
    assert.match(us.sql, /series = 'Unemployment Rate \(%\)'/);
    assert.deepEqual(us.body.trim().split('\n').map(l => l.split('¤')[0]), ['Unemployment Rate (%)', 'Recession']);
    const hk = [{ tradedate: '2024-01-02', unemployment_rate_both: 4, unemployment_rate_seasonally_adjusted: 3,
      underemployment_rate_both: 1, labor_force_both: 2, labor_force_yoy_both: 5, labor_force_participation_both: 6 }];
    const guest = request('db_econ_get.php', 'country=HK&data=labor', false, hk);
    assert.doesNotMatch(guest.sql, /underemployment_rate_both/);
    assert.equal(guest.body.trim(), '2024-01-02¤4¤3');
    assert.equal(request('db_econ_get.php', 'country=HK&data=labor', true, hk).body.trim(), '2024-01-02¤4¤3¤1¤2¤5¤6');
    for (const query of ['country=US&data=growth', 'country[]=US&data=labor', 'country=HK&data=trade', 'country=XX&data=labor']) {
      assert.deepEqual(request('db_econ_get.php', query), denied);
    }
    assert.match(request('db_econ_get.php', 'country=US&data=growth', true, rows).body, /Employment/);
  });

  test('/' + prefix + 'stock detail, Composer and Advanced Chart need a session', { skip }, t => {
    const request = fixture(t, prefix);
    for (const file of memberOnly) {
      assert.deepEqual(request(file, 'data=AAPL&preview=1'), denied, file);
      assert.equal(request(file, 'data=AAPL', true).body, 'database reached');
    }
    const history = 'db_stockquote_get.php';
    for (const file of [history, 'db_stockinfo_get.php']) {
      assert.deepEqual(request(file, 'data=AAPL&isIEX=1'), denied);
      assert.deepEqual(request(file, 'data=AAPL&preview[]=1'), denied);
    }
    const us = request(history, 'data=AAPL&preview=1&limit=9999&isIEX=1', false, [quote]);
    assert.match(us.sql, /DESC LIMIT 331/);
    assert.match(us.body, /^24012,11,13,10,12,500/);
    assert.match(request(history, 'data=0700.HK&preview=1', false, [quote]).sql, /DESC LIMIT 381/);
    assert.match(request(history, 'data=AAPL&isIEX=1', true, [quote]).sql, /10\.1/);
    for (const member of [false, true]) {
      const info = request('db_stockinfo_get.php', 'data=AAPL&preview=1', member, [quote]);
      assert.equal(info.body.split('_').length, 15);
      assert.equal(info.body.split('_').at(-1), member ? '91' : '');
    }
  });

  test('/' + prefix + 'Race names and closing prices remain public', { skip }, t => {
    const request = fixture(t, prefix);
    assert.match(request('db_top10_get.php', 'data=AAPL&isIEX=0', false, [quote]).body, /^AAPL,.*?,12/);
    assert.match(request('db_top10_name_get.php', 'data=AAPL', false, [quote]).body, /^AAPL;;Apple;NASDAQ/);
  });

  test('/' + prefix + 'Race excludes NUL-padded symbols from single-ticker requests and responses', { skip }, t => {
    const request = fixture(t, prefix);
    const blank = '\0'.repeat(20);
    const rows = [{ ...quote, code: blank }, { ...quote, code: 'NKE\0\0' }];
    for (const file of ['db_top10_get.php', 'db_top10_name_get.php']) {
      for (const input of ['NKE', encodeURIComponent(blank) + ',nke']) {
        const result = request(file, 'data=' + input, false, rows);
        const params = JSON.parse(result.sql.split('BIND=')[1]);
        assert.deepEqual(params.slice(0, 10), ['NKE', ...Array(9).fill(null)]);
        assert.match(result.body, /^NKE[,;]/);
        assert.doesNotMatch(result.body, /\x00/);
        assert.equal(result.body.trim().split('\n').length, 1);
      }
    }
  });
}
