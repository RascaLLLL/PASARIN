/* Laravel transport for the existing PASARIN views. Only the active-store preference lives in the browser. */
(function () {
  "use strict";
  const token = document.querySelector('meta[name="csrf-token"]');
  const preferenceKey = "pasarin.laravel.store.";
  let db;
  let mutation = 0;

  async function request(endpoint, method = "GET", data) {
    const headers = { Accept: "application/json" };
    if (method !== "GET") {
      headers["X-CSRF-TOKEN"] = token.content;
      headers["Content-Type"] = "application/json";
    }
    const response = await fetch("/pasarin/" + endpoint, {
      method,
      headers,
      credentials: "same-origin",
      body: data === undefined ? undefined : JSON.stringify(data),
    });
    const payload = await response.json().catch(() => ({}));
    if (!response.ok) {
      const validation = Object.values(payload.errors || {}).flat()[0];
      throw new Error(validation || (response.status === 419
        ? "Sesi berubah. Muat ulang halaman lalu coba kembali."
        : response.status >= 500 ? "Server belum dapat memproses permintaan." : payload.message || "Tindakan belum dapat dilakukan."));
    }
    return payload;
  }

  function apply({ state, csrf }) {
    db = state;
    token.content = csrf;
  }

  async function refresh() {
    const before = mutation;
    const payload = await request("state");
    if (before === mutation) apply(payload);
  }

  async function write(endpoint, data, method = "POST") {
    const payload = await request(endpoint, method, data);
    mutation++;
    apply(payload);
    try {
      localStorage.setItem("pasarin.laravel.change", String(Date.now()) + Math.random());
    } catch (_) {
      // Cross-tab refresh is optional when browser storage is disabled.
    }
    return payload.result;
  }

  const idPath = encodeURIComponent;
  const save = (collection, data, id) => id
    ? write(collection + "/" + idPath(id), data, "PUT")
    : write(collection, data);
  const current = () => db.users.find((user) => user.id === db.currentId) || null;
  const ownStores = () => db.stores.filter((store) => store.ownerId === db.currentId);
  const selected = new Map();

  function selectStore(id) {
    const user = current();
    if (!user || !ownStores().some((store) => store.id === id)) return;
    selected.set(user.id, id);
    try {
      localStorage.setItem(preferenceKey + user.id, id);
    } catch (_) {}
  }

  function selectedStore() {
    const stores = ownStores();
    const user = current();
    if (!user) return null;
    let id = selected.get(user.id);
    try {
      id ||= localStorage.getItem(preferenceKey + user.id);
    } catch (_) {}
    return stores.find((store) => store.id === id) || stores[0] || null;
  }

  function visibleStore(store) {
    return Boolean(store?.active && !store.moderationHidden &&
      !db.users.find((owner) => owner.id === store.ownerId)?.blocked);
  }

  function visibleProduct(product) {
    return Boolean(product?.active && !product.moderationHidden &&
      visibleStore(db.stores.find((store) => store.id === product.storeId)));
  }

  function targetStore(type, id) {
    if (type === "store") return db.stores.find((store) => store.id === id);
    if (type === "product") {
      const product = db.products.find((item) => item.id === id);
      return db.stores.find((store) => store.id === product?.storeId);
    }
    const review = db.reviews.find((item) => item.id === id);
    if (review) return targetStore(review.targetType, review.targetId);
  }

  window.Pasarin = {
    backend: true,
    demoAccounts: document.body.dataset.demoAccounts === "yes",
    init: refresh,
    refresh,
    persistent: () => true,
    snapshot: () => structuredClone(db),
    current,
    ownStores,
    selectStore,
    selectedStore,
    targetStore,
    visibleStore,
    visibleProduct,
    async login(login, password) {
      await write("login", { login, password });
      return current();
    },
    async register(values) {
      await write("register", values);
      return current();
    },
    logout: () => write("logout"),
    updateAccount: (values) => write("account", values, "PUT"),
    requestRecovery: (email) => write("recovery", { email }),
    validRecovery: () => document.body.dataset.resetValid === "yes",
    resetPassword: (token, password) => write("reset-password", {
      token, password, email: new URLSearchParams(location.search).get("email"),
    }),
    submitIdentity: (values) => write("identity", values),
    async saveStore(values, id) {
      const store = await save("stores", values, id);
      selectStore(store);
      return store;
    },
    adminSaveStore: (values, id) => save("stores", values, id),
    saveProduct: (values, id) => save("products", values, id),
    deleteProduct: (id) => write("products/" + idPath(id), undefined, "DELETE"),
    saveReview: (type, id, rating, comment) => write("reviews", { type, id, rating, comment }),
    report: (type, id, reason, description) => write("reports", { type, id, reason, description }),
    saveCategory: (name, description, id) => save("admin/categories", { name, description }, id),
    deleteCategory: (id) => write("admin/categories/" + idPath(id), undefined, "DELETE"),
    verifyOwner: (id, status, reason) => write("admin/verifications/" + idPath(id), { status, reason }, "PUT"),
    moderate: (id, decision, reason) => write("admin/reports/" + idPath(id), { decision, reason }, "PUT"),
    adminToggle: (type, id, enabled, reason) => write("admin/content/" + idPath(type) + "/" + idPath(id), { enabled, reason }, "PUT"),
    blockOwner: (id, blocked, reason) => write("admin/owners/" + idPath(id), { blocked, reason }, "PUT"),
    addChat: (thread, text) => write("chat", { thread, text }),
    chatMessages: (thread) => db.chats.filter((message) => message.thread === thread),
  };
})();
