<?php

namespace App\Models;

use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Model;

class DeviceBrandModel extends Model
{
    protected $table = 'device_brands';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $allowedFields = ['brand', 'category'];
    protected $useTimestamps = false;

    protected $validationRules = [
        'brand' => ['label' => 'Brand', 'rules' => 'required|max_length[100]'],
        'category' => ['label' => 'Category', 'rules' => 'required|max_length[100]'],
    ];

    public function findOrCreate(array $entry): ?array
    {
        $category = $this->select('category')->where('category', $entry['category'])->first();
        $entry['category'] = $category['category'] ?? $entry['category'];

        $existing = $this->where($entry)->first();
        if ($existing !== null) {
            return $existing;
        }

        try {
            $id = $this->insert($entry);
        } catch (DatabaseException $e) {
            $id = false;
        }

        // A concurrent request may have inserted the same pair.
        return $id ? ['id' => $id] + $entry : $this->where($entry)->first();
    }
}
