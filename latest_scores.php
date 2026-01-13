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

// Obtener últimos resultados con información detallada
$scores = $db->query("
    SELECT 
        er.*,
        u.first_name,
        u.last_name,
        u.school,
        u.class_of,
        t.name as test_name,
        t.test_type,
        t.subject,
        c.name as class_name
    FROM exam_results er
    LEFT JOIN users u ON er.student_id = u.id
    LEFT JOIN tests t ON er.test_id = t.id
    LEFT JOIN classes c ON u.id IN (
        SELECT student_id FROM class_enrollments WHERE class_id = c.id
    )
    WHERE er.status = 'completed'
    ORDER BY er.completed_at DESC
    LIMIT 50
");

// Estadísticas
$stats = $db->query("
    SELECT 
        COUNT(*) as total_results,
        AVG(percentage) as avg_percentage,
        MIN(percentage) as min_percentage,
        MAX(percentage) as max_percentage
    FROM exam_results 
    WHERE status = 'completed'
")[0] ?? [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Últimas Puntuaciones - TutorMaster Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3a0ca3;
            --success: #4cc9f0;
            --danger: #f72585;
            --warning: #f8961e;
            --sidebar-width: 260px;
        }
        
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: #f5f7fb;
            overflow-x: hidden;
        }
        
        /* Sidebar */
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
        
        /* Top Bar */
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
        
        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            border: 1px solid rgba(0,0,0,0.03);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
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
            margin-bottom: 15px;
        }
        
        .stat-content h3 {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 5px;
        }
        
        .stat-content p {
            color: #6c757d;
            font-size: 0.9rem;
            margin: 0;
        }
        
        /* Score Cards */
        .score-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border: 1px solid #e9ecef;
            transition: all 0.3s;
        }
        
        .score-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            border-color: var(--primary);
        }
        
        .score-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f8f9fa;
        }
        
        .student-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .student-avatar {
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
        }
        
        .student-details h5 {
            margin: 0;
            font-weight: 700;
        }
        
        .student-details p {
            margin: 0;
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .score-badge {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--primary);
        }
        
        .test-info {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .test-tag {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .tag-sat { background: rgba(67, 97, 238, 0.1); color: #4361ee; }
        .tag-act { background: rgba(76, 201, 240, 0.1); color: #4cc9f0; }
        .tag-psat { background: rgba(248, 150, 30, 0.1); color: #f8961e; }
        
        .progress-container {
            margin-top: 15px;
        }
        
        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 0.9rem;
        }
        
        .progress {
            height: 8px;
            border-radius: 4px;
            background: #e9ecef;
        }
        
        .progress-bar {
            border-radius: 4px;
        }
        
        /* Score Ranges */
        .score-excellent { background: linear-gradient(90deg, #43e97b, #38f9d7); }
        .score-good { background: linear-gradient(90deg, #4facfe, #00f2fe); }
        .score-average { background: linear-gradient(90deg, #f093fb, #f5576c); }
        .score-poor { background: linear-gradient(90deg, #fccb90, #d57eeb); }
        
        /* Filters */
        .filter-section {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .filter-tab {
            padding: 10px 20px;
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .filter-tab:hover, .filter-tab.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        /* Table View */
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
        
        .view-toggle {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .view-btn {
            padding: 10px 20px;
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .view-btn:hover, .view-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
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
            
            .stats-grid {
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
            <a href="latest_scores.php" class="active"><i class="fas fa-chart-line"></i> Últimas Puntuaciones</a>
            <a href="instructors.php"><i class="fas fa-chalkboard-teacher"></i> Instructores</a>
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
                <i class="fas fa-chart-line text-primary me-2"></i>
                Últimas Puntuaciones
            </h1>
            <div class="d-flex align-items-center gap-3">
                <div class="user-info text-end">
                    <div class="fw-bold"><?php echo htmlspecialchars($currentUser['name']); ?></div>
                    <div class="text-muted"><?php echo ucfirst($currentUser['role']); ?></div>
                </div>
                <div class="user-avatar">
                    <?php echo strtoupper(substr($currentUser['name'], 0, 1)); ?>
                </div>
            </div>
        </div>

        <!-- Stats Overview -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['total_results'] ?? 0; ?></h3>
                    <p>Tests Completados</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo round($stats['avg_percentage'] ?? 0, 1); ?>%</h3>
                    <p>Promedio General</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
                    <i class="fas fa-trophy"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo round($stats['max_percentage'] ?? 0, 1); ?>%</h3>
                    <p>Mejor Puntuación</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo count(array_unique(array_column($scores, 'student_id'))); ?></h3>
                    <p>Estudiantes Activos</p>
                </div>
            </div>
        </div>

        <!-- View Toggle -->
        <div class="view-toggle">
            <div class="view-btn active" onclick="setView('card')">
                <i class="fas fa-grip-vertical me-2"></i> Vista Tarjetas
            </div>
            <div class="view-btn" onclick="setView('table')">
                <i class="fas fa-table me-2"></i> Vista Tabla
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <h5 class="mb-3"><i class="fas fa-filter me-2"></i> Filtros</h5>
            
            <div class="filter-tabs">
                <div class="filter-tab active" onclick="filterScores('all')">
                    <i class="fas fa-list me-1"></i> Todos
                </div>
                <div class="filter-tab" onclick="filterScores('sat')">
                    <i class="fas fa-book me-1"></i> SAT
                </div>
                <div class="filter-tab" onclick="filterScores('act')">
                    <i class="fas fa-flask me-1"></i> ACT
                </div>
                <div class="filter-tab" onclick="filterScores('psat')">
                    <i class="fas fa-graduation-cap me-1"></i> PSAT
                </div>
                <div class="filter-tab" onclick="filterScores('this_week')">
                    <i class="fas fa-calendar-week me-1"></i> Esta Semana
                </div>
                <div class="filter-tab" onclick="filterScores('high_scores')">
                    <i class="fas fa-star me-1"></i> Mejores Puntuaciones
                </div>
            </div>
            
            <div class="row mt-3">
                <div class="col-md-6">
                    <input type="text" class="form-control" id="searchScores" 
                           placeholder="Buscar por estudiante o test...">
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="filterClass">
                        <option value="">Todas las clases</option>
                        <!-- Opciones de clases dinámicas -->
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="filterDate">
                        <option value="">Todo el tiempo</option>
                        <option value="today">Hoy</option>
                        <option value="week">Esta semana</option>
                        <option value="month">Este mes</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Cards View -->
        <div id="cardsView">
            <div class="row">
                <?php foreach ($scores as $score): ?>
                <?php 
                // Determinar clase de progreso según porcentaje
                $percentage = $score['percentage'];
                $progressClass = 'score-poor';
                if ($percentage >= 90) $progressClass = 'score-excellent';
                elseif ($percentage >= 75) $progressClass = 'score-good';
                elseif ($percentage >= 60) $progressClass = 'score-average';
                
                // Determinar tipo de test
                $testType = strtolower($score['test_type'] ?? 'custom');
                $tagClass = 'tag-' . $testType;
                
                // Información del estudiante
                $studentName = $score['first_name'] . ' ' . $score['last_name'];
                $studentInitial = strtoupper(substr($score['first_name'], 0, 1));
                ?>
                
                <div class="col-md-6 col-lg-4 mb-4" data-test-type="<?php echo $testType; ?>" 
                     data-percentage="<?php echo $percentage; ?>" 
                     data-date="<?php echo $score['completed_at']; ?>">
                    <div class="score-card">
                        <div class="score-header">
                            <div class="student-info">
                                <div class="student-avatar">
                                    <?php echo $studentInitial; ?>
                                </div>
                                <div class="student-details">
                                    <h5><?php echo htmlspecialchars($studentName); ?></h5>
                                    <p><?php echo $score['school'] ?? 'Sin escuela'; ?> • Clase <?php echo $score['class_of'] ?? 'N/A'; ?></p>
                                </div>
                            </div>
                            <div class="score-badge">
                                <?php echo round($percentage, 1); ?>%
                            </div>
                        </div>
                        
                        <div class="test-info">
                            <span class="test-tag <?php echo $tagClass; ?>">
                                <?php echo strtoupper($score['test_type'] ?? 'CUSTOM'); ?>
                            </span>
                            <span class="text-muted">
                                <i class="fas fa-clock me-1"></i>
                                <?php echo formatTime($score['time_taken'] ?? 0); ?>
                            </span>
                            <?php if ($score['class_name']): ?>
                            <span class="text-muted">
                                <i class="fas fa-chalkboard me-1"></i>
                                <?php echo $score['class_name']; ?>
                            </span>
                            <?php endif; ?>
                        </div>
                        
                        <h6 class="mb-2"><?php echo htmlspecialchars($score['test_name']); ?></h6>
                        <p class="text-muted small mb-3">
                            <?php echo $score['subject'] ?? 'Sin materia especificada'; ?>
                            • <?php echo date('d/m/Y', strtotime($score['completed_at'])); ?>
                        </p>
                        
                        <div class="progress-container">
                            <div class="progress-label">
                                <span>Progreso</span>
                                <span><?php echo round($percentage, 1); ?>%</span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar <?php echo $progressClass; ?>" 
                                     style="width: <?php echo $percentage; ?>%">
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div class="text-muted small">
                                Puntaje: <strong><?php echo $score['score']; ?>/<?php echo $score['max_score']; ?></strong>
                            </div>
                            <div>
                                <button class="btn btn-sm btn-outline-primary" onclick="viewScoreDetails(<?php echo $score['id']; ?>)">
                                    <i class="fas fa-eye me-1"></i> Ver Detalles
                                </button>
                                <button class="btn btn-sm btn-outline-success" onclick="downloadReport(<?php echo $score['id']; ?>)">
                                    <i class="fas fa-download me-1"></i> Reporte
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if (empty($scores)): ?>
                <div class="col-12">
                    <div class="card text-center py-5">
                        <i class="fas fa-chart-line fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">No hay puntuaciones registradas</h4>
                        <p class="text-muted mb-4">Los resultados de los tests aparecerán aquí</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Table View (hidden by default) -->
        <div id="tableView" style="display: none;">
            <div class="table-container">
                <div class="table-responsive">
                    <table class="data-table" id="scoresTable">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th>Test</th>
                                <th>Tipo</th>
                                <th>Puntuación</th>
                                <th>Porcentaje</th>
                                <th>Tiempo</th>
                                <th>Fecha</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($scores as $score): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($score['first_name'] . ' ' . $score['last_name']); ?></strong><br>
                                    <small class="text-muted"><?php echo $score['school'] ?? 'Sin escuela'; ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($score['test_name']); ?></td>
                                <td>
                                    <span class="test-tag tag-<?php echo strtolower($score['test_type'] ?? 'custom'); ?>">
                                        <?php echo strtoupper($score['test_type'] ?? 'CUSTOM'); ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?php echo $score['score']; ?>/<?php echo $score['max_score']; ?></strong>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress" style="width: 80px; height: 6px;">
                                            <?php 
                                            $percentage = $score['percentage'];
                                            $progressClass = 'score-poor';
                                            if ($percentage >= 90) $progressClass = 'score-excellent';
                                            elseif ($percentage >= 75) $progressClass = 'score-good';
                                            elseif ($percentage >= 60) $progressClass = 'score-average';
                                            ?>
                                            <div class="progress-bar <?php echo $progressClass; ?>" 
                                                 style="width: <?php echo $percentage; ?>%">
                                            </div>
                                        </div>
                                        <span><?php echo round($percentage, 1); ?>%</span>
                                    </div>
                                </td>
                                <td><?php echo formatTime($score['time_taken'] ?? 0); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($score['completed_at'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-info" onclick="viewScoreDetails(<?php echo $score['id']; ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-success" onclick="downloadReport(<?php echo $score['id']; ?>)">
                                        <i class="fas fa-download"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        // Inicializar DataTable para vista tabla
        $(document).ready(function() {
            $('#scoresTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
                },
                pageLength: 20,
                order: [[6, 'desc']]
            });
        });

        // Cambiar entre vistas
        function setView(viewType) {
            $('.view-btn').removeClass('active');
            $(`[onclick="setView('${viewType}')"]`).addClass('active');
            
            if (viewType === 'card') {
                $('#cardsView').show();
                $('#tableView').hide();
            } else {
                $('#cardsView').hide();
                $('#tableView').show();
            }
        }

        // Filtrar puntuaciones
        function filterScores(filterType) {
            $('.filter-tab').removeClass('active');
            $(`[onclick="filterScores('${filterType}')"]`).addClass('active');
            
            const cards = $('.score-card').parent();
            cards.show();
            
            switch(filterType) {
                case 'sat':
                    cards.filter('[data-test-type!="sat"]').hide();
                    break;
                case 'act':
                    cards.filter('[data-test-type!="act"]').hide();
                    break;
                case 'psat':
                    cards.filter('[data-test-type!="psat"]').hide();
                    break;
                case 'this_week':
                    // Ocultar tarjetas de más de una semana
                    cards.each(function() {
                        const cardDate = new Date($(this).data('date'));
                        const weekAgo = new Date();
                        weekAgo.setDate(weekAgo.getDate() - 7);
                        
                        if (cardDate < weekAgo) {
                            $(this).hide();
                        }
                    });
                    break;
                case 'high_scores':
                    cards.filter('[data-percentage<90]').hide();
                    break;
                // 'all' no necesita filtro adicional
            }
        }

        // Buscar puntuaciones
        $('#searchScores').on('input', function() {
            const searchText = $(this).val().toLowerCase();
            const cards = $('.score-card').parent();
            
            cards.each(function() {
                const cardText = $(this).text().toLowerCase();
                if (cardText.includes(searchText)) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });

        // Ver detalles del puntaje
        function viewScoreDetails(id) {
            alert('Viendo detalles del puntaje ID: ' + id + ' - Funcionalidad en desarrollo');
            // window.location.href = 'score_details.php?id=' + id;
        }

        // Descargar reporte
        function downloadReport(id) {
            alert('Descargando reporte del puntaje ID: ' + id + ' - Funcionalidad en desarrollo');
            // Simular descarga
            // window.location.href = 'download_report.php?id=' + id;
        }

        // Actualizar filtros dinámicos
        $('#filterClass, #filterDate').change(function() {
            // Aquí iría la lógica para filtrar según clase y fecha
            console.log('Filtros aplicados');
        });
    </script>
</body>
</html>

<?php
// Función auxiliar para formatear tiempo
function formatTime($seconds) {
    if (!$seconds) return 'N/A';
    
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $secs = $seconds % 60;
    
    if ($hours > 0) {
        return sprintf('%dh %dm %ds', $hours, $minutes, $secs);
    } elseif ($minutes > 0) {
        return sprintf('%dm %ds', $minutes, $secs);
    } else {
        return sprintf('%ds', $secs);
    }
}
?>
