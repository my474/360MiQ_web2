'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const read = name => fs.readFileSync(path.join(__dirname, '..', name), 'utf8');
const script = read('footer.php').split('<script>')
  .find(block => block.includes("const prompt = document.getElementById('research-access')"))
  .split('</script>')[0];

for (const prefix of ['/', '/full/']) {
  for (const [page, query, tab] of [['market', 'data=NYSE', '5'], ['econ', 'country=HK', '7']]) {
    test(prefix + page + ' retains the selected indicator in sign-in and registration links', () => {
      const template = read(page + '.php');
      assert.ok(template.includes('data-indicator-tab="1"'));
      assert.ok(template.includes(`data-indicator-tab="' . $number . '"`));
      const url = new URL(prefix + page + '?' + query + '&tab=2#tab-' + tab, 'https://example.test');
      const actions = ['login', 'register'].map(view => ({
        href: new URL('account.php?view=' + view, url).href,
      }));
      const tabs = ['1', '2', tab].map(number => ({
        hash: number === '1' ? '#chartcontainerA1' : '#research-access',
        dataset: { indicatorTab: number },
        addEventListener(type, fn) { this[type] = fn; },
      }));
      const prompt = {
        querySelectorAll: () => actions, addEventListener() {}, hasAttribute: () => false,
        focus() {}, scrollIntoView() {},
      };
      vm.runInNewContext(script, {
        URL, location: url, history: { pushState(_, __, hash) { url.hash = hash; } },
        window: { matchMedia: () => ({ matches: true }), addEventListener() {} },
        document: { getElementById: () => prompt, querySelectorAll: () => tabs },
        clearTimeout() {}, setTimeout() {},
      });
      function check(number) {
        actions.forEach(({ href }, index) => {
          const account = new URL(href);
          assert.equal(account.pathname, prefix + 'account.php');
          assert.equal(account.searchParams.get('view'), index ? 'register' : 'login');
          assert.equal(account.searchParams.get('return_to'), prefix + page + '?' + query + '&tab=' + number);
        });
      }
      check(tab);
      for (const link of [tabs[1], tabs[2], tabs[0]]) {
        let prevented = false;
        link.click({ button: 0, preventDefault() { prevented = true; } });
        assert.equal(prevented, link !== tabs[0]);
        check(link.dataset.indicatorTab);
      }
    });
  }
}
