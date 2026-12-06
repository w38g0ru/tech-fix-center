<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RemoveInventoryAndPartsRequests extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('photos')) {
            foreach ($this->db->getForeignKeyData('photos') as $foreignKey) {
                if (in_array('inventory_id', $foreignKey->column_name, true)) {
                    $this->forge->dropForeignKey('photos', $foreignKey->constraint_name);
                }
            }

            $fields = array_column($this->db->getFieldData('photos'), 'name');
            if (in_array('inventory_id', $fields, true)) {
                $this->forge->dropColumn('photos', 'inventory_id');
            }

            if ($this->db->DBDriver === 'MySQLi' && in_array('photo_type', $fields, true)) {
                $this->db->table('photos')->where('photo_type', 'Inventory')->delete();
                $this->db->query("ALTER TABLE photos MODIFY COLUMN photo_type ENUM('Job', 'Dispatch', 'Received') NOT NULL");
            }
        }

        foreach (['parts_requests', 'inventory_import_logs', 'inventory_movements', 'inventory_items'] as $table) {
            if ($this->db->tableExists($table)) {
                $this->forge->dropTable($table, true);
            }
        }
    }

    public function down()
    {
        throw new \RuntimeException('This destructive feature-removal migration cannot restore deleted data.');
    }
}
