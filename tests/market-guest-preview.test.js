'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const test = require('node:test');

const source = fs.readFileSync(path.join(__dirname, '../assets/js/pages/market-main.js'), 'utf8');

for (const width of [390, 1440]) {
  test(`guest Market starts the breadth chart without a featured grid at ${width}px`, () => {
    const elements = { failedtable: { style: {} }, chartcontainerA1: {} };
    const resize = [];
    const charts = [];
    const jquery = () => ({
      on() {}, ready() {}, load() {}, click() {}, show() {}, hide() {},
    });
    const runtime = {
      URL, URLSearchParams,
      window: {
        __MARKET_PAGE_CONFIG: { exchangeName: 'NYSE', benchmark: 'SPY', longMA: 200 },
        location: new URL('https://example.test/full/market?data=NYSE'),
        innerWidth: width,
        addEventListener(type, fn) { if (type === 'resize') resize.push(fn); },
        requestAnimationFrame() {},
      },
      document: {
        documentElement: { clientWidth: width },
        getElementById: id => elements[id] || null,
        querySelector: selector => selector === 'main.indicator-preview' ? {} : null,
        querySelectorAll: () => [],
      },
      $: jquery, jQuery: jquery,
      marketCriticalRequests: {
        marketData: {
          done(callback) { callback('N,26121,500'); return this; },
          fail() { return this; },
          always() {},
        },
      },
      highstock(id) { charts.push(id); },
    };
    vm.runInNewContext(source, runtime, { filename: 'market-main.js' });
    assert.deepEqual(charts, ['chartcontainerA1']);
    runtime.loadMarketFeaturedPosts();
    runtime.window.innerWidth = width === 390 ? 1440 : 390;
    resize.forEach(fn => fn());
    runtime.updateColumns();
    assert.equal(runtime.marketFeaturedPostsLoaded, false);
  });
}
