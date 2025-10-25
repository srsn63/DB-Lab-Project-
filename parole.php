<?php
require_once '../config/database.php';
include '../includes/header.php';
include '../includes/nav.php';

// Handle delete
if (isset($_GET['delete'])) {
    try {
        // Use actual column name in DB schema: parole_id
        execute("DELETE FROM Parole WHERE parole_id = ?", [$_GET['delete']]);
        $success = "Parole application deleted successfully!";
    } catch (Exception $e) {
        $error = "Error deleting parole application: " . $e->getMessage();
    }
}

// Get all parole applications
// Fetch paroles with normalized fields
$paroles = getAll("
    SELECT 
        pa.*,
        CONCAT(p.first_name, ' ', p.last_name) as Prisoner_Name,
        LPAD(p.prisoner_id,6,'0') as Prisoner_Number,
        p.admission_date as Sentence_Start,
        p.release_date as Sentence_End,
        TIMESTAMPDIFF(YEAR, p.admission_date, CURDATE()) as Years_Served,
        DATEDIFF(p.release_date, CURDATE()) as Days_Until_Full_Release,
        CASE 
            WHEN pa.status IN ('Approved','Rejected') THEN pa.status
            WHEN pa.status = 'Pending' AND pa.hearing_date > CURDATE() THEN 'Scheduled'
            WHEN pa.status = 'Pending' AND pa.hearing_date = CURDATE() THEN 'Today'
            WHEN pa.status = 'Pending' AND pa.hearing_date < CURDATE() THEN 'Overdue'
            ELSE pa.status
        END as Current_Status
    FROM Parole pa
    JOIN Prisoner p ON pa.prisoner_id = p.prisoner_id
    ORDER BY pa.parole_id DESC
");

// Get prisoners for dropdown (only those eligible for parole)
$prisoners = getAll("
    SELECT 
        p.prisoner_id as Prisoner_ID,
        CONCAT(p.first_name, ' ', p.last_name) as Name,
        LPAD(p.prisoner_id,6,'0') as Prisoner_Number,
        TIMESTAMPDIFF(YEAR, p.admission_date, CURDATE()) as Years_Served
    FROM Prisoner p
    WHERE p.release_date > CURDATE()
    ORDER BY p.first_name, p.last_name
");
?>

<div class="container">
    <div class="page-header">
        <h1>🔓 Parole Applications</h1>
        <p>Manage parole hearings and early release applications</p>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>

    <div class="action-bar">
        <button class="btn btn-primary" onclick="openModal('addParoleModal')">
            <span>➕</span> Add Parole Application
        </button>
        <button class="btn btn-secondary" onclick="toggleAdvancedSearch()">
            <span>🔍</span> Advanced Search
        </button>
    </div>

    <!-- Advanced Search Panel -->
    <div id="advancedSearchPanel" class="search-panel" style="display: none;">
        <div class="card">
            <div class="card-header">
                <h3>🔍 Advanced Parole Applications Search</h3>
            </div>
            <form id="paroleSearchForm" onsubmit="performParoleSearch(event)">
                <div class="form-row">
                    <div class="form-group">
                        <label for="search_prisoner_name">Prisoner Name</label>
                        <input type="text" id="search_prisoner_name" name="prisoner_name" placeholder="Search by prisoner name...">
                    </div>
                    <div class="form-group">
                        <label for="search_status">Application Status</label>
                        <select id="search_status" name="status">
                            <option value="">All Statuses</option>
                            <option value="Pending">Pending</option>
                            <option value="Approved">Approved</option>
                            <option value="Rejected">Rejected</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="search_application_date_from">Application Date From</label>
                        <input type="date" id="search_application_date_from" name="application_date_from">
                    </div>
                    <div class="form-group">
                        <label for="search_application_date_to">Application Date To</label>
                        <input type="date" id="search_application_date_to" name="application_date_to">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="search_hearing_date_from">Hearing Date From</label>
                        <input type="date" id="search_hearing_date_from" name="hearing_date_from">
                    </div>
                    <div class="form-group">
                        <label for="search_hearing_date_to">Hearing Date To</label>
                        <input type="date" id="search_hearing_date_to" name="hearing_date_to">
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <span class="loading-spinner" id="searchSpinner" style="display: none;"></span>
                        Search Applications
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="clearParoleSearch()">Clear</button>
                </div>
            </form>
            
            <!-- Search Tips -->
            <div class="search-tips" style="margin-top: 1.5rem; padding: 1rem; background: #f8f9fa; border-radius: 8px; border-left: 4px solid #27ae60;">
                <h4 style="margin: 0 0 0.5rem 0; color: #27ae60; font-size: 0.95rem;">💡 Search Tips</h4>
                <ul style="margin: 0; padding-left: 1.5rem; font-size: 0.9rem; color: #555;">
                    <li>Leave fields empty to search all applications</li>
                    <li>Use date ranges to find applications within specific periods</li>
                    <li>Filter by status to review pending, approved, or rejected applications</li>
                    <li>Prisoner name search matches first and last names</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Search Results -->
    <div id="searchResults" style="display: none;">
        <!-- Loading Indicator -->
        <div id="loadingIndicator" style="display: none; text-align: center; padding: 2rem;">
            <div class="loading-spinner" style="margin: 0 auto 1rem;"></div>
            <p style="color: #666;">Searching parole applications...</p>
        </div>
        
        <!-- Result Count Card -->
        <div class="card" id="resultCountCard" style="display: none; margin-bottom: 1.5rem; background: linear-gradient(135deg, #27ae60, #229954); color: white;">
            <div style="padding: 1.5rem; text-align: center;">
                <div style="font-size: 3rem; font-weight: bold; margin-bottom: 0.5rem;" id="resultCountLarge">0</div>
                <div style="font-size: 1.2rem;" id="resultCountText">Applications Found</div>
            </div>
        </div>
        
        <!-- Initial Message -->
        <div id="initialMsg" class="card" style="text-align: center; padding: 3rem;">
            <div style="font-size: 4rem; margin-bottom: 1rem;">🔍</div>
            <h3 style="margin: 0 0 0.5rem 0; color: #333;">Use Advanced Search</h3>
            <p style="margin: 0; color: #666;">Fill in the search criteria above and click "Search Applications" to find specific parole records.</p>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h3 id="searchResultsTitle">Search Results</h3>
                <button class="btn btn-secondary btn-sm" onclick="backToAllRecords()">← Back to All Applications</button>
            </div>
            <div id="searchResultsTable"></div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid" id="statsGrid" style="margin-bottom: 2rem;">
        <?php
        $totalApplications = count($paroles);
        $pendingApplications = getOne("SELECT COUNT(*) as count FROM Parole WHERE Status = 'Pending'");
        $approvedApplications = getOne("SELECT COUNT(*) as count FROM Parole WHERE Status = 'Approved'");
        $rejectedApplications = getOne("SELECT COUNT(*) as count FROM Parole WHERE Status = 'Rejected'");
        ?>
        <div class="stat-card">
            <div class="stat-icon">📋</div>
            <div class="stat-details">
                <div class="stat-number"><?= $totalApplications ?></div>
                <div class="stat-label">Total Applications</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">⏳</div>
            <div class="stat-details">
                <div class="stat-number"><?= $pendingApplications['count'] ?></div>
                <div class="stat-label">Pending Review</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">✅</div>
            <div class="stat-details">
                <div class="stat-number"><?= $approvedApplications['count'] ?></div>
                <div class="stat-label">Approved</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">❌</div>
            <div class="stat-details">
                <div class="stat-number"><?= $rejectedApplications['count'] ?></div>
                <div class="stat-label">Rejected</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>All Parole Applications (<?= count($paroles) ?>)</h3>
        </div>
        <div class="table-container">
            <table id="paroleTable">
                <thead>
                    <tr>
                        <th>Parole ID</th>
                        <th>Prisoner</th>
                        <th>Prisoner Number</th>
                        <th>Years Served</th>
                        <th>Application Date</th>
                        <th>Hearing Date</th>
                        <th>Status</th>
                        <th>Full Release In</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($paroles as $parole): ?>
                        <tr>
                            <td><?= $parole['parole_id'] ?></td>
                            <td><?= htmlspecialchars($parole['Prisoner_Name']) ?></td>
                            <td><?= htmlspecialchars($parole['Prisoner_Number']) ?></td>
                            <td>
                                <span class="badge badge-info">
                                    <?= $parole['Years_Served'] ?> years
                                </span>
                            </td>
                            <td><?= date('M d, Y', strtotime($parole['application_date'])) ?></td>
                            <td><?= date('M d, Y', strtotime($parole['hearing_date'])) ?></td>
                            <td>
                                <span class="badge badge-<?= 
                                    $parole['Current_Status'] == 'Approved' ? 'success' : 
                                    ($parole['Current_Status'] == 'Rejected' ? 'danger' : 
                                    ($parole['Current_Status'] == 'Today' ? 'warning' :
                                    ($parole['Current_Status'] == 'Overdue' ? 'danger' : 'secondary')))
                                ?>">
                                    <?= $parole['Current_Status'] ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($parole['Days_Until_Full_Release'] > 0): ?>
                                    <?= $parole['Days_Until_Full_Release'] ?> days
                                <?php else: ?>
                                    <span class="badge badge-success">Released</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick='editParole(<?= json_encode($parole) ?>)'>Edit</button>
                                <?php if ($parole['status'] == 'Pending'): ?>
                                    <button class="btn btn-sm btn-success" onclick="updateParoleStatus(<?= $parole['parole_id'] ?>, 'Approved')">Approve</button>
                                    <button class="btn btn-sm btn-danger" onclick="updateParoleStatus(<?= $parole['parole_id'] ?>, 'Rejected')">Reject</button>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-danger" onclick="confirmDelete('parole.php?delete=<?= $parole['parole_id'] ?>', 'Parole Application #<?= $parole['parole_id'] ?>')">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Parole Application Modal -->
<div id="addParoleModal" class="modal">
    <div class="modal-content modal-large">
        <div class="modal-header">
            <h2>➕ Add Parole Application</h2>
            <span class="close" onclick="closeModal('addParoleModal')">&times;</span>
        </div>
        <form action="../actions/add-parole.php" method="POST">
            <div class="form-group">
                <label for="prisoner_id">Prisoner *</label>
                <select id="prisoner_id" name="prisoner_id" required>
                    <option value="">Select Prisoner</option>
                    <?php foreach ($prisoners as $prisoner): ?>
                        <option value="<?= $prisoner['Prisoner_ID'] ?>" data-years="<?= $prisoner['Years_Served'] ?>">
                            <?= htmlspecialchars($prisoner['Name']) ?> (<?= htmlspecialchars($prisoner['Prisoner_Number']) ?>) - <?= $prisoner['Years_Served'] ?> years served
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="application_date">Application Date *</label>
                    <input type="date" id="application_date" name="application_date" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group">
                    <label for="hearing_date">Hearing Date *</label>
                    <input type="date" id="hearing_date" name="hearing_date" required>
                </div>
            </div>

            <div class="form-group">
                <label for="status">Status *</label>
                <select id="status" name="status" required>
                    <option value="Pending">Pending</option>
                    <option value="Approved">Approved</option>
                    <option value="Rejected">Rejected</option>
                </select>
            </div>

            <div class="form-group">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="3" placeholder="Additional notes or comments about this parole application..."></textarea>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addParoleModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Submit Application</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Parole Application Modal -->
<div id="editParoleModal" class="modal">
    <div class="modal-content modal-large">
        <div class="modal-header">
            <h2>✏️ Edit Parole Application</h2>
            <span class="close" onclick="closeModal('editParoleModal')">&times;</span>
        </div>
        <form action="../actions/update-parole.php" method="POST">
            <input type="hidden" id="edit_parole_id" name="parole_id">
            
            <div class="form-group">
                <label for="edit_prisoner_id">Prisoner *</label>
                <select id="edit_prisoner_id" name="prisoner_id" required>
                    <?php foreach ($prisoners as $prisoner): ?>
                        <option value="<?= $prisoner['Prisoner_ID'] ?>">
                            <?= htmlspecialchars($prisoner['Name']) ?> (<?= htmlspecialchars($prisoner['Prisoner_Number']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="edit_application_date">Application Date *</label>
                    <input type="date" id="edit_application_date" name="application_date" required>
                </div>

                <div class="form-group">
                    <label for="edit_hearing_date">Hearing Date *</label>
                    <input type="date" id="edit_hearing_date" name="hearing_date" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="edit_status">Status *</label>
                    <select id="edit_status" name="status" required>
                        <option value="Pending">Pending</option>
                        <option value="Approved">Approved</option>
                        <option value="Rejected">Rejected</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="edit_decision_date">Decision Date</label>
                    <input type="date" id="edit_decision_date" name="decision_date">
                </div>
            </div>

            <div class="form-group">
                <label for="edit_notes">Notes</label>
                <textarea id="edit_notes" name="notes" rows="3" placeholder="Additional notes or comments..."></textarea>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editParoleModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Application</button>
            </div>
        </form>
    </div>
</div>

<style>
/* Search loading animation */
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.loading-spinner {
    border: 4px solid #f3f3f3;
    border-top: 4px solid #27ae60;
    border-radius: 50%;
    width: 40px;
    height: 40px;
    animation: spin 1s linear infinite;
    margin: 0 auto;
}

/* Search results table styling */
#searchResultsTable table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    border-radius: 8px;
    overflow: hidden;
}

#searchResultsTable table thead {
    display: table-header-group;
    background: linear-gradient(135deg, #27ae60, #229954);
}

#searchResultsTable table th {
    color: #fff;
    padding: 12px 15px;
    text-align: left;
    font-weight: 600;
    border-bottom: 2px solid #229954;
}

#searchResultsTable table tbody tr {
    border-bottom: 1px solid #f0f0f0;
    transition: background-color 0.2s;
}

#searchResultsTable table tbody tr:hover {
    background-color: #e8f8f5;
}

#searchResultsTable table td {
    padding: 12px 15px;
    color: #333;
}

#searchResultsTable .badge {
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 0.85rem;
    font-weight: 500;
}

#searchResultsTable .badge-success {
    background: #27ae60;
    color: white;
}

#searchResultsTable .badge-danger {
    background: #e74c3c;
    color: white;
}

#searchResultsTable .badge-warning {
    background: #f39c12;
    color: white;
}

#searchResultsTable .badge-info {
    background: #3498db;
    color: white;
}

#searchResultsTable .badge-secondary {
    background: #95a5a6;
    color: white;
}
</style>

<script>
function editParole(parole) {
    // Helper to get property with multiple possible keys (case variations)
    const getProp = (obj, ...keys) => {
        for (const key of keys) {
            if (obj[key] !== undefined && obj[key] !== null) return obj[key];
            const lower = key.toLowerCase();
            if (obj[lower] !== undefined && obj[lower] !== null) return obj[lower];
        }
        return '';
    };
    
    document.getElementById('edit_parole_id').value = getProp(parole, 'Parole_ID', 'parole_id');
    document.getElementById('edit_prisoner_id').value = getProp(parole, 'Prisoner_ID', 'prisoner_id');
    document.getElementById('edit_application_date').value = getProp(parole, 'Application_Date', 'application_date');
    document.getElementById('edit_hearing_date').value = getProp(parole, 'Hearing_Date', 'hearing_date');
    document.getElementById('edit_status').value = getProp(parole, 'Status', 'status');
    document.getElementById('edit_decision_date').value = getProp(parole, 'Decision_Date', 'decision_date') || '';
    document.getElementById('edit_notes').value = getProp(parole, 'Notes', 'notes') || '';
    openModal('editParoleModal');
}

function updateParoleStatus(paroleId, status) {
    if (confirm('Are you sure you want to ' + status.toLowerCase() + ' this parole application?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '../actions/update-parole-status.php';
        
        const paroleInput = document.createElement('input');
        paroleInput.type = 'hidden';
        paroleInput.name = 'parole_id';
        paroleInput.value = paroleId;
        
        const statusInput = document.createElement('input');
        statusInput.type = 'hidden';
        statusInput.name = 'status';
        statusInput.value = status;
        
        form.appendChild(paroleInput);
        form.appendChild(statusInput);
        document.body.appendChild(form);
        form.submit();
    }
}

function filterTable(tableId, searchId) {
    const input = document.getElementById(searchId);
    const filter = input.value.toLowerCase();
    const table = document.getElementById(tableId);
    const tr = table.getElementsByTagName('tr');

    for (let i = 1; i < tr.length; i++) {
        const row = tr[i];
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(filter) ? '' : 'none';
    }
}

// Advanced Search Functions
function toggleAdvancedSearch() {
    const panel = document.getElementById('advancedSearchPanel');
    panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
    
    if (panel.style.display === 'block') {
        panel.scrollIntoView({ behavior: 'smooth' });
    }
}

async function performParoleSearch(event) {
    event.preventDefault();
    
    const loadingIndicator = document.getElementById('loadingIndicator');
    const resultCountCard = document.getElementById('resultCountCard');
    const initialMsg = document.getElementById('initialMsg');
    const statsGrid = document.getElementById('statsGrid');
    const searchResults = document.getElementById('searchResults');
    
    // Show loading, hide other elements
    searchResults.style.display = 'block';
    loadingIndicator.style.display = 'block';
    resultCountCard.style.display = 'none';
    initialMsg.style.display = 'none';
    statsGrid.style.display = 'none';
    document.getElementById('searchResultsTable').innerHTML = '';
    
    try {
        const formData = new FormData(document.getElementById('paroleSearchForm'));
        
        // Filter out empty parameters
        const params = new URLSearchParams();
        for (const [key, value] of formData.entries()) {
            if (value.trim() !== '') {
                params.append(key, value);
            }
        }
        
        const response = await fetch(`../actions/search-parole-ajax.php?${params}`);
        
        // Check if response is JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            throw new Error('Server returned non-JSON response');
        }
        
        const data = await response.json();
        
        loadingIndicator.style.display = 'none';
        
        if (data.success) {
            displayParoleResults(data.results, data.count);
        } else {
            alert('Search failed: ' + (data.error || 'Unknown error'));
            initialMsg.style.display = 'block';
        }
    } catch (error) {
        console.error('Search error:', error);
        loadingIndicator.style.display = 'none';
        initialMsg.style.display = 'block';
        alert('Search error: ' + error.message);
    }
}

function displayParoleResults(results, count) {
    const searchResults = document.getElementById('searchResults');
    const resultsTitle = document.getElementById('searchResultsTitle');
    const resultsTable = document.getElementById('searchResultsTable');
    const resultCountCard = document.getElementById('resultCountCard');
    const resultCountLarge = document.getElementById('resultCountLarge');
    const resultCountText = document.getElementById('resultCountText');
    
    // Show search results section and count card
    searchResults.style.display = 'block';
    resultCountCard.style.display = 'block';
    
    // Update count displays
    resultCountLarge.textContent = count;
    resultCountText.textContent = count === 1 ? 'Parole Application Found' : 'Parole Applications Found';
    resultsTitle.innerHTML = `🔍 Search Results`;
    
    // Handle empty results
    if (results.length === 0) {
        resultsTable.innerHTML = `
            <div style="text-align: center; padding: 3rem; color: #666;">
                <div style="font-size: 4rem; margin-bottom: 1rem;">📋</div>
                <h3 style="margin: 0 0 0.5rem 0; color: #333;">No Parole Applications Found</h3>
                <p style="margin: 0; font-size: 1rem;">Try adjusting your search criteria or clearing filters.</p>
            </div>`;
        setTimeout(() => searchResults.scrollIntoView({ behavior: 'smooth' }), 100);
        return;
    }
    
    // Build results table
    let tableHTML = `
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Parole ID</th>
                        <th>Prisoner</th>
                        <th>Prisoner #</th>
                        <th>Years Served</th>
                        <th>Application Date</th>
                        <th>Hearing Date</th>
                        <th>Status</th>
                        <th>Decision Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>`;
    
    results.forEach(parole => {
        // Format dates
        const applicationDate = parole.application_date ? new Date(parole.application_date).toLocaleDateString('en-US', { 
            year: 'numeric', month: 'short', day: 'numeric' 
        }) : 'N/A';
        const hearingDate = parole.hearing_date ? new Date(parole.hearing_date).toLocaleDateString('en-US', { 
            year: 'numeric', month: 'short', day: 'numeric' 
        }) : 'N/A';
        const decisionDate = parole.decision_date ? new Date(parole.decision_date).toLocaleDateString('en-US', { 
            year: 'numeric', month: 'short', day: 'numeric' 
        }) : '-';
        
        // Get data
        const paroleId = parole.parole_id;
        const prisonerId = parole.prisoner_id;
        const prisonerName = parole.p_first_name && parole.p_last_name ? 
            `${parole.p_first_name} ${parole.p_last_name}` : 'Unknown';
        const prisonerNumber = prisonerId ? String(prisonerId).padStart(6, '0') : 'N/A';
        const yearsServed = parole.admission_date ? 
            Math.floor((Date.now() - new Date(parole.admission_date)) / (1000 * 60 * 60 * 24 * 365.25)) : 0;
        const status = parole.status || 'Pending';
        
        // Status badge class
        let statusBadge = 'secondary';
        if (status === 'Approved') statusBadge = 'success';
        else if (status === 'Rejected') statusBadge = 'danger';
        else if (status === 'Pending') statusBadge = 'warning';
        
        // Encode record for edit
        const recordPayload = encodeURIComponent(JSON.stringify(parole));
        
        // Action buttons
        let actionButtons = `
            <button class="btn btn-sm btn-primary" onclick='editParole(JSON.parse(decodeURIComponent("${recordPayload}")))'>Edit</button>`;
        
        if (status === 'Pending') {
            actionButtons += `
                <button class="btn btn-sm btn-success" onclick="updateParoleStatus(${paroleId}, 'Approved')">Approve</button>
                <button class="btn btn-sm btn-danger" onclick="updateParoleStatus(${paroleId}, 'Rejected')">Reject</button>`;
        }
        
        actionButtons += `
            <button class="btn btn-sm btn-danger" onclick="confirmDelete('parole.php?delete=${paroleId}', 'Parole Application #${paroleId}')">Delete</button>`;
        
        tableHTML += `
            <tr>
                <td><strong>#${paroleId}</strong></td>
                <td>${prisonerName}</td>
                <td>${prisonerNumber}</td>
                <td><span class="badge badge-info">${yearsServed} years</span></td>
                <td>${applicationDate}</td>
                <td>${hearingDate}</td>
                <td><span class="badge badge-${statusBadge}">${status}</span></td>
                <td>${decisionDate}</td>
                <td>${actionButtons}</td>
            </tr>`;
    });
    
    tableHTML += `
                </tbody>
            </table>
        </div>`;
    
    resultsTable.innerHTML = tableHTML;
    
    // Smooth scroll to results
    setTimeout(() => searchResults.scrollIntoView({ behavior: 'smooth', block: 'start' }), 100);
}

function clearParoleSearch() {
    document.getElementById('paroleSearchForm').reset();
    
    // Hide search results, show initial message and stats
    document.getElementById('searchResults').style.display = 'none';
    document.getElementById('statsGrid').style.display = 'grid';
    document.getElementById('initialMsg').style.display = 'block';
    document.getElementById('resultCountCard').style.display = 'none';
    document.getElementById('searchResultsTable').innerHTML = '';
}

function backToAllRecords() {
    const searchResults = document.getElementById('searchResults');
    const advancedSearchPanel = document.getElementById('advancedSearchPanel');
    const statsGrid = document.getElementById('statsGrid');
    
    searchResults.style.display = 'none';
    statsGrid.style.display = 'grid';
    advancedSearchPanel.style.display = 'none';
}
</script>

<?php include '../includes/footer.php'; ?>
