import fs from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";

const rootDir = path.resolve(path.dirname(fileURLToPath(import.meta.url)), "..");
const pairs = [
  ["resources/css", "public/css"],
  ["resources/js", "public/js"],
];

function copyRecursive(src, dest) {
  if (!fs.existsSync(src)) return;
  fs.mkdirSync(dest, { recursive: true });
  for (const entry of fs.readdirSync(src, { withFileTypes: true })) {
    const srcPath = path.join(src, entry.name);
    const destPath = path.join(dest, entry.name);
    if (entry.isDirectory()) {
      copyRecursive(srcPath, destPath);
    } else {
      fs.copyFileSync(srcPath, destPath);
    }
  }
}

for (const [fromRel, toRel] of pairs) {
  const fromAbs = path.join(rootDir, fromRel);
  const toAbs = path.join(rootDir, toRel);
  fs.rmSync(toAbs, { recursive: true, force: true });
  copyRecursive(fromAbs, toAbs);
}

console.warn("Synced vanilla CSS & ES module assets to public/css and public/js.");
