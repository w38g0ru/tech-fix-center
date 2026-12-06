<?= $this->extend('layouts/dashboard_simple') ?>

<?= $this->section('content') ?>

<?php
$categories = array_unique(array_column($deviceBrands, 'category'));
$selectedCategory = old('device_category', '', false);
$selectedBrand = old('brand_id', '', false);
$deviceName = old('device_name', '', false);
$customerMobile = old('walk_in_customer_mobile', '', false);
$customerName = old('walk_in_customer_name', '', false);
$defaultStatus = 'In Progress';
$jobStatus = old('status', $defaultStatus);
$selectedTechnician = old('technician_id', $defaultTechnicianId, false);
$isReferral = $jobStatus === 'Referred to Service Center';
$errors = session('errors') ?? [];
$showOptions = $jobStatus !== $defaultStatus || $selectedTechnician !== $defaultTechnicianId || (float) old('charge', '0') !== 0.0
    || array_intersect_key($errors, array_flip(['status', 'service_center_id', 'technician_id', 'charge']));
$showPhotos = old('photo_description') || isset($errors['job_photos']) || isset($errors['photo_description']);
$deviceControl = 'block min-h-11 w-full min-w-0 scroll-mb-24 scroll-mt-24 rounded-lg border border-slate-300 bg-white px-3 py-2 text-base text-slate-900 aria-[invalid=true]:border-red-500 sm:text-sm';
$labelClass = 'mb-1.5 block text-sm font-medium text-slate-700';
$requiredMark = '<span class="text-red-600" aria-hidden="true">*</span>';
$invalidAttrs = static fn (string $field): string => isset($errors[$field])
    ? 'aria-invalid="true" aria-describedby="create-error-' . esc($field, 'attr') . '"'
    : '';
?>

<div class="mx-auto max-w-5xl">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
        <a href="<?= base_url('dashboard/jobs') ?>" class="inline-flex min-h-11 items-center gap-2 rounded-md text-sm font-medium text-slate-600 hover:text-blue-700">
            <span aria-hidden="true">←</span> Back to Jobs
        </a>
        <p class="text-xs text-slate-500"><span class="text-red-600" aria-hidden="true">*</span> Required fields</p>
    </div>

    <?php if ($error = session('error')): ?>
        <p role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= esc($error) ?></p>
    <?php endif; ?>

    <?php if ($errors): ?>
        <div id="job_create_errors" role="alert" tabindex="-1" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <p class="font-semibold">Check these fields</p>
            <ul class="mt-1 space-y-1">
                <?php foreach ($errors as $field => $message): ?>
                    <li id="create-error-<?= esc($field, 'attr') ?>">
                        <a href="#<?= esc($field, 'attr') ?>" class="underline underline-offset-2"><?= esc($message) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form id="job_create_form" action="<?= base_url('dashboard/jobs/store') ?>" method="POST" enctype="multipart/form-data"
          class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <?= csrf_field() ?>

        <section aria-labelledby="customer_title" class="grid gap-4 px-4 py-5 sm:px-6 md:grid-cols-[9rem_minmax(0,1fr)] md:gap-6 md:py-6">
            <h2 id="customer_title" class="font-semibold text-slate-900">Customer</h2>
            <div class="grid items-start gap-4 sm:grid-cols-2">
                <input type="hidden" name="customer_type" value="walk_in">
                <div class="min-w-0">
                    <label for="walk_in_customer_mobile" class="<?= $labelClass ?>">Mobile number</label>
                    <div class="flex gap-2">
                        <input id="walk_in_customer_mobile" name="walk_in_customer_mobile" type="tel" inputmode="tel"
                               autocomplete="tel" maxlength="20" placeholder="e.g. 9841234567"
                               value="<?= is_string($customerMobile) ? esc($customerMobile, 'attr') : '' ?>" class="<?= $deviceControl ?>"
                               <?= $invalidAttrs('walk_in_customer_mobile') ?>>
                        <button id="check_customer_mobile" type="button" data-url="<?= base_url('dashboard/jobs/customer-lookup') ?>"
                                class="btn btn-outline min-h-11 shrink-0 disabled:opacity-60">Check</button>
                    </div>
                    <p id="customer_lookup_status" role="status" class="mt-1.5 text-sm text-slate-600" hidden></p>
                    <button id="enter_customer_name" type="button" class="mt-1 rounded-md py-2 text-sm font-medium text-blue-700 hover:underline" hidden>
                        Enter name manually
                    </button>
                </div>
                <div id="walk_in_name_field" class="min-w-0">
                    <label for="walk_in_customer_name" class="<?= $labelClass ?>">Customer name
                        <span id="customer_name_required" class="text-red-600" aria-hidden="true" hidden>*</span>
                    </label>
                    <input id="walk_in_customer_name" name="walk_in_customer_name" type="text" list="walk_in_customer_names"
                           autocomplete="name" maxlength="100" value="<?= is_string($customerName) ? esc($customerName, 'attr') : '' ?>"
                           class="<?= $deviceControl ?>" <?= $invalidAttrs('walk_in_customer_name') ?>>
                    <datalist id="walk_in_customer_names"></datalist>
                </div>
            </div>
        </section>

        <section aria-labelledby="device_details_title" class="grid gap-4 border-t border-slate-200 px-4 py-5 sm:px-6 md:grid-cols-[9rem_minmax(0,1fr)] md:gap-6 md:py-6">
            <h2 id="device_details_title" class="font-semibold text-slate-900">Device</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="min-w-0">
                    <label for="device_category" class="<?= $labelClass ?>">Category</label>
                    <div class="flex gap-2">
                        <select id="device_category" name="device_category" class="<?= $deviceControl ?>">
                            <option value="">Select a category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= esc($category, 'attr') ?>" <?= $selectedCategory === $category ? 'selected' : '' ?>><?= esc($category) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button id="add_device_option" type="button" aria-label="Add a category or brand" title="Add a category or brand" aria-haspopup="dialog"
                                class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 text-xl text-blue-700 transition-colors hover:bg-blue-100">
                            <span aria-hidden="true">+</span>
                        </button>
                    </div>
                </div>
                <div class="min-w-0">
                    <label for="brand_id" class="<?= $labelClass ?>">
                        Brand <span id="brand_required" class="text-red-600" aria-hidden="true" hidden>*</span>
                    </label>
                    <select id="brand_id" name="brand_id" class="<?= $deviceControl ?> disabled:bg-slate-50 disabled:text-slate-500" <?= $invalidAttrs('brand_id') ?>>
                        <option value="">Select a brand</option>
                        <?php foreach ($deviceBrands as $brand): ?>
                            <option value="<?= esc($brand['id'], 'attr') ?>" data-category="<?= esc($brand['category'], 'attr') ?>"
                                    <?= (string) $brand['id'] === $selectedBrand && $brand['category'] === $selectedCategory ? 'selected' : '' ?>><?= esc($brand['brand']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="min-w-0">
                    <label for="device_name" class="<?= $labelClass ?>">Device name <?= $requiredMark ?></label>
                    <input type="text" id="device_name" name="device_name" required maxlength="100" pattern=".*\S.*"
                           value="<?= is_string($deviceName) ? esc($deviceName, 'attr') : '' ?>" placeholder="e.g. Galaxy S24 Ultra"
                           class="<?= $deviceControl ?>" <?= $invalidAttrs('device_name') ?>>
                </div>
                <div class="min-w-0">
                    <label for="serial_number" class="<?= $labelClass ?>">IMEI / serial number</label>
                    <input id="serial_number" name="serial_number" type="text" maxlength="100" value="<?= old('serial_number', '', 'attr') ?>"
                           class="<?= $deviceControl ?>" <?= $invalidAttrs('serial_number') ?>>
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <label for="problem" class="<?= $labelClass ?>">Problem description</label>
                    <textarea id="problem" name="problem" rows="2" placeholder="e.g. The device shuts down while charging"
                              class="<?= $deviceControl ?>" <?= $invalidAttrs('problem') ?>><?= old('problem') ?></textarea>
                </div>
            </div>
        </section>

        <section aria-labelledby="job_details_title" class="grid gap-4 border-t border-slate-200 px-4 py-5 sm:px-6 md:grid-cols-[9rem_minmax(0,1fr)] md:gap-6 md:py-6">
            <h2 id="job_details_title" class="font-semibold text-slate-900">Job details</h2>
            <div class="space-y-3">
                <div class="mb-4 max-w-xs">
                    <label for="expected_return_date" class="<?= $labelClass ?>">Expected return date <?= $requiredMark ?></label>
                    <input id="expected_return_date" name="expected_return_date" type="date" required
                           value="<?= old('expected_return_date', $defaultReturnDate, 'attr') ?>" class="<?= $deviceControl ?>" <?= $invalidAttrs('expected_return_date') ?>>
                </div>

                <details class="group rounded-lg border border-slate-200" <?= $showOptions ? 'open' : '' ?>>
                    <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Status, technician and charge
                        <span class="text-slate-500 group-open:rotate-180" aria-hidden="true">⌄</span>
                    </summary>
                    <div class="grid gap-4 border-t border-slate-200 p-3 sm:grid-cols-2 sm:p-4">
                        <div class="min-w-0">
                            <label for="status" class="<?= $labelClass ?>">Initial status <?= $requiredMark ?></label>
                            <select id="status" name="status" required class="<?= $deviceControl ?>" <?= $invalidAttrs('status') ?>>
                                <?php foreach ($jobStatuses as $status): ?>
                                    <option value="<?= esc($status, 'attr') ?>" <?= $jobStatus === $status ? 'selected' : '' ?>><?= esc($status) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div id="service_center_section" class="min-w-0" <?= $isReferral ? '' : 'hidden' ?>>
                            <label for="service_center_id" class="<?= $labelClass ?>">Service center <?= $requiredMark ?></label>
                            <select id="service_center_id" name="service_center_id" class="<?= $deviceControl ?>"
                                    <?= $isReferral ? 'required' : 'disabled' ?> <?= $invalidAttrs('service_center_id') ?>>
                                <option value="">Select a service center</option>
                                <?php foreach ($serviceCenters as $center): ?>
                                    <option value="<?= esc($center['id'], 'attr') ?>" <?= old('service_center_id') == $center['id'] ? 'selected' : '' ?>><?= esc($center['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="min-w-0">
                            <label for="technician_id" class="<?= $labelClass ?>">Technician</label>
                            <select id="technician_id" name="technician_id" class="<?= $deviceControl ?>" <?= $invalidAttrs('technician_id') ?>>
                                <option value="" <?= $selectedTechnician === '' ? 'selected' : '' ?>>Assign later</option>
                                <?php foreach ($technicians as $technician): ?>
                                    <?php $activeJobs = (int) $technician['active_jobs']; ?>
                                    <option value="<?= esc($technician['id'], 'attr') ?>" <?= (string) $technician['id'] === $selectedTechnician ? 'selected' : '' ?>>
                                        <?= esc($technician['full_name']) ?> (<?= $activeJobs ?> active <?= $activeJobs === 1 ? 'job' : 'jobs' ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="min-w-0">
                            <label for="charge" class="<?= $labelClass ?>">Repair charge (NPR)</label>
                            <input id="charge" name="charge" type="number" min="0" step="0.01"
                                   value="<?= old('charge', '0.00', 'attr') ?>" class="<?= $deviceControl ?>" <?= $invalidAttrs('charge') ?>>
                        </div>
                    </div>
                </details>

                <details class="group rounded-lg border border-slate-200" <?= $showPhotos ? 'open' : '' ?>>
                    <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        <span>Add photos <span class="font-normal text-slate-500">(optional)</span></span>
                        <span class="text-slate-500 group-open:rotate-180" aria-hidden="true">⌄</span>
                    </summary>
                    <div class="space-y-4 border-t border-slate-200 p-3 sm:p-4">
                        <div>
                            <label for="job_photos" class="<?= $labelClass ?>">Photos</label>
                            <input id="job_photos" name="job_photos[]" type="file" multiple accept="image/*"
                                   class="<?= $deviceControl ?> text-sm file:mr-2 file:rounded-md file:border-0 file:bg-slate-100 file:px-2 file:py-1 file:font-medium file:text-slate-700"
                                   <?= $invalidAttrs('job_photos') ?>>
                            <p class="mt-1 text-xs text-slate-500">Up to 5 MB per image.</p>
                            <ul id="job_photo_preview" class="mt-3 space-y-2" hidden></ul>
                        </div>
                        <div>
                            <label for="photo_description" class="<?= $labelClass ?>">Photo description</label>
                            <textarea id="photo_description" name="photo_description" rows="2" maxlength="255"
                                      class="<?= $deviceControl ?>" <?= $invalidAttrs('photo_description') ?>><?= old('photo_description') ?></textarea>
                        </div>
                    </div>
                </details>
            </div>
        </section>

        <div class="sticky bottom-0 z-10 flex flex-wrap items-center justify-end gap-2 rounded-b-xl border-t border-slate-200 bg-white p-3 sm:px-6">
            <a href="<?= base_url('dashboard/jobs') ?>" class="btn btn-outline min-h-11">Cancel</a>
            <button type="submit" class="btn min-h-11 flex-1 bg-blue-600 text-white hover:bg-blue-700 sm:flex-none">Create job</button>
        </div>
    </form>
</div>

<dialog id="device_option_dialog" aria-labelledby="device_option_title" aria-describedby="device_option_description"
        class="m-auto w-11/12 max-w-md rounded-xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/40">
    <form id="device_option_form" action="<?= base_url('dashboard/jobs/device-brands') ?>" method="post" class="p-5 sm:p-6">
        <?= csrf_field() ?>
        <div class="mb-5 flex items-start justify-between gap-3">
            <div>
                <h2 id="device_option_title" class="text-lg font-semibold text-slate-900">Add a category or brand</h2>
                <p id="device_option_description" class="mt-1 text-sm text-slate-600">Choose an existing category or type a new one, then enter its brand.</p>
            </div>
            <button type="button" data-close-device-option aria-label="Close" class="rounded-md p-2 text-slate-500 hover:bg-slate-100">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
        </div>
        <div class="space-y-4">
            <div>
                <label for="new_device_category" class="mb-2 block text-sm font-medium text-slate-700">Category</label>
                <input id="new_device_category" name="category" type="text" list="device_category_options" required maxlength="100"
                       pattern=".*\S.*" class="<?= $deviceControl ?>" placeholder="e.g. Tablet">
                <datalist id="device_category_options">
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= esc($category, 'attr') ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div>
                <label for="new_device_brand" class="mb-2 block text-sm font-medium text-slate-700">Brand</label>
                <input id="new_device_brand" name="brand" type="text" required maxlength="100" pattern=".*\S.*"
                       class="<?= $deviceControl ?>" placeholder="e.g. Samsung">
            </div>
        </div>
        <p id="device_option_error" role="alert" class="mt-3 text-sm text-red-600" hidden></p>
        <div class="mt-6 flex flex-wrap justify-end gap-2">
            <button type="button" data-close-device-option class="btn btn-outline h-11">Cancel</button>
            <button type="submit" class="btn h-11 bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-60">Save and select</button>
        </div>
    </form>
</dialog>

<script>
(() => {
    const category = document.getElementById('device_category');
    const brand = document.getElementById('brand_id');
    const brandRequired = document.getElementById('brand_required');
    const brandPlaceholder = brand.options[0];
    const brandOptions = Array.from(brand.options).slice(1);
    const addButton = document.getElementById('add_device_option');
    const dialog = document.getElementById('device_option_dialog');
    const form = document.getElementById('device_option_form');
    const saveButton = form.querySelector('[type="submit"]');
    const error = document.getElementById('device_option_error');
    const categoryOptions = document.getElementById('device_category_options');
    const newCategory = document.getElementById('new_device_category');
    const newBrand = document.getElementById('new_device_brand');
    const sortByLabel = (first, second) => first.text.localeCompare(second.text);

    function showBrands(selectedId = '') {
        const options = brandOptions.filter(option => option.dataset.category === category.value);
        brandPlaceholder.textContent = category.value ? 'Select a brand' : 'Select a category first';
        brand.replaceChildren(brandPlaceholder, ...options);
        brand.value = selectedId;
        brand.disabled = category.value === '';
        brand.required = !brand.disabled;
        brandRequired.hidden = !brand.required;
    }

    showBrands(brand.value);
    category.addEventListener('change', () => showBrands());

    addButton.addEventListener('click', () => {
        newCategory.value = category.value;
        newBrand.value = '';
        error.hidden = true;
        dialog.showModal();
        (category.value ? newBrand : newCategory).focus();
    });

    dialog.querySelectorAll('[data-close-device-option]').forEach(button => {
        button.addEventListener('click', () => {
            if (!saveButton.disabled) dialog.close();
        });
    });
    dialog.addEventListener('cancel', event => {
        if (saveButton.disabled) event.preventDefault();
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (saveButton.disabled) return;

        const failureMessage = 'Could not save the device option. Please try again.';
        saveButton.disabled = true;
        saveButton.textContent = 'Saving…';
        error.hidden = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (response.redirected || response.status === 403) {
                throw new Error('The form session expired. Reload the page before adding a device option.');
            }
            if (!response.headers.get('content-type')?.includes('application/json')) {
                throw new Error(failureMessage);
            }
            const result = await response.json();
            if (result.csrfHash) {
                for (const formId of ['job_create_form', 'device_option_form']) {
                    document.getElementById(formId).elements[<?= json_encode(csrf_token()) ?>].value = result.csrfHash;
                }
            }
            if (!response.ok) throw new Error(result.message || failureMessage);

            const entry = result.deviceBrand;
            if (!Array.from(category.options).some(option => option.value === entry.category)) {
                const categories = Array.from(category.options).slice(1);
                categories.push(new Option(entry.category, entry.category));
                categories.sort(sortByLabel);
                category.replaceChildren(category.options[0], ...categories);
                categoryOptions.append(new Option('', entry.category));
            }
            if (!brandOptions.some(option => option.value === String(entry.id))) {
                const option = new Option(entry.brand, entry.id);
                option.dataset.category = entry.category;
                brandOptions.push(option);
                brandOptions.sort(sortByLabel);
            }

            category.value = entry.category;
            showBrands(String(entry.id));
            dialog.close();
            brand.focus();
        } catch (failure) {
            error.textContent = failure instanceof TypeError ? failureMessage : failure.message;
            error.hidden = false;
        } finally {
            saveButton.disabled = false;
            saveButton.textContent = 'Save and select';
        }
    });
})();

(() => {
    const form = document.getElementById('job_create_form');
    const status = document.getElementById('status');
    const serviceCenterSection = document.getElementById('service_center_section');
    const serviceCenter = document.getElementById('service_center_id');
    const errorSummary = document.getElementById('job_create_errors');

    function showServiceCenter() {
        const needsServiceCenter = status.value === 'Referred to Service Center';
        serviceCenterSection.hidden = serviceCenter.disabled = !needsServiceCenter;
        serviceCenter.required = needsServiceCenter;
    }

    status.addEventListener('change', showServiceCenter);
    showServiceCenter();

    form.addEventListener('invalid', event => {
        const details = event.target.closest('details');
        if (details) details.open = true;
    }, true);

    if (errorSummary) {
        errorSummary.focus();
        errorSummary.addEventListener('click', event => {
            const link = event.target.closest('a');
            if (!link) return;
            const target = document.getElementById(link.hash.slice(1));
            if (!target) return;

            event.preventDefault();
            const details = target.closest('details');
            if (details) details.open = true;
            target.focus();
        });
    }
})();

(() => {
    const mobile = document.getElementById('walk_in_customer_mobile');
    const name = document.getElementById('walk_in_customer_name');
    const nameField = document.getElementById('walk_in_name_field');
    const requiredMark = document.getElementById('customer_name_required');
    const suggestions = document.getElementById('walk_in_customer_names');
    const checkButton = document.getElementById('check_customer_mobile');
    const manualButton = document.getElementById('enter_customer_name');
    const message = document.getElementById('customer_lookup_status');
    let request = null;
    let filledName = null;

    function updateNameRequirement() {
        name.required = !nameField.hidden && mobile.value.trim() !== '';
        requiredMark.hidden = !name.required;
    }

    function showName() {
        nameField.hidden = false;
        manualButton.hidden = true;
        updateNameRequirement();
        name.focus();
    }

    function showMessage(text) {
        message.textContent = text;
        message.hidden = text === '';
    }

    nameField.hidden = !name.value && !mobile.value && !name.hasAttribute('aria-invalid');
    manualButton.hidden = !nameField.hidden;
    updateNameRequirement();
    manualButton.addEventListener('click', showName);

    mobile.addEventListener('input', () => {
        request?.abort();
        request = null;
        checkButton.disabled = false;
        if (name.value === filledName) name.value = '';
        filledName = null;
        suggestions.replaceChildren();
        showMessage('');
        updateNameRequirement();
    });

    async function checkMobile() {
        if (request) return;
        const number = mobile.value.trim();
        if (!number) {
            showMessage('Enter a mobile number to check.');
            mobile.focus();
            return;
        }

        const lookup = new AbortController();
        request = lookup;
        checkButton.disabled = true;
        showMessage('Checking…');

        try {
            const response = await fetch(checkButton.dataset.url, {
                method: 'POST',
                body: new URLSearchParams({mobile: number}),
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    [<?= json_encode(csrf_header()) ?>]: document.getElementById('job_create_form').elements[<?= json_encode(csrf_token()) ?>].value
                },
                signal: lookup.signal
            });
            const result = await response.json();
            if (request !== lookup) return;

            if (!response.ok) {
                showMessage(result.message);
                mobile.focus();
                return;
            }

            const names = result.names;
            suggestions.replaceChildren(...names.map(value => new Option(value, value)));
            if (names.length && (!name.value || name.value === filledName)) {
                filledName = names[0];
                name.value = filledName;
            }

            showMessage(names.length > 1
                ? 'Multiple names found. Confirm or choose the customer name.'
                : names.length === 1
                    ? 'Name found in past jobs. You can edit it.'
                    : 'No name found. Enter the customer name to add it to this job.');
            showName();
        } catch {
            if (request !== lookup) return;
            showMessage('Could not check this number. You can retry or enter the name.');
            showName();
        } finally {
            if (request === lookup) {
                request = null;
                checkButton.disabled = false;
            }
        }
    }

    checkButton.addEventListener('click', checkMobile);
    mobile.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.isComposing) {
            event.preventDefault();
            checkMobile();
        }
    });
})();

(() => {
    const input = document.getElementById('job_photos');
    const preview = document.getElementById('job_photo_preview');
    let previewUrls = [];

    function showPhotos() {
        previewUrls.forEach(url => URL.revokeObjectURL(url));
        previewUrls = [];
        preview.replaceChildren();
        preview.hidden = input.files.length === 0;

        Array.from(input.files).forEach((file, index) => {
            const item = document.createElement('li');
            item.className = 'flex min-w-0 items-center gap-3 rounded-lg border border-slate-200 px-2';
            if (file.type.startsWith('image/')) {
                const thumbnail = document.createElement('img');
                thumbnail.src = URL.createObjectURL(file);
                thumbnail.alt = '';
                thumbnail.className = 'h-9 w-9 shrink-0 rounded object-cover';
                previewUrls.push(thumbnail.src);
                item.append(thumbnail);
            }

            const name = document.createElement('span');
            name.className = 'min-w-0 flex-1 break-all py-2 text-sm text-slate-700';
            name.textContent = file.name;

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'min-h-11 shrink-0 rounded-md px-2 text-sm font-medium text-slate-600 hover:text-red-700';
            remove.textContent = 'Remove';
            remove.setAttribute('aria-label', 'Remove ' + file.name);
            remove.addEventListener('click', () => {
                const remaining = new DataTransfer();
                Array.from(input.files).forEach((file, fileIndex) => {
                    if (fileIndex !== index) remaining.items.add(file);
                });
                input.files = remaining.files;
                showPhotos();
                const next = preview.children[index] || preview.lastElementChild;
                (next?.querySelector('button') || input).focus();
            });

            item.append(name, remove);
            preview.append(item);
        });
    }

    input.addEventListener('change', showPhotos);
})();
</script>

<?= $this->endSection() ?>
