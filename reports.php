<?php
/**
 * Reports & SQL Queries Demonstration Page
 * Showcasing: JOINs, Subqueries, Set Operations, Aggregates, Views
 */

require_once '../config/database.php';

$pageTitle = "Reports & Queries";
$root = "../";

// Helper: Deduplicate normalized keys added by database normalization
// We keep a single column per logical field by using a canonical key
// (case-insensitive, underscores removed). Prefer snake_case keys when both
// snake_case and PascalCase exist (better header formatting).
function dedupeColumns(array $rows) {
    if (empty($rows)) return $rows;
    $first = $rows[0];
    $keys = array_keys($first);
    $canonicalMap = [];
    foreach ($keys as $k) {
        $canon = strtolower(str_replace('_', '', $k));
        if (!isset($canonicalMap[$canon])) {
            $canonicalMap[$canon] = $k; // take first seen
        } else {
            $existing = $canonicalMap[$canon];
            // prefer snake_case version (more underscores wins)
            if (substr_count($k, '_') > substr_count($existing, '_')) {
                $canonicalMap[$canon] = $k;
            }
        }
    }
    $keepKeys = array_values($canonicalMap);
    $result = [];
    foreach ($rows as $row) {
        $clean = [];
        foreach ($keepKeys as $k) {
            $clean[$k] = array_key_exists($k, $row) ? $row[$k] : null;
        }
        $result[] = $clean;
    }
    return $result;
}

// Execute query if requested
$selectedQuery = $_GET['query'] ?? '';
$queryResults = null;
$querySQL = '';
$queryTitle = '';
$executionTime = 0;

if($selectedQuery) {
    $startTime = microtime(true);
    
    try {
        switch($selectedQuery) {
            // ===== BASIC SELECT QUERIES =====
            case 'all_prisoners':
                $queryTitle = "All Prisoners - Basic SELECT";
                $querySQL = "SELECT prisoner_id as Prisoner_ID, CONCAT(first_name, ' ', last_name) as Name, gender as Gender, date_of_birth as DOB, admission_date as Admission_Date, release_date as Release_Date, status as Behavior_Status 
                            FROM Prisoner 
                            ORDER BY prisoner_id DESC";
                $queryResults = getAll($querySQL);
                break;
            
            case 'prisoners_by_block':
                $queryTitle = "Prisoners Filtered by Block Type - WHERE Clause";
                $querySQL = "SELECT CONCAT(p.first_name, ' ', p.last_name) as Name, p.gender as Gender, b.block_name as Block_Name, b.block_type as Block_Type, c.cell_number as Cell_Number
                            FROM Prisoner p
                            INNER JOIN Cell c ON p.cell_id = c.cell_id
                            INNER JOIN Block b ON c.block_id = b.block_id
                            WHERE b.block_type = 'Maximum Security'
                            ORDER BY p.first_name, p.last_name";
                $queryResults = getAll($querySQL);
                break;
            
            // ===== JOIN OPERATIONS =====
            case 'prisoners_with_case':
                $queryTitle = "Prisoners with Case Details - INNER JOIN";
                $querySQL = "SELECT p.prisoner_id as Prisoner_ID, CONCAT(p.first_name, ' ', p.last_name) as Name, p.admission_date as Admission_Date,
                            cd.case_number AS Case_Number, cd.case_type AS Crime_Type, cd.sentence_years AS Sentence_Years, cd.court_name AS Court_Name
                            FROM Prisoner p
                            INNER JOIN Case_Details cd ON p.case_id = cd.case_id
                            ORDER BY cd.sentence_years DESC";
                $queryResults = getAll($querySQL);
                break;
            
            case 'prisoners_block_cell':
                $queryTitle = "Prisoners with Block and Cell Info - Multiple JOINs";
                $querySQL = "SELECT CONCAT(p.first_name, ' ', p.last_name) as Prisoner_Name, p.gender as Gender, p.status as Behavior_Status,
                            c.cell_number as Cell_Number, b.block_name as Block_Name, b.block_type as Block_Type,
                            CONCAT(g.first_name, ' ', g.last_name) as Guard_Name, g.shift as Shift
                            FROM Prisoner p
                            LEFT JOIN Cell c ON p.cell_id = c.cell_id
                            LEFT JOIN Block b ON c.block_id = b.block_id
                            LEFT JOIN Guard g ON b.guard_id = g.guard_id
                            ORDER BY b.block_name, c.cell_number";
                $queryResults = getAll($querySQL);
                break;
            
            case 'blocks_prisoner_count':
                $queryTitle = "All Blocks with Prisoner Count - LEFT JOIN";
                $querySQL = "SELECT b.block_name as Block_Name, b.block_type as Block_Type, b.capacity as Capacity,
                            COUNT(p.prisoner_id) as Prisoner_Count,
                            ROUND((COUNT(p.prisoner_id) / b.capacity) * 100, 2) as Occupancy_Rate
                            FROM Block b
                            LEFT JOIN Cell c ON b.block_id = c.block_id
                            LEFT JOIN Prisoner p ON c.cell_id = p.cell_id
                            GROUP BY b.block_id, b.block_name, b.block_type, b.capacity
                            ORDER BY Occupancy_Rate DESC";
                $queryResults = getAll($querySQL);
                break;
            
            case 'guards_assigned_blocks':
                $queryTitle = "Guards with Assigned Blocks - INNER JOIN";
                $querySQL = "SELECT g.guard_id as Guard_ID, CONCAT(g.first_name, ' ', g.last_name) as Name, g.shift as Shift, g.phone as Phone,
                            b.block_name as Block_Name, b.block_type as Block_Type, b.capacity as Capacity
                            FROM Guard g
                            LEFT JOIN Block b ON g.guard_id = b.guard_id
                            ORDER BY g.first_name, g.last_name";
                $queryResults = getAll($querySQL);
                break;
            
            case 'visitors_with_details':
                $queryTitle = "Visitors with Prisoner and Guard Info - Multiple JOINs";
                $querySQL = "SELECT v.visit_id as Visit_ID, v.visitor_name as Visitor_Name, COALESCE(v.visitor_relation, v.visit_type) as Visitor_Relationship, v.visit_date as Visit_Date, v.visit_time as Visit_Time,
                            CONCAT(p.first_name, ' ', p.last_name) as Prisoner_Name, p.status as Behavior_Status,
                            CONCAT(g.first_name, ' ', g.last_name) as Supervising_Guard, v.visit_type as Visit_Type
                            FROM Visit v
                            INNER JOIN Prisoner p ON v.prisoner_id = p.prisoner_id
                            LEFT JOIN Guard g ON v.supervised_by_guard_id = g.guard_id
                            ORDER BY v.visit_date DESC, v.visit_time DESC
                            LIMIT 30";
                $queryResults = getAll($querySQL);
                break;
            
            // ===== SUBQUERIES =====
            case 'above_avg_sentence':
                $queryTitle = "Prisoners with Above-Average Sentence - Subquery";
                $querySQL = "SELECT CONCAT(p.first_name, ' ', p.last_name) as Name, cd.case_type AS Crime_Type, cd.sentence_years AS Sentence_Years,
                            (SELECT ROUND(AVG(sentence_years), 2) FROM Case_Details) as Average_Sentence
                            FROM Prisoner p
                            INNER JOIN Case_Details cd ON p.case_id = cd.case_id
                            WHERE cd.sentence_years > (SELECT AVG(sentence_years) FROM Case_Details)
                            ORDER BY cd.sentence_years DESC";
                $queryResults = getAll($querySQL);
                break;
            
            case 'overcrowded_blocks':
                $queryTitle = "Blocks with Above-Average Occupancy - Subquery";
                $querySQL = "SELECT b.block_name as Block_Name, b.block_type as Block_Type, b.capacity as Capacity,
                            COUNT(p.prisoner_id) as Current_Count,
                            ROUND((COUNT(p.prisoner_id) / b.capacity) * 100, 2) as Occupancy_Rate
                            FROM Block b
                            LEFT JOIN Cell c ON b.block_id = c.block_id
                            LEFT JOIN Prisoner p ON c.cell_id = p.cell_id
                            GROUP BY b.block_id, b.block_name, b.block_type, b.capacity
                            HAVING COUNT(p.prisoner_id) > (
                                SELECT AVG(prisoner_count) FROM (
                                    SELECT COUNT(p2.prisoner_id) as prisoner_count
                                    FROM Block b2
                                    LEFT JOIN Cell c2 ON b2.block_id = c2.block_id
                                    LEFT JOIN Prisoner p2 ON c2.cell_id = p2.cell_id
                                    GROUP BY b2.block_id
                                ) as subquery
                            )
                            ORDER BY Occupancy_Rate DESC";
                $queryResults = getAll($querySQL);
                break;
            
            case 'prisoners_no_visitors':
                $queryTitle = "Prisoners Who Never Had Visitors - NOT IN Subquery";
                $querySQL = "SELECT p.prisoner_id as Prisoner_ID, CONCAT(p.first_name, ' ', p.last_name) as Name, p.admission_date as Admission_Date, p.status as Behavior_Status,
                            b.block_name as Block_Name, DATEDIFF(CURDATE(), p.admission_date) as Days_Imprisoned
                            FROM Prisoner p
                            LEFT JOIN Cell c ON p.cell_id = c.cell_id
                            LEFT JOIN Block b ON c.block_id = b.block_id
                            WHERE p.prisoner_id NOT IN (SELECT DISTINCT prisoner_id FROM Visit)
                            ORDER BY Days_Imprisoned DESC";
                $queryResults = getAll($querySQL);
                break;
            
            case 'guards_most_visits':
                $queryTitle = "Guards Who Supervised Most Visits - Correlated Subquery";
                $querySQL = "SELECT g.guard_id as Guard_ID, CONCAT(g.first_name, ' ', g.last_name) as Name, g.shift as Shift,
                            (SELECT COUNT(*) FROM Visit v WHERE v.supervised_by_guard_id = g.guard_id) as Visits_Supervised
                            FROM Guard g
                            WHERE (SELECT COUNT(*) FROM Visit v WHERE v.supervised_by_guard_id = g.guard_id) > 0
                            ORDER BY Visits_Supervised DESC";
                $queryResults = getAll($querySQL);
                break;
            
            case 'staff_with_medical':
                $queryTitle = "Medical Staff with Their Cases - EXISTS Subquery";
                $querySQL = "SELECT s.staff_id as Staff_ID, CONCAT(s.first_name, ' ', s.last_name) as Name, s.role as Role, s.phone as Phone,
                            (SELECT COUNT(*) FROM Medical_Record mr WHERE mr.staff_id = s.staff_id) as Cases_Handled
                            FROM Staff s
                            WHERE s.role IN ('Doctor', 'Psychiatrist', 'Nurse')
                            AND EXISTS (SELECT 1 FROM Medical_Record mr WHERE mr.staff_id = s.staff_id)
                            ORDER BY Cases_Handled DESC";
                $queryResults = getAll($querySQL);
                break;
            
            // ===== SET OPERATIONS =====
            case 'union_staff_guards':
                $queryTitle = "All Personnel (Staff UNION Guards) - UNION";
                $querySQL = "SELECT CONCAT(s.first_name, ' ', s.last_name) as Name, 'Staff' as Type, s.role as Position, s.phone as Phone,
                            COALESCE(s.email, CONCAT(LOWER(REPLACE(CONCAT(s.first_name, '.', s.last_name), ' ', '')), '@staff.prison')) as Email,
                            s.hire_date as Hire_Date, s.salary as Salary
                            FROM Staff s
                            UNION
                            SELECT CONCAT(g.first_name, ' ', g.last_name) as Name, 'Guard' as Type, g.shift as Position, g.phone as Phone,
                            CONCAT(LOWER(REPLACE(CONCAT(g.first_name, '.', g.last_name), ' ', '')), '@guard.prison') as Email,
                            g.hire_date as Hire_Date, NULL as Salary
                            FROM Guard g
                            ORDER BY Name";
                $queryResults = getAll($querySQL);
                break;
            
            case 'prisoners_visits_and_medical':
                $queryTitle = "Prisoners with Both Visits AND Medical Records - INTERSECT Simulation";
                $querySQL = "SELECT DISTINCT p.prisoner_id as Prisoner_ID, CONCAT(p.first_name, ' ', p.last_name) as Name, p.status as Behavior_Status,
                            (SELECT COUNT(*) FROM Visit v WHERE v.prisoner_id = p.prisoner_id) as Visit_Count,
                            (SELECT COUNT(*) FROM Medical_Record mr WHERE mr.prisoner_id = p.prisoner_id) as Medical_Count
                            FROM Prisoner p
                            WHERE p.prisoner_id IN (SELECT prisoner_id FROM Visit)
                            AND p.prisoner_id IN (SELECT prisoner_id FROM Medical_Record)
                            ORDER BY Visit_Count DESC, Medical_Count DESC";
                $queryResults = getAll($querySQL);
                break;
            
            case 'prisoners_no_disciplinary':
                $queryTitle = "Prisoners WITHOUT Disciplinary Records - EXCEPT Simulation";
                $querySQL = "SELECT p.prisoner_id as Prisoner_ID, CONCAT(p.first_name, ' ', p.last_name) as Name, p.admission_date as Admission_Date, p.status as Behavior_Status,
                            cd.case_type AS Crime_Type, b.block_name as Block_Name
                            FROM Prisoner p
                            LEFT JOIN Case_Details cd ON p.case_id = cd.case_id
                            LEFT JOIN Cell c ON p.cell_id = c.cell_id
                            LEFT JOIN Block b ON c.block_id = b.block_id
                            WHERE p.prisoner_id NOT IN (SELECT DISTINCT prisoner_id FROM Disciplinary_Record)
                            ORDER BY p.admission_date DESC";
                $queryResults = getAll($querySQL);
                break;
            
            // ===== AGGREGATE FUNCTIONS =====
            case 'count_per_block':
                $queryTitle = "Count of Prisoners Per Block - COUNT & GROUP BY";
                $querySQL = "SELECT b.block_name as Block_Name, b.block_type as Block_Type, b.capacity as Capacity,
                            COUNT(p.prisoner_id) as Prisoner_Count,
                            b.capacity - COUNT(p.prisoner_id) as Available_Space
                            FROM Block b
                            LEFT JOIN Cell c ON b.block_id = c.block_id
                            LEFT JOIN Prisoner p ON c.cell_id = p.cell_id
                            GROUP BY b.block_id, b.block_name, b.block_type, b.capacity
                            ORDER BY Prisoner_Count DESC";
                $queryResults = getAll($querySQL);
                break;
            
            case 'avg_sentence_by_crime':
                $queryTitle = "Average Sentence by Crime Type - AVG & GROUP BY";
                $querySQL = "SELECT case_type as Crime_Type, 
                            COUNT(*) as Case_Count,
                            ROUND(AVG(sentence_years), 2) as Avg_Sentence,
                            MIN(sentence_years) as Min_Sentence,
                            MAX(sentence_years) as Max_Sentence
                            FROM Case_Details
                            GROUP BY case_type
                            ORDER BY Avg_Sentence DESC";
                $queryResults = getAll($querySQL);
                break;
            
            case 'total_visits_per_prisoner':
                $queryTitle = "Total Visits Per Prisoner - COUNT & GROUP BY";
                $querySQL = "SELECT CONCAT(p.first_name, ' ', p.last_name) as Name, p.status as Behavior_Status,
                            COUNT(v.visit_id) as Total_Visits,
                            MAX(v.visit_date) as Last_Visit_Date
                            FROM Prisoner p
                            LEFT JOIN Visit v ON p.prisoner_id = v.prisoner_id
                            GROUP BY p.prisoner_id, Name, p.status
                            HAVING COUNT(v.visit_id) > 0
                            ORDER BY Total_Visits DESC";
                $queryResults = getAll($querySQL);
                break;
            
            case 'staff_count_by_role':
                $queryTitle = "Staff Count by Role - COUNT & GROUP BY";
                $querySQL = "SELECT role as Role, 
                            COUNT(*) as Staff_Count,
                            ROUND(AVG(salary), 2) as Avg_Salary,
                            MIN(hire_date) as Earliest_Hire,
                            MAX(hire_date) as Latest_Hire
                            FROM Staff
                            GROUP BY role
                            ORDER BY Staff_Count DESC, Avg_Salary DESC";
                $queryResults = getAll($querySQL);
                break;
            
            case 'monthly_admissions':
                $queryTitle = "Monthly Admission Statistics - DATE Functions & GROUP BY";
                $querySQL = "SELECT 
                            YEAR(admission_date) as Year,
                            MONTH(admission_date) as Month,
                            MONTHNAME(admission_date) as Month_Name,
                            COUNT(*) as Admissions_Count,
                            GROUP_CONCAT(CONCAT(first_name, ' ', last_name) SEPARATOR ', ') as Admitted_Prisoners
                            FROM Prisoner
                            WHERE admission_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                            GROUP BY YEAR(admission_date), MONTH(admission_date), MONTHNAME(admission_date)
                            ORDER BY Year DESC, Month DESC";
                $queryResults = getAll($querySQL);
                break;
            
            case 'prisoners_multiple_visits':
                $queryTitle = "Prisoners with More Than 2 Visits - HAVING Clause";
                $querySQL = "SELECT p.prisoner_id as Prisoner_ID, CONCAT(p.first_name, ' ', p.last_name) as Name, p.status as Behavior_Status,
                            COUNT(v.visit_id) as Visit_Count,
                            MIN(v.visit_date) as First_Visit,
                            MAX(v.visit_date) as Last_Visit
                            FROM Prisoner p
                            INNER JOIN Visit v ON p.prisoner_id = v.prisoner_id
                            GROUP BY p.prisoner_id, Name, p.status
                            HAVING COUNT(v.visit_id) > 2
                            ORDER BY Visit_Count DESC";
                $queryResults = getAll($querySQL);
                break;
            
            // ===== DATE-BASED QUERIES =====
            case 'release_after_5_years':
                $queryTitle = "Prisoners to be Released After 5 Years from Today - DATE_ADD";
                $querySQL = "SELECT CONCAT(p.first_name, ' ', p.last_name) as Name, p.admission_date as Admission_Date, p.release_date as Release_Date,
                            cd.case_type AS Crime_Type, cd.sentence_years AS Sentence_Years,
                            DATEDIFF(p.release_date, CURDATE()) as Days_Until_Release
                            FROM Prisoner p
                            INNER JOIN Case_Details cd ON p.case_id = cd.case_id
                            WHERE p.release_date > DATE_ADD(CURDATE(), INTERVAL 5 YEAR)
                            ORDER BY p.release_date";
                $queryResults = getAll($querySQL);
                break;
            
            case 'recent_releases':
                $queryTitle = "Prisoners Released in Last 6 Months - DATE_SUB";
                $querySQL = "SELECT CONCAT(p.first_name, ' ', p.last_name) as Name, p.release_date as Release_Date, p.admission_date as Admission_Date,
                            cd.case_type AS Crime_Type, cd.sentence_years AS Sentence_Years,
                            DATEDIFF(p.release_date, p.admission_date) as Days_Served
                            FROM Prisoner p
                            INNER JOIN Case_Details cd ON p.case_id = cd.case_id
                            WHERE p.release_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 MONTH) AND CURDATE()
                            ORDER BY p.release_date DESC";
                $queryResults = getAll($querySQL);
                break;
            
            case 'upcoming_parole':
                $queryTitle = "Upcoming Parole Hearings in Next Month - BETWEEN";
                $querySQL = "SELECT CONCAT(p.first_name, ' ', p.last_name) as Name, pa.application_date as Application_Date, pa.hearing_date as Hearing_Date, pa.status as Status,
                            cd.case_type AS Crime_Type, cd.sentence_years AS Sentence_Years,
                            DATEDIFF(pa.hearing_date, CURDATE()) as Days_Until_Hearing
                            FROM Parole pa
                            INNER JOIN Prisoner p ON pa.prisoner_id = p.prisoner_id
                            INNER JOIN Case_Details cd ON p.case_id = cd.case_id
                            WHERE pa.hearing_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 1 MONTH)
                            ORDER BY pa.hearing_date";
                $queryResults = getAll($querySQL);
                break;
            
            case 'long_serving_prisoners':
                $queryTitle = "Prisoners Serving More Than 10 Years - DATEDIFF";
                $querySQL = "SELECT CONCAT(p.first_name, ' ', p.last_name) as Name, p.admission_date as Admission_Date, p.release_date as Release_Date,
                            cd.case_type AS Crime_Type, cd.sentence_years AS Sentence_Years,
                            TIMESTAMPDIFF(YEAR, p.admission_date, CURDATE()) as Years_Served,
                            DATEDIFF(CURDATE(), p.admission_date) as Days_Served
                            FROM Prisoner p
                            INNER JOIN Case_Details cd ON p.case_id = cd.case_id
                            WHERE TIMESTAMPDIFF(YEAR, p.admission_date, CURDATE()) >= 10
                            ORDER BY Years_Served DESC";
                $queryResults = getAll($querySQL);
                break;
            
            case 'recent_visits_30days':
                $queryTitle = "Recent Visits (Last 30 Days) - DATE Functions";
                $querySQL = "SELECT v.visit_date as Visit_Date, v.visit_time as Visit_Time, CONCAT(p.first_name, ' ', p.last_name) as Prisoner,
                            v.visitor_name as Visitor_Name, v.visitor_relation as Visitor_Relationship, v.duration_minutes as Duration_Minutes, v.visit_type as Visit_Type,
                            DATEDIFF(CURDATE(), v.visit_date) as Days_Ago
                            FROM Visit v
                            INNER JOIN Prisoner p ON v.prisoner_id = p.prisoner_id
                            WHERE v.visit_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                            ORDER BY v.visit_date DESC, v.visit_time DESC";
                $queryResults = getAll($querySQL);
                break;
            
            // ===== ORDER BY & LIMIT =====
            case 'top_10_longest_serving':
                $queryTitle = "Top 10 Longest-Serving Prisoners - ORDER BY & LIMIT";
                $querySQL = "SELECT CONCAT(p.first_name, ' ', p.last_name) AS Name, p.admission_date AS Admission_Date, cd.case_type AS Crime_Type, cd.sentence_years AS Sentence_Years,
                            TIMESTAMPDIFF(YEAR, p.admission_date, CURDATE()) as Years_Served,
                            b.block_name as Block_Name, p.status as Behavior_Status
                            FROM Prisoner p
                            INNER JOIN Case_Details cd ON p.case_id = cd.case_id
                            LEFT JOIN Cell c ON p.cell_id = c.cell_id
                            LEFT JOIN Block b ON c.block_id = b.block_id
                            ORDER BY p.admission_date ASC
                            LIMIT 10";
                $queryResults = getAll($querySQL);
                break;
            
            case 'most_recent_admissions':
                $queryTitle = "Most Recent Admissions - ORDER BY DESC & LIMIT";
                $querySQL = "SELECT CONCAT(p.first_name, ' ', p.last_name) AS Name, p.admission_date AS Admission_Date, p.gender AS Gender, cd.case_type AS Crime_Type,
                            b.block_name as Block_Name, c.cell_number as Cell_Number, p.status as Behavior_Status
                            FROM Prisoner p
                            LEFT JOIN Case_Details cd ON p.case_id = cd.case_id
                            LEFT JOIN Cell c ON p.cell_id = c.cell_id
                            LEFT JOIN Block b ON c.block_id = b.block_id
                            ORDER BY p.admission_date DESC
                            LIMIT 15";
                $queryResults = getAll($querySQL);
                break;
            
            case 'prisoners_by_release_date':
                $queryTitle = "Prisoners Sorted by Release Date - ORDER BY with NULL handling";
                $querySQL = "SELECT CONCAT(p.first_name, ' ', p.last_name) as Name, p.admission_date as Admission_Date, p.release_date as Release_Date,
                            cd.case_type as Crime_Type, cd.sentence_years as Sentence_Years,
                            CASE 
                                WHEN p.release_date IS NULL THEN 'No Release Date'
                                WHEN p.release_date < CURDATE() THEN 'Already Released'
                                ELSE CONCAT(DATEDIFF(p.release_date, CURDATE()), ' days remaining')
                            END as Release_Status
                            FROM Prisoner p
                            INNER JOIN Case_Details cd ON p.case_id = cd.case_id
                            ORDER BY p.release_date IS NULL, p.release_date";
                $queryResults = getAll($querySQL);
                break;
            
            // ===== PATTERN MATCHING =====
            case 'search_prisoner_name':
                $queryTitle = "Search Prisoners by Name Pattern - LIKE";
                $querySQL = "SELECT CONCAT(p.first_name, ' ', p.last_name) AS Name, p.gender AS Gender, cd.case_type AS Crime_Type, b.block_name AS Block_Name, p.status AS Behavior_Status
                            FROM Prisoner p
                            LEFT JOIN Case_Details cd ON p.case_id = cd.case_id
                            LEFT JOIN Cell c ON p.cell_id = c.cell_id
                            LEFT JOIN Block b ON c.block_id = b.block_id
                            WHERE CONCAT(p.first_name, ' ', p.last_name) LIKE '%John%' 
                               OR CONCAT(p.first_name, ' ', p.last_name) LIKE '%James%' 
                               OR CONCAT(p.first_name, ' ', p.last_name) LIKE '%Michael%'
                            ORDER BY Name";
                $queryResults = getAll($querySQL);
                break;
            
            case 'cases_from_court':
                $queryTitle = "Find Cases from Specific Courts - LIKE Pattern";
                $querySQL = "SELECT case_number AS Case_Number, case_type AS Crime_Type, sentence_years AS Sentence_Years, court_name AS Court_Name, conviction_date AS Case_Date
                            FROM Case_Details
                            WHERE court_name LIKE '%Court%' OR court_name LIKE '%Criminal%'
                            ORDER BY conviction_date DESC";
                $queryResults = getAll($querySQL);
                break;
            
            // ===== VIEWS QUERIES =====
            case 'view_prisoner_summary':
                $queryTitle = "Prisoner Summary View - Querying from VIEW";
                // Use SELECT * to be resilient to environment-specific view columns
                $querySQL = "SELECT * FROM Prisoner_Summary_View ORDER BY 1";
                $queryResults = getAll($querySQL);
                break;
            
            case 'view_active_parole':
                $queryTitle = "Active Parole View - Querying from VIEW";
                // Use SELECT * to avoid Unknown column errors when view schemas differ
                $querySQL = "SELECT * FROM Active_Parole_View ORDER BY 1";
                $queryResults = getAll($querySQL);
                break;
            
            case 'view_block_occupancy':
                $queryTitle = "Block Occupancy View - Querying from VIEW";
                // Be resilient to column name differences across environments
                $querySQL = "SELECT * FROM Block_Occupancy_View ORDER BY 1";
                $queryResults = getAll($querySQL);
                break;
            
            case 'view_staff_assignment':
                $queryTitle = "Staff Assignment View - Querying from VIEW";
                // Be resilient to differing view schemas
                $querySQL = "SELECT * FROM Staff_Assignment_View ORDER BY 1";
                $queryResults = getAll($querySQL);
                break;
                
            // ===== COMPLEX QUERIES =====
            case 'complex_analytics':
                $queryTitle = "Complex Analytics - Multiple Operations Combined";
                $querySQL = "SELECT 
                            b.block_name as Block_Name,
                            b.block_type as Block_Type,
                            COUNT(DISTINCT p.prisoner_id) as Total_Prisoners,
                            COUNT(DISTINCT v.visit_id) as Total_Visits,
                            COUNT(DISTINCT mr.record_id) as Medical_Records,
                            COUNT(DISTINCT dr.record_id) as Disciplinary_Records,
                            ROUND(AVG(cd.sentence_years), 2) as Avg_Sentence
                            FROM Block b
                            LEFT JOIN Cell c ON b.block_id = c.block_id
                            LEFT JOIN Prisoner p ON c.cell_id = p.cell_id
                            LEFT JOIN Visit v ON p.prisoner_id = v.prisoner_id
                            LEFT JOIN Medical_Record mr ON p.prisoner_id = mr.prisoner_id
                            LEFT JOIN Disciplinary_Record dr ON p.prisoner_id = dr.prisoner_id
                            LEFT JOIN Case_Details cd ON p.case_id = cd.case_id
                            GROUP BY b.block_id, b.block_name, b.block_type
                            ORDER BY Total_Prisoners DESC";
                $queryResults = getAll($querySQL);
                break;
        }
        
        // Remove duplicate logical columns introduced by normalization
        if (is_array($queryResults)) {
            $queryResults = dedupeColumns($queryResults);
        }
        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        
    } catch(Exception $e) {
        $error = $e->getMessage();
    }
}

include '../includes/header.php';
include '../includes/nav.php';
?>

<div class="main-content">
    <div class="container">
        <h1 class="page-title">📈 Reports & SQL Queries Demonstration</h1>
        <p class="page-description">Comprehensive demonstration of SQL operations: JOINs, Subqueries, Set Operations, Aggregates, Views, and more.</p>
        
        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <!-- Query Categories -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">📋 Select Query Category</h2>
            </div>
            <div class="card-body">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem;">
                    
                    <!-- Basic Queries -->
                    <div class="card" style="background: linear-gradient(135deg, #3498db, #2980b9);">
                        <div class="card-header">
                            <h3 style="color: white; font-size: 1.1rem;">🔹 Basic SELECT Queries</h3>
                        </div>
                        <div class="card-body">
                            <a href="?query=all_prisoners#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">All Prisoners</a>
                            <a href="?query=prisoners_by_block#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Filter by Block Type</a>
                        </div>
                    </div>
                    
                    <!-- JOIN Operations -->
                    <div class="card" style="background: linear-gradient(135deg, #27ae60, #229954);">
                        <div class="card-header">
                            <h3 style="color: white; font-size: 1.1rem;">🔗 JOIN Operations</h3>
                        </div>
                        <div class="card-body">
                            <a href="?query=prisoners_with_case#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">INNER JOIN - Cases</a>
                            <a href="?query=prisoners_block_cell#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Multiple JOINs</a>
                            <a href="?query=blocks_prisoner_count#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">LEFT JOIN - Blocks</a>
                            <a href="?query=guards_assigned_blocks#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Guards & Blocks</a>
                            <a href="?query=visitors_with_details#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Visitors Details</a>
                        </div>
                    </div>
                    
                    <!-- Subqueries -->
                    <div class="card" style="background: linear-gradient(135deg, #f39c12, #d68910);">
                        <div class="card-header">
                            <h3 style="color: white; font-size: 1.1rem;">🔍 Subqueries</h3>
                        </div>
                        <div class="card-body">
                            <a href="?query=above_avg_sentence#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Above Avg Sentence</a>
                            <a href="?query=overcrowded_blocks#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Overcrowded Blocks</a>
                            <a href="?query=prisoners_no_visitors#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">No Visitors (NOT IN)</a>
                            <a href="?query=guards_most_visits#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Correlated Subquery</a>
                            <a href="?query=staff_with_medical#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">EXISTS Subquery</a>
                        </div>
                    </div>
                    
                    <!-- Set Operations -->
                    <div class="card" style="background: linear-gradient(135deg, #e74c3c, #c0392b);">
                        <div class="card-header">
                            <h3 style="color: white; font-size: 1.1rem;">🔀 Set Operations</h3>
                        </div>
                        <div class="card-body">
                            <a href="?query=union_staff_guards#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">UNION - Staff & Guards</a>
                            <a href="?query=prisoners_visits_and_medical#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">INTERSECT Simulation</a>
                            <a href="?query=prisoners_no_disciplinary#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">EXCEPT Simulation</a>
                        </div>
                    </div>
                    
                    <!-- Aggregate Functions -->
                    <div class="card" style="background: linear-gradient(135deg, #9b59b6, #8e44ad);">
                        <div class="card-header">
                            <h3 style="color: white; font-size: 1.1rem;">📊 Aggregate Functions</h3>
                        </div>
                        <div class="card-body">
                            <a href="?query=count_per_block#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">COUNT - Per Block</a>
                            <a href="?query=avg_sentence_by_crime#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">AVG - By Crime Type</a>
                            <a href="?query=total_visits_per_prisoner#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Visits Per Prisoner</a>
                            <a href="?query=staff_count_by_role#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Staff by Role</a>
                            <a href="?query=monthly_admissions#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Monthly Statistics</a>
                            <a href="?query=prisoners_multiple_visits#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">HAVING Clause</a>
                        </div>
                    </div>
                    
                    <!-- Date-Based Queries -->
                    <div class="card" style="background: linear-gradient(135deg, #1abc9c, #16a085);">
                        <div class="card-header">
                            <h3 style="color: white; font-size: 1.1rem;">📅 Date-Based Queries</h3>
                        </div>
                        <div class="card-body">
                            <a href="?query=release_after_5_years#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Release After 5 Years</a>
                            <a href="?query=recent_releases#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Recent Releases</a>
                            <a href="?query=upcoming_parole#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Upcoming Parole</a>
                            <a href="?query=long_serving_prisoners#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">10+ Years Service</a>
                            <a href="?query=recent_visits_30days#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Recent Visits (30 Days)</a>
                        </div>
                    </div>
                    
                    <!-- ORDER BY & LIMIT -->
                    <div class="card" style="background: linear-gradient(135deg, #34495e, #2c3e50);">
                        <div class="card-header">
                            <h3 style="color: white; font-size: 1.1rem;">🔢 ORDER BY & LIMIT</h3>
                        </div>
                        <div class="card-body">
                            <a href="?query=top_10_longest_serving#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Top 10 Longest</a>
                            <a href="?query=most_recent_admissions#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Recent Admissions</a>
                            <a href="?query=prisoners_by_release_date#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">By Release Date</a>
                        </div>
                    </div>
                    
                    <!-- Pattern Matching -->
                    <div class="card" style="background: linear-gradient(135deg, #e67e22, #d35400);">
                        <div class="card-header">
                            <h3 style="color: white; font-size: 1.1rem;">🔎 Pattern Matching</h3>
                        </div>
                        <div class="card-body">
                            <a href="?query=search_prisoner_name#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">LIKE - Name Search</a>
                            <a href="?query=cases_from_court#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">LIKE - Court Pattern</a>
                        </div>
                    </div>
                    
                    <!-- Views -->
                    <div class="card" style="background: linear-gradient(135deg, #16a085, #1abc9c);">
                        <div class="card-header">
                            <h3 style="color: white; font-size: 1.1rem;">👁️ Views Queries</h3>
                        </div>
                        <div class="card-body">
                            <a href="?query=view_prisoner_summary" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Prisoner Summary View</a>
                            <a href="?query=view_active_parole" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Active Parole View</a>
                            <a href="?query=view_block_occupancy" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Block Occupancy View</a>
                            <a href="?query=view_staff_assignment" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Staff Assignment View</a>
                        </div>
                    </div>
                    
                    <!-- Complex Queries -->
                    <div class="card" style="background: linear-gradient(135deg, #c0392b, #e74c3c);">
                        <div class="card-header">
                            <h3 style="color: white; font-size: 1.1rem;">⚡ Complex Queries</h3>
                        </div>
                        <div class="card-body">
                            <a href="?query=complex_analytics#results" class="btn btn-sm btn-secondary" style="display: block; margin: 0.5rem 0;">Complex Analytics</a>
                        </div>
                    </div>
                    
                </div>
            </div>
        </div>
        
        <!-- Query Results -->
        <?php if($queryResults !== null): ?>
            <div id="results" class="card" style="margin-top: 2rem;">
                <div class="card-header">
                    <h2 class="card-title"><?php echo htmlspecialchars($queryTitle); ?></h2>
                    <div>
                        <span class="badge badge-info">Results: <?php echo count($queryResults); ?></span>
                        <span class="badge badge-success">Execution Time: <?php echo $executionTime; ?> ms</span>
                    </div>
                </div>
                <div class="card-body">
                    <!-- SQL Query Display -->
                    <div class="query-display">
                        <div class="query-header">
                            <span class="query-title">SQL Query:</span>
                            <button class="copy-btn" onclick="copyQuery(this)">📋 Copy Query</button>
                        </div>
                        <pre><?php echo htmlspecialchars($querySQL); ?></pre>
                    </div>
                    
                    <!-- Results Table -->
                    <?php if(empty($queryResults)): ?>
                        <div class="alert alert-info">No results found for this query.</div>
                    <?php else: ?>
                        <div class="table-container" style="margin-top: 1.5rem;">
                            <table id="results-table">
                                <thead>
                                    <tr>
                                        <?php foreach(array_keys($queryResults[0]) as $column): ?>
                                            <th><?php echo htmlspecialchars(str_replace('_', ' ', $column)); ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($queryResults as $row): ?>
                                        <tr>
                                            <?php foreach($row as $value): ?>
                                                <td><?php echo htmlspecialchars($value ?? 'NULL'); ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div style="margin-top: 1rem; text-align: center;">
                            <button onclick="exportTableToCSV('results-table', '<?php echo $selectedQuery; ?>.csv')" class="btn btn-success">
                                📥 Export to CSV
                            </button>
                            <button onclick="window.print()" class="btn btn-secondary">
                                🖨️ Print Results
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Auto-scroll to results when a query is selected
document.addEventListener('DOMContentLoaded', function() {
    var results = document.getElementById('results');
    if (results) {
        // If hash is provided, default browser will jump; ensure smooth scroll when not
        if (location.hash !== '#results') {
            results.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>
