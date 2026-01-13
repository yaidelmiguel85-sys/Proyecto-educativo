<?php
// ============================================
// classes.php - SISTEMA CORREGIDO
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

// Crear tabla classes si no existe
$db->exec("CREATE TABLE IF NOT EXISTS classes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    instructor_id INTEGER,
    schedule TEXT,
    max_students INTEGER DEFAULT 20,
    current_students INTEGER DEFAULT 0,
    status TEXT DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// Insertar datos de ejemplo si la tabla está vacía
$check = $db->query("SELECT COUNT(*) as count FROM classes")->fetch();
if ($check['count'] == 0) {
    $sampleData = [
        ['SAT Preparation Group A', 2, 'Lunes y Miércoles 4-6pm', 20, 15, 'active'],
        ['ACT Advanced Group', 3, 'Martes y Jueves 5-7pm', 15, 12, 'active'],
        ['PSAT Preparation', 4, 'Sábados 9-12am', 25, 18, 'active'],
        ['SHSAT Intensive', 2, 'Lunes a Viernes 3-5pm', 10, 8, 'active'],
        ['Math Fundamentals', 3, 'Viernes 4-6pm', 30, 22, 'active']
    ];
    
    $stmt = $db->prepare("INSERT INTO classes (name, instructor_id, schedule, max_students, current_students, status) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($sampleData as $data) {
        $stmt->execute($data);
    }
}

// Obtener clases con información de instructor
$classes = $db->query("
    SELECT c.*, u.first_name as instructor_first, u.last_name as instructor_last 
    FROM classes c
    LEFT JOIN users u ON c.instructor_id = u.id
    ORDER BY c.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clases - TutorMaster Pro</title>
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
        
        .class-card {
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
        
        .status-active { background: #d4edda; color: #155724; }
        .status-inactive { background: #f8d7da; color: #721c24; }
        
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
            <a href="assignments.php"><i class="fas fa-tasks"></i> Asignaciones</a>
            <a href="latest_scores.php"><i class="fas fa-chart-line"></i> Puntuaciones</a>
            <a href="instructors.php"><i class="fas fa-chalkboard-teacher"></i> Instructores</a>
            <a href="classes.php" class="active"><i class="fas fa-chalkboard"></i> Clases</a>
            <a href="credits.php"><i class="fas fa-coins"></i> Créditos</a>
            <a href="logout.php" style="color: #dc3545;"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="top-bar d-flex justify-content-between align-items-center">
            <h1 class="mb-0"><i class="fas fa-chalkboard text-primary"></i> Gestión de Clases</h1>
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-success" onclick="newClass()">
                    <i class="fas fa-plus-circle"></i> Nueva Clase
                </button>
                <div class="user-info text-end">
                    <div class="fw-bold"><?php echo htmlspecialchars($user_name); ?></div>
                    <div class="text-muted"><?php echo ucfirst($user_role); ?></div>
                </div>
            </div>
        </div>

        <!-- Stats -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="class-card text-center">
                    <h3><?php echo count($classes); ?></h3>
                    <p class="text-muted">Total Clases</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="class-card text-center">
                    <h3><?php echo array_sum(array_column($classes, 'current_students')); ?></h3>
                    <p class="text-muted">Total Estudiantes</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="class-card text-center">
                    <h3><?php echo count(array_filter($classes, fn($c) => $c['status'] === 'active')); ?></h3>
                    <p class="text-muted">Clases Activas</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="class-card text-center">
                    <h3><?php echo count(array_unique(array_column($classes, 'instructor_id'))); ?></h3>
                    <p class="text-muted">Instructores Activos</p>
                </div>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="fas fa-search"></i></span>
                    <input type="text" class="form-control" placeholder="Buscar clases..." id="searchInput">
                    <button class="btn btn-primary" onclick="searchClasses()">Buscar</button>
                </div>
            </div>
        </div>

        <!-- Classes Grid -->
        <div class="row">
            <?php foreach ($classes as $class): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="class-card">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="mb-1"><?php echo htmlspecialchars($class['name']); ?></h5>
                            <p class="text-muted mb-0">
                                <i class="fas fa-chalkboard-teacher"></i> 
                                <?php echo $class['instructor_first'] ? $class['instructor_first'] . ' ' . $class['instructor_last'] : 'Sin asignar'; ?>
                            </p>
                        </div>
                        <span class="status-badge status-<?php echo $class['status']; ?>">
                            <?php echo $class['status'] === 'active' ? 'Activa' : 'Inactiva'; ?>
                        </span>
                    </div>
                    
                    <div class="mb-3">
                        <p><i class="fas fa-clock"></i> <?php echo $class['schedule'] ?? 'Horario no definido'; ?></p>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <small>Ocupación</small>
                            <small><?php echo $class['current_students']; ?>/<?php echo $class['max_students']; ?></small>
                        </div>
                        <div class="progress">
                            <?php $percentage = ($class['current_students'] / $class['max_students']) * 100; ?>
                            <div class="progress-bar" role="progressbar" 
                                 style="width: <?php echo $percentage; ?>%"
                                 aria-valuenow="<?php echo $percentage; ?>" 
                                 aria-valuemin="0" 
                                 aria-valuemax="100">
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <button class="btn btn-sm btn-outline-primary" onclick="viewClass(<?php echo $class['id']; ?>)">
                            <i class="fas fa-eye"></i> Ver
                        </button>
                        <button class="btn btn-sm btn-outline-warning" onclick="editClass(<?php echo $class['id']; ?>)">
                            <i class="fas fa-edit"></i> Editar
                        </button>
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteClass(<?php echo $class['id']; ?>)">
                            <i class="fas fa-trash"></i> Eliminar
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($classes)): ?>
            <div class="col-12">
                <div class="class-card text-center py-5">
                    <i class="fas fa-chalkboard fa-3x text-muted mb-3"></i>
                    <h4 class="text-muted">No hay clases</h4>
                    <p class="text-muted mb-4">Comienza creando tu primera clase</p>
                    <button class="btn btn-success btn-lg" onclick="newClass()">
                        <i class="fas fa-plus-circle me-2"></i> Crear Primera Clase
                    </button>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Table View -->
        <div class="class-card mt-4">
            <h5 class="mb-3"><i class="fas fa-table"></i> Lista Completa de Clases</h5>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Instructor</th>
                            <th>Horario</th>
                            <th>Estudiantes</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($classes as $class): ?>
                        <tr>
                            <td><?php echo $class['id']; ?></td>
                            <td><?php echo htmlspecialchars($class['name']); ?></td>
                            <td>
                                <?php echo $class['instructor_first'] ? $class['instructor_first'] . ' ' . $class['instructor_last'] : 'Sin asignar'; ?>
                            </td>
                            <td><?php echo $class['schedule'] ?? 'N/A'; ?></td>
                            <td>
                                <div class="progress" style="height: 6px; width: 100px;">
                                    <?php $percentage = ($class['current_students'] / $class['max_students']) * 100; ?>
                                    <div class="progress-bar" style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                                <small><?php echo $class['current_students']; ?>/<?php echo $class['max_students']; ?></small>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $class['status']; ?>">
                                    <?php echo $class['status'] === 'active' ? 'Activa' : 'Inactiva'; ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-info" onclick="viewClass(<?php echo $class['id']; ?>)">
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
        function searchClasses() {
            const searchText = document.getElementById('searchInput').value.toLowerCase();
            const cards = document.querySelectorAll('.class-card');
            
            cards.forEach(card => {
                const text = card.textContent.toLowerCase();
                if (text.includes(searchText)) {
                    card.parentElement.style.display = 'block';
                } else {
                    card.parentElement.style.display = 'none';
                }
            });
        }
        
        function newClass() {
            alert('Funcionalidad de nueva clase - En desarrollo');
        }
        
        function viewClass(id) {
            alert('Viendo clase ID: ' + id + ' - En desarrollo');
        }
        
        function editClass(id) {
            alert('Editando clase ID: ' + id + ' - En desarrollo');
        }
        
        function deleteClass(id) {
            if (confirm('¿Estás seguro de eliminar esta clase?')) {
                alert('Eliminando clase ID: ' + id + ' - En desarrollo');
            }
        }
    </script>
</body>
</html>
