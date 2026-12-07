import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import os from 'node:os';
import path from 'node:path';
import { after, before, describe, it } from 'node:test';

import { buildApp } from '../src/app.js';
import { loadConfig } from '../src/config.js';

const API_KEY = 'test-key';

function multipartBody(fields, file) {
  const boundary = '----testboundary' + Date.now();
  const chunks = [];
  // El archivo va primero, como lo envía Laravel (attach() + post($params)).
  if (file) {
    chunks.push(
      Buffer.from(
        `--${boundary}\r\nContent-Disposition: form-data; name="file"; filename="${file.name}"\r\n` +
          `Content-Type: application/octet-stream\r\n\r\n`,
      ),
      file.content,
      Buffer.from('\r\n'),
    );
  }
  for (const [k, v] of Object.entries(fields)) {
    chunks.push(Buffer.from(`--${boundary}\r\nContent-Disposition: form-data; name="${k}"\r\n\r\n${v}\r\n`));
  }
  chunks.push(Buffer.from(`--${boundary}--\r\n`));
  return { payload: Buffer.concat(chunks), headers: { 'content-type': `multipart/form-data; boundary=${boundary}` } };
}

describe('files_olimpiadas', () => {
  let app;
  let storageDir;

  before(async () => {
    storageDir = await fs.mkdtemp(path.join(os.tmpdir(), 'files-olimpiadas-'));
    const config = loadConfig({ FILES_API_KEY: API_KEY, STORAGE_DIR: storageDir, MAX_FILE_SIZE_MB: '1', PUBLIC_URL: 'http://files.test' });
    app = await buildApp(config, { logger: false });
  });

  after(async () => {
    await app.close();
    await fs.rm(storageDir, { recursive: true, force: true });
  });

  it('responde /health', async () => {
    const res = await app.inject({ method: 'GET', url: '/health' });
    assert.equal(res.statusCode, 200);
    assert.equal(res.json().status, 'ok');
  });

  it('rechaza subidas sin API key', async () => {
    const { payload, headers } = multipartBody({ folder: 'persons' }, { name: 'a.webp', content: Buffer.from('x') });
    const res = await app.inject({ method: 'POST', url: '/api/upload', payload, headers });
    assert.equal(res.statusCode, 401);
  });

  it('sube, sirve, reemplaza y elimina un archivo', async () => {
    let body = multipartBody({ folder: 'persons', filename: 'photo_12345678.webp' }, { name: 'tmp.webp', content: Buffer.from('v1') });
    let res = await app.inject({ method: 'POST', url: '/api/upload', ...body, headers: { ...body.headers, 'x-api-key': API_KEY } });
    assert.equal(res.statusCode, 201, res.body);
    assert.equal(res.json().path, 'persons/photo_12345678.webp');
    assert.equal(res.json().url, 'http://files.test/storage/persons/photo_12345678.webp');

    res = await app.inject({ method: 'GET', url: '/storage/persons/photo_12345678.webp' });
    assert.equal(res.statusCode, 200);
    assert.equal(res.body, 'v1');

    // Mismo nombre → reemplaza (carnés regenerados)
    body = multipartBody({ folder: 'persons', filename: 'photo_12345678.webp' }, { name: 'tmp.webp', content: Buffer.from('v2') });
    res = await app.inject({ method: 'POST', url: '/api/upload', ...body, headers: { ...body.headers, 'x-api-key': API_KEY } });
    assert.equal(res.statusCode, 201);
    res = await app.inject({ method: 'GET', url: '/storage/persons/photo_12345678.webp' });
    assert.equal(res.body, 'v2');

    res = await app.inject({ method: 'GET', url: '/api/files?folder=persons', headers: { 'x-api-key': API_KEY } });
    assert.equal(res.json().files.length, 1);

    res = await app.inject({ method: 'POST', url: '/api/delete', payload: { path: 'persons/photo_12345678.webp' }, headers: { 'x-api-key': API_KEY } });
    assert.equal(res.statusCode, 200);
    assert.equal(res.json().deleted, true);

    res = await app.inject({ method: 'GET', url: '/storage/persons/photo_12345678.webp' });
    assert.equal(res.statusCode, 404);
  });

  it('bloquea path traversal y carpetas inválidas', async () => {
    let res = await app.inject({ method: 'POST', url: '/api/delete', payload: { path: '../../etc/passwd' }, headers: { 'x-api-key': API_KEY } });
    assert.equal(res.statusCode, 403);

    const body = multipartBody({ folder: '../hack' }, { name: 'a.webp', content: Buffer.from('x') });
    res = await app.inject({ method: 'POST', url: '/api/upload', ...body, headers: { ...body.headers, 'x-api-key': API_KEY } });
    assert.equal(res.statusCode, 400);

    // Archivos temporales no se exponen
    res = await app.inject({ method: 'GET', url: '/storage/.tmp/x.part' });
    assert.notEqual(res.statusCode, 200);
  });

  it('rechaza extensiones no permitidas y archivos grandes', async () => {
    let body = multipartBody({ folder: 'persons' }, { name: 'virus.exe', content: Buffer.from('MZ') });
    let res = await app.inject({ method: 'POST', url: '/api/upload', ...body, headers: { ...body.headers, 'x-api-key': API_KEY } });
    assert.equal(res.statusCode, 415);

    body = multipartBody({ folder: 'persons' }, { name: 'big.pdf', content: Buffer.alloc(2 * 1024 * 1024) });
    res = await app.inject({ method: 'POST', url: '/api/upload', ...body, headers: { ...body.headers, 'x-api-key': API_KEY } });
    assert.equal(res.statusCode, 413);

    const leftovers = await fs.readdir(path.join(storageDir, '.tmp'));
    assert.deepEqual(leftovers, []);
  });
});
