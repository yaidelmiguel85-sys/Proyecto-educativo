<?php
session_start();
require_once "config.php";
require_once "lib/Database.php";
require_once "lib/Auth.php";

if (!Auth::isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$db = Database::getInstance();
$currentUser = Auth::getCurrentUser();

// Procesar acciones
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? 0;

// Obtener instructores
$search = $_GET['search'] ?? '';
$where = "WHERE role = 'instructor'";
$params = [];

if ($search) {
    $where .= " AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

$instructors = $db->query("SELECT * FROM users $where ORDER BY created_at DESC", $params);

// Obtener estadísticas de instructores
$instructorStats = [];
foreach ($instructors as $instructor) {
    $stats = $db->query("
        SELECT 
            COUNT(DISTINCT ce.class_id) as total_classes,
            COUNT(DISTINCT er.student_id) as total_students,
            AVG(er.percentage) as avg_score
        FROM class_enrollments ce
        LEFT JOIN classes c ON ce.class_id = c.id
        LEFT JOIN exam_results er ON er.student_id = ce.student_id
        WHERE c.instructor_id = ?
    ", [$instructor['id']])[0] ?? [];
    
    $instructorStats[$instructor['id']] = $stats;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instructores - TutorMaster Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3a0ca3;
            --sidebar-width: 260px;
        }
        
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: #f5f7fb;
        }
        
        .sidebar {
            width: var(--sidebar-width);
            background: white;
            position: fixed;
            height: 100vh;
            box-shadow: 3px 0 20px rgba(0,0,0,0.08);
            z-index: 1000;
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
            padding: 14px 25px;
            color: #495057;
            text-decoration: none;
            border-left: 4px solid transparent;
            transition: all 0.3s;
        }
        
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: rgba(67, 97, 238, 0.05);
            color: var(--primary);
            border-left-color: var(--primary);
            padding-left: 30px;
        }
        
        .sidebar-menu i {
            width: 24px;
            text-align: center;
            margin-right: 12px;
        }
        
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 25px;
            min-height: 100vh;
        }
        
        .top-bar {
            background: white;
            padding: 20px 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .instructor-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            border: 1px solid rgba(0,0,0,0.03);
            transition: all 0.3s;
        }
        
        .instructor-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        
        .instructor-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .instructor-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: bold;
        }
        
        .instructor-info h4 {
            margin: 0;
            font-weight: 700;
        }
        
        .instructor-info p {
            margin: 5px 0 0;
            color: #6c757d;
        }
        
        .instructor-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-item {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .stat-number {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 0.85rem;
            color: #6c757d;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        
        .btn-action {
            flex: 1;
            padding: 10px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--secondary); }
        
        .btn-outline { background: transparent; border: 2px solid var(--primary); color: var(--primary); }
        .btn-outline:hover { background: var(--primary); color: white; }
        
        .table-container {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 18px 20px;
            text-align: left;
            font-weight: 700;
            color: #495057;
            border-bottom: 2px solid #e9ecef;
        }
        
        .data-table td {
            padding: 18px 20px;
            border-bottom: 1px solid #f8f9fa;
        }
        
        .role-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        
        .badge-admin { background: rgba(247, 37, 133, 0.1); color: #f72585; }
        .badge-instructor { background: rgba(67, 97, 238, 0.1); color: #4361ee; }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .instructor-stats {
                grid-template-columns: 1fr;
            }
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
            <a href="latest_scores.php"><i class="fas fa-chart-line"></i> Últimas Puntuaciones</a>
            <a href="instructors.php" class="active"><i class="fas fa-chalkboard-teacher"></i> Instructores</a>
            <a href="classes.php"><i class="fas fa-chalkboard"></i> Clases</a>
            <a href="credits.php"><i class="fas fa-coins"></i> Créditos</a>
            <a href="logout.php" class="mt-5" style="color: #f72585;">
                <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="top-bar">
            <h1 class="mb-0">
                <i class="fas fa-chalkboard-teacher text-primary me-2"></i>
                Gestión de Instructores
            </h1>
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-success btn-lg" data-bs-toggle="modal" data-bs-target="#newInstructorModal">
                    <i class="fas fa-user-plus me-2"></i> Nuevo Instructor
                </button>
                <div class="user-avatar">
                    <?php echo strtoupper(substr($currentUser['name'], 0, 1)); ?>
                </div>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="row mb-4">
            <div class="col-md-8">
                <form method="GET" class="d-flex">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="fas fa-search text-muted"></i>
                        </span>
                        <input type="text" class="form-control border-start-0" name="search" 
                               placeholder="Buscar instructor por nombre o email..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-search me-1"></i> Buscar
                        </button>
                        <?php if ($search): ?>
                        <a href="instructors.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            <div class="col-md-4 text-end">
                <div class="text-muted">
                    Total: <?php echo count($instructors); ?> instructor(es)
                </div>
            </div>
        </div>

        <!-- Instructor Cards -->
        <div class="row">
            <?php foreach ($instructors as $instructor): ?>
            <?php 
            $stats = $instructorStats[$instructor['id']] ?? [];
            $fullName = $instructor['first_name'] . ' ' . $instructor['last_name'];
            $initial = strtoupper(substr($instructor['first_name'], 0, 1));
            ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="instructor-card">
                    <div class="instructor-header">
                        <div class="instructor-avatar">
                            <?php echo $initial; ?>
                        </div>
                        <div class="instructor-info">
                            <h4><?php echo htmlspecialchars($fullName); ?></h4>
                            <p>
                                <i class="fas fa-envelope me-1"></i> <?php echo $instructor['email']; ?><br>
                                <span class="role-badge <?php echo $instructor['role'] === 'admin' ? 'badge-admin' : 'badge-instructor'; ?>">
                                    <?php echo ucfirst($instructor['role']); ?>
                                </span>
                            </p>
                        </div>
                    </div>
                    
                    <div class="instructor-stats">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $stats['total_classes'] ?? 0; ?></div>
                            <div class="stat-label">Clases</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $stats['total_students'] ?? 0; ?></div>
                            <div class="stat-label">Estudiantes</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo round($stats['avg_score'] ?? 0, 1); ?>%</div>
                            <div class="stat-label">Promedio</div>
                        </div>
                    </div>
                    
                    <div class="action-buttons">
                        <button class="btn-action btn-primary" onclick="viewInstructor(<?php echo $instructor['id']; ?>)">
                            <i class="fas fa-eye me-1"></i> Ver Perfil
                        </button>
                        <button class="btn-action btn-outline" onclick="editInstructor(<?php echo $instructor['id']; ?>)">
                            <i class="fas fa-edit me-1"></i> Editar
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($instructors)): ?>
            <div class="col-12">
                <div class="card text-center py-5">
                    <i class="fas fa-chalkboard-teacher fa-4x text-muted mb-3"></i>
                    <h4 class="text-muted">No hay instructores registrados</h4>
                    <p class="text-muted mb-4">Comienza agregando un nuevo instructor</p>
                    <button class="btn btn-success btn-lg" data-bs-toggle="modal" data-bs-target="#newInstructorModal">
                        <i class="fas fa-user-plus me-2"></i> Agregar Primer Instructor
                    </button>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Table View (Optional) -->
        <?php if (!empty($instructors)): ?>
        <div class="table-container mt-4">
            <div class="p-3 border-bottom">
                <h5 class="mb-0">Lista Completa de Instructores</h5>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Teléfono</th>
                            <th>Organización</th>
                            <th>Fecha Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($instructors as $instructor): ?>
                        <tr>
                            <td><?php echo $instructor['id']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($instructor['first_name'] . ' ' . $instructor['last_name']); ?></strong>
                            </td>
                            <td><?php echo $instructor['email']; ?></td>
                            <td><?php echo $instructor['phone'] ?? 'N/A'; ?></td>
                            <td><?php echo $instructor['organization'] ?? 'TutorMaster Pro'; ?></td>
                            <td><?php echo date('d/m/Y', strtotime($instructor['created_at'])); ?></td>
                            <td>
                                <button class="btn btn-sm btn-info" onclick="viewInstructor(<?php echo $instructor['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-warning" onclick="editInstructor(<?php echo $instructor['id']; ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="deleteInstructor(<?php echo $instructor['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Modal: Nuevo Instructor -->
    <div class="modal fade" id="newInstructorModal" tabindex="-1" aria-labelledby="newInstructorModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="newInstructorModalLabel">
                        <i class="fas fa-user-plus me-2"></i> Nuevo Instructor
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="instructorForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nombre *</label>
                                <input type="text" class="form-control" name="first_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Apellido *</label>
                                <input type="text" class="form-control" name="last_name" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email *</label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Teléfono</label>
                                <input type="tel" class="form-control" name="phone">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Contraseña *</label>
                                <input type="password" class="form-control" name="password" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Confirmar Contraseña *</label>
                                <input type="password" class="form-control" name="confirm_password" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Rol *</label>
                                <select class="form-select" name="role" required>
                                    <option value="instructor">Instructor</option>
                                    <option value="admin">Administrador</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Organización</label>
                                <input type="text" class="form-control" name="organization" value="TutorMaster Pro">
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            El instructor recibirá un email con sus credenciales de acceso.
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success" onclick="createInstructor()">Crear Instructor</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewInstructor(id) {
            alert('Viendo instructor ID: ' + id + ' - Funcionalidad en desarrollo');
            // window.location.href = 'instructor_profile.php?id=' + id;
        }
        
        function editInstructor(id) {
            alert('Editando instructor ID: ' + id + ' - Funcionalidad en desarrollo');
        }
        
        function deleteInstructor(id) {
            if (confirm('¿Estás seguro de eliminar este instructor?')) {
                alert('Eliminando instructor ID: ' + id + ' - Funcionalidad en desarrollo');
            }
        }
        
        function createInstructor() {
            const form = document.getElementById('instructorForm');
            const password = form.querySelector('[name="password"]').value;
            const confirmPassword = form.querySelector('[name="confirm_password"]').value;
            
            if (password !== confirmPassword) {
                alert('Las contraseñas no coinciden');
                return;
            }
            
            alert('Instructor creado exitosamente - Funcionalidad en desarrollo');
            $('#newInstructorModal').modal('hide');
            form.reset();
            setTimeout(() => location.reload(), 1000);
        }
    </script>
</body>
</html>
