#!/usr/bin/env node
/**
 * Builds the il / ilçe / mahalle JSON files used by the checkout address fields.
 *
 * Source data: https://github.com/melihozkara/il-ilce-mahalle-sokak-veritabani
 * (pulled from NVİ adres sorgu by Melih Özkara). Only data/iller.jsonl and
 * data/il-N/{ilceler,mahalleler}.jsonl are read; street files are not needed.
 *
 * Usage:
 *   node bin/build-address-data.mjs <path-to-source-repo> [--commit=<sha>] [--date=YYYY-MM-DD]
 *
 * Output:
 *   assets/address/tr.json            { "TR34": { "n": "İstanbul", "d": [[ilceId, "Adalar"], ...] }, ... }
 *   assets/address/mahalle/TR34/1103.json  [[mahalleId, "Burgazada Mahallesi"], ...] (one file per ilçe,
 *                                     so a shopper on a slow connection downloads a few KB, not a whole il)
 *   assets/address/manifest.json      source, commit, data date, counts
 *
 * Ids are NVİ kimlikNo values, so they stay stable across data refreshes.
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const args = process.argv.slice(2);
const src = args.find((a) => !a.startsWith('--'));
const opt = (name) => (args.find((a) => a.startsWith(`--${name}=`)) || '').split('=')[1] || '';

if (!src) {
    console.error('Usage: node bin/build-address-data.mjs <path-to-source-repo> [--commit=<sha>] [--date=YYYY-MM-DD]');
    process.exit(1);
}

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const outDir = path.join(root, 'assets', 'address');
const dataDir = path.join(path.resolve(src), 'data');

// toLocaleLowerCase('tr-TR') is required, otherwise İ/I/ı/i are mangled.
function titleTR(str) {
    return str
        .trim()
        .replace(/\s+/g, ' ')
        .toLocaleLowerCase('tr-TR')
        .replace(/(^|[\s.\/(,-])(\p{L})/gu, (_, pre, ch) => pre + ch.toLocaleUpperCase('tr-TR'));
}

function readJsonl(file) {
    return fs
        .readFileSync(file, 'utf8')
        .split('\n')
        .filter((line) => line.trim() !== '')
        .map((line) => JSON.parse(line));
}

const byName = (a, b) => a[1].localeCompare(b[1], 'tr');

function fail(message) {
    console.error(`Error: ${message}`);
    process.exit(1);
}

const iller = readJsonl(path.join(dataDir, 'iller.jsonl'));
if (iller.length !== 81) fail(`expected 81 il, got ${iller.length}`);

const tr = {};
let ilceCount = 0;
let mahalleCount = 0;
let biggest = { count: 0, where: '' };
let dropped = 0;

fs.rmSync(path.join(outDir, 'mahalle'), { recursive: true, force: true });
fs.mkdirSync(path.join(outDir, 'mahalle'), { recursive: true });

for (const il of iller) {
    // NVİ il kimlikNo equals the licence plate number (1..81), which is
    // also how WooCommerce names Turkish states (TR01..TR81).
    if (il.kimlikNo !== il.ilKayitNo || il.kimlikNo < 1 || il.kimlikNo > 81) {
        fail(`unexpected il id ${JSON.stringify(il)}`);
    }
    const code = `TR${String(il.kimlikNo).padStart(2, '0')}`;
    const ilDir = path.join(dataDir, `il-${il.kimlikNo}`);

    const ilceler = readJsonl(path.join(ilDir, 'ilceler.jsonl'))
        .map((d) => [d.kimlikNo, titleTR(d.adi)])
        .sort(byName);

    const ilceNames = new Set();
    for (const [, name] of ilceler) {
        if (ilceNames.has(name)) fail(`duplicate ilçe "${name}" in ${code}`);
        ilceNames.add(name);
    }

    const mahalleByIlce = {};
    for (const [id] of ilceler) mahalleByIlce[id] = [];

    for (const m of readJsonl(path.join(ilDir, 'mahalleler.jsonl'))) {
        if (!mahalleByIlce[m.ilce_id]) fail(`mahalle ${m.kimlikNo} points to unknown ilçe ${m.ilce_id}`);
        // bilesenAdi is the full label ("Cumhuriyet Mahallesi", "Akçapınar Köyü",
        // "Düzdağ Köyü, Nanedere Mezrası"); adi alone is often just "Merkez".
        mahalleByIlce[m.ilce_id].push([m.kimlikNo, titleTR(m.bilesenAdi)]);
    }

    for (const [ilceId, list] of Object.entries(mahalleByIlce)) {
        // NVİ has a few entries with the same label under one ilçe (separate
        // records for the same place). A customer cannot tell them apart, so
        // keep the lowest id and drop the rest.
        list.sort((a, b) => byName(a, b) || a[0] - b[0]);
        const deduped = list.filter((item, i) => i === 0 || item[1] !== list[i - 1][1]);
        dropped += list.length - deduped.length;
        list.length = 0;
        list.push(...deduped);
        if (list.length === 0) fail(`ilçe ${ilceId} in ${code} has no mahalle`);
        if (list.length > biggest.count) biggest = { count: list.length, where: `${code} ilçe ${ilceId}` };
        mahalleCount += list.length;
    }

    ilceCount += ilceler.length;
    tr[code] = { n: titleTR(il.adi), d: ilceler };
    fs.mkdirSync(path.join(outDir, 'mahalle', code));
    for (const [ilceId, list] of Object.entries(mahalleByIlce)) {
        fs.writeFileSync(path.join(outDir, 'mahalle', code, `${ilceId}.json`), JSON.stringify(list));
    }
}

fs.writeFileSync(path.join(outDir, 'tr.json'), JSON.stringify(tr));

const manifest = {
    source: 'https://github.com/melihozkara/il-ilce-mahalle-sokak-veritabani',
    origin: 'https://adres.nvi.gov.tr/VatandasIslemleri/AdresSorgu',
    commit: opt('commit'),
    data_date: opt('date'),
    il: iller.length,
    ilce: ilceCount,
    mahalle: mahalleCount,
};
fs.writeFileSync(path.join(outDir, 'manifest.json'), JSON.stringify(manifest, null, 2) + '\n');

console.log(manifest);
console.log(`Duplicate labels dropped: ${dropped}`);
console.log(`Largest ilçe: ${biggest.count} entries (${biggest.where})`);
