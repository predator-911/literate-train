-- LeadFlow Manager Seed Data
-- Insert sample leads

INSERT INTO leads (leadId, customer_name, mobile_number, enquiry_for, status, rejection_reason, agent_id, agent_name, created_date, updated_date) VALUES
('LD20240101-001', 'Ramesh Kumar', '9876543210', 'Samsung', 'pending', NULL, 101, 'Ajay Singh', NOW(), NOW()),
('LD20240101-002', 'Priya Mehta', '9988776655', 'Apple', 'approved', NULL, 102, 'Rohan', NOW(), NOW()),
('LD20240101-003', 'John Mathew', '9123456780', 'Pixel', 'rejected', 'Wrong details', 103, 'Sneha', NOW(), NOW()),
('LD20240101-004', 'Arjun Verma', '9090909090', 'Samsung', 'pending', NULL, 101, 'Ajay Singh', NOW(), NOW()),
('LD20240101-005', 'Kriti Sharma', '9091234567', 'Apple', 'pending', NULL, 102, 'Rohan', NOW(), NOW()),
('LD20240101-006', 'Anjali Patel', '9876543211', 'Pixel', 'approved', NULL, 103, 'Sneha', NOW(), NOW());

