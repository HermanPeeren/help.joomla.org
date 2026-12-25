import { defineConfig } from 'cypress';
import { startGuide } from './server/guide.js';
import { startSite } from './server/site.js';

export default defineConfig({
  allowCypressEnv: false,
  // Nothing in these tests may go to a real site
  blockHosts: ['*.joomla.org'],
  screenshotsFolder: 'screenshots',
  video: false,

  e2e: {
    // Cypress removes the Content-Security-Policy of the site without this
    experimentalCspAllowList: ['default-src', 'script-src', 'frame-src', 'form-action'],
    specPattern: 'e2e/**/*.cy.js',
    supportFile: 'support/e2e.js',

    async setupNodeEvents(on, config) {
      const guide = await startGuide();
      const site = await startSite(guide.url);

      on('task', {
        // Back to the start: an empty cache, the default settings and a guide that works
        reset() {
          guide.reset();
          site.reset();

          return null;
        },

        clearCache() {
          site.clearCache();

          return null;
        },

        // For example { guide: { language: 'browser' } }
        configure(settings) {
          site.configure(settings);

          return null;
        },

        // 'ok', 'error' (status 503) or 'silent' (no answer)
        setGuide(mode) {
          guide.setMode(mode);

          return null;
        },

        getGuideRequests() {
          return guide.requests;
        },
      });

      on('after:run', () => {
        site.stop();
        guide.stop();
      });

      config.baseUrl = site.url;
      config.expose = { ...config.expose, guideUrl: guide.url };

      return config;
    },
  },
});
