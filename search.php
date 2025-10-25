<?php
/**
 * Advanced Search Page
 * Multi-criteria search with dynamic filtering
 */

require_once '../config/database.php';

$pageTitle = "Advanced Search";
$root = "../";

// Get unique crime types for dropdown
$crimeTypes = getAll("SELECT DISTINCT case_type AS Crime_Type FROM Case_Details WHERE case_type IS NOT NULL ORDER BY case_type");

// Get all blocks for dropdown
$blocks = getAll("SELECT block_id, block_name, block_type FROM Block ORDER BY block_name");

// Get all cells for dropdown (will be filtered by JS when block is selected)
$allCells = getAll("SELECT cell_id, cell_number, block_id FROM Cell ORDER BY cell_number");

include '../includes/header.php';
include '../includes/nav.php';
?>

<div class="main-content">
    <div class="container">
        <h1 class="page-title">🔍 Advanced Prisoner Search</h1>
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
                            <label class="form-label">Prisoner Name</label>
                            <input type="text" name="name" id="name" class="form-control" 
                                   placeholder="Search by name...">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Gender</label>
                            <select name="gender" id="gender" class="form-control">
                                <option value="">All Genders</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Block</label>
                            <select name="block_id" id="block_id" class="form-control" onchange="filterCells()">
                                <option value="">All Blocks</option>
                                <?php foreach($blocks as $block): ?>
                                    <option value="<?= $block['block_id'] ?>">
                                        <?= htmlspecialchars($block['block_name']) ?> (<?= htmlspecialchars($block['block_type']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Cell Number</label>
                            <input type="text" name="cell_number" id="cell_number" class="form-control" 
                                   list="cellList" placeholder="Type or select cell number..." 
                                   oninput="filterCellDatalist()">
                            <datalist id="cellList">
                                <?php foreach($allCells as $cell): ?>
                                    <option value="<?= htmlspecialchars($cell['cell_number']) ?>" data-block="<?= $cell['block_id'] ?>">
                                <?php endforeach; ?>
                            </datalist>
                            <small style="color: #666;">Select a block first to filter cells</small>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Block Type</label>
                            <select name="block_type" id="block_type" class="form-control">
                                <option value="">All Block Types</option>
                                <option value="Minimum Security">Minimum Security</option>
                                <option value="Medium Security">Medium Security</option>
                                <option value="Maximum Security">Maximum Security</option>
                                <option value="Administrative">Administrative</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Crime Type</label>
                            <select name="crime_type" id="crime_type" class="form-control">
                                <option value="">All Crime Types</option>
                                <?php foreach($crimeTypes as $crime): ?>
                                    <option value="<?php echo htmlspecialchars($crime['Crime_Type']); ?>">
                                        <?php echo htmlspecialchars($crime['Crime_Type']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Behavior Status</label>
                            <select name="behavior_status" id="behavior_status" class="form-control">
                                <option value="">All Status</option>
                                <option value="Active">Active</option>
                                <option value="Released">Released</option>
                                <option value="Transferred">Transferred</option>
                                <option value="Deceased">Deceased</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Admission Date From</label>
                            <input type="date" name="admission_from" id="admission_from" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Admission Date To</label>
                            <input type="date" name="admission_to" id="admission_to" class="form-control">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Release Date From</label>
                            <input type="date" name="release_from" id="release_from" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Release Date To</label>
                            <input type="date" name="release_to" id="release_to" class="form-control">
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                        <button type="submit" class="btn btn-primary">
                            🔍 Search Prisoners
                        </button>
                        <button type="button" onclick="clearForm()" class="btn btn-secondary">
                            � Clear Filters
                        </button>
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
                    Prisoners Found
                </p>
            </div>
            
            <div class="card">
                <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                    <h2 class="card-title">Search Results</h2>
                    <span id="resultBadge" class="badge badge-primary" style="font-size: 1rem; padding: 0.5rem 1rem;">
                        Found: 0 prisoners
                    </span>
                </div>
                <div class="card-body">
                    <div id="resultsContent"></div>
                </div>
            </div>
        </div>
        
        <!-- Initial Message -->
        <div id="initialMessage" class="alert alert-info" style="margin-top: 1.5rem;">
            <strong>👆 Use the search filters above</strong> to find prisoners by name, gender, block type, crime type, and more.
        </div>
        
        <!-- Search Tips -->
        <div class="card" style="margin-top: 2rem;">
            <div class="card-header">
                <h3 class="card-title">💡 Search Tips</h3>
            </div>
            <div class="card-body">
                <ul>
                    <li><strong>Name Search:</strong> Partial matches supported. Enter any part of the name.</li>
                    <li><strong>Date Ranges:</strong> Use both "From" and "To" dates for better results.</li>
                    <li><strong>Multiple Criteria:</strong> Combine multiple filters for precise searches (uses AND logic).</li>
                    <li><strong>Crime Type:</strong> Select from existing crime types or leave blank for all.</li>
                    <li><strong>Instant Results:</strong> Search results appear instantly without page refresh.</li>
                </ul>
            </div>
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
    fetch(`../actions/search-prisoner-ajax.php?${params}`)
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
        `Prisoner${count !== 1 ? 's' : ''} Found`;
    document.getElementById('resultBadge').textContent = 
        `Found: ${count} prisoner${count !== 1 ? 's' : ''}`;
    
    const resultsContent = document.getElementById('resultsContent');
    
    if (count > 0) {
        // Build table
        let html = `
            <div style="background: #e8f4f8; padding: 1rem; border-radius: 5px; margin-bottom: 1rem; border-left: 4px solid #3498db;">
                <strong style="font-size: 1.1rem; color: #2c3e50;">
                    ✓ Found ${count} matching prisoner${count !== 1 ? 's' : ''}
                </strong>
            </div>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Gender</th>
                            <th>Age</th>
                            <th>Case Number</th>
                            <th>Crime Type</th>
                            <th>Sentence</th>
                            <th>Block</th>
                            <th>Cell</th>
                            <th>Admission Date</th>
                            <th>Release Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
        `;
        
        results.forEach(prisoner => {
            const statusClass = prisoner.Behavior_Status === 'Active' ? 'success' : 
                              (prisoner.Behavior_Status === 'Released' ? 'info' : 
                              (prisoner.Behavior_Status === 'Transferred' ? 'warning' : 'danger'));
            
            const blockClass = prisoner.Block_Type === 'Maximum Security' ? 'danger' : 
                             (prisoner.Block_Type === 'Medium Security' ? 'warning' : 'success');
            
            const age = prisoner.DOB ? calculateAge(prisoner.DOB) : 'N/A';
            const admissionDate = formatDate(prisoner.Admission_Date);
            const releaseDate = prisoner.Release_Date ? formatDate(prisoner.Release_Date) : 'N/A';
            
            const blockDisplay = prisoner.Block_Name ? 
                `<span class="badge badge-${blockClass}" style="white-space: nowrap;">${escapeHtml(prisoner.Block_Name)}</span>` : 
                '<span class="badge badge-secondary">N/A</span>';
            
            html += `
                <tr>
                    <td>${prisoner.Prisoner_ID}</td>
                    <td><strong>${escapeHtml(prisoner.Name)}</strong></td>
                    <td>${escapeHtml(prisoner.Gender)}</td>
                    <td>${age}</td>
                    <td>${escapeHtml(prisoner.Case_Number || 'N/A')}</td>
                    <td>${escapeHtml(prisoner.Crime_Type || 'N/A')}</td>
                    <td>${prisoner.Sentence_Years || 'N/A'} years</td>
                    <td style="white-space: nowrap;">${blockDisplay}</td>
                    <td style="white-space: nowrap;">${escapeHtml(prisoner.Cell_Number || 'N/A')}</td>
                    <td>${admissionDate}</td>
                    <td>${releaseDate}</td>
                    <td><span class="badge badge-${statusClass}">${escapeHtml(prisoner.Behavior_Status)}</span></td>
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

function calculateAge(dob) {
    const birthDate = new Date(dob);
    const today = new Date();
    let age = today.getFullYear() - birthDate.getFullYear();
    const monthDiff = today.getMonth() - birthDate.getMonth();
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
        age--;
    }
    return age;
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { 
        month: 'short', 
        day: '2-digit', 
        year: 'numeric' 
    });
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
    filterCells(); // Reset cell filter
}

// Store all cells data for filtering
const allCellsData = <?= json_encode($allCells) ?>;

function filterCells() {
    const selectedBlockId = document.getElementById('block_id').value;
    const cellInput = document.getElementById('cell_number');
    const datalist = document.getElementById('cellList');
    
    // Clear current datalist
    datalist.innerHTML = '';
    
    // Filter cells by selected block
    const filteredCells = selectedBlockId 
        ? allCellsData.filter(cell => cell.block_id == selectedBlockId)
        : allCellsData;
    
    // Populate datalist with filtered cells
    filteredCells.forEach(cell => {
        const option = document.createElement('option');
        option.value = cell.cell_number;
        datalist.appendChild(option);
    });
    
    // Clear cell input if no block selected or current value not in filtered list
    if (cellInput.value && selectedBlockId) {
        const isValid = filteredCells.some(cell => cell.cell_number === cellInput.value);
        if (!isValid) {
            cellInput.value = '';
        }
    }
}

function filterCellDatalist() {
    const input = document.getElementById('cell_number');
    const filter = input.value.toUpperCase();
    const selectedBlockId = document.getElementById('block_id').value;
    const datalist = document.getElementById('cellList');
    
    // Clear and repopulate with matching cells
    datalist.innerHTML = '';
    
    const filteredCells = selectedBlockId 
        ? allCellsData.filter(cell => cell.block_id == selectedBlockId)
        : allCellsData;
    
    filteredCells
        .filter(cell => cell.cell_number.toUpperCase().includes(filter))
        .forEach(cell => {
            const option = document.createElement('option');
            option.value = cell.cell_number;
            datalist.appendChild(option);
        });
}
</script>

<?php include '../includes/footer.php'; ?>
