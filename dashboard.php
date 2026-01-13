<?php
session_start();
require_once "config.php";
require_once "lib/Database.php";

// Redirigir a login si no hay sesión
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$userRole = $_SESSION["user_role"] ?? "guest";
$userName = $_SESSION["user_name"] ?? "Usuario";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TutorMaster Pro - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3a0ca3;
            --success: #4cc9f0;
            --danger: #f72585;
            --warning: #f8961e;
            --light: #f8f9fa;
            --sidebar-width: 250px;
        }
        body {
            font-family: "Segoe UI", system-ui, sans-serif;
            background: #f5f7fb;
            overflow-x: hidden;
        }
        .sidebar {
            width: var(--sidebar-width);
            background: white;
            position: fixed;
            height: 100vh;
            box-shadow: 3px 0 20px rgba(0,0,0,0.08);
            z-index: 1000;
            transition: all 0.3s;
        }
        .sidebar-header {
            padding: 25px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            position: relative;
            overflow: hidden;
        }
        .sidebar-header::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-9-21c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM60 91c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM35 41c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM12 60c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2z' fill='%23ffffff' fill-opacity='0.1' fill-rule='evenodd'/%3E%3C/svg%3E");
            opacity: 0.3;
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
            position: relative;
            overflow: hidden;
        }
        .sidebar-menu a::before {
            content: "";
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 0;
            background: linear-gradient(90deg, rgba(67, 97, 238, 0.1), transparent);
            transition: width 0.3s;
        }
        .sidebar-menu a:hover::before {
            width: 100%;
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
            font-size: 1.1rem;
        }
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 25px;
            min-height: 100vh;
            transition: all 0.3s;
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
            animation: slideDown 0.5s ease;
        }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2rem;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.4);
        }
        .user-details .user-name {
            font-weight: 700;
            color: #212529;
        }
        .user-details .user-role {
            color: #6c757d;
            font-size: 0.9rem;
            text-transform: capitalize;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 35px;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(0,0,0,0.03);
        }
        .stat-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
        }
        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: white;
            margin-bottom: 20px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
        }
        .stat-content h3 {
            font-size: 2.2rem;
            font-weight: 800;
            margin-bottom: 5px;
            color: #212529;
        }
        .stat-content p {
            color: #6c757d;
            font-size: 0.95rem;
        }
        .table-container {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            animation: fadeIn 0.5s ease;
        }
        .table-header {
            padding: 25px;
            border-bottom: 2px solid #f8f9fa;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table thead {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
        }
        .data-table th {
            padding: 18px 20px;
            text-align: left;
            font-weight: 700;
            color: #495057;
            border-bottom: 2px solid #e9ecef;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }
        .data-table tbody tr {
            border-bottom: 1px solid #f8f9fa;
            transition: all 0.2s;
        }
        .data-table tbody tr:hover {
            background: rgba(67, 97, 238, 0.02);
        }
        .data-table td {
            padding: 18px 20px;
            color: #495057;
        }
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.8rem;
        }
        .badge-success { background: rgba(76, 201, 240, 0.1); color: #4cc9f0; }
        .badge-warning { background: rgba(248, 150, 30, 0.1); color: #f8961e; }
        .badge-danger { background: rgba(247, 37, 133, 0.1); color: #f72585; }
        .btn-action {
            padding: 8px 16px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 0.9rem;
        }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--secondary); transform: translateY(-2px); }
        .btn-outline { background: transparent; border: 2px solid var(--primary); color: var(--primary); }
        .logout-btn {
            position: absolute;
            bottom: 20px;
            left: 0;
            right: 0;
            padding: 15px 25px;
            color: #f72585;
            text-decoration: none;
            display: flex;
            align-items: center;
            border-left: 4px solid transparent;
        }
        .logout-btn:hover {
            background: rgba(247, 37, 133, 0.05);
            color: #f72585;
            border-left-color: #f72585;
        }
        .mobile-menu-btn {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1001;
            background: var(--primary);
            color: white;
            border: none;
            width: 45px;
            height: 45px;
            border-radius: 10px;
            font-size: 1.2rem;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.4);
        }
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.active {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
            }
            .mobile-menu-btn {
                display: flex;
                align-items: center;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <button class="mobile-menu-btn" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>
    
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h5><i class="fas fa-graduation-cap"></i> TutorMaster Pro</h5>
            <small>Panel de Control</small>
        </div>
        <div class="sidebar-menu">
            <a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="students.php"><i class="fas fa-users"></i> Estudiantes</a>
            <a href="tests.php"><i class="fas fa-file-alt"></i> Tests</a>
            <a href="assignments.php"><i class="fas fa-tasks"></i> Asignaciones</a>
            <a href="scores.php"><i class="fas fa-chart-line"></i> Puntuaciones</a>
            <a href="instructors.php"><i class="fas fa-chalkboard-teacher"></i> Instructores</a>
            <a href="classes.php"><i class="fas fa-chalkboard"></i> Clases</a>
            <a href="credits.php"><i class="fas fa-coins"></i> Créditos</a>
            <a href="login.php?logout=1" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
            </a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="top-bar">
            <h1 class="mb-0">
                <i class="fas fa-tachometer-alt text-primary me-2"></i>
                Dashboard Administrativo
            </h1>
            <div class="user-info">
                <div class="user-details">
                    <div class="user-name"><?php echo htmlspecialchars($userName); ?></div>
                    <div class="user-role"><?php echo htmlspecialchars($userRole); ?></div>
                </div>
                <div class="user-avatar">
                    <?php echo strtoupper(substr($userName, 0, 1)); ?>
                </div>
            </div>
        </div>
        
        <!-- Stats Overview -->
        <div class="stats-grid">
            <div class="stat-card animate__animated animate__fadeInUp">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3>24</h3>
                    <p>Estudiantes Activos</p>
                </div>
            </div>
            
            <div class="stat-card animate__animated animate__fadeInUp animate__delay-1s">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div class="stat-content">
                    <h3>8</h3>
                    <p>Instructores</p>
                </div>
            </div>
            
            <div class="stat-card animate__animated animate__fadeInUp animate__delay-2s">
                <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-content">
                    <h3>18</h3>
                    <p>Tests Disponibles</p>
                </div>
            </div>
            
            <div class="stat-card animate__animated animate__fadeInUp animate__delay-3s">
                <div class="stat-icon" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-content">
                    <h3>78%</h3>
                    <p>Puntuación Promedio</p>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="table-container">
            <div class="table-header">
                <h4 class="mb-0"><i class="fas fa-history text-primary me-2"></i>Actividad Reciente</h4>
                <a href="scores.php" class="btn btn-outline">Ver Todo</a>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Estudiante</th>
                        <th>Test</th>
                        <th>Puntuación</th>
                        <th>Fecha</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="animate__animated animate__fadeIn">
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="user-avatar-sm me-3">M</div>
                                <div>
                                    <div class="fw-bold">Marcelo Gomez</div>
                                    <small class="text-muted">Florida Christian School</small>
                                </div>
                            </div>
                        </td>
                        <td>Digital SAT Practice Test 1</td>
                        <td><span class="badge badge-success">85%</span></td>
                        <td>10/01/2024</td>
                        <td>
                            <button class="btn-action btn-primary me-2">Ver</button>
                            <button class="btn-action btn-outline">Reporte</button>
                        </td>
                    </tr>
                    <tr class="animate__animated animate__fadeIn animate__delay-1s">
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="user-avatar-sm me-3" style="background: linear-gradient(135deg, #f093fb, #f5576c);">G</div>
                                <div>
                                    <div class="fw-bold">Gabriella Millan</div>
                                    <small class="text-muted">Miami High School</small>
                                </div>
                            </div>
                        </td>
                        <td>ACT Practice Test</td>
                        <td><span class="badge badge-success">92%</span></td>
                        <td>09/01/2024</td>
                        <td>
                            <button class="btn-action btn-primary me-2">Ver</button>
                            <button class="btn-action btn-outline">Reporte</button>
                        </td>
                    </tr>
                    <tr class="animate__animated animate__fadeIn animate__delay-2s">
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="user-avatar-sm me-3" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">D</div>
                                <div>
                                    <div class="fw-bold">David Bravo</div>
                                    <small class="text-muted">Sunset High</small>
                                </div>
                            </div>
                        </td>
                        <td>PSAT Test</td>
                        <td><span class="badge badge-warning">76%</span></td>
                        <td>08/01/2024</td>
                        <td>
                            <button class="btn-action btn-primary me-2">Ver</button>
                            <button class="btn-action btn-outline">Reporte</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Quick Actions -->
        <div class="row">
            <div class="col-md-6">
                <div class="table-container">
                    <div class="table-header">
                        <h4 class="mb-0"><i class="fas fa-bolt text-primary me-2"></i>Acciones Rápidas</h4>
                    </div>
                    <div class="p-4">
                        <div class="d-grid gap-3">
                            <a href="students.php?action=new" class="btn btn-primary py-3">
                                <i class="fas fa-user-plus me-2"></i> Nuevo Estudiante
                            </a>
                            <a href="tests.php?action=new" class="btn btn-primary py-3">
                                <i class="fas fa-plus-circle me-2"></i> Crear Test
                            </a>
                            <a href="classes.php?action=new" class="btn btn-primary py-3">
                                <i class="fas fa-chalkboard me-2"></i> Nueva Clase
                            </a>
                            <a href="assignments.php?action=new" class="btn btn-primary py-3">
                                <i class="fas fa-tasks me-2"></i> Nueva Asignación
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="table-container">
                    <div class="table-header">
                        <h4 class="mb-0"><i class="fas fa-calendar-alt text-primary me-2"></i>Próximas Asignaciones</h4>
                    </div>
                    <div class="p-4">
                        <div class="alert alert-info d-flex align-items-center">
                            <i class="fas fa-calendar-check fa-2x me-3"></i>
                            <div>
                                <strong>SAT Practice Test</strong>
                                <div class="text-muted">Vence: 15 de Enero, 2024</div>
                            </div>
                        </div>
                        <div class="alert alert-warning d-flex align-items-center">
                            <i class="fas fa-clock fa-2x me-3"></i>
                            <div>
                                <strong>ACT Monthly Review</strong>
                                <div class="text-muted">Vence: 18 de Enero, 2024</div>
                            </div>
                        </div>
                        <div class="alert alert-success d-flex align-items-center">
                            <i class="fas fa-star fa-2x me-3"></i>
                            <div>
                                <strong>Final Exam</strong>
                                <div class="text-muted">Vence: 20 de Enero, 2024</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle sidebar en móviles
        function toggleSidebar() {
            document.getElementById("sidebar").classList.toggle("active");
        }
        
        // Animaciones al cargar
        document.addEventListener("DOMContentLoaded", function() {
            // Agregar animaciones a las filas de la tabla
            const tableRows = document.querySelectorAll(".data-table tbody tr");
            tableRows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.1}s`;
            });
            
            // Actualizar hora en tiempo real
            function updateTime() {
                const now = new Date();
                const timeString = now.toLocaleTimeString("es-ES", { 
                    hour: "2-digit", 
                    minute: "2-digit",
                    second: "2-digit"
                });
                const dateString = now.toLocaleDateString("es-ES", {
                    weekday: "long",
                    year: "numeric",
                    month: "long",
                    day: "numeric"
                });
                
                // Mostrar en algún lugar si lo deseas
                // document.getElementById("current-time").textContent = timeString;
            }
            
            setInterval(updateTime, 1000);
            updateTime();
        });
        
        // Cerrar sesión
        document.querySelector(".logout-btn").addEventListener("click", function(e) {
            if (!confirm("¿Estás seguro de que quieres cerrar sesión?")) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>
