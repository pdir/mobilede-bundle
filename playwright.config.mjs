// Frontend tests of the Twig templates and the JavaScript of the bundle.
//
// Stage 1 (this config, runs on GitHub): the real Twig templates are rendered with
// test data (tests/Frontend/fixtures/render.php) and tested in real browsers.
//
//   npm ci && npx playwright install --with-deps
//   npm run test:frontend

import { defineConfig, devices } from '@playwright/test';

const port = 8765;

export default defineConfig({
    testDir: './tests/Frontend/specs',
    outputDir: './tests/Frontend/results',
    fullyParallel: true,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    reporter: process.env.CI
        ? [['github'], ['html', { outputFolder: 'tests/Frontend/report', open: 'never' }]]
        : [['list'], ['html', { outputFolder: 'tests/Frontend/report', open: 'never' }]],

    use: {
        baseURL: `http://127.0.0.1:${port}`,
        locale: 'de-DE',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },

    projects: [
        { name: 'chromium', use: { ...devices['Desktop Chrome'] } },
        { name: 'firefox', use: { ...devices['Desktop Firefox'] } },
        { name: 'webkit', use: { ...devices['Desktop Safari'] } },
        { name: 'mobile-chrome', use: { ...devices['Pixel 7'] } },
        { name: 'mobile-safari', use: { ...devices['iPhone 15'] } },
    ],

    webServer: {
        command: `php tests/Frontend/fixtures/render.php && php -S 127.0.0.1:${port} tests/Frontend/router.php`,
        url: `http://127.0.0.1:${port}/list.html`,
        reuseExistingServer: !process.env.CI,
        stdout: 'ignore',
        stderr: 'ignore',
    },
});
