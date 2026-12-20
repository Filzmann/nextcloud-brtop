import { dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { runJavaScriptSuite } from '../../test-harness/Support/js-runner.mjs';

const root = dirname(dirname(fileURLToPath(import.meta.url)));

runJavaScriptSuite({
    root,
    testFiles: [
        'tests/js/category-a-browser-consumer-smoke.mjs',
        'tests/js/agenda-editor-smoke.js',
        'tests/js/admin-access-smoke.js',
        'tests/js/admin-demo-smoke.js',
        'tests/js/admin-document-configuration-smoke.js',
        'tests/js/br-dpo-settings-smoke.js',
        'tests/js/absence-review-smoke.js',
        'tests/js/meeting-components-smoke.js',
        'tests/js/model-smoke.js',
        'tests/js/meeting-repository-smoke.js',
        'tests/js/legislature-repository-smoke.js',
        'tests/js/legislature-editor-smoke.js',
        'tests/js/protocol-editor-smoke.js',
        'tests/js/protocol-preparation-smoke.js',
        'tests/js/persistent-horizontal-scroll-smoke.js',
        'tests/js/top-form-router-smoke.js',
        'tests/js/ui-smoke.js',
    ],
    successMessage: 'BRTop JavaScript tests passed',
});
