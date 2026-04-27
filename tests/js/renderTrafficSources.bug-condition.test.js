/**
 * Bug Condition Exploration Test — Task 1
 *
 * Property 1: Hardcoded Bucket Discards Real Sources
 *
 * Validates: Requirements 1.1, 1.2
 *
 * CRITICAL: This test MUST FAIL on unfixed code.
 * Failure confirms the bug exists — hardcoded bucket matching discards all
 * rows whose sessionSource/sessionMedium do not contain "linkedin",
 * "newsletter", or medium "email".
 *
 * NOTE: This test encodes the expected behavior and will PASS after the fix.
 */

'use strict';

// ---------------------------------------------------------------------------
// Extract renderTrafficSources from the IIFE source file
// ---------------------------------------------------------------------------

/**
 * Load the source file and expose renderTrafficSources via a global hook.
 * We inject a `__exposeRenderTrafficSources` global before evaluating the
 * module so the IIFE can call it to hand back the function reference.
 */
function loadRenderTrafficSources() {
  const fs = require('fs');
  const path = require('path');
  const src = fs.readFileSync(
    path.resolve(__dirname, '../../admin/js/dashsneak-dashboard.js'),
    'utf8'
  );

  // Patch: append a line inside the IIFE that exposes the function via global.
  // We do this by wrapping the source so that after the IIFE runs we can
  // grab the function. Since the function is declared inside the IIFE we
  // use a different strategy: we eval a modified copy that exports it.
  //
  // Strategy: replace the closing `})();` of the IIFE with code that
  // assigns renderTrafficSources to a global before closing.
  const patched = src.replace(
    /\}\)\(\);?\s*$/,
    `
  if (typeof __exposeForTest === 'function') {
    __exposeForTest({ renderTrafficSources: renderTrafficSources });
  }
})();`
  );

  let exposed = null;
  global.__exposeForTest = function (fns) { exposed = fns; };

  // Provide stubs for globals the IIFE reads at parse time
  global.window = global.window || {};
  global.window.dashsneakData = {};
  global.Sortable = { create: function () {} };
  global.Chart = function () {};

  // eslint-disable-next-line no-eval
  eval(patched);

  delete global.__exposeForTest;

  if (!exposed || typeof exposed.renderTrafficSources !== 'function') {
    throw new Error('Failed to extract renderTrafficSources from source file');
  }
  return exposed.renderTrafficSources;
}

// ---------------------------------------------------------------------------
// Test helpers
// ---------------------------------------------------------------------------

function makeBody() {
  const body = document.createElement('div');
  document.body.appendChild(body);
  return body;
}

function makeTsEl() {
  return document.createElement('span');
}

/**
 * Capture the Chart constructor arguments by replacing global.Chart with a spy.
 * Returns { capturedData } after calling fn().
 */
function withChartSpy(fn) {
  let capturedData = null;
  global.Chart = jest.fn(function (_canvas, config) {
    capturedData = config.data;
  });
  fn();
  return { capturedData };
}

// ---------------------------------------------------------------------------
// Load the function under test once
// ---------------------------------------------------------------------------

let renderTrafficSources;

beforeAll(() => {
  renderTrafficSources = loadRenderTrafficSources();
});

afterEach(() => {
  document.body.innerHTML = '';
});

// ---------------------------------------------------------------------------
// Bug Condition Exploration Tests
// ---------------------------------------------------------------------------

describe('renderTrafficSources — Bug Condition: hardcoded buckets discard real sources', () => {

  /**
   * Test 1: Direct traffic — (direct) / (none) / 500 sessions
   *
   * Expected (correct behavior): Chart data contains 500
   * Actual on unfixed code:      Chart data is [0, 0, 0]  ← BUG
   */
  test('direct traffic: Chart data should contain 500 sessions', () => {
    const body = makeBody();
    const tsEl = makeTsEl();
    const data = {
      data: [{ sessionSource: '(direct)', sessionMedium: '(none)', sessions: '500' }]
    };

    const { capturedData } = withChartSpy(() => {
      renderTrafficSources(body, tsEl, data);
    });

    expect(capturedData).not.toBeNull();
    const chartValues = capturedData.datasets[0].data;
    const total = chartValues.reduce((sum, v) => sum + v, 0);

    // EXPECTED TO FAIL on unfixed code: total will be 0 instead of 500
    expect(total).toBe(500);
  });

  /**
   * Test 2: Organic search — google / organic / 300 sessions
   *
   * Expected (correct behavior): Chart data contains 300
   * Actual on unfixed code:      Chart data is [0, 0, 0]  ← BUG
   */
  test('organic search: Chart data should contain 300 sessions', () => {
    const body = makeBody();
    const tsEl = makeTsEl();
    const data = {
      data: [{ sessionSource: 'google', sessionMedium: 'organic', sessions: '300' }]
    };

    const { capturedData } = withChartSpy(() => {
      renderTrafficSources(body, tsEl, data);
    });

    expect(capturedData).not.toBeNull();
    const chartValues = capturedData.datasets[0].data;
    const total = chartValues.reduce((sum, v) => sum + v, 0);

    // EXPECTED TO FAIL on unfixed code: total will be 0 instead of 300
    expect(total).toBe(300);
  });

  /**
   * Test 3: Referral — chatgpt.com / referral / 120 sessions
   *
   * Expected (correct behavior): Chart data contains 120
   * Actual on unfixed code:      Chart data is [0, 0, 0]  ← BUG
   */
  test('referral traffic: Chart data should contain 120 sessions', () => {
    const body = makeBody();
    const tsEl = makeTsEl();
    const data = {
      data: [{ sessionSource: 'chatgpt.com', sessionMedium: 'referral', sessions: '120' }]
    };

    const { capturedData } = withChartSpy(() => {
      renderTrafficSources(body, tsEl, data);
    });

    expect(capturedData).not.toBeNull();
    const chartValues = capturedData.datasets[0].data;
    const total = chartValues.reduce((sum, v) => sum + v, 0);

    // EXPECTED TO FAIL on unfixed code: total will be 0 instead of 120
    expect(total).toBe(120);
  });

  /**
   * Test 4: Mixed sources — multiple rows, none matching hardcoded buckets
   *
   * Expected (correct behavior): sum of Chart data equals sum of all sessions
   * Actual on unfixed code:      sum of Chart data is 0  ← BUG
   */
  test('mixed sources: sum of Chart data should equal sum of all sessions', () => {
    const body = makeBody();
    const tsEl = makeTsEl();
    const rows = [
      { sessionSource: '(direct)',      sessionMedium: '(none)',    sessions: '500' },
      { sessionSource: 'google',        sessionMedium: 'organic',   sessions: '300' },
      { sessionSource: 'chatgpt.com',   sessionMedium: 'referral',  sessions: '120' },
      { sessionSource: 'm.facebook.com',sessionMedium: 'referral',  sessions: '95'  },
    ];
    const data = { data: rows };
    const expectedTotal = rows.reduce((sum, r) => sum + parseInt(r.sessions, 10), 0); // 1015

    const { capturedData } = withChartSpy(() => {
      renderTrafficSources(body, tsEl, data);
    });

    expect(capturedData).not.toBeNull();
    const chartValues = capturedData.datasets[0].data;
    const actualTotal = chartValues.reduce((sum, v) => sum + v, 0);

    // EXPECTED TO FAIL on unfixed code: actualTotal will be 0 instead of 1015
    expect(actualTotal).toBe(expectedTotal);
  });

});
