<?php
require_once '../config/database.php';
include '../includes/header.php';
include '../includes/nav.php';

// Safe defaults
$prisoners = [];

// Handle delete
if (isset($_GET['delete'])) {
    try {
        execute("DELETE FROM Medical_Record WHERE record_id = ?", [$_GET['delete']]);
        $success = "Medical record deleted successfully!";
    } catch (Exception $e) {
        $error = "Error deleting medical record: " . $e->getMessage();
    }
}

// Get all medical records
$records = getAll("
    SELECT 
        mr.*,
        CONCAT(p.first_name, ' ', p.last_name) as Prisoner_Name,
        LPAD(p.prisoner_id,6,'0') as Prisoner_Number,
        CONCAT(s.first_name, ' ', s.last_name) as Staff_Name,
        s.role as Staff_Role,
        DATEDIFF(CURDATE(), mr.visit_date) as Days_Since_Treatment
    FROM Medical_Record mr
    JOIN Prisoner p ON mr.prisoner_id = p.prisoner_id
    LEFT JOIN Staff s ON mr.staff_id = s.staff_id
    ORDER BY mr.visit_date DESC
");

// Get prisoners for dropdown
$prisoners = getAll("SELECT prisoner_id as Prisoner_ID, CONCAT(first_name, ' ', last_name) as Name, LPAD(prisoner_id,6,'0') as Prisoner_Number FROM Prisoner ORDER BY first_name, last_name");

// Get medical staff for dropdown
$staff = getAll("SELECT staff_id as Staff_ID, CONCAT(first_name, ' ', last_name) as Name, role as Role FROM Staff WHERE role IN ('Doctor', 'Nurse', 'Psychologist') ORDER BY first_name, last_name");
?>

<div class="container">
    <div class="page-header">
        <h1>🏥 Medical Records</h1>
        <p>Manage prisoner health and treatment records</p>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>

    <div class="action-bar">
        <button class="btn btn-primary" onclick="openModal('addMedicalModal')">
            <span>➕</span> Add Medical Record
        </button>
        <button class="btn btn-secondary" onclick="toggleAdvancedSearch()">
            <span>🔍</span> Advanced Search
        </button>
    </div>

    <!-- Advanced Search Panel -->
    <div id="advancedSearchPanel" class="search-panel" style="display: none;">
        <div class="card">
            <div class="card-header">
                <h3>🔍 Advanced Medical Records Search</h3>
                <p style="margin: 0.5rem 0 0 0; color: #666; font-size: 0.9rem;">Multi-criteria search with dynamic filtering</p>
            </div>
            <form id="medicalSearchForm" onsubmit="performMedicalSearch(event)">
                <div class="form-row">
                    <div class="form-group">
                        <label for="search_prisoner_name">Prisoner Name</label>
                        <input type="text" id="search_prisoner_name" name="prisoner_name" placeholder="Search by prisoner name...">
                    </div>
                    <div class="form-group">
                        <label for="search_staff_name">Medical Staff</label>
                        <input type="text" id="search_staff_name" name="staff_name" placeholder="Search by staff name...">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="search_diagnosis">Diagnosis</label>
                        <input type="text" id="search_diagnosis" name="diagnosis" placeholder="Search diagnosis...">
                    </div>
                    <div class="form-group">
                        <label for="search_treatment">Treatment</label>
                        <input type="text" id="search_treatment" name="treatment" placeholder="Search treatment...">
                    </div>
                    <div class="form-group">
                        <label for="search_medication">Medication</label>
                        <input type="text" id="search_medication" name="medication" placeholder="Search medication...">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="search_visit_date_from">Visit Date From</label>
                        <input type="date" id="search_visit_date_from" name="visit_date_from">
                    </div>
                    <div class="form-group">
                        <label for="search_visit_date_to">Visit Date To</label>
                        <input type="date" id="search_visit_date_to" name="visit_date_to">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="search_follow_up_date_from">Follow-up Date From</label>
                        <input type="date" id="search_follow_up_date_from" name="follow_up_date_from">
                    </div>
                    <div class="form-group">
                        <label for="search_follow_up_date_to">Follow-up Date To</label>
                        <input type="date" id="search_follow_up_date_to" name="follow_up_date_to">
                    </div>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                    <button type="submit" class="btn btn-primary">
                        🔍 Search Records
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="clearMedicalSearch()">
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
                    <li><strong>Name Search:</strong> Partial matches supported for prisoner and staff names.</li>
                    <li><strong>Medical Filters:</strong> Search by diagnosis, treatment, or medication.</li>
                    <li><strong>Date Ranges:</strong> Use visit or follow-up date ranges for precise filtering.</li>
                    <li><strong>Multiple Criteria:</strong> Combine filters for more specific results.</li>
                    <li><strong>Instant Results:</strong> Search results appear without page refresh.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Loading Indicator -->
    <div id="loadingIndicator" style="display: none; text-align: center; padding: 2rem; margin-top: 1.5rem;">
        <div style="display: inline-block; width: 50px; height: 50px; border: 5px solid #f3f3f3; border-top: 5px solid #3498db; border-radius: 50%; animation: spin 1s linear infinite;"></div>
        <p style="margin-top: 1rem; color: #3498db; font-weight: 600;">Searching medical records...</p>
    </div>

    <!-- Search Results -->
    <div id="searchResults" style="display: none;">
        <!-- Result Count Card -->
        <div class="card" style="background: linear-gradient(135deg, #e74c3c, #c0392b); color: white; padding: 2rem; border-radius: 12px; margin-bottom: 1.5rem; box-shadow: 0 4px 15px rgba(231, 76, 60, 0.4); text-align: center;">
            <h2 id="resultCountLarge" style="margin: 0; font-size: 2.5rem; font-weight: 700; color: white;">0</h2>
            <p id="resultCountText" style="margin: 0.5rem 0 0 0; font-size: 1.2rem; opacity: 0.95; color: white;">
                Medical Records Found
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
        <strong>👆 Use the Advanced Search above</strong> to find medical records by prisoner, staff, diagnosis, treatment, medication, and date ranges.
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid" style="margin-bottom: 2rem;">
        <?php
        $totalRecords = count($records);
        $recentRecords = getOne("SELECT COUNT(*) as count FROM Medical_Record WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
        $activePatients = getOne("SELECT COUNT(DISTINCT prisoner_id) as count FROM Medical_Record WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)");
        $avgRecordsPerPrisoner = getOne("SELECT AVG(record_count) as avg FROM (SELECT COUNT(*) as record_count FROM Medical_Record GROUP BY prisoner_id) as counts");
        ?>
        <div class="stat-card">
            <div class="stat-icon">📋</div>
            <div class="stat-details">
                <div class="stat-number"><?= $totalRecords ?></div>
                <div class="stat-label">Total Records</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">📅</div>
            <div class="stat-details">
                <div class="stat-number"><?= $recentRecords['count'] ?></div>
                <div class="stat-label">Last 30 Days</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">👤</div>
            <div class="stat-details">
                <div class="stat-number"><?= $activePatients['count'] ?></div>
                <div class="stat-label">Active Patients</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">📊</div>
            <div class="stat-details">
                <div class="stat-number"><?= number_format($avgRecordsPerPrisoner['avg'], 1) ?></div>
                <div class="stat-label">Avg Records/Prisoner</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>All Medical Records (<?= count($records) ?>)</h3>
        </div>
        <div class="table-container">
            <table id="medicalTable">
                <thead>
                    <tr>
                        <th>Record ID</th>
                        <th>Prisoner</th>
                        <th>Prisoner Number</th>
                        <th>Diagnosis</th>
                        <th>Treatment</th>
                        <th>Visit Date</th>
                        <th>Days Ago</th>
                        <th>Medical Staff</th>
                        <th>Staff Role</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($records as $record): ?>
                        <tr>
                            <td><?= $record['record_id'] ?></td>
                            <td><?= htmlspecialchars($record['Prisoner_Name']) ?></td>
                            <td><?= htmlspecialchars($record['Prisoner_Number']) ?></td>
                            <td><strong><?= htmlspecialchars($record['diagnosis']) ?></strong></td>
                            <td><?= htmlspecialchars($record['treatment']) ?></td>
                            <td><?= date('M d, Y', strtotime($record['visit_date'])) ?></td>
                            <td>
                                <span class="badge badge-<?= $record['Days_Since_Treatment'] <= 7 ? 'success' : ($record['Days_Since_Treatment'] <= 30 ? 'info' : 'secondary') ?>">
                                    <?= $record['Days_Since_Treatment'] ?> days
                                </span>
                            </td>
                            <td><?= htmlspecialchars($record['Staff_Name']) ?: 'N/A' ?></td>
                            <td><?= htmlspecialchars($record['Staff_Role']) ?: '-' ?></td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick='editMedical(<?= json_encode($record) ?>)'>Edit</button>
                                <button class="btn btn-sm btn-danger" onclick="confirmDelete('medical.php?delete=<?= $record['record_id'] ?>', 'Medical Record #<?= $record['record_id'] ?>')">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Medical Record Modal -->
<div id="addMedicalModal" class="modal">
    <div class="modal-content modal-large">
        <div class="modal-header">
            <h2>➕ Add Medical Record</h2>
            <span class="close" onclick="closeModal('addMedicalModal')">&times;</span>
        </div>
        <form action="../actions/add-medical.php" method="POST">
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
                <label for="staff_id">Medical Staff *</label>
                <select id="staff_id" name="staff_id" required>
                    <option value="">Select Staff</option>
                    <?php foreach ($staff as $s): ?>
                        <option value="<?= $s['Staff_ID'] ?>">
                            <?= htmlspecialchars($s['Name']) ?> (<?= $s['Role'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="diagnosis">Diagnosis *</label>
            <input type="text" id="diagnosis" name="diagnosis" placeholder="e.g., Hypertension, Anxiety Disorder" required>
        </div>

        <div class="form-group">
            <label for="treatment">Treatment *</label>
            <textarea id="treatment" name="treatment" rows="3" placeholder="Describe the treatment provided..." required></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="visit_date">Visit Date *</label>
                <input type="date" id="visit_date" name="visit_date" required>
            </div>
            
            <div class="form-group">
                <label for="follow_up_date">Follow-up Date</label>
                <input type="date" id="follow_up_date" name="follow_up_date">
            </div>
        </div>

        <div class="form-group">
            <label for="medication">Medication</label>
            <input type="text" id="medication" name="medication" placeholder="e.g., Aspirin 100mg daily">
        </div>

        <div class="form-group">
            <label for="notes">Additional Notes</label>
            <textarea id="notes" name="notes" rows="3" placeholder="Any additional notes..."></textarea>
        </div>            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addMedicalModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Record</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Medical Record Modal -->
<div id="editMedicalModal" class="modal">
    <div class="modal-content modal-large">
        <div class="modal-header">
            <h2>✏️ Edit Medical Record</h2>
            <span class="close" onclick="closeModal('editMedicalModal')">&times;</span>
        </div>
        <form action="../actions/update-medical.php" method="POST">
            <input type="hidden" id="edit_medical_id" name="record_id">
            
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
                    <label for="edit_staff_id">Medical Staff *</label>
                    <select id="edit_staff_id" name="staff_id" required>
                        <?php foreach ($staff as $s): ?>
                            <option value="<?= $s['Staff_ID'] ?>">
                                <?= htmlspecialchars($s['Name']) ?> (<?= $s['Role'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="edit_diagnosis">Diagnosis *</label>
                <input type="text" id="edit_diagnosis" name="diagnosis" required>
            </div>

            <div class="form-group">
                <label for="edit_treatment">Treatment *</label>
                <textarea id="edit_treatment" name="treatment" rows="3" required></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="edit_visit_date">Visit Date *</label>
                    <input type="date" id="edit_visit_date" name="visit_date" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_follow_up_date">Follow-up Date</label>
                    <input type="date" id="edit_follow_up_date" name="follow_up_date">
                </div>
            </div>

            <div class="form-group">
                <label for="edit_medication">Medication</label>
                <input type="text" id="edit_medication" name="medication">
            </div>

            <div class="form-group">
                <label for="edit_notes">Additional Notes</label>
                <textarea id="edit_notes" name="notes" rows="3"></textarea>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editMedicalModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Record</button>
            </div>
        </form>
    </div>
</div>

<style>
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.no-results {
    text-align: center;
    padding: 3rem;
    color: #666;
    font-size: 1.1rem;
}

#searchResultsTable table {
    width: 100%;
    border-collapse: collapse;
}

#searchResultsTable table thead {
    display: table-header-group;
}

#searchResultsTable table th {
    background: #f8f9fa;
    color: #333;
    padding: 0.75rem;
    text-align: left;
    font-weight: 600;
    border-bottom: 2px solid #dee2e6;
}

#searchResultsTable table td {
    padding: 0.75rem;
    border-bottom: 1px solid #dee2e6;
}

#searchResultsTable table tr:hover {
    background: #f8f9fa;
}
</style>

<script>
function editMedical(record) {
    document.getElementById('edit_medical_id').value = record.record_id;
    document.getElementById('edit_prisoner_id').value = record.prisoner_id;
    document.getElementById('edit_staff_id').value = record.staff_id;
    document.getElementById('edit_diagnosis').value = record.diagnosis;
    document.getElementById('edit_treatment').value = record.treatment;
    document.getElementById('edit_visit_date').value = record.visit_date;
    document.getElementById('edit_follow_up_date').value = record.follow_up_date || '';
    document.getElementById('edit_medication').value = record.medication || '';
    document.getElementById('edit_notes').value = record.notes || '';
    openModal('editMedicalModal');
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

async function performMedicalSearch(event) {
    event.preventDefault();
    
    const loadingIndicator = document.getElementById('loadingIndicator');
    const searchResults = document.getElementById('searchResults');
    const allRecordsSection = document.querySelector('.card:has(#medicalTable)');
    const statsGrid = document.querySelector('.stats-grid');
    const initialMsg = document.getElementById('initialMessage');
    
    // Show loading, hide other sections
    loadingIndicator.style.display = 'block';
    searchResults.style.display = 'none';
    if (allRecordsSection) allRecordsSection.style.display = 'none';
    if (statsGrid) statsGrid.style.display = 'none';
    if (initialMsg) initialMsg.style.display = 'none';
    
    try {
        const formData = new FormData(document.getElementById('medicalSearchForm'));
        const params = new URLSearchParams();
        
        // Only add non-empty parameters
        for (const [key, value] of formData.entries()) {
            if (value && value.trim() !== '') {
                params.append(key, value);
            }
        }
        
        const response = await fetch(`../actions/search-medical-ajax.php?${params}`);
        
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
            displayMedicalResults(data.results, data.count);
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

function displayMedicalResults(results, count) {
    const searchResults = document.getElementById('searchResults');
    const resultsTitle = document.getElementById('searchResultsTitle');
    const resultsTable = document.getElementById('searchResultsTable');
    const resultCountLarge = document.getElementById('resultCountLarge');
    const resultCountText = document.getElementById('resultCountText');
    
    // Show search results section
    searchResults.style.display = 'block';
    
    // Update count displays
    resultCountLarge.textContent = count;
    resultCountText.textContent = count === 1 ? 'Medical Record Found' : 'Medical Records Found';
    resultsTitle.innerHTML = `🔍 Search Results`;
    
    // Handle empty results
    if (results.length === 0) {
        resultsTable.innerHTML = `
            <div style="text-align: center; padding: 3rem; color: #666;">
                <div style="font-size: 4rem; margin-bottom: 1rem;">🏥</div>
                <h3 style="margin: 0 0 0.5rem 0; color: #333;">No Medical Records Found</h3>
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
                        <th>Diagnosis</th>
                        <th>Treatment</th>
                        <th>Medication</th>
                        <th>Visit Date</th>
                        <th>Follow-up</th>
                        <th>Medical Staff</th>
                        <th>Role</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>`;
    
    results.forEach(record => {
        // Format dates
        const visitDate = record.visit_date ? new Date(record.visit_date).toLocaleDateString('en-US', { 
            year: 'numeric', month: 'short', day: 'numeric' 
        }) : 'N/A';
        
        const followUpDate = record.follow_up_date ? new Date(record.follow_up_date).toLocaleDateString('en-US', { 
            year: 'numeric', month: 'short', day: 'numeric' 
        }) : 'N/A';
        
        // Staff info
        const staffName = record.s_first_name ? `${record.s_first_name} ${record.s_last_name}` : 'Unassigned';
        const staffRole = record.role || '-';
        
        // Get IDs and names
        const recordId = record.record_id ?? record.Record_ID;
        const prisonerId = record.prisoner_id ?? record.Prisoner_ID;
        const prisonerName = `${record.p_first_name || ''} ${record.p_last_name || ''}`.trim() || 'Unknown';
        const prisonerNumber = prisonerId ? String(prisonerId).padStart(6, '0') : 'N/A';
        const diagnosis = record.diagnosis || 'Not specified';
        const treatment = record.treatment || 'Not specified';
        const medication = record.medication || 'None';
        
        // Encode record object for edit
        const recordPayload = encodeURIComponent(JSON.stringify(record));
        
        // Badge class based on follow-up status
        let followUpBadge = 'secondary';
        if (record.follow_up_date) {
            const followUp = new Date(record.follow_up_date);
            const today = new Date();
            if (followUp > today) followUpBadge = 'info';
            else if (followUp.toDateString() === today.toDateString()) followUpBadge = 'warning';
            else followUpBadge = 'danger';
        }
        
        tableHTML += `
            <tr>
                <td><strong>#${recordId}</strong></td>
                <td>${prisonerName}</td>
                <td>${prisonerNumber}</td>
                <td><span class="badge badge-danger">${diagnosis}</span></td>
                <td>${treatment}</td>
                <td>${medication}</td>
                <td>${visitDate}</td>
                <td><span class="badge badge-${followUpBadge}">${followUpDate}</span></td>
                <td>${staffName}</td>
                <td>${staffRole}</td>
                <td>
                    <button class="btn btn-sm btn-primary" onclick='editMedical(JSON.parse(decodeURIComponent("${recordPayload}")))'>Edit</button>
                    <button class="btn btn-sm btn-danger" onclick="confirmDelete('medical.php?delete=${recordId}', 'Medical Record #${recordId}')">Delete</button>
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

function clearMedicalSearch() {
    document.getElementById('medicalSearchForm').reset();
    const initialMsg = document.getElementById('initialMessage');
    if (initialMsg) initialMsg.style.display = 'block';
}

function backToAllRecords() {
    const allRecordsSection = document.querySelector('.card:has(#medicalTable)');
    const searchResults = document.getElementById('searchResults');
    const advancedSearchPanel = document.getElementById('advancedSearchPanel');
    const statsGrid = document.querySelector('.stats-grid');
    const loadingIndicator = document.getElementById('loadingIndicator');
    const initialMsg = document.getElementById('initialMessage');
    
    // Hide search-related elements
    searchResults.style.display = 'none';
    advancedSearchPanel.style.display = 'none';
    loadingIndicator.style.display = 'none';
    if (initialMsg) initialMsg.style.display = 'none';
    
    // Show main content
    if (allRecordsSection) allRecordsSection.style.display = 'block';
    if (statsGrid) statsGrid.style.display = 'grid';
    
    // Clear form
    document.getElementById('medicalSearchForm').reset();
    
    // Scroll to top
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

<?php include '../includes/footer.php'; ?>
