<?= $this->extend('layouts/dashboard_simple') ?>

<?= $this->section('content') ?>

<!-- Welcome Section -->
<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 sm:p-6 mb-6">
    <div class="flex min-w-0 flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
        <div class="flex min-w-0 items-start gap-3">
            <div class="w-12 h-12 shrink-0 bg-indigo-600 rounded-lg flex items-center justify-center">
                <i class="fas fa-building text-white text-xl"></i>
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl sm:text-2xl font-semibold text-gray-900 [overflow-wrap:anywhere]"><?= $title ?></h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800">
                        <i class="fas fa-building mr-1"></i>
                        Admin Access
                    </span>
                </div>
                <p class="text-sm text-gray-600">
                    Manage service centers and their information
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 xl:justify-end">
            <a href="<?= base_url('dashboard/service-centers/create') ?>"
               class="inline-flex h-11 flex-1 sm:flex-none items-center justify-center min-w-0 px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-all duration-200 shadow-sm"
               title="Add New Service Center">
                <i class="fas fa-plus text-sm"></i>
                <span class="ml-2 whitespace-nowrap">Add Service Center</span>
            </a>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <!-- Total Centers Card -->
    <div class="bg-white overflow-hidden shadow rounded-lg">
        <div class="p-5">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-blue-500 rounded-md flex items-center justify-center">
                        <i class="fas fa-building text-white text-sm"></i>
                    </div>
                </div>
                <div class="ml-5 w-0 flex-1">
                    <dl>
                        <dt class="text-sm font-medium text-gray-500 truncate">Total Centers</dt>
                        <dd class="text-lg font-medium text-gray-900"><?= $stats['total'] ?></dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Centers Card -->
    <div class="bg-white overflow-hidden shadow rounded-lg">
        <div class="p-5">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-green-500 rounded-md flex items-center justify-center">
                        <i class="fas fa-check-circle text-white text-sm"></i>
                    </div>
                </div>
                <div class="ml-5 w-0 flex-1">
                    <dl>
                        <dt class="text-sm font-medium text-gray-500 truncate">Active Centers</dt>
                        <dd class="text-lg font-medium text-gray-900"><?= $stats['active'] ?></dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <!-- Inactive Centers Card -->
    <div class="bg-white overflow-hidden shadow rounded-lg">
        <div class="p-5">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-yellow-500 rounded-md flex items-center justify-center">
                        <i class="fas fa-pause-circle text-white text-sm"></i>
                    </div>
                </div>
                <div class="ml-5 w-0 flex-1">
                    <dl>
                        <dt class="text-sm font-medium text-gray-500 truncate">Inactive Centers</dt>
                        <dd class="text-lg font-medium text-gray-900"><?= $stats['inactive'] ?></dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Search Form -->
<div class="mb-6">
    <div class="max-w-md">
        <form method="GET" action="<?= base_url('dashboard/service-centers/search') ?>">
            <div class="flex">
                <input type="text" name="search"
                       placeholder="Search service centers..."
                       value="<?= isset($search) ? esc($search) : '' ?>"
                       class="flex-1 min-w-0 block w-full px-3 py-2 rounded-none rounded-l-md border border-gray-300 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                <button type="submit"
                        class="inline-flex items-center px-3 sm:px-4 py-2 border border-l-0 border-gray-300 rounded-r-md bg-gray-50 text-gray-500 hover:bg-gray-100 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                        title="Search Service Centers">
                    <i class="fas fa-search"></i>
                    <span class="hidden sm:inline sm:ml-1">Search</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Service Center Cards -->
<?php if (!empty($serviceCenters)): ?>
    <ul aria-label="Service centers" class="directory-grid">
        <?php foreach ($serviceCenters as $center): ?>
            <li class="directory-card">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 [overflow-wrap:anywhere]">
                        <h2 class="directory-card-title"><?= esc($center['name']) ?></h2>
                        <?php if (!empty($center['address'])): ?>
                            <p class="mt-1 text-xs leading-5 text-slate-500"><?= esc($center['address']) ?></p>
                        <?php endif; ?>
                    </div>
                    <span class="shrink-0 rounded-md bg-slate-100 px-2 py-1 text-xs font-medium tabular-nums text-slate-500">
                        ID <?= $center['id'] ?>
                    </span>
                </div>

                <dl class="directory-card-details">
                    <div>
                        <dt>Phone</dt>
                        <dd class="tabular-nums"><?= !empty($center['phone']) ? esc($center['phone']) : '&mdash;' ?></dd>
                    </div>
                </dl>

                <?php $referrals = $center['referral_workflow']; ?>
                <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-600">Referral workflow</span>
                        <?php if ($referrals['active_count'] > 0): ?>
                            <span class="rounded-full bg-blue-100 px-2 py-1 text-xs font-bold text-blue-800">Active: <?= $referrals['active_count'] ?></span>
                        <?php else: ?>
                            <span class="text-xs text-slate-500">No active sent items</span>
                        <?php endif; ?>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-2 text-xs">
                        <span class="rounded bg-blue-100 px-2 py-1 text-blue-800">Local: <?= $referrals['local_count'] ?></span>
                        <span class="rounded bg-orange-100 px-2 py-1 text-orange-800">Company: <?= $referrals['company_count'] ?></span>
                        <?php if ($referrals['overdue_count'] > 0): ?>
                            <span class="rounded bg-red-100 px-2 py-1 font-semibold text-red-800">Overdue: <?= $referrals['overdue_count'] ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($referrals['latest_sent_at']): ?>
                        <p class="mt-2 text-xs text-slate-500">Latest sent: <?= esc(date('d M Y, h:i A', strtotime($referrals['latest_sent_at']))) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($referrals['items'])): ?>
                        <details class="mt-3">
                            <summary class="cursor-pointer text-sm font-semibold text-indigo-700">View referral details</summary>
                            <div class="mt-3 space-y-3">
                                <?php foreach ($referrals['items'] as $item):
                                    $active = in_array($item['status'], ['Sent to Local Partner', 'Sent to Company Service'], true);
                                    $overdue = !empty($item['overdue']);
                                    $statusLabel = $item['status'] === 'Sent to Local Partner'
                                        ? 'Active – Local'
                                        : ($item['status'] === 'Sent to Company Service'
                                            ? 'Active – Company'
                                            : (str_starts_with($item['status'], 'Received') ? 'Returned/Received' : $item['status']));
                                    $statusClass = $overdue ? 'bg-red-100 text-red-800' : ($item['status'] === 'Sent to Local Partner' ? 'bg-blue-100 text-blue-800' : ($item['status'] === 'Sent to Company Service' ? 'bg-orange-100 text-orange-800' : 'bg-green-100 text-green-800'));
                                ?>
                                    <div class="rounded border border-slate-200 bg-white p-3 text-xs">
                                        <div class="flex items-start justify-between gap-2">
                                            <div>
                                                <p class="font-semibold text-slate-900">Job #<?= esc($item['job_id'] ?: '—') ?> · <?= esc($item['display_customer_name'] ?: 'Unknown customer') ?></p>
                                                <p class="mt-1 text-slate-600"><?= esc($item['device_name'] ?: 'Device not specified') ?></p>
                                            </div>
                                            <span class="rounded px-2 py-1 font-semibold <?= $statusClass ?>"><?= esc($statusLabel) ?></span>
                                        </div>
                                        <p class="mt-2 text-slate-600">Sent: <?= $item['sent_at'] ? esc(date('d M Y, h:i A', strtotime($item['sent_at']))) : '—' ?> · Waiting: <?= $item['days_waiting'] ?> day<?= $item['days_waiting'] == 1 ? '' : 's' ?></p>
                                        <?php if ($item['courier_number']): ?><p class="mt-1 text-slate-600">Courier: <?= esc($item['courier_number']) ?></p><?php endif; ?>
                                        <?php if ($item['received_at']): ?><p class="mt-1 text-green-700">Received: <?= esc(date('d M Y, h:i A', strtotime($item['received_at']))) ?></p><?php endif; ?>
                                        <?php if (!empty($item['missing_courier'])): ?><p class="mt-1 font-semibold text-red-700">Courier number missing</p><?php endif; ?>
                                        <?php $next = $active ? ($item['referral_type'] === 'Local' ? 'Received from Local Partner' : 'Received from Company Service Centre') : ($item['status'] === 'Received from Local Partner' || $item['status'] === 'Received from Company Service Centre' ? 'In Progress' : ($item['status'] === 'In Progress' ? 'Ready to Dispatch to Customer' : ($item['status'] === 'Ready to Dispatch to Customer' ? 'Completed' : null))); ?>
                                        <?php if ($next): ?><form class="mt-2" method="post" action="<?= base_url('dashboard/referred/updateStatus/' . $item['referral_id']) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="<?= esc($next) ?>"><button class="rounded bg-indigo-600 px-2 py-1 text-xs font-semibold text-white hover:bg-indigo-700"><?= esc($next === 'In Progress' ? 'Start Repair' : ($next === 'Ready to Dispatch to Customer' ? 'Ready for Customer' : ($next === 'Completed' ? 'Complete' : 'Mark Received'))) ?></button></form><?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    <?php endif; ?>
                </div>

                <div class="directory-card-actions">
                    <a href="<?= base_url('dashboard/service-centers/edit/' . $center['id']) ?>"
                       aria-label="Edit <?= esc($center['name'], 'attr') ?>"
                       class="directory-action">
                        Edit
                    </a>
                    <form action="<?= base_url('dashboard/service-centers/delete/' . $center['id']) ?>" method="post" class="flex min-w-0 flex-1" onsubmit="return confirm('Are you sure you want to delete this service center?')">
                        <?= csrf_field() ?>
                        <button type="submit"
                           aria-label="Delete <?= esc($center['name'], 'attr') ?>"
                           class="directory-action directory-action-danger">
                            Delete
                        </button>
                    </form>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <div class="rounded-xl border border-slate-200 bg-white px-6 py-12 text-center text-slate-500 shadow-sm [overflow-wrap:anywhere]">
        <?php if (isset($search)): ?>
            <i class="fas fa-search mb-4 text-4xl" aria-hidden="true"></i>
            <h2 class="text-lg font-medium text-slate-900">No service centers found</h2>
            <p class="mt-1 text-sm">No service centers found matching "<?= esc($search) ?>".</p>
        <?php else: ?>
            <i class="fas fa-building mb-4 text-4xl" aria-hidden="true"></i>
            <h2 class="text-lg font-medium text-slate-900">No service centers found</h2>
            <p class="mt-1 text-sm">Get started by adding your first service center.</p>
            <a href="<?= base_url('dashboard/service-centers/create') ?>"
               class="mt-4 inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-indigo-700">
                <i class="fas fa-plus" aria-hidden="true"></i>
                Add Service Center
            </a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- Pagination -->
<?php if (isset($pager) && $pager): ?>
    <div class="mt-6 flex justify-center">
        <?= renderPagination($pager) ?>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>
