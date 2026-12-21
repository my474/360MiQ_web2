'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const read = file => fs.readFileSync(path.join(__dirname, '../assets/js', file), 'utf8');
const page = read('pages/stockinfo-main.js');
const helper = page.match(/function stockValuationResult\([^]*?\n\}/)[0];

test('guest valuations use the score-only API and tolerate older chart scripts', () => {
  const context = vm.createContext({
    stockPreview: true,
    stockcode: 'AAPL',
    valuationBands() { assert.fail('legacy renderer requires a chart container'); },
  });
  vm.runInContext(helper, context);
  const score = type => context.stockValuationResult([], '', type, 'chartcontainerA1')[1];
  assert.equal(score('PB Band'), -1);
  vm.runInContext(read('ValuationBands.js'), context);
  context.valuationBands = (symbol, table, prices, type, container) => {
    assert.equal(container, null);
    return ['', type === 'PB Band' ? 2 : 4];
  };
  assert.equal(score('PB Band'), 2);
  assert.equal(score('PE Band'), 4);
});

test('signed-in valuations only render charts with an existing target', () => {
  const context = vm.createContext({
    stockPreview: false, stockcode: 'AAPL', stockname_en_tc: 'Apple',
    document: { getElementById: id => id === 'chartcontainerA1' ? {} : null },
    valuationBands: (symbol, table, prices, type, container) => container,
    valuationBandSummary: () => 'summary',
  });
  vm.runInContext(helper, context);
  assert.equal(context.stockValuationResult([], '', 'PE Band', 'chartcontainerA1'), 'chartcontainerA1');
  assert.equal(context.stockValuationResult([], '', 'PB Band', 'chartcontainerC1'), 'summary');
});
