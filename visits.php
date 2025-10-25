<?php
require_once '../config/database.php';
include '../includes/header.php';
include '../includes/nav.php';

// Handle delete
if (isset($_GET['delete'])) {
    try {
        execute("DELETE FROM Visit WHERE visit_id = ?", [$_GET['delete']]);
        $success = "Visit record deleted successfully!";
    } catch (Exception $e) {
        $error = "Error deleting visit: " . $e->getMessage();
    }
}

// Get all visits with related information
$visits = getAll("
    SELECT 
        v.*,
    CONCAT(p.first_name, ' ', p.last_name) as Prisoner_Name,
    CONCAT(p.first_name, ' ', p.last_name) as Name,
    LPAD(p.prisoner_id, 6, '0') as Prisoner_Number,
        CONCAT(g.first_name, ' ', g.last_name) as Guard_Name,
        CASE 
            WHEN v.visit_date > CURDATE() THEN 'Scheduled'
            WHEN v.visit_date = CURDATE() THEN 'Today'
            ELSE 'Completed'
        END as Visit_Status
    FROM Visit v
    JOIN Prisoner p ON v.prisoner_id = p.prisoner_id
    LEFT JOIN Guard g ON v.supervised_by_guard_id = g.guard_id
    ORDER BY v.visit_date DESC, v.visit_time DESC
");

// Get prisoners for dropdown
$prisoners = getAll("SELECT prisoner_id as Prisoner_ID, CONCAT(first_name, ' ', last_name) as Name, LPAD(prisoner_id,6,'0') as Prisoner_Number FROM Prisoner ORDER BY first_name, last_name");

// Get guards for dropdown
$guards = getAll("SELECT guard_id, CONCAT(first_name, ' ', last_name) as Name, shift as Shift FROM Guard ORDER BY first_name, last_name");
?>

<div class="container">
    <div class="page-header">
        <h1>👥 Visits Management</h1>
        <p>Track and manage prisoner visitation records</p>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>

    <div class="action-bar">
        <button class="btn btn-primary" onclick="openModal('addVisitModal')">
            <span>➕</span> Schedule New Visit
        </button>
        <button class="btn btn-secondary" onclick="toggleAdvancedSearch()">
            <span>🔍</span> Advanced Search
        </button>
    </div>

    <!-- Advanced Search Panel -->
    <div id="advancedSearchPanel" class="search-panel" style="display: none;">
        <div class="card">
            <div class="card-header">
                <h3>🔍 Advanced Visits Search</h3>
                <p style="margin: 0.5rem 0 0 0; color: #666; font-size: 0.9rem;">Multi-criteria search with dynamic filtering</p>
            </div>
            <form id="visitSearchForm" onsubmit="performVisitSearch(event)">
                <div class="form-row">
                    <div class="form-group">
                        <label for="search_prisoner_name">Prisoner Name</label>
                        <input type="text" id="search_prisoner_name" name="prisoner_name" placeholder="Search by prisoner name...">
                    </div>
                    <div class="form-group">
                        <label for="search_visitor_name">Visitor Name</label>
                        <input type="text" id="search_visitor_name" name="visitor_name" placeholder="Search by visitor name...">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="search_visit_type">Visit Type</label>
                        <select id="search_visit_type" name="visit_type">
                            <option value="">All Types</option>
                            <option value="Family">Family</option>
                            <option value="Legal">Legal</option>
                            <option value="Medical">Medical</option>
                            <option value="Official">Official</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="search_guard_name">Supervising Guard</label>
                        <input type="text" id="search_guard_name" name="guard_name" placeholder="Search by guard name...">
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
                        <label for="search_duration_min">Min Duration (mins)</label>
                        <input type="number" id="search_duration_min" name="duration_min" placeholder="e.g., 30" min="0">
                    </div>
                    <div class="form-group">
                        <label for="search_duration_max">Max Duration (mins)</label>
                        <input type="number" id="search_duration_max" name="duration_max" placeholder="e.g., 120" min="0">
                    </div>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                    <button type="submit" class="btn btn-primary">
                        🔍 Search Visits
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="clearVisitSearch()">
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
                    <li><strong>Name Search:</strong> Partial matches supported for prisoner and visitor names.</li>
                    <li><strong>Date Ranges:</strong> Use both "From" and "To" dates for precise filtering.</li>
                    <li><strong>Multiple Criteria:</strong> Combine filters for more specific results.</li>
                    <li><strong>Duration Range:</strong> Filter visits by their length in minutes.</li>
                    <li><strong>Instant Results:</strong> Search results appear without page refresh.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Loading Indicator -->
    <div id="loadingIndicator" style="display: none; text-align: center; padding: 2rem; margin-top: 1.5rem;">
        <div style="display: inline-block; width: 50px; height: 50px; border: 5px solid #f3f3f3; border-top: 5px solid #3498db; border-radius: 50%; animation: spin 1s linear infinite;"></div>
        <p style="margin-top: 1rem; color: #3498db; font-weight: 600;">Searching visits...</p>
    </div>

    <!-- Search Results -->
    <div id="searchResults" style="display: none;">
        <!-- Result Count Card -->
        <div class="card" style="background: linear-gradient(135deg, #3498db, #2980b9); color: white; padding: 2rem; border-radius: 12px; margin-bottom: 1.5rem; box-shadow: 0 4px 15px rgba(52, 152, 219, 0.4); text-align: center;">
            <h2 id="resultCountLarge" style="margin: 0; font-size: 2.5rem; font-weight: 700; color: white;">0</h2>
            <p id="resultCountText" style="margin: 0.5rem 0 0 0; font-size: 1.2rem; opacity: 0.95; color: white;">
                Visits Found
            </p>
        </div>
        
        <div class="card">
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3 id="searchResultsTitle">Search Results</h3>
                <button class="btn btn-secondary btn-sm" onclick="backToAllRecords()">← Back to All Visits</button>
            </div>
            <div class="card-body">
                <div id="searchResultsTable"></div>
            </div>
        </div>
    </div>

    <!-- Initial Message -->
    <div id="initialMessage" class="alert alert-info" style="margin-top: 1.5rem; display: none;">
        <strong>👆 Use the Advanced Search above</strong> to find visits by prisoner, visitor, date range, duration, and more.
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid" style="margin-bottom: 2rem;">
        <?php
    $todayVisits = getOne("SELECT COUNT(*) as count FROM Visit WHERE visit_date = CURDATE()");
    $upcomingVisits = getOne("SELECT COUNT(*) as count FROM Visit WHERE visit_date > CURDATE()");
    $familyVisits = getOne("SELECT COUNT(*) as count FROM Visit WHERE visit_type = 'Family'");
    $legalVisits = getOne("SELECT COUNT(*) as count FROM Visit WHERE visit_type = 'Legal'");
        ?>
        <div class="stat-card">
            <div class="stat-icon">📅</div>
            <div class="stat-details">
                <div class="stat-number"><?= $todayVisits['count'] ?></div>
                <div class="stat-label">Today's Visits</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🔜</div>
            <div class="stat-details">
                <div class="stat-number"><?= $upcomingVisits['count'] ?></div>
                <div class="stat-label">Upcoming Visits</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">👨‍👩‍👧</div>
            <div class="stat-details">
                <div class="stat-number"><?= $familyVisits['count'] ?></div>
                <div class="stat-label">Family Visits</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">⚖️</div>
            <div class="stat-details">
                <div class="stat-number"><?= $legalVisits['count'] ?></div>
                <div class="stat-label">Legal Visits</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>All Visits (<?= count($visits) ?>)</h3>
        </div>
        <div class="table-container">
            <table id="visitsTable">
                <thead>
                    <tr>
                        <th>Visit ID</th>
                        <th>Prisoner</th>
                        <th>Prisoner Number</th>
                        <th>Visitor Name</th>
                        <th>Visit Type</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Duration (min)</th>
                        <th>Supervising Guard</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($visits as $visit): 
                        $vid = getValue($visit, ['Visit_ID', 'visit_id']);
                        $pname = getValue($visit, ['Prisoner_Name', 'Name', 'prisoner_name']);
                        $pnum = getValue($visit, ['Prisoner_Number', 'prisoner_number']);
                        $vname = getValue($visit, ['Visitor_Name', 'visitor_name']);
                        $vtype = getValue($visit, ['Visit_Type', 'visit_type']);
                        $vdate = getValue($visit, ['Visit_Date', 'visit_date']);
                        $vtime = getValue($visit, ['Visit_Time', 'visit_time']);
                        $dur = getValue($visit, ['Duration', 'duration', 'duration_minutes']);
                        $gname = getValue($visit, ['Guard_Name', 'guard_name']);
                        $vstatus = getValue($visit, ['Visit_Status', 'visit_status']);

                        $displayPrisoner = $pname ? htmlspecialchars($pname) : 'N/A';
                        $displayPrisonerNum = $pnum ? htmlspecialchars($pnum) : 'N/A';
                        $displayVisitor = $vname ? htmlspecialchars($vname) : 'N/A';
                        $displayType = $vtype ? htmlspecialchars($vtype) : 'Other';
                        $typeBadge = $vtype === 'Family' ? 'info' : ($vtype === 'Legal' ? 'warning' : 'secondary');
                        $displayDate = $vdate ? date('M d, Y', strtotime($vdate)) : 'N/A';
                        $displayTime = $vtime ? date('g:i A', strtotime($vtime)) : 'N/A';
                        $displayDuration = is_numeric($dur) ? (int)$dur . ' min' : 'N/A';
                        $displayGuard = $gname ? htmlspecialchars($gname) : 'N/A';
                        $statusBadge = $vstatus === 'Scheduled' ? 'info' : ($vstatus === 'Today' ? 'warning' : 'success');
                        $displayStatus = $vstatus ? htmlspecialchars($vstatus) : 'Completed';
                        $deleteLabel = $vname ? htmlspecialchars($vname) : 'this visit';
                    ?>
                        <tr>
                            <td><?= $vid ?></td>
                            <td><?= $displayPrisoner ?></td>
                            <td><?= $displayPrisonerNum ?></td>
                            <td><?= $displayVisitor ?></td>
                            <td>
                                <span class="badge badge-<?= 
                                    $typeBadge 
                                ?>">
                                    <?= $displayType ?>
                                </span>
                            </td>
                            <td><?= $displayDate ?></td>
                            <td><?= $displayTime ?></td>
                            <td><?= $displayDuration ?></td>
                            <td><?= $displayGuard ?></td>
                            <td>
                                <span class="badge badge-<?= 
                                    $statusBadge 
                                ?>">
                                    <?= $displayStatus ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick='editVisit(<?= json_encode($visit) ?>)'>Edit</button>
                                <button class="btn btn-sm btn-danger" onclick="confirmDelete('visits.php?delete=<?= $vid ?>', 'Visit with <?= $deleteLabel ?>')">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Visit Modal -->
<div id="addVisitModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>➕ Schedule New Visit</h2>
            <span class="close" onclick="closeModal('addVisitModal')">&times;</span>
        </div>
        <form action="../actions/add-visit.php" method="POST" onsubmit="return validateVisitForm(this)">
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
                <label for="visitor_name">Visitor Name *</label>
                <input type="text" id="visitor_name" name="visitor_name" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="visit_type">Visit Type *</label>
                    <select id="visit_type" name="visit_type" required>
                        <option value="">Select Type</option>
                        <option value="Family">Family</option>
                        <option value="Legal">Legal</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="guard_id">Supervising Guard</label>
                    <select id="guard_id" name="guard_id">
                        <option value="">Select Guard (Optional)</option>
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
                    <label for="visit_date">Visit Date *</label>
                    <input type="date" id="visit_date" name="visit_date" required>
                </div>

                <div class="form-group">
                    <label for="visit_time">Visit Time *</label>
                    <input type="time" id="visit_time" name="visit_time" required>
                </div>
            </div>

            <div class="form-group">
                <label for="duration">Duration (minutes) *</label>
                <input type="number" id="duration" name="duration" min="15" max="180" value="30" required>
                <small>Visit duration between 15-180 minutes</small>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addVisitModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Schedule Visit</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Visit Modal -->
<div id="editVisitModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>✏️ Edit Visit</h2>
            <span class="close" onclick="closeModal('editVisitModal')">&times;</span>
        </div>
        <form action="../actions/update-visit.php" method="POST" onsubmit="return validateVisitForm(this)">
            <input type="hidden" id="edit_visit_id" name="visit_id">
            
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
                <label for="edit_visitor_name">Visitor Name *</label>
                <input type="text" id="edit_visitor_name" name="visitor_name" required>
            </div>
            <div class="form-group">
                <label for="edit_visitor_relation">Visitor Relation</label>
                <input type="text" id="edit_visitor_relation" name="visitor_relation">
            </div>

            <div class="form-group">
                <label for="edit_visitor_phone">Visitor Phone</label>
                <input type="tel" id="edit_visitor_phone" name="visitor_phone">
            </div>

            <div class="form-group">
                <label for="edit_notes">Notes</label>
                <textarea id="edit_notes" name="notes" rows="3"></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="edit_visit_type">Visit Type *</label>
                    <select id="edit_visit_type" name="visit_type" required>
                        <option value="Family">Family</option>
                        <option value="Legal">Legal</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="edit_guard_id">Supervising Guard</label>
                    <select id="edit_guard_id" name="guard_id">
                        <option value="">Unassigned</option>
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
                    <label for="edit_visit_date">Visit Date *</label>
                    <input type="date" id="edit_visit_date" name="visit_date" required>
                </div>

                <div class="form-group">
                    <label for="edit_visit_time">Visit Time *</label>
                    <input type="time" id="edit_visit_time" name="visit_time" required>
                </div>
            </div>

            <div class="form-group">
                <label for="edit_duration">Duration (minutes) *</label>
                <input type="number" id="edit_duration" name="duration" min="15" max="180" required>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editVisitModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Visit</button>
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
function editVisit(visit) {
    const getProp = (obj, ...keys) => {
        for (const key of keys) {
            if (obj[key] !== undefined && obj[key] !== null) {
                return obj[key];
            }
            const lower = key.toLowerCase();
            if (obj[lower] !== undefined && obj[lower] !== null) {
                return obj[lower];
            }
        }
        return '';
    };

    document.getElementById('edit_visit_id').value = getProp(visit, 'Visit_ID', 'visit_id');
    document.getElementById('edit_prisoner_id').value = getProp(visit, 'Prisoner_ID', 'prisoner_id');
    document.getElementById('edit_visitor_name').value = getProp(visit, 'Visitor_Name', 'visitor_name');
    document.getElementById('edit_visitor_relation').value = getProp(visit, 'visitor_relation', 'Visitor_Relationship');
    document.getElementById('edit_visitor_phone').value = getProp(visit, 'visitor_phone', 'Visitor_Phone');
    document.getElementById('edit_notes').value = getProp(visit, 'notes', 'Notes');
    document.getElementById('edit_visit_type').value = getProp(visit, 'Visit_Type', 'visit_type');
    document.getElementById('edit_guard_id').value = getProp(visit, 'Guard_ID', 'guard_id', 'supervised_by_guard_id');
    document.getElementById('edit_visit_date').value = getProp(visit, 'Visit_Date', 'visit_date');
    document.getElementById('edit_visit_time').value = getProp(visit, 'Visit_Time', 'visit_time');
    document.getElementById('edit_duration').value = getProp(visit, 'Duration', 'duration', 'duration_minutes');
    openModal('editVisitModal');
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

async function performVisitSearch(event) {
    event.preventDefault();
    
    const loadingIndicator = document.getElementById('loadingIndicator');
    const searchResults = document.getElementById('searchResults');
    const allRecordsSection = document.querySelector('.card:has(#visitsTable)');
    const statsGrid = document.querySelector('.stats-grid');
    const initialMsg = document.getElementById('initialMessage');
    
    // Show loading, hide other sections
    loadingIndicator.style.display = 'block';
    searchResults.style.display = 'none';
    if (allRecordsSection) allRecordsSection.style.display = 'none';
    if (statsGrid) statsGrid.style.display = 'none';
    if (initialMsg) initialMsg.style.display = 'none';
    
    try {
        const formData = new FormData(document.getElementById('visitSearchForm'));
        const params = new URLSearchParams();
        
        // Only add non-empty parameters
        for (const [key, value] of formData.entries()) {
            if (value && value.trim() !== '') {
                params.append(key, value);
            }
        }
        
        const response = await fetch(`../actions/search-visit-ajax.php?${params}`);
        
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
            displayVisitResults(data.results, data.count);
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

function displayVisitResults(results, count) {
    const searchResults = document.getElementById('searchResults');
    const resultsTitle = document.getElementById('searchResultsTitle');
    const resultsTable = document.getElementById('searchResultsTable');
    const resultCountLarge = document.getElementById('resultCountLarge');
    const resultCountText = document.getElementById('resultCountText');
    
    // Show search results section
    searchResults.style.display = 'block';
    
    // Update count displays
    resultCountLarge.textContent = count;
    resultCountText.textContent = count === 1 ? 'Visit Found' : 'Visits Found';
    resultsTitle.innerHTML = `🔍 Search Results`;
    
    // Handle empty results
    if (results.length === 0) {
        resultsTable.innerHTML = `
            <div style="text-align: center; padding: 3rem; color: #666;">
                <div style="font-size: 4rem; margin-bottom: 1rem;">🔍</div>
                <h3 style="margin: 0 0 0.5rem 0; color: #333;">No Visits Found</h3>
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
                        <th>Visit ID</th>
                        <th>Prisoner</th>
                        <th>Prisoner #</th>
                        <th>Visitor Name</th>
                        <th>Relation</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Duration</th>
                        <th>Guard</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>`;
    
    results.forEach(visit => {
        // Format date and time
        const visitDate = visit.visit_date ? new Date(visit.visit_date).toLocaleDateString('en-US', { 
            year: 'numeric', month: 'short', day: 'numeric' 
        }) : 'N/A';
        
        const visitTime = visit.visit_time ? new Date(`1970-01-01T${visit.visit_time}`).toLocaleTimeString('en-US', { 
            hour: '2-digit', minute: '2-digit' 
        }) : 'N/A';
        
        // Guard info
        const guardName = visit.g_first_name ? `${visit.g_first_name} ${visit.g_last_name}` : 'Unassigned';
        const badgeNumber = visit.badge_number ? ` (#${visit.badge_number})` : '';
        
        // Duration
        const duration = visit.duration_minutes ? `${visit.duration_minutes} min` : 'N/A';
        
        // Relation
        const relation = visit.visitor_relation || 'N/A';
        
        // Determine status
        const visitDateTime = visit.visit_date && visit.visit_time ? new Date(`${visit.visit_date} ${visit.visit_time}`) : null;
        const now = new Date();
        let status = 'Completed';
        let statusClass = 'success';
        
        if (visitDateTime) {
            if (visitDateTime > now) {
                status = 'Scheduled';
                statusClass = 'info';
            } else if (visitDateTime.toDateString() === now.toDateString()) {
                status = 'Today';
                statusClass = 'warning';
            }
        }
        
        // Get IDs and names
        const visitId = visit.visit_id ?? visit.Visit_ID;
        const prisonerId = visit.prisoner_id ?? visit.Prisoner_ID;
        const prisonerName = `${visit.p_first_name || ''} ${visit.p_last_name || ''}`.trim() || 'Unknown';
        const prisonerNumber = prisonerId ? String(prisonerId).padStart(6, '0') : 'N/A';
        const visitorName = visit.visitor_name || 'Unknown';
        const visitType = visit.visit_type || 'Other';
        
        // Type badge color
        let typeBadge = 'secondary';
        if (visitType === 'Family') typeBadge = 'info';
        else if (visitType === 'Legal') typeBadge = 'warning';
        else if (visitType === 'Medical') typeBadge = 'danger';
        
        // Encode visit object for edit
        const visitPayload = encodeURIComponent(JSON.stringify(visit));
        
        tableHTML += `
            <tr>
                <td><strong>#${visitId}</strong></td>
                <td>${prisonerName}</td>
                <td>${prisonerNumber}</td>
                <td><strong>${visitorName}</strong></td>
                <td>${relation}</td>
                <td><span class="badge badge-${typeBadge}">${visitType}</span></td>
                <td>${visitDate}</td>
                <td>${visitTime}</td>
                <td>${duration}</td>
                <td>${guardName}${badgeNumber}</td>
                <td><span class="badge badge-${statusClass}">${status}</span></td>
                <td>
                    <button class="btn btn-sm btn-primary" onclick='editVisit(JSON.parse(decodeURIComponent("${visitPayload}")))'>Edit</button>
                    <button class="btn btn-sm btn-danger" onclick="confirmDelete('visits.php?delete=${visitId}', 'Visit #${visitId}')">Delete</button>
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

function clearVisitSearch() {
    document.getElementById('visitSearchForm').reset();
    const initialMsg = document.getElementById('initialMessage');
    if (initialMsg) initialMsg.style.display = 'block';
}

function backToAllRecords() {
    const allRecordsSection = document.querySelector('.card:has(#visitsTable)');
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
    document.getElementById('visitSearchForm').reset();
    
    // Scroll to top
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

<?php include '../includes/footer.php'; ?>
