/**
 * JSON-RPC 2.0 / MCP message handler — free read-only edition.
 */

import { getToolDefinitions, executeTool, ToolInputError } from './tools.mjs';
import { WpBridgeError } from './client.mjs';
import { SERVER_NAME, VERSION } from './version.mjs';

export const SUPPORTED_PROTOCOL_VERSIONS = ['2025-06-18', '2025-03-26', '2024-11-05'];
export const DEFAULT_PROTOCOL_VERSION = '2025-06-18';

const INSTRUCTIONS =
  'Crisp WP MCP Bridge (free read-only edition) connects you to a WordPress site for inspection only. Tools: wp_list_content and wp_get_content. Nothing can be changed through this edition.';

function okResponse(id, result) {
  return { jsonrpc: '2.0', id, result };
}

function errorResponse(id, code, message) {
  return { jsonrpc: '2.0', id: id === undefined ? null : id, error: { code, message } };
}

function describeError(error) {
  if (error instanceof ToolInputError) {
    return `Invalid arguments: ${error.message}`;
  }
  if (error instanceof WpBridgeError) {
    return error.message;
  }
  return error && error.message ? error.message : String(error);
}

export function createBridgeServer({ client = null, configError = null } = {}) {
  return {
    async handleMessage(message) {
      if (message === null || typeof message !== 'object' || Array.isArray(message)) {
        return errorResponse(null, -32600, 'Invalid Request');
      }
      const { id, method, params } = message;
      const isNotification = id === undefined;

      if (typeof method !== 'string' || message.jsonrpc !== '2.0') {
        return isNotification ? null : errorResponse(id ?? null, -32600, 'Invalid Request');
      }

      try {
        switch (method) {
          case 'initialize': {
            const requested = params && typeof params.protocolVersion === 'string' ? params.protocolVersion : '';
            const protocolVersion = SUPPORTED_PROTOCOL_VERSIONS.includes(requested) ? requested : DEFAULT_PROTOCOL_VERSION;
            return okResponse(id, {
              protocolVersion,
              capabilities: { tools: { listChanged: false } },
              serverInfo: { name: SERVER_NAME, version: VERSION },
              instructions: INSTRUCTIONS,
            });
          }
          case 'notifications/initialized':
          case 'notifications/cancelled':
            return null;
          case 'ping':
            return okResponse(id, {});
          case 'tools/list':
            return okResponse(id, { tools: getToolDefinitions() });
          case 'tools/call': {
            if (isNotification) {
              return null;
            }
            const name = params && typeof params.name === 'string' ? params.name : '';
            if (!name) {
              return errorResponse(id, -32602, 'Invalid params: "name" is required.');
            }
            if (!getToolDefinitions().some((tool) => tool.name === name)) {
              return errorResponse(id, -32602, `Unknown tool: ${name}`);
            }
            if (configError || !client) {
              return okResponse(id, { isError: true, content: [{ type: 'text', text: configError || 'Not configured. Set CWMB_WP_URL and CWMB_WP_TOKEN.' }] });
            }
            try {
              return okResponse(id, await executeTool(name, params.arguments, { client }));
            } catch (error) {
              return okResponse(id, { isError: true, content: [{ type: 'text', text: describeError(error) }] });
            }
          }
          default:
            return isNotification ? null : errorResponse(id, -32601, `Method not found: ${method}`);
        }
      } catch (error) {
        return isNotification ? null : errorResponse(id, -32603, `Internal error: ${error && error.message ? error.message : String(error)}`);
      }
    },
  };
}
