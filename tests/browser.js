// Load-more button, tested in a simulated browser: node tests/browser.js (requires jsdom).
const {JSDOM} = require('jsdom');
const source = require('fs').readFileSync(require('path').join(__dirname, '../events.js'), 'utf8');
const KEY = 'loop-test';
const TOTAL = 8;
const page = (n, prefix) => {
  const first = (n - 1) * 3 + 1;
  const items = [0, 1, 2].filter(i => first + i <= TOTAL)
    .map(i => `<div data-loop-item="${i}" data-loop-key="${KEY}">Event ${first + i}</div>`).join('');
  const link = (target, label) => `<a href="https://example.test${prefix}/events/?${KEY}=${target}">${label}</a>`;
  return `<html lang="en"><body><div class="et_pb_section">${items}<div class="c2b_more">`
    + (n > 1 ? link(n - 1, 'Previous') : '') + (n < 3 ? link(n + 1, 'Next') : '') + '</div></div></body></html>';
};
const pause = () => new Promise(resolve => setTimeout(resolve, 100));

(async () => {
  let failed = false;
  // Page path, then language directory used by Divi in pagination links.
  for (const [path, prefix] of [['/events/', ''], ['/fr/events/', '/fr'], ['/fr/events/', '']]) {
    const {window} = new JSDOM(page(1, prefix), {url: 'https://example.test' + path, runScripts: 'outside-only', pretendToBeVisual: true});
    window.c2bDisplay = ['more'];
    window.CSS = {escape: value => value};
    window.fetch = async url => {
      const target = new URL(String(url));
      if (target.pathname !== path) throw Error('redirected');
      return {ok: true, text: async () => page(Number(target.searchParams.get(KEY)), prefix)};
    };
    window.eval(source);
    await pause();
    const button = window.document.querySelector('.c2b-load');
    for (let i = 0; button && i < 2; i++) { button.click(); await pause(); }
    const texts = [...window.document.querySelectorAll('[data-loop-item]')].map(e => e.textContent);
    const ok = Boolean(button) && new Set(texts).size === TOTAL && texts.length === TOTAL && button.style.display === 'none';
    console.log(`${ok ? 'ok  ' : 'FAIL'} page ${path}, links ${prefix || '/'}: ${texts.length} of ${TOTAL} items`);
    failed ||= !ok;
    window.close();
  }
  process.exit(failed ? 1 : 0);
})();
