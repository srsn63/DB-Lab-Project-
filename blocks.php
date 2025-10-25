<?php
require_once '../config/database.php';
include '../includes/header.php';
include '../includes/nav.php';

// Handle delete block
if (isset($_GET['delete_block'])) {
    try {
        execute("DELETE FROM Block WHERE block_id = ?", [$_GET['delete_block']]);
        $success = "Block deleted successfully!";
    } catch (Exception $e) {
        $error = "Error deleting block: " . $e->getMessage();
    }
}

// Handle delete cell
if (isset($_GET['delete_cell'])) {
    try {
        execute("DELETE FROM Cell WHERE cell_id = ?", [$_GET['delete_cell']]);
        $success = "Cell deleted successfully!";
    } catch (Exception $e) {
        $error = "Error deleting cell: " . $e->getMessage();
    }
}

// Get all blocks with occupancy information
$blocks = getAll("
    SELECT 
        b.block_id,
        b.block_name,
        b.block_type,
        b.capacity as Block_Capacity,
        b.guard_id,
        CONCAT(g.first_name, ' ', g.last_name) as Guard_Name,
        g.shift as Guard_Shift,
        COUNT(c.cell_id) as Total_Cells,
        COALESCE(SUM(c.current_occupancy), 0) as Current_Occupancy,
        CASE 
            WHEN b.capacity > 0 THEN ROUND((COALESCE(SUM(c.current_occupancy), 0) / b.capacity) * 100, 1)
            ELSE 0
        END as Occupancy_Rate
    FROM Block b
    LEFT JOIN Guard g ON b.guard_id = g.guard_id
    LEFT JOIN Cell c ON b.block_id = c.block_id
    GROUP BY b.block_id, b.block_name, b.block_type, b.capacity, b.guard_id, g.first_name, g.last_name, g.shift
    ORDER BY b.block_name
");

// Get all cells with prisoner information
$cells = getAll("
    SELECT 
        c.cell_id,
        c.cell_number,
        c.block_id,
        c.capacity,
        c.current_occupancy,
        c.status,
        b.block_name,
        b.block_type,
        COUNT(p.prisoner_id) as Prisoner_Count
    FROM Cell c
    JOIN Block b ON c.block_id = b.block_id
    LEFT JOIN Prisoner p ON c.cell_id = p.cell_id
    GROUP BY c.cell_id, c.cell_number, c.block_id, c.capacity, c.current_occupancy, c.status, b.block_name, b.block_type
    ORDER BY b.block_name, c.cell_number
");

// Get guards for dropdown
$guards = getAll("SELECT guard_id, CONCAT(first_name, ' ', last_name) as name, shift FROM Guard ORDER BY first_name, last_name");

// Get blocks for cell dropdown
$blocksForDropdown = getAll("SELECT block_id, block_name, block_type FROM Block ORDER BY block_name");
?>

<div class="container">
    <div class="page-header">
        <h1>🏢 Blocks & Cells Management</h1>
        <p>Manage prison infrastructure and capacity</p>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>

    <!-- Search Section -->
    <div class="card" style="margin-bottom: 1.5rem;">
        <div class="card-header">
            <h3>🔍 Search Blocks</h3>
        </div>
        <div class="card-body">
            <form id="searchForm" onsubmit="performSearch(event)">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Block Name</label>
                        <input type="text" name="block_name" id="block_name" class="form-control" 
                               placeholder="Search by block name...">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Security Level</label>
                        <select name="block_type" id="block_type" class="form-control">
                            <option value="">All Levels</option>
                            <option value="Minimum Security">Minimum Security</option>
                            <option value="Medium Security">Medium Security</option>
                            <option value="Maximum Security">Maximum Security</option>
                            <option value="Administrative">Administrative</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Assigned Guard</label>
                        <select name="guard_id" id="guard_id" class="form-control">
                            <option value="">All Guards</option>
                            <?php foreach($guards as $guard): ?>
                                <option value="<?= $guard['guard_id'] ?>">
                                    <?= htmlspecialchars($guard['name']) ?> (<?= $guard['shift'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Occupancy Rate (%)</label>
                        <div style="display: flex; gap: 0.5rem; align-items: center;">
                            <input type="number" name="min_occupancy" id="min_occupancy" 
                                   class="form-control" placeholder="Min" min="0" max="100" style="flex: 1;">
                            <span>-</span>
                            <input type="number" name="max_occupancy" id="max_occupancy" 
                                   class="form-control" placeholder="Max" min="0" max="100" style="flex: 1;">
                        </div>
                    </div>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                    <button type="submit" class="btn btn-primary">
                        🔍 Search
                    </button>
                    <button type="button" onclick="clearSearch()" class="btn btn-secondary">
                        🔄 Clear & Show All
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Loading Indicator -->
    <div id="loadingIndicator" style="display: none; text-align: center; padding: 2rem;">
        <div style="display: inline-block; width: 50px; height: 50px; border: 5px solid #f3f3f3; border-top: 5px solid #3498db; border-radius: 50%; animation: spin 1s linear infinite;"></div>
        <p style="margin-top: 1rem; color: #3498db; font-weight: 600;">Searching...</p>
    </div>

    <!-- Blocks Section -->
    <div class="card" id="blocksSection">
        <div class="card-header">
            <h3>🏢 Prison Blocks</h3>
            <div style="display: flex; gap: 1rem; align-items: center;">
                <span id="blockCount" class="badge badge-info" style="font-size: 1rem; padding: 0.5rem 1rem;">
                    Total: <?= count($blocks) ?> blocks
                </span>
                <button class="btn btn-primary" onclick="openModal('addBlockModal')">
                    <span>➕</span> Add New Block
                </button>
            </div>
        </div>
        <div class="table-container">
            <table id="blocksTable">
                <thead>
                    <tr>
                        <th>Block ID</th>
                        <th>Block Name</th>
                        <th>Security Level</th>
                        <th>Assigned Guard</th>
                        <th>Guard Shift</th>
                        <th>Total Cells</th>
                        <th>Block Capacity</th>
                        <th>Current Occupancy</th>
                        <th>Occupancy Rate</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($blocks as $block): ?>
                        <tr>
                            <td><?= $block['block_id'] ?></td>
                            <td><strong><?= htmlspecialchars($block['block_name']) ?></strong></td>
                            <td>
                                <span class="badge badge-<?= 
                                    strpos($block['block_type'], 'Maximum') !== false ? 'danger' : 
                                    (strpos($block['block_type'], 'Medium') !== false ? 'warning' : 'success') 
                                ?>">
                                    <?= $block['block_type'] ?>
                                </span>
                            </td>
                            <td><?= $block['Guard_Name'] ?: 'Unassigned' ?></td>
                            <td><?= $block['Guard_Shift'] ?: '-' ?></td>
                            <td><?= $block['Total_Cells'] ?></td>
                            <td><?= $block['Block_Capacity'] ?></td>
                            <td><?= $block['Current_Occupancy'] ?></td>
                            <td>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?= min($block['Occupancy_Rate'], 100) ?>%"></div>
                                    <span class="progress-text"><?= $block['Occupancy_Rate'] ?>%</span>
                                </div>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick='editBlock(<?= json_encode($block) ?>)'>Edit</button>
                                <button class="btn btn-sm btn-danger" onclick="confirmDelete('blocks.php?delete_block=<?= $block['block_id'] ?>', '<?= htmlspecialchars($block['block_name']) ?>')">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Search Cells Section -->
    <div class="card" style="margin-top: 2rem;">
        <div class="card-header">
            <h3>🔍 Search Cells</h3>
        </div>
        <div class="card-body">
            <form id="cellSearchForm" onsubmit="performCellSearch(event)">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Cell Number</label>
                        <input type="text" name="cell_number" id="cell_number" class="form-control" placeholder="e.g., A-101">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Block</label>
                        <select name="block_id" id="cell_block_filter" class="form-control">
                            <option value="">All Blocks</option>
                            <?php foreach ($blocksForDropdown as $block): ?>
                                <option value="<?= $block['block_id'] ?>">
                                    <?= htmlspecialchars($block['block_name']) ?> (<?= $block['block_type'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="cell_status" class="form-control">
                            <option value="">All Status</option>
                            <option value="Active">Active</option>
                            <option value="Maintenance">Maintenance</option>
                            <option value="Closed">Closed</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Occupancy (0 - 2)</label>
                        <div style="display: flex; gap: 0.5rem; align-items: center;">
                            <input type="number" name="occupancy_from" id="occupancy_from" min="0" max="2" class="form-control" placeholder="Min" style="flex:1;">
                            <span>-</span>
                            <input type="number" name="occupancy_to" id="occupancy_to" min="0" max="2" class="form-control" placeholder="Max" style="flex:1;">
                        </div>
                    </div>
                </div>

                <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                    <button type="submit" class="btn btn-primary">🔍 Search</button>
                    <button type="button" onclick="clearCellSearch()" class="btn btn-secondary">🔄 Clear & Show All</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Cells Loading Indicator -->
    <div id="cellLoadingIndicator" style="display: none; text-align: center; padding: 2rem;">
        <div style="display: inline-block; width: 50px; height: 50px; border: 5px solid #f3f3f3; border-top: 5px solid #3498db; border-radius: 50%; animation: spin 1s linear infinite;"></div>
        <p style="margin-top: 1rem; color: #3498db; font-weight: 600;">Searching cells...</p>
    </div>

    <!-- Cells Section -->
    <div class="card" id="cellsSection" style="margin-top: 1rem;">
        <div class="card-header">
            <h3>🚪 Prison Cells</h3>
            <span id="cellCount" class="badge badge-info" style="font-size: 1rem; padding: 0.5rem 1rem;">Total: <?= count($cells) ?> cells</span>
            <button class="btn btn-primary" onclick="openModal('addCellModal')">
                <span>➕</span> Add New Cell
            </button>
        </div>
        <div class="table-container">
            <table id="cellsTable">
                <thead>
                    <tr>
                        <th>Cell ID</th>
                        <th>Cell Number</th>
                        <th>Block</th>
                        <th>Security Level</th>
                        <th>Capacity</th>
                        <th>Current Occupancy</th>
                        <th>Available Space</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cells as $cell): ?>
                        <?php 
                            $available = $cell['capacity'] - $cell['current_occupancy'];
                            $isFull = $available == 0;
                        ?>
                        <tr>
                            <td><?= $cell['cell_id'] ?></td>
                            <td><strong><?= htmlspecialchars($cell['cell_number']) ?></strong></td>
                            <td><?= htmlspecialchars($cell['block_name']) ?></td>
                            <td>
                                <span class="badge badge-<?= 
                                    strpos($cell['block_type'], 'Maximum') !== false ? 'danger' : 
                                    (strpos($cell['block_type'], 'Medium') !== false ? 'warning' : 'success') 
                                ?>">
                                    <?= $cell['block_type'] ?>
                                </span>
                            </td>
                            <td><?= $cell['capacity'] ?></td>
                            <td><?= $cell['current_occupancy'] ?></td>
                            <td><?= $available ?></td>
                            <td>
                                <span class="badge badge-<?= $cell['status'] == 'Active' ? 'success' : ($cell['status'] == 'Maintenance' ? 'warning' : 'danger') ?>">
                                    <?= $cell['status'] ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick='editCell(<?= json_encode($cell) ?>)'>Edit</button>
                                <button class="btn btn-sm btn-danger" onclick="confirmDelete('blocks.php?delete_cell=<?= $cell['cell_id'] ?>', 'Cell <?= htmlspecialchars($cell['cell_number']) ?>')">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Block Modal -->
<div id="addBlockModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>➕ Add New Block</h2>
            <span class="close" onclick="closeModal('addBlockModal')">&times;</span>
        </div>
        <form action="../actions/add-block.php" method="POST">
            <div class="form-group">
                <label for="block_name">Block Name *</label>
                <input type="text" id="block_name" name="block_name" placeholder="e.g., Block A, East Wing" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="block_type">Security Level *</label>
                    <select id="block_type" name="block_type" required>
                        <option value="">Select Level</option>
                        <option value="Minimum Security">Minimum Security</option>
                        <option value="Medium Security">Medium Security</option>
                        <option value="Maximum Security">Maximum Security</option>
                        <option value="Administrative">Administrative</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="capacity">Capacity *</label>
                    <input type="number" id="capacity" name="capacity" min="1" value="100" required>
                    <small>Maximum number of prisoners this block can hold</small>
                </div>
            </div>

            <div class="form-group">
                <label for="guard_id">Assigned Guard</label>
                <select id="guard_id" name="guard_id">
                    <option value="">Select Guard (Optional)</option>
                    <?php foreach ($guards as $guard): ?>
                        <option value="<?= $guard['guard_id'] ?>">
                            <?= htmlspecialchars($guard['name']) ?> (<?= $guard['shift'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addBlockModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Block</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Block Modal -->
<div id="editBlockModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>✏️ Edit Block</h2>
            <span class="close" onclick="closeModal('editBlockModal')">&times;</span>
        </div>
        <form action="../actions/update-block.php" method="POST">
            <input type="hidden" id="edit_block_id" name="block_id">
            
            <div class="form-group">
                <label for="edit_block_name">Block Name *</label>
                <input type="text" id="edit_block_name" name="block_name" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="edit_block_type">Security Level *</label>
                    <select id="edit_block_type" name="block_type" required>
                        <option value="Minimum Security">Minimum Security</option>
                        <option value="Medium Security">Medium Security</option>
                        <option value="Maximum Security">Maximum Security</option>
                        <option value="Administrative">Administrative</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="edit_capacity">Capacity *</label>
                    <input type="number" id="edit_capacity" name="capacity" min="1" required>
                </div>
            </div>

            <div class="form-group">
                <label for="edit_guard_id">Assigned Guard</label>
                <select id="edit_guard_id" name="guard_id">
                    <option value="">Unassigned</option>
                    <?php foreach ($guards as $guard): ?>
                        <option value="<?= $guard['guard_id'] ?>">
                            <?= htmlspecialchars($guard['name']) ?> (<?= $guard['shift'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editBlockModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Block</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Cell Modal -->
<div id="addCellModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>➕ Add New Cell</h2>
            <span class="close" onclick="closeModal('addCellModal')">&times;</span>
        </div>
        <form action="../actions/add-cell.php" method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label for="cell_number">Cell Number *</label>
                    <input type="text" id="cell_number" name="cell_number" placeholder="e.g., A-101" required>
                </div>

                <div class="form-group">
                    <label for="cell_block_id">Block *</label>
                    <select id="cell_block_id" name="block_id" required>
                        <option value="">Select Block</option>
                        <?php foreach ($blocksForDropdown as $block): ?>
                            <option value="<?= $block['block_id'] ?>">
                                <?= htmlspecialchars($block['block_name']) ?> (<?= $block['block_type'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="capacity">Capacity *</label>
                    <input type="number" id="capacity" name="capacity" min="1" max="10" value="2" required>
                    <small>Number of prisoners this cell can hold</small>
                </div>

                <div class="form-group">
                    <label for="occupancy">Current Occupancy *</label>
                    <input type="number" id="occupancy" name="occupancy" min="0" value="0" required>
                    <small>Current number of prisoners</small>
                </div>
            </div>

            <div class="form-group">
                <label for="status">Cell Status *</label>
                <select id="status" name="status" required>
                    <option value="Active">Active</option>
                    <option value="Maintenance">Maintenance</option>
                    <option value="Closed">Closed</option>
                </select>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addCellModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Cell</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Cell Modal -->
<div id="editCellModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>✏️ Edit Cell</h2>
            <span class="close" onclick="closeModal('editCellModal')">&times;</span>
        </div>
        <form action="../actions/update-cell.php" method="POST">
            <input type="hidden" id="edit_cell_id" name="cell_id">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="edit_cell_number">Cell Number *</label>
                    <input type="text" id="edit_cell_number" name="cell_number" required>
                </div>

                <div class="form-group">
                    <label for="edit_cell_block_id">Block *</label>
                    <select id="edit_cell_block_id" name="block_id" required>
                        <?php foreach ($blocksForDropdown as $block): ?>
                            <option value="<?= $block['block_id'] ?>">
                                <?= htmlspecialchars($block['block_name']) ?> (<?= $block['block_type'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="edit_capacity">Capacity *</label>
                    <input type="number" id="edit_capacity" name="capacity" min="1" max="10" required>
                </div>

                <div class="form-group">
                    <label for="edit_occupancy">Current Occupancy *</label>
                    <input type="number" id="edit_occupancy" name="occupancy" min="0" required>
                </div>
            </div>

            <div class="form-group">
                <label for="edit_status">Cell Status *</label>
                <select id="edit_status" name="status" required>
                    <option value="Active">Active</option>
                    <option value="Maintenance">Maintenance</option>
                    <option value="Closed">Closed</option>
                </select>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editCellModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Cell</button>
            </div>
        </form>
    </div>
</div>

<script>
function performSearch(event) {
    event.preventDefault();
    
    // Show loading indicator
    document.getElementById('loadingIndicator').style.display = 'block';
    document.getElementById('blocksSection').style.display = 'none';
    
    // Get form data
    const formData = new FormData(document.getElementById('searchForm'));
    const params = new URLSearchParams(formData).toString();
    
    // Perform AJAX request
    fetch(`../actions/search-block-ajax.php?${params}`)
        .then(response => response.json())
        .then(data => {
            // Hide loading
            document.getElementById('loadingIndicator').style.display = 'none';
            
            if (data.success) {
                displayBlocks(data.results, data.count);
                
                // Smooth scroll to results
                setTimeout(() => {
                    document.getElementById('blocksSection').scrollIntoView({ 
                        behavior: 'smooth', 
                        block: 'start' 
                    });
                }, 100);
            } else {
                alert('Error: ' + data.error);
                document.getElementById('blocksSection').style.display = 'block';
            }
        })
        .catch(error => {
            document.getElementById('loadingIndicator').style.display = 'none';
            document.getElementById('blocksSection').style.display = 'block';
            alert('Search failed: ' + error.message);
        });
}

function displayBlocks(blocks, count) {
    // Update count
    document.getElementById('blockCount').textContent = `Found: ${count} block${count !== 1 ? 's' : ''}`;
    
    const tbody = document.querySelector('#blocksTable tbody');
    tbody.innerHTML = '';
    
    if (count === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="10" style="text-align: center; padding: 2rem; color: #666;">
                    <strong>No blocks found matching your search criteria.</strong><br>
                    Try adjusting your filters.
                </td>
            </tr>
        `;
    } else {
        blocks.forEach(block => {
            const securityClass = block.block_type === 'Maximum Security' ? 'danger' : 
                                (block.block_type === 'Medium Security' ? 'warning' : 'success');
            
            const occupancyClass = block.Occupancy_Rate > 90 ? 'danger' : 
                                  (block.Occupancy_Rate > 70 ? 'warning' : 'success');
            
            const guardName = block.Guard_Name ? escapeHtml(block.Guard_Name) : 'Unassigned';
            const guardShift = block.Guard_Shift ? escapeHtml(block.Guard_Shift) : '-';
            
            const row = `
                <tr>
                    <td>${block.block_id}</td>
                    <td><strong>${escapeHtml(block.block_name)}</strong></td>
                    <td><span class="badge badge-${securityClass}">${escapeHtml(block.block_type)}</span></td>
                    <td>${guardName}</td>
                    <td>${guardShift}</td>
                    <td>${block.Total_Cells}</td>
                    <td>${block.Block_Capacity}</td>
                    <td>${block.Current_Occupancy}</td>
                    <td>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: ${Math.min(block.Occupancy_Rate, 100)}%"></div>
                            <span class="progress-text">${block.Occupancy_Rate}%</span>
                        </div>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-primary" onclick='editBlock(${JSON.stringify(block)})'>Edit</button>
                        <button class="btn btn-sm btn-danger" onclick="confirmDelete('blocks.php?delete_block=${block.block_id}', '${escapeHtml(block.block_name)}')">Delete</button>
                    </td>
                </tr>
            `;
            tbody.innerHTML += row;
        });
    }
    
    document.getElementById('blocksSection').style.display = 'block';
}

function clearSearch() {
    document.getElementById('searchForm').reset();
    location.reload();
}

function confirmDelete(url, name) {
    if (confirm(`Are you sure you want to delete ${name}?`)) {
        window.location.href = url;
    }
    return false;
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function editBlock(block) {
    document.getElementById('edit_block_id').value = block.block_id;
    document.getElementById('edit_block_name').value = block.block_name;
    document.getElementById('edit_block_type').value = block.block_type;
    document.getElementById('edit_capacity').value = block.capacity;
    document.getElementById('edit_guard_id').value = block.guard_id || '';
    openModal('editBlockModal');
}

function editCell(cell) {
    document.getElementById('edit_cell_id').value = cell.cell_id;
    document.getElementById('edit_cell_number').value = cell.cell_number;
    document.getElementById('edit_cell_block_id').value = cell.block_id;
    document.getElementById('edit_capacity').value = cell.capacity;
    document.getElementById('edit_occupancy').value = cell.current_occupancy;
    document.getElementById('edit_status').value = cell.status;
    openModal('editCellModal');
}

// Cells search (AJAX)
function performCellSearch(event) {
    event.preventDefault();

    // Show loading
    document.getElementById('cellLoadingIndicator').style.display = 'block';
    document.getElementById('cellsSection').style.display = 'none';

    // Params
    const formData = new FormData(document.getElementById('cellSearchForm'));
    const params = new URLSearchParams(formData).toString();

    fetch(`../actions/search-cell-ajax.php?${params}`)
        .then(r => r.json())
        .then(data => {
            document.getElementById('cellLoadingIndicator').style.display = 'none';
            if (data.success) {
                displayCells(data.results, data.count);
                setTimeout(() => {
                    document.getElementById('cellsSection').scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 100);
            } else {
                alert('Error: ' + data.error);
                document.getElementById('cellsSection').style.display = 'block';
            }
        })
        .catch(err => {
            document.getElementById('cellLoadingIndicator').style.display = 'none';
            document.getElementById('cellsSection').style.display = 'block';
            alert('Search failed: ' + err.message);
        });
}

function displayCells(cells, count) {
    // Update count
    const badge = document.getElementById('cellCount');
    if (badge) badge.textContent = `Found: ${count} cell${count !== 1 ? 's' : ''}`;

    const tbody = document.querySelector('#cellsTable tbody');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (count === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="9" style="text-align:center; padding: 2rem; color: #666;">
                    <strong>No cells found matching your search.</strong>
                </td>
            </tr>
        `;
    } else {
        cells.forEach(cell => {
            const available = (parseInt(cell.capacity, 10) || 0) - (parseInt(cell.current_occupancy, 10) || 0);
            const secClass = cell.block_type.includes('Maximum') ? 'danger' : (cell.block_type.includes('Medium') ? 'warning' : 'success');
            const statusClass = cell.status === 'Active' ? 'success' : (cell.status === 'Maintenance' ? 'warning' : 'danger');

            const row = `
                <tr>
                    <td>${cell.cell_id}</td>
                    <td><strong>${escapeHtml(cell.cell_number)}</strong></td>
                    <td>${escapeHtml(cell.block_name)}</td>
                    <td><span class="badge badge-${secClass}">${escapeHtml(cell.block_type)}</span></td>
                    <td>${cell.capacity}</td>
                    <td>${cell.current_occupancy}</td>
                    <td>${available}</td>
                    <td><span class="badge badge-${statusClass}">${escapeHtml(cell.status)}</span></td>
                    <td>
                        <button class="btn btn-sm btn-primary" onclick='editCell(${JSON.stringify(cell)})'>Edit</button>
                        <button class="btn btn-sm btn-danger" onclick="confirmDelete('blocks.php?delete_cell=${cell.cell_id}', 'Cell ${escapeHtml(cell.cell_number)}')">Delete</button>
                    </td>
                </tr>
            `;
            tbody.innerHTML += row;
        });
    }

    document.getElementById('cellsSection').style.display = 'block';
}

function clearCellSearch() {
    document.getElementById('cellSearchForm').reset();
    location.reload();
}
</script>

<style>
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>

<?php include '../includes/footer.php'; ?>
