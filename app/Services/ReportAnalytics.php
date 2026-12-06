<?php

namespace App\Services;

use CodeIgniter\Database\ConnectionInterface;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

class ReportAnalytics
{
    private const STATUSES = [
        'Pending', 'In Progress', 'Parts Pending', 'Referred to Service Center',
        'Ready to Dispatch to Customer', 'Returned', 'Completed'
    ];

    private ConnectionInterface $db;

    public function __construct(?ConnectionInterface $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function build(array $filters = [], ?DateTimeImmutable $now = null): array
    {
        $timezone = new DateTimeZone(config('App')->appTimezone);
        $now = ($now ?? new DateTimeImmutable('now', $timezone))->setTimezone($timezone);
        $period = $this->resolvePeriod($filters, $now);
        $current = $this->summary($period['start'], $period['end']);
        $previous = $this->summary($period['previousStart'], $period['start']);
        $monthly = [];
        $lastMonth = $period['endDay']->modify('first day of this month');

        for ($offset = 5; $offset >= 0; $offset--) {
            $monthStart = $lastMonth->modify("-{$offset} months");
            $monthEnd = min($monthStart->modify('+1 month'), $period['end']);
            $summary = $this->jobSummary($monthStart, $monthEnd);
            $monthly[] = [
                'label' => $monthStart->format('M'),
                'month' => $monthStart->format('M Y'),
                'jobs' => $summary['total'],
                'completed' => $summary['completed'],
                'value' => $summary['value']
            ];
        }

        return [
            'period' => $period,
            'current' => $current,
            'previous' => $previous,
            'monthly' => $monthly,
            'workload' => $this->workload($now),
            'technicians' => $this->technicians($period['start'], $period['end']),
            'updatedAt' => $now
        ];
    }

    private function resolvePeriod(array $filters, DateTimeImmutable $now): array
    {
        $preset = $filters['period'] ?? (isset($filters['start_date']) || isset($filters['end_date']) ? 'custom' : '30days');
        $today = $now->setTime(0, 0);
        $endDay = $today;

        switch ($preset) {
            case '30days':
                $start = $today->modify('-29 days');
                $label = 'Last 30 days';
                break;
            case '6months':
                $start = $today->modify('first day of this month')->modify('-5 months');
                $label = 'Last 6 months';
                break;
            case 'custom':
                $start = $this->parseDate($filters['start_date'] ?? null, $today->getTimezone());
                $endDay = $this->parseDate($filters['end_date'] ?? null, $today->getTimezone());
                if ($start > $endDay || $endDay > $today) {
                    throw new InvalidArgumentException('Choose a start date on or before the end date, and an end date no later than today.');
                }
                $label = 'Custom period';
                break;
            default:
                throw new InvalidArgumentException('Choose a valid report period.');
        }

        $days = (int) $start->diff($endDay)->days + 1;

        return [
            'preset' => $preset,
            'label' => $label,
            'start' => $start,
            'end' => min($endDay->modify('+1 day'), $now->modify('+1 second')),
            'endDay' => $endDay,
            'days' => $days,
            'previousStart' => $start->modify("-{$days} days"),
            'previousEndDay' => $start->modify('-1 day')
        ];
    }

    private function parseDate($value, DateTimeZone $timezone): DateTimeImmutable
    {
        $date = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d', $value, $timezone) : false;
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Enter valid start and end dates.');
        }

        return $date;
    }

    private function summary(DateTimeImmutable $start, DateTimeImmutable $end): array
    {
        $summary = $this->jobSummary($start, $end);
        $summary['customers'] = $this->db->table('users')
            ->where('created_at >=', $start->format('Y-m-d H:i:s'))
            ->where('created_at <', $end->format('Y-m-d H:i:s'))
            ->countAllResults();

        return $summary;
    }

    private function jobSummary(DateTimeImmutable $start, DateTimeImmutable $end): array
    {
        $rows = $this->db->table('jobs')->select('status')->selectCount('id', 'jobs')->selectSum('charge', 'value')
            ->where('created_at >=', $start->format('Y-m-d H:i:s'))
            ->where('created_at <', $end->format('Y-m-d H:i:s'))
            ->groupBy('status')->get()->getResultArray();
        $statuses = array_fill_keys(self::STATUSES, 0);
        $total = 0;
        $value = 0.0;

        foreach ($rows as $row) {
            $statuses[$row['status']] = (int) $row['jobs'];
            $total += (int) $row['jobs'];
            if ($row['status'] === 'Completed') {
                $value = (float) $row['value'];
            }
        }

        return [
            'total' => $total,
            'completed' => $statuses['Completed'],
            'open' => $total - $statuses['Completed'] - $statuses['Returned'],
            'completionRate' => $total > 0 ? round($statuses['Completed'] / $total * 100, 1) : 0.0,
            'value' => $value,
            'averageValue' => $statuses['Completed'] > 0 ? $value / $statuses['Completed'] : 0.0,
            'statuses' => $statuses
        ];
    }

    private function workload(DateTimeImmutable $now): array
    {
        $row = $this->db->table('jobs')->select("COUNT(*) AS open_jobs,
                SUM(CASE WHEN expected_return_date < '" . $now->format('Y-m-d') . "' THEN 1 ELSE 0 END) AS overdue,
                SUM(CASE WHEN status = 'Parts Pending' THEN 1 ELSE 0 END) AS parts,
                SUM(CASE WHEN status = 'Ready to Dispatch to Customer' THEN 1 ELSE 0 END) AS ready,
                SUM(CASE WHEN technician_id IS NULL THEN 1 ELSE 0 END) AS unassigned", false)
            ->whereNotIn('status', ['Completed', 'Returned'])
            ->where('created_at <=', $now->format('Y-m-d H:i:s'))->get()->getRowArray();

        return [
            'open' => (int) $row['open_jobs'],
            'overdue' => (int) $row['overdue'],
            'parts' => (int) $row['parts'],
            'ready' => (int) $row['ready'],
            'unassigned' => (int) $row['unassigned']
        ];
    }

    private function technicians(DateTimeImmutable $start, DateTimeImmutable $end): array
    {
        $rows = $this->db->table('jobs')->select('jobs.technician_id, admin_users.full_name')
            ->selectCount('jobs.id', 'completed')->selectSum('jobs.charge', 'value')
            ->join('admin_users', 'admin_users.id = jobs.technician_id', 'left')
            ->where('jobs.status', 'Completed')->where('jobs.technician_id IS NOT NULL', null, false)
            ->where('jobs.created_at >=', $start->format('Y-m-d H:i:s'))
            ->where('jobs.created_at <', $end->format('Y-m-d H:i:s'))
            ->groupBy(['jobs.technician_id', 'admin_users.full_name'])
            ->orderBy('completed', 'DESC')->orderBy('value', 'DESC')->orderBy('jobs.technician_id', 'ASC')
            ->limit(5)->get()->getResultArray();

        return array_map(static fn(array $row) => [
            'name' => $row['full_name'] ?: 'Former technician',
            'completed' => (int) $row['completed'],
            'value' => (float) $row['value']
        ], $rows);
    }
}
