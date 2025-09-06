<?php
// Database Class - Superclass with CRUD operations
class Database
{
    private $host = "localhost";
    private $db_name = "itemNum4";
    private $username = "root";
    private $password = "";
    private $conn;

    public function __construct()
    {
        try {
            $this->conn = new PDO(
                "mysql:host={$this->host};dbname={$this->db_name};charset=utf8",
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Connection error: " . $e->getMessage());
        }
    }

    public function getConnection()
    {
        return $this->conn;
    }

    // Generic CRUD methods that child classes can inherit
    protected function create($table, $data)
    {
        try {
            $columns = implode(', ', array_keys($data));
            $placeholders = ':' . implode(', :', array_keys($data));
            
            $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
            $stmt = $this->conn->prepare($sql);
            
            return $stmt->execute($data);
        } catch (PDOException $e) {
            throw new Exception("Create operation failed: " . $e->getMessage());
        }
    }

    protected function read($table, $conditions = [], $orderBy = 'id ASC')
    {
        try {
            $sql = "SELECT * FROM {$table}";
            
            if (!empty($conditions)) {
                $whereClause = implode(' AND ', array_map(fn($key) => "{$key} = :{$key}", array_keys($conditions)));
                $sql .= " WHERE {$whereClause}";
            }
            
            $sql .= " ORDER BY {$orderBy}";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($conditions);
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Read operation failed: " . $e->getMessage());
        }
    }

    protected function update($table, $data, $conditions)
    {
        try {
            $setClause = implode(', ', array_map(fn($key) => "{$key} = :{$key}", array_keys($data)));
            $whereClause = implode(' AND ', array_map(fn($key) => "{$key} = :where_{$key}", array_keys($conditions)));
            
            $sql = "UPDATE {$table} SET {$setClause} WHERE {$whereClause}";
            $stmt = $this->conn->prepare($sql);
            
            // Prefix condition keys to avoid conflicts
            $prefixedConditions = [];
            foreach ($conditions as $key => $value) {
                $prefixedConditions["where_{$key}"] = $value;
            }
            
            return $stmt->execute(array_merge($data, $prefixedConditions));
        } catch (PDOException $e) {
            throw new Exception("Update operation failed: " . $e->getMessage());
        }
    }

    protected function delete($table, $conditions)
    {
        try {
            $whereClause = implode(' AND ', array_map(fn($key) => "{$key} = :{$key}", array_keys($conditions)));
            
            $sql = "DELETE FROM {$table} WHERE {$whereClause}";
            $stmt = $this->conn->prepare($sql);
            
            return $stmt->execute($conditions);
        } catch (PDOException $e) {
            throw new Exception("Delete operation failed: " . $e->getMessage());
        }
    }
}

// Student Class - Inherits from Database
class Student extends Database
{
    private $table = "students";

    public function addStudent($name, $email, $age = null, $course = null)
    {
        $data = ['name' => $name, 'email' => $email];
        if ($age) $data['age'] = $age;
        if ($course) $data['course'] = $course;
        
        return $this->create($this->table, $data);
    }

    public function getStudents($id = null)
    {
        $conditions = $id ? ['id' => $id] : [];
        return $this->read($this->table, $conditions, 'name ASC');
    }

    public function getStudent($id)
    {
        $students = $this->getStudents($id);
        return !empty($students) ? $students[0] : null;
    }

    public function updateStudent($id, $name, $email, $age = null, $course = null)
    {
        $data = ['name' => $name, 'email' => $email];
        if ($age) $data['age'] = $age;
        if ($course) $data['course'] = $course;
        
        return $this->update($this->table, $data, ['id' => $id]);
    }

    public function deleteStudent($id)
    {
        return $this->delete($this->table, ['id' => $id]);
    }

    public function searchStudents($searchTerm)
    {
        try {
            $sql = "SELECT * FROM {$this->table} 
                   WHERE name LIKE :search 
                   OR email LIKE :search 
                   OR course LIKE :search 
                   ORDER BY name ASC";
            
            $stmt = $this->getConnection()->prepare($sql);
            $searchTerm = "%{$searchTerm}%";
            $stmt->execute(['search' => $searchTerm]);
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Search operation failed: " . $e->getMessage());
        }
    }
}

// Attendance Class - Inherits from Database
class Attendance extends Database
{
    private $table = "attendance";

    public function addAttendance($studentId, $date, $status = 'Present', $notes = '')
    {
        $data = [
            'student_id' => $studentId,
            'date' => $date,
            'status' => $status,
            'notes' => $notes
        ];
        
        return $this->create($this->table, $data);
    }

    public function getAttendance($id = null)
    {
        $conditions = $id ? ['id' => $id] : [];
        return $this->read($this->table, $conditions, 'date DESC');
    }

    public function getAttendanceWithStudentNames()
    {
        try {
            $sql = "SELECT a.*, s.name as student_name, s.email as student_email 
                   FROM {$this->table} a 
                   LEFT JOIN students s ON a.student_id = s.id 
                   ORDER BY a.date DESC, s.name ASC";
            
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Failed to get attendance with student names: " . $e->getMessage());
        }
    }

    public function updateAttendance($id, $studentId, $date, $status = 'Present', $notes = '')
    {
        $data = [
            'student_id' => $studentId,
            'date' => $date,
            'status' => $status,
            'notes' => $notes
        ];
        
        return $this->update($this->table, $data, ['id' => $id]);
    }

    public function deleteAttendance($id)
    {
        return $this->delete($this->table, ['id' => $id]);
    }

    public function getStudentAttendance($studentId, $startDate = null, $endDate = null)
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE student_id = :student_id";
            $params = ['student_id' => $studentId];
            
            if ($startDate) {
                $sql .= " AND date >= :start_date";
                $params['start_date'] = $startDate;
            }
            
            if ($endDate) {
                $sql .= " AND date <= :end_date";
                $params['end_date'] = $endDate;
            }
            
            $sql .= " ORDER BY date DESC";
            
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Failed to get student attendance: " . $e->getMessage());
        }
    }
}

// Initialize classes
$student = new Student();
$attendance = new Attendance();

// Message handling
$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['add_student'])) {
            $student->addStudent(
                $_POST['name'],
                $_POST['email'],
                $_POST['age'] ?? null,
                $_POST['course'] ?? null
            );
            $message = "Student added successfully!";
            $messageType = "success";
        }

        if (isset($_POST['update_student'])) {
            $student->updateStudent(
                $_POST['id'],
                $_POST['name'],
                $_POST['email'],
                $_POST['age'] ?? null,
                $_POST['course'] ?? null
            );
            $message = "Student updated successfully!";
            $messageType = "success";
        }

        if (isset($_POST['delete_student'])) {
            $student->deleteStudent($_POST['id']);
            $message = "Student deleted successfully!";
            $messageType = "success";
        }

        if (isset($_POST['add_attendance'])) {
            $attendance->addAttendance(
                $_POST['student_id'],
                $_POST['date'],
                $_POST['status'] ?? 'Present',
                $_POST['notes'] ?? ''
            );
            $message = "Attendance recorded successfully!";
            $messageType = "success";
        }

        if (isset($_POST['update_attendance'])) {
            $attendance->updateAttendance(
                $_POST['id'],
                $_POST['student_id'],
                $_POST['date'],
                $_POST['status'],
                $_POST['notes'] ?? ''
            );
            $message = "Attendance updated successfully!";
            $messageType = "success";
        }

        if (isset($_POST['delete_attendance'])) {
            $attendance->deleteAttendance($_POST['id']);
            $message = "Attendance record deleted successfully!";
            $messageType = "success";
        }

    } catch (Exception $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Get data for display
$students = $student->getStudents();
$attendances = $attendance->getAttendanceWithStudentNames();

// Handle search
$searchResults = null;
if (isset($_GET['search']) && !empty($_GET['search'])) {
    try {
        $searchResults = $student->searchStudents($_GET['search']);
    } catch (Exception $e) {
        $message = "Search error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Get student for editing
$editStudent = null;
if (isset($_GET['edit_student'])) {
    $editStudent = $student->getStudent($_GET['edit_student']);
}

$editAttendance = null;
if (isset($_GET['edit_attendance'])) {
    $editAttendanceRecords = $attendance->getAttendance($_GET['edit_attendance']);
    $editAttendance = !empty($editAttendanceRecords) ? $editAttendanceRecords[0] : null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enhanced Student & Attendance Management System</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f7fa;
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }

        h1 {
            color: #2c3e50;
            text-align: center;
            margin-bottom: 40px;
            font-size: 2.5em;
            border-bottom: 3px solid #3498db;
            padding-bottom: 10px;
        }

        h2 {
            color: #34495e;
            border-left: 4px solid #3498db;
            padding-left: 15px;
            margin-top: 40px;
        }

        .message {
            padding: 12px 20px;
            margin: 20px 0;
            border-radius: 5px;
            font-weight: bold;
        }

        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .form-group {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #e9ecef;
        }

        .form-group h3 {
            margin-top: 0;
            color: #495057;
        }

        form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        input, select, textarea {
            padding: 10px;
            border: 1px solid #ced4da;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 5px rgba(52, 152, 219, 0.3);
        }

        button {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        .btn-danger {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }

        .btn-warning {
            background: linear-gradient(135deg, #f39c12, #e67e22);
        }

        .btn-success {
            background: linear-gradient(135deg, #27ae60, #229954);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }

        th {
            background: linear-gradient(135deg, #34495e, #2c3e50);
            color: white;
            font-weight: bold;
        }

        tbody tr:hover {
            background-color: #f8f9fa;
        }

        tbody tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .action-buttons button {
            padding: 6px 12px;
            font-size: 12px;
            min-width: 60px;
        }

        .search-form {
            background: #e8f4fd;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }

        .search-form form {
            flex-direction: row;
            align-items: center;
            gap: 10px;
        }

        .search-form input {
            flex: 1;
        }

        .status-present { color: #27ae60; font-weight: bold; }
        .status-absent { color: #e74c3c; font-weight: bold; }
        .status-late { color: #f39c12; font-weight: bold; }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .search-form form {
                flex-direction: column;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            table {
                font-size: 12px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Enhanced Student & Attendance Management System</h1>

        <?php if ($message): ?>
            <div class="message <?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <!-- Search Form -->
        <div class="search-form">
            <h3>Search Students</h3>
            <form method="GET">
                <input type="text" name="search" placeholder="Search by name, email, or course..." 
                       value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                <button type="submit">Search</button>
                <?php if (isset($_GET['search'])): ?>
                    <a href="?"><button type="button" class="btn-warning">Clear Search</button></a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Forms Grid -->
        <div class="form-grid">
            <!-- Add/Edit Student Form -->
            <div class="form-group">
                <h3><?= $editStudent ? ' Edit Student' : ' Add New Student' ?></h3>
                <form method="POST">
                    <?php if ($editStudent): ?>
                        <input type="hidden" name="id" value="<?= $editStudent['id'] ?>">
                    <?php endif; ?>
                    
                    <input type="text" name="name" placeholder="Full Name" required 
                           value="<?= htmlspecialchars($editStudent['name'] ?? '') ?>">
                    <input type="email" name="email" placeholder="Email Address" required 
                           value="<?= htmlspecialchars($editStudent['email'] ?? '') ?>">
                    <input type="number" name="age" placeholder="Age" min="15" max="100" 
                           value="<?= htmlspecialchars($editStudent['age'] ?? '') ?>">
                    <input type="text" name="course" placeholder="Course/Program" 
                           value="<?= htmlspecialchars($editStudent['course'] ?? '') ?>">
                    
                    <button type="submit" name="<?= $editStudent ? 'update_student' : 'add_student' ?>" 
                            class="<?= $editStudent ? 'btn-warning' : 'btn-success' ?>">
                        <?= $editStudent ? 'Update Student' : 'Add Student' ?>
                    </button>
                    
                    <?php if ($editStudent): ?>
                        <a href="?"><button type="button" class="btn-danger">Cancel Edit</button></a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Add/Edit Attendance Form -->
            <div class="form-group">
                <h3><?= $editAttendance ? ' Edit Attendance' : ' Record Attendance' ?></h3>
                <form method="POST">
                    <?php if ($editAttendance): ?>
                        <input type="hidden" name="id" value="<?= $editAttendance['id'] ?>">
                    <?php endif; ?>
                    
                    <select name="student_id" required>
                        <option value="">-- Select Student --</option>
                        <?php foreach ($students as $s): ?>
                            <option value="<?= $s['id'] ?>" 
                                    <?= ($editAttendance && $editAttendance['student_id'] == $s['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s['name']) ?> (<?= htmlspecialchars($s['email']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <input type="date" name="date" required 
                           value="<?= $editAttendance['date'] ?? date('Y-m-d') ?>">
                    
                    <select name="status" required>
                        <option value="Present" <?= ($editAttendance && $editAttendance['status'] == 'Present') ? 'selected' : '' ?>>Present</option>
                        <option value="Absent" <?= ($editAttendance && $editAttendance['status'] == 'Absent') ? 'selected' : '' ?>>Absent</option>
                        <option value="Late" <?= ($editAttendance && $editAttendance['status'] == 'Late') ? 'selected' : '' ?>>Late</option>
                    </select>
                    
                    <textarea name="notes" placeholder="Additional notes (optional)" rows="3"><?= htmlspecialchars($editAttendance['notes'] ?? '') ?></textarea>
                    
                    <button type="submit" name="<?= $editAttendance ? 'update_attendance' : 'add_attendance' ?>"
                            class="<?= $editAttendance ? 'btn-warning' : 'btn-success' ?>">
                        <?= $editAttendance ? 'Update Attendance' : 'Record Attendance' ?>
                    </button>
                    
                    <?php if ($editAttendance): ?>
                        <a href="?"><button type="button" class="btn-danger">Cancel Edit</button></a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Students Table -->
        <h2> Students List</h2>
        <?php if ($searchResults !== null): ?>
            <p><strong>Search Results (<?= count($searchResults) ?> found):</strong></p>
            <?php $studentsToShow = $searchResults; ?>
        <?php else: ?>
            <p><strong>Total Students: <?= count($students) ?></strong></p>
            <?php $studentsToShow = $students; ?>
        <?php endif; ?>

        <?php if (!empty($studentsToShow)): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Age</th>
                        <th>Course</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($studentsToShow as $s): ?>
                        <tr>
                            <td><?= htmlspecialchars($s['id']) ?></td>
                            <td><?= htmlspecialchars($s['name']) ?></td>
                            <td><?= htmlspecialchars($s['email']) ?></td>
                            <td><?= htmlspecialchars($s['age'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($s['course'] ?? 'N/A') ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="?edit_student=<?= $s['id'] ?>">
                                        <button type="button" class="btn-warning">Edit</button>
                                    </a>
                                    <form method="POST" style="display: inline;" 
                                          onsubmit="return confirm('Are you sure you want to delete this student?')">
                                        <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                        <button type="submit" name="delete_student" class="btn-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p><em>No students found.</em></p>
        <?php endif; ?>

        <!-- Attendance Records Table -->
        <h2>Attendance Records</h2>
        <p><strong>Total Records: <?= count($attendances) ?></strong></p>
        
        <?php if (!empty($attendances)): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Student</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Notes</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attendances as $a): ?>
                        <tr>
                            <td><?= htmlspecialchars($a['id']) ?></td>
                            <td>
                                <strong><?= htmlspecialchars($a['student_name'] ?? 'Unknown Student') ?></strong><br>
                                <small><?= htmlspecialchars($a['student_email'] ?? '') ?></small>
                            </td>
                            <td><?= date('M j, Y', strtotime($a['date'])) ?></td>
                            <td>
                                <span class="status-<?= strtolower($a['status']) ?>">
                                    <?= htmlspecialchars($a['status']) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($a['notes'] ?: '-') ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="?edit_attendance=<?= $a['id'] ?>">
                                        <button type="button" class="btn-warning">Edit</button>
                                    </a>
                                    <form method="POST" style="display: inline;" 
                                          onsubmit="return confirm('Are you sure you want to delete this attendance record?')">
                                        <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                        <button type="submit" name="delete_attendance" class="btn-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p><em>No attendance records found.</em></p>
        <?php endif; ?>

        <div style="margin-top: 40px; text-align: center; color: #7f8c8d;">
        </div>
    </div>
</body>
</html>