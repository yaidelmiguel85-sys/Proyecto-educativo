<?php
// ============================================
// credits.php - SISTEMA CORREGIDO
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

// Crear tabla credits si no existe
$db->exec("CREATE TABLE IF NOT EXISTS credits (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    transaction_type TEXT NOT NULL,
    description TEXT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    date DATE NOT NULL,
    balance_after DECIMAL(10,2),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// Insertar datos de ejemplo si la tabla está vacía
$check = $db->query("SELECT COUNT(*) as count FROM credits")->fetch();
if ($check['count'] == 0) {
    $sampleData = [
        ['purchase', 'Compra de 100 créditos', 100.00, '2024-01-01', 100.00],
        ['usage', 'Uso en SAT Practice Test 1', -5.00, '2024-01-02', 95.00],
        ['usage', 'Uso en ACT Practice Test', -8.00, '2024-01-03', 87.00],
        ['bonus', 'Créditos de bienvenida', 20.00, '2024-01-04', 107.00],
        ['purchase', 'Recarga de 50 créditos', 50.00, '2024-01-05', 157.00],
        ['usage', 'Uso en PSAT Test', -3.00, '2024-01-06', 154.00],
        ['usage', 'Uso en SHSAT Intensive', -12.00, '2024-01-07', 142.00],
        ['bonus', 'Promoción especial', 15.00, '2024-01-08', 157.00]
    ];
    
    $stmt = $db->prepare("INSERT INTO credits (transaction_type, description, amount, date, balance_after) VALUES (?, ?, ?, ?, ?)");
    foreach ($sampleData as $data) {
        $stmt->execute($data);
    }
}

// Obtener transacciones
$transactions = $db->query("SELECT * FROM credits ORDER BY date DESC")->fetchAll(PDO::FETCH_ASSOC);

// Calcular estadísticas
$total_purchased = $db->query("SELECT SUM(amount) as total FROM credits WHERE transaction_type = 'purchase' AND amount > 0")->fetch()['total'] ?? 0;
$total_used = abs($db->query("SELECT SUM(amount) as total FROM credits WHERE transaction_type = 'usage' AND amount < 0")->fetch()['total'] ?? 0);
$total_bonus = $db->query("SELECT SUM(amount) as total FROM credits WHERE transaction_type = 'bonus' AND amount > 0")->fetch()['total'] ?? 0;
$current_balance = $db->query("SELECT balance_after FROM credits ORDER BY date DESC LIMIT 1")->fetch()['balance_after'] ?? 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créditos - TutorMaster Pro</title>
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
        
        .balance-card {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }
        
        .stats-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid #eee;
            text-align: center;
        }
        
        .transaction-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border-left: 4px solid;
        }
        
        .transaction-purchase { border-left-color: #28a745; }
        .transaction-usage { border-left-color: #dc3545; }
        .transaction-bonus { border-left-color: #17a2b8; }
        
        .type-badge {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .type-purchase { background: #d4edda; color: #155724; }
        .type-usage { background: #f8d7da; color: #721c24; }
        .type-bonus { background: #d1ecf1; color: #0c5460; }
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
            <a href="classes.php"><i class="fas fa-chalkboard"></i> Clases</a>
            <a href="credits.php" class="active"><i class="fas fa-coins"></i> Créditos</a>
            <a href="logout.php" style="color: #dc3545;"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="top-bar d-flex justify-content-between align-items-center">
            <h1 class="mb-0"><i class="fas fa-coins text-primary"></i> Sistema de Créditos</h1>
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-success" onclick="purchaseCredits()">
                    <i class="fas fa-shopping-cart"></i> Comprar Créditos
                </button>
                <div class="user-info text-end">
                    <div class="fw-bold"><?php echo htmlspecialchars($user_name); ?></div>
                    <div class="text-muted"><?php echo ucfirst($user_role); ?></div>
                </div>
            </div>
        </div>

        <!-- Balance Overview -->
        <div class="balance-card">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h3 class="mb-2">Saldo Actual de Créditos</h3>
                    <h1 class="display-4 mb-3">$<?php echo number_format($current_balance, 2); ?></h1>
                    <p class="mb-0">Disponible para uso en tests y asignaciones</p>
                </div>
                <div class="col-md-4 text-end">
                    <button class="btn btn-light btn-lg" onclick="purchaseCredits()">
                        <i class="fas fa-plus-circle"></i> Recargar Saldo
                    </button>
                </div>
            </div>
        </div>

        <!-- Stats -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <h3 class="text-success">$<?php echo number_format($total_purchased, 2); ?></h3>
                    <p class="text-muted">Total Comprado</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <h3 class="text-danger">$<?php echo number_format($total_used, 2); ?></h3>
                    <p class="text-muted">Total Utilizado</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <h3 class="text-info">$<?php echo number_format($total_bonus, 2); ?></h3>
                    <p class="text-muted">Bonificaciones</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <h3 class="text-primary"><?php echo count($transactions); ?></h3>
                    <p class="text-muted">Transacciones</p>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="bg-white rounded p-3 mb-3">
                    <div class="d-flex gap-3">
                        <button class="btn btn-outline-primary active" onclick="showTab('all')">
                            <i class="fas fa-list"></i> Todas
                        </button>
                        <button class="btn btn-outline-success" onclick="showTab('purchase')">
                            <i class="fas fa-shopping-cart"></i> Compras
                        </button>
                        <button class="btn btn-outline-danger" onclick="showTab('usage')">
                            <i class="fas fa-file-alt"></i> Usos
                        </button>
                        <button class="btn btn-outline-info" onclick="showTab('bonus')">
                            <i class="fas fa-gift"></i> Bonificaciones
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transactions -->
        <div class="row">
            <div class="col-md-12">
                <div class="bg-white rounded p-4">
                    <h5 class="mb-3"><i class="fas fa-history"></i> Historial de Transacciones</h5>
                    
                    <?php foreach ($transactions as $transaction): ?>
                    <div class="transaction-card transaction-<?php echo $transaction['transaction_type']; ?>" data-type="<?php echo $transaction['transaction_type']; ?>">
                        <div class="row align-items-center">
                            <div class="col-md-4">
                                <h6 class="mb-1"><?php echo htmlspecialchars($transaction['description']); ?></h6>
                                <small class="text-muted"><?php echo date('d/m/Y', strtotime($transaction['date'])); ?></small>
                            </div>
                            <div class="col-md-2">
                                <span class="type-badge type-<?php echo $transaction['transaction_type']; ?>">
                                    <?php 
                                    $typeNames = [
                                        'purchase' => 'Compra',
                                        'usage' => 'Uso',
                                        'bonus' => 'Bonificación'
                                    ];
                                    echo $typeNames[$transaction['transaction_type']] ?? $transaction['transaction_type'];
                                    ?>
                                </span>
                            </div>
                            <div class="col-md-3">
                                <h5 class="mb-0 <?php echo $transaction['amount'] > 0 ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo $transaction['amount'] > 0 ? '+' : ''; ?>$<?php echo number_format($transaction['amount'], 2); ?>
                                </h5>
                            </div>
                            <div class="col-md-3 text-end">
                                <small class="text-muted">Saldo: $<?php echo number_format($transaction['balance_after'], 2); ?></small>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($transactions)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-coins fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No hay transacciones</h5>
                        <p class="text-muted">Comienza comprando créditos</p>
                        <button class="btn btn-success" onclick="purchaseCredits()">
                            <i class="fas fa-shopping-cart me-2"></i> Comprar Créditos
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Credit Plans -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="bg-white rounded p-4">
                    <h5 class="mb-3"><i class="fas fa-cubes"></i> Planes de Créditos</h5>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border">
                                <div class="card-body text-center">
                                    <h5 class="card-title">Básico</h5>
                                    <h2 class="text-primary">$100</h2>
                                    <p class="text-muted">120 créditos</p>
                                    <ul class="list-unstyled mb-3">
                                        <li><i class="fas fa-check text-success"></i> 10 tests SAT</li>
                                        <li><i class="fas fa-check text-success"></i> 5 tests ACT</li>
                                        <li><i class="fas fa-check text-success"></i> Soporte básico</li>
                                    </ul>
                                    <button class="btn btn-outline-primary w-100" onclick="selectPlan('basic')">
                                        Seleccionar
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border-success border-2">
                                <div class="card-body text-center">
                                    <h5 class="card-title">Profesional</h5>
                                    <h2 class="text-success">$500</h2>
                                    <p class="text-muted">650 créditos</p>
                                    <ul class="list-unstyled mb-3">
                                        <li><i class="fas fa-check text-success"></i> Tests ilimitados</li>
                                        <li><i class="fas fa-check text-success"></i> Reportes avanzados</li>
                                        <li><i class="fas fa-check text-success"></i> Soporte prioritario</li>
                                    </ul>
                                    <button class="btn btn-success w-100" onclick="selectPlan('pro')">
                                        <i class="fas fa-crown me-2"></i> Seleccionar
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border">
                                <div class="card-body text-center">
                                    <h5 class="card-title">Institucional</h5>
                                    <h2 class="text-warning">$1,000</h2>
                                    <p class="text-muted">1,500 créditos</p>
                                    <ul class="list-unstyled mb-3">
                                        <li><i class="fas fa-check text-success"></i> Múltiples instructores</li>
                                        <li><i class="fas fa-check text-success"></i> API de integración</li>
                                        <li><i class="fas fa-check text-success"></i> Soporte 24/7</li>
                                    </ul>
                                    <button class="btn btn-outline-warning w-100" onclick="selectPlan('institutional')">
                                        Contactar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showTab(tab) {
            // Actualizar botones activos
            document.querySelectorAll('.btn-outline-primary, .btn-outline-success, .btn-outline-danger, .btn-outline-info').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Filtrar transacciones
            const transactions = document.querySelectorAll('.transaction-card');
            transactions.forEach(trans => {
                if (tab === 'all' || trans.dataset.type === tab) {
                    trans.style.display = 'block';
                } else {
                    trans.style.display = 'none';
                }
            });
        }
        
        function purchaseCredits() {
            alert('Funcionalidad de compra de créditos - En desarrollo');
        }
        
        function selectPlan(plan) {
            alert('Plan ' + plan + ' seleccionado - En desarrollo');
            purchaseCredits();
        }
    </script>
</body>
</html>
