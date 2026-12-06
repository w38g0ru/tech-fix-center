<?php
$userRole = session('access_level') ?? session('role') ?? 'user';
$isAdmin = in_array($userRole, ['admin', 'superadmin'], true);
$roleLabel = $userRole === 'superadmin' ? 'Super Admin' : ucfirst($userRole);
?>

<header class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex min-w-0 items-center gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-fuchsia-600">
                <i class="fas <?= esc($icon, 'attr') ?> text-xl text-white" aria-hidden="true"></i>
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <h2 class="text-2xl font-semibold text-gray-900"><?= esc($heading) ?></h2>
                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium <?= $isAdmin ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' ?>">
                        <i class="fas <?= $isAdmin ? 'fa-crown' : 'fa-user' ?>" aria-hidden="true"></i>
                        <?= esc($roleLabel) ?> Access
                    </span>
                </div>
                <p class="mt-1 text-sm text-gray-600"><?= esc($description) ?></p>
            </div>
        </div>
        <a href="<?= esc(base_url($actionPath), 'attr') ?>" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 self-start rounded-lg bg-fuchsia-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-fuchsia-700 lg:self-auto">
            <i class="fas <?= esc($actionIcon, 'attr') ?>" aria-hidden="true"></i> <?= esc($actionLabel) ?>
        </a>
    </div>
</header>
