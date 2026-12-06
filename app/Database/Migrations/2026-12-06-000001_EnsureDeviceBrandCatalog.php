<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class EnsureDeviceBrandCatalog extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('device_brands')) {
            $this->forge->addField([
                'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'brand' => ['type' => 'VARCHAR', 'constraint' => 100],
                'category' => ['type' => 'VARCHAR', 'constraint' => 100],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addUniqueKey(['brand', 'category'], 'uq_device_brands_brand_category');
            $attributes = $this->db->DBDriver === 'MySQLi'
                ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']
                : [];
            if (!$this->forge->createTable('device_brands', true, $attributes)) {
                throw new \RuntimeException('Could not create the device brand catalog.');
            }
        }

        if ($this->db->fieldExists('brand_id', 'jobs')) {
            return;
        }

        $jobs = $this->db->escapeIdentifiers($this->db->prefixTable('jobs'));
        $deviceBrands = $this->db->escapeIdentifiers($this->db->prefixTable('device_brands'));

        $sql = $this->db->DBDriver === 'SQLite3'
            ? "ALTER TABLE {$jobs} ADD COLUMN brand_id INTEGER REFERENCES {$deviceBrands} (id)"
            : "ALTER TABLE {$jobs}
                ADD COLUMN brand_id INT UNSIGNED DEFAULT NULL,
                ADD INDEX idx_jobs_brand_id (brand_id),
                ADD CONSTRAINT fk_jobs_brand_id FOREIGN KEY (brand_id) REFERENCES {$deviceBrands} (id)";

        if (!$this->db->query($sql)) {
            throw new \RuntimeException('Could not link jobs to the device brand catalog.');
        }
        $this->db->resetDataCache();
    }

    public function down()
    {
        // Keep catalog rows and job links, including data from imported databases.
    }
}
