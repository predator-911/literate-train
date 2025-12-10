<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Map Columns - LeadFlow Manager</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { margin-bottom: 20px; color: #333; }
        .mapping-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .mapping-table th, .mapping-table td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        .mapping-table th { background: #f8f9fa; font-weight: bold; }
        .mapping-table select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        button { background: #007bff; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; margin-right: 10px; }
        button:hover { background: #0056b3; }
        .nav { margin-bottom: 20px; }
        .nav a { color: #007bff; text-decoration: none; margin-right: 15px; }
        .info { background: #e7f3ff; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="/">Home</a>
            <a href="/upload">Upload</a>
            <a href="/leads-list">Leads List</a>
        </div>
        
        <h1>Map File Columns to System Fields</h1>
        
        <div class="info">
            <strong>File ID:</strong> <span id="fileId"></span><br>
            <strong>File Columns:</strong> <span id="fileColumns"></span>
        </div>
        
        <table class="mapping-table">
            <thead>
                <tr>
                    <th>System Field</th>
                    <th>Required</th>
                    <th>Map to File Column</th>
                </tr>
            </thead>
            <tbody id="mappingBody">
            </tbody>
        </table>
        
        <button onclick="previewMapping()">Preview Mapping</button>
        <button onclick="window.location.href='/upload'">Back</button>
    </div>

    <script>
        // Load data from sessionStorage
        const fileId = sessionStorage.getItem('file_id') || '<?= $file_id ?? "" ?>';
        const fileColumns = JSON.parse(sessionStorage.getItem('file_columns') || '[]');
        const systemFields = JSON.parse(sessionStorage.getItem('system_fields') || '[]');
        const suggestedMapping = JSON.parse(sessionStorage.getItem('suggested_mapping') || '{}');
        
        document.getElementById('fileId').textContent = fileId;
        document.getElementById('fileColumns').textContent = fileColumns.join(', ');
        
        // System field requirements
        const requiredFields = ['customer_name', 'mobile_number', 'enquiry_for'];
        
        // Build mapping table
        const mappingBody = document.getElementById('mappingBody');
        systemFields.forEach(field => {
            const row = document.createElement('tr');
            const isRequired = requiredFields.includes(field);
            
            row.innerHTML = `
                <td><strong>${field}</strong></td>
                <td>${isRequired ? '<span style="color: red;">*</span>' : ''}</td>
                <td>
                    <select id="map_${field}">
                        <option value="">-- Select Column --</option>
                        ${fileColumns.map(col => {
                            const selected = suggestedMapping[field] === col ? 'selected' : '';
                            return `<option value="${col}" ${selected}>${col}</option>`;
                        }).join('')}
                    </select>
                </td>
            `;
            mappingBody.appendChild(row);
        });
        
        async function previewMapping() {
            const mapping = {};
            systemFields.forEach(field => {
                const select = document.getElementById(`map_${field}`);
                if (select.value) {
                    mapping[field] = select.value;
                }
            });
            
            // Validate required mappings
            const missing = requiredFields.filter(f => !mapping[f]);
            if (missing.length > 0) {
                alert('Please map all required fields: ' + missing.join(', '));
                return;
            }
            
            try {
                const response = await fetch('/leads/preview', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        file_id: fileId,
                        mapping: mapping
                    })
                });
                
                const data = await response.json();
                
                if (data.ok) {
                    // Store preview data
                    sessionStorage.setItem('preview_data', JSON.stringify(data));
                    sessionStorage.setItem('mapping', JSON.stringify(mapping));
                    window.location.href = '/preview';
                } else {
                    alert('Error: ' + data.error);
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        }
    </script>
</body>
</html>

