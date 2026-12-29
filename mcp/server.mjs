#!/usr/bin/env node
/**
 * Crisp WP MCP Bridge — free read-only edition, local stdio MCP server.
 *
 * Environment:
 *   CWMB_WP_URL    WordPress site URL (https, or http for localhost)
 *   CWMB_WP_TOKEN  Read-only token from WP Admin → Crisp MCP Bridge → Tokens
 */

import readline from 'node:readline';
import { WpClient, normalizeBaseUrl } from './src/client.mjs';
import { createBridgeServer } from './src/server.mjs';

function writeMessage(object) {
  process.stdout.write(`${JSON.stringify(object)}\n`);
}

const url = process.env.CWMB_WP_URL || '';
const token = process.env.CWMB_WP_TOKEN || '';

let client = null;
let configError = null;

if (!url || !token) {
  configError = 'Crisp WP MCP Bridge is not configured. Set CWMB_WP_URL and CWMB_WP_TOKEN in this MCP server\'s environment.';
} else {
  try {
    client = new WpClient({ baseUrl: normalizeBaseUrl(url), token });
  } catch (error) {
    configError = error && error.message ? error.message : String(error);
  }
}

const server = createBridgeServer({ client, configError });
const rl = readline.createInterface({ input: process.stdin, crlfDelay: Infinity });

rl.on('line', (line) => {
  const trimmed = line.trim();
  if (!trimmed) {
    return;
  }
  let message;
  try {
    message = JSON.parse(trimmed);
  } catch {
    writeMessage({ jsonrpc: '2.0', id: null, error: { code: -32700, message: 'Parse error' } });
    return;
  }
  server
    .handleMessage(message)
    .then((response) => {
      if (response) {
        writeMessage(response);
      }
    })
    .catch((error) => {
      process.stderr.write(`crisp-wp-mcp-bridge-free: ${error && error.message ? error.message : error}\n`);
    });
});

rl.on('close', () => {
  // Let any in-flight response finish writing before the process exits on its own.
});
