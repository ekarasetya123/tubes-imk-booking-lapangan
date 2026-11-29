// @ts-check
const { defineConfig, devices } = require('@playwright/test');

module.exports = defineConfig({
  testDir: './tests',
  testMatch: /.*\.js$/,
  fullyParallel: true,
  reporter: 'list',
  use: {
    baseURL: 'http://localhost/lapanganku/public',
    trace: 'on-first-retry',
  },
  projects: [
    {
      name: 'chromium',
      use: devices['Desktop Chrome'],
    },
  ],
  // Apache dijalankan secara terpisah di port 80; tidak perlu webServer bawaan Playwright.
});
