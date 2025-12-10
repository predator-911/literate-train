# LeadFlow Manager

A professional CodeIgniter 4 application for managing leads with CSV/XLS/XLSX import functionality, validation, and preview capabilities.

## Overview

LeadFlow Manager is a backend application that allows you to:
- List leads with advanced filtering and sorting
- Update leads with validation rules
- Upload CSV/XLS/XLSX files and automatically detect headers
- Map file columns to system fields with auto-suggestions
- Preview parsed data with row-level validation
- Insert new leads or update existing ones based on mobile number
- Export Postman collection for API testing

## Requirements

- PHP 8.1 or higher
- MySQL/MariaDB 5.7 or higher
- Composer
- CodeIgniter 4 framework
- PhpOffice/PhpSpreadsheet library

## Project Structure

```
leadflow-manager/
├── app/
│   ├── Controllers/
│   │   ├── LeadsController.php      # Handles lead listing and updates
│   │   └── UploadController.php     # Handles file upload, preview, and final import
│   ├── Models/
│   │   └── LeadModel.php            # Database operations for leads
│   ├── Views/
│   │   ├── upload.php               # File upload interface
│   │   ├── mapping.php              # Column mapping interface
│   │   ├── preview.php              # Preview and validation interface
│   │   └── leads_list.php          # Leads listing with filters
│   └── Config/                      # CodeIgniter configuration files
├── public/
│   └── index.php                    # Application entry point
├── db/
│   ├── schema.sql                   # Database schema
│   └── seed.sql                     # Sample seed data
├── samples/
│   ├── sample_random1.csv           # Sample CSV file 1
│   └── sample_random2.csv           # Sample CSV file 2
├── postman/
│   └── LeadFlow.postman_collection.json  # Postman API collection
├── writable/
│   └── uploads/                     # Uploaded files storage
├── README.md
├── composer.json
└── .env.example
```

## Setup Instructions

### 1. Clone or Extract the Project

```bash
cd leadflow-manager
```

### 2. Install Dependencies

```bash
composer install
```

This will install:
- CodeIgniter 4 framework
- PhpOffice/PhpSpreadsheet for file parsing

### 3. Configure Environment

Copy the `.env.example` file to `.env`:

```bash
cp .env.example .env
```

Edit `.env` and configure your database settings:

```ini
database.default.hostname = localhost
database.default.database = leadflow_db
database.default.username = root
database.default.password = your_password
database.default.DBDriver = MySQLi
database.default.port = 3306
```

### 4. Create Database

```bash
mysql -u root -p
```

```sql
CREATE DATABASE leadflow_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE leadflow_db;
SOURCE db/schema.sql;
SOURCE db/seed.sql;
```

Or import via command line:

```bash
mysql -u root -p leadflow_db < db/schema.sql
mysql -u root -p leadflow_db < db/seed.sql
```

### 5. Set Permissions

Ensure the `writable` directory is writable:

```bash
chmod -R 755 writable
mkdir -p writable/uploads
chmod -R 755 writable/uploads
```

### 6. Run the Application

Start the development server:

```bash
php spark serve
```

Or use PHP's built-in server:

```bash
php -S localhost:8080 -t public
```

The application will be available at: `http://localhost:8080`

## API Endpoints

### 1. GET /leads

List leads with filters, sorting, and pagination.

**Query Parameters:**
- `status` (optional): Filter by status (pending, approved, rejected)
- `enquiry_for` (optional): Filter by enquiry_for value
- `agent_name` (optional): Filter by agent name
- `from_date` (optional): Filter from date (YYYY-MM-DD)
- `to_date` (optional): Filter to date (YYYY-MM-DD)
- `page` (optional): Page number (default: 1)
- `per_page` (optional): Items per page (default: 20)

**Example Request:**
```
GET /leads?status=pending&enquiry_for=Samsung&page=1&per_page=20
```

**Example Response:**
```json
{
  "ok": true,
  "data": [
    {
      "id": 1,
      "leadId": "LD20240101-001",
      "customer_name": "Ramesh Kumar",
      "mobile_number": "9876543210",
      "enquiry_for": "Samsung",
      "status": "pending",
      "rejection_reason": null,
      "agent_id": 101,
      "agent_name": "Ajay Singh",
      "created_date": "2024-01-01 10:00:00",
      "updated_date": "2024-01-01 10:00:00"
    }
  ],
  "pagination": {
    "page": 1,
    "per_page": 20,
    "total": 6,
    "total_pages": 1
  }
}
```

### 2. PUT /leads/{id}

Update a lead by ID.

**Request Body:**
```json
{
  "customer_name": "Ramesh Kumar Updated",
  "mobile_number": "9876543210",
  "enquiry_for": "Samsung",
  "status": "approved",
  "rejection_reason": null,
  "agent_id": 101,
  "agent_name": "Ajay Singh"
}
```

**Validation Rules:**
- If `status` is `rejected`, `rejection_reason` is mandatory and must be non-empty
- `mobile_number` must be unique (if changed, must not conflict with existing leads)

**Example Response:**
```json
{
  "ok": true,
  "data": {
    "id": 1,
    "leadId": "LD20240101-001",
    "customer_name": "Ramesh Kumar Updated",
    ...
  },
  "message": "Lead updated successfully"
}
```

### 3. POST /leads/upload

Upload a CSV/XLS/XLSX file and detect headers.

**Request:**
- Method: POST
- Content-Type: multipart/form-data
- Body: `file` (file upload)

**Example Response:**
```json
{
  "ok": true,
  "file_id": "upload_1234567890_1234567890",
  "file_columns": ["FullName", "MobNo", "ProductInterest", "AID", "Agent", "Stat", "Notes"],
  "system_fields": [
    "customer_name",
    "mobile_number",
    "enquiry_for",
    "status",
    "rejection_reason",
    "agent_id",
    "agent_name"
  ],
  "suggested_mapping": {
    "customer_name": "FullName",
    "mobile_number": "MobNo",
    "enquiry_for": "ProductInterest",
    "status": "Stat",
    "agent_id": "AID",
    "agent_name": "Agent"
  }
}
```

### 4. POST /leads/preview

Preview parsed rows with validation.

**Request Body:**
```json
{
  "file_id": "upload_1234567890_1234567890",
  "mapping": {
    "customer_name": "FullName",
    "mobile_number": "MobNo",
    "enquiry_for": "ProductInterest",
    "status": "Stat",
    "rejection_reason": "Notes",
    "agent_id": "AID",
    "agent_name": "Agent"
  }
}
```

**Example Response:**
```json
{
  "ok": true,
  "rows": [
    {
      "row_index": 1,
      "original_values": ["Ramesh Kumar", "9876543210", "Samsung", ...],
      "mapped": {
        "customer_name": "Ramesh Kumar",
        "mobile_number": "9876543210",
        "enquiry_for": "Samsung",
        "status": "pending",
        ...
      },
      "is_valid": true,
      "errors": [],
      "will_update": true,
      "existing_lead_id": 1
    }
  ],
  "summary": {
    "total_rows": 6,
    "valid_rows": 5,
    "invalid_rows": 1,
    "duplicate_existing_count": 3
  }
}
```

### 5. POST /leads/upload-final

Insert or update leads based on mobile_number.

**Request Body:**
```json
{
  "rows": [
    {
      "row_index": 1,
      "mapped": {
        "customer_name": "Ramesh Kumar",
        "mobile_number": "9876543210",
        "enquiry_for": "Samsung",
        "status": "pending",
        "agent_id": 101,
        "agent_name": "Ajay Singh"
      }
    }
  ]
}
```

**Example Response:**
```json
{
  "ok": true,
  "total_rows": 6,
  "inserted_rows": 3,
  "updated_rows": 2,
  "error_rows": [
    {
      "row_index": 5,
      "reason": "mobile_number must be 10 digits"
    }
  ]
}
```

## Frontend Pages

### Upload Page (`/upload`)
- File upload interface
- Accepts CSV, XLS, XLSX files
- Automatically detects headers and suggests mapping

### Mapping Page (`/mapping`)
- Map file columns to system fields
- Auto-suggested mappings based on fuzzy matching
- Required fields validation

### Preview Page (`/preview`)
- Preview all parsed rows
- Row-level validation errors
- Indicates which rows will update existing leads vs insert new
- Select/deselect rows before final upload

### Leads List (`/leads-list`)
- Paginated list of leads
- Filters: status, enquiry_for, agent_name, date range
- Server-side pagination

## Database Schema

### Leads Table

| Column | Type | Constraints |
|--------|------|-------------|
| id | INT | PRIMARY KEY, AUTO_INCREMENT |
| leadId | VARCHAR(50) | UNIQUE, NOT NULL |
| customer_name | VARCHAR(255) | NOT NULL |
| mobile_number | VARCHAR(20) | UNIQUE, NOT NULL |
| enquiry_for | VARCHAR(50) | NOT NULL |
| status | ENUM | 'pending', 'approved', 'rejected', DEFAULT 'pending' |
| rejection_reason | TEXT | NULL |
| agent_id | INT | NULL |
| agent_name | VARCHAR(255) | NULL |
| created_date | DATETIME | DEFAULT CURRENT_TIMESTAMP |
| updated_date | DATETIME | DEFAULT CURRENT_TIMESTAMP ON UPDATE |

**Indexes:**
- UNIQUE on `mobile_number`
- INDEX on `updated_date`, `created_date`, `status`, `enquiry_for`, `agent_name`

## LeadId Generation

Lead IDs are automatically generated in the format: `LDYYYYMMDD-XXX`

- `LD` - Prefix
- `YYYYMMDD` - Date (e.g., 20240101)
- `XXX` - Zero-padded serial number for that day (001, 002, etc.)

Example: `LD20240101-001`, `LD20240101-002`

The serial number is calculated by counting existing leads created on the same day and incrementing by 1.

## Mapping and Validation

### Auto-Mapping

The system uses fuzzy matching to suggest column mappings:
- Direct name matching
- Synonym matching (e.g., "MobNo" → "mobile_number", "FullName" → "customer_name")
- Similarity scoring using `similar_text()` function

### Validation Rules

**Mandatory Fields:**
- `customer_name`
- `mobile_number` (must be 10 digits, numeric only)
- `enquiry_for`

**Status Validation:**
- Must be one of: `pending`, `approved`, `rejected`
- If `status` is `rejected`, `rejection_reason` is mandatory

**Mobile Number Validation:**
- Basic validation: 10 digits, numeric only
- Note: This is basic validation. For production, consider international format support.

**Value Normalization:**
- Status values are normalized (e.g., "approve" → "approved", "rej" → "rejected")
- Strings are trimmed
- Agent IDs are extracted as numeric values

### Insert vs Update Logic

- If `mobile_number` exists in database → **UPDATE** existing lead
- If `mobile_number` doesn't exist → **INSERT** new lead
- `created_date` is preserved on updates
- `updated_date` is automatically refreshed

## Postman Collection

Import `postman/LeadFlow.postman_collection.json` into Postman to test all endpoints.

**Setup:**
1. Open Postman
2. Import → File → Select `postman/LeadFlow.postman_collection.json`
3. Set environment variable `base_url` to `http://localhost:8080`

**Endpoints Included:**
- List Leads (with filters)
- Update Lead
- Update Lead (Rejected Status)
- Upload File
- Preview Mapping
- Upload Final

## Testing

### Manual Test Cases

1. **Upload Sample CSV:**
   - Upload `samples/sample_random1.csv`
   - Verify headers are detected correctly
   - Check suggested mapping

2. **Mapping:**
   - Map columns to system fields
   - Test with `samples/sample_random2.csv` (different column names)

3. **Preview:**
   - Verify validation errors are shown
   - Check that existing leads are detected (will_update flag)

4. **Final Upload:**
   - Upload valid rows
   - Verify insert/update counts
   - Check database for new/updated leads

5. **Update Lead:**
   - Update a lead via PUT /leads/{id}
   - Test rejection_reason requirement when status is rejected
   - Test mobile_number uniqueness validation

## Demo

See `docs/demo.gif` for a visual walkthrough of the application flow.

## Security Considerations

- File upload validation (only CSV/XLS/XLSX allowed)
- Prepared statements for all database queries (SQL injection prevention)
- Input sanitization and validation
- Transaction support for batch operations
- File storage in writable directory (outside public access)

## Notes

- **Phone Number Format:** The current validation accepts 10-digit numeric phone numbers. For production, consider supporting international formats.
- **File Size:** Large files are read entirely into memory. For production with very large files, consider streaming/chunk processing.
- **Encoding:** PhpSpreadsheet handles various encodings and BOM markers automatically.

## Troubleshooting

### Database Connection Error
- Check `.env` file configuration
- Verify MySQL service is running
- Ensure database exists

### File Upload Fails
- Check `writable/uploads/` directory permissions
- Verify file size limits in PHP configuration

### Mapping Not Working
- Ensure file headers are in the first row
- Check that column names don't have extra whitespace

## License

This project is created for a pre-interview assignment.

## Author

LeadFlow Manager - CodeIgniter 4 Application

