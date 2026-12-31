import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { lstat, mkdir, readFile, readdir, writeFile } from 'node:fs/promises';
import { deterministicZip } from './lib/deterministic-zip.mjs';

const hash = (bytes) => createHash('sha256').update(bytes).digest('hex');
const git = (...args) => execFileSync('git', args, { encoding: 'utf8', windowsHide: true });
const sourceCommit = git('rev-parse', 'HEAD').trim();
if (git('status', '--porcelain', '--', 'upms.php', 'upms.client', 'scripts/package-uat6-production.mjs').trim()) {
  throw new Error('Production package requires committed application source.');
}

const files = new Map();
for (const path of git('ls-tree', '-r', '--name-only', 'HEAD', 'upms.php').trim().split('\n')) {
  const relative = path.slice('upms.php/'.length);
  if (!/^(?:(?:app|bootstrap|config|operations|public|resources|routes)\/|composer\.(?:json|lock)$)/.test(relative)) continue;
  if (relative.endsWith('.gitignore')) continue;
  if (!(await lstat(path)).isFile()) throw new Error(`Invalid package file ${path}`);
  files.set(`private/backend/${relative}`, await readFile(path));
}

async function includeManagement(directory, target) {
  for (const name of await readdir(directory)) {
    const path = `${directory}/${name}`;
    const stat = await lstat(path);
    if (stat.isDirectory()) await includeManagement(path, `${target}/${name}`);
    else if (stat.isFile() && /\.(?:html|css|js|svg)$/.test(name)) {
      files.set(`${target}/${name}`, await readFile(path));
    } else throw new Error(`Unexpected management asset ${path}`);
  }
}

await includeManagement('upms.client/dist/management', 'management');
const index = files.get('management/index.html');
if (!index || /uat6-staging|CLIENT TESTING ENVIRONMENT/.test(index.toString())) {
  throw new Error('Expected a clean production management entry point.');
}

const planHash = execFileSync('php', ['-r',
  'require "upms.php/vendor/autoload.php"; echo App\\Upms\\Uat6Schema::hash();'],
{ encoding: 'utf8', windowsHide: true }).trim();
if (!/^[a-f0-9]{64}$/.test(planHash)) throw new Error('Invalid UAT-6 schema digest.');

const manifest = {
  format: 'UPMS_UAT6_PRODUCTION_RELEASE_V1',
  schema: 'upms_v3',
  origin: 'https://app.unique-plastic.com',
  sourceCommit,
  planHash,
  files: Object.fromEntries([...files].map(([path, bytes]) => [path, hash(bytes)])),
};
const manifestBytes = Buffer.from(`${JSON.stringify(manifest, null, 2)}\n`);
files.set('RELEASE.json', manifestBytes);
const archive = deterministicZip(files);
const output = 'tmp/uat6/production-package';
await mkdir(output, { recursive: true });
await writeFile(`${output}/release.zip`, archive);
const receipt = { sourceCommit, sha256: hash(archive), manifestSha256: hash(manifestBytes), files: files.size };
await writeFile(`${output}/receipt.json`, `${JSON.stringify(receipt, null, 2)}\n`);
console.log(JSON.stringify(receipt));
