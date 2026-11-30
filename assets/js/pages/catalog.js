(function () {
  "use strict";
  const { A, avatar, btn, e, empty, icon, media, productCard, publicShell, url } = UI;
  const categoryIcons = {
    "c-food": "package",
    "c-fashion": "products",
    "c-craft": "badge",
    "c-home": "store",
  };
  const sectionLinks = [
    ["produk", "Katalog"],
    ["cara-belanja", "Cara belanja"],
    ["ulasan", "Ulasan"],
    ["gabung", "Untuk UMKM"],
  ];
  let unmount;

  const categoryUrl = (id, query = "") => {
    const params = new URLSearchParams();
    if (id) params.set("category", id);
    if (query) params.set("q", query);
    if (!params.size) params.set("semua", "1");
    return url("index.html?" + params.toString());
  };

  function navigation(home) {
    return `<nav class="catalog-navigation" aria-label="Menu utama"><div class="catalog-frame">
      <a href="${url("index.html")}" ${home ? 'aria-current="page"' : ""}>Beranda</a>
      ${sectionLinks.map(([id, label]) => {
        const current = !home && id === "produk";
        const href = home ? "#" + id : current ? categoryUrl("") : url("index.html#" + id);
        return `<a href="${href}" ${current ? 'aria-current="page" data-catalog-filter' : ""}>${label}</a>`;
      }).join("")}
      <span class="catalog-navigation-line" aria-hidden="true"></span>
    </div></nav>`;
  }

  function carousel(id, label, items, count) {
    return `<div class="catalog-carousel catalog-carousel-${id}" data-carousel role="region" aria-roledescription="karusel" aria-label="${label}">
      <div class="carousel-tools">
        <span class="carousel-count" data-carousel-count>${count} ${id === "produk" ? "produk" : "ulasan"}</span>
        <div class="carousel-buttons" data-carousel-buttons hidden>
          <button class="carousel-arrow" type="button" data-carousel-prev aria-controls="karusel-${id}" aria-label="${id === "produk" ? "Produk sebelumnya" : "Ulasan sebelumnya"}" aria-disabled="true"><span aria-hidden="true">←</span></button>
          <button class="carousel-arrow" type="button" data-carousel-next aria-controls="karusel-${id}" aria-label="${id === "produk" ? "Produk berikutnya" : "Ulasan berikutnya"}"><span aria-hidden="true">→</span></button>
        </div>
      </div>
      <div class="carousel-track" id="karusel-${id}" data-carousel-track tabindex="0" role="group" aria-label="${label}">${items}</div>
    </div>`;
  }

  function reviewCards(d, products) {
    const visibleProducts = new Map(products.map((item) => [item.id, item]));
    const visibleStores = new Map(d.stores.filter(Pasarin.visibleStore).map((item) => [item.id, item]));
    const seen = new Set();
    const cards = [];
    for (const review of d.reviews) {
      const isProduct = review.targetType === "product";
      const target = (isProduct ? visibleProducts : visibleStores).get(review.targetId);
      const key = `${review.targetType}:${review.targetId}:${review.comment.trim().toLocaleLowerCase("id")}`;
      if (review.hidden || !target || seen.has(key)) continue;
      seen.add(key);
      const rating = Math.max(0, Math.min(5, Math.round(Number(review.rating) || 0)));
      const link = url(`${isProduct ? "produk" : "toko"}.html?id=${encodeURIComponent(target.id)}#ulasan`);
      cards.push(`<article class="catalog-review">
        <div class="catalog-review-person">${avatar(review.author)}<div><h3>${e(review.author)}</h3><a href="${link}">${e(target.name)}</a></div></div>
        <span class="catalog-review-stars" role="img" aria-label="${rating} dari 5 bintang">${"★".repeat(rating)}${"☆".repeat(5 - rating)}</span>
        <blockquote>${e(review.comment)}</blockquote>
      </article>`);
      if (cards.length === 9) break;
    }
    return cards;
  }

  function landing(d, products) {
    const craft = d.categories.find((item) => item.id === "c-craft");
    const reviews = reviewCards(d, products);
    const categories = d.categories.map((item) => `<a class="catalog-category" href="${categoryUrl(item.id)}">
      ${icon(categoryIcons[item.id] || "category")}<span>${e(item.name)}</span>
    </a>`).join("");
    const featureCards = products.map((item) => productCard(item, d, "catalog", { showStore: true })).join("");

    return publicShell(`
      <section class="catalog-hero" aria-labelledby="catalog-title">
        <div class="catalog-frame catalog-hero-layout">
          <div class="catalog-hero-content">
            <h1 id="catalog-title" data-hero-enter>Belanja lokal,<br><span>kenal tokonya.</span></h1>
            <p data-hero-enter>Temukan produk UMKM Indonesia dan pesan langsung ke penjual lewat WhatsApp.</p>
            <a class="btn btn-primary" href="#produk" data-hero-enter>Jelajahi katalog <span aria-hidden="true">→</span></a>
          </div>
          <figure class="hero-picture catalog-hero-media">
            <img src="${media(A("catalog_desktop", "imgKoleksiProdukLokal"))}" alt="Tas anyaman dan kain lokal di atas meja kayu" fetchpriority="high">
            ${craft ? `<figcaption><a href="${categoryUrl(craft.id)}">${e(craft.name)} <span aria-hidden="true">↗</span></a></figcaption>` : ""}
          </figure>
        </div>
      </section>

      <div class="catalog-frame catalog-category-frame">
        <nav class="catalog-categories" aria-label="Jelajahi kategori">
          <a class="catalog-category catalog-category-all" href="${categoryUrl("")}">${icon("dashboard")}<span>Semua produk</span></a>
          ${categories}
        </nav>
      </div>

      <section class="catalog-frame catalog-feature catalog-section" id="produk" aria-labelledby="pilihan-title">
        <div class="catalog-section-copy" data-catalog-reveal>
          <h2 id="pilihan-title">Pilihan dari<br class="catalog-desktop-break"> toko lokal</h2>
          <p>Temukan produk dari pelaku usaha lokal dan kenali toko di baliknya.</p>
          <a class="btn btn-outline-primary" href="${categoryUrl("")}">Lihat semua produk <span aria-hidden="true">→</span></a>
        </div>
        ${featureCards ? carousel("produk", "Pilihan produk dari toko lokal", featureCards, products.length) : empty("Produk belum tersedia", "Produk dari toko lokal akan muncul di sini.")}
      </section>

      <section class="catalog-guide" id="cara-belanja" aria-labelledby="cara-belanja-title">
        <div class="catalog-frame catalog-guide-inner">
          <h2 id="cara-belanja-title" data-catalog-reveal>Cara belanja di PASARIN</h2>
          <div class="catalog-guide-grid" data-catalog-reveal>
            <article>${icon("search")}<div><h3>Temukan produk</h3><p>Jelajahi katalog tanpa perlu masuk.</p></div></article>
            <article>${icon("store")}<div><h3>Kenali tokonya</h3><p>Lihat profil toko dan baca ulasan pembeli.</p></div></article>
            <article>${icon("chat")}<div><h3>Chat penjual</h3><p>Tanya stok dan cara pesan lewat WhatsApp.</p></div></article>
          </div>
        </div>
      </section>

      <div class="catalog-frame catalog-community catalog-section">
        <section class="catalog-join" id="gabung" aria-labelledby="gabung-title">
          <h2 id="gabung-title">Bergabung bersama kami</h2>
          <p>Buat halaman toko untuk usahamu dan tampilkan produk agar pembeli bisa menghubungimu langsung.</p>
          ${btn('Buka toko <span aria-hidden="true">→</span>', "umkm/buka-toko.html", "light")}
        </section>
        <section class="catalog-testimonials" id="ulasan" aria-labelledby="testimonials-title">
          <h2 id="testimonials-title" data-catalog-reveal>Apa kata mereka?</h2>
          ${reviews.length ? carousel("ulasan", "Ulasan pembeli PASARIN", reviews.join(""), reviews.length) : empty("Belum ada ulasan publik", "Ulasan pembeli dari produk dan toko yang tayang akan muncul di sini.")}
        </section>
      </div>`, d, "", { catalog: true, navigation: navigation(true), mainClass: "catalog-home" });
  }

  function browseResults(d, all, active, query) {
    const term = query.toLocaleLowerCase("id");
    const stores = new Map(d.stores.map((item) => [item.id, item.name]));
    const products = all.filter((item) =>
      (!active || item.categoryId === active.id) &&
      (!term || `${item.name} ${item.type} ${stores.get(item.storeId) || ""}`.toLocaleLowerCase("id").includes(term)),
    );
    const title = query ? `Hasil pencarian “${e(query)}”` : e(active?.name || "Semua produk");
    const description = query ? (active ? `Dalam kategori ${active.name}.` : "")
      : active?.description || (active ? "" : "Temukan produk dari toko lokal di berbagai kategori.");
    return `<header class="catalog-browse-heading">
      <nav class="catalog-browse-breadcrumb" aria-label="Jejak halaman">
        <a href="${url("index.html")}">Beranda</a><span aria-hidden="true">/</span>
        ${active || query ? `<a href="${categoryUrl("")}" data-catalog-filter>Katalog</a><span aria-hidden="true">/</span><span aria-current="page">${e(active?.name || "Pencarian")}</span>` : '<span aria-current="page">Katalog</span>'}
      </nav>
      <div class="catalog-browse-banner">
        <div><h1>${title}</h1>${description ? `<p>${e(description)}</p>` : ""}</div>
        ${icon(active ? (categoryIcons[active.id] || "category") : "dashboard", "catalog-browse-emblem")}
      </div>
    </header>
    <section class="catalog-browse-list" aria-label="Daftar produk">
      <div class="catalog-browse-toolbar">
        <p data-catalog-count>${products.length} produk ditemukan</p>
        ${query || active ? `<a href="${categoryUrl("")}" data-catalog-filter>${query ? "Reset pencarian &amp; filter" : "Reset filter"}</a>` : ""}
      </div>
      ${products.length ? `<div class="product-grid${products.length === 1 ? " catalog-single-product" : ""}">${products.map((item) => productCard(item, d, "catalog", { showStore: true })).join("")}</div>` : empty(
        "Produk belum ditemukan",
        "Coba kata kunci lain atau pilih kategori lain.",
        `<a class="btn btn-outline-primary" href="${categoryUrl("")}" data-catalog-filter>Lihat semua produk</a>`,
      )}
    </section>`;
  }

  function catalogSelection(d) {
    const params = new URLSearchParams(location.search);
    return {
      query: (params.get("q") || "").trim(),
      active: d.categories.find((item) => item.id === params.get("category")),
      all: d.products.filter(Pasarin.visibleProduct),
      browse: params.has("semua"),
    };
  }

  function setCurrent(link, current, type = "page") {
    if (current) link.setAttribute("aria-current", type);
    else link.removeAttribute("aria-current");
  }

  Views.catalog = (d) => {
    const { query, active, all, browse } = catalogSelection(d);
    if (!query && !active && !browse) return landing(d, all);

    const filters = [{ id: "", name: "Semua produk" }, ...d.categories].map(({ id, name }) =>
      `<a href="${categoryUrl(id, query)}" data-catalog-filter data-category-id="${e(id)}" ${id === (active?.id || "") ? 'aria-current="page"' : ""}>${icon(id ? (categoryIcons[id] || "category") : "dashboard")}<span>${e(name)}</span></a>`,
    ).join("");
    return publicShell(`<div class="catalog-frame catalog-browse-layout">
      <aside class="catalog-filter-panel" aria-labelledby="catalog-filter-title">
        <h2 id="catalog-filter-title">Kategori</h2>
        <nav class="catalog-filter-links" aria-label="Filter kategori">${filters}</nav>
      </aside>
      <div class="catalog-browse-content" id="produk">${browseResults(d, all, active, query)}</div>
      <p class="visually-hidden" data-catalog-announcement role="status"></p>
    </div>`, d, query, { catalog: true, navigation: navigation(false), mainClass: "catalog-browse-main" });
  };

  function mountNavigation(root, signal) {
    const nav = root.querySelector(".catalog-navigation");
    if (!nav) return () => {};
    const frame = nav.firstElementChild;
    const links = Array.from(frame.querySelectorAll("a"));
    const sections = links.filter((link) => link.getAttribute("href").startsWith("#"))
      .map((link) => ({ link, element: root.querySelector(link.hash) }));
    const homeLink = links[0];
    let current = nav.querySelector("[aria-current]");
    let frameId;
    let scrollTimer;
    let anchored = false;

    function updateLine() {
      frame.style.setProperty("--menu-line-left", current.offsetLeft + "px");
      frame.style.setProperty("--menu-line-width", current.offsetWidth + "px");
      nav.setAttribute("data-indicator-ready", "");
    }

    function select(link) {
      if (link === current) return;
      setCurrent(current, false);
      current = link;
      setCurrent(current, true, link === homeLink ? "page" : "location");
      updateLine();
    }

    function followScroll() {
      const atEnd = scrollY + innerHeight >= document.documentElement.scrollHeight - 3;
      const line = Math.max(nav.getBoundingClientRect().bottom + 48, atEnd ? innerHeight * 0.65 : 0);
      let closest = homeLink;
      let lastTop = -Infinity;
      for (const { link, element } of sections) {
        const top = element.getBoundingClientRect().top;
        if (top <= line && top > lastTop) {
          closest = link;
          lastTop = top;
        }
      }
      select(closest);
    }

    function selectAnchor(hash) {
      const target = sections.find(({ link }) => link.hash === hash);
      if (!target) return false;
      anchored = true;
      cancelAnimationFrame(frameId);
      clearTimeout(scrollTimer);
      scrollTimer = setTimeout(() => { anchored = false; }, 160);
      select(target.link);
      return true;
    }

    if (sections.length) {
      if (!selectAnchor(location.hash)) followScroll();
      root.addEventListener("click", (event) => {
        if (!ordinaryClick(event)) return;
        const href = event.target.closest("a")?.getAttribute("href");
        if (href?.startsWith("#")) selectAnchor(href);
      }, { signal });
      window.addEventListener("hashchange", () => {
        if (!selectAnchor(location.hash)) followScroll();
      }, { signal });
      for (const type of ["wheel", "touchstart"]) {
        window.addEventListener(type, () => { anchored = false; }, { passive: true, signal });
      }
      window.addEventListener("scroll", () => {
        if (anchored) {
          clearTimeout(scrollTimer);
          scrollTimer = setTimeout(() => { anchored = false; }, 160);
          return;
        }
        cancelAnimationFrame(frameId);
        frameId = requestAnimationFrame(followScroll);
      }, { passive: true, signal });
    }
    updateLine();
    const resize = new ResizeObserver(updateLine);
    for (const link of links) resize.observe(link);
    resize.observe(frame);
    return () => {
      clearTimeout(scrollTimer);
      cancelAnimationFrame(frameId);
      resize.disconnect();
    };
  }

  function ordinaryClick(event) {
    return !event.defaultPrevented && event.button === 0 &&
      !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey;
  }

  function mountFilters(root, signal) {
    const content = root.querySelector(".catalog-browse-content");
    if (!content) return;
    const filters = Array.from(root.querySelectorAll("[data-category-id]"));
    const search = root.querySelector("#global-search");
    const announcement = root.querySelector("[data-catalog-announcement]");

    function revealActiveFilter() {
      const filter = filters.find((link) => link.hasAttribute("aria-current"));
      if (!filter) return;
      const list = filter.parentElement;
      const bounds = list.getBoundingClientRect();
      const item = filter.getBoundingClientRect();
      if (item.left < bounds.left) list.scrollLeft += item.left - bounds.left;
      if (item.right > bounds.right) list.scrollLeft += item.right - bounds.right;
    }

    function updateResults({ focusResults = false } = {}) {
      const d = Pasarin.snapshot();
      const { query, active, all } = catalogSelection(d);
      content.innerHTML = browseResults(d, all, active, query);
      search.value = query;
      search.form.removeAttribute("data-dirty");
      filters.forEach((filter) => {
        setCurrent(filter, filter.dataset.categoryId === (active?.id || ""));
        filter.href = categoryUrl(filter.dataset.categoryId, query);
      });
      revealActiveFilter();
      announcement.textContent = content.querySelector("[data-catalog-count]").textContent;
      if (focusResults) {
        const heading = content.querySelector("h1");
        heading.tabIndex = -1;
        heading.focus({ preventScroll: true });
      }
      window.PasarinMotion?.catalogResults(content);
    }

    root.addEventListener("click", (event) => {
      const link = event.target.closest("a[data-catalog-filter]");
      if (!link || !ordinaryClick(event)) return;
      event.preventDefault();
      if (link.hasAttribute("data-category-id") && link.hasAttribute("aria-current")) return;
      if (link.href !== location.href) history.pushState(null, "", link.href);
      updateResults({ focusResults: content.contains(link) });
      const top = content.getBoundingClientRect().top;
      const navBottom = root.querySelector(".catalog-navigation").getBoundingClientRect().bottom;
      if (top < navBottom) window.scrollBy({ top: top - navBottom - 16, behavior: "instant" });
    }, { signal });
    window.addEventListener("popstate", () => updateResults(), { signal });
    revealActiveFilter();
  }

  window.PasarinCatalog = {
    mount(root) {
      unmount?.();
      const controller = new AbortController();
      const stopNavigation = mountNavigation(root, controller.signal);
      mountFilters(root, controller.signal);
      unmount = () => {
        controller.abort();
        stopNavigation();
      };
    },
  };
})();
