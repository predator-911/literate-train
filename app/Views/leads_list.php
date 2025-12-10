<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leads List - LeadFlow Manager</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 1400px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { margin-bottom: 20px; color: #333; }
        .filters { background: #f8f9fa; padding: 20px; border-radius: 4px; margin-bottom: 20px; }
        .filter-row { display: flex; gap: 15px; margin-bottom: 10px; flex-wrap: wrap; }
        .filter-group { flex: 1; min-width: 200px; }
        .filter-group label { display: block; margin-bottom: 5px; font-weight: bold; font-size: 14px; }
        .filter-group input, .filter-group select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        button { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
        button:hover { background: #0056b3; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table th, table td { padding: 12px; text-align: left; border: 1px solid #ddd; }
        table th { background: #007bff; color: white; position: sticky; top: 0; }
        table tr:nth-child(even) { background: #f8f9fa; }
        .status-pending { color: #ffc107; font-weight: bold; }
        .status-approved { color: #28a745; font-weight: bold; }
        .status-rejected { color: #dc3545; font-weight: bold; }
        .pagination { margin-top: 20px; text-align: center; }
        .pagination button { margin: 0 5px; }
        .nav { margin-bottom: 20px; }
        .nav a { color: #007bff; text-decoration: none; margin-right: 15px; }
        .loading { text-align: center; padding: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="/">Home</a>
            <a href="/upload">Upload</a>
            <a href="/leads-list">Leads List</a>
        </div>
        
        <h1>Leads List</h1>
        
        <div class="filters">
            <div class="filter-row">
                <div class="filter-group">
                    <label>Status:</label>
                    <select id="filterStatus">
                        <option value="">All</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Enquiry For:</label>
                    <input type="text" id="filterEnquiry" placeholder="e.g., Samsung, Apple">
                </div>
                <div class="filter-group">
                    <label>Agent Name:</label>
                    <input type="text" id="filterAgent" placeholder="Agent name">
                </div>
            </div>
            <div class="filter-row">
                <div class="filter-group">
                    <label>From Date:</label>
                    <input type="date" id="filterFromDate">
                </div>
                <div class="filter-group">
                    <label>To Date:</label>
                    <input type="date" id="filterToDate">
                </div>
                <div class="filter-group" style="display: flex; align-items: flex-end;">
                    <button onclick="applyFilters()">Apply Filters</button>
                    <button onclick="resetFilters()" style="background: #6c757d; margin-left: 10px;">Reset</button>
                </div>
            </div>
        </div>
        
        <div id="loading" class="loading" style="display: none;">Loading...</div>
        <div id="leadsTable"></div>
        <div id="pagination"></div>
    </div>

    <script>
        let currentPage = 1;
        const perPage = 20;
        
        // Load leads on page load
        window.addEventListener('DOMContentLoaded', () => {
            loadLeads();
        });
        
        function getFilters() {
            return {
                status: document.getElementById('filterStatus').value,
                enquiry_for: document.getElementById('filterEnquiry').value,
                agent_name: document.getElementById('filterAgent').value,
                from_date: document.getElementById('filterFromDate').value,
                to_date: document.getElementById('filterToDate').value
            };
        }
        
        async function loadLeads(page = 1) {
            currentPage = page;
            const filters = getFilters();
            const params = new URLSearchParams({
                page: page,
                per_page: perPage,
                ...Object.fromEntries(Object.entries(filters).filter(([_, v]) => v))
            });
            
            document.getElementById('loading').style.display = 'block';
            document.getElementById('leadsTable').innerHTML = '';
            
            try {
                const response = await fetch('/leads?' + params.toString());
                const data = await response.json();
                
                document.getElementById('loading').style.display = 'none';
                
                if (data.ok) {
                    renderLeads(data.data);
                    renderPagination(data.pagination);
                } else {
                    document.getElementById('leadsTable').innerHTML = '<p style="color: red;">Error: ' + data.error + '</p>';
                }
            } catch (error) {
                document.getElementById('loading').style.display = 'none';
                document.getElementById('leadsTable').innerHTML = '<p style="color: red;">Error: ' + error.message + '</p>';
            }
        }
        
        function renderLeads(leads) {
            if (leads.length === 0) {
                document.getElementById('leadsTable').innerHTML = '<p>No leads found.</p>';
                return;
            }
            
            let html = '<table><thead><tr><th>Lead ID</th><th>Customer Name</th><th>Mobile</th><th>Enquiry For</th><th>Status</th><th>Agent Name</th><th>Created Date</th><th>Updated Date</th></tr></thead><tbody>';
            
            leads.forEach(lead => {
                const statusClass = 'status-' + lead.status;
                html += `
                    <tr>
                        <td>${lead.leadId}</td>
                        <td>${lead.customer_name}</td>
                        <td>${lead.mobile_number}</td>
                        <td>${lead.enquiry_for}</td>
                        <td class="${statusClass}">${lead.status}</td>
                        <td>${lead.agent_name || '-'}</td>
                        <td>${new Date(lead.created_date).toLocaleString()}</td>
                        <td>${new Date(lead.updated_date).toLocaleString()}</td>
                    </tr>
                `;
            });
            
            html += '</tbody></table>';
            document.getElementById('leadsTable').innerHTML = html;
        }
        
        function renderPagination(pagination) {
            if (pagination.total_pages <= 1) {
                document.getElementById('pagination').innerHTML = '';
                return;
            }
            
            let html = '<div class="pagination">';
            
            if (pagination.page > 1) {
                html += `<button onclick="loadLeads(${pagination.page - 1})">Previous</button>`;
            }
            
            html += ` <span>Page ${pagination.page} of ${pagination.total_pages} (Total: ${pagination.total})</span> `;
            
            if (pagination.page < pagination.total_pages) {
                html += `<button onclick="loadLeads(${pagination.page + 1})">Next</button>`;
            }
            
            html += '</div>';
            document.getElementById('pagination').innerHTML = html;
        }
        
        function applyFilters() {
            loadLeads(1);
        }
        
        function resetFilters() {
            document.getElementById('filterStatus').value = '';
            document.getElementById('filterEnquiry').value = '';
            document.getElementById('filterAgent').value = '';
            document.getElementById('filterFromDate').value = '';
            document.getElementById('filterToDate').value = '';
            loadLeads(1);
        }
    </script>
</body>
</html>

