<?php
/**
 * DDL Operations Demonstration Page
 * Demonstrating: CREATE, ALTER, DROP, TRUNCATE
 */

require_once '../config/database.php';

$pageTitle = "DDL Operations";
$root = "../";

// Handle DDL operations
if(isset($_POST['operation'])) {
    $operation = $_POST['operation'];
    $success = '';
    $error = '';
    
    try {
        switch($operation) {
            case 'alter_add_column':
                $table = $_POST['table'];
                $column = $_POST['column_name'];
                $datatype = $_POST['datatype'];
                $sql = "ALTER TABLE `$table` ADD COLUMN `$column` $datatype";
                execute($sql);
                $success = "Column '$column' added successfully to table '$table'!";
                break;
            
            case 'alter_modify_column':
                $table = $_POST['table'];
                $column = $_POST['column_name'];
                $datatype = $_POST['datatype'];
                $sql = "ALTER TABLE `$table` MODIFY COLUMN `$column` $datatype";
                execute($sql);
                $success = "Column '$column' modified successfully in table '$table'!";
                break;
            
            case 'alter_drop_column':
                $table = $_POST['table'];
                $column = $_POST['column_name'];
                $sql = "ALTER TABLE `$table` DROP COLUMN `$column`";
                execute($sql);
                $success = "Column '$column' dropped successfully from table '$table'!";
                break;
            
            case 'create_table':
                $tableName = $_POST['table_name'];
                $sql = "CREATE TABLE IF NOT EXISTS `$tableName` (
                    ID INT PRIMARY KEY AUTO_INCREMENT,
                    Name VARCHAR(100) NOT NULL,
                    Description TEXT,
                    Created_Date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )";
                execute($sql);
                $success = "Table '$tableName' created successfully!";
                break;
            
            case 'drop_table':
                $tableName = $_POST['table_name'];
                $sql = "DROP TABLE IF EXISTS `$tableName`";
                execute($sql);
                $success = "Table '$tableName' dropped successfully!";
                break;
            
            // Removed operations: truncate_table, create_index, drop_index
        }
    } catch(Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Get list of tables
try {
    $tables = getAll("SHOW TABLES");
    $tableNames = array_column($tables, 'Tables_in_' . DB_NAME);
} catch(Exception $e) {
    $error = $e->getMessage();
}

// Structure view and related SQL removed per request

include '../includes/header.php';
include '../includes/nav.php';
?>

<div class="main-content">
    <div class="container">
        <?php if(isset($success) && $success): ?>
            <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if(isset($error) && $error): ?>
            <div class="alert alert-danger">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <h1 class="page-title">🔧 DDL Operations Interface</h1>
        <p class="page-description">Demonstrate Data Definition Language operations: CREATE, ALTER, DROP, TRUNCATE</p>
        
        
        
        <!-- DDL Operations Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 1.5rem;">
            
            <!-- ALTER TABLE - Add Column -->
            <div class="card">
                <div class="card-header" style="background: linear-gradient(135deg, #3498db, #2980b9); color: white;">
                    <h3 class="card-title">➕ ALTER TABLE - Add Column</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="operation" value="alter_add_column">
                        
                        <div class="form-group">
                            <label class="form-label required">Select Table</label>
                            <select name="table" class="form-control" required>
                                <option value="">Choose Table</option>
                                <?php foreach($tableNames as $table): ?>
                                    <option value="<?php echo $table; ?>"><?php echo $table; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label required">Column Name</label>
                            <input type="text" name="column_name" class="form-control" placeholder="e.g., Blood_Group" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label required">Data Type</label>
                            <select name="datatype" class="form-control" required>
                                <option value="VARCHAR(50)">VARCHAR(50)</option>
                                <option value="VARCHAR(100)">VARCHAR(100)</option>
                                <option value="INT">INT</option>
                                <option value="DECIMAL(10,2)">DECIMAL(10,2)</option>
                                <option value="DATE">DATE</option>
                                <option value="DATETIME">DATETIME</option>
                                <option value="TEXT">TEXT</option>
                                <option value="BOOLEAN">BOOLEAN</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-full">Execute ALTER ADD</button>
                        
                        <div class="query-display" style="margin-top: 1rem;">
                            <small>SQL: ALTER TABLE table_name ADD COLUMN column_name datatype</small>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- ALTER TABLE - Modify Column -->
            <div class="card">
                <div class="card-header" style="background: linear-gradient(135deg, #f39c12, #d68910); color: white;">
                    <h3 class="card-title">✏️ ALTER TABLE - Modify Column</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="operation" value="alter_modify_column">
                        
                        <div class="form-group">
                            <label class="form-label required">Select Table</label>
                            <select name="table" class="form-control" required>
                                <option value="">Choose Table</option>
                                <?php foreach($tableNames as $table): ?>
                                    <option value="<?php echo $table; ?>"><?php echo $table; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label required">Column Name (Existing)</label>
                            <input type="text" name="column_name" class="form-control" placeholder="e.g., Phone" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label required">New Data Type</label>
                            <select name="datatype" class="form-control" required>
                                <option value="VARCHAR(20)">VARCHAR(20)</option>
                                <option value="VARCHAR(50)">VARCHAR(50)</option>
                                <option value="VARCHAR(100)">VARCHAR(100)</option>
                                <option value="INT">INT</option>
                                <option value="BIGINT">BIGINT</option>
                                <option value="TEXT">TEXT</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-warning w-full">Execute ALTER MODIFY</button>
                        
                        <div class="query-display" style="margin-top: 1rem;">
                            <small>SQL: ALTER TABLE table_name MODIFY COLUMN column_name new_datatype</small>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- ALTER TABLE - Drop Column -->
            <div class="card">
                <div class="card-header" style="background: linear-gradient(135deg, #e74c3c, #c0392b); color: white;">
                    <h3 class="card-title">🗑️ ALTER TABLE - Drop Column</h3>
                </div>
                <div class="card-body">
                    <form method="POST" onsubmit="return confirm('Are you sure you want to drop this column? This action cannot be undone!');">
                        <input type="hidden" name="operation" value="alter_drop_column">
                        
                        <div class="form-group">
                            <label class="form-label required">Select Table</label>
                            <select name="table" class="form-control" required>
                                <option value="">Choose Table</option>
                                <?php foreach($tableNames as $table): ?>
                                    <option value="<?php echo $table; ?>"><?php echo $table; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label required">Column Name to Drop</label>
                            <input type="text" name="column_name" class="form-control" placeholder="e.g., Photo_URL" required>
                        </div>
                        
                        <button type="submit" class="btn btn-danger w-full">Execute ALTER DROP</button>
                        
                        <div class="query-display" style="margin-top: 1rem;">
                            <small>SQL: ALTER TABLE table_name DROP COLUMN column_name</small>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- CREATE TABLE -->
            <div class="card">
                <div class="card-header" style="background: linear-gradient(135deg, #27ae60, #229954); color: white;">
                    <h3 class="card-title">🆕 CREATE TABLE</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="operation" value="create_table">
                        
                        <div class="form-group">
                            <label class="form-label required">New Table Name</label>
                            <input type="text" name="table_name" class="form-control" placeholder="e.g., Test_Table" required>
                        </div>
                        
                        <div class="alert alert-info" style="font-size: 0.85rem;">
                            Table will be created with default columns: ID (PK), Name, Description, Created_Date
                        </div>
                        
                        <button type="submit" class="btn btn-success w-full">Execute CREATE TABLE</button>
                        
                        <div class="query-display" style="margin-top: 1rem;">
                            <small>SQL: CREATE TABLE IF NOT EXISTS table_name (...)</small>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- DROP TABLE -->
            <div class="card">
                <div class="card-header" style="background: linear-gradient(135deg, #e74c3c, #c0392b); color: white;">
                    <h3 class="card-title">❌ DROP TABLE</h3>
                </div>
                <div class="card-body">
                    <form method="POST" onsubmit="return confirm('Are you sure you want to DROP this table? All data will be permanently lost!');">
                        <input type="hidden" name="operation" value="drop_table">
                        
                        <div class="form-group">
                            <label class="form-label required">Table Name to Drop</label>
                            <input type="text" name="table_name" class="form-control" placeholder="e.g., Test_Table" required>
                        </div>
                        
                        <div class="alert alert-danger" style="font-size: 0.85rem;">
                            <strong>⚠️ Warning:</strong> This will permanently delete the table and all its data!
                        </div>
                        
                        <button type="submit" class="btn btn-danger w-full">Execute DROP TABLE</button>
                        
                        <div class="query-display" style="margin-top: 1rem;">
                            <small>SQL: DROP TABLE IF EXISTS table_name</small>
                        </div>
                    </form>
                </div>
            </div>
            
            
            
        </div>
        
        

        
        
        <!-- DDL Operations Reference -->
        <div class="card" style="margin-top: 2rem;">
            <div class="card-header">
                <h2 class="card-title">📚 DDL Operations Reference</h2>
            </div>
            <div class="card-body">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem;">
                    <div>
                        <h4>CREATE Operations</h4>
                        <ul>
                            <li>CREATE TABLE - Create new table</li>
                            <li>CREATE VIEW - Create virtual table</li>
                        </ul>
                    </div>
                    <div>
                        <h4>ALTER Operations</h4>
                        <ul>
                            <li>ALTER ADD - Add new column</li>
                            <li>ALTER MODIFY - Change column datatype</li>
                            <li>ALTER DROP - Remove column</li>
                            <li>ALTER RENAME - Rename table/column</li>
                        </ul>
                    </div>
                    <div>
                        <h4>DROP Operations</h4>
                        <ul>
                            <li>DROP TABLE - Delete entire table</li>
                            <li>DROP VIEW - Remove view</li>
                        </ul>
                    </div>
                    <div>
                        <h4>Other DDL</h4>
                        <ul>
                            <li>RENAME - Rename database objects</li>
                            <li>COMMENT - Add comments to schema</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</div>

<?php include '../includes/footer.php'; ?>
