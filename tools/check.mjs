import fs from "node:fs";
import path from "node:path";
import vm from "node:vm";
import { spawnSync } from "node:child_process";
import { fileURLToPath } from "node:url";

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), "..");

function filesIn(directory, extension, recursive = false) {
  return fs.readdirSync(directory, { withFileTypes: true }).flatMap((entry) => {
    const file = path.join(directory, entry.name);
    if (entry.isDirectory() && recursive) return filesIn(file, extension, true);
    return entry.isFile() && entry.name.endsWith(extension) ? [file] : [];
  });
}

function assertDependency(from, reference) {
  if (/^(?:https?:|data:|#)/.test(reference)) return;
  const resource = path.resolve(path.dirname(from), reference.split(/[?#]/)[0]);
  if (!fs.existsSync(resource)) throw new Error(`Missing dependency of ${path.relative(root, from)}: ${reference}`);
}

const js = filesIn(path.join(root, "assets/js"), ".js", true);
for (const file of js) {
  const result = spawnSync(process.execPath, ["--check", file], { encoding: "utf8" });
  if (result.status !== 0) throw new Error(result.error?.message || result.stderr);
  if (fs.readFileSync(file, "utf8").includes("figma.com/api/mcp/asset")) throw new Error(`Temporary Figma URL in ${file}`);
}

const sandbox = { window: {} };
vm.runInNewContext(fs.readFileSync(path.join(root, "assets/js/data/figma-assets.js"), "utf8"), sandbox);
const assets = [...new Set(Object.values(sandbox.window.PASARIN_ASSETS).flatMap(Object.values))];
for (const asset of assets) {
  if (/^https?:/.test(asset)) throw new Error(`Remote runtime asset: ${asset}`);
  if (!fs.statSync(path.join(root, asset)).size) throw new Error(`Empty asset: ${asset}`);
}

const pages = ["", "umkm", "admin"].flatMap((directory) => filesIn(path.join(root, directory), ".html"));
for (const file of pages) {
  for (const [, reference] of fs.readFileSync(file, "utf8").matchAll(/(?:src|href)="([^\"]+)"/g)) {
    assertDependency(file, reference);
  }
}
for (const file of filesIn(path.join(root, "assets/css"), ".css", true)) {
  for (const [, reference] of fs.readFileSync(file, "utf8").matchAll(/url\(\s*["']?([^"'\s)]+)["']?\s*\)/g)) {
    assertDependency(file, reference);
  }
}

console.log(JSON.stringify({ htmlPages: pages.length, javascriptFiles: js.length, localFigmaAssets: assets.length, syntax: "passed", dependencies: "passed" }));
