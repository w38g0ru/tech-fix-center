<?php

namespace App\Controllers;

use App\Models\JobModel;
use App\Models\UserModel;
use App\Models\AdminUserModel;
use App\Models\DeviceBrandModel;
use App\Models\PhotoModel;
use App\Models\ServiceCenterModel;
use App\Models\ReferredModel;
use App\Libraries\SmsService;
use CodeIgniter\I18n\Time;

class Jobs extends BaseController
{
    protected $jobModel;
    protected $userModel;
    protected $adminUserModel;
    protected $photoModel;
    protected $serviceCenterModel;
    protected $referredModel;
    protected $smsService;

    public function __construct()
    {
        $this->jobModel = new JobModel();
        $this->userModel = new UserModel();
        $this->adminUserModel = new AdminUserModel();
        $this->photoModel = new PhotoModel();
        $this->serviceCenterModel = new ServiceCenterModel();
        $this->referredModel = new ReferredModel();
        $this->smsService = new SmsService();

        // Load auth helper
        helper('auth');
    }

    public function index()
    {
        // Check if user is logged in
        if (!isLoggedIn()) {
            return redirect()->to('/auth/login');
        }

        $search = $this->request->getGet('search');
        $status = $this->request->getGet('status');
        $perPage = 20; // Items per page

        // Get user role for role-based functionality
        $userRole = session('role');
        $isAdmin = ($userRole === 'admin');

        if ($search && $status) {
            $jobs = $this->jobModel->searchJobsWithStatus($search, $status, $perPage);
        } elseif ($search) {
            $jobs = $this->jobModel->searchJobs($search, $perPage);
        } elseif ($status) {
            $jobs = $this->jobModel->getJobsByStatus($status, $perPage);
        } else {
            $jobs = $this->jobModel->getJobsWithDetails($perPage);
        }

        $statsEnd = new \DateTimeImmutable();
        $statsStart = $statsEnd->modify('-30 days');

        $data = [
            'title' => 'Jobs',
            'jobs' => $jobs,
            'search' => $search,
            'status' => $status,
            'userRole' => $userRole,
            'isAdmin' => $isAdmin,
            'jobStats' => $this->jobModel->getJobStats(
                $statsStart->format('Y-m-d H:i:s'),
                $statsEnd->format('Y-m-d H:i:s')
            ),
            'pager' => $this->jobModel->pager
        ];

        return view('dashboard/jobs/index', $data);
    }

    public function create()
    {
        $technicians = $this->adminUserModel->getAvailableTechnicians();
        $defaultTechnician = null;
        foreach ($technicians as $technician) {
            if ($defaultTechnician === null || $technician['active_jobs'] > $defaultTechnician['active_jobs']) {
                $defaultTechnician = $technician;
            }
        }

        $data = [
            'title' => 'Create New Job',
            'defaultReturnDate' => Time::now(config('App')->appTimezone)->addDays(1)->format('Y-m-d'),
            'defaultTechnicianId' => (string) ($defaultTechnician['id'] ?? ''),
            'technicians' => $technicians,
            'serviceCenters' => $this->serviceCenterModel->getActiveServiceCenters(),
            'jobStatuses' => $this->jobModel->getJobStatuses(),
            'deviceBrands' => model(DeviceBrandModel::class)->orderBy('category')->orderBy('brand')->findAll(),
        ];

        return view('dashboard/jobs/create', $data);
    }

    public function lookupWalkInCustomer()
    {
        $response = $this->response->setHeader('Cache-Control', 'no-store');
        $mobile = $this->normalizeWalkInMobile($this->request->getPost('mobile'));

        if ($mobile === null) {
            return $response->setStatusCode(422)->setJSON(['message' => 'Enter a valid mobile number.']);
        }

        return $response->setJSON(['names' => $this->jobModel->getWalkInNamesByMobile($mobile)]);
    }

    private function normalizeWalkInMobile($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);
        if (!preg_match('/^\+?[0-9 ().-]+$/D', $value)) {
            return null;
        }

        $digits = str_replace([' ', '-', '.', '(', ')', '+'], '', $value);
        if (!ctype_digit($digits) || strlen($digits) < 8 || strlen($digits) > 15) {
            return null;
        }

        return strlen($digits) === 13 && str_starts_with($digits, '977') ? substr($digits, 3) : $digits;
    }

    public function storeDeviceBrand()
    {
        $deviceBrandModel = model(DeviceBrandModel::class);
        $entry = [];
        foreach (['category', 'brand'] as $field) {
            $value = $this->request->getPost($field);
            $entry[$field] = is_string($value) ? trim($value) : '';
        }

        if (!$deviceBrandModel->validate($entry)) {
            return $this->response->setStatusCode(422)->setJSON([
                'message' => implode(' ', $deviceBrandModel->errors()),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $deviceBrand = $deviceBrandModel->findOrCreate($entry);
        if ($deviceBrand === null) {
            return $this->response->setStatusCode(500)->setJSON([
                'message' => 'Could not add the device option. Please try again.',
                'csrfHash' => csrf_hash(),
            ]);
        }

        return $this->response->setJSON(['deviceBrand' => $deviceBrand, 'csrfHash' => csrf_hash()]);
    }

    public function store()
    {
        // Get customer type and validate
        $customerType = $this->request->getPost('customer_type');
        $userId = $this->request->getPost('user_id') ?: null;
        $walkInCustomerName = $this->request->getPost('walk_in_customer_name');
        $walkInCustomerMobile = $this->request->getPost('walk_in_customer_mobile');

        // Validate customer type selection
        if (!in_array($customerType, ['walk_in', 'existing'], true)) {
            return redirect()->back()->withInput()->with('errors', ['customer_type' => 'Choose a customer type.']);
        }

        // Validate based on customer type
        if ($customerType === 'existing' && empty($userId)) {
            return redirect()->back()->withInput()->with('errors', ['user_id' => 'Choose an existing customer.']);
        }

        // For walk-in customers, clear user_id to avoid conflicts
        if ($customerType === 'walk_in') {
            $userId = null;
            $walkInCustomerName = is_string($walkInCustomerName) ? trim($walkInCustomerName) : '';
            if (is_string($walkInCustomerMobile)) {
                $walkInCustomerMobile = trim($walkInCustomerMobile);
            }
            if ($walkInCustomerMobile !== null && $walkInCustomerMobile !== '') {
                $walkInCustomerMobile = $this->normalizeWalkInMobile($walkInCustomerMobile);
                if ($walkInCustomerMobile === null) {
                    return redirect()->back()->withInput()->with('errors', ['walk_in_customer_mobile' => 'Enter a valid mobile number.']);
                }
                if ($walkInCustomerName === '') {
                    $names = $this->jobModel->getWalkInNamesByMobile($walkInCustomerMobile);
                    if (count($names) !== 1) {
                        return redirect()->back()->withInput()->with('errors', ['walk_in_customer_name' => 'Enter or confirm the customer name for this mobile number.']);
                    }
                    $walkInCustomerName = $names[0];
                }
            }
        }

        $deviceName = $this->request->getPost('device_name');
        if (!is_string($deviceName) || trim($deviceName) === '') {
            return redirect()->back()->withInput()->with('errors', ['device_name' => 'Enter a device name.']);
        }

        $category = $this->request->getPost('device_category') ?? '';
        $brandId = $this->request->getPost('brand_id') ?? '';
        $brand = null;
        if ($category !== '' || $brandId !== '') {
            $brand = is_string($category) && is_string($brandId) && ctype_digit($brandId)
                ? model(DeviceBrandModel::class)->find($brandId)
                : null;
            if ($brand === null || $brand['category'] !== $category) {
                return redirect()->back()->withInput()->with('errors', ['brand_id' => 'Choose a brand for the selected category.']);
            }
        }

        // Prepare job data for model validation
        $jobData = [
            'user_id' => $userId,
            'walk_in_customer_name' => $walkInCustomerName ?? '',
            'walk_in_customer_mobile' => $walkInCustomerMobile,
            'device_name' => trim($deviceName),
            'brand_id' => $brand['id'] ?? null,
            'serial_number' => $this->request->getPost('serial_number'),
            'problem' => $this->request->getPost('problem'),
            'technician_id' => $this->request->getPost('technician_id') ?: null,
            'status' => $this->request->getPost('status'),
            'charge' => $this->request->getPost('charge') ?: null,
            'service_center_id' => $this->request->getPost('service_center_id') ?: null,
            'expected_return_date' => $this->request->getPost('expected_return_date') ?: null
        ];

        // Additional validation for service center when status is "Referred to Service Center"
        if ($jobData['status'] === 'Referred to Service Center' && empty($jobData['service_center_id'])) {
            return redirect()->back()->withInput()->with('errors', ['service_center_id' => 'Choose a service center for this referral.']);
        }

        // Validate using JobModel
        if (!$this->jobModel->validate($jobData)) {
            return redirect()->back()->withInput()->with('errors', $this->jobModel->errors());
        }

        // Additional validation for file uploads
        $fileRules = [
            'photo_description' => 'permit_empty|max_length[255]',
            'job_photos' => 'permit_empty|max_size[job_photos,5120]|is_image[job_photos]'
        ];

        if (!$this->validate($fileRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // Create the job first (use already validated data)
        $jobData['charge'] = $jobData['charge'] ?: 0.00;

        $jobId = $this->jobModel->insert($jobData);

        if (!$jobId) {
            return redirect()->back()->withInput()->with('error', 'Failed to create job.');
        }

        // Handle photo uploads if any
        $uploadedFiles = $this->request->getFiles();
        $photoDescription = $this->request->getPost('photo_description');
        $uploadedCount = 0;
        $photoErrors = [];

        if (!empty($uploadedFiles['job_photos'])) {
            // Create upload directory if it doesn't exist
            $uploadPath = WRITEPATH . 'uploads/photos/';
            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }

            foreach ($uploadedFiles['job_photos'] as $file) {
                if ($file->isValid() && !$file->hasMoved()) {
                    // Generate unique filename
                    $newName = $file->getRandomName();

                    try {
                        // Move file to upload directory
                        if ($file->move($uploadPath, $newName)) {
                            // Save to database
                            $photoData = [
                                'job_id' => $jobId,
                                'referred_id' => null,
                                'photo_type' => 'Job',
                                'file_name' => $newName,
                                'description' => $photoDescription,
                                'uploaded_at' => date('Y-m-d H:i:s')
                            ];

                            if ($this->photoModel->insert($photoData)) {
                                $uploadedCount++;
                            } else {
                                $photoErrors[] = "Failed to save photo record for {$file->getName()}";
                                // Delete the uploaded file if database insert failed
                                unlink($uploadPath . $newName);
                            }
                        } else {
                            $photoErrors[] = "Failed to upload {$file->getName()}";
                        }
                    } catch (\Exception $e) {
                        $photoErrors[] = "Error uploading {$file->getName()}: " . $e->getMessage();
                    }
                }
            }
        }

        // SMS notification to admin disabled
        // $this->sendJobCreationSmsToAdmin($jobId, $jobData);

        // Log activity (temporarily disabled to debug)
        // try {
        //     log_post_activity(session('user_id'), "Created new job (ID: {$jobId}) for " .
        //         ($jobData['user_id'] ? 'registered customer' : 'walk-in customer'));
        // } catch (\Exception $e) {
        //     log_message('error', 'Failed to log job creation activity: ' . $e->getMessage());
        // }

        // Prepare success message
        $message = 'Job created successfully!';
        if ($uploadedCount > 0) {
            $message .= " {$uploadedCount} photoproof(s) uploaded.";
        }
        if (!empty($photoErrors)) {
            $message .= " Photo upload issues: " . implode(', ', $photoErrors);
        }

        return redirect()->to('/dashboard/jobs')->with('success', $message);
    }

    public function view($id)
    {
        $job = $this->jobModel->getJobWithDetails($id);
        
        if (!$job) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Job not found');
        }

        $data = [
            'title' => 'Job Details',
            'job' => $job,
            'serviceCenters' => $this->serviceCenterModel->getActiveServiceCenters(),
            'referrals' => $this->referredModel->where('job_id', $id)->orderBy('created_at', 'DESC')->findAll()
        ];

        return view('dashboard/jobs/view', $data);
    }

    public function edit($id)
    {
        $job = $this->jobModel->find($id);

        if (!$job) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Job not found');
        }

        $data = [
            'title' => 'Edit Job',
            'job' => $job,
            'users' => $this->userModel->findAll(),
            'technicians' => $this->adminUserModel->getAvailableTechnicians(),
            'serviceCenters' => $this->serviceCenterModel->getActiveServiceCenters(),
            'jobStatuses' => $this->jobModel->getJobStatuses(),
            'dispatchTypes' => $this->jobModel->getDispatchTypes()
        ];

        return view('dashboard/jobs/edit', $data);
    }

    public function update($id)
    {
        $job = $this->jobModel->find($id);
        
        if (!$job) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Job not found');
        }

        // Get customer type and validate
        $customerType = $this->request->getPost('customer_type');
        $userId = $this->request->getPost('user_id') ?: null;
        $walkInCustomerName = $this->request->getPost('walk_in_customer_name');
        $walkInCustomerMobile = $this->request->getPost('walk_in_customer_mobile');

        // Validate customer type selection
        if (empty($customerType)) {
            return redirect()->back()->withInput()->with('error', 'Please select a customer type.');
        }

        // Validate based on customer type
        if ($customerType === 'existing' && empty($userId)) {
            return redirect()->back()->withInput()->with('error', 'Please select an existing customer.');
        }

        // For walk-in customers, clear user_id to avoid conflicts
        if ($customerType === 'walk_in') {
            $userId = null;
        }

        // Prepare job data for model validation
        $jobData = [
            'user_id' => $userId,
            'walk_in_customer_name' => $walkInCustomerName,
            'walk_in_customer_mobile' => $walkInCustomerMobile,
            'device_name' => $this->request->getPost('device_name'),
            'serial_number' => $this->request->getPost('serial_number'),
            'problem' => $this->request->getPost('problem'),
            'technician_id' => $this->request->getPost('technician_id') ?: null,
            'status' => $this->request->getPost('status'),
            'charge' => $this->request->getPost('charge') ?: null,
            'service_center_id' => $this->request->getPost('service_center_id') ?: null,
            'expected_return_date' => $this->request->getPost('expected_return_date') ?: null
        ];

        // Additional validation for service center when status is "Referred to Service Center"
        if ($jobData['status'] === 'Referred to Service Center' && empty($jobData['service_center_id'])) {
            return redirect()->back()->withInput()->with('error', 'Service center is required when status is "Referred to Service Center".');
        }

        // Validate using JobModel
        if (!$this->jobModel->validate($jobData)) {
            return redirect()->back()->withInput()->with('errors', $this->jobModel->errors());
        }

        // Store old status for comparison
        $oldStatus = $job['status'];

        if ($this->jobModel->update($id, $jobData)) {
            // Send SMS if status changed to "Ready to Dispatch to Customer"
            if ($jobData['status'] === 'Ready to Dispatch to Customer' && $oldStatus !== 'Ready to Dispatch to Customer') {
                $this->sendReadyForDeliverySmsToCustomer($id, $jobData);
            }

            return redirect()->to('/dashboard/jobs')->with('success', 'Job updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update job.');
        }
    }

    public function delete($id)
    {
        // Check if user can delete jobs
        if (!canDeleteJob()) {
            return redirect()->to('/dashboard/jobs')->with('error', 'You do not have permission to delete jobs.');
        }

        $job = $this->jobModel->find($id);

        if (!$job) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Job not found');
        }

        if ($this->jobModel->delete($id)) {
            return redirect()->to('/dashboard/jobs')->with('success', 'Job deleted successfully!');
        } else {
            return redirect()->to('/dashboard/jobs')->with('error', 'Failed to delete job.');
        }
    }

    public function updateStatus($id)
    {
        $job = $this->jobModel->find($id);
        
        if (!$job) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Job not found');
        }

        $status = $this->request->getPost('status');

        // Updated valid statuses to include all possible statuses
        $validStatuses = [
            'Pending', 'In Progress', 'Parts Pending',
            'Referred to Service Center', 'Ready to Dispatch to Customer',
            'Returned', 'Completed'
        ];

        if (!in_array($status, $validStatuses)) {
            return redirect()->back()->with('error', 'Invalid status.');
        }

        // Store old status for comparison
        $oldStatus = $job['status'];

        if ($this->jobModel->update($id, ['status' => $status])) {
            // Send SMS if status changed to "Ready to Dispatch to Customer"
            if ($status === 'Ready to Dispatch to Customer' && $oldStatus !== 'Ready to Dispatch to Customer') {
                $this->sendReadyForDeliverySmsToCustomer($id, $job);
            }

            return redirect()->back()->with('success', 'Job status updated successfully!');
        } else {
            return redirect()->back()->with('error', 'Failed to update job status.');
        }
    }

    public function referToServiceCenter(int $id)
    {
        $job = $this->jobModel->find($id);
        if (!$job) return $this->response->setJSON(['success' => false, 'message' => 'Job not found.'])->setStatusCode(404);

        $type = $this->request->getPost('referral_type');
        $centerId = (int) $this->request->getPost('service_center_id');
        $status = $type === 'Local' ? 'Sent to Local Partner' : 'Sent to Company Service';
        $courier = trim((string) $this->request->getPost('courier_number'));
        $validStatuses = ['Sent to Local Partner', 'Sent to Company Service', 'Received from Company Service Centre'];

        if (!in_array($type, ['Local', 'Company'], true) || !$centerId || !in_array($status, $validStatuses, true)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Please complete the referral fields.'])->setStatusCode(422);
        }
        if ($type === 'Company' && $courier === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'Courier number is required for company referrals.'])->setStatusCode(422);
        }
        if (!$this->serviceCenterModel->where('id', $centerId)->where('status', 'Active')->first()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid service center.'])->setStatusCode(422);
        }

        $now = date('Y-m-d H:i:s');
        $db = db_connect();
        $db->transStart();
        $this->jobModel->update($id, ['status' => 'Referred to Service Center', 'service_center_id' => $centerId, 'dispatch_type' => 'Service Center', 'dispatch_date' => date('Y-m-d')]);
        $referralId = $this->referredModel->insert([
            'job_id' => $id, 'referral_type' => $type, 'service_center_id' => $centerId,
            'courier_number' => $type === 'Company' ? $courier : null, 'status' => $status,
            'sent_at' => in_array($status, ['Sent to Local Partner', 'Sent to Company Service'], true) ? $now : null,
            'received_at' => $status === 'Received from Company Service Centre' ? $now : null,
            'created_at' => $now
        ]);
        $db->transComplete();

        if (!$db->transStatus() || !$referralId) return $this->response->setJSON(['success' => false, 'message' => 'Could not save referral.'])->setStatusCode(500);
        return $this->response->setJSON(['success' => true, 'message' => 'Job referred successfully.']);
    }



    /**
     * Send SMS notification to customer when job status changes to "Ready to Dispatch to Customer"
     *
     * @param int $jobId
     * @param array $jobData
     * @return void
     */
    private function sendReadyForDeliverySmsToCustomer($jobId, $jobData)
    {
        try {
            $customerPhone = null;

            // Get customer phone number
            if (!empty($jobData['user_id'])) {
                // Registered customer
                $customer = $this->userModel->find($jobData['user_id']);
                $customerPhone = $customer['mobile_number'] ?? null;
            } elseif (!empty($jobData['walk_in_customer_mobile'])) {
                // Walk-in customer
                $customerPhone = $jobData['walk_in_customer_mobile'];
            }

            if (empty($customerPhone)) {
                log_message('info', "No customer phone number found for ready-for-delivery SMS for job #{$jobId}");
                return;
            }

            // Compose SMS message
            $message = "Your service is ready for pickup at Infotech Suppliers & Traders, Gaighat. Please collect it at your convenience.–";

            $result = $this->smsService->send($customerPhone, $message);

            if ($result['status']) {
                log_message('info', "Ready-for-delivery SMS sent successfully to customer for job #{$jobId}");
            } else {
                log_message('error', "Failed to send ready-for-delivery SMS to customer for job #{$jobId}: " . ($result['message'] ?? 'Unknown error'));
            }

        } catch (\Exception $e) {
            log_message('error', "Exception sending ready-for-delivery SMS for job #{$jobId}: " . $e->getMessage());
        }
    }
}
