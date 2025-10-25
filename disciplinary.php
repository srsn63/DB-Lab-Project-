<?php
require_once '../config/database.php';
include '../includes/header.php';
include '../includes/nav.php';

// Handle delete
if (isset($_GET['delete'])) {
    try {
        // Use actual column name in DB schema: record_id
        execute("DELETE FROM Disciplinary_Record WHERE record_id = ?", [$_GET['delete']]);
        $success = "Disciplinary record deleted successfully!";
    } catch (Exception $e) {
        $error = "Error deleting record: " . $e->getMessage();
    }
}

// Get all disciplinary records
// Fetch disciplinary records with normalized column names
$records = getAll("
    SELECT 
        dr.*, 
        CONCAT(p.first_name, ' ', p.last_name) as Prisoner_Name,
        LPAD(p.prisoner_id,6,'0') as Prisoner_Number,
        CONCAT(g.first_name, ' ', g.last_name) as Guard_Name,
        DATEDIFF(CURDATE(), dr.incident_date) as Days_Since_Incident
    FROM Disciplinary_Record dr
    JOIN Prisoner p ON dr.prisoner_id = p.prisoner_id
    LEFT JOIN Guard g ON dr.reported_by_guard_id = g.guard_id
    ORDER BY dr.incident_date DESC
");

// Get prisoners for dropdown
$prisoners = getAll("SELECT prisoner_id as Prisoner_ID, CONCAT(first_name, ' ', last_name) as Name, LPAD(prisoner_id,6,'0') as Prisoner_Number FROM Prisoner ORDER BY first_name, last_name");

// Get guards for dropdown
$guards = getAll("SELECT guard_id as Guard_ID, CONCAT(first_name, ' ', last_name) as Name, shift as Shift FROM Guard ORDER BY first_name, last_name");
?>

<div class="container">
    <div class="page-header">
        <h1>⚠️ Disciplinary Records</h1>
        <p>Track violations and disciplinary actions</p>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>

    <div class="action-bar">
        <button class="btn btn-primary" onclick="openModal('addDisciplinaryModal')">
            <span>➕</span> Add Disciplinary Record
        </button>
        <button class="btn btn-secondary" onclick="toggleAdvancedSearch()">
            <span>🔍</span> Advanced Search
        </button>
    </div>

    <!-- Advanced Search Panel -->
    <div id="advancedSearchPanel" class="search-panel" style="display: none;">
        <div class="card">
            <div class="card-header">
                <h3>🔍 Advanced Disciplinary Records Search</h3>
                <p style="margin: 0.5rem 0 0 0; color: #666; font-size: 0.9rem;">Multi-criteria search with dynamic filtering</p>
            </div>
            <form id="disciplinarySearchForm" onsubmit="performDisciplinarySearch(event)">
                <div class="form-row">
                    <div class="form-group">
                        <label for="search_prisoner_name">Prisoner Name</label>
                        <input type="text" id="search_prisoner_name" name="prisoner_name" placeholder="Search by prisoner name...">
                    </div>
                    <div class="form-group">
                        <label for="search_violation_type">Violation Type</label>
                        <input type="text" id="search_violation_type" name="violation_type" placeholder="e.g., Violence, Disobedience...">
                    </div>
                    <div class="form-group">
                        <label for="search_guard_name">Reporting Guard</label>
                        <input type="text" id="search_guard_name" name="guard_name" placeholder="Search by guard name...">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="search_description">Description</label>
                        <input type="text" id="search_description" name="description" placeholder="Search in description...">
                    </div>
                    <div class="form-group">
                        <label for="search_punishment">Punishment</label>
                        <input type="text" id="search_punishment" name="punishment" placeholder="Search punishment details...">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="search_incident_date_from">Incident Date From</label>
                        <input type="date" id="search_incident_date_from" name="incident_date_from">
                    </div>
                    <div class="form-group">
                        <label for="search_incident_date_to">Incident Date To</label>
                        <input type="date" id="search_incident_date_to" name="incident_date_to">
                    </div>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                    <button type="submit" class="btn btn-primary">
                        🔍 Search Records
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="clearDisciplinarySearch()">
                        🔄 Clear Filters
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Search Tips -->
        <div class="card" style="margin-top: 1rem; background: #f8f9fa;">
            <div class="card-header">
                <h3 class="card-title">💡 Search Tips</h3>
            </div>
            <div class="card-body">
                <ul style="margin: 0; padding-left: 1.5rem;">
                    <li><strong>Name Search:</strong> Partial matches supported for prisoner and guard names.</li>
                    <li><strong>Violation Filters:</strong> Search by violation type, description, or punishment.</li>
                    <li><strong>Date Ranges:</strong> Use incident date ranges for precise filtering.</li>
                    <li><strong>Multiple Criteria:</strong> Combine filters for more specific results.</li>
                    <li><strong>Instant Results:</strong> Search results appear without page refresh.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Loading Indicator -->
    <div id="loadingIndicator" style="display: none; text-align: center; padding: 2rem; margin-top: 1.5rem;">
        <div style="display: inline-block; width: 50px; height: 50px; border: 5px solid #f3f3f3; border-top: 5px solid #3498db; border-radius: 50%; animation: spin 1s linear infinite;"></div>
        <p style="margin-top: 1rem; color: #3498db; font-weight: 600;">Searching disciplinary records...</p>
    </div>

    <!-- Search Results -->
    <div id="searchResults" style="display: none;">
        <!-- Result Count Card -->
        <div class="card" style="background: linear-gradient(135deg, #f39c12, #e67e22); color: white; padding: 2rem; border-radius: 12px; margin-bottom: 1.5rem; box-shadow: 0 4px 15px rgba(243, 156, 18, 0.4); text-align: center;">
            <h2 id="resultCountLarge" style="margin: 0; font-size: 2.5rem; font-weight: 700; color: white;">0</h2>
            <p id="resultCountText" style="margin: 0.5rem 0 0 0; font-size: 1.2rem; opacity: 0.95; color: white;">
                Disciplinary Records Found
            </p>
        </div>
        
        <div class="card">
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3 id="searchResultsTitle">Search Results</h3>
                <button class="btn btn-secondary btn-sm" onclick="backToAllRecords()">← Back to All Records</button>
            </div>
            <div class="card-body">
                <div id="searchResultsTable"></div>
            </div>
        </div>
    </div>

    <!-- Initial Message -->
    <div id="initialMessage" class="alert alert-info" style="margin-top: 1.5rem; display: none;">
        <strong>👆 Use the Advanced Search above</strong> to find disciplinary records by prisoner, violation type, guard, and date ranges.
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid" style="margin-bottom: 2rem;">
        <?php
        $totalRecords = count($records);
        $recentIncidents = getOne("SELECT COUNT(*) as count FROM Disciplinary_Record WHERE Incident_Date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
        $violenceCount = getOne("SELECT COUNT(*) as count FROM Disciplinary_Record WHERE Violation_Type = 'Violence'");
        $avgPunishmentDays = getOne("SELECT AVG(CAST(SUBSTRING_INDEX(Punishment, ' ', 1) AS UNSIGNED)) as avg FROM Disciplinary_Record WHERE Punishment LIKE '%day%'");
        ?>
        <div class="stat-card">
            <div class="stat-icon">📋</div>
            <div class="stat-details">
                <div class="stat-number"><?= $totalRecords ?></div>
                <div class="stat-label">Total Incidents</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">📅</div>
            <div class="stat-details">
                <div class="stat-number"><?= $recentIncidents['count'] ?></div>
                <div class="stat-label">Last 30 Days</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🥊</div>
            <div class="stat-details">
                <div class="stat-number"><?= $violenceCount['count'] ?></div>
                <div class="stat-label">Violence Cases</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">⏱️</div>
            <div class="stat-details">
                <div class="stat-number"><?= number_format($avgPunishmentDays['avg'] ?? 0, 0) ?></div>
                <div class="stat-label">Avg Punishment Days</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>All Disciplinary Records (<?= count($records) ?>)</h3>
        </div>
        <div class="table-container">
            <table id="disciplinaryTable">
                <thead>
                    <tr>
                        <th>Record ID</th>
                        <th>Prisoner</th>
                        <th>Prisoner Number</th>
                        <th>Violation Type</th>
                        <th>Description</th>
                        <th>Incident Date</th>
                        <th>Days Ago</th>
                        <th>Punishment</th>
                        <th>Reporting Guard</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($records as $record): ?>
                        <tr>
                            <?php $rid = getValue($record, ['Disciplinary_ID', 'record_id']); ?>
                            <td><?= $rid ?></td>
                            <td><?= htmlspecialchars(getValue($record, ['Prisoner_Name', 'Name'])) ?></td>
                            <td><?= htmlspecialchars(getValue($record, ['Prisoner_Number'])) ?></td>
                            <?php $vt = getValue($record, ['Violation_Type', 'violation_type']); ?>
                            <td>
                                <span class="badge badge-<?= 
                                    $vt == 'Violence' ? 'danger' : 
                                    ($vt == 'Disobedience' ? 'warning' : 
                                    ($vt == 'Contraband' ? 'error' : 'secondary'))
                                ?>">
                                    <?= htmlspecialchars($vt) ?>
                                </span>
                            </td>
                            <?php $desc = getValue($record, ['Description', 'description']); ?>
                            <td><?= htmlspecialchars(substr($desc ?? '', 0, 50)) ?><?= strlen($desc ?? '') > 50 ? '...' : '' ?></td>
                            <td><?= date('M d, Y', strtotime(getValue($record, ['Incident_Date', 'incident_date'])) ) ?></td>
                            <td>
                                <?php $days = getValue($record, ['Days_Since_Incident']); ?>
                                <span class="badge badge-<?= $days <= 7 ? 'danger' : ($days <= 30 ? 'warning' : 'secondary') ?>">
                                    <?= $days ?> days
                                </span>
                            </td>
                            <td><?= htmlspecialchars(getValue($record, ['Punishment', 'punishment'])) ?></td>
                            <td><?= htmlspecialchars(getValue($record, ['Guard_Name'])) ?: 'N/A' ?></td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick='editDisciplinary(<?= json_encode($record) ?>)'>Edit</button>
                                <button class="btn btn-sm btn-danger" onclick="confirmDelete('disciplinary.php?delete=<?= $rid ?>', 'Record #<?= $rid ?>')">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Disciplinary Record Modal -->
<div id="addDisciplinaryModal" class="modal">
    <div class="modal-content modal-large">
        <div class="modal-header">
            <h2>➕ Add Disciplinary Record</h2>
            <span class="close" onclick="closeModal('addDisciplinaryModal')">&times;</span>
        </div>
        <form action="../actions/add-disciplinary.php" method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label for="prisoner_id">Prisoner *</label>
                    <select id="prisoner_id" name="prisoner_id" required>
                        <option value="">Select Prisoner</option>
                        <?php foreach ($prisoners as $prisoner): ?>
                            <option value="<?= $prisoner['Prisoner_ID'] ?>">
                                <?= htmlspecialchars($prisoner['Name']) ?> (<?= htmlspecialchars($prisoner['Prisoner_Number']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="guard_id">Reporting Guard *</label>
                    <select id="guard_id" name="guard_id" required>
                        <option value="">Select Guard</option>
                        <?php foreach ($guards as $guard): ?>
                            <option value="<?= $guard['Guard_ID'] ?>">
                                <?= htmlspecialchars($guard['Name']) ?> (<?= $guard['Shift'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="violation_type">Violation Type *</label>
                    <select id="violation_type" name="violation_type" required>
                        <option value="">Select Type</option>
                        <option value="Violence">Violence</option>
                        <option value="Disobedience">Disobedience</option>
                        <option value="Contraband">Contraband</option>
                        <option value="Theft">Theft</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="incident_date">Incident Date *</label>
                    <input type="date" id="incident_date" name="incident_date" required>
                </div>
            </div>

            <div class="form-group">
                <label for="description">Description *</label>
                <textarea id="description" name="description" rows="3" placeholder="Detailed description of the incident..." required></textarea>
            </div>

            <div class="form-group">
                <label for="punishment">Punishment *</label>
                <input type="text" id="punishment" name="punishment" placeholder="e.g., 5 days solitary confinement" required>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addDisciplinaryModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Record</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Disciplinary Record Modal -->
<div id="editDisciplinaryModal" class="modal">
    <div class="modal-content modal-large">
        <div class="modal-header">
            <h2>✏️ Edit Disciplinary Record</h2>
            <span class="close" onclick="closeModal('editDisciplinaryModal')">&times;</span>
        </div>
        <form action="../actions/update-disciplinary.php" method="POST">
            <input type="hidden" id="edit_disciplinary_id" name="disciplinary_id">
            
            <div class="form-row">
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

                <div class="form-group">
                    <label for="edit_guard_id">Reporting Guard *</label>
                    <select id="edit_guard_id" name="guard_id" required>
                        <?php foreach ($guards as $guard): ?>
                            <option value="<?= $guard['Guard_ID'] ?>">
                                <?= htmlspecialchars($guard['Name']) ?> (<?= $guard['Shift'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="edit_violation_type">Violation Type *</label>
                    <select id="edit_violation_type" name="violation_type" required>
                        <option value="Violence">Violence</option>
                        <option value="Disobedience">Disobedience</option>
                        <option value="Contraband">Contraband</option>
                        <option value="Theft">Theft</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="edit_incident_date">Incident Date *</label>
                    <input type="date" id="edit_incident_date" name="incident_date" required>
                </div>
            </div>

            <div class="form-group">
                <label for="edit_description">Description *</label>
                <textarea id="edit_description" name="description" rows="3" required></textarea>
            </div>

            <div class="form-group">
                <label for="edit_punishment">Punishment *</label>
                <input type="text" id="edit_punishment" name="punishment" required>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editDisciplinaryModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Record</button>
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
    border-top: 4px solid #e67e22;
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
    background: linear-gradient(135deg, #e67e22, #d35400);
}

#searchResultsTable table th {
    color: #fff;
    padding: 12px 15px;
    text-align: left;
    font-weight: 600;
    border-bottom: 2px solid #d35400;
}

#searchResultsTable table tbody tr {
    border-bottom: 1px solid #f0f0f0;
    transition: background-color 0.2s;
}

#searchResultsTable table tbody tr:hover {
    background-color: #fff3e0;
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

#searchResultsTable .badge-success {
    background: #2ecc71;
    color: white;
}

#searchResultsTable .badge-secondary {
    background: #95a5a6;
    color: white;
}
</style>

<script>
function editDisciplinary(record) {
    const getProp = (obj, ...keys) => {
        for (const key of keys) {
            if (obj[key] !== undefined && obj[key] !== null) return obj[key];
            const lower = key.toLowerCase();
            if (obj[lower] !== undefined && obj[lower] !== null) return obj[lower];
        }
        return '';
    };
    
    document.getElementById('edit_disciplinary_id').value = getProp(record, 'Disciplinary_ID', 'record_id');
    document.getElementById('edit_prisoner_id').value = getProp(record, 'Prisoner_ID', 'prisoner_id');
    document.getElementById('edit_guard_id').value = getProp(record, 'Guard_ID', 'Reported_By_Guard_ID', 'reported_by_guard_id');
    document.getElementById('edit_violation_type').value = getProp(record, 'Violation_Type', 'violation_type');
    document.getElementById('edit_incident_date').value = getProp(record, 'Incident_Date', 'incident_date');
    document.getElementById('edit_description').value = getProp(record, 'Description', 'description');
    document.getElementById('edit_punishment').value = getProp(record, 'Punishment', 'punishment');
    openModal('editDisciplinaryModal');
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
    const initialMsg = document.getElementById('initialMessage');
    
    if (panel.style.display === 'none') {
        panel.style.display = 'block';
        if (initialMsg) initialMsg.style.display = 'block';
        setTimeout(() => panel.scrollIntoView({ behavior: 'smooth' }), 100);
    } else {
        panel.style.display = 'none';
        if (initialMsg) initialMsg.style.display = 'none';
    }
}

async function performDisciplinarySearch(event) {
    event.preventDefault();
    
    const loadingIndicator = document.getElementById('loadingIndicator');
    const searchResults = document.getElementById('searchResults');
    const allRecordsSection = document.querySelector('.card:has(#disciplinaryTable)');
    const statsGrid = document.querySelector('.stats-grid');
    const initialMsg = document.getElementById('initialMessage');
    
    // Show loading, hide other sections
    loadingIndicator.style.display = 'block';
    searchResults.style.display = 'none';
    if (allRecordsSection) allRecordsSection.style.display = 'none';
    if (statsGrid) statsGrid.style.display = 'none';
    if (initialMsg) initialMsg.style.display = 'none';
    
    try {
        const formData = new FormData(document.getElementById('disciplinarySearchForm'));
        const params = new URLSearchParams();
        
        // Only add non-empty parameters
        for (const [key, value] of formData.entries()) {
            if (value && value.trim() !== '') {
                params.append(key, value);
            }
        }
        
        const response = await fetch(`../actions/search-disciplinary-ajax.php?${params}`);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const contentType = response.headers.get('content-type') || '';
        
        if (!contentType.includes('application/json')) {
            const text = await response.text();
            console.error('Non-JSON response:', text);
            throw new Error('Server returned non-JSON response. Check console for details.');
        }
        
        const data = await response.json();
        
        if (data.success) {
            displayDisciplinaryResults(data.results, data.count);
        } else {
            throw new Error(data.error || 'Search failed');
        }
        
    } catch (error) {
        console.error('Search error:', error);
        alert('Search error: ' + error.message);
        // Restore view on error
        if (allRecordsSection) allRecordsSection.style.display = 'block';
        if (statsGrid) statsGrid.style.display = 'grid';
    } finally {
        loadingIndicator.style.display = 'none';
    }
}

function displayDisciplinaryResults(results, count) {
    const searchResults = document.getElementById('searchResults');
    const resultsTitle = document.getElementById('searchResultsTitle');
    const resultsTable = document.getElementById('searchResultsTable');
    const resultCountLarge = document.getElementById('resultCountLarge');
    const resultCountText = document.getElementById('resultCountText');
    
    // Show search results section
    searchResults.style.display = 'block';
    
    // Update count displays
    resultCountLarge.textContent = count;
    resultCountText.textContent = count === 1 ? 'Disciplinary Record Found' : 'Disciplinary Records Found';
    resultsTitle.innerHTML = `🔍 Search Results`;
    
    // Handle empty results
    if (results.length === 0) {
        resultsTable.innerHTML = `
            <div style="text-align: center; padding: 3rem; color: #666;">
                <div style="font-size: 4rem; margin-bottom: 1rem;">⚠️</div>
                <h3 style="margin: 0 0 0.5rem 0; color: #333;">No Disciplinary Records Found</h3>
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
                        <th>Record ID</th>
                        <th>Prisoner</th>
                        <th>Prisoner #</th>
                        <th>Violation</th>
                        <th>Status</th>
                        <th>Description</th>
                        <th>Incident Date</th>
                        <th>Punishment</th>
                        <th>Reporting Guard</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>`;
    
    results.forEach(record => {
        // Format date
        const incidentDate = record.incident_date ? new Date(record.incident_date).toLocaleDateString('en-US', { 
            year: 'numeric', month: 'short', day: 'numeric' 
        }) : 'N/A';
        
        // Guard info
        const guardName = record.g_first_name ? `${record.g_first_name} ${record.g_last_name}` : 'N/A';
        const badgeNumber = record.badge_number ? ` (#${record.badge_number})` : '';
        
        // Get data
        const recordId = record.record_id ?? record.Record_ID;
        const prisonerId = record.prisoner_id ?? record.Prisoner_ID;
        const prisonerName = `${record.p_first_name || ''} ${record.p_last_name || ''}`.trim() || 'Unknown';
        const prisonerNumber = prisonerId ? String(prisonerId).padStart(6, '0') : 'N/A';
        const violationType = record.violation_type || 'Unknown';
        const status = record.status || 'Pending';
        const description = record.description || 'No description';
        const punishment = record.punishment || 'Not specified';
        
        // Badge colors
        let violationBadge = 'secondary';
        const vTypeLower = violationType.toLowerCase();
        if (vTypeLower.includes('violence') || vTypeLower.includes('assault')) {
            violationBadge = 'danger';
        } else if (vTypeLower.includes('drug') || vTypeLower.includes('weapon') || vTypeLower.includes('contraband')) {
            violationBadge = 'warning';
        } else if (vTypeLower.includes('disobedience')) {
            violationBadge = 'info';
        }
        
        let statusBadge = 'secondary';
        if (status === 'Pending') statusBadge = 'warning';
        else if (status === 'Resolved') statusBadge = 'success';
        else if (status === 'Under Investigation') statusBadge = 'info';
        
        // Encode record for edit
        const recordPayload = encodeURIComponent(JSON.stringify(record));
        
        tableHTML += `
            <tr>
                <td><strong>#${recordId}</strong></td>
                <td>${prisonerName}</td>
                <td>${prisonerNumber}</td>
                <td><span class="badge badge-${violationBadge}">${violationType}</span></td>
                <td><span class="badge badge-${statusBadge}">${status}</span></td>
                <td>${description.length > 60 ? description.substring(0, 60) + '...' : description}</td>
                <td>${incidentDate}</td>
                <td>${punishment}</td>
                <td>${guardName}${badgeNumber}</td>
                <td>
                    <button class="btn btn-sm btn-primary" onclick='editDisciplinary(JSON.parse(decodeURIComponent("${recordPayload}")))'>Edit</button>
                    <button class="btn btn-sm btn-danger" onclick="confirmDelete('disciplinary.php?delete=${recordId}', 'Disciplinary Record #${recordId}')">Delete</button>
                </td>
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

function clearDisciplinarySearch() {
    document.getElementById('disciplinarySearchForm').reset();
    
    // Hide search results, show initial message and stats
    document.getElementById('searchResults').style.display = 'none';
    document.getElementById('statsGrid').style.display = 'grid';
    document.getElementById('initialMsg').style.display = 'block';
    document.getElementById('searchResultsTable').innerHTML = '';
}

function backToAllRecords() {
    const searchResults = document.getElementById('searchResults');
    const advancedSearchPanel = document.getElementById('advancedSearchPanel');
    const statsGrid = document.getElementById('statsGrid');
    const initialMsg = document.getElementById('initialMsg');
    
    searchResults.style.display = 'none';
    statsGrid.style.display = 'grid';
    initialMsg.style.display = 'block';
    advancedSearchPanel.style.display = 'none';
}

</script>

<?php include '../includes/footer.php'; ?>
