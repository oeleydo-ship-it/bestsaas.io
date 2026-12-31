// Rebuilds the front end when a file under resources changes. Files on a Windows folder send no change events to a
// container, and the bundler's own polling did not notice them, so this compares file times.
import { readdir, stat } from 'node:fs/promises';
import { join } from 'node:path';
import { build } from 'vite';

async function snapshot() {
    const files = (await readdir('resources', { recursive: true, withFileTypes: true })).filter((f) => f.isFile());
    const rows = await Promise.all(files.map(async (f) => {
        const path = join(f.parentPath, f.name);
        return `${path} ${(await stat(path)).mtimeMs}`;
    }));
    return rows.sort().join('\n');
}

let built = null;
for (;;) {
    // A file may disappear while an editor saves it: look again next time.
    const now = await snapshot().catch(() => built);
    if (now !== built) {
        built = now;
        try {
            await build({ logLevel: 'warn' });
            console.log(`${new Date().toISOString()} rebuilt, waiting for changes`);
        } catch (e) {
            console.error(`Build failed, fix the file and save again: ${e.message}`);
        }
    }
    await new Promise((r) => setTimeout(r, 2000));
}
