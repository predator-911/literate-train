<?php

namespace App\Controllers;

use App\Models\LeadModel;
use CodeIgniter\RESTful\ResourceController;
use CodeIgniter\HTTP\ResponseInterface;

class LeadsController extends ResourceController
{
    protected $modelName = LeadModel::class;
    protected $format = 'json';

    /**
     * Show leads list page
     */
    public function showList()
    {
        return view('leads_list');
    }

    /**
     * Show index page (redirect to leads list)
     */
    public function index()
    {
        return redirect()->to('/leads-list');
    }

    /**
     * GET /leads
     * List leads with filters, sorting, and pagination
     */
    public function list()
    {
        $model = new LeadModel();

        // Get query parameters
        $filters = [
            'status' => $this->request->getGet('status'),
            'enquiry_for' => $this->request->getGet('enquiry_for'),
            'agent_name' => $this->request->getGet('agent_name'),
            'from_date' => $this->request->getGet('from_date'),
            'to_date' => $this->request->getGet('to_date'),
            'sort_by' => $this->request->getGet('sort_by') ?? 'updated_date',
            'sort_order' => $this->request->getGet('sort_order') ?? 'DESC',
        ];

        // Remove empty filters
        $filters = array_filter($filters, function($value) {
            return $value !== null && $value !== '';
        });

        $page = (int)($this->request->getGet('page') ?? 1);
        $perPage = (int)($this->request->getGet('per_page') ?? 20);

        try {
            $result = $model->getLeads($filters, $page, $perPage);

            return $this->respond([
                'ok' => true,
                'data' => $result['data'],
                'pagination' => [
                    'page' => $result['page'],
                    'per_page' => $result['per_page'],
                    'total' => $result['total'],
                    'total_pages' => $result['total_pages']
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond([
                'ok' => false,
                'error' => $e->getMessage()
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * PUT /leads/{id}
     * Update a lead with validation
     */
    public function update($id = null)
    {
        $model = new LeadModel();

        // Validate ID
        if (!$id || !is_numeric($id)) {
            return $this->respond([
                'ok' => false,
                'error' => 'Invalid lead ID'
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        // Check if lead exists
        $lead = $model->find($id);
        if (!$lead) {
            return $this->respond([
                'ok' => false,
                'error' => 'Lead not found'
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        // Get request data
        $data = $this->request->getJSON(true);
        if (empty($data)) {
            $data = $this->request->getPost();
        }

        // Validate required fields if status is rejected
        if (isset($data['status']) && $data['status'] === 'rejected') {
            if (empty($data['rejection_reason'])) {
                return $this->respond([
                    'ok' => false,
                    'error' => 'Rejection reason is required when status is rejected'
                ], ResponseInterface::HTTP_BAD_REQUEST);
            }
        }

        // Filter allowed fields
        $allowedFields = [
            'customer_name',
            'mobile_number',
            'enquiry_for',
            'status',
            'rejection_reason',
            'agent_id',
            'agent_name'
        ];

        $updateData = [];
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (empty($updateData)) {
            return $this->respond([
                'ok' => false,
                'error' => 'No valid fields to update'
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        try {
            $model->updateLead($id, $updateData);
            $updatedLead = $model->find($id);

            return $this->respond([
                'ok' => true,
                'data' => $updatedLead,
                'message' => 'Lead updated successfully'
            ]);
        } catch (\RuntimeException $e) {
            return $this->respond([
                'ok' => false,
                'error' => $e->getMessage()
            ], ResponseInterface::HTTP_BAD_REQUEST);
        } catch (\Exception $e) {
            return $this->respond([
                'ok' => false,
                'error' => 'Failed to update lead: ' . $e->getMessage()
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}

