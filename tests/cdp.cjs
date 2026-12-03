/* Control mínimo de Chromium mediante el protocolo DevTools, sin dependencias.
   Solo para pruebas y capturas; nunca forma parte de la web. Node 22+ (o Node 20 con --experimental-websocket). */
const { spawn } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');

async function launch(executable = process.env.CHROMIUM_PATH || '/usr/bin/chromium') {
  const profile = fs.mkdtempSync(path.join(os.tmpdir(), 'netlinks-cdp-'));
  const proc = spawn(executable, ['--headless=new', '--remote-debugging-port=0', '--user-data-dir=' + profile, '--no-first-run', '--no-default-browser-check', '--hide-scrollbars', '--font-render-hinting=none', 'about:blank'], { stdio: ['ignore', 'ignore', 'pipe'] });
  const endpoint = await new Promise((resolve, reject) => {
    let buffer = '';
    proc.stderr.on('data', chunk => {
      buffer += chunk;
      const match = buffer.match(/DevTools listening on (ws:\/\/\S+)/);
      if (match) resolve(match[1]);
    });
    proc.on('exit', code => reject(new Error('Chromium terminó (' + code + ')')));
    setTimeout(() => reject(new Error('Chromium no respondió')), 15000);
  });
  const ws = new WebSocket(endpoint);
  await new Promise((resolve, reject) => { ws.onopen = resolve; ws.onerror = reject; });
  let id = 0;
  const pending = new Map();
  const listeners = new Set();
  ws.onmessage = event => {
    const msg = JSON.parse(event.data);
    if (msg.id && pending.has(msg.id)) {
      const { resolve, reject } = pending.get(msg.id); pending.delete(msg.id);
      msg.error ? reject(new Error(msg.error.message)) : resolve(msg.result);
    } else listeners.forEach(listener => listener(msg));
  };
  const send = (method, params = {}, sessionId) => new Promise((resolve, reject) => {
    const messageId = ++id;
    pending.set(messageId, { resolve, reject });
    ws.send(JSON.stringify({ id: messageId, method, params, ...(sessionId ? { sessionId } : {}) }));
  });

  async function newPage({ width = 1366, height = 900, reducedMotion = true } = {}) {
    // Cada página usa un contexto aislado: cookies y sesión propias.
    const { browserContextId } = await send('Target.createBrowserContext');
    const { targetId } = await send('Target.createTarget', { url: 'about:blank', browserContextId });
    const { sessionId } = await send('Target.attachToTarget', { targetId, flatten: true });
    const cmd = (method, params) => send(method, params, sessionId);
    await cmd('Page.enable'); await cmd('Network.enable'); await cmd('Runtime.enable');
    await cmd('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile: false });
    if (reducedMotion) await cmd('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] });
    let status = 0;
    listeners.add(msg => {
      if (msg.sessionId === sessionId && msg.method === 'Network.responseReceived' && msg.params.type === 'Document') status = msg.params.response.status;
    });
    const waitLoad = () => new Promise(resolve => {
      const listener = msg => { if (msg.sessionId === sessionId && msg.method === 'Page.loadEventFired') { listeners.delete(listener); setTimeout(resolve, 250); } };
      listeners.add(listener);
    });
    const evaluate = async (expression) => {
      const result = await cmd('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
      if (result.exceptionDetails) throw new Error(result.exceptionDetails.exception?.description || result.exceptionDetails.text);
      return result.result.value;
    };
    const page = {
      async goto(url) { const loaded = waitLoad(); await cmd('Page.navigate', { url }); await loaded; return { status: () => status }; },
      evaluate,
      async fill(selector, value) { await evaluate(`(() => { const el = document.querySelector(${JSON.stringify(selector)}); el.value = ${JSON.stringify(value)}; el.dispatchEvent(new Event('input', { bubbles: true })); })()`); },
      async click(selector, { navigate = true } = {}) {
        const loaded = navigate ? waitLoad() : null;
        await evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
        if (loaded) await loaded;
      },
      async text(selector) { return evaluate(`document.querySelector(${JSON.stringify(selector)})?.textContent ?? ''`); },
      async content() { return evaluate('document.documentElement.outerHTML'); },
      url() { return evaluate('location.href'); },
      async setViewport(w, h) { await cmd('Emulation.setDeviceMetricsOverride', { width: w, height: h, deviceScaleFactor: 1, mobile: w < 700 }); },
      async screenshot(file, { fullPage = false, quality = 80 } = {}) {
        const params = { format: file.endsWith('.png') ? 'png' : 'jpeg', ...(file.endsWith('.png') ? {} : { quality }) };
        if (fullPage) {
          const { cssContentSize } = await cmd('Page.getLayoutMetrics');
          params.clip = { x: 0, y: 0, width: cssContentSize.width, height: Math.min(cssContentSize.height, 6000), scale: 1 };
          params.captureBeyondViewport = true;
        }
        const { data } = await cmd('Page.captureScreenshot', params);
        fs.writeFileSync(file, Buffer.from(data, 'base64'));
      },
      async pdf(file, options = {}) {
        const { data } = await cmd('Page.printToPDF', { printBackground: true, preferCSSPageSize: true, ...options });
        fs.writeFileSync(file, Buffer.from(data, 'base64'));
      },
    };
    return page;
  }

  // Inicia sesión con el formulario real (incluye CSRF) en una página nueva.
  async function login(base, email, password, options) {
    const page = await newPage(options);
    await page.goto(base + '/index.php?page=login');
    await page.fill('[name="correo"]', email);
    await page.fill('[name="password"]', password);
    await page.click('form:has([name="correo"]) button');
    return page;
  }

  return {
    newPage, login,
    async close() { try { await send('Browser.close'); } catch { /* ya cerrado */ } ws.close(); proc.kill(); fs.rmSync(profile, { recursive: true, force: true }); },
  };
}

module.exports = { launch };
