<?php
$total = $deviceJobCounts['total'];
$brandCount = count($deviceJobCounts['brands']);
$palette = ['#4338ca', '#0f766e', '#c2410c', '#7e22ce', '#0369a1', '#be185d', '#4d7c0f'];
$charts = [
    ['id' => 'category', 'heading' => 'By category', 'rows' => $deviceJobCounts['categories'], 'other' => 'Other categories', 'unassigned' => 'No category assigned'],
    ['id' => 'brand', 'heading' => 'By brand', 'rows' => $deviceJobCounts['brands'], 'other' => 'Other brands', 'unassigned' => 'No brand assigned'],
];
?>

<section aria-labelledby="device-distribution-heading">
    <div class="mb-4">
        <h2 id="device-distribution-heading" class="text-lg font-semibold text-slate-900">Jobs by category and brand</h2>
        <p class="mt-1 text-sm text-slate-500">
            Last 30 days · <?= $deviceJobCounts['start']->format('d M Y') ?> – <?= $deviceJobCounts['through']->format('d M Y') ?>
            · <?= number_format($total) ?> <?= $total === 1 ? 'job' : 'jobs' ?>
            · <?= number_format($brandCount) ?> <?= $brandCount === 1 ? 'brand' : 'brands' ?>
        </p>
    </div>

    <?php if ($total === 0): ?>
        <p class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-500">No jobs were created in the last 30 days.</p>
    <?php else: ?>
        <div class="grid gap-5 xl:grid-cols-2">
            <?php foreach ($charts as $chart): ?>
                <?php
                $slices = array_slice($chart['rows'], 0, count($palette));
                $remaining = array_slice($chart['rows'], count($palette));
                foreach ($slices as $index => $slice) {
                    $slices[$index]['color'] = $palette[$index];
                }
                if ($remaining) {
                    $slices[] = ['label' => $chart['other'], 'count' => array_sum(array_column($remaining, 'count')), 'color' => '#64748b'];
                }
                if ($deviceJobCounts['unassigned'] > 0) {
                    $slices[] = ['label' => $chart['unassigned'], 'count' => $deviceJobCounts['unassigned'], 'color' => '#cbd5e1'];
                }

                $stops = [];
                $previousCount = 0;
                foreach ($slices as $slice) {
                    $stops[] = sprintf('%s %.6F%%, %s %.6F%%',
                        $slice['color'], $previousCount / $total * 100,
                        $slice['color'], ($previousCount + $slice['count']) / $total * 100
                    );
                    $previousCount += $slice['count'];
                }
                ?>
                <figure aria-labelledby="device-<?= $chart['id'] ?>-heading" class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
                    <figcaption id="device-<?= $chart['id'] ?>-heading" class="mb-4 text-sm font-semibold text-slate-900"><?= esc($chart['heading']) ?></figcaption>
                    <div class="grid items-start gap-5 sm:grid-cols-[9rem_minmax(0,1fr)]">
                        <div aria-hidden="true" class="mx-auto aspect-square w-full max-w-44 rounded-full ring-1 ring-inset ring-slate-200"
                             style="background-image: conic-gradient(<?= implode(', ', $stops) ?>)"></div>
                        <table aria-labelledby="device-<?= $chart['id'] ?>-heading" class="w-full text-left text-sm">
                            <thead class="border-b border-slate-200 text-xs text-slate-500">
                                <tr>
                                    <th scope="col" class="pb-2 font-medium"><?= ucfirst($chart['id']) ?></th>
                                    <th scope="col" class="pb-2 pl-2 text-right font-medium">Jobs</th>
                                    <th scope="col" class="pb-2 pl-2 text-right font-medium">Share</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach ($slices as $slice): ?>
                                    <tr>
                                        <th scope="row" class="py-2 font-medium text-slate-700">
                                            <span class="flex items-center gap-2">
                                                <span aria-hidden="true" class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: <?= $slice['color'] ?>"></span>
                                                <span class="min-w-0 [overflow-wrap:anywhere]"><?= esc($slice['label']) ?></span>
                                            </span>
                                        </th>
                                        <td class="py-2 pl-2 text-right tabular-nums text-slate-900"><?= number_format($slice['count']) ?></td>
                                        <td class="py-2 pl-2 text-right tabular-nums text-slate-500"><?= number_format($slice['count'] / $total * 100, 1) ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($remaining): ?>
                        <details class="mt-4 border-t border-slate-100 pt-3">
                            <summary class="cursor-pointer text-sm font-medium text-indigo-700"><?= esc($chart['other']) ?> breakdown</summary>
                            <ul class="mt-2 divide-y divide-slate-100" role="list">
                                <?php foreach ($remaining as $row): ?>
                                    <li class="flex justify-between gap-4 py-2 text-sm text-slate-700">
                                        <span class="min-w-0 [overflow-wrap:anywhere]"><?= esc($row['label']) ?></span>
                                        <span class="shrink-0 tabular-nums"><?= number_format($row['count']) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    <?php endif; ?>
                </figure>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
