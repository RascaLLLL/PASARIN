<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="theme-color" content="#006ffd" />
    <meta
      name="description"
      content="PASARIN, platform katalog dan promosi UMKM lokal. Temukan produk pilihan dan hubungi toko secara langsung."
    />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | PASARIN</title>
    <link rel="stylesheet" href="/assets/vendor/bootstrap.min.css" />
    <link rel="stylesheet" href="/assets/css/fonts.css" />
    <link rel="stylesheet" href="/assets/css/app.css" />
    <link rel="stylesheet" href="/assets/css/figma-crops.css" />
    <link rel="stylesheet" href="/assets/css/motion.css" />
    @if ($page === 'catalog')
      <link rel="stylesheet" href="/assets/css/pages/catalog.css" />
    @endif
    <script src="/assets/js/core/motion.js"></script>
    <script src="/assets/vendor/bootstrap.bundle.min.js" defer></script>
    <script src="/assets/js/data/figma-assets.js" defer></script>
    <script src="/assets/js/data/client.js" defer></script>
    <script src="/assets/js/core/ui.js" defer></script>
    <script src="/assets/js/pages/public.js" defer></script>
    <script src="/assets/js/pages/owner.js" defer></script>
    <script src="/assets/js/pages/admin.js" defer></script>
    @if ($page === 'catalog')
      <script src="/assets/js/pages/catalog.js" defer></script>
    @endif
    @if ($page === 'catalog')
      <script src="/assets/js/components/carousel.js" defer></script>
    @endif
    <script src="/assets/js/core/app.js" defer blocking="render"></script>
  </head>
  <body data-page="{{ $page }}" data-base="/" data-reset-valid="{{ $resetValid ? 'yes' : 'no' }}" data-demo-accounts="{{ app()->environment('local') && config('pasarin.demo_accounts') ? 'yes' : 'no' }}" class="loading">
    <a class="skip-link" href="#main-content">Lewati ke konten</a>
    <div id="app">
      <main id="main-content" class="page-loader">
        <div class="page-loader__card" role="status">
          <img class="page-loader__logo" src="/assets/images/pasarin-loading-logo.webp" width="154" height="38" alt="PASARIN">
          <p>Memuat halaman…</p>
          <div class="page-loader__track" aria-hidden="true"></div>
        </div>
      </main>
    </div>
    <noscript
      ><p class="alert alert-warning m-4">
        Aktifkan JavaScript untuk mencoba katalog dan fitur interaktif PASARIN.
      </p></noscript
    >
    <div
      class="modal fade"
      id="app-modal"
      tabindex="-1"
      aria-labelledby="app-modal-title"
      aria-hidden="true"
    >
      <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title" id="app-modal-title"></h2>
            <button
              type="button"
              class="btn-close"
              data-bs-dismiss="modal"
              aria-label="Tutup"
            ></button>
          </div>
          <div class="modal-body" id="app-modal-body"></div>
          <div class="modal-footer" id="app-modal-footer"></div>
        </div>
      </div>
    </div>
    <div
      id="toast-region"
      class="toast-container position-fixed bottom-0 end-0 p-3"
      aria-live="polite"
      aria-atomic="true"
    ></div>
  </body>
</html>
