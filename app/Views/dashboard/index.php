<?= $this->extend('layouts/dashboard_simple') ?>
<?= $this->section('content') ?>

<div class="space-y-6">
    <?= view('partials/dashboard_title_card', [
        'heading' => 'Dashboard Overview',
        'description' => 'Your repair work at a glance.',
        'icon' => 'fa-home',
        'actionPath' => 'dashboard/jobs/create',
        'actionLabel' => 'New job',
        'actionIcon' => 'fa-plus',
    ], ['saveData' => false]) ?>

    <?php if (in_array(session('access'), config('App')->dashboardConfig['showStatsCards'])): ?>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <?php
        $cards = [
            ['label' => 'Total jobs', 'value' => $jobStats['total'] ?? 0, 'icon' => 'fa-wrench', 'color' => 'text-blue-600 bg-blue-50'],
            ['label' => 'Completed', 'value' => $jobStats['completed'] ?? 0, 'icon' => 'fa-check', 'color' => 'text-green-600 bg-green-50'],
            ['label' => 'Ready for dispatch', 'value' => count($readyForDispatch), 'icon' => 'fa-truck', 'color' => 'text-indigo-600 bg-indigo-50'],
            ['label' => 'Overdue jobs', 'value' => count($overdueJobs), 'icon' => 'fa-exclamation-circle', 'color' => 'text-orange-600 bg-orange-50'],
        ];
        ?>
        <?php foreach ($cards as $card): ?>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm text-slate-500"><?= esc($card['label']) ?></p>
                    <p class="mt-2 text-3xl font-semibold text-slate-900"><?= number_format($card['value']) ?></p>
                </div>
                <span class="flex h-10 w-10 items-center justify-center rounded-lg <?= $card['color'] ?>">
                    <i class="fas <?= $card['icon'] ?>" aria-hidden="true"></i>
                </span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?= $this->include('dashboard/device_distribution') ?>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between gap-3">
                <h3 class="text-base font-semibold text-slate-900">Jobs needing attention</h3>
                <a href="<?= base_url('dashboard/jobs') ?>" class="text-sm font-medium text-blue-700 hover:underline">All jobs</a>
            </div>
            <div class="mt-4 divide-y divide-slate-100">
                <?php if ($overdueJobs): ?>
                    <?php foreach (array_slice($overdueJobs, 0, 4) as $job): ?>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-slate-900"><?= esc($job['device_name'] ?? 'Device') ?></p>
                            <p class="truncate text-xs text-slate-500"><?= esc($job['customer_name'] ?? 'Customer') ?></p>
                        </div>
                        <span class="shrink-0 rounded-full bg-orange-50 px-2.5 py-1 text-xs font-medium text-orange-700">Overdue</span>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="py-6 text-sm text-slate-500">No overdue jobs.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between gap-3">
                <h3 class="text-base font-semibold text-slate-900">Ready for dispatch</h3>
                <a href="<?= base_url('dashboard/referred') ?>" class="text-sm font-medium text-blue-700 hover:underline">View dispatch</a>
            </div>
            <div class="mt-4 divide-y divide-slate-100">
                <?php if ($readyForDispatch): ?>
                    <?php foreach (array_slice($readyForDispatch, 0, 4) as $job): ?>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-slate-900"><?= esc($job['device_name'] ?? 'Device') ?></p>
                            <p class="truncate text-xs text-slate-500"><?= esc($job['customer_name'] ?? 'Customer') ?></p>
                        </div>
                        <span class="shrink-0 rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700">Ready</span>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="py-6 text-sm text-slate-500">Nothing is waiting for dispatch.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between gap-3">
                <h3 class="text-base font-semibold text-slate-900">At service centers</h3>
                <a href="<?= base_url('dashboard/service-centers') ?>" class="text-sm font-medium text-blue-700 hover:underline">View centers</a>
            </div>
            <div class="mt-4 divide-y divide-slate-100">
                <?php if ($jobsAtServiceCenters): ?>
                    <?php foreach ($jobsAtServiceCenters as $job): ?>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <a href="<?= base_url('dashboard/jobs/view/' . $job['id']) ?>" class="min-w-0 truncate text-sm font-medium text-slate-900 hover:text-blue-700 hover:underline"><?= esc($job['device_name'] ?? 'Device') ?></a>
                        <span class="max-w-32 truncate text-xs text-slate-500"><?= esc($job['service_center_name'] ?? 'Service center') ?></span>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="py-6 text-sm text-slate-500">No jobs at service centers.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between gap-3">
                <h3 class="text-base font-semibold text-slate-900">Recent jobs</h3>
                <a href="<?= base_url('dashboard/jobs') ?>" class="text-sm font-medium text-blue-700 hover:underline">View all</a>
            </div>
            <div class="mt-4 divide-y divide-slate-100">
                <?php if ($recentJobs): ?>
                    <?php foreach (array_slice($recentJobs, 0, 4) as $job): ?>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-slate-900"><?= esc($job['device_name'] ?? 'Device') ?></p>
                            <p class="truncate text-xs text-slate-500"><?= esc($job['customer_name'] ?? 'Customer') ?></p>
                        </div>
                        <span class="shrink-0 text-sm font-medium text-slate-700">Rs. <?= number_format($job['charge'] ?? 0) ?></span>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="py-6 text-sm text-slate-500">No recent jobs.</p>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<?= $this->endSection() ?>
