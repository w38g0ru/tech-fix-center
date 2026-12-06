<?= $this->extend('layouts/dashboard_simple') ?>

<?= $this->section('content') ?>

<!-- Welcome Section -->
<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 sm:p-6 mb-6">
    <div class="flex min-w-0 flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
        <div class="flex min-w-0 items-start gap-3">
            <div class="w-12 h-12 shrink-0 bg-purple-600 rounded-lg flex items-center justify-center">
                <i class="fas fa-users-cog text-white text-xl"></i>
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl sm:text-2xl font-semibold text-gray-900 [overflow-wrap:anywhere]">User Management</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                        <i class="fas fa-crown mr-1"></i>
                        Admin Access
                    </span>
                </div>
                <p class="text-sm text-gray-600">
                    Manage all system users including admins, technicians, and customers
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 xl:justify-end">
            <button onclick="sendSms()"
                    class="inline-flex h-11 flex-1 sm:flex-none items-center justify-center min-w-0 px-3 py-2 bg-purple-600 text-white text-sm font-medium rounded-lg hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2 transition-colors duration-200"
                    title="Send SMS to Users">
                <i class="fas fa-sms text-sm"></i>
                <span class="ml-2 whitespace-nowrap">Send SMS</span>
            </button>
            <a href="<?= base_url('dashboard/technicians') ?>"
               class="inline-flex h-11 flex-1 sm:flex-none items-center justify-center min-w-0 px-3 py-2 bg-green-600 text-white text-sm font-medium rounded-lg hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition-colors duration-200"
               title="Manage Technicians">
                <i class="fas fa-user-cog text-sm"></i>
                <span class="ml-2 whitespace-nowrap">Technicians</span>
            </a>
            <a href="<?= base_url('dashboard/user-management/create') ?>"
               class="inline-flex h-11 flex-1 sm:flex-none items-center justify-center min-w-0 px-4 py-2 bg-purple-600 text-white text-sm font-semibold rounded-lg hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2 transition-all duration-200 shadow-sm"
               title="Add New User">
                <i class="fas fa-plus text-sm"></i>
                <span class="ml-2 whitespace-nowrap">Add New User</span>
            </a>
        </div>
    </div>
</div>

<!-- User Stats -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-lg shadow p-4">
        <div class="flex items-center">
            <div class="p-2 rounded-full bg-blue-100 text-blue-600">
                <i class="fas fa-users"></i>
            </div>
            <div class="ml-3">
                <p class="text-sm font-medium text-gray-600">Total Users</p>
                <p class="text-lg font-semibold text-gray-900"><?= $userStats['total'] ?? count($users) ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-4">
        <div class="flex items-center">
            <div class="p-2 rounded-full bg-green-100 text-green-600">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="ml-3">
                <p class="text-sm font-medium text-gray-600">Active Users</p>
                <p class="text-lg font-semibold text-gray-900"><?= $userStats['active'] ?? count(array_filter($users, fn($u) => $u['status'] === 'active')) ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-4">
        <div class="flex items-center">
            <div class="p-2 rounded-full bg-red-100 text-red-600">
                <i class="fas fa-crown"></i>
            </div>
            <div class="ml-3">
                <p class="text-sm font-medium text-gray-600">Admins</p>
                <p class="text-lg font-semibold text-gray-900"><?= ($userStats['superadmin'] ?? 0) + ($userStats['admin'] ?? 0) ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-4">
        <div class="flex items-center">
            <div class="p-2 rounded-full bg-purple-100 text-purple-600">
                <i class="fas fa-cog"></i>
            </div>
            <div class="ml-3">
                <p class="text-sm font-medium text-gray-600">Technicians</p>
                <p class="text-lg font-semibold text-gray-900"><?= $userStats['technician'] ?? count(array_filter($users, fn($u) => $u['role'] === 'technician')) ?></p>
            </div>
        </div>
    </div>
</div>

<!-- User Cards -->
<?php if (!empty($users)): ?>
    <ul aria-label="System users" class="directory-grid">
        <?php foreach ($users as $user): ?>
            <?php
            $roleConfig = match($user['role']) {
                'superadmin' => ['bg-red-100 text-red-800', 'Super Admin'],
                'admin' => ['bg-purple-100 text-purple-800', 'Admin'],
                'technician' => ['bg-green-100 text-green-800', 'Technician'],
                'user' => ['bg-slate-100 text-slate-600', 'User'],
                default => ['bg-slate-100 text-slate-600', 'Unknown']
            };
            $statusClass = match($user['status']) {
                'active' => 'bg-green-100 text-green-800',
                'suspended' => 'bg-red-100 text-red-800',
                default => 'bg-slate-100 text-slate-600'
            };
            ?>
            <li class="directory-card">
                <div class="min-w-0 [overflow-wrap:anywhere]">
                    <h2 class="directory-card-title"><?= esc($user['full_name']) ?></h2>
                    <p class="mt-1 text-xs leading-5 text-slate-500">@<?= esc($user['username']) ?></p>
                </div>
                <dl class="directory-card-details">
                    <div>
                        <dt>Email</dt>
                        <dd>
                            <a href="mailto:<?= esc($user['email'], 'attr') ?>" class="text-purple-600 hover:text-purple-700"><?= esc($user['email']) ?></a>
                        </dd>
                    </div>
                    <div>
                        <dt>Role</dt>
                        <dd><span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium <?= $roleConfig[0] ?>"><?= $roleConfig[1] ?></span></dd>
                    </div>
                    <div>
                        <dt>Status</dt>
                        <dd><span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium <?= $statusClass ?>"><?= esc(ucfirst($user['status'])) ?></span></dd>
                    </div>
                    <div>
                        <dt>Last Login</dt>
                        <dd><?= !empty($user['last_login']) ? formatNepaliDateTime($user['last_login'], 'short') : 'कहिल्यै नभएको' ?></dd>
                    </div>
                </dl>
                <div class="directory-card-actions">
                    <a href="<?= base_url('dashboard/user-management/view/' . $user['id']) ?>"
                       aria-label="View <?= esc($user['full_name'], 'attr') ?>" class="directory-action">View</a>
                    <?php if (canManageStaffAccount($user['role'])): ?>
                        <a href="<?= base_url('dashboard/user-management/edit/' . $user['id']) ?>"
                           aria-label="Edit <?= esc($user['full_name'], 'attr') ?>" class="directory-action">Edit</a>
                    <?php endif; ?>
                    <?php if (canManageStaffAccount($user['role']) && $user['id'] != session()->get('user_id')): ?>
                        <form action="<?= base_url('dashboard/user-management/delete/' . $user['id']) ?>" method="post" class="flex min-w-0 flex-1" onsubmit="return confirm('Are you sure you want to delete this user?')">
                            <?= csrf_field() ?>
                            <button type="submit"
                               aria-label="Delete <?= esc($user['full_name'], 'attr') ?>" class="directory-action directory-action-danger">Delete</button>
                        </form>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php if (isset($pager) && $pager): ?>
        <div class="mt-6"><?= renderPagination($pager) ?></div>
    <?php endif; ?>
<?php else: ?>
    <div class="rounded-xl border border-slate-200 bg-white px-6 py-12 text-center text-slate-500 shadow-sm">
        <i class="fas fa-users mb-4 text-4xl" aria-hidden="true"></i>
        <h2 class="text-lg font-medium text-slate-900">No users found</h2>
        <p class="mt-1 text-sm">Get started by adding your first user.</p>
        <a href="<?= base_url('dashboard/user-management/create') ?>"
           class="mt-4 inline-flex min-h-11 items-center rounded-lg bg-purple-600 px-4 py-2 text-sm font-semibold text-white hover:bg-purple-700">Add User</a>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function sendSms() {
    // Show loading state
    const button = event.target.closest('button');
    const originalText = button.innerHTML;
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Sending...';

    // Make AJAX request to send SMS
    fetch('<?= base_url('dashboard/sms/bulk') ?>', {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            [<?= json_encode(csrf_header()) ?>]: <?= json_encode(csrf_hash()) ?>
        }
    })
    .then(response => response.json())
    .then(data => {
        // Reset button state
        button.disabled = false;
        button.innerHTML = originalText;

        if (data.status) {
            // Show success message
            showAlert(data.message || 'SMS sent successfully!', 'success');
        } else {
            // Show detailed error message
            let errorMsg = data.message || 'Unknown error occurred';
            if (data.code) {
                errorMsg += ` (Code: ${data.code})`;
            }
            showAlert('Failed to send SMS: ' + errorMsg, 'error');

            // Log detailed error for debugging
            if (data.debug) {
                console.error('SMS Error Details:', data.debug);
            }
        }
    })
    .catch(error => {
        // Reset button state
        button.disabled = false;
        button.innerHTML = originalText;

        console.error('Network/Server Error:', error);

        // Show appropriate error message based on error type
        let errorMessage = 'Network error occurred while sending SMS';
        if (error.name === 'TypeError') {
            errorMessage = 'Unable to connect to SMS service. Please check your internet connection.';
        } else if (error.message) {
            errorMessage = `SMS service error: ${error.message}`;
        }

        showAlert(errorMessage, 'error');
    });
}

function showAlert(message, type) {
    // Create alert element
    const alertDiv = document.createElement('div');
    alertDiv.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg max-w-sm ${
        type === 'success'
            ? 'bg-green-50 border border-green-200 text-green-800'
            : 'bg-red-50 border border-red-200 text-red-800'
    }`;

    alertDiv.innerHTML = `
        <div class="flex items-center">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} mr-2"></i>
            <span>${message}</span>
            <button onclick="this.parentElement.parentElement.remove()" class="ml-4 text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;

    // Add to page
    document.body.appendChild(alertDiv);

    // Auto remove after 5 seconds
    setTimeout(() => {
        if (alertDiv.parentElement) {
            alertDiv.remove();
        }
    }, 5000);
}
</script>
<?= $this->endSection() ?>
