/**
 * Preservation Property Tests — Task 2
 *
 * Property 2: Preservation — Empty State, Error Handling, and Storage Behavior
 *
 * Validates: Requirements 3.1, 3.2, 3.3, 3.4
 *
 * These tests MUST PASS on the current UNFIXED code — they capture baseline
 * behaviors that must remain unchanged after the fix is applied.
 */

'use strict';

// ---------------------------------------------------------------------------
// Extract internals from the IIFE source file
// ---------------------------------------------------------------------------

/**
 * Load the source file and expose renderTrafficSources, widgetStates,
 * widgetData, and the fetchWidget dispatcher via a global hook.
 *
 * We use the same patching strategy as the bug-condition test: replace the
 * closing `})();` with a call to __exposeForTest before the IIFE closes.
 */
function loadDashboard() {
  const fs = require('fs');
  const path = require('path');
  const src = fs.readFileSync(
    path.resolve(__dirname, '../../admin/js/dashsneak-dashboard.js'),
    'utf8'
  );

  const patched = src.replace(
    /\}\)\(\);?\s*$/,
    `
  if (typeof __exposeForTest === 'function') {
    __exposeForTest({
      renderTrafficSources: renderTrafficSources,
      widgetStates: widgetStates,
      widgetData: widgetData,
      fetchWidget: fetchWidget,
      activeDateRange: activeDateRange
    });
  }
})();`
  );

  let exposed = null;
  global.__exposeForTest = function (fns) { exposed = fns; };

  // Stubs for globals the IIFE reads at parse time
  global.window = global.window || {};
  global.window.dashsneakData = {
    restUrl: 'https://example.com/wp-json/dashsneak/v1',
    nonce: 'test-nonce',
    defaultStartDate: '2024-01-01',
    defaultEndDate: '2024-01-31'
  };
  global.Sortable = { create: function () {} };
  global.Chart = function () {};

  // eslint-disable-next-line no-eval
  eval(patched);

  delete global.__exposeForTest;

  if (!exposed || typeof exposed.renderTrafficSources !== 'function') {
    throw new Error('Failed to extract internals from source file');
  }
  return exposed;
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

// ---------------------------------------------------------------------------
// Load internals once
// ---------------------------------------------------------------------------

let renderTrafficSources;
let widgetStates;
let widgetData;
let fetchWidget;
let activeDateRange;

beforeAll(() => {
  const dashboard = loadDashboard();
  renderTrafficSources = dashboard.renderTrafficSources;
  widgetStates = dashboard.widgetStates;
  widgetData = dashboard.widgetData;
  fetchWidget = dashboard.fetchWidget;
  activeDateRange = dashboard.activeDateRange;
});

afterEach(() => {
  document.body.innerHTML = '';
  jest.restoreAllMocks();
  if (global.fetch && global.fetch.mockRestore) {
    global.fetch.mockRestore();
  }
});

// ---------------------------------------------------------------------------
// Property 2a — Empty data always renders "No traffic source data available."
// Validates: Requirement 3.1
// ---------------------------------------------------------------------------

describe('renderTrafficSources — Preservation: empty data renders no-data message', () => {

  /**
   * For all empty data arrays, the widget SHALL display
   * "No traffic source data available."
   */
  test('empty data array renders no-data message', () => {
    const body = makeBody();
    const tsEl = makeTsEl();

    renderTrafficSources(body, tsEl, { data: [] });

    expect(body.innerHTML).toContain('No traffic source data available.');
  });

  test('null data property renders no-data message', () => {
    const body = makeBody();
    const tsEl = makeTsEl();

    renderTrafficSources(body, tsEl, {});

    expect(body.innerHTML).toContain('No traffic source data available.');
  });

  test('empty data with null tsEl still renders no-data message', () => {
    const body = makeBody();

    renderTrafficSources(body, null, { data: [] });

    expect(body.innerHTML).toContain('No traffic source data available.');
  });

  test('empty data with fresh body element renders no-data message', () => {
    const body = document.createElement('div');
    const tsEl = makeTsEl();

    renderTrafficSources(body, tsEl, { data: [] });

    expect(body.innerHTML).toContain('No traffic source data available.');
  });

  test('empty data with pre-populated body still renders no-data message', () => {
    const body = makeBody();
    body.innerHTML = '<p>old content</p>';
    const tsEl = makeTsEl();

    renderTrafficSources(body, tsEl, { data: [] });

    expect(body.innerHTML).toContain('No traffic source data available.');
  });

});

// ---------------------------------------------------------------------------
// Property 2b — Fetch error sets widgetStates to 'error'
// Validates: Requirement 3.2
// ---------------------------------------------------------------------------

describe('fetchWidget — Preservation: error response sets widgetStates to error', () => {

  /**
   * When the fetch for highlights-traffic-sources fails, widgetStates
   * SHALL be set to 'error'.
   */
  test('network error sets widgetStates to error', async () => {
    // Build a minimal DOM node so fetchWidget can find [data-body]
    const body = document.createElement('div');
    body.setAttribute('data-body', 'highlights-traffic-sources');
    document.body.appendChild(body);

    const tsEl = document.createElement('span');
    tsEl.setAttribute('data-ts', 'highlights-traffic-sources');
    document.body.appendChild(tsEl);

    // Mock fetch to reject
    global.fetch = jest.fn().mockRejectedValue(new Error('Network error'));

    fetchWidget('highlights-traffic-sources');

    // Wait for the microtask queue to flush
    await new Promise(resolve => setTimeout(resolve, 0));

    expect(widgetStates['highlights-traffic-sources']).toBe('error');
  });

  test('non-ok HTTP response sets widgetStates to error', async () => {
    const body = document.createElement('div');
    body.setAttribute('data-body', 'highlights-traffic-sources');
    document.body.appendChild(body);

    const tsEl = document.createElement('span');
    tsEl.setAttribute('data-ts', 'highlights-traffic-sources');
    document.body.appendChild(tsEl);

    // Mock fetch to return a 500 response
    global.fetch = jest.fn().mockResolvedValue({
      ok: false,
      json: () => Promise.resolve({ message: 'Internal Server Error' })
    });

    fetchWidget('highlights-traffic-sources');

    await new Promise(resolve => setTimeout(resolve, 0));

    expect(widgetStates['highlights-traffic-sources']).toBe('error');
  });

});

// ---------------------------------------------------------------------------
// Property 2c — Successful fetch stores raw response in widgetData and sets
//               widgetStates to 'loaded'
// Validates: Requirement 3.3
// ---------------------------------------------------------------------------

describe('fetchWidget — Preservation: successful fetch stores data and sets loaded state', () => {

  /**
   * When the fetch succeeds, widgetData['highlights-traffic-sources'] SHALL
   * equal the raw API response and widgetStates SHALL be set to 'loaded'.
   */
  test('successful fetch stores raw response in widgetData', async () => {
    const body = document.createElement('div');
    body.setAttribute('data-body', 'highlights-traffic-sources');
    document.body.appendChild(body);

    const tsEl = document.createElement('span');
    tsEl.setAttribute('data-ts', 'highlights-traffic-sources');
    document.body.appendChild(tsEl);

    // Mock Chart so renderTrafficSources doesn't throw when data is non-empty
    global.Chart = jest.fn();

    const mockResponse = {
      data: [
        { sessionSource: 'google', sessionMedium: 'organic', sessions: '300' }
      ],
      cached_at: '2024-01-15T10:00:00Z'
    };

    global.fetch = jest.fn().mockResolvedValue({
      ok: true,
      json: () => Promise.resolve(mockResponse)
    });

    fetchWidget('highlights-traffic-sources');

    await new Promise(resolve => setTimeout(resolve, 0));

    expect(widgetData['highlights-traffic-sources']).toEqual(mockResponse);
    expect(widgetStates['highlights-traffic-sources']).toBe('loaded');
  });

  test('successful fetch with empty data still stores response and sets loaded', async () => {
    const body = document.createElement('div');
    body.setAttribute('data-body', 'highlights-traffic-sources');
    document.body.appendChild(body);

    const tsEl = document.createElement('span');
    tsEl.setAttribute('data-ts', 'highlights-traffic-sources');
    document.body.appendChild(tsEl);

    const mockResponse = { data: [], cached_at: '2024-01-15T10:00:00Z' };

    global.fetch = jest.fn().mockResolvedValue({
      ok: true,
      json: () => Promise.resolve(mockResponse)
    });

    fetchWidget('highlights-traffic-sources');

    await new Promise(resolve => setTimeout(resolve, 0));

    expect(widgetData['highlights-traffic-sources']).toEqual(mockResponse);
    expect(widgetStates['highlights-traffic-sources']).toBe('loaded');
  });

});

// ---------------------------------------------------------------------------
// Property 2d — startDate and endDate are appended to the fetch URL
// Validates: Requirement 3.4
// ---------------------------------------------------------------------------

describe('fetchWidget — Preservation: date range params appended to traffic-sources URL', () => {

  /**
   * When fetchWidget is called for highlights-traffic-sources, the constructed
   * URL SHALL contain both startDate and endDate query parameters.
   */
  test('fetch URL contains startDate and endDate', async () => {
    const body = document.createElement('div');
    body.setAttribute('data-body', 'highlights-traffic-sources');
    document.body.appendChild(body);

    const tsEl = document.createElement('span');
    tsEl.setAttribute('data-ts', 'highlights-traffic-sources');
    document.body.appendChild(tsEl);

    let capturedUrl = null;
    global.fetch = jest.fn().mockImplementation((url) => {
      capturedUrl = url;
      return Promise.resolve({
        ok: true,
        json: () => Promise.resolve({ data: [] })
      });
    });

    fetchWidget('highlights-traffic-sources');

    await new Promise(resolve => setTimeout(resolve, 0));

    expect(capturedUrl).not.toBeNull();
    expect(capturedUrl).toContain('startDate=');
    expect(capturedUrl).toContain('endDate=');
  });

  test('fetch URL contains the configured startDate value', async () => {
    const body = document.createElement('div');
    body.setAttribute('data-body', 'highlights-traffic-sources');
    document.body.appendChild(body);

    const tsEl = document.createElement('span');
    tsEl.setAttribute('data-ts', 'highlights-traffic-sources');
    document.body.appendChild(tsEl);

    let capturedUrl = null;
    global.fetch = jest.fn().mockImplementation((url) => {
      capturedUrl = url;
      return Promise.resolve({
        ok: true,
        json: () => Promise.resolve({ data: [] })
      });
    });

    fetchWidget('highlights-traffic-sources');

    await new Promise(resolve => setTimeout(resolve, 0));

    // activeDateRange is initialised from config.defaultStartDate / defaultEndDate
    // which we set to '2024-01-01' / '2024-01-31' in the stub above
    expect(capturedUrl).toContain(encodeURIComponent(activeDateRange.startDate));
    expect(capturedUrl).toContain(encodeURIComponent(activeDateRange.endDate));
  });

  test('fetch URL contains the /traffic-sources endpoint path', async () => {
    const body = document.createElement('div');
    body.setAttribute('data-body', 'highlights-traffic-sources');
    document.body.appendChild(body);

    const tsEl = document.createElement('span');
    tsEl.setAttribute('data-ts', 'highlights-traffic-sources');
    document.body.appendChild(tsEl);

    let capturedUrl = null;
    global.fetch = jest.fn().mockImplementation((url) => {
      capturedUrl = url;
      return Promise.resolve({
        ok: true,
        json: () => Promise.resolve({ data: [] })
      });
    });

    fetchWidget('highlights-traffic-sources');

    await new Promise(resolve => setTimeout(resolve, 0));

    expect(capturedUrl).toContain('/traffic-sources');
  });

});
