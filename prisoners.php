<?php
/**
 * Prisoners Management Page
 * Full CRUD Operations
 */

require_once '../config/database.php';

$pageTitle = "Prisoners Management";
$root = "../";
// Safe defaults to avoid undefined variable errors
$prisoners = $cases = $cells = [];

// Handle delete action
if(isset($_GET['delete']) && isset($_GET['id'])) {
    try {
        execute("DELETE FROM Prisoner WHERE prisoner_id = ?", [$_GET['id']]);
        $success = "Prisoner deleted successfully!";
    } catch(Exception $e) {
        $error = "Error deleting prisoner: " . $e->getMessage();
    }
}

// Fetch all prisoners with case and cell information
try {
            $prisoners = getAll("
                SELECT 
                    p.prisoner_id AS Prisoner_ID,
                    CONCAT(p.first_name, ' ', p.last_name) AS Name,
                    p.gender AS Gender,
                    p.date_of_birth AS DOB,
                    p.admission_date AS Admission_Date,
                    p.release_date AS Release_Date,
                    p.status AS Behavior_Status,
                    LPAD(p.prisoner_id, 6, '0') AS Prisoner_Number,
                    cd.case_number AS Case_Number,
                    cd.case_type AS Crime_Type,
                    cd.sentence_years AS Sentence_Years,
                    c.cell_number AS Cell_Number,
                    b.block_name AS Block_Name,
                    b.block_type AS Block_Type,
                    p.case_id AS Case_ID,
                    p.cell_id AS Cell_ID
                FROM Prisoner p
                LEFT JOIN Case_Details cd ON p.case_id = cd.case_id
                LEFT JOIN Cell c ON p.cell_id = c.cell_id
                LEFT JOIN Block b ON c.block_id = b.block_id
                ORDER BY p.prisoner_id DESC
            ");
    
    // Fetch cases for dropdown
    $cases = getAll("SELECT case_id AS Case_ID, case_number AS Case_Number, case_type AS Crime_Type FROM Case_Details ORDER BY case_number");
    
    // Fetch available cells for dropdown (only cells with free seats)
    $cells = getAll("
            SELECT 
                c.cell_id AS Cell_ID,
                c.cell_number AS Cell_Number,
                b.block_name AS Block_Name,
                COALESCE(c.capacity, 0) - COALESCE(c.current_occupancy, 0) AS Available_Seats,
                c.capacity AS Capacity,
                COALESCE(c.current_occupancy, 0) AS Current_Occupancy
            FROM Cell c
            INNER JOIN Block b ON c.block_id = b.block_id
            WHERE COALESCE(c.current_occupancy, 0) < COALESCE(c.capacity, 0)
            ORDER BY b.block_name, c.cell_number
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
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <h1 class="page-title">👥 Prisoners Management</h1>
        <p class="page-description">Manage prisoner records with full CRUD operations</p>
        
        <!-- Add New Prisoner Button -->
        <div style="margin-bottom: 1.5rem;">
            <button onclick="openModal('addPrisonerModal')" class="btn btn-primary">
                ➕ Add New Prisoner
            </button>
            <a href="../pages/search.php" class="btn btn-secondary">
                🔍 Advanced Search
            </a>
        </div>
        
        <!-- Prisoners Table -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">All Prisoners (<?php echo count($prisoners); ?>)</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table id="prisonersTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Gender</th>
                                <th>Age</th>
                                <th>Case Number</th>
                                <th>Crime Type</th>
                                <th>Sentence</th>
                                <th>Cell</th>
                                <th>Block</th>
                                <th>Admission Date</th>
                                <th>Release Date</th>
                                <th>Behavior</th>
                                <th class="actions">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($prisoners as $prisoner): ?>
                                <tr>
                                    <td><?php echo $prisoner['Prisoner_ID']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($prisoner['Name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($prisoner['Gender']); ?></td>
                                    <td><?php echo date_diff(date_create($prisoner['DOB']), date_create('today'))->y; ?></td>
                                    <td><?php echo htmlspecialchars($prisoner['Case_Number'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($prisoner['Crime_Type'] ?? 'N/A'); ?></td>
                                    <td><?php echo $prisoner['Sentence_Years'] ?? 'N/A'; ?> years</td>
                                    <td><?php echo htmlspecialchars($prisoner['Cell_Number'] ?? 'Unassigned'); ?></td>
                                    <td>
                                        <?php if($prisoner['Block_Type']): ?>
                                            <span class="badge badge-<?php 
                                                echo $prisoner['Block_Type'] == 'Maximum Security' ? 'danger' : 
                                                    ($prisoner['Block_Type'] == 'Medium Security' ? 'warning' : 'success'); 
                                            ?>">
                                                <?php echo htmlspecialchars($prisoner['Block_Name']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($prisoner['Admission_Date'])); ?></td>
                                    <td><?php echo $prisoner['Release_Date'] ? date('M d, Y', strtotime($prisoner['Release_Date'])) : 'N/A'; ?></td>
                                    <td>
                                        <span class="badge badge-<?php 
                                            echo $prisoner['Behavior_Status'] == 'Active' ? 'success' : 
                                                ($prisoner['Behavior_Status'] == 'Released' ? 'info' : 
                                                ($prisoner['Behavior_Status'] == 'Transferred' ? 'warning' : 'danger')); 
                                        ?>">
                                            <?php echo htmlspecialchars($prisoner['Behavior_Status']); ?>
                                        </span>
                                    </td>
                                    <td class="table-actions">
                                        <button onclick='editPrisoner(<?php echo json_encode($prisoner); ?>)' 
                                                class="btn btn-sm btn-warning" title="Edit">✏️</button>
                                        <a href="?delete=1&id=<?php echo $prisoner['Prisoner_ID']; ?>" 
                                           onclick="return confirmDelete('<?php echo htmlspecialchars($prisoner['Name']); ?>')"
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

<!-- Add Prisoner Modal -->
<div id="addPrisonerModal" class="modal">
    <div class="modal-content" style="max-width: 800px;">
        <div class="modal-header">
            <h2 class="modal-title">➕ Add New Prisoner</h2>
            <span class="close" onclick="closeModal('addPrisonerModal')">&times;</span>
        </div>
        <form action="../actions/add-prisoner.php" method="POST" id="addPrisonerForm">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Full Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label required">Date of Birth</label>
                    <input type="date" name="dob" class="form-control" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Gender</label>
                    <select name="gender" class="form-control" required>
                        <option value="">Select Gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control phone-input">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Address</label>
                <textarea name="address" class="form-control" rows="2"></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Emergency Contact Name</label>
                    <input type="text" name="emergency_contact" class="form-control">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Emergency Contact Phone</label>
                    <input type="text" name="emergency_phone" class="form-control phone-input">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Admission Date</label>
                    <input type="date" name="admission_date" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Release Date</label>
                    <input type="date" name="release_date" class="form-control">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Case</label>
                    <select name="case_id" class="form-control">
                        <option value="">Select Case</option>
                        <?php foreach($cases as $case): ?>
                            <option value="<?php echo $case['Case_ID']; ?>">
                                <?php echo htmlspecialchars($case['Case_Number'] . ' - ' . $case['Crime_Type']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Cell Assignment</label>
                    <select name="cell_id" class="form-control">
                        <option value="">Select Cell</option>
                        <?php foreach($cells as $cell): ?>
                            <option value="<?php echo $cell['Cell_ID']; ?>">
                                <?php 
                                    $label = $cell['Block_Name'] . ' - ' . $cell['Cell_Number'];
                                    $free = (int)($cell['Available_Seats'] ?? 0);
                                    $cap = (int)($cell['Capacity'] ?? 0);
                                    echo htmlspecialchars($label . ' (' . $free . ' free of ' . $cap . ')'); 
                                ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="behavior_status" class="form-control">
                    <option value="Active" selected>Active</option>
                    <option value="Released">Released</option>
                    <option value="Transferred">Transferred</option>
                    <option value="Deceased">Deceased</option>
                </select>
            </div>
            
            <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1.5rem;">
                <button type="button" onclick="closeModal('addPrisonerModal')" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Prisoner</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Prisoner Modal -->
<div id="editPrisonerModal" class="modal">
    <div class="modal-content" style="max-width: 800px;">
        <div class="modal-header">
            <h2 class="modal-title">✏️ Edit Prisoner</h2>
            <span class="close" onclick="closeModal('editPrisonerModal')">&times;</span>
        </div>
        <form action="../actions/update-prisoner.php" method="POST" id="editPrisonerForm">
            <input type="hidden" id="edit_prisoner_id" name="prisoner_id">
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Full Name</label>
                    <input type="text" id="edit_name" name="name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label required">Prisoner Number</label>
                    <input type="text" id="edit_prisoner_number" name="prisoner_number" class="form-control" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Gender</label>
                    <select id="edit_gender" name="gender" class="form-control" required>
                        <option value="M">Male</option>
                        <option value="F">Female</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label required">Date of Birth</label>
                    <input type="date" id="edit_dob" name="dob" class="form-control" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Crime Type</label>
                    <select id="edit_crime_type" name="crime_type" class="form-control" required>
                        <option value="Murder">Murder</option>
                        <option value="Robbery">Robbery</option>
                        <option value="Assault">Assault</option>
                        <option value="Drug Trafficking">Drug Trafficking</option>
                        <option value="Fraud">Fraud</option>
                        <option value="Burglary">Burglary</option>
                        <option value="Kidnapping">Kidnapping</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label required">Behavior</label>
                    <select id="edit_behavior" name="behavior" class="form-control" required>
                        <option value="Good">Good</option>
                        <option value="Average">Average</option>
                        <option value="Poor">Poor</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Sentence Start</label>
                    <input type="date" id="edit_sentence_start" name="sentence_start" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label required">Sentence End</label>
                    <input type="date" id="edit_sentence_end" name="sentence_end" class="form-control" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Case</label>
                    <select id="edit_case_id" name="case_id" class="form-control">
                        <option value="">Select Case</option>
                        <?php foreach($cases as $case): ?>
                            <option value="<?php echo $case['Case_ID']; ?>">
                                <?php echo htmlspecialchars($case['Case_Number'] . ' - ' . $case['Crime_Type']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Cell Assignment</label>
                    <select id="edit_cell_id" name="cell_id" class="form-control">
                        <option value="">Select Cell</option>
                        <?php foreach($cells as $cell): ?>
                            <option value="<?php echo $cell['Cell_ID']; ?>">
                                <?php echo htmlspecialchars($cell['Block_Name'] . ' - ' . $cell['Cell_Number']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1.5rem;">
                <button type="button" onclick="closeModal('editPrisonerModal')" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Prisoner</button>
            </div>
        </form>
    </div>
</div>

<script>
function editPrisoner(prisoner) {
    document.getElementById('edit_prisoner_id').value = prisoner.Prisoner_ID;
    document.getElementById('edit_name').value = prisoner.Name;
    document.getElementById('edit_prisoner_number').value = prisoner.Prisoner_Number;
    document.getElementById('edit_gender').value = prisoner.Gender;
    document.getElementById('edit_dob').value = prisoner.DOB;
    document.getElementById('edit_crime_type').value = prisoner.Crime_Type;
    document.getElementById('edit_behavior').value = prisoner.Behavior;
    document.getElementById('edit_sentence_start').value = prisoner.Sentence_Start;
    document.getElementById('edit_sentence_end').value = prisoner.Sentence_End;
    document.getElementById('edit_case_id').value = prisoner.Case_ID || '';
    document.getElementById('edit_cell_id').value = prisoner.Cell_ID || '';
    openModal('editPrisonerModal');
}
</script>

<?php 
$extraScripts = '<script src="../js/validation.js"></script>
<script>
    setupRealtimeValidation("addPrisonerForm");
</script>';
include '../includes/footer.php'; 
?>
