<?php
/**
 * Advanced Guard Search Page
 * Multi-criteria search with dynamic filtering
 */

require_once '../config/database.php';

$pageTitle = "Guard Search";
$root = "../";

// Get all blocks for dropdown
$blocks = getAll("SELECT block_id AS Block_ID, block_name AS Block_Name, block_type AS Block_Type FROM Block ORDER BY block_name");

include '../includes/header.php';
include '../includes/nav.php';
?>

<div class="main-content">
    <div class="container">
        <h1 class="page-title">🔍 Advanced Guard Search</h1>
        <p class="page-description">Multi-criteria search with dynamic query building</p>
        
        <!-- Search Form -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Search Criteria</h2>
            </div>
            <div class="card-body">
                <form id="searchForm" onsubmit="performSearch(event)">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Guard Name</label>
                            <input type="text" name="name" id="name" class="form-control" 
                                   placeholder="First or Last Name">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Badge Number</label>
                            <input type="text" name="badge" id="badge" class="form-control" 
                                   placeholder="e.g., GRD-001">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Shift</label>
                            <select name="shift" id="shift" class="form-control">
                                <option value="">All Shifts</option>
                                <option value="Morning">Morning</option>
                                <option value="Evening">Evening</option>
                                <option value="Night">Night</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Status</label>
                            <select name="status" id="status" class="form-control">
                                <option value="">All Status</option>
                                <option value="Active">Active</option>
                                <option value="On Leave">On Leave</option>
                                <option value="Retired">Retired</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Assigned Block</label>
                            <select name="block" id="block" class="form-control">
                                <option value="">All Blocks</option>
                                <?php foreach($blocks as $block): ?>
                                    <option value="<?php echo $block['Block_ID']; ?>">
                                        <?php echo htmlspecialchars($block['Block_Name'] . ' (' . $block['Block_Type'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" id="phone" class="form-control" 
                                   placeholder="555-1234">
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
                    
                    <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                        <button type="submit" class="btn btn-primary">
                            🔍 Search Guards
                        </button>
                        <button type="button" onclick="clearForm()" class="btn btn-secondary">
                            🔄 Clear Filters
                        </button>
                        <a href="guards.php" class="btn btn-secondary">
                            ← Back to Guards
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Loading Indicator -->
        <div id="loadingIndicator" style="display: none; text-align: center; padding: 2rem; margin-top: 1.5rem;">
            <div style="display: inline-block; width: 50px; height: 50px; border: 5px solid #f3f3f3; border-top: 5px solid #3498db; border-radius: 50%; animation: spin 1s linear infinite;"></div>
            <p style="margin-top: 1rem; color: #3498db; font-weight: 600;">Searching...</p>
        </div>
        
        <!-- Search Results -->
        <div id="resultsSection" style="display: none; margin-top: 1.5rem;">
            <div class="card" style="background: linear-gradient(135deg, #3498db, #2980b9); color: white; padding: 2rem; border-radius: 12px; margin-bottom: 1.5rem; box-shadow: 0 4px 15px rgba(52, 152, 219, 0.4); text-align: center;">
                <h2 id="resultCountLarge" style="margin: 0; font-size: 2.5rem; font-weight: 700; color: white;">0</h2>
                <p id="resultCountText" style="margin: 0.5rem 0 0 0; font-size: 1.2rem; opacity: 0.95; color: white;">
                    Guards Found
                </p>
            </div>
            
            <div class="card">
                <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                    <h2 class="card-title">Search Results</h2>
                    <span id="resultBadge" class="badge badge-primary" style="font-size: 1rem; padding: 0.5rem 1rem;">
                        Found: 0 guards
                    </span>
                </div>
                <div class="card-body">
                    <div id="resultsContent"></div>
                </div>
            </div>
        </div>
        
        <!-- Initial Message -->
        <div id="initialMessage" class="alert alert-info" style="margin-top: 1.5rem;">
            <strong>👆 Use the search filters above</strong> to find guards by name, badge number, shift, and more.
        </div>
        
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
    fetch(`../actions/search-guard-ajax.php?${params}`)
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
        `Guard${count !== 1 ? 's' : ''} Found`;
    document.getElementById('resultBadge').textContent = 
        `Found: ${count} guard${count !== 1 ? 's' : ''}`;
    
    const resultsContent = document.getElementById('resultsContent');
    
    if (count > 0) {
        // Build table
        let html = `
            <div style="background: #e8f4f8; padding: 1rem; border-radius: 5px; margin-bottom: 1rem; border-left: 4px solid #3498db;">
                <strong style="font-size: 1.1rem; color: #2c3e50;">
                    ✓ Found ${count} matching guard${count !== 1 ? 's' : ''}
                </strong>
            </div>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Badge #</th>
                            <th>Name</th>
                            <th>Shift</th>
                            <th>Phone</th>
                            <th>Hire Date</th>
                            <th>Years</th>
                            <th>Block</th>
                            <th>Visits</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
        `;
        
        results.forEach(guard => {
            const shiftClass = guard.shift === 'Morning' ? 'success' : 
                             (guard.shift === 'Evening' ? 'warning' : 'secondary');
            
            const statusClass = guard.status === 'Active' ? 'success' : 
                              (guard.status === 'On Leave' ? 'warning' : 'secondary');
            
            const hireDate = new Date(guard.hire_date);
            const formattedDate = hireDate.toLocaleDateString('en-US', { 
                month: 'short', day: '2-digit', year: 'numeric' 
            });
            
            const blockDisplay = guard.block_name ? 
                `<span class="badge badge-info">${escapeHtml(guard.block_name)}</span>` : 
                '<span class="badge badge-secondary">Unassigned</span>';
            
            html += `
                <tr>
                    <td>${guard.guard_id}</td>
                    <td><strong>${escapeHtml(guard.badge_number)}</strong></td>
                    <td>${escapeHtml(guard.name)}</td>
                    <td><span class="badge badge-${shiftClass}">${escapeHtml(guard.shift)}</span></td>
                    <td>${escapeHtml(guard.phone || 'N/A')}</td>
                    <td>${formattedDate}</td>
                    <td>${guard.years_of_service} years</td>
                    <td>${blockDisplay}</td>
                    <td>${guard.visits_supervised}</td>
                    <td><span class="badge badge-${statusClass}">${escapeHtml(guard.status)}</span></td>
                </tr>
            `;
        });
        
        html += `
                    </tbody>
                </table>
            </div>
            <div style="text-align: center; margin-top: 1.5rem; padding: 1rem; background: #f8f9fa; border-radius: 8px;">
                <strong style="font-size: 1.1rem; color: #3498db;">
                    📊 Showing ${count} result${count !== 1 ? 's' : ''}
                </strong>
            </div>
        `;
        
        resultsContent.innerHTML = html;
    } else {
        resultsContent.innerHTML = `
            <div class="alert alert-info">
                <strong>No results found.</strong> Try adjusting your search criteria.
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
