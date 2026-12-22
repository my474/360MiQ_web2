'use strict';

const assert = require('node:assert/strict');
const { execFileSync, spawnSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');

const root = path.resolve(__dirname, '..');
const php = process.env.PHP_BINARY || 'php';
const skip = spawnSync(php, ['-v']).error ? 'Set PHP_BINARY to run PHP rendering tests' : false;

// Render the real tab markup without bootstrapping the account database.
const template = fs.readFileSync(path.join(root, 'tool.php'), 'utf8')
  .replace(/include "\.\/(meta|header|footer)\.php"/g, '');

function render(tab, member, prefix = '/full/') {
  const setup = `<?php
    $_GET = ['tab' => '${tab}', 'stockcode' => 'AAPL'];
    $request_uri = '${prefix}tool?tab=${tab}&stockcode=AAPL';
    $miq_account_user = ${member ? "['id' => 1]" : 'null'};
  ?>`;
  return execFileSync(php, ['-n'], { cwd: root, input: setup + template, encoding: 'utf8' });
}

for (const tab of [1, 2, 3]) {
  test(`Tool tab ${tab} exposes only Race to guests`, { skip }, () => {
    const guest = render(tab, false);
    assert.match(guest, /id="raceInput"/);
    assert.match(guest, /tool-main\.js/);
    assert.deepEqual([...guest.matchAll(/data-tool-tab="(\d)"/g)].map(m => m[1]), ['2', '3']);
    assert.doesNotMatch(guest, /id="(?:tab-[23]|data-series|toolStockChartCode)"|tool-composer\.js|tool-stock-chart\.js|stock-chart-engine\.js/);
    assert.match(guest, /id="research-access"/);
    assert.ok(guest.includes(encodeURIComponent(`/full/tool?tab=${tab}&stockcode=AAPL`)));
  });
}

test('Race starts visible in the HTML and account links stay in the current directory', { skip }, () => {
  for (const prefix of ['/', '/full/']) {
    const guest = render(1, false, prefix);
    assert.match(guest, /<div id="raceContainer"><\/div>/);
    assert.match(guest, /src="assets\/js\/pages\/tool-main\.js/);
    for (const view of ['login', 'register']) {
      const target = encodeURIComponent(`${prefix}tool?tab=1&stockcode=AAPL`);
      assert.ok(guest.includes(`href="account.php?view=${view}&amp;return_to=${target}"`));
    }
  }
});

test('Tool members retain both chart panels and scripts', { skip }, () => {
  const member = render(3, true);
  assert.doesNotMatch(member, /data-tool-tab=|id="research-access"/);
  for (const item of ['id="tab-1"', 'id="tab-2"', 'id="tab-3"', 'tool-main.js', 'tool-composer.js', 'tool-stock-chart.js']) {
    assert.ok(member.includes(item), item);
  }
});
