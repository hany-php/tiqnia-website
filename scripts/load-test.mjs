#!/usr/bin/env node
/**
 * Lightweight zero-dependency local load test for Tiqnia Website.
 * Target strictly local/staging environments — NEVER run against production.
 *
 * Usage:
 *   node scripts/load-test.mjs [--base=http://127.0.0.1:8080] [--requests=60] [--concurrency=10]
 */

import { performance } from 'node:perf_hooks';

const args = Object.fromEntries(
  process.argv.slice(2)
    .filter((a) => a.startsWith('--'))
    .map((a) => {
      const [k, v = 'true'] = a.slice(2).split('=');
      return [k, v];
    }),
);

const baseUrl = (args.base || 'http://127.0.0.1:8080').replace(/\/$/, '');
const totalRequests = Math.max(1, Number.parseInt(args.requests || '60', 10));
const concurrency = Math.max(1, Number.parseInt(args.concurrency || '10', 10));

const parsed = new URL(baseUrl);
if (!['127.0.0.1', 'localhost', '::1'].includes(parsed.hostname) && args['allow-remote'] !== 'true') {
  console.error(`Refusing to load-test non-local host (${parsed.hostname}). Pass --allow-remote=true for staging only.`);
  process.exit(1);
}

const targets = [
  { name: 'GET /shop', path: '/shop' },
  { name: 'GET /bundles', path: '/bundles' },
  { name: 'GET /compare', path: '/compare' },
  { name: 'GET /warranty', path: '/warranty' },
];

function percentile(sorted, p) {
  if (sorted.length === 0) return 0;
  const idx = Math.min(sorted.length - 1, Math.ceil((p / 100) * sorted.length) - 1);
  return sorted[Math.max(0, idx)];
}

async function runTarget(target) {
  const latencies = [];
  let ok = 0;
  let errors = 0;
  let nextIdx = 0;

  const startedAt = performance.now();

  async function worker() {
    while (true) {
      const idx = nextIdx++;
      if (idx >= totalRequests) break;

      const t0 = performance.now();
      try {
        const res = await fetch(`${baseUrl}${target.path}`, {
          headers: { Accept: 'text/html' },
        });
        await res.text();
        const elapsed = performance.now() - t0;
        latencies.push(elapsed);
        if (res.status >= 200 && res.status < 400) {
          ok += 1;
        } else {
          errors += 1;
        }
      } catch {
        latencies.push(performance.now() - t0);
        errors += 1;
      }
    }
  }

  await Promise.all(Array.from({ length: Math.min(concurrency, totalRequests) }, () => worker()));
  const wallMs = performance.now() - startedAt;
  latencies.sort((a, b) => a - b);

  const p50 = percentile(latencies, 50);
  const p95 = percentile(latencies, 95);
  const rps = totalRequests / (wallMs / 1000);

  return {
    name: target.name,
    requests: totalRequests,
    ok,
    errors,
    p50Ms: Number(p50.toFixed(1)),
    p95Ms: Number(p95.toFixed(1)),
    maxMs: Number((latencies.at(-1) || 0).toFixed(1)),
    rps: Number(rps.toFixed(1)),
  };
}

const results = [];
for (const target of targets) {
  results.push(await runTarget(target));
}

console.log(`Load test against ${baseUrl} (${totalRequests} reqs/route, concurrency=${concurrency})`);
console.table(results);

const totalErrors = results.reduce((sum, r) => sum + r.errors, 0);
if (totalErrors > 0) {
  console.error(`Load test detected ${totalErrors} error response(s).`);
  process.exit(1);
}
