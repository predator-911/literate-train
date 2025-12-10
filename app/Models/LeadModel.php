<?php

namespace App\Models;

use CodeIgniter\Model;

class LeadModel extends Model
{
    protected $table = 'leads';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'leadId',
        'customer_name',
        'mobile_number',
        'enquiry_for',
        'status',
        'rejection_reason',
        'agent_id',
        'agent_name'
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected array $casts = [];
    protected array $castHandlers = [];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_date';
    protected $updatedField = 'updated_date';
    protected $deletedField = 'deleted_at';

    // Validation
    protected $validationRules = [
        'customer_name' => 'required|max_length[255]',
        'mobile_number' => 'required|max_length[20]',
        'enquiry_for' => 'required|max_length[50]',
        'status' => 'required|in_list[pending,approved,rejected]',
    ];

    protected $validationMessages = [];
    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert = ['generateLeadId'];
    protected $afterInsert = [];
    protected $beforeUpdate = [];
    protected $afterUpdate = [];
    protected $beforeFind = [];
    protected $afterFind = [];
    protected $beforeDelete = [];
    protected $afterDelete = [];

    /**
     * Generate leadId in format LDYYYYMMDD-XXX
     * XXX is a zero-padded serial for that day
     */
    protected function generateLeadId(array $data)
    {
        if (!isset($data['data']['leadId']) || empty($data['data']['leadId'])) {
            $date = date('Ymd');
            $prefix = 'LD' . $date . '-';

            // Count existing leads created today
            $today = date('Y-m-d');
            $count = $this->where('created_date >=', $today . ' 00:00:00')
                ->where('created_date <=', $today . ' 23:59:59')
                ->countAllResults(false);

            // Generate next serial number
            $serial = str_pad($count + 1, 3, '0', STR_PAD_LEFT);
            $data['data']['leadId'] = $prefix . $serial;
        }

        return $data;
    }

    /**
     * Find lead by mobile number
     */
    public function findByMobileNumber(string $mobileNumber)
    {
        return $this->where('mobile_number', $mobileNumber)->first();
    }

    /**
     * Find multiple leads by mobile numbers (for batch operations)
     */
    public function findByMobileNumbers(array $mobileNumbers)
    {
        if (empty($mobileNumbers)) {
            return [];
        }

        return $this->whereIn('mobile_number', $mobileNumbers)->findAll();
    }

    /**
     * Get leads with filters and pagination
     */
    public function getLeads(array $filters = [], int $page = 1, int $perPage = 20)
    {
        $builder = $this->builder();

        // Apply filters
        if (!empty($filters['status'])) {
            $builder->where('status', $filters['status']);
        }

        if (!empty($filters['enquiry_for'])) {
            $builder->where('enquiry_for', $filters['enquiry_for']);
        }

        if (!empty($filters['agent_name'])) {
            $builder->where('agent_name', $filters['agent_name']);
        }

        if (!empty($filters['from_date'])) {
            $builder->where('created_date >=', $filters['from_date'] . ' 00:00:00');
        }

        if (!empty($filters['to_date'])) {
            $builder->where('created_date <=', $filters['to_date'] . ' 23:59:59');
        }

        // Get total count before pagination
        $total = $builder->countAllResults(false);

        // Apply sorting (default: updated_date DESC)
        $sortBy = $filters['sort_by'] ?? 'updated_date';
        $sortOrder = $filters['sort_order'] ?? 'DESC';
        $builder->orderBy($sortBy, $sortOrder);

        // Apply pagination
        $offset = ($page - 1) * $perPage;
        $builder->limit($perPage, $offset);

        $results = $builder->get()->getResultArray();

        return [
            'data' => $results,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total / $perPage)
        ];
    }

    /**
     * Update lead with validation
     */
    public function updateLead(int $id, array $data)
    {
        // Check mobile number uniqueness if changed
        if (isset($data['mobile_number'])) {
            $existing = $this->findByMobileNumber($data['mobile_number']);
            if ($existing && $existing['id'] != $id) {
                throw new \RuntimeException('Mobile number already exists');
            }
        }

        // Validate rejection_reason if status is rejected
        if (isset($data['status']) && $data['status'] === 'rejected') {
            if (empty($data['rejection_reason'])) {
                throw new \RuntimeException('Rejection reason is required when status is rejected');
            }
        }

        return $this->update($id, $data);
    }

    /**
     * Insert or update lead based on mobile number
     * Returns: 'inserted' or 'updated'
     */
    public function insertOrUpdateByMobile(array $leadData)
    {
        $existing = $this->findByMobileNumber($leadData['mobile_number']);

        if ($existing) {
            // Update existing lead
            $this->update($existing['id'], $leadData);
            return ['action' => 'updated', 'id' => $existing['id']];
        } else {
            // Insert new lead (leadId will be auto-generated)
            $id = $this->insert($leadData);
            return ['action' => 'inserted', 'id' => $id];
        }
    }
}

