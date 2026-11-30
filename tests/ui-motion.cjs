const assert = require("node:assert/strict");
const fs = require("node:fs");
const path = require("node:path");
const { base: BASE, launchBrowser, outputDirectory } = require("./support/browser.cjs");
const OUT = outputDirectory("ui");
let browser, page;
const errors = [],
  checks = [],
  searchMetrics = [];
const adminRoutes = [
  "admin/index.html",
  "admin/kategori.html",
  "admin/verifikasi.html",
  "admin/verifikasi-detail.html?id=u-laras",
  "admin/laporan.html",
  "admin/laporan-detail.html?id=lap-001",
  "admin/toko.html",
  "admin/toko-detail.html?id=s-cafe",
  "admin/toko-edit.html?id=s-cafe",
  "admin/produk.html",
  "admin/produk-detail.html?id=p-001",
  "admin/produk-edit.html?id=p-001",
  "admin/pemilik.html",
];
const ownerRoutes = [
  "umkm/dashboard.html",
  "umkm/toko-saya.html",
  "umkm/profil-toko.html",
  "umkm/produk.html",
  "umkm/produk-form.html",
  "umkm/status.html",
  "umkm/buka-toko.html",
  "umkm/identitas.html",
];
async function step(name, fn) {
  console.log("CHECK " + name);
  await fn();
  checks.push(name);
}
async function ready(target = page) {
  await target.waitForFunction(
    () => window.Pasarin && !document.body.classList.contains("loading"),
  );
  await target.evaluate(() => document.fonts.ready);
  await target.waitForFunction(() => !document.activeViewTransition);
}
async function go(route = "") {
  await page.goto(BASE + route);
  await ready();
}
async function login(email) {
  await go("masuk.html");
  await page.locator('[name="login"]').fill(email);
  await page.locator('[name="password"]').fill("Demo12345");
  await Promise.all([
    page.waitForURL((url) => !url.pathname.endsWith("masuk.html")),
    page.locator('[data-form="login"] button[type="submit"]').click(),
  ]);
  await ready();
}
async function assertLayout(route, width) {
  await go(route);
  assert.equal(
    await page.evaluate(
      () => document.documentElement.scrollWidth > innerWidth + 1,
    ),
    false,
    `Overflow: ${width} ${route}`,
  );
  const buttons = await page
    .locator(".search-form > button:not(.visually-hidden)")
    .evaluateAll((elements) =>
      elements.map((button) => {
        const range = document.createRange();
        range.selectNodeContents(button);
        const rect = button.getBoundingClientRect(),
          parent = button.parentElement.getBoundingClientRect();
        return {
          label: button.textContent.trim(),
          width: rect.width,
          height: rect.height,
          lines: range.getClientRects().length,
          fits: rect.right <= parent.right && rect.bottom <= parent.bottom + 1,
        };
      }),
    );
  for (const metric of buttons) {
    assert.equal(metric.lines, 1, `Wrapped search label: ${width} ${route}`);
    assert.ok(
      metric.width >= 52 && metric.height >= 32 && metric.fits,
      `Search dimensions: ${width} ${route}`,
    );
    searchMetrics.push({ route, viewport: width, ...metric });
  }
}
async function screenshot(name) {
  await page.evaluate(() => {
    Array.from(document.images).forEach((image) => (image.loading = "eager"));
  });
  await page.waitForFunction(() =>
    Array.from(document.images).every((image) => image.complete),
  );
  await page.waitForTimeout(360);
  await page.screenshot({
    path: path.join(OUT, name + ".png"),
    fullPage: true,
  });
}
async function submitDialog(reason) {
  if (reason) await page.locator('#dialog-form [name="reason"]').fill(reason);
  await page.locator('button[form="dialog-form"]').click();
  await page.waitForFunction(
    () => !document.getElementById("app-modal").classList.contains("show"),
  );
  await page.waitForTimeout(240);
}
(async () => {
  browser = await launchBrowser();
  const context = await browser.newContext({
    viewport: { width: 1440, height: 1000 },
    reducedMotion: "no-preference",
  });
  await context.addInitScript(() => {
    window.addEventListener("pagereveal", (event) => {
      window.__nativeTransition = Boolean(event.viewTransition);
      window.__loadingAtReveal = document.body?.classList.contains("loading");
    });
  });
  page = await context.newPage();
  page.setDefaultTimeout(12000);
  page.on("pageerror", (error) => errors.push(error.message));
  await go();
  await step("Cache validation and stable static assets", async () => {
    const result = await fetch(BASE + "assets/js/core/motion.js");
    const etag = result.headers.get("etag");
    assert.ok(etag);
    const unchanged = await fetch(BASE + "assets/js/core/motion.js", {
      headers: { "If-None-Match": etag },
    });
    assert.equal(unchanged.status, 304);
    const asset = await fetch(BASE + "assets/vendor/bootstrap.min.css");
    assert.match(asset.headers.get("cache-control"), /max-age=86400/);
  });
  await screenshot("catalog-desktop");
  await page.setViewportSize({ width: 390, height: 844 });
  await assertLayout("", 390);
  await screenshot("catalog-mobile");
  await page.setViewportSize({ width: 1440, height: 1000 });
  await step("Catalog underline follows sections and category filters keep the page and history", async () => {
    await go();
    const nav = page.locator(".catalog-navigation");
    const filters = page.locator(".catalog-filter-links");
    await nav.getByRole("link", { name: "Katalog", exact: true }).click();
    await nav.locator('a[href="#produk"][aria-current="location"]').waitFor();
    await page.waitForFunction(() => {
      const current = document.querySelector(".catalog-navigation [aria-current]").getBoundingClientRect();
      const line = document.querySelector(".catalog-navigation-line").getBoundingClientRect();
      return location.hash === "#produk" && Math.abs(current.left - line.left) < 1 &&
        Math.abs(current.width - line.width) < 1;
    });
    await go("index.html#ulasan");
    await nav.locator('a[href="#ulasan"][aria-current="location"]').waitFor();
    await page.waitForTimeout(200);
    await page.locator("#produk").evaluate((section) => section.scrollIntoView({ behavior: "instant" }));
    await nav.locator('a[href="#produk"][aria-current="location"]').waitFor();
    await nav.getByRole("link", { name: "Cara belanja", exact: true }).click();
    await nav.locator('a[href="#cara-belanja"][aria-current="location"]').waitFor();

    await go("index.html?semua=1");
    await page.evaluate(() => { window.__catalogFilterDocument = document.querySelector(".catalog-filter-links"); });
    await filters.getByRole("link", { name: "Makanan & minuman" }).click();
    await page.waitForURL(/category=c-food/);
    assert.equal(await page.locator("h1").textContent(), "Makanan & minuman");
    assert.equal(await nav.locator("[aria-current]").textContent(), "Katalog");
    await screenshot("category-desktop");
    await filters.getByRole("link", { name: "Rumah & gaya hidup" }).click();
    await page.waitForURL(/category=c-home/);
    assert.equal(await page.locator("h1").textContent(), "Rumah & gaya hidup");
    assert.equal(await page.locator(".catalog-single-product .product-card").count(), 1);
    assert.equal(await page.evaluate(() => window.__catalogFilterDocument === document.querySelector(".catalog-filter-links")), true);
    await page.goBack();
    await filters.locator('[data-category-id="c-food"][aria-current="page"]').waitFor();
    assert.equal(await page.locator("h1").textContent(), "Makanan & minuman");
    await page.goForward();
    await filters.locator('[data-category-id="c-home"][aria-current="page"]').waitFor();
    await page.reload();
    await ready();
    assert.equal(await page.locator(".catalog-single-product .product-card").count(), 1);

    await page.setViewportSize({ width: 390, height: 844 });
    await assertLayout("index.html?category=c-home", 390);
    await screenshot("category-mobile");
    await page.setViewportSize({ width: 320, height: 780 });
    await assertLayout("index.html?category=c-food", 320);
    await page.setViewportSize({ width: 1440, height: 1000 });
  });
  await login("admin@pasarin.id");
  await step(
    "Search layout and admin typography at all breakpoints",
    async () => {
      for (const width of [360, 390, 768, 1024, 1440]) {
        await page.setViewportSize({ width, height: 1000 });
        for (const route of adminRoutes) await assertLayout(route, width);
        await go("admin/kategori.html");
        await screenshot("admin-categories-" + width);
        const sizes = await page.evaluate(() => ({
          heading: parseFloat(
            getComputedStyle(document.querySelector("h1")).fontSize,
          ),
          body: parseFloat(
            getComputedStyle(document.querySelector(".app-table")).fontSize,
          ),
          search: parseFloat(
            getComputedStyle(document.querySelector("#admin-search")).fontSize,
          ),
        }));
        assert.ok(sizes.heading >= 24 && sizes.heading <= 28);
        assert.equal(sizes.body, 14);
        assert.equal(sizes.search, 14);
      }
    },
  );
  await step(
    "Native cross-document transition and back navigation",
    async () => {
      await page.setViewportSize({ width: 1440, height: 1000 });
      await go("admin/index.html");
      await page
        .locator(
          '.workspace-nav a[href="kategori.html"], .workspace-nav a[href="../admin/kategori.html"]',
        )
        .click();
      await page.waitForURL(/admin\/kategori.html/);
      await ready();
      const native = await page.evaluate(() => ({
        active: window.__nativeTransition,
        skeleton: window.__loadingAtReveal,
      }));
      assert.equal(
        native.active,
        true,
        "Cross-document transition did not activate",
      );
      assert.equal(
        native.skeleton,
        false,
        "Transition captured the loading placeholder",
      );
      await page
        .locator(".workspace-nav a")
        .filter({ hasText: "Moderasi" })
        .click();
      await page.waitForURL(/admin\/laporan.html/);
      await ready();
      assert.equal(await page.evaluate(() => window.__nativeTransition), true);
      await page.goBack();
      await ready();
      assert.match(page.url(), /kategori.html/);
      assert.equal(
        await page.evaluate(() =>
          document.documentElement.classList.contains("is-navigating"),
        ),
        false,
      );
    },
  );
  await step(
    "Search navigation, modal validation and category CRUD",
    async () => {
      await go("admin/kategori.html");
      await page.locator("#admin-search").fill("Busana");
      await page.locator(".search-form > button").click();
      await page.waitForURL(/q=Busana/);
      await ready();
      assert.equal(await page.locator(".app-table tbody tr").count(), 1);
      await go("admin/kategori.html");
      await page.locator('[data-action="category-form"]').first().click();
      await page
        .locator('#dialog-form [name="name"]')
        .fill("Makanan & minuman");
      await page.locator('button[form="dialog-form"]').click();
      assert.match(
        await page.locator("#dialog-form .form-alert").innerText(),
        /sudah digunakan/,
      );
      await page
        .locator('#dialog-form [name="name"]')
        .fill("Kategori Audit Gerak");
      await submitDialog();
      const id = await page.evaluate(
        () =>
          Pasarin.snapshot().categories.find(
            (c) => c.name === "Kategori Audit Gerak",
          ).id,
      );
      await page
        .locator(`[data-action="delete-category"][data-id="${id}"]`)
        .click();
      await submitDialog();
      assert.equal(
        await page.evaluate(
          (id) => Pasarin.snapshot().categories.some((c) => c.id === id),
          id,
        ),
        false,
      );
    },
  );
  await step("Owner layouts, store switching and mobile menu", async () => {
    await login("umkm@pasarin.id");
    for (const width of [390, 768, 1440]) {
      await page.setViewportSize({ width, height: 900 });
      for (const route of ownerRoutes) await assertLayout(route, width);
    }
    await go("umkm/dashboard.html");
    await page.locator("#active-store").selectOption("s-roastery");
    await page.waitForFunction(() =>
      document
        .querySelector("main")
        .textContent.includes("Dikala Senja Roastery"),
    );
    assert.match(await page.locator("main").innerText(), /Belum ada produk/);
    await page.locator("#active-store").selectOption("s-cafe");
    await page.setViewportSize({ width: 390, height: 844 });
    await page.locator(".mobile-menu").click();
    await page.waitForSelector("#workspaceMenu.show");
    await page.locator("#workspaceMenu .btn-close").click();
    await page.waitForFunction(
      () =>
        !document.getElementById("workspaceMenu").classList.contains("show"),
    );
    await screenshot("owner-dashboard-mobile");
  });
  await step(
    "Public layouts, gallery race handling and feedback forms",
    async () => {
      for (const width of [360, 390, 768, 1440]) {
        await page.setViewportSize({ width, height: 900 });
        for (const route of [
          "",
          "produk.html?id=p-001",
          "toko.html?id=s-cafe",
          "masuk.html",
          "daftar.html",
          "bantuan.html",
        ])
          await assertLayout(route, width);
      }
      await go("produk.html?id=p-001");
      await page.locator(".gallery-thumb").nth(1).click();
      await page.locator(".gallery-thumb").nth(3).click();
      await page.waitForFunction(
        () =>
          !document.getElementById("gallery-main").hasAttribute("aria-busy"),
      );
      const gallery = await page.evaluate(() => ({
        main: document.getElementById("gallery-main").getAttribute("src"),
        selected: document.querySelectorAll(".gallery-thumb")[3].dataset.src,
      }));
      assert.equal(gallery.main, gallery.selected);
      await login("pembeli@pasarin.id");
      await go("produk.html?id=p-001");
      await page.locator('[data-action="review"]').first().click();
      await page.locator('#dialog-form [name="rating"][value="5"]').check();
      await page
        .locator('#dialog-form [name="comment"]')
        .fill(
          "Ulasan audit: interaksi tetap dapat dipakai setelah penyempurnaan animasi.",
        );
      await submitDialog();
      assert.match(
        await page.locator(".review-section").innerText(),
        /Ulasan audit/,
      );
    },
  );
  await step("Product and review carousels support mouse drag, horizontal wheel and keyboard", async () => {
    await page.setViewportSize({ width: 1440, height: 1000 });
    await go();
    const homeUrl = page.url();
    for (const id of ["karusel-produk", "karusel-ulasan"]) {
      const track = page.locator(`#${id}`);
      await track.scrollIntoViewIfNeeded();
      const link = await track.locator("a").first().boundingBox();
      const x = link.x + link.width / 2;
      const y = link.y + link.height / 2;
      await page.mouse.move(x, y);
      await page.mouse.down();
      await page.mouse.move(x - 260, y, { steps: 16 });
      assert.ok(await track.evaluate((element) => element.scrollLeft > 25), `${id} follows the mouse`);
      await page.mouse.up();
      assert.equal(page.url(), homeUrl, `${id} drag must not open a link`);

      await track.press("Home");
      await page.waitForFunction((target) => document.getElementById(target).scrollLeft < 2, id);
      const scrollBox = await track.boundingBox();
      await page.mouse.move(scrollBox.x + scrollBox.width / 2, scrollBox.y + scrollBox.height / 2);
      await page.mouse.wheel(240, 0);
      await page.waitForFunction((target) => document.getElementById(target).scrollLeft > 25, id);

      await track.press("End");
      const region = track.locator("..");
      await region.locator('[data-carousel-next][aria-disabled="true"]').waitFor();
      await region.locator("[data-carousel-prev]").click();
      await region.locator('[data-carousel-next][aria-disabled="false"]').waitFor();
      await track.press("Home");
      await region.locator('[data-carousel-prev][aria-disabled="true"]').waitFor();
      await track.press("ArrowRight");
      await region.locator('[data-carousel-prev][aria-disabled="false"]').waitFor();
    }
    await go("index.html#ulasan");
    assert.match(await page.locator("#ulasan h2").innerText(), /Apa kata mereka/);
    await page.setViewportSize({ width: 320, height: 780 });
    await assertLayout("", 320);
    for (const id of ["karusel-produk", "karusel-ulasan"]) {
      assert.equal(await page.locator(`#${id}`).evaluate((track) => track.scrollWidth > track.clientWidth), true, `${id} must remain horizontally scrollable on mobile`);
    }
  });
  await step(
    "Reduced motion disables page, card and gallery animations",
    async () => {
      const reduced = await browser.newContext({
        viewport: { width: 390, height: 844 },
        reducedMotion: "reduce",
      });
      const target = await reduced.newPage();
      target.on("pageerror", (error) => errors.push(error.message));
      await target.goto(BASE);
      await ready(target);
      assert.equal(await target.evaluate(() => PasarinMotion.reduced()), true);
      await Promise.all([
        target.waitForURL(/produk.html/),
        target.locator(".product-card a").first().click(),
      ]);
      await ready(target);
      const active = await target.evaluate(() => ({
        transition: Boolean(document.activeViewTransition),
        animations: document
          .getAnimations()
          .filter((a) => a.playState === "running").length,
      }));
      assert.equal(active.transition, false);
      assert.equal(active.animations, 0);
      await target.locator(".gallery-thumb").nth(1).click();
      await target.waitForFunction(
        () =>
          !document.getElementById("gallery-main").hasAttribute("aria-busy"),
      );
      assert.equal(
        await target.evaluate(
          () =>
            document.getAnimations().filter((a) => a.playState === "running")
              .length,
        ),
        0,
      );
      await reduced.close();
    },
  );
  assert.deepEqual(errors, []);
  fs.writeFileSync(
    path.join(OUT, "audit-results.json"),
    JSON.stringify(
      {
        status: "passed",
        checks,
        searchMetrics,
        pageErrors: errors,
        viewports: [360, 390, 768, 1024, 1440],
        date: new Date().toISOString(),
      },
      null,
      2,
    ),
  );
  console.log(
    JSON.stringify({
      status: "passed",
      checks: checks.length,
      searchChecks: searchMetrics.length,
      pageErrors: errors.length,
    }),
  );
})()
  .catch(async (error) => {
    console.error(error);
    if (page) {
      console.error("URL " + page.url());
      await page
        .screenshot({ path: path.join(OUT, "failure.png"), fullPage: true })
        .catch(() => {});
    }
    process.exitCode = 1;
  })
  .finally(async () => {
    await browser?.close();
  });
