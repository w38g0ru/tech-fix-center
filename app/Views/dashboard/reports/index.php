<?= $this->extend('layouts/dashboard_simple') ?>
<?= $this->section('content') ?>

<?php
$period = $report['period'];
$current = $report['current'];
$previous = $report['previous'];
$monthly = $report['monthly'];
$workload = $report['workload'];
$startDate = $period['start']->format('Y-m-d');
$endDate = $period['endDay']->format('Y-m-d');
$currency = static fn($value) => 'Rs. ' . number_format($value, 0);
$metrics = [
    ['label' => 'Jobs received', 'value' => number_format($current['total']), 'current' => $current['total'], 'previous' => $previous['total'], 'detail' => number_format($current['completed']) . ' completed · ' . number_format($current['open']) . ' still open', 'icon' => 'fa-wrench'],
    ['label' => 'Completed job value', 'value' => $currency($current['value']), 'current' => $current['value'], 'previous' => $previous['value'], 'detail' => $current['completed'] > 0 ? 'Avg. ' . $currency($current['averageValue']) . ' per completed job' : 'No completed jobs in this period', 'icon' => 'fa-coins'],
    ['label' => 'Completion rate', 'value' => number_format($current['completionRate'], 1) . '%', 'current' => $current['completionRate'], 'previous' => $previous['completionRate'], 'points' => true, 'detail' => number_format($current['completed']) . ' of ' . number_format($current['total']) . ' jobs currently completed', 'icon' => 'fa-check-circle'],
    ['label' => 'New customers', 'value' => number_format($current['customers']), 'current' => $current['customers'], 'previous' => $previous['customers'], 'detail' => 'Customer profiles created in this period', 'icon' => 'fa-user-plus']
];
$jobMaximum = max(1, ...array_column($monthly, 'jobs'));
$valueMinimum = min(0, ...array_column($monthly, 'value'));
$valueMaximum = max(0, ...array_column($monthly, 'value'));
$valueRange = max(1, $valueMaximum - $valueMinimum);
$valueBaseline = 184 - (0 - $valueMinimum) / $valueRange * 148;
$valuePoints = [];
foreach ($monthly as $index => $month) {
    $valuePoints[] = sprintf('%.2F,%.2F', 16 + $index * 568 / 5, 184 - ($month['value'] - $valueMinimum) / $valueRange * 148);
}
$statusColors = [
    'Pending' => 'bg-amber-400', 'In Progress' => 'bg-blue-500', 'Parts Pending' => 'bg-orange-400',
    'Referred to Service Center' => 'bg-purple-500', 'Ready to Dispatch to Customer' => 'bg-indigo-500',
    'Returned' => 'bg-slate-400', 'Completed' => 'bg-emerald-500'
];
?>

<div class="space-y-6">
    <?= view('partials/dashboard_title_card', [
        'heading' => 'Reports & Analytics',
        'description' => 'Track incoming work, completed job value, and the work that needs your attention.',
        'icon' => 'fa-chart-bar',
        'actionPath' => 'dashboard/jobs',
        'actionLabel' => 'View jobs',
        'actionIcon' => 'fa-arrow-right',
    ], ['saveData' => false]) ?>

    <section aria-label="Reporting period" class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-900"><?= esc($period['label']) ?></h2>
                <p class="mt-1 text-sm text-slate-500"><?= $period['start']->format('d M Y') ?> – <?= $period['endDay']->format('d M Y') ?></p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <?php foreach (['30days' => 'Last 30 days', '6months' => 'Last 6 months'] as $preset => $label): ?>
                    <a href="<?= base_url('dashboard/reports?period=' . $preset) ?>"
                       <?= $period['preset'] === $preset ? 'aria-current="page"' : '' ?>
                       class="inline-flex min-h-11 flex-1 items-center justify-center whitespace-nowrap rounded-lg px-4 py-2 text-sm font-medium sm:flex-none <?= $period['preset'] === $preset ? 'bg-indigo-600 text-white' : 'border border-slate-200 text-slate-600 hover:bg-slate-50' ?>"><?= $label ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <details class="mt-4 border-t border-slate-100 pt-4" <?= $period['preset'] === 'custom' ? 'open' : '' ?>>
            <summary class="cursor-pointer text-sm font-medium text-indigo-700">Choose custom dates</summary>
            <form method="GET" action="<?= base_url('dashboard/reports') ?>" class="mt-4 grid min-w-0 gap-3 sm:grid-cols-2 xl:grid-cols-[1fr_1fr_auto] xl:items-end">
                <input type="hidden" name="period" value="custom">
                <div class="min-w-0">
                    <label for="report-start" class="mb-1.5 block text-xs font-medium text-slate-600">From</label>
                    <input id="report-start" type="date" name="start_date" required value="<?= $startDate ?>" max="<?= $report['updatedAt']->format('Y-m-d') ?>" class="min-h-11 min-w-0 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div class="min-w-0">
                    <label for="report-end" class="mb-1.5 block text-xs font-medium text-slate-600">To</label>
                    <input id="report-end" type="date" name="end_date" required value="<?= $endDate ?>" max="<?= $report['updatedAt']->format('Y-m-d') ?>" class="min-h-11 min-w-0 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Update report</button>
            </form>
        </details>
    </section>

    <section aria-label="Key performance indicators">
        <p class="mb-3 text-xs leading-5 text-slate-500">Compared with <?= $period['previousStart']->format('d M Y') ?> – <?= $period['previousEndDay']->format('d M Y') ?> (previous <?= $period['days'] ?> days).<?= $endDate === $report['updatedAt']->format('Y-m-d') ? ' Today’s figures are still in progress.' : '' ?></p>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <?php foreach ($metrics as $metric): ?>
                <?php
                $difference = round($metric['current'] - $metric['previous'], 1);
                $changeClass = $difference > 0 ? 'text-emerald-700 bg-emerald-50' : ($difference < 0 ? 'text-amber-700 bg-amber-50' : 'text-slate-500 bg-slate-100');
                if ($difference == 0) {
                    $change = 'No change';
                } elseif (!empty($metric['points'])) {
                    $change = ($difference > 0 ? '+' : '') . number_format($difference, 1) . ' percentage points';
                } elseif ($metric['previous'] == 0) {
                    $change = 'New activity';
                } else {
                    $change = ($difference > 0 ? '+' : '') . number_format($difference / $metric['previous'] * 100, 1) . '%';
                }
                ?>
                <article class="min-w-0 rounded-xl border border-slate-200 bg-white p-5">
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="text-sm font-medium text-slate-500"><?= esc($metric['label']) ?></h3>
                        <i class="fas <?= $metric['icon'] ?> mt-0.5 text-indigo-400" aria-hidden="true"></i>
                    </div>
                    <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-slate-900 [overflow-wrap:anywhere]"><?= esc($metric['value']) ?></p>
                    <p class="mt-3"><span class="inline-block rounded-md px-2 py-1 text-xs font-medium <?= $changeClass ?>"><?= esc($change) ?></span><span class="ml-1 text-xs text-slate-400">vs previous period</span></p>
                    <p class="mt-3 text-xs leading-5 text-slate-500"><?= esc($metric['detail']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="mt-3 text-xs leading-5 text-slate-500">Job KPIs use creation dates and current status. Completed job value is the sum of charges on completed jobs, rather than payments received.</p>
    </section>

    <section aria-labelledby="workload-heading" class="rounded-xl border border-indigo-100 bg-indigo-50/50 p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="workload-heading" class="text-base font-semibold text-slate-900">Work that needs attention</h2>
            <span class="text-xs text-indigo-700">Live workload · all job ages</span>
        </div>
        <dl class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-5">
            <?php foreach (['open' => 'Open jobs', 'overdue' => 'Overdue', 'parts' => 'Awaiting parts', 'ready' => 'Ready to dispatch', 'unassigned' => 'Unassigned'] as $key => $label): ?>
                <div class="min-w-0">
                    <dt class="text-xs leading-5 text-slate-500"><?= $label ?></dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums <?= $key === 'overdue' && $workload[$key] > 0 ? 'text-amber-700' : 'text-slate-900' ?>"><?= number_format($workload[$key]) ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>
        <p class="mt-4 text-xs leading-5 text-slate-500">Open work excludes completed and returned jobs. Overdue jobs have an expected return date before today.</p>
    </section>

    <section aria-labelledby="trends-heading">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 id="trends-heading" class="text-lg font-semibold text-slate-900">The six-month picture</h2>
                <p class="mt-1 text-sm text-slate-500"><?= esc($monthly[0]['month']) ?> – <?= esc($monthly[5]['month']) ?> · final month through <?= $period['endDay']->format('d M') ?></p>
            </div>
        </div>
        <div class="grid gap-5 xl:grid-cols-2">
            <figure class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 sm:p-5" aria-labelledby="jobs-trend-heading">
                <figcaption>
                    <h3 id="jobs-trend-heading" class="text-sm font-semibold text-slate-900">Jobs received & completed</h3>
                    <p class="mt-2 text-2xl font-semibold tabular-nums text-slate-900"><?= number_format(array_sum(array_column($monthly, 'jobs'))) ?> <span class="text-sm font-normal text-slate-500">received over six months</span></p>
                    <div class="mt-3 flex flex-wrap gap-4 text-xs text-slate-500">
                        <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-indigo-500"></span>Received</span>
                        <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-emerald-400"></span>Currently completed</span>
                    </div>
                </figcaption>
                <ol class="mt-6 grid grid-cols-6 gap-2 sm:gap-4">
                    <?php foreach ($monthly as $month): ?>
                        <li class="min-w-0 text-center" title="<?= esc($month['month'] . ': ' . $month['jobs'] . ' received, ' . $month['completed'] . ' completed', 'attr') ?>">
                            <span class="sr-only"><?= esc($month['month']) ?>: <?= $month['jobs'] ?> received, <?= $month['completed'] ?> currently completed.</span>
                            <div aria-hidden="true" class="mb-2 text-xs font-medium tabular-nums text-slate-600"><?= number_format($month['jobs']) ?></div>
                            <div aria-hidden="true" class="flex h-40 items-end justify-center gap-1 border-b border-slate-100">
                                <div class="w-full max-w-8 rounded-t bg-indigo-500" style="height: <?= round($month['jobs'] / $jobMaximum * 100, 2) ?>%"></div>
                                <div class="w-full max-w-8 rounded-t bg-emerald-400" style="height: <?= round($month['completed'] / $jobMaximum * 100, 2) ?>%"></div>
                            </div>
                            <span aria-hidden="true" class="mt-2 block text-xs text-slate-500"><?= esc($month['label']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <?php if (array_sum(array_column($monthly, 'jobs')) === 0): ?>
                    <p class="mt-3 text-center text-xs text-slate-500">No jobs received in these months.</p>
                <?php endif; ?>
            </figure>

            <figure class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 sm:p-5" aria-labelledby="value-trend-heading">
                <figcaption>
                    <h3 id="value-trend-heading" class="text-sm font-semibold text-slate-900">Completed job value</h3>
                    <p class="mt-2 text-2xl font-semibold tabular-nums text-slate-900 [overflow-wrap:anywhere]"><?= $currency(array_sum(array_column($monthly, 'value'))) ?></p>
                    <p class="mt-3 text-xs text-slate-500">Total charges on currently completed jobs received in these months.</p>
                </figcaption>
                <svg class="mt-5 h-48 w-full" viewBox="0 0 600 200" role="img" aria-labelledby="value-chart-title value-chart-description">
                    <title id="value-chart-title">Monthly completed job value</title>
                    <desc id="value-chart-description"><?= esc(implode('; ', array_map(static fn($month) => $month['month'] . ': ' . $currency($month['value']), $monthly))) ?></desc>
                    <defs><linearGradient id="report-value-fill" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#6366f1" stop-opacity="0.18"/><stop offset="100%" stop-color="#6366f1" stop-opacity="0.01"/></linearGradient></defs>
                    <path d="M16 36H584 M16 110H584 M16 184H584" stroke="#e2e8f0" stroke-dasharray="4 4" fill="none"/>
                    <path d="M16 <?= $valueBaseline ?> L<?= implode(' ', $valuePoints) ?> L584 <?= $valueBaseline ?> Z" fill="url(#report-value-fill)"/>
                    <polyline points="<?= implode(' ', $valuePoints) ?>" fill="none" stroke="#6366f1" stroke-width="3" stroke-linejoin="round"/>
                    <?php foreach ($monthly as $index => $month): ?>
                        <?php [$x, $y] = explode(',', $valuePoints[$index]); ?>
                        <circle cx="<?= $x ?>" cy="<?= $y ?>" r="4" fill="#6366f1"><title><?= esc($month['month'] . ': ' . $currency($month['value'])) ?></title></circle>
                    <?php endforeach; ?>
                </svg>
                <div aria-hidden="true" class="grid grid-cols-6 text-center text-xs text-slate-500">
                    <?php foreach ($monthly as $month): ?><span><?= esc($month['label']) ?></span><?php endforeach; ?>
                </div>
            </figure>
        </div>
        <details class="mt-3 rounded-xl border border-slate-200 bg-white p-4">
            <summary class="cursor-pointer text-sm font-medium text-indigo-700">View monthly figures</summary>
            <dl class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <?php foreach ($monthly as $month): ?>
                    <div class="rounded-lg bg-slate-50 p-3">
                        <dt class="text-sm font-semibold text-slate-700"><?= esc($month['month']) ?></dt>
                        <dd class="mt-1 text-xs leading-6 text-slate-500"><?= number_format($month['jobs']) ?> received · <?= number_format($month['completed']) ?> completed<br><span class="font-medium text-indigo-700"><?= $currency($month['value']) ?></span> completed job value</dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </details>
    </section>

    <div class="grid gap-5 xl:grid-cols-2">
        <section class="min-w-0 rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="status-heading">
            <h2 id="status-heading" class="text-base font-semibold text-slate-900">Where this period’s jobs stand</h2>
            <p class="mt-1 text-xs leading-5 text-slate-500">Current status of all <?= number_format($current['total']) ?> jobs received in the selected period.</p>
            <dl class="mt-5 space-y-4">
                <?php foreach ($current['statuses'] as $status => $count): ?>
                    <?php $percentage = $current['total'] > 0 ? round($count / $current['total'] * 100, 1) : 0; ?>
                    <div>
                        <div class="mb-1.5 flex items-start justify-between gap-3 text-xs">
                            <dt class="text-slate-600"><?= esc($status) ?></dt>
                            <dd class="shrink-0 tabular-nums text-slate-500"><span class="font-semibold text-slate-900"><?= number_format($count) ?></span> · <?= $percentage ?>%</dd>
                        </div>
                        <div aria-hidden="true" class="h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full <?= $statusColors[$status] ?? 'bg-slate-400' ?>" style="width: <?= $percentage ?>%"></div></div>
                    </div>
                <?php endforeach; ?>
            </dl>
        </section>

        <section class="min-w-0 rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="technicians-heading">
            <h2 id="technicians-heading" class="text-base font-semibold text-slate-900">Technician contribution</h2>
            <p class="mt-1 text-xs leading-5 text-slate-500">Top five by completed jobs received in this period. Unassigned jobs are excluded.</p>
            <?php if ($report['technicians']): ?>
                <ol class="mt-4 divide-y divide-slate-100">
                    <?php foreach ($report['technicians'] as $index => $technician): ?>
                        <li class="flex items-start gap-3 py-4">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-xs font-semibold text-indigo-600"><?= $index + 1 ?></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-slate-800 [overflow-wrap:anywhere]"><?= esc($technician['name']) ?></p>
                                <div class="mt-1 flex flex-wrap justify-between gap-x-3 gap-y-1 text-xs text-slate-500"><span><?= number_format($technician['completed']) ?> completed jobs</span><span class="font-medium tabular-nums text-slate-700"><?= $currency($technician['value']) ?></span></div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php else: ?>
                <div class="mt-6 rounded-lg bg-slate-50 px-4 py-10 text-center text-sm leading-6 text-slate-500">No completed jobs assigned to technicians in this period.</div>
            <?php endif; ?>
        </section>
    </div>

    <footer class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Take the details with you</h2>
                <p class="mt-1 text-xs leading-5 text-slate-500">Export records created between <?= $period['start']->format('d M') ?> and <?= $period['endDay']->format('d M Y') ?>.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <?php foreach (['jobs' => 'Export jobs', 'customers' => 'Export customers'] as $type => $label): ?>
                    <a href="<?= esc(base_url('dashboard/reports/export?' . http_build_query(['type' => $type, 'format' => 'csv', 'start_date' => $startDate, 'end_date' => $endDate])), 'attr') ?>" class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50 sm:flex-none"><i class="fas fa-download text-xs" aria-hidden="true"></i><?= $label ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <p class="mt-4 border-t border-slate-100 pt-3 text-xs text-slate-400">Updated <?= $report['updatedAt']->format('d M Y, H:i') ?> · Nepal time. Customer counts include saved profiles; walk-in jobs without a profile are included in job counts.</p>
    </footer>
</div>

<?= $this->endSection() ?>
