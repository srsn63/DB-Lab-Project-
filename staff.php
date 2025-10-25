<?php
/**
 * Staff Management Page
 */

require_once '../config/database.php';

$pageTitle = "Staff Management";
$root = "../";
// Safe default
$staff = [];
// Handle delete
if(isset($_GET['delete']) && isset($_GET['id'])) {
    try {
        execute("DELETE FROM Staff WHERE staff_id = ?", [$_GET['id']]);
        $success = "Staff member deleted successfully!";
    } catch(Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Fetch all staff with statistics
try {
    $staff = getAll("
        SELECT 
            s.staff_id AS Staff_ID,
            CONCAT(s.first_name, ' ', s.last_name) AS Name,
            s.first_name AS First_Name,
            s.last_name AS Last_Name,
            s.role AS Role,
            s.phone AS Phone,
            s.email AS Email,
            s.hire_date AS Hire_Date,
            s.salary AS Salary,
            s.status AS Status,
            TIMESTAMPDIFF(YEAR, s.hire_date, CURDATE()) AS Years_Of_Service
        FROM Staff s
        ORDER BY s.staff_id DESC
    ");
} catch(Exception $e) {
    $error = $e->getMessage();
}

include '../includes/header.php';
include '../includes/nav.php';
?>

<div class="main-content">
    <div class="container">
        <?php if(isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <h1 class="page-title">👔 Staff Management</h1>
        <p class="page-description">Manage prison staff members and their roles</p>
        
        <div style="margin-bottom: 1.5rem; display: flex; gap: 1rem;">
            <button onclick="openModal('addStaffModal')" class="btn btn-primary">
                ➕ Add New Staff Member
            </button>
            <a href="staff-search.php" class="btn btn-info">
                🔍 Advanced Search
            </a>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">All Staff Members (<?php echo count($staff); ?>)</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Role</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Hire Date</th>
                                <th>Years of Service</th>
                                <th>Salary</th>
                                <th>Status</th>
                                <th class="actions">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($staff as $member): ?>
                                <tr>
                                    <td><?php echo $member['Staff_ID']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($member['Name']); ?></strong></td>
                                    <td>
                                        <span class="badge badge-<?php 
                                            echo in_array($member['Role'], ['Doctor', 'Nurse']) ? 'success' : 
                                                (in_array($member['Role'], ['Warden', 'Administrator']) ? 'danger' : 'info'); 
                                        ?>">
                                            <?php echo htmlspecialchars($member['Role']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($member['Phone'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($member['Email'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($member['Hire_Date'])); ?></td>
                                    <td><?php echo $member['Years_Of_Service']; ?> years</td>
                                    <td>$<?php echo number_format($member['Salary'], 2); ?></td>
                                    <td>
                                        <span class="badge badge-<?php 
                                            echo $member['Status'] == 'Active' ? 'success' : 
                                                ($member['Status'] == 'On Leave' ? 'warning' : 'secondary'); 
                                        ?>">
                                            <?php echo htmlspecialchars($member['Status']); ?>
                                        </span>
                                    </td>
                                    <td class="table-actions">
                                        <button onclick='editStaff(<?php echo json_encode($member); ?>)' 
                                                class="btn btn-sm btn-warning" title="Edit">✏️</button>
                                        <a href="?delete=1&id=<?php echo $member['Staff_ID']; ?>" 
                                           onclick="return confirmDelete('<?php echo addslashes($member['Name']); ?>')"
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

<!-- Add Staff Modal -->
<div id="addStaffModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">➕ Add New Staff Member</h2>
            <span class="close" onclick="closeModal('addStaffModal')">&times;</span>
        </div>
        <form action="../actions/add-staff.php" method="POST">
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
            
            <div class="form-group">
                <label class="form-label required">Role</label>
                <select name="role" class="form-control" required>
                    <option value="">Select Role</option>
                    <option value="Doctor">Doctor</option>
                    <option value="Nurse">Nurse</option>
                    <option value="Psychologist">Psychologist</option>
                    <option value="Administrator">Administrator</option>
                    <option value="Counselor">Counselor</option>
                    <option value="Warden">Warden</option>
                    <option value="Cook">Cook</option>
                    <option value="Librarian">Librarian</option>
                    <option value="Maintenance">Maintenance</option>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Hire Date</label>
                    <input type="date" name="hire_date" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Salary</label>
                    <input type="number" name="salary" class="form-control" step="0.01" placeholder="50000.00">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label required">Status</label>
                <select name="status" class="form-control" required>
                    <option value="Active">Active</option>
                    <option value="On Leave">On Leave</option>
                    <option value="Retired">Retired</option>
                </select>
            </div>
            
            <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1.5rem;">
                <button type="button" onclick="closeModal('addStaffModal')" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Staff Member</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Staff Modal -->
<div id="editStaffModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">✏️ Edit Staff Member</h2>
            <span class="close" onclick="closeModal('editStaffModal')">&times;</span>
        </div>
        <form action="../actions/update-staff.php" method="POST">
            <input type="hidden" id="edit_staff_id" name="staff_id">
            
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
            
            <div class="form-group">
                <label class="form-label required">Role</label>
                <select id="edit_role" name="role" class="form-control" required>
                    <option value="Doctor">Doctor</option>
                    <option value="Nurse">Nurse</option>
                    <option value="Psychologist">Psychologist</option>
                    <option value="Administrator">Administrator</option>
                    <option value="Counselor">Counselor</option>
                    <option value="Warden">Warden</option>
                    <option value="Cook">Cook</option>
                    <option value="Librarian">Librarian</option>
                    <option value="Maintenance">Maintenance</option>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Phone</label>
                    <input type="tel" id="edit_phone" name="phone" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label required">Email</label>
                    <input type="email" id="edit_email" name="email" class="form-control" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Hire Date</label>
                    <input type="date" id="edit_hire_date" name="hire_date" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label required">Salary</label>
                    <input type="number" id="edit_salary" name="salary" class="form-control" step="0.01" required>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label required">Status</label>
                <select id="edit_status" name="status" class="form-control" required>
                    <option value="Active">Active</option>
                    <option value="On Leave">On Leave</option>
                    <option value="Retired">Retired</option>
                </select>
            </div>
            
            <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1.5rem;">
                <button type="button" onclick="closeModal('editStaffModal')" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Staff Member</button>
            </div>
        </form>
    </div>
</div>

<script>
function editStaff(staff) {
    document.getElementById('edit_staff_id').value = staff.staff_id;
    
    // Split name if it exists (for backward compatibility)
    let nameParts = staff.Name ? staff.Name.split(' ') : ['', ''];
    document.getElementById('edit_first_name').value = nameParts[0] || '';
    document.getElementById('edit_last_name').value = nameParts.slice(1).join(' ') || '';
    
    document.getElementById('edit_role').value = staff.Role;
    document.getElementById('edit_phone').value = staff.Phone;
    document.getElementById('edit_email').value = staff.Email;
    document.getElementById('edit_hire_date').value = staff.Hire_Date;
    document.getElementById('edit_salary').value = staff.Salary;
    document.getElementById('edit_status').value = staff.Status;
    openModal('editStaffModal');
}
</script>

<?php include '../includes/footer.php'; ?>
