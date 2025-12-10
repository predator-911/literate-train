<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Leads - LeadFlow Manager</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { margin-bottom: 20px; color: #333; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: bold; color: #555; }
        input[type="file"] { width: 100%; padding: 10px; border: 2px dashed #ddd; border-radius: 4px; }
        button { background: #007bff; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button:hover { background: #0056b3; }
        .error { color: #dc3545; margin-top: 10px; }
        .success { color: #28a745; margin-top: 10px; }
        .nav { margin-bottom: 20px; }
        .nav a { color: #007bff; text-decoration: none; margin-right: 15px; }
        .nav a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="/">Home</a>
            <a href="/upload">Upload</a>
            <a href="/leads-list">Leads List</a>
        </div>
        
        <h1>Upload Leads File</h1>
        
        <form id="uploadForm" enctype="multipart/form-data">
            <div class="form-group">
                <label for="file">Select CSV/XLS/XLSX File:</label>
                <input type="file" id="file" name="file" accept=".csv,.xls,.xlsx" required>
            </div>
            <button type="submit">Upload & Detect Headers</button>
        </form>
        
        <div id="message"></div>
    </div>

    <script>
        document.getElementById('uploadForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData();
            const fileInput = document.getElementById('file');
            formData.append('file', fileInput.files[0]);
            
            const messageDiv = document.getElementById('message');
            messageDiv.innerHTML = '<p>Uploading...</p>';
            
            try {
                const response = await fetch('/leads/upload', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.ok) {
                    messageDiv.innerHTML = '<div class="success">File uploaded successfully! Redirecting to mapping...</div>';
                    // Store file_id and columns in sessionStorage
                    sessionStorage.setItem('file_id', data.file_id);
                    sessionStorage.setItem('file_columns', JSON.stringify(data.file_columns));
                    sessionStorage.setItem('system_fields', JSON.stringify(data.system_fields));
                    sessionStorage.setItem('suggested_mapping', JSON.stringify(data.suggested_mapping || {}));
                    
                    setTimeout(() => {
                        window.location.href = '/mapping?file_id=' + data.file_id;
                    }, 1000);
                } else {
                    messageDiv.innerHTML = '<div class="error">Error: ' + data.error + '</div>';
                }
            } catch (error) {
                messageDiv.innerHTML = '<div class="error">Error: ' + error.message + '</div>';
            }
        });
    </script>
</body>
</html>

