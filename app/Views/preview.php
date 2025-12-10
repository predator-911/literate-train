<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preview Leads - LeadFlow Manager</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 1400px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { margin-bottom: 20px; color: #333; }
        .summary { background: #f8f9fa; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .summary strong { margin-right: 20px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 14px; }
        table th, table td { padding: 10px; text-align: left; border: 1px solid #ddd; }
        table th { background: #007bff; color: white; position: sticky; top: 0; }
        table tr:nth-child(even) { background: #f8f9fa; }
        .error-row { background: #ffe6e6 !important; }
        .valid-row { background: #e6ffe6 !important; }
        .error { color: #dc3545; font-size: 12px; }
        .update-badge { background: #ffc107; color: #000; padding: 2px 6px; border-radius: 3px; font-size: 11px; }
        .insert-badge { background: #28a745; color: white; padding: 2px 6px; border-radius: 3px; font-size: 11px; }
        button { background: #007bff; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; margin-right: 10px; }
        button:hover { background: #0056b3; }
        button:disabled { background: #ccc; cursor: not-allowed; }
        .nav { margin-bottom: 20px; }
        .nav a { color: #007bff; text-decoration: none; margin-right: 15px; }
        .checkbox-col { width: 40px; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="/">Home</a>
            <a href="/upload">Upload</a>
            <a href="/leads-list">Leads List</a>
        </div>
        
        <h1>Preview Leads</h1>
        
        <div class="summary" id="summary"></div>
        
        <div style="margin-bottom: 10px;">
            <button onclick="selectAll()">Select All</button>
            <button onclick="selectValid()">Select Valid Only</button>
            <button onclick="deselectAll()">Deselect All</button>
        </div>
        
        <div style="overflow-x: auto; max-height: 600px; overflow-y: auto;">
            <table id="previewTable">
                <thead id="tableHead"></thead>
                <tbody id="tableBody"></tbody>
            </table>
        </div>
        
        <button onclick="uploadFinal()" id="uploadBtn">Upload Selected Leads</button>
        <button onclick="window.location.href='/mapping'">Back to Mapping</button>
    </div>

    <script>
        let previewData = null;
        
        // Load preview data from sessionStorage
        const stored = sessionStorage.getItem('preview_data');
        if (stored) {
            previewData = JSON.parse(stored);
            renderPreview();
        } else {
            document.body.innerHTML = '<div class="container"><h1>No preview data found</h1><a href="/upload">Go to Upload</a></div>';
        }
        
        function renderPreview() {
            const summary = previewData.summary;
            document.getElementById('summary').innerHTML = `
                <strong>Total Rows:</strong> ${summary.total_rows} | 
                <strong>Valid:</strong> ${summary.valid_rows} | 
                <strong>Invalid:</strong> ${summary.invalid_rows} | 
                <strong>Will Update Existing:</strong> ${summary.duplicate_existing_count}
            `;
            
            // Build table header
            const tableHead = document.getElementById('tableHead');
            tableHead.innerHTML = `
                <tr>
                    <th class="checkbox-col">✓</th>
                    <th>Row</th>
                    <th>Action</th>
                    <th>Customer Name</th>
                    <th>Mobile</th>
                    <th>Enquiry For</th>
                    <th>Status</th>
                    <th>Agent Name</th>
                    <th>Errors</th>
                </tr>
            `;
            
            // Build table body
            const tableBody = document.getElementById('tableBody');
            previewData.rows.forEach(row => {
                const tr = document.createElement('tr');
                tr.className = row.is_valid ? 'valid-row' : 'error-row';
                tr.id = `row_${row.row_index}`;
                
                const checked = row.is_valid ? 'checked' : '';
                const actionBadge = row.will_update 
                    ? '<span class="update-badge">UPDATE</span>' 
                    : '<span class="insert-badge">INSERT</span>';
                
                tr.innerHTML = `
                    <td class="checkbox-col">
                        <input type="checkbox" ${checked} onchange="toggleRow(${row.row_index})" 
                               id="check_${row.row_index}" ${!row.is_valid ? 'disabled' : ''}>
                    </td>
                    <td>${row.row_index}</td>
                    <td>${actionBadge}</td>
                    <td>${row.mapped.customer_name || '-'}</td>
                    <td>${row.mapped.mobile_number || '-'}</td>
                    <td>${row.mapped.enquiry_for || '-'}</td>
                    <td>${row.mapped.status || 'pending'}</td>
                    <td>${row.mapped.agent_name || '-'}</td>
                    <td class="error">${row.errors.join(', ') || '-'}</td>
                `;
                tableBody.appendChild(tr);
            });
        }
        
        function toggleRow(rowIndex) {
            // Row toggling is handled by checkbox
        }
        
        function selectAll() {
            previewData.rows.forEach(row => {
                if (row.is_valid) {
                    const checkbox = document.getElementById(`check_${row.row_index}`);
                    if (checkbox) checkbox.checked = true;
                }
            });
        }
        
        function selectValid() {
            previewData.rows.forEach(row => {
                const checkbox = document.getElementById(`check_${row.row_index}`);
                if (checkbox) {
                    checkbox.checked = row.is_valid;
                }
            });
        }
        
        function deselectAll() {
            previewData.rows.forEach(row => {
                const checkbox = document.getElementById(`check_${row.row_index}`);
                if (checkbox) checkbox.checked = false;
            });
        }
        
        async function uploadFinal() {
            // Collect selected rows
            const selectedRows = [];
            previewData.rows.forEach(row => {
                const checkbox = document.getElementById(`check_${row.row_index}`);
                if (checkbox && checkbox.checked && row.is_valid) {
                    selectedRows.push({
                        row_index: row.row_index,
                        mapped: row.mapped
                    });
                }
            });
            
            if (selectedRows.length === 0) {
                alert('Please select at least one valid row to upload');
                return;
            }
            
            if (!confirm(`Upload ${selectedRows.length} lead(s)?`)) {
                return;
            }
            
            const uploadBtn = document.getElementById('uploadBtn');
            uploadBtn.disabled = true;
            uploadBtn.textContent = 'Uploading...';
            
            try {
                const response = await fetch('/leads/upload-final', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        rows: selectedRows
                    })
                });
                
                const data = await response.json();
                
                if (data.ok) {
                    alert(`Upload Complete!\nInserted: ${data.inserted_rows}\nUpdated: ${data.updated_rows}\nErrors: ${data.error_rows.length}`);
                    window.location.href = '/leads-list';
                } else {
                    alert('Error: ' + data.error);
                    uploadBtn.disabled = false;
                    uploadBtn.textContent = 'Upload Selected Leads';
                }
            } catch (error) {
                alert('Error: ' + error.message);
                uploadBtn.disabled = false;
                uploadBtn.textContent = 'Upload Selected Leads';
            }
        }
    </script>
</body>
</html>

