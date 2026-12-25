import { createServer } from 'node:http';

/**
 * A small imitation of guide.joomla.org, so that the tests never send a request to the real one.
 *
 * Every address under /help-pages-references is a page. All pages have the same translations.
 */
const TRANSLATIONS = {
  'nl-NL': 'Dutch',
  'de-DE': 'German',
  'pt-BR': 'Brazilian',
  'pt-PT': 'Portuguese',
  'fa-IR': 'Persian',
  // In the list, but the page itself is missing
  'fr-FR': null,
};

const IMAGE = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', 'base64');

const NORMAL_CONTENT = `
  <h2 id="description">Description</h2>
  <p>Text of the page. <a href="#description">Within the page</a> <a href="/user-guide">Other page</a></p>
  <img src="/images/screen.png" alt="Screen">`;

// Things that must never reach the visitor
const HOSTILE_CONTENT = `
  <p id="kept" onclick="window.hacked = 1" style="color: red">Text that stays</p>
  <script>window.hacked = 1</script>
  <img src="/images/missing.png" alt="Broken" onerror="window.hacked = 1">
  <a id="bad-link" href="javascript:window.hacked = 1">Bad link</a>
  <iframe src="/images/screen.png"></iframe>
  <form action="/login"><input name="password"><button>Log in</button></form>
  <svg onload="window.hacked = 1"></svg>`;

function render(baseUrl, path, language) {
  const name = path.split('/').pop();
  const title = language === 'en-GB' ? `Title of ${name}` : `${TRANSLATIONS[language]} title of ${name}`;
  const address = tag => baseUrl + (tag === 'en-GB' ? '' : `/${tag.toLowerCase()}`) + path;
  const alternates = ['en-GB', ...Object.keys(TRANSLATIONS)]
    .map(tag => `<link rel="alternate" hreflang="${tag}" href="${address(tag)}">`);

  return `<!DOCTYPE html>
<html lang="${language.toLowerCase()}" dir="${language === 'fa-IR' ? 'rtl' : 'ltr'}">
<head>
  <title>${title}</title>
  ${alternates.join('\n  ')}
  <link rel="stylesheet" href="/media/template.css">
</head>
<body>
  <div class="com-content-article item-page">
    <h1>${title}</h1>
    <div class="com-content-article__body">${name === 'users' ? HOSTILE_CONTENT : NORMAL_CONTENT}</div>
  </div>
</body>
</html>`;
}

export async function startGuide() {
  const guide = { url: '', mode: 'ok', requests: [] };

  const server = createServer((request, response) => {
    const { pathname, search } = new URL(request.url, guide.url);
    const send = (status, type, body) => response.writeHead(status, { 'Content-Type': type }).end(body);

    if (pathname === '/media/template.css') {
      return send(200, 'text/css', 'h1 { color: rgb(1, 2, 3); }');
    }

    if (pathname === '/images/screen.png') {
      return send(200, 'image/png', IMAGE);
    }

    if (pathname.startsWith('/help3/')) {
      return send(200, 'text/html; charset=utf-8', '<!DOCTYPE html><title>Joomla 3</title><h1>Static page of Joomla 3</h1>');
    }

    const [, prefix, path] = pathname.match(/^(?:\/([a-z]{2}-[a-z]{2}))?(\/help-pages-references\/.+)$/) ?? [];

    if (!path) {
      return send(404, 'text/plain', 'Not found');
    }

    guide.requests.push(pathname + search);

    if (guide.mode === 'silent') {
      return undefined;
    }

    if (guide.mode === 'error') {
      return send(503, 'text/plain', 'Secret message of the guide');
    }

    const language = prefix ? Object.keys(TRANSLATIONS).find(tag => tag.toLowerCase() === prefix) : 'en-GB';

    if (!language || TRANSLATIONS[language] === null) {
      return send(404, 'text/plain', 'Not found');
    }

    return send(200, 'text/html; charset=utf-8', render(guide.url, path, language));
  });

  await new Promise((resolve, reject) => {
    server.once('error', reject);
    server.listen(0, '127.0.0.1', resolve);
  });

  guide.url = `http://127.0.0.1:${server.address().port}`;

  guide.setMode = mode => {
    guide.mode = mode;
  };

  guide.reset = () => {
    guide.mode = 'ok';
    guide.requests = [];
  };

  guide.stop = () => {
    server.close();
    server.closeAllConnections();
  };

  return guide;
}
