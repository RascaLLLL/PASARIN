const path = require("node:path");
const { spawn } = require("node:child_process");

const root = path.resolve(__dirname, "..");
const suites = { functional: "functional-qa.cjs", ui: "ui-motion.cjs" };
const [suite, ...options] = process.argv.slice(2);

async function main() {
  if (suite && !Object.hasOwn(suites, suite)) throw new Error(`Suite QA tidak dikenal: ${suite}`);
  const selected = suite ? [suites[suite]] : Object.values(suites);
  const env = { ...process.env };
  let server;
  try {
    if (!env.PASARIN_TEST_URL) {
      server = spawn(process.execPath, [path.join(__dirname, "serve.mjs")], {
        cwd: root,
        env: { ...env, PORT: "0" },
        stdio: ["ignore", "pipe", "inherit"],
        windowsHide: true,
      });
      env.PASARIN_TEST_URL = await new Promise((resolve, reject) => {
        let output = "";
        const timeout = setTimeout(() => reject(new Error("Server QA belum siap dalam 15 detik.")), 15000);
        server.stdout.setEncoding("utf8");
        server.stdout.on("data", (chunk) => {
          output += chunk;
          const address = output.match(/http:\/\/127\.0\.0\.1:\d+/);
          if (address) {
            clearTimeout(timeout);
            resolve(address[0] + "/");
          }
        });
        server.once("error", (error) => { clearTimeout(timeout); reject(error); });
        server.once("exit", (code) => { clearTimeout(timeout); reject(new Error(`Server QA berhenti (${code}).`)); });
      });
    }

    for (const name of selected) {
      await new Promise((resolve, reject) => {
        const test = spawn(process.execPath, [path.join(root, "tests", name), ...options], {
          cwd: root,
          stdio: "inherit",
          env,
          windowsHide: true,
        });
        test.once("error", reject);
        test.once("exit", (code) => {
          if (code === 0) resolve();
          else reject(new Error(`${name} gagal (${code}).`));
        });
      });
    }
  } finally {
    server?.kill();
  }
}

main().catch((error) => {
  console.error(error.message);
  process.exitCode = 1;
});
