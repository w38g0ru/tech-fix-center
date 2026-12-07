<?php
$config = config('App');
$pageTitle = $title ?? 'Dashboard';
$menu = include APPPATH . 'Config/MenuConfig.php';
$userRole = session('access_level') ?? session('role') ?? 'guest';
$currentUri = trim(uri_string(), '/');
$displayName = session('name') ?: session('user_name') ?: 'Account';
$dashboardStylesheetUrl = base_url('css/dashboard.css');
$dashboardStylesheetPath = FCPATH . 'css/dashboard.css';
if (is_file($dashboardStylesheetPath)) {
    $dashboardStylesheetUrl .= '?v=' . filemtime($dashboardStylesheetPath);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#ffffff">
  <title><?= esc($pageTitle) ?> - <?= esc($config->appShortName) ?></title>
  <link rel="icon" href="<?= base_url('images/favicon.ico') ?>">
  <link rel="stylesheet" href="<?= esc($dashboardStylesheetUrl, 'attr') ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="dashboard-shell">
  <div id="dashboardOverlay" class="dashboard-overlay" aria-hidden="true"></div>

  <aside id="dashboardSidebar" class="dashboard-sidebar" aria-label="Main navigation">
    <div class="dashboard-brand flex items-center gap-3 border-b border-slate-200 px-5">
      <img src="<?= base_url('images/infotech.jpg') ?>" alt="" width="36" height="36" class="h-9 w-9 rounded-lg object-cover">
      <div class="min-w-0 flex-1">
        <div class="truncate text-sm font-bold text-slate-900"><?= esc($config->appShortName) ?></div>
        <div class="truncate text-xs text-slate-500">Admin dashboard</div>
      </div>
      <button type="button" id="sidebarClose" class="rounded-md p-2 text-slate-500 hover:bg-slate-100 lg:hidden" aria-label="Close navigation">
        <i class="fas fa-times" aria-hidden="true"></i>
      </button>
    </div>

    <nav>
      <p class="px-3 pb-2 pt-2 text-xs font-semibold uppercase tracking-wider text-slate-400">Workspace</p>
      <?php foreach ($menu as $item): ?>
        <?php if (in_array($userRole, $item['roles'], true)): ?>
          <?php
          $path = trim($item['url'], '/');
          $active = $currentUri === $path || ($path !== 'dashboard' && str_starts_with($currentUri, $path . '/'));
          ?>
          <a href="<?= base_url($item['url']) ?>" class="nav-link" <?= $active ? 'aria-current="page"' : '' ?>>
            <i class="<?= esc($item['icon']) ?>" aria-hidden="true"></i>
            <span><?= esc($item['label']) ?></span>
          </a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <div class="border-t border-slate-200 px-5 py-4 text-xs text-slate-400"><?= esc($config->companyName) ?></div>
  </aside>

  <div class="dashboard-main">
    <header class="dashboard-topbar">
      <div class="flex min-w-0 items-center gap-3">
        <button type="button" id="sidebarOpen" class="rounded-md p-2 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Open navigation" aria-controls="dashboardSidebar" aria-expanded="false">
          <i class="fas fa-bars" aria-hidden="true"></i>
        </button>
        <div class="min-w-0">
          <h1 class="truncate text-base font-semibold text-slate-900 sm:text-lg"><?= esc($pageTitle) ?></h1>
        </div>
      </div>

      <details class="dashboard-menu">
        <summary class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-2 py-1.5 hover:bg-slate-50 sm:px-3" aria-label="Account menu">
          <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-50 text-sm font-semibold text-blue-700"><?= esc(strtoupper(substr($displayName, 0, 1))) ?></span>
          <span class="hidden max-w-32 truncate text-sm font-medium text-slate-700 sm:block"><?= esc($displayName) ?></span>
          <i class="fas fa-chevron-down text-xs text-slate-400" aria-hidden="true"></i>
        </summary>
        <div class="dashboard-menu-panel">
          <a href="<?= base_url('dashboard/profile') ?>"><i class="fas fa-user w-4" aria-hidden="true"></i>Profile</a>
          <form action="<?= base_url('auth/logout') ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="sign-out"><i class="fas fa-sign-out-alt w-4" aria-hidden="true"></i>Sign Out</button>
          </form>
        </div>
      </details>
    </header>

    <main id="main-content" class="dashboard-content">
      <?= $this->renderSection('content') ?>
    </main>
  </div>

  <script>
    (() => {
      const sidebar = document.getElementById('dashboardSidebar');
      const overlay = document.getElementById('dashboardOverlay');
      const openButton = document.getElementById('sidebarOpen');
      const closeButton = document.getElementById('sidebarClose');
      const accountMenu = document.querySelector('.dashboard-menu');
      function setSidebar(open) {
        sidebar.classList.toggle('is-open', open);
        overlay.classList.toggle('is-open', open);
        openButton.setAttribute('aria-expanded', String(open));
        document.body.style.overflow = open ? 'hidden' : '';
      }
      openButton.addEventListener('click', () => setSidebar(true));
      closeButton.addEventListener('click', () => setSidebar(false));
      overlay.addEventListener('click', () => setSidebar(false));
      sidebar.querySelectorAll('a').forEach(link => link.addEventListener('click', () => setSidebar(false)));
      document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
          setSidebar(false);
          accountMenu.open = false;
        }
      });
      document.addEventListener('click', event => {
        if (!accountMenu.contains(event.target)) accountMenu.open = false;
      });
      window.matchMedia('(min-width: 1024px)').addEventListener('change', event => {
        if (event.matches) setSidebar(false);
      });
    })();
  </script>
  <?= $this->renderSection('scripts') ?>
</body>
</html>
