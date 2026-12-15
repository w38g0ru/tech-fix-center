<?php

namespace App\Models;

use CodeIgniter\Model;

class ReferredModel extends Model
{
    protected $table = 'referred';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'job_id', 'customer_name', 'customer_phone', 'device_name', 'problem_description',
        'referred_to', 'service_center_id', 'referral_type', 'courier_number', 'status',
        'sent_at', 'received_at', 'created_at'
    ];

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = '';
    protected $deletedField = '';

    // Validation
    protected $validationRules = [
            'customer_name' => [
            'label' => 'Customer Name',
                'rules' => 'permit_empty|min_length[2]|max_length[100]'
        ],
        'customer_phone' => [
            'label' => 'Customer Phone',
            'rules' => 'permit_empty|min_length[10]|max_length[20]'
        ],
        'device_name' => [
            'label' => 'Device Name',
            'rules' => 'permit_empty|max_length[100]'
        ],
        'problem_description' => [
            'label' => 'Problem Description',
            'rules' => 'permit_empty'
        ],
        'referred_to' => [
            'label' => 'Referred To',
            'rules' => 'permit_empty|max_length[100]'
        ],
        'service_center_id' => [
            'label' => 'Service Center',
            'rules' => 'permit_empty|is_natural_no_zero'
        ],
        'status' => [
            'label' => 'Status',
                'rules' => 'required|max_length[50]'
        ]
    ];

    protected $validationMessages = [
        'customer_name' => [
            'required' => 'Customer name is required',
            'min_length' => 'Customer name must be at least 2 characters long',
            'max_length' => 'Customer name cannot exceed 100 characters'
        ],
        'customer_phone' => [
            'min_length' => 'Phone number must be at least 10 digits',
            'max_length' => 'Phone number cannot exceed 20 characters'
        ],
        'device_name' => [
            'max_length' => 'Device name cannot exceed 100 characters'
        ],
        'referred_to' => [
            'max_length' => 'Referred to field cannot exceed 100 characters'
        ],
        'service_center_id' => [
            'is_natural_no_zero' => 'Please select a valid service center'
        ],
        'status' => [
            'required' => 'Status is required',
            'in_list' => 'Status must be Pending, Dispatched, or Completed'
        ]
    ];

    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert = [];
    protected $afterInsert = [];
    protected $beforeUpdate = [];
    protected $afterUpdate = [];
    protected $beforeFind = [];
    protected $afterFind = [];
    protected $beforeDelete = [];
    protected $afterDelete = [];

    public function getWithJobDetails(?string $status = null): array
    {
        $builder = $this->select("referred.*, jobs.id AS linked_job_id,
                COALESCE(jobs.walk_in_customer_name, users.name, referred.customer_name) AS display_customer_name,
                COALESCE(jobs.device_name, referred.device_name) AS display_device_name,
                COALESCE(jobs.problem, referred.problem_description) AS display_problem,
                service_centers.name AS service_center_name")
            ->join('jobs', 'jobs.id = referred.job_id', 'left')
            ->join('users', 'users.id = jobs.user_id', 'left')
            ->join('service_centers', 'service_centers.id = referred.service_center_id', 'left')
            ->orderBy('referred.created_at', 'DESC');

        if ($status !== null && $status !== '') {
            $builder->where('referred.status', $status);
        }

        return $builder->findAll();
    }

    public function markCompanyReceived(int $id): bool
    {
        return (bool) $this->where('id', $id)
            ->where('referral_type', 'Company')
            ->where('status', 'Sent to Company Service')
            ->set(['status' => 'Received from Company Service Centre', 'received_at' => date('Y-m-d H:i:s')])
            ->update();
    }

    /**
     * Get referral workflow information grouped by service center.
     * This uses the existing referred, jobs, users, and service_centers tables.
     */
    public function getServiceCenterWorkflow(): array
    {
        $rows = $this->select("referred.service_center_id, referred.id AS referral_id,
                referred.job_id, referred.referral_type, referred.courier_number,
                referred.status, referred.sent_at, referred.received_at,
                referred.created_at, jobs.walk_in_customer_name,
                users.name AS user_customer_name, jobs.device_name,
                referred.customer_name, referred.sent_at AS workflow_sent_at")
            ->join('jobs', 'jobs.id = referred.job_id', 'left')
            ->join('users', 'users.id = jobs.user_id', 'left')
            ->whereIn('referred.status', [
                'Sent to Local Partner',
                'Sent to Company Service',
                'Received from Company Service Centre'
            ])
            ->orderBy('referred.sent_at', 'DESC')
            ->orderBy('referred.created_at', 'DESC')
            ->findAll();

        $workflow = [];
        foreach ($rows as $row) {
            $centerId = (int) $row['service_center_id'];
            if (!isset($workflow[$centerId])) {
                $workflow[$centerId] = [
                    'active_count' => 0,
                    'local_count' => 0,
                    'company_count' => 0,
                    'latest_sent_at' => null,
                    'overdue_count' => 0,
                    'items' => []
                ];
            }

            $isActive = in_array($row['status'], [
                'Sent to Local Partner', 'Sent to Company Service'
            ], true);
            $sentAt = $row['sent_at'] ?: $row['created_at'];
            $daysWaiting = $isActive && $sentAt
                ? max(0, (int) floor((time() - strtotime($sentAt)) / 86400))
                : 0;

            if ($isActive) {
                $workflow[$centerId]['active_count']++;
                if ($row['status'] === 'Sent to Local Partner') {
                    $workflow[$centerId]['local_count']++;
                } else {
                    $workflow[$centerId]['company_count']++;
                }
                if ($daysWaiting > 7) {
                    $workflow[$centerId]['overdue_count']++;
                }
            }

            if ($row['sent_at'] && (!$workflow[$centerId]['latest_sent_at'] || $row['sent_at'] > $workflow[$centerId]['latest_sent_at'])) {
                $workflow[$centerId]['latest_sent_at'] = $row['sent_at'];
            }

            $row['display_customer_name'] = $row['walk_in_customer_name']
                ?: ($row['user_customer_name'] ?: $row['customer_name']);
            $row['days_waiting'] = $daysWaiting;
            $workflow[$centerId]['items'][] = $row;
        }

        return $workflow;
    }

    /**
     * Get referred items with photo count
     */
    public function getReferredWithPhotos($perPage = null)
    {
        $builder = $this->select('referred.*, COUNT(photos.id) as photo_count')
                    ->join('photos', 'photos.referred_id = referred.id', 'left')
                    ->groupBy('referred.id')
                    ->orderBy('referred.created_at', 'DESC');

        if ($perPage !== null) {
            return $builder->paginate($perPage);
        }

        return $builder->findAll();
    }

    /**
     * Search referred items
     */
    public function searchReferred($search, $perPage = null)
    {
        $builder = $this->like('customer_name', $search)
                    ->orLike('customer_phone', $search)
                    ->orLike('device_name', $search)
                    ->orderBy('created_at', 'DESC');

        if ($perPage !== null) {
            return $builder->paginate($perPage);
        }

        return $builder->findAll();
    }

    /**
     * Get referred items by status
     */
    public function getReferredByStatus($status, $perPage = null)
    {
        $builder = $this->where('status', $status)
                    ->orderBy('created_at', 'DESC');

        if ($perPage !== null) {
            return $builder->paginate($perPage);
        }

        return $builder->findAll();
    }

    /**
     * Get referred statistics
     */
    public function getReferredStats()
    {
        $total = $this->countAll();
        $pending = $this->where('status', 'Pending')->countAllResults();
        $dispatched = $this->where('status', 'Dispatched')->countAllResults();
        $completed = $this->where('status', 'Completed')->countAllResults();
        
        return [
            'total' => $total,
            'pending' => $pending,
            'dispatched' => $dispatched,
            'completed' => $completed
        ];
    }
}
