<?php
require_once '../config/database.php';

$pageTitle = "Guards Management";
$root = "../";

// Handle delete
if (isset($_GET['delete']) && isset($_GET['id'])) {
    try {
        execute("DELETE FROM Guard WHERE guard_id = ?", [$_GET['id']]);
        $success = "Guard deleted successfully!";
    } catch (Exception $e) {
        $error = "Error deleting guard: " . $e->getMessage();
    }
}

// Fetch all blocks for the dropdown
$blocks = getAll("SELECT block_id AS Block_ID, block_name AS Block_Name FROM Block ORDER BY block_name");

// Get all guards with their assigned blocks
$guards = getAll("
    SELECT 
        g.guard_id AS Guard_ID,
        CONCAT(g.first_name, ' ', g.last_name) AS Name,
        g.first_name AS First_Name,
        g.last_name AS Last_Name,
        g.badge_number AS Badge_Number,
        g.shift AS Shift,
        g.phone AS Phone,
        g.hire_date AS Hire_Date,
        g.assigned_block_id AS Assigned_Block_ID,
        g.status AS Status,
        b.block_name AS Block_Name,
        TIMESTAMPDIFF(YEAR, g.hire_date, CURDATE()) AS Years_Of_Service,
        (SELECT COUNT(*) FROM Visit v WHERE v.supervised_by_guard_id = g.guard_id) AS Total_Visits_Supervised
    FROM Guard g
    LEFT JOIN Block b ON g.assigned_block_id = b.block_id
    ORDER BY g.guard_id DESC
");

include '../includes/header.php';
include '../includes/nav.php';
?>

<div class="main-content">
    <div class="container">
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <h1 class="page-title">🛡️ Guards Management</h1>
        <p class="page-description">Manage prison security personnel and shift assignments</p>

        <div style="margin-bottom: 1.5rem;">
            <button onclick="openModal('addGuardModal')" class="btn btn-primary">
                ➕ Add New Guard
            </button>
            <a href="guard-search.php" class="btn btn-secondary">
                🔍 Advanced Search
            </a>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">All Guards (<?php echo count($guards); ?>)</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table id="guardsTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Badge #</th>
                                <th>Name</th>
                                <th>Shift</th>
                                <th>Phone</th>
                                <th>Hire Date</th>
                                <th>Years of Service</th>
                                <th>Assigned Block</th>
                                <th>Visits Supervised</th>
                                <th>Status</th>
                                <th class="actions">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($guards as $guard): ?>
                                <tr>
                                    <td><?php echo $guard['Guard_ID']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($guard['Badge_Number']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($guard['Name']); ?></td>
                                    <td>
                                        <span class="badge badge-<?php 
                                            echo $guard['Shift'] == 'Morning' ? 'success' : 
                                                ($guard['Shift'] == 'Evening' ? 'warning' : 'secondary'); 
                                        ?>">
                                            <?php echo htmlspecialchars($guard['Shift']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($guard['Phone']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($guard['Hire_Date'])); ?></td>
                                    <td><?php echo $guard['Years_Of_Service']; ?> years</td>
                                    <td><?php echo $guard['Block_Name'] ? htmlspecialchars($guard['Block_Name']) : '<span class="badge badge-secondary">Unassigned</span>'; ?></td>
                                    <td><?php echo $guard['Total_Visits_Supervised']; ?></td>
                                    <td>
                                        <span class="badge badge-<?php 
                                            echo $guard['Status'] == 'Active' ? 'success' : 
                                                ($guard['Status'] == 'On Leave' ? 'warning' : 'secondary'); 
                                        ?>">
                                            <?php echo htmlspecialchars($guard['Status']); ?>
                                        </span>
                                    </td>
                                    <td class="table-actions">
                                        <button onclick='editGuard(<?php echo json_encode($guard); ?>)' 
                                                class="btn btn-sm btn-warning" title="Edit">✏️</button>
                                        <a href="?delete=1&id=<?php echo $guard['Guard_ID']; ?>" 
                                           onclick="return confirmDelete('<?php echo htmlspecialchars($guard['Name']); ?>')"
                                           class="btn btn-sm btn-danger" title="Delete">🗑️</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Guard Modal -->
<div id="addGuardModal" class="modal">
    <div class="modal-content" style="max-width: 800px;">
        <div class="modal-header">
            <h2 class="modal-title">➕ Add New Guard</h2>
            <span class="close" onclick="closeModal('addGuardModal')">&times;</span>
        </div>
        <form action="../actions/add-guard.php" method="POST" id="addGuardForm">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">First Name</label>
                    <input type="text" name="first_name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label required">Last Name</label>
                    <input type="text" name="last_name" class="form-control" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Badge Number</label>
                    <input type="text" name="badge_number" class="form-control" placeholder="e.g., G-1001" required>
                </div>

                <div class="form-group">
                    <label class="form-label required">Shift</label>
                    <select name="shift" class="form-control" required>
                        <option value="">Select Shift</option>
                        <option value="Morning">Morning</option>
                        <option value="Evening">Evening</option>
                        <option value="Night">Night</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Phone</label>
                    <input type="text" name="phone" class="form-control phone-input" placeholder="123-456-7890" required>
                </div>

                <div class="form-group">
                    <label class="form-label required">Hire Date</label>
                    <input type="date" name="hire_date" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Assigned Block</label>
                    <select name="assigned_block_id" class="form-control">
                        <option value="">No Assignment</option>
                        <?php foreach($blocks as $block): ?>
                            <option value="<?php echo $block['Block_ID']; ?>">
                                <?php echo htmlspecialchars($block['Block_Name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        <option value="Active" selected>Active</option>
                        <option value="On Leave">On Leave</option>
                        <option value="Retired">Retired</option>
                    </select>
                </div>
            </div>

            <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1.5rem;">
                <button type="button" onclick="closeModal('addGuardModal')" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Guard</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Guard Modal -->
<div id="editGuardModal" class="modal">
    <div class="modal-content" style="max-width: 800px;">
        <div class="modal-header">
            <h2 class="modal-title">✏️ Edit Guard</h2>
            <span class="close" onclick="closeModal('editGuardModal')">&times;</span>
        </div>
        <form action="../actions/update-guard.php" method="POST" id="editGuardForm">
            <input type="hidden" id="edit_guard_id" name="guard_id">
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">First Name</label>
                    <input type="text" id="edit_first_name" name="first_name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label required">Last Name</label>
                    <input type="text" id="edit_last_name" name="last_name" class="form-control" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Badge Number</label>
                    <input type="text" id="edit_badge_number" name="badge_number" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label required">Shift</label>
                    <select id="edit_shift" name="shift" class="form-control" required>
                        <option value="Morning">Morning</option>
                        <option value="Evening">Evening</option>
                        <option value="Night">Night</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Phone</label>
                    <input type="text" id="edit_phone" name="phone" class="form-control phone-input" required>
                </div>

                <div class="form-group">
                    <label class="form-label required">Hire Date</label>
                    <input type="date" id="edit_hire_date" name="hire_date" class="form-control" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Assigned Block</label>
                    <select id="edit_assigned_block_id" name="assigned_block_id" class="form-control">
                        <option value="">No Assignment</option>
                        <?php foreach($blocks as $block): ?>
                            <option value="<?php echo $block['Block_ID']; ?>">
                                <?php echo htmlspecialchars($block['Block_Name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select id="edit_status" name="status" class="form-control">
                        <option value="Active">Active</option>
                        <option value="On Leave">On Leave</option>
                        <option value="Retired">Retired</option>
                    </select>
                </div>
            </div>

            <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1.5rem;">
                <button type="button" onclick="closeModal('editGuardModal')" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Guard</button>
            </div>
        </form>
    </div>
</div>

<script>
function editGuard(guard) {
    document.getElementById('edit_guard_id').value = guard.Guard_ID;
    document.getElementById('edit_first_name').value = guard.First_Name;
    document.getElementById('edit_last_name').value = guard.Last_Name;
    document.getElementById('edit_badge_number').value = guard.Badge_Number;
    document.getElementById('edit_shift').value = guard.Shift;
    document.getElementById('edit_phone').value = guard.Phone;
    document.getElementById('edit_hire_date').value = guard.Hire_Date;
    document.getElementById('edit_assigned_block_id').value = guard.Assigned_Block_ID || '';
    document.getElementById('edit_status').value = guard.Status;
    openModal('editGuardModal');
}
</script>

<?php include '../includes/footer.php'; ?>
