import { spawn } from 'node:child_process';
import { cpSync, mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { createServer } from 'node:net';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

/**
 * Runs the help site with the web server of PHP, in a copy with its own configuration, cache and logs.
 * The copy uses the classes in the folder `src` of this repository.
 */
const HERE = dirname(fileURLToPath(import.meta.url));
const ROOT = resolve(HERE, '../../..');
const SITE = join(ROOT, 'cache/cypress');

function getFreePort() {
  return new Promise((done, fail) => {
    const server = createServer();

    server.once('error', fail);
    server.listen(0, '127.0.0.1', () => {
      const { port } = server.address();

      server.close(() => done(port));
    });
  });
}

async function waitFor(url, php) {
  for (let i = 0; i < 100; i++) {
    if (php.failure) {
      throw new Error(`The web server of PHP did not start: ${php.failure}. Set PHP_BINARY to the path of PHP 8.3 or later.`);
    }

    try {
      return await fetch(url, { redirect: 'manual' });
    } catch {
      await new Promise(done => setTimeout(done, 100));
    }
  }

  throw new Error('The web server of PHP does not answer.');
}

export async function startSite(guideUrl) {
  const settings = {
    cache: { enabled: true },
    template: { cache: { enabled: true } },
    guide: { url: guideUrl, timeout: 2, test_page: true },
    joomla3: { url: `${guideUrl}/help3` },
  };

  const site = {};

  site.configure = (changes = {}) => {
    const config = JSON.parse(readFileSync(join(ROOT, 'etc/config.dist.json'), 'utf8'));

    for (const source of [settings, changes]) {
      for (const [group, values] of Object.entries(source)) {
        config[group] = { ...config[group], ...values };
      }
    }

    config.template.cache.path = 'cache/twig';
    writeFileSync(join(SITE, 'etc/config.json'), JSON.stringify(config));
  };

  site.clearCache = () => {
    rmSync(join(SITE, 'cache/jhelp'), { recursive: true, force: true, maxRetries: 5 });
  };

  site.reset = () => {
    site.configure();
    site.clearCache();
  };

  rmSync(SITE, { recursive: true, force: true, maxRetries: 5 });

  for (const folder of ['cache', 'logs', 'vendor']) {
    mkdirSync(join(SITE, folder), { recursive: true });
  }

  for (const folder of ['templates', 'www']) {
    cpSync(join(ROOT, folder), join(SITE, folder), { recursive: true });
  }

  for (const file of ['help-keys.json', 'joomla3-help-pages.json']) {
    cpSync(join(ROOT, 'etc', file), join(SITE, 'etc', file));
  }

  writeFileSync(join(SITE, 'vendor/autoload.php'), `<?php\n\nreturn require ${JSON.stringify(join(ROOT, 'vendor/autoload.php').replaceAll('\\', '/'))};\n`);
  site.reset();

  const port = await getFreePort();
  const php = spawn(
    process.env.PHP_BINARY || 'php',
    ['-S', `127.0.0.1:${port}`, '-t', join(SITE, 'www'), join(HERE, 'router.php')],
    { env: { ...process.env, XDEBUG_MODE: 'off' }, stdio: 'ignore' },
  );

  php.once('error', error => {
    php.failure = error.message;
  });
  php.once('exit', code => {
    php.failure ??= `it stopped with code ${code}`;
  });

  site.url = `http://127.0.0.1:${port}`;
  site.stop = () => php.kill();
  process.once('exit', site.stop);
  process.once('disconnect', site.stop);

  await waitFor(`${site.url}/media/css/help.css`, php);

  return site;
}
