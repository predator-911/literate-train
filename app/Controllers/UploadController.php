<?php

namespace App\Controllers;

use App\Models\LeadModel;
use CodeIgniter\HTTP\ResponseInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class UploadController extends \CodeIgniter\Controller
{
    protected $uploadPath;

    public function __construct()
    {
        $this->uploadPath = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR;
        
        // Create upload directory if it doesn't exist
        if (!is_dir($this->uploadPath)) {
            mkdir($this->uploadPath, 0755, true);
        }
    }

    /**
     * Show upload page
     */
    public function showUpload()
    {
        return view('upload');
    }

    /**
     * Show mapping page
     */
    public function showMapping()
    {
        $fileId = $this->request->getGet('file_id');
        if (!$fileId) {
            return redirect()->to('/upload')->with('error', 'File ID is required');
        }

        $data['file_id'] = $fileId;
        return view('mapping', $data);
    }

    /**
     * Show preview page
     */
    public function showPreview()
    {
        return view('preview');
    }

    /**
     * POST /leads/upload
     * Upload CSV/XLS/XLSX file and detect headers
     */
    public function upload()
    {
        $file = $this->request->getFile('file');

        if (!$file || !$file->isValid()) {
            return $this->response->setJSON([
                'ok' => false,
                'error' => 'No file uploaded or file is invalid'
            ])->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST);
        }

        // Validate file extension
        $allowedExtensions = ['csv', 'xls', 'xlsx'];
        $extension = $file->getExtension();
        if (!in_array(strtolower($extension), $allowedExtensions)) {
            return $this->response->setJSON([
                'ok' => false,
                'error' => 'Invalid file type. Allowed: CSV, XLS, XLSX'
            ])->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST);
        }

        try {
            // Generate safe filename
            $fileId = uniqid('upload_', true) . '_' . time();
            $safeFilename = $fileId . '.' . $extension;
            $filePath = $this->uploadPath . $safeFilename;

            // Move uploaded file
            if (!$file->move($this->uploadPath, $safeFilename)) {
            return $this->response->setJSON([
                'ok' => false,
                'error' => 'Failed to save uploaded file'
            ])->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
            }

            // Read file headers using PhpSpreadsheet
            $spreadsheet = IOFactory::load($filePath);
            $worksheet = $spreadsheet->getActiveSheet();
            $headers = [];

            // Get first row as headers
            $firstRow = $worksheet->getRowIterator(1, 1)->current();
            if ($firstRow) {
                $cellIterator = $firstRow->getCellIterator();
                $cellIterator->setIterateOnlyExistingCells(false);

                foreach ($cellIterator as $cell) {
                    $value = trim($cell->getValue());
                    if (!empty($value)) {
                        $headers[] = $value;
                    }
                }
            }

            // System fields
            $systemFields = [
                'customer_name',
                'mobile_number',
                'enquiry_for',
                'status',
                'rejection_reason',
                'agent_id',
                'agent_name'
            ];

            // Auto-suggest mapping using fuzzy matching
            $suggestedMapping = $this->suggestMapping($headers, $systemFields);

            return $this->response->setJSON([
                'ok' => true,
                'file_id' => $fileId,
                'file_columns' => $headers,
                'system_fields' => $systemFields,
                'suggested_mapping' => $suggestedMapping
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'ok' => false,
                'error' => 'Failed to process file: ' . $e->getMessage()
            ])->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * POST /leads/preview
     * Preview parsed rows with validation
     */
    public function preview()
    {
        $data = $this->request->getJSON(true);
        if (empty($data)) {
            $data = $this->request->getPost();
        }

        $fileId = $data['file_id'] ?? null;
        $mapping = $data['mapping'] ?? [];

        if (!$fileId || empty($mapping)) {
            return $this->response->setJSON([
                'ok' => false,
                'error' => 'file_id and mapping are required'
            ])->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST);
        }

        try {
            // Find uploaded file
            $filePath = $this->findUploadedFile($fileId);
            if (!$filePath) {
                return $this->response->setJSON([
                    'ok' => false,
                    'error' => 'File not found'
                ])->setStatusCode(ResponseInterface::HTTP_NOT_FOUND);
            }

            // Read file
            $spreadsheet = IOFactory::load($filePath);
            $worksheet = $spreadsheet->getActiveSheet();
            
            // Get all rows
            $rows = [];
            $rowIndex = 0;
            $allMobileNumbers = [];

            foreach ($worksheet->getRowIterator() as $row) {
                $rowIndex++;
                
                // Skip header row
                if ($rowIndex === 1) {
                    continue;
                }

                $cellIterator = $row->getCellIterator();
                $cellIterator->setIterateOnlyExistingCells(false);

                $originalValues = [];
                $colIndex = 0;
                foreach ($cellIterator as $cell) {
                    $originalValues[$colIndex] = trim($cell->getValue() ?? '');
                    $colIndex++;
                }

                // Map values using mapping
                $mapped = $this->mapRow($originalValues, $mapping, $worksheet, $row->getRowIndex());
                
                // Collect mobile numbers for batch lookup
                if (!empty($mapped['mobile_number'])) {
                    $allMobileNumbers[] = $mapped['mobile_number'];
                }

                $rows[] = [
                    'row_index' => $rowIndex,
                    'original_values' => $originalValues,
                    'mapped' => $mapped
                ];
            }

            // Batch lookup existing leads
            $model = new LeadModel();
            $existingLeads = [];
            if (!empty($allMobileNumbers)) {
                $existing = $model->findByMobileNumbers(array_unique($allMobileNumbers));
                foreach ($existing as $lead) {
                    $existingLeads[$lead['mobile_number']] = $lead;
                }
            }

            // Validate each row
            $validRows = 0;
            $invalidRows = 0;
            $duplicateExistingCount = 0;

            foreach ($rows as &$rowData) {
                $validation = $this->validateRow($rowData['mapped']);
                $rowData['is_valid'] = $validation['is_valid'];
                $rowData['errors'] = $validation['errors'];

                if ($rowData['is_valid']) {
                    $validRows++;
                } else {
                    $invalidRows++;
                }

                // Check if will update existing lead
                $mobileNumber = $rowData['mapped']['mobile_number'] ?? '';
                if (!empty($mobileNumber) && isset($existingLeads[$mobileNumber])) {
                    $rowData['will_update'] = true;
                    $rowData['existing_lead_id'] = $existingLeads[$mobileNumber]['id'];
                    $duplicateExistingCount++;
                } else {
                    $rowData['will_update'] = false;
                    $rowData['existing_lead_id'] = null;
                }
            }

            return $this->response->setJSON([
                'ok' => true,
                'rows' => $rows,
                'summary' => [
                    'total_rows' => count($rows),
                    'valid_rows' => $validRows,
                    'invalid_rows' => $invalidRows,
                    'duplicate_existing_count' => $duplicateExistingCount
                ]
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'ok' => false,
                'error' => 'Failed to preview file: ' . $e->getMessage()
            ])->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * POST /leads/upload-final
     * Insert/update leads based on mobile_number
     */
    public function uploadFinal()
    {
        $data = $this->request->getJSON(true);
        if (empty($data)) {
            $data = $this->request->getPost();
        }

        $rows = $data['rows'] ?? [];

        if (empty($rows)) {
            return $this->response->setJSON([
                'ok' => false,
                'error' => 'No rows provided'
            ])->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST);
        }

        $model = new LeadModel();
        $db = \Config\Database::connect();

        $insertedRows = 0;
        $updatedRows = 0;
        $errorRows = [];

        // Begin transaction
        $db->transStart();

        try {
            foreach ($rows as $rowData) {
                $rowIndex = $rowData['row_index'] ?? 0;
                $mapped = $rowData['mapped'] ?? [];

                // Re-validate row
                $validation = $this->validateRow($mapped);
                if (!$validation['is_valid']) {
                    $errorRows[] = [
                        'row_index' => $rowIndex,
                        'reason' => implode(', ', $validation['errors'])
                    ];
                    continue;
                }

                // Prepare lead data
                $leadData = [
                    'customer_name' => $mapped['customer_name'] ?? null,
                    'mobile_number' => $mapped['mobile_number'] ?? null,
                    'enquiry_for' => $mapped['enquiry_for'] ?? null,
                    'status' => $mapped['status'] ?? 'pending',
                    'rejection_reason' => $mapped['rejection_reason'] ?? null,
                    'agent_id' => !empty($mapped['agent_id']) ? (int)$mapped['agent_id'] : null,
                    'agent_name' => $mapped['agent_name'] ?? null,
                ];

                // Remove null values for optional fields
                $leadData = array_filter($leadData, function($value, $key) {
                    return $value !== null || in_array($key, ['rejection_reason', 'agent_id', 'agent_name']);
                }, ARRAY_FILTER_USE_BOTH);

                try {
                    $result = $model->insertOrUpdateByMobile($leadData);
                    
                    if ($result['action'] === 'inserted') {
                        $insertedRows++;
                    } else {
                        $updatedRows++;
                    }
                } catch (\Exception $e) {
                    $errorRows[] = [
                        'row_index' => $rowIndex,
                        'reason' => $e->getMessage()
                    ];
                }
            }

            // Commit transaction
            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \Exception('Transaction failed');
            }

            return $this->response->setJSON([
                'ok' => true,
                'total_rows' => count($rows),
                'inserted_rows' => $insertedRows,
                'updated_rows' => $updatedRows,
                'error_rows' => $errorRows
            ]);
        } catch (\Exception $e) {
            $db->transRollback();
            return $this->response->setJSON([
                'ok' => false,
                'error' => 'Failed to upload leads: ' . $e->getMessage()
            ])->setStatusCode(ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Map row data using mapping configuration
     */
    private function mapRow(array $originalValues, array $mapping, $worksheet, int $rowIndex): array
    {
        $mapped = [];
        $systemFields = [
            'customer_name',
            'mobile_number',
            'enquiry_for',
            'status',
            'rejection_reason',
            'agent_id',
            'agent_name'
        ];

        // Get header row to find column indices
        $headerRow = $worksheet->getRowIterator(1, 1)->current();
        $headerMap = [];
        $colIndex = 0;
        if ($headerRow) {
            $cellIterator = $headerRow->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);
            foreach ($cellIterator as $cell) {
                $headerValue = trim($cell->getValue() ?? '');
                $headerMap[$headerValue] = $colIndex;
                $colIndex++;
            }
        }

        // Map each system field
        foreach ($systemFields as $systemField) {
            $mapped[$systemField] = null;
            
            if (isset($mapping[$systemField])) {
                $fileColumn = $mapping[$systemField];
                
                // Find column index
                if (isset($headerMap[$fileColumn])) {
                    $colIdx = $headerMap[$fileColumn];
                    $value = $originalValues[$colIdx] ?? '';
                    
                    // Normalize value
                    $mapped[$systemField] = $this->normalizeValue($systemField, trim($value));
                }
            }
        }

        return $mapped;
    }

    /**
     * Normalize field values
     */
    private function normalizeValue(string $field, string $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        // Trim
        $value = trim($value);

        // Normalize status
        if ($field === 'status') {
            $value = strtolower($value);
            // Map synonyms
            $statusMap = [
                'approve' => 'approved',
                'approval' => 'approved',
                'rej' => 'rejected',
                'reject' => 'rejected',
                'pend' => 'pending',
                'pending' => 'pending'
            ];
            
            if (isset($statusMap[$value])) {
                $value = $statusMap[$value];
            }
        }

        // Normalize agent_id to integer string
        if ($field === 'agent_id') {
            $value = preg_replace('/[^0-9]/', '', $value);
            if (empty($value)) {
                return null;
            }
        }

        return $value;
    }

    /**
     * Validate a row
     */
    private function validateRow(array $mapped): array
    {
        $errors = [];
        $isValid = true;

        // Mandatory fields
        if (empty($mapped['customer_name'])) {
            $errors[] = 'customer_name is required';
            $isValid = false;
        }

        if (empty($mapped['mobile_number'])) {
            $errors[] = 'mobile_number is required';
            $isValid = false;
        } else {
            // Basic mobile number validation: digits only, length 10
            $mobile = preg_replace('/[^0-9]/', '', $mapped['mobile_number']);
            if (strlen($mobile) !== 10 || !ctype_digit($mobile)) {
                $errors[] = 'mobile_number must be 10 digits';
                $isValid = false;
            } else {
                // Update with cleaned mobile number
                $mapped['mobile_number'] = $mobile;
            }
        }

        if (empty($mapped['enquiry_for'])) {
            $errors[] = 'enquiry_for is required';
            $isValid = false;
        }

        // Status validation
        if (!empty($mapped['status'])) {
            $allowedStatuses = ['pending', 'approved', 'rejected'];
            if (!in_array($mapped['status'], $allowedStatuses)) {
                $errors[] = 'status must be one of: ' . implode(', ', $allowedStatuses);
                $isValid = false;
            }

            // If rejected, rejection_reason is mandatory
            if ($mapped['status'] === 'rejected' && empty($mapped['rejection_reason'])) {
                $errors[] = 'rejection_reason is required when status is rejected';
                $isValid = false;
            }
        }

        return [
            'is_valid' => $isValid,
            'errors' => $errors
        ];
    }

    /**
     * Suggest mapping using fuzzy matching
     */
    private function suggestMapping(array $fileColumns, array $systemFields): array
    {
        $suggested = [];
        $synonyms = [
            'customer_name' => ['name', 'fullname', 'full name', 'customer', 'client name'],
            'mobile_number' => ['mobile', 'mobno', 'mob no', 'phone', 'phonenumber', 'phone number', 'contact'],
            'enquiry_for' => ['enquiry', 'product', 'productinterest', 'product interest', 'lookingfor', 'looking for', 'interest'],
            'status' => ['stat', 'leadstatus', 'lead status', 'status'],
            'rejection_reason' => ['reason', 'notes', 'note', 'rejection', 'reject reason'],
            'agent_id' => ['aid', 'agentid', 'agent id', 'empid', 'emp id', 'employee id'],
            'agent_name' => ['agent', 'agentname', 'agent name', 'empname', 'emp name', 'employee name']
        ];

        foreach ($systemFields as $systemField) {
            $bestMatch = null;
            $bestScore = 0;

            foreach ($fileColumns as $fileColumn) {
                $fileColLower = strtolower($fileColumn);
                
                // Direct match
                if ($fileColLower === strtolower($systemField)) {
                    $bestMatch = $fileColumn;
                    $bestScore = 100;
                    break;
                }

                // Check synonyms
                if (isset($synonyms[$systemField])) {
                    foreach ($synonyms[$systemField] as $synonym) {
                        if ($fileColLower === strtolower($synonym)) {
                            $bestMatch = $fileColumn;
                            $bestScore = 90;
                            break 2;
                        }
                    }
                }

                // Fuzzy match using similar_text
                $score = 0;
                if (isset($synonyms[$systemField])) {
                    foreach ($synonyms[$systemField] as $synonym) {
                        similar_text(strtolower($fileColumn), strtolower($synonym), $percent);
                        if ($percent > $score) {
                            $score = $percent;
                        }
                    }
                }
                
                similar_text(strtolower($fileColumn), strtolower($systemField), $percent);
                if ($percent > $score) {
                    $score = $percent;
                }

                if ($score > $bestScore && $score > 60) {
                    $bestScore = $score;
                    $bestMatch = $fileColumn;
                }
            }

            if ($bestMatch) {
                $suggested[$systemField] = $bestMatch;
            }
        }

        return $suggested;
    }

    /**
     * Find uploaded file by file_id
     */
    private function findUploadedFile(string $fileId): ?string
    {
        $files = glob($this->uploadPath . $fileId . '.*');
        if (!empty($files)) {
            return $files[0];
        }
        return null;
    }
}

