/**
 * Tool definitions for the free (read-only) edition of Crisp WP MCP Bridge.
 */

export class ToolInputError extends Error {
  constructor(message) {
    super(message);
    this.name = 'ToolInputError';
  }
}

export function getToolDefinitions() {
  return [
    {
      name: 'wp_list_content',
      title: 'List WordPress content',
      description:
        'List posts or pages on the connected WordPress site (read-only). Returns id, type, status, title, slug, url, modified date and a short excerpt, newest-modified first. Use wp_get_content with an id to read the full body.',
      inputSchema: {
        type: 'object',
        properties: {
          type: { type: 'string', description: 'Post type slug such as "post" or "page", or "any" for all enabled types.', default: 'post' },
          status: { type: 'string', enum: ['publish', 'draft', 'pending', 'private', 'future', 'any'], description: 'Status filter. Default "publish".', default: 'publish' },
          search: { type: 'string', description: 'Optional search phrase matched against title and content.' },
          per_page: { type: 'integer', minimum: 1, maximum: 50, default: 20 },
          page: { type: 'integer', minimum: 1, default: 1 },
        },
        additionalProperties: false,
      },
      annotations: { readOnlyHint: true, destructiveHint: false, openWorldHint: true },
    },
    {
      name: 'wp_get_content',
      title: 'Read one WordPress post or page',
      description: 'Read one post or page in full (read-only): title, content HTML, excerpt, slug and url. This edition cannot modify anything.',
      inputSchema: {
        type: 'object',
        properties: {
          id: { type: 'integer', minimum: 1, description: 'Post or page ID (from wp_list_content).' },
        },
        required: ['id'],
        additionalProperties: false,
      },
      annotations: { readOnlyHint: true, destructiveHint: false, openWorldHint: true },
    },
  ];
}

function asObject(args) {
  if (args === undefined || args === null) {
    return {};
  }
  if (typeof args !== 'object' || Array.isArray(args)) {
    throw new ToolInputError('arguments must be an object.');
  }
  return args;
}

function rejectUnknown(args, allowed) {
  const unknown = Object.keys(args).filter((key) => !allowed.includes(key));
  if (unknown.length) {
    throw new ToolInputError(`Unknown argument(s): ${unknown.join(', ')}. Allowed: ${allowed.join(', ')}.`);
  }
}

function optionalInt(value, name, { min, max, fallback }) {
  if (value === undefined || value === null) {
    return fallback;
  }
  if (!Number.isInteger(value) || value < min || value > max) {
    throw new ToolInputError(`${name} must be an integer between ${min} and ${max}.`);
  }
  return value;
}

function optionalString(value, name, { maxLength, enumValues } = {}) {
  if (value === undefined || value === null) {
    return undefined;
  }
  if (typeof value !== 'string') {
    throw new ToolInputError(`${name} must be a string.`);
  }
  if (enumValues && !enumValues.includes(value)) {
    throw new ToolInputError(`${name} must be one of: ${enumValues.join(', ')}.`);
  }
  if (maxLength && value.length > maxLength) {
    throw new ToolInputError(`${name} must be ${maxLength} characters or fewer.`);
  }
  return value;
}

export async function executeTool(name, rawArgs, { client }) {
  const args = asObject(rawArgs);

  if (name === 'wp_list_content') {
    rejectUnknown(args, ['type', 'status', 'search', 'per_page', 'page']);
    const data = await client.listContent({
      type: optionalString(args.type, 'type', { maxLength: 40 }) || 'post',
      status: optionalString(args.status, 'status', { enumValues: ['publish', 'draft', 'pending', 'private', 'future', 'any'] }) || 'publish',
      search: optionalString(args.search, 'search', { maxLength: 200 }) || '',
      per_page: optionalInt(args.per_page, 'per_page', { min: 1, max: 50, fallback: 20 }),
      page: optionalInt(args.page, 'page', { min: 1, max: 10000, fallback: 1 }),
    });
    return { content: [{ type: 'text', text: JSON.stringify(data, null, 2) }] };
  }

  if (name === 'wp_get_content') {
    rejectUnknown(args, ['id']);
    if (args.id === undefined) {
      throw new ToolInputError('id is required.');
    }
    if (!Number.isInteger(args.id) || args.id < 1) {
      throw new ToolInputError('id must be a positive integer.');
    }
    const data = await client.getContent(args.id);
    return { content: [{ type: 'text', text: JSON.stringify(data, null, 2) }] };
  }

  throw new ToolInputError(`Unknown tool: ${name}. This is the free read-only edition; available tools: wp_list_content, wp_get_content.`);
}
