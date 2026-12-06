<?= $this->extend('layouts/dashboard_simple') ?>

<?= $this->section('content') ?>

<!-- Welcome Section -->
<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 sm:p-6 mb-6">
    <div class="flex min-w-0 flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
        <div class="flex min-w-0 items-start gap-3">
            <div class="w-12 h-12 shrink-0 bg-blue-600 rounded-lg flex items-center justify-center">
                <i class="fas fa-users text-white text-xl"></i>
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl sm:text-2xl font-semibold text-gray-900 [overflow-wrap:anywhere]">Customer Management</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                        <i class="fas fa-user mr-1"></i>
                        Management
                    </span>
                </div>
                <p class="text-sm text-gray-600">
                    Manage your repair shop customers and their information
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 xl:justify-end">
            <a href="<?= base_url('dashboard/users/create') ?>"
               class="inline-flex h-11 flex-1 sm:flex-none items-center justify-center min-w-0 px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-all duration-200 shadow-sm"
               title="Add New Customer">
                <i class="fas fa-plus text-sm"></i>
                <span class="ml-2 whitespace-nowrap">Add New Customer</span>
            </a>
        </div>
    </div>
</div>

<!-- Search and Filters -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-8">
    <form method="GET" action="<?= base_url('dashboard/users') ?>" class="flex flex-col lg:flex-row gap-4">
        <div class="flex-1">
            <label class="block text-sm font-medium text-gray-700 mb-2">Search Customers</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-search text-gray-400"></i>
                </div>
                <input type="text"
                       name="search"
                       value="<?= esc($search ?? '') ?>"
                       placeholder="Search by name or mobile number..."
                       class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors duration-200">
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="submit"
                    class="inline-flex items-center justify-center min-w-0 px-3 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors duration-200"
                    title="Search Customers">
                <i class="fas fa-search text-sm"></i>
                <span class="hidden md:inline md:ml-2 whitespace-nowrap">Search</span>
            </button>
            <?php if (!empty($search)): ?>
                <a href="<?= base_url('dashboard/users') ?>"
                   class="inline-flex items-center justify-center min-w-0 px-3 py-2 bg-gray-600 text-white text-sm font-medium rounded-lg hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition-colors duration-200"
                   title="Clear Search">
                    <i class="fas fa-times text-sm"></i>
                    <span class="hidden md:inline md:ml-2 whitespace-nowrap">Clear</span>
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Customer Cards -->
<?php if (!empty($users)): ?>
    <?php helper('auth'); ?>
    <ul aria-label="Customers" class="directory-grid">
        <?php foreach ($users as $user): ?>
            <li class="directory-card">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="directory-card-title"><?= esc($user['name']) ?></h2>
                    <span class="shrink-0 rounded-md bg-slate-100 px-2 py-1 text-xs font-medium tabular-nums text-slate-500">ID <?= $user['id'] ?></span>
                </div>
                <dl class="directory-card-details">
                    <div>
                        <dt>Mobile</dt>
                        <dd class="tabular-nums"><?= esc($user['mobile_number'] ?? 'N/A') ?></dd>
                    </div>
                    <div>
                        <dt>Type</dt>
                        <dd>
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium <?= $user['user_type'] === 'Registered' ? 'bg-green-100 text-green-800' : 'bg-slate-100 text-slate-600' ?>">
                                <?= esc($user['user_type']) ?>
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt>Jobs</dt>
                        <dd class="tabular-nums"><?= $user['job_count'] ?? 0 ?> jobs</dd>
                    </div>
                    <div>
                        <dt>Created</dt>
                        <dd><?= formatNepaliDate($user['created_at'], 'short') ?></dd>
                    </div>
                </dl>
                <div class="directory-card-actions">
                    <a href="<?= base_url('dashboard/users/edit/' . $user['id']) ?>"
                       aria-label="Edit <?= esc($user['name'], 'attr') ?>" class="directory-action">Edit</a>
                    <?php if (canDeleteUser()): ?>
                        <form action="<?= base_url('dashboard/users/delete/' . $user['id']) ?>" method="post" class="flex min-w-0 flex-1" onsubmit="return confirm('Are you sure you want to delete this customer?')">
                            <?= csrf_field() ?>
                            <button type="submit"
                               aria-label="Delete <?= esc($user['name'], 'attr') ?>" class="directory-action directory-action-danger">Delete</button>
                        </form>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <div class="rounded-xl border border-slate-200 bg-white px-6 py-12 text-center text-slate-500 shadow-sm">
        <i class="fas fa-users mb-4 text-4xl" aria-hidden="true"></i>
        <h2 class="text-lg font-medium text-slate-900">No customers found</h2>
        <p class="mt-1 text-sm">Get started by adding your first customer.</p>
        <a href="<?= base_url('dashboard/users/create') ?>"
           class="mt-4 inline-flex min-h-11 items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Add Customer</a>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>
