<?php

namespace App\Controllers;

use App\Models\JobModel;
use App\Models\UserModel;
use App\Services\ReportAnalytics;
use InvalidArgumentException;

class Reports extends BaseController
{
    protected $jobModel;
    protected $userModel;

    public function __construct()
    {
        $this->jobModel = new JobModel();
        $this->userModel = new UserModel();

        // Load auth helper
        helper('auth');
    }

    public function index()
    {
        // Check if user is logged in
        if (!isLoggedIn()) {
            return redirect()->to('/auth/login');
        }

        try {
            $report = (new ReportAnalytics())->build([
                'period' => $this->request->getGet('period'),
                'start_date' => $this->request->getGet('start_date'),
                'end_date' => $this->request->getGet('end_date')
            ]);
        } catch (InvalidArgumentException $e) {
            return redirect()->to('/dashboard/reports')->with('error', $e->getMessage());
        }

        return view('dashboard/reports/index', [
            'title' => 'Reports & Analytics',
            'report' => $report
        ]);
    }

    public function export()
    {
        // Check if user is logged in
        if (!isLoggedIn()) {
            return redirect()->to('/auth/login');
        }

        $type = $this->request->getGet('type') ?: 'jobs';
        $format = $this->request->getGet('format') ?: 'csv';
        $startDate = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate = $this->request->getGet('end_date') ?: date('Y-m-t');

        switch ($type) {
            case 'jobs':
                return $this->exportJobs($format, $startDate, $endDate);
            case 'customers':
                return $this->exportCustomers($format, $startDate, $endDate);
            default:
                return redirect()->back()->with('error', 'Invalid export type');
        }
    }

    private function exportJobs($format, $startDate, $endDate)
    {
        $jobs = $this->jobModel->select('jobs.*, users.name as customer_name')
                              ->join('users', 'users.id = jobs.user_id', 'left')
                              ->where('jobs.created_at >=', $startDate)
                              ->where('jobs.created_at <=', $endDate . ' 23:59:59')
                              ->findAll();

        if ($format === 'csv') {
            $filename = 'jobs_report_' . date('Y-m-d') . '.csv';

            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="' . $filename . '"');

            $output = fopen('php://output', 'w');

            // CSV headers
            fputcsv($output, ['ID', 'Customer', 'Walk-in Customer', 'Device', 'Problem', 'Status', 'Charge', 'Created Date']);

            foreach ($jobs as $job) {
                $customerName = $job['customer_name'] ?: $job['walk_in_customer_name'];
                fputcsv($output, [
                    $job['id'],
                    $customerName,
                    $job['walk_in_customer_name'],
                    $job['device_name'],
                    $job['problem'],
                    $job['status'],
                    $job['charge'],
                    $job['created_at']
                ]);
            }

            fclose($output);
            exit;
        }

        return redirect()->back()->with('error', 'Export format not supported');
    }

    private function exportCustomers($format, $startDate, $endDate)
    {
        $customers = $this->userModel->where('created_at >=', $startDate)
                                   ->where('created_at <=', $endDate . ' 23:59:59')
                                   ->findAll();

        if ($format === 'csv') {
            $filename = 'customers_report_' . date('Y-m-d') . '.csv';

            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="' . $filename . '"');

            $output = fopen('php://output', 'w');

            fputcsv($output, ['ID', 'Name', 'Mobile Number', 'User Type', 'Created Date']);

            foreach ($customers as $customer) {
                fputcsv($output, [
                    $customer['id'],
                    $customer['name'],
                    $customer['mobile_number'],
                    $customer['user_type'],
                    $customer['created_at']
                ]);
            }

            fclose($output);
            exit;
        }

        return redirect()->back()->with('error', 'Export format not supported');
    }

}
