<?php

namespace Tests\Unit;

use App\Services\ReportAnalytics;
use CodeIgniter\Database\ConnectionInterface;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ReportAnalyticsTest extends TestCase
{
    private ConnectionInterface $db;
    private ReportAnalytics $analytics;
    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->db = \Config\Database::connect([
            'DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => '',
            'DBDebug' => true, 'foreignKeys' => true, 'busyTimeout' => 1000
        ], false);
        $this->db->query('CREATE TABLE jobs (id INTEGER PRIMARY KEY AUTOINCREMENT, status TEXT, charge NUMERIC, created_at TEXT, technician_id INTEGER, expected_return_date TEXT)');
        $this->db->query('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, created_at TEXT)');
        $this->db->query('CREATE TABLE admin_users (id INTEGER PRIMARY KEY, full_name TEXT)');
        $this->analytics = new ReportAnalytics($this->db);
        $this->now = new DateTimeImmutable('2026-11-16 14:00:00', new DateTimeZone('Asia/Kathmandu'));
    }

    protected function tearDown(): void
    {
        $this->db->close();
    }

    private function job(string $createdAt, string $status = 'Pending', float $charge = 0, ?int $technician = null, ?string $due = null): void
    {
        $this->db->table('jobs')->insert([
            'created_at' => $createdAt, 'status' => $status, 'charge' => $charge,
            'technician_id' => $technician, 'expected_return_date' => $due
        ]);
    }

    public function testLastThirtyDaysUseCreationDatesAndCurrentStatuses(): void
    {
        foreach (['Pending', 'In Progress', 'Parts Pending', 'Referred to Service Center', 'Ready to Dispatch to Customer', 'Returned', 'Completed'] as $status) {
            $this->job('2026-10-18 00:00:00', $status, 125.50);
        }
        $this->job('2026-11-16 14:00:00', 'Completed', 200);
        $this->job('2026-10-17 23:59:59', 'Completed', 900);
        $this->job('2026-11-16 14:00:01', 'Completed', 1000);
        $this->db->table('users')->insertBatch([
            ['created_at' => '2026-10-18 00:00:00'], ['created_at' => '2026-10-17 23:59:59'],
            ['created_at' => '2026-11-16 14:00:01']
        ]);

        $report = $this->analytics->build([], $this->now);

        $this->assertSame(30, $report['period']['days']);
        $this->assertSame(8, $report['current']['total']);
        $this->assertSame(2, $report['current']['completed']);
        $this->assertSame(5, $report['current']['open']);
        $this->assertSame(25.0, $report['current']['completionRate']);
        $this->assertSame(325.5, $report['current']['value']);
        $this->assertSame(162.75, $report['current']['averageValue']);
        $this->assertSame(1, $report['current']['customers']);
        $this->assertSame(8, array_sum($report['current']['statuses']));
        $this->assertSame(1, $report['previous']['total']);
        $this->assertSame(1, $report['previous']['customers']);
        $this->assertSame('2026-09-18', $report['period']['previousStart']->format('Y-m-d'));
        $this->assertSame('2026-10-17', $report['period']['previousEndDay']->format('Y-m-d'));
    }

    public function testSixMonthsIncludeEmptyMonthsAndNeverSkipFebruary(): void
    {
        $this->job('2026-05-31 23:59:59', 'Completed', 1000);
        $this->job('2026-06-01 00:00:00', 'Completed', 100);
        $this->job('2026-08-01 00:00:00', 'Completed', 300);
        $this->job('2026-11-16 14:00:00', 'Completed', 600);
        $report = $this->analytics->build(['period' => '6months'], $this->now);

        $this->assertSame('2026-06-01', $report['period']['start']->format('Y-m-d'));
        $this->assertSame(['Jun 2026', 'Jul 2026', 'Aug 2026', 'Sep 2026', 'Oct 2026', 'Nov 2026'], array_column($report['monthly'], 'month'));
        $this->assertSame([1, 0, 1, 0, 0, 1], array_column($report['monthly'], 'jobs'));
        $this->assertSame([100.0, 0.0, 300.0, 0.0, 0.0, 600.0], array_column($report['monthly'], 'value'));
        $this->assertSame(1000.0, $report['current']['value']);

        $march = $this->analytics->build([], new DateTimeImmutable('2026-03-31 12:00:00', $this->now->getTimezone()));
        $this->assertSame(['Oct 2025', 'Nov 2025', 'Dec 2025', 'Jan 2026', 'Feb 2026', 'Mar 2026'], array_column($march['monthly'], 'month'));
    }

    public function testCustomDatesCoverTheFullLastDayAndHaveAnEqualLengthComparison(): void
    {
        $this->job('2024-02-29 23:59:59', 'Completed', 50);
        $this->job('2024-03-01 00:00:00', 'Completed', 90);
        $report = $this->analytics->build(['start_date' => '2024-02-01', 'end_date' => '2024-02-29'], $this->now);

        $this->assertSame('custom', $report['period']['preset']);
        $this->assertSame(29, $report['period']['days']);
        $this->assertSame('2024-01-03', $report['period']['previousStart']->format('Y-m-d'));
        $this->assertSame(1, $report['current']['total']);
        $this->assertSame(50.0, $report['current']['value']);
        $this->assertSame('Feb 2024', $report['monthly'][5]['month']);
    }

    public function testWorkloadIncludesOlderOpenJobsButExcludesClosedAndFutureJobs(): void
    {
        $this->job('2025-01-01 10:00:00', 'Pending', 0, null, '2026-11-15');
        $this->job('2026-11-01 10:00:00', 'Parts Pending', 0, 2, '2026-11-16');
        $this->job('2026-11-01 10:00:00', 'Ready to Dispatch to Customer', 0, 2, '2026-11-15');
        $this->job('2025-01-01 10:00:00', 'Completed', 0, null, '2025-01-02');
        $this->job('2025-01-01 10:00:00', 'Returned', 0, null, '2025-01-02');
        $this->job('2026-11-17 10:00:00', 'Pending', 0, null, '2026-11-15');

        $report = $this->analytics->build([], $this->now);

        $this->assertSame(['open' => 3, 'overdue' => 2, 'parts' => 1, 'ready' => 1, 'unassigned' => 1], $report['workload']);
        $this->assertSame(2, $report['current']['total']);
    }

    public function testTechnicianRankingUsesActualNamesCountsAndValues(): void
    {
        $this->db->table('admin_users')->insertBatch([['id' => 1, 'full_name' => 'Asha'], ['id' => 2, 'full_name' => 'Bikash']]);
        $this->job('2026-11-01 10:00:00', 'Completed', 100, 1);
        $this->job('2026-11-01 10:00:00', 'Completed', 200, 1);
        $this->job('2026-11-01 10:00:00', 'Completed', 600, 2);
        $this->job('2026-11-01 10:00:00', 'Completed', 900, null);
        $this->job('2026-11-01 10:00:00', 'Pending', 500, 2);
        $this->job('2025-01-01 10:00:00', 'Completed', 900, 2);

        $report = $this->analytics->build([], $this->now);

        $this->assertSame([
            ['name' => 'Asha', 'completed' => 2, 'value' => 300.0],
            ['name' => 'Bikash', 'completed' => 1, 'value' => 600.0]
        ], $report['technicians']);
        $this->assertSame(1800.0, $report['current']['value']);
    }

    public function testEmptyReportReturnsZerosAndSixEmptyMonths(): void
    {
        $report = $this->analytics->build([], $this->now);

        $this->assertSame(0, $report['current']['total']);
        $this->assertSame(0.0, $report['current']['completionRate']);
        $this->assertSame(0.0, $report['current']['averageValue']);
        $this->assertSame(0, array_sum($report['workload']));
        $this->assertCount(6, $report['monthly']);
        $this->assertSame([], $report['technicians']);
    }

    public function testInvalidPeriodsAreRejected(): void
    {
        foreach ([
            ['period' => 'unknown'],
            ['period' => ['30days']],
            ['period' => 'custom'],
            ['start_date' => '2026-02-30', 'end_date' => '2026-03-01'],
            ['start_date' => '2026-11-10', 'end_date' => '2026-11-01'],
            ['start_date' => '2026-11-01', 'end_date' => '2026-11-17'],
            ['start_date' => ['2026-11-01'], 'end_date' => '2026-11-16']
        ] as $filters) {
            try {
                $this->analytics->build($filters, $this->now);
                $this->fail('Invalid period was accepted: ' . json_encode($filters));
            } catch (InvalidArgumentException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }
}
