const fs = require("node:fs");
const path = require("node:path");
const { chromium } = require("playwright");

const base = (process.env.PASARIN_TEST_URL || "http://127.0.0.1:4173").replace(/\/+$/, "") + "/";

function launchBrowser() {
  const installedChrome = process.env.ProgramFiles && path.join(process.env.ProgramFiles, "Google", "Chrome", "Application", "chrome.exe");
  const executablePath = process.env.PASARIN_BROWSER || (installedChrome && fs.existsSync(installedChrome) ? installedChrome : undefined);
  return chromium.launch({ headless: true, executablePath });
}

function outputDirectory(suite) {
  const output = path.resolve(process.env.PASARIN_QA_DIR || path.join(__dirname, "../../output/qa-current"), suite);
  fs.mkdirSync(output, { recursive: true });
  return output;
}

module.exports = { base, launchBrowser, outputDirectory };
