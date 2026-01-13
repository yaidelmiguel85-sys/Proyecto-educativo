<?php
// ============================================
// assignments.php - SISTEMA CORREGIDO
// ============================================

session_start();

// Incluir configuración
require_once "config.php";

// Verificar autenticación
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Conexión a base de datos
try {
    $db = new PDO('sqlite:' . DB_PATH);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Datos del usuario
$user_id = $_SESSION['user_id'] ?? 0;
$user_name = $_SESSION['user_name'] ?? 'Usuario';
$user_role = $_SESSION['user_role'] ?? 'guest';

// Crear tabla assignments si no existe
$db->exec("CREATE TABLE IF NOT EXISTS assignments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    test_name TEXT NOT NULL,
    assigned_to TEXT NOT NULL,
    assigned_date DATE,
    due_date DATE,
    status TEXT DEFAULT 'pending',
    progress INTEGER DEFAULT 0
)");

// Insertar datos de ejemplo si la tabla está vacía
$check = $db->query("SELECT COUNT(*) as count FROM assignments")->fetch();
if ($check['count'] == 0) {
    $sampleData = [
        ['Digital SAT Practice Test 1', 'Marcelo Gomez', '2024-01-10', '2024-01-20', 'completed', 100],
        ['ACT Practice Test', 'Gabriella Millan', '2024-01-09', '2024-01-19', 'in-progress', 65],
        ['PSAT Test', 'David Bravo', '2024-01-08', '2024-01-18', 'pending', 0],
        ['SAT Practice Test 2', 'Clase: SAT Group A', '2024-01-10', '2024-01-25', 'assigned', 30],
        ['ACT Practice Test 2', 'Alejandra Perez', '2024-01-07', '2024-01-17', 'completed', 100]
    ];
    
    $stmt = $db->prepare("INSERT INTO assignments (test_name, assigned_to, assigned_date, due_date, status, progress) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($sampleData as $data) {
        $stmt->execute($data);
    }
}

// Obtener asignaciones
$assignments = $db->query("SELECT * FROM assignments ORDER BY assigned_date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asignaciones - TutorMaster Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3a0ca3;
        }
        
        body {
            background: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .sidebar {
            width: 260px;
            background: white;
            position: fixed;
            height: 100vh;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar-header {
            padding: 25px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 25px;
            color: #555;
            text-decoration: none;
            border-left: 4px solid transparent;
        }
        
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: #f8f9fa;
            color: var(--primary);
            border-left-color: var(--primary);
        }
        
        .sidebar-menu i {
            width: 24px;
            margin-right: 10px;
            text-align: center;
        }
        
        .main-content {
            margin-left: 260px;
            padding: 25px;
            min-height: 100vh;
        }
        
        .top-bar {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .assignment-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid #eee;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-in-progress { background: #d1ecf1; color: #0c5460; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-assigned { background: #cce5ff; color: #004085; }
        
        .progress {
            height: 8px;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h5><i class="fas fa-graduation-cap"></i> TutorMaster Pro</h5>
            <small>Panel de Control</small>
        </div>
        <div class="sidebar-menu">
            <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="students.php"><i class="fas fa-users"></i> Estudiantes</a>
            <a href="tests.php"><i class="fas fa-file-alt"></i> Tests</a>
            <a href="assignments.php" class="active"><i class="fas fa-tasks"></i> Asignaciones</a>
            <a href="latest_scores.php"><i class="fas fa-chart-line"></i> Puntuaciones</a>
            <a href="instructors.php"><i class="fas fa-chalkboard-teacher"></i> Instructores</a>
            <a href="classes.php"><i class="fas fa-chalkboard"></i> Clases</a>
            <a href="credits.php"><i class="fas fa-coins"></i> Créditos</a>
            <a href="logout.php" style="color: #dc3545;"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="top-bar d-flex justify-content-between align-items-center">
            <h1 class="mb-0"><i class="fas fa-tasks text-primary"></i> Sistema de Asignaciones</h1>
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-success" onclick="newAssignment()">
                    <i class="fas fa-plus-circle"></i> Nueva Asignación
                </button>
                <div class="user-info text-end">
                    <div class="fw-bold"><?php echo htmlspecialchars($user_name); ?></div>
                    <div class="text-muted"><?php echo ucfirst($user_role); ?></div>
                </div>
            </div>
        </div>

        <!-- Information Card -->
        <div class="assignment-card mb-4">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h5><i class="fas fa-info-circle text-primary"></i> Información</h5>
                    <p class="text-muted mb-0">Selecciona una asignación y asigna estudiantes. Puedes asignar tests a estudiantes individuales o a clases completas.</p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="text-muted">Total: <?php echo count($assignments); ?> asignaciones</div>
                </div>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="fas fa-search"></i></span>
                    <input type="text" class="form-control" placeholder="Buscar asignaciones..." id="searchInput">
                    <button class="btn btn-primary" onclick="searchAssignments()">Buscar</button>
                </div>
            </div>
        </div>

        <!-- Assignments Grid -->
        <div class="row">
            <?php foreach ($assignments as $assignment): ?>
            <div class="col-md-6 mb-4">
                <div class="assignment-card">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="mb-1"><?php echo htmlspecialchars($assignment['test_name']); ?></h5>
                            <p class="text-muted mb-0">
                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($assignment['assigned_to']); ?>
                            </p>
                        </div>
                        <span class="status-badge status-<?php echo $assignment['status']; ?>">
                            <?php 
                            $statusText = [
                                'pending' => 'Pendiente',
                                'in-progress' => 'En Progreso',
                                'completed' => 'Completada',
                                'assigned' => 'Asignada'
                            ];
                            echo $statusText[$assignment['status']] ?? $assignment['status'];
                            ?>
                        </span>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-6">
                            <small class="text-muted">Asignada:</small>
                            <div><?php echo date('d/m/Y', strtotime($assignment['assigned_date'])); ?></div>
                        </div>
                        <div class="col-6">
                            <small class="text-muted">Vence:</small>
                            <div><?php echo date('d/m/Y', strtotime($assignment['due_date'])); ?></div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <small>Progreso</small>
                            <small><?php echo $assignment['progress']; ?>%</small>
                        </div>
                        <div class="progress">
                            <div class="progress-bar" role="progressbar" 
                                 style="width: <?php echo $assignment['progress']; ?>%"
                                 aria-valuenow="<?php echo $assignment['progress']; ?>" 
                                 aria-valuemin="0" 
                                 aria-valuemax="100">
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <button class="btn btn-sm btn-outline-primary" onclick="viewAssignment(<?php echo $assignment['id']; ?>)">
                            <i class="fas fa-eye"></i> Ver
                        </button>
                        <button class="btn btn-sm btn-outline-warning" onclick="editAssignment(<?php echo $assignment['id']; ?>)">
                            <i class="fas fa-edit"></i> Editar
                        </button>
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteAssignment(<?php echo $assignment['id']; ?>)">
                            <i class="fas fa-trash"></i> Eliminar
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($assignments)): ?>
            <div class="col-12">
                <div class="assignment-card text-center py-5">
                    <i class="fas fa-tasks fa-3x text-muted mb-3"></i>
                    <h4 class="text-muted">No hay asignaciones</h4>
                    <p class="text-muted mb-4">Comienza creando tu primera asignación</p>
                    <button class="btn btn-success btn-lg" onclick="newAssignment()">
                        <i class="fas fa-plus-circle me-2"></i> Crear Primera Asignación
                    </button>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Table View -->
        <div class="assignment-card mt-4">
            <h5 class="mb-3"><i class="fas fa-table"></i> Vista de Tabla</h5>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Test</th>
                            <th>Asignado a</th>
                            <th>Fecha</th>
                            <th>Vence</th>
                            <th>Estado</th>
                            <th>Progreso</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($assignments as $assignment): ?>
                        <tr>
                            <td><?php echo $assignment['id']; ?></td>
                            <td><?php echo htmlspecialchars($assignment['test_name']); ?></td>
                            <td><?php echo htmlspecialchars($assignment['assigned_to']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($assignment['assigned_date'])); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($assignment['due_date'])); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $assignment['status']; ?>">
                                    <?php echo $assignment['status']; ?>
                                </span>
                            </td>
                            <td>
                                <div class="progress" style="height: 6px; width: 100px;">
                                    <div class="progress-bar" style="width: <?php echo $assignment['progress']; ?>%"></div>
                                </div>
                                <small><?php echo $assignment['progress']; ?>%</small>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-info" onclick="viewAssignment(<?php echo $assignment['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function searchAssignments() {
            const searchText = document.getElementById('searchInput').value.toLowerCase();
            const cards = document.querySelectorAll('.assignment-card');
            
            cards.forEach(card => {
                const text = card.textContent.toLowerCase();
                if (text.includes(searchText)) {
                    card.parentElement.style.display = 'block';
                } else {
                    card.parentElement.style.display = 'none';
                }
            });
        }
        
        function newAssignment() {
            alert('Funcionalidad de nueva asignación - En desarrollo');
        }
        
        function viewAssignment(id) {
            alert('Viendo asignación ID: ' + id + ' - En desarrollo');
        }
        
        function editAssignment(id) {
            alert('Editando asignación ID: ' + id + ' - En desarrollo');
        }
        
        function deleteAssignment(id) {
            if (confirm('¿Estás seguro de eliminar esta asignación?')) {
                alert('Eliminando asignación ID: ' + id + ' - En desarrollo');
                // Aquí iría la llamada AJAX para eliminar
            }
        }
    </script>
</body>
</html>
