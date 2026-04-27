/**
 * Unit / Example Tests — Task 2.1
 *
 * Tests for exportCSV header behaviour (Report_Header + blank separator).
 *
 * Validates: Requirements 1.1, 1.2, 1.3, 1.4, 2.1, 3.1, 3.2
 */

'use strict';

// ---------------------------------------------------------------------------
// Load the dashboard IIFE and expose internals via __exposeForTest
// ---------------------------------------------------------------------------

function loadDashboard() {
  const fs   = require('fs');
  const path = require('path');
  const src  = fs.readFileSync(
    path.resolve(__dirname, '../../admin/js/dashsneak-dashboard.js'),
    'utf8'
  );

  // Patch the closing `})();` to call __exposeForTest with the closure vars
  const patched = src.replace(
    /\}\)\(\);?\s*$/,
    `
  if (typeof __exposeForTest === 'function') {
    __exposeForTest({
      exportCSV:       exportCSV,
      activeDateRange: activeDateRange,
      widgetData:      widgetData
    });
  }
})();`
  );

  let exposed = null;
  global.__exposeForTest = function (fns) { exposed = fns; };

  // Stubs for globals read at IIFE parse time
  global.window            = global.window || {};
  global.window.dashsneakData = {};
  global.Sortable          = { create: function () {} };
  global.Chart             = function () {};

  // eslint-disable-next-line no-eval
  eval(patched);

  delete global.__exposeForTest;

  if (!exposed || typeof exposed.exportCSV !== 'function') {
    throw new Error('Failed to extract exportCSV from source file');
  }
  return exposed;
}

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

/**
 * Call exportCSV and capture the anchor element that was created.
 * Returns { csvContent, filename } decoded from the anchor href / download.
 */
function captureExport(exportCSV) {
  let capturedAnchor = null;
  const origCreate = document.createElement.bind(document);

  jest.spyOn(document, 'createElement').mockImplementation(function (tag) {
    const el = origCreate(tag);
    if (tag === 'a') {
      capturedAnchor = el;
    }
    return el;
  });

  // Prevent real DOM append/click side-effects
  jest.spyOn(document.body, 'appendChild').mockImplementation(function () {});
  jest.spyOn(document.body, 'removeChild').mockImplementation(function () {});

  exportCSV();

  document.createElement.mockRestore();
  document.body.appendChild.mockRestore();
  document.body.removeChild.mockRestore();

  if (!capturedAnchor) {
    return { csvContent: null, filename: null };
  }

  const href = capturedAnchor.href || '';
  const prefix = 'data:text/csv;charset=utf-8,';
  const encoded = href.startsWith(prefix) ? href.slice(prefix.length) : href;
  const csvContent = decodeURIComponent(encoded);
  const filename   = capturedAnchor.download || '';

  return { csvContent, filename };
}

// ---------------------------------------------------------------------------
// Load once for all tests
// ---------------------------------------------------------------------------

let exportCSV, activeDateRange, widgetData;

beforeAll(() => {
  const exposed = loadDashboard();
  exportCSV       = exposed.exportCSV;
  activeDateRange = exposed.activeDateRange;
  widgetData      = exposed.widgetData;
});

beforeEach(() => {
  // Set a known date range before each test
  activeDateRange.startDate = '2025-01-01';
  activeDateRange.endDate   = '2025-01-31';

  // Inject minimal widget data so sections.length > 2 (export proceeds)
  widgetData['top-pages'] = {
    data: [{ pageTitle: 'Home', screenClass: '', views: 100, activeUsers: 80, eventCount: 200, bounceRate: '40' }]
  };
});

afterEach(() => {
  // Clean up injected widget data
  Object.keys(widgetData).forEach(function (k) { delete widgetData[k]; });
  document.body.innerHTML = '';
});

// ---------------------------------------------------------------------------
// Tests
// ---------------------------------------------------------------------------

describe('exportCSV — Report_Header behaviour', () => {

  /**
   * Requirement 1.1, 1.3: First row contains "Report Date Range" and the
   * active date range in "YYYY-MM-DD to YYYY-MM-DD" format.
   */
  test('first row contains "Report Date Range" and "2025-01-01 to 2025-01-31"', () => {
    const { csvContent } = captureExport(exportCSV);
    expect(csvContent).not.toBeNull();

    const lines = csvContent.split('\n');
    expect(lines[0]).toContain('Report Date Range');
    expect(lines[0]).toContain('2025-01-01 to 2025-01-31');
  });

  /**
   * Requirement 1.2: Second row is a blank separator row.
   */
  test('second row is an empty string (blank separator)', () => {
    const { csvContent } = captureExport(exportCSV);
    expect(csvContent).not.toBeNull();

    const lines = csvContent.split('\n');
    expect(lines[1]).toBe('');
  });

  /**
   * Requirement 2.1: Filename matches analytics-export-{startDate}-{endDate}.csv
   */
  test('filename matches analytics-export-{startDate}-{endDate}.csv', () => {
    const { filename } = captureExport(exportCSV);
    expect(filename).toBe('analytics-export-2025-01-01-2025-01-31.csv');
  });

  /**
   * Requirement 3.1, 3.2: Changing activeDateRange before a second export
   * updates the header — no stale values from the first export.
   */
  test('changing activeDateRange before second export updates the header', () => {
    // First export
    const first = captureExport(exportCSV);
    expect(first.csvContent).not.toBeNull();
    expect(first.csvContent.split('\n')[0]).toContain('2025-01-01 to 2025-01-31');

    // Update the date range
    activeDateRange.startDate = '2025-03-01';
    activeDateRange.endDate   = '2025-03-31';

    // Second export
    const second = captureExport(exportCSV);
    expect(second.csvContent).not.toBeNull();

    const secondLines = second.csvContent.split('\n');
    expect(secondLines[0]).toContain('2025-03-01 to 2025-03-31');
    expect(secondLines[0]).not.toContain('2025-01-01 to 2025-01-31');
    expect(second.filename).toBe('analytics-export-2025-03-01-2025-03-31.csv');
  });

  /**
   * Requirement 1.4: Same-day range renders as "2025-06-01 to 2025-06-01".
   */
  test('same-day range renders as "2025-06-01 to 2025-06-01"', () => {
    activeDateRange.startDate = '2025-06-01';
    activeDateRange.endDate   = '2025-06-01';

    const { csvContent, filename } = captureExport(exportCSV);
    expect(csvContent).not.toBeNull();

    const lines = csvContent.split('\n');
    expect(lines[0]).toContain('2025-06-01 to 2025-06-01');
    expect(filename).toBe('analytics-export-2025-06-01-2025-06-01.csv');
  });

});
