/**
 * Read-only WordPress REST client for the Crisp WP MCP Bridge free edition.
 * Zero dependencies. Sends the bearer token only to the configured site.
 */

export class WpBridgeError extends Error {
  constructor(message, { status = 0, code = '' } = {}) {
    super(message);
    this.name = 'WpBridgeError';
    this.status = status;
    this.code = code;
  }
}

export function normalizeBaseUrl(input) {
  const raw = String(input || '').trim();
  if (!raw) {
    throw new WpBridgeError('CWMB_WP_URL is empty. Set it to your WordPress site URL, e.g. https://example.com');
  }
  let url;
  try {
    url = new URL(raw);
  } catch {
    throw new WpBridgeError(`CWMB_WP_URL is not a valid URL: "${raw}"`);
  }
  if (url.protocol !== 'https:' && url.protocol !== 'http:') {
    throw new WpBridgeError(`CWMB_WP_URL must use http or https: "${raw}"`);
  }
  if (url.protocol === 'http:' && !isLocalHost(url.hostname)) {
    throw new WpBridgeError('CWMB_WP_URL must use https for a public site (plain http is allowed only for localhost / local development hosts).');
  }
  let path = url.pathname.replace(/\/+$/, '');
  path = path.replace(/\/wp-json\/crisp-mcp\/v1$/i, '');
  path = path.replace(/\/wp-json$/i, '');
  path = path.replace(/\/+$/, '');
  return `${url.protocol}//${url.host}${path}`;
}

export function isLocalHost(hostname) {
  const host = String(hostname || '').toLowerCase();
  return host === 'localhost' || host === '127.0.0.1' || host === '::1' || host === '[::1]' || host.endsWith('.local') || host.endsWith('.test') || host.endsWith('.localhost');
}

export class WpClient {
  constructor({ baseUrl, token, fetchImpl = globalThis.fetch, timeoutMs = 20000 }) {
    if (typeof fetchImpl !== 'function') {
      throw new WpBridgeError('This Node.js version has no global fetch. Node.js 18 or newer is required.');
    }
    this.baseUrl = baseUrl;
    this.token = token;
    this.fetchImpl = fetchImpl;
    this.timeoutMs = timeoutMs;
  }

  buildUrl(path, query) {
    const url = new URL(`${this.baseUrl}/wp-json/crisp-mcp/v1${path}`);
    if (query && typeof query === 'object') {
      for (const [key, value] of Object.entries(query)) {
        if (value !== undefined && value !== null && value !== '') {
          url.searchParams.set(key, String(value));
        }
      }
    }
    return url.toString();
  }

  async request(method, path, { query } = {}) {
    const url = this.buildUrl(path, query);
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), this.timeoutMs);

    let response;
    try {
      response = await this.fetchImpl(url, {
        method,
        headers: { Authorization: `Bearer ${this.token}`, Accept: 'application/json' },
        signal: controller.signal,
        redirect: 'error',
      });
    } catch (error) {
      if (error && error.name === 'AbortError') {
        throw new WpBridgeError(`Timed out after ${Math.round(this.timeoutMs / 1000)}s waiting for ${this.baseUrl}.`);
      }
      throw new WpBridgeError(`Could not reach WordPress at ${this.baseUrl} (${error.message}). Check CWMB_WP_URL and that the site is online.`);
    } finally {
      clearTimeout(timer);
    }

    const text = await response.text();
    let data = null;
    if (text) {
      try {
        data = JSON.parse(text);
      } catch {
        data = null;
      }
    }

    if (!response.ok) {
      const code = data && typeof data.code === 'string' ? data.code : `http_${response.status}`;
      const message = data && typeof data.message === 'string' ? data.message : response.statusText;
      const hint = 401 === response.status ? ' — check CWMB_WP_TOKEN: the token may be revoked or copied incorrectly.' : '';
      throw new WpBridgeError(`HTTP ${response.status} (${code}): ${message}${hint}`, { status: response.status, code });
    }
    if (data === null) {
      throw new WpBridgeError(`WordPress returned a non-JSON response (HTTP ${response.status}). Check that CWMB_WP_URL points to the WordPress site itself.`);
    }
    return data;
  }

  listContent(query) {
    return this.request('GET', '/content', { query });
  }

  getContent(id) {
    return this.request('GET', `/content/${encodeURIComponent(id)}`);
  }
}
