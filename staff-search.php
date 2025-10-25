<?php
/**
 * Staff Advanced Search Page
 */

require_once '../config/database.php';

$pageTitle = "Staff Search";
$root = "../";

include '../includes/header.php';
include '../includes/nav.php';

// Get all roles for dropdown
$roles = getAll("SELECT DISTINCT role FROM Staff WHERE role IS NOT NULL AND role != '' ORDER BY role");
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1>🔍 Staff Advanced Search</h1>
            <p class="page-subtitle">Search and filter staff members with advanced criteria</p>
        </div>
        <a href="staff.php" class="btn btn-secondary">← Back to Staff Management</a>
    </div>

    <?php if(isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Search Form -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-header">
            <h3>Search Filters</h3>
        </div>
        <div class="card-body">
            <form id="searchForm" onsubmit="performSearch(event)">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" id="name" class="form-control" 
                               placeholder="First or Last Name">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Role</label>
                        <select name="role" id="role" class="form-control">
                            <option value="">All Roles</option>
                            <?php foreach($roles as $r): ?>
                                <option value="<?php echo htmlspecialchars($r['role']); ?>">
                                    <?php echo htmlspecialchars($r['role']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="status" class="form-control">
                            <option value="">All Statuses</option>
                            <option value="Active">Active</option>
                            <option value="On Leave">On Leave</option>
                            <option value="Retired">Retired</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" id="phone" class="form-control" 
                               placeholder="Phone number">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="email" class="form-control" 
                               placeholder="Email address">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Hire Date From</label>
                        <input type="date" name="hire_date_from" id="hire_date_from" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Hire Date To</label>
                        <input type="date" name="hire_date_to" id="hire_date_to" class="form-control">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Min Salary ($)</label>
                        <input type="number" name="min_salary" id="min_salary" class="form-control" 
                               placeholder="30000" step="1000">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Max Salary ($)</label>
                        <input type="number" name="max_salary" id="max_salary" class="form-control" 
                               placeholder="100000" step="1000">
                    </div>
                </div>

                <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1rem;">
                    <button type="button" onclick="clearForm()" class="btn btn-secondary">Clear Filters</button>
                    <button type="submit" class="btn btn-primary">🔍 Search</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Loading Indicator -->
    <div id="loadingIndicator" style="display: none; text-align: center; padding: 2rem;">
        <div style="display: inline-block; width: 50px; height: 50px; border: 5px solid #f3f3f3; border-top: 5px solid #667eea; border-radius: 50%; animation: spin 1s linear infinite;"></div>
        <p style="margin-top: 1rem; color: #667eea; font-weight: 600;">Searching...</p>
    </div>

    <!-- Results Section -->
    <div id="resultsSection" style="display: none;">
        
        <!-- Result Count - Large Display -->
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                    color: white; 
                    padding: 2rem; 
                    border-radius: 12px; 
                    margin-bottom: 2rem;
                    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
                    text-align: center;">
            <h2 id="resultCountLarge" style="margin: 0; font-size: 2.5rem; font-weight: 700;">0</h2>
            <p id="resultCountText" style="margin: 0.5rem 0 0 0; font-size: 1.2rem; opacity: 0.95;">
                Staff Members Found
            </p>
        </div>

        <div class="card">
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3>Search Results</h3>
                <span id="resultBadge" class="badge badge-primary" style="font-size: 1rem; padding: 0.5rem 1rem;">
                    Found: 0 staff members
                </span>
            </div>
            <div class="card-body">
                <div id="resultsContent"></div>
            </div>
        </div>
    </div>

    <!-- Initial Message -->
    <div id="initialMessage" class="alert alert-info">
        <strong>👆 Use the search filters above</strong> to find staff members by name, role, status, and more.
    </div>
</div>

<style>
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>

<script>
function performSearch(event) {
    event.preventDefault();
    
    // Hide initial message
    document.getElementById('initialMessage').style.display = 'none';
    
    // Show loading indicator
    document.getElementById('loadingIndicator').style.display = 'block';
    document.getElementById('resultsSection').style.display = 'none';
    
    // Get form data
    const formData = new FormData(document.getElementById('searchForm'));
    const params = new URLSearchParams(formData).toString();
    
    // Perform AJAX request
    fetch(`../actions/search-staff-ajax.php?${params}`)
        .then(response => response.json())
        .then(data => {
            // Hide loading
            document.getElementById('loadingIndicator').style.display = 'none';
            
            if (data.success) {
                displayResults(data.results, data.count);
                
                // Smooth scroll to results
                setTimeout(() => {
                    document.getElementById('resultsSection').scrollIntoView({ 
                        behavior: 'smooth', 
                        block: 'start' 
                    });
                }, 100);
            } else {
                alert('Error: ' + data.error);
            }
        })
        .catch(error => {
            document.getElementById('loadingIndicator').style.display = 'none';
            alert('Search failed: ' + error.message);
        });
}

function displayResults(results, count) {
    // Update count displays
    document.getElementById('resultCountLarge').textContent = count;
    document.getElementById('resultCountText').textContent = 
        `Staff Member${count !== 1 ? 's' : ''} Found`;
    document.getElementById('resultBadge').textContent = 
        `Found: ${count} staff member${count !== 1 ? 's' : ''}`;
    
    const resultsContent = document.getElementById('resultsContent');
    
    if (count > 0) {
        // Build table
        let html = `
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Role</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Hire Date</th>
                            <th>Years</th>
                            <th>Salary</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
        `;
        
        results.forEach(member => {
            const roleClass = ['Doctor', 'Nurse'].includes(member.role) ? 'success' : 
                            (['Warden', 'Administrator'].includes(member.role) ? 'danger' : 'info');
            
            const statusClass = member.status === 'Active' ? 'success' : 
                              (member.status === 'On Leave' ? 'warning' : 'secondary');
            
            const hireDate = new Date(member.hire_date);
            const formattedDate = hireDate.toLocaleDateString('en-US', { 
                month: 'short', day: '2-digit', year: 'numeric' 
            });
            
            html += `
                <tr>
                    <td>${member.staff_id}</td>
                    <td><strong>${escapeHtml(member.name)}</strong></td>
                    <td><span class="badge badge-${roleClass}">${escapeHtml(member.role)}</span></td>
                    <td>${escapeHtml(member.phone || 'N/A')}</td>
                    <td>${escapeHtml(member.email || 'N/A')}</td>
                    <td>${formattedDate}</td>
                    <td>${member.years_of_service} years</td>
                    <td>$${parseFloat(member.salary).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                    <td><span class="badge badge-${statusClass}">${escapeHtml(member.status)}</span></td>
                </tr>
            `;
        });
        
        html += `
                    </tbody>
                </table>
            </div>
            <div style="text-align: center; margin-top: 1.5rem; padding: 1rem; background: #f8f9fa; border-radius: 8px;">
                <strong style="font-size: 1.1rem; color: #667eea;">
                    📊 Showing ${count} result${count !== 1 ? 's' : ''}
                </strong>
            </div>
        `;
        
        resultsContent.innerHTML = html;
    } else {
        resultsContent.innerHTML = `
            <div class="alert alert-info">
                <strong>No results found.</strong> Try adjusting your search filters.
            </div>
        `;
    }
    
    // Show results section
    document.getElementById('resultsSection').style.display = 'block';
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function clearForm() {
    document.getElementById('searchForm').reset();
    document.getElementById('resultsSection').style.display = 'none';
    document.getElementById('initialMessage').style.display = 'block';
}
</script>

<?php include '../includes/footer.php'; ?>
