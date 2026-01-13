<?php
// ============================================
// SISTEMA DE GESTIÓN DE ESTUDIANTES - VERSIÓN FUNCIONAL
// ============================================

// Iniciar sesión
session_start();

// Incluir archivos necesarios
require_once "config.php";

// Si no hay sesión, redirigir al login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Conexión a base de datos SQLite
try {
    $db = new PDO('sqlite:' . DB_PATH);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión a la base de datos: " . $e->getMessage());
}

// Datos del usuario actual
$user_id = $_SESSION['user_id'] ?? 0;
$user_name = $_SESSION['user_name'] ?? 'Usuario';
$user_role = $_SESSION['user_role'] ?? 'guest';

// Procesar búsqueda
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Obtener estudiantes de la base de datos
if ($search) {
    $stmt = $db->prepare("SELECT * FROM users WHERE role = 'student' AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ?) ORDER BY created_at DESC");
    $searchTerm = "%$search%";
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
} else {
    $stmt = $db->prepare("SELECT * FROM users WHERE role = 'student' ORDER BY created_at DESC");
    $stmt->execute();
}

$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Procesar formulario de nuevo estudiante
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_student') {
    // Datos del formulario
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $school = $_POST['school'] ?? '';
    $student_id = $_POST['student_id'] ?? '';
    $class_of = $_POST['class_of'] ?? '';
    $organization = $_POST['organization'] ?? 'TutorMaster Pro';
    $time_extension = $_POST['time_extension'] ?? 'None';
    
    // Validar campos requeridos
    if (!empty($first_name) && !empty($last_name) && !empty($email)) {
        // Insertar en la base de datos
        $stmt = $db->prepare("
            INSERT INTO users (
                uuid, email, password, first_name, last_name, role, 
                organization, phone, gender, school, student_id, class_of, time_extension
            ) VALUES (
                :uuid, :email, :password, :first_name, :last_name, :role,
                :organization, :phone, :gender, :school, :student_id, :class_of, :time_extension
            )
        ");
        
        $result = $stmt->execute([
            ':uuid' => 'stu_' . uniqid(),
            ':email' => $email,
            ':password' => password_hash('student123', PASSWORD_DEFAULT),
            ':first_name' => $first_name,
            ':last_name' => $last_name,
            ':role' => 'student',
            ':organization' => $organization,
            ':phone' => $phone,
            ':gender' => $gender,
            ':school' => $school,
            ':student_id' => $student_id,
            ':class_of' => $class_of,
            ':time_extension' => $time_extension
        ]);
        
        if ($result) {
            $success_message = "✅ Estudiante creado exitosamente. Contraseña temporal: student123";
            // Recargar la lista de estudiantes
            header("Location: students.php?success=1");
            exit();
        } else {
            $error_message = "❌ Error al crear el estudiante";
        }
    } else {
        $error_message = "❌ Por favor completa los campos requeridos (Nombre, Apellido, Email)";
    }
}

// Mensajes de éxito
if (isset($_GET['success'])) {
    $success_message = "✅ Estudiante creado exitosamente";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Estudiantes - TutorMaster Pro</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        /* Estilos personalizados */
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --sidebar-width: 260px;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
        }
        
        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: white;
            position: fixed;
            height: 100vh;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
            z-index: 100;
        }
        
        .sidebar-header {
            padding: 25px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }
        
        .sidebar-header h5 {
            margin: 0;
            font-weight: 600;
        }
        
        .sidebar-header small {
            opacity: 0.9;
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
            transition: all 0.3s;
        }
        
        .sidebar-menu a:hover {
            background-color: #f8f9fa;
            color: var(--primary-color);
            padding-left: 30px;
        }
        
        .sidebar-menu a.active {
            background-color: rgba(67, 97, 238, 0.1);
            color: var(--primary-color);
            border-left-color: var(--primary-color);
            font-weight: 500;
        }
        
        .sidebar-menu i {
            width: 24px;
            margin-right: 10px;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 0;
            min-height: 100vh;
        }
        
        /* Top Bar */
        .top-bar {
            background: white;
            padding: 20px 30px;
            border-bottom: 1px solid #eee;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .top-bar h1 {
            margin: 0;
            font-size: 1.8rem;
            font-weight: 600;
            color: #333;
        }
        
        .top-bar .btn-success {
            padding: 10px 25px;
            font-weight: 600;
        }
        
        /* Content Area */
        .content-area {
            padding: 30px;
        }
        
        /* Search Bar */
        .search-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        /* Students Table */
        .students-table-container {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
        }
        
        .table-header {
            padding: 20px;
            border-bottom: 2px solid #f8f9fa;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .table-header h5 {
            margin: 0;
            font-weight: 600;
        }
        
        .students-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .students-table thead {
            background-color: #f8f9fa;
        }
        
        .students-table th {
            padding: 15px 20px;
            text-align: left;
            font-weight: 600;
            color: #555;
            border-bottom: 2px solid #eee;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .students-table tbody tr {
            border-bottom: 1px solid #f8f9fa;
            transition: background-color 0.2s;
        }
        
        .students-table tbody tr:hover {
            background-color: #f8f9fa;
        }
        
        .students-table td {
            padding: 15px 20px;
            color: #555;
        }
        
        /* Badges */
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .status-active {
            background-color: rgba(40, 167, 69, 0.1);
            color: #28a745;
        }
        
        /* Action Buttons */
        .action-buttons .btn {
            padding: 5px 12px;
            font-size: 0.85rem;
            margin-right: 5px;
        }
        
        /* Modal */
        .modal-content {
            border-radius: 15px;
            border: none;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .modal-header {
            border-bottom: 2px solid #f8f9fa;
            padding: 25px 30px;
        }
        
        .modal-body {
            padding: 30px;
        }
        
        .modal-footer {
            border-top: 2px solid #f8f9fa;
            padding: 20px 30px;
        }
        
        /* Form Controls */
        .form-label {
            font-weight: 600;
            color: #555;
            margin-bottom: 8px;
        }
        
        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }
        
        /* Alert Messages */
        .alert-message {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .alert-success {
            background-color: rgba(40, 167, 69, 0.1);
            border: 2px solid rgba(40, 167, 69, 0.2);
            color: #28a745;
        }
        
        .alert-error {
            background-color: rgba(220, 53, 69, 0.1);
            border: 2px solid rgba(220, 53, 69, 0.2);
            color: #dc3545;
        }
        
        /* User Info */
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .mobile-menu-btn {
                display: block;
                position: fixed;
                top: 20px;
                left: 20px;
                z-index: 101;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h5><i class="fas fa-graduation-cap"></i> TutorMaster Pro</h5>
            <small>Plataforma de Tutoría</small>
        </div>
        
        <div class="sidebar-menu">
            <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="students.php" class="active"><i class="fas fa-users"></i> Estudiantes</a>
            <a href="tests.php"><i class="fas fa-file-alt"></i> Tests</a>
            <a href="assignments.php"><i class="fas fa-tasks"></i> Asignaciones</a>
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
            <h1><i class="fas fa-users text-primary me-2"></i> Gestión de Estudiantes</h1>
            
            <div class="user-info">
                <div class="text-end">
                    <div class="fw-bold"><?php echo htmlspecialchars($user_name); ?></div>
                    <div class="text-muted"><?php echo ucfirst($user_role); ?></div>
                </div>
                <div class="user-avatar">
                    <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                </div>
            </div>
        </div>

        <!-- Content Area -->
        <div class="content-area">
            <!-- Alert Messages -->
            <?php if (isset($success_message)): ?>
            <div class="alert-message alert-success">
                <i class="fas fa-check-circle me-2"></i> <?php echo $success_message; ?>
            </div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
            <div class="alert-message alert-error">
                <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error_message; ?>
            </div>
            <?php endif; ?>

            <!-- Search and Actions Bar -->
            <div class="search-container">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <form method="GET" class="d-flex">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0">
                                    <i class="fas fa-search text-muted"></i>
                                </span>
                                <input type="text" class="form-control border-start-0" name="search" 
                                       placeholder="Buscar estudiante por nombre, apellido o email..." 
                                       value="<?php echo htmlspecialchars($search); ?>">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search me-1"></i> Buscar
                                </button>
                                <?php if ($search): ?>
                                <a href="students.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                    <div class="col-md-4 text-end">
                        <button class="btn btn-success btn-lg" data-bs-toggle="modal" data-bs-target="#newStudentModal">
                            <i class="fas fa-user-plus me-2"></i> Nuevo Estudiante
                        </button>
                    </div>
                </div>
            </div>

            <!-- Students Table -->
            <div class="students-table-container">
                <div class="table-header">
                    <h5>Todos los Estudiantes</h5>
                    <div class="text-muted">
                        Total: <?php echo count($students); ?> estudiante(s)
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="students-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Email</th>
                                <th>Organización</th>
                                <th>Escuela</th>
                                <th>Fecha Registro</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($students) > 0): ?>
                                <?php foreach ($students as $student): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($student['id']); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($student['email']); ?></td>
                                    <td><?php echo htmlspecialchars($student['organization'] ?? 'TutorMaster Pro'); ?></td>
                                    <td><?php echo htmlspecialchars($student['school'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($student['created_at'])); ?></td>
                                    <td>
                                        <span class="status-badge status-active">
                                            <i class="fas fa-circle me-1" style="font-size: 0.7rem;"></i>
                                            Activo
                                        </span>
                                    </td>
                                    <td class="action-buttons">
                                        <a href="student_profile.php?id=<?php echo $student['id']; ?>" 
                                           class="btn btn-sm btn-info" title="Ver perfil">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <button class="btn btn-sm btn-warning" title="Editar" onclick="editStudent(<?php echo $student['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger" title="Eliminar" onclick="deleteStudent(<?php echo $student['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5">
                                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">No hay estudiantes registrados</h5>
                                        <p class="text-muted mb-4">Comienza agregando un nuevo estudiante</p>
                                        <button class="btn btn-success btn-lg" data-bs-toggle="modal" data-bs-target="#newStudentModal">
                                            <i class="fas fa-user-plus me-2"></i> Agregar Primer Estudiante
                                        </button>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if (count($students) > 0): ?>
                <div class="d-flex justify-content-between align-items-center p-3 border-top">
                    <div class="text-muted">
                        Mostrando <?php echo count($students); ?> estudiante(s)
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted">Filas por página:</span>
                        <select class="form-select form-select-sm w-auto">
                            <option>10</option>
                            <option selected>20</option>
                            <option>50</option>
                            <option>100</option>
                        </select>
                        <div class="text-muted ms-3">
                            1-<?php echo count($students); ?> de <?php echo count($students); ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal: Nuevo Estudiante -->
    <div class="modal fade" id="newStudentModal" tabindex="-1" aria-labelledby="newStudentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="newStudentModalLabel">
                        <i class="fas fa-user-plus me-2"></i> Nuevo Estudiante
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="save_student">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nombre *</label>
                                <input type="text" class="form-control" name="first_name" required 
                                       placeholder="Ingresa el nombre">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Apellido *</label>
                                <input type="text" class="form-control" name="last_name" required 
                                       placeholder="Ingresa el apellido">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email *</label>
                                <input type="email" class="form-control" name="email" required 
                                       placeholder="ejemplo@correo.com">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Teléfono</label>
                                <input type="tel" class="form-control" name="phone" 
                                       placeholder="(123) 456-7890">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Género</label>
                                <select class="form-select" name="gender">
                                    <option value="">Seleccionar</option>
                                    <option value="male">Masculino</option>
                                    <option value="female">Femenino</option>
                                    <option value="other">Otro</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Escuela</label>
                                <input type="text" class="form-control" name="school" 
                                       placeholder="Nombre de la escuela">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">ID Estudiante</label>
                                <input type="text" class="form-control" name="student_id" 
                                       placeholder="ID único del estudiante">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Clase de (Año)</label>
                                <select class="form-select" name="class_of">
                                    <option value="">Seleccionar año</option>
                                    <?php for ($i = date('Y'); $i <= date('Y') + 5; $i++): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Organización *</label>
                                <select class="form-select" name="organization" required>
                                    <option value="TutorMaster Pro">TutorMaster Pro</option>
                                    <option value="Gables Tutoring">Gables Tutoring</option>
                                    <option value="Other">Otra organización</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Extensión de Tiempo</label>
                                <select class="form-select" name="time_extension">
                                    <option value="None">Ninguna</option>
                                    <option value="Extra 25%">Extra 25%</option>
                                    <option value="Extra 50%">Extra 50%</option>
                                    <option value="Double">Doble tiempo</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Información:</strong> La contraseña por defecto será <strong>student123</strong>.
                            El estudiante podrá cambiarla después de iniciar sesión.
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save me-1"></i> Guardar Estudiante
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Funciones JavaScript
        function editStudent(id) {
            alert('Funcionalidad de edición en desarrollo para el estudiante ID: ' + id);
            // En una versión completa, esto abriría un modal de edición
        }
        
        function deleteStudent(id) {
            if (confirm('¿Estás seguro de que deseas eliminar este estudiante?\nEsta acción no se puede deshacer.')) {
                // En una versión completa, esto enviaría una solicitud para eliminar
                alert('Eliminando estudiante ID: ' + id + ' - Funcionalidad en desarrollo');
                // window.location.href = 'students.php?action=delete&id=' + id;
            }
        }
        
        // Auto-focus en el primer campo del modal
        document.addEventListener('DOMContentLoaded', function() {
            const newStudentModal = document.getElementById('newStudentModal');
            if (newStudentModal) {
                newStudentModal.addEventListener('shown.bs.modal', function () {
                    document.querySelector('#newStudentModal input[name="first_name"]').focus();
                });
            }
            
            // Mostrar mensajes de éxito/error
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('success')) {
                setTimeout(function() {
                    const alert = document.querySelector('.alert-success');
                    if (alert) {
                        alert.style.transition = 'opacity 0.5s';
                        alert.style.opacity = '0';
                        setTimeout(() => alert.remove(), 500);
                    }
                }, 5000);
            }
        });
        
        // Validación del formulario
        document.querySelector('form[method="POST"]')?.addEventListener('submit', function(e) {
            const email = this.querySelector('input[name="email"]').value;
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (!emailRegex.test(email)) {
                e.preventDefault();
                alert('Por favor ingresa un email válido');
                this.querySelector('input[name="email"]').focus();
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>
