<?php
session_start();
require_once "config.php";
require_once "lib/Database.php";
require_once "lib/Auth.php";

// Procesar login si se envió el formulario
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["email"])) {
    $email = $_POST["email"];
    $password = $_POST["password"];
    
    // Credenciales de demo (para pruebas)
    $demoCredentials = [
        "admin@tutormaster.com" => ["password" => "admin123", "role" => "admin", "name" => "Admin Sistema"],
        "instructor@demo.com" => ["password" => "instructor123", "role" => "instructor", "name" => "Instructor Demo"],
        "estudiante@demo.com" => ["password" => "student123", "role" => "student", "name" => "Estudiante Demo"],
        "gabriella@demo.com" => ["password" => "student123", "role" => "student", "name" => "Gabriella Millan"],
        "david@demo.com" => ["password" => "student123", "role" => "student", "name" => "David Bravo"],
        "marcelo@demo.com" => ["password" => "student123", "role" => "student", "name" => "Marcelo Gomez"]
    ];
    
    // Verificar credenciales
    if (isset($demoCredentials[$email]) && $demoCredentials[$email]["password"] === $password) {
        // Login exitoso
        $_SESSION["user_id"] = hash("crc32", $email);
        $_SESSION["user_email"] = $email;
        $_SESSION["user_role"] = $demoCredentials[$email]["role"];
        $_SESSION["user_name"] = $demoCredentials[$email]["name"];
        
        // Redirigir al dashboard
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Credenciales incorrectas";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TutorMaster Pro - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: "Segoe UI", system-ui, sans-serif;
        }
        .login-container {
            width: 100%;
            max-width: 420px;
        }
        .login-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 25px 50px rgba(0,0,0,0.15);
            animation: fadeIn 0.5s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .login-header {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
            color: white;
            padding: 35px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .login-header::before {
            content: "";
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 20px 20px;
            animation: moveBackground 20s linear infinite;
        }
        @keyframes moveBackground {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .logo {
            font-size: 2.5rem;
            margin-bottom: 15px;
            display: inline-block;
            background: rgba(255,255,255,0.2);
            width: 80px;
            height: 80px;
            line-height: 80px;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(255,255,255,0.4); }
            70% { box-shadow: 0 0 0 15px rgba(255,255,255,0); }
            100% { box-shadow: 0 0 0 0 rgba(255,255,255,0); }
        }
        .login-body {
            padding: 35px;
        }
        .form-group {
            margin-bottom: 25px;
        }
        .form-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 8px;
            display: block;
            font-size: 0.95rem;
        }
        .form-control {
            border: 2px solid #e1e5eb;
            border-radius: 12px;
            padding: 14px 18px;
            font-size: 1rem;
            transition: all 0.3s;
            background: #f8f9fa;
        }
        .form-control:focus {
            border-color: #4361ee;
            box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.15);
            background: white;
            transform: translateY(-2px);
        }
        .btn-login {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
            color: white;
            border: none;
            border-radius: 12px;
            padding: 16px;
            font-weight: 700;
            font-size: 1.1rem;
            width: 100%;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        .btn-login::after {
            content: "";
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.3), transparent);
            transform: rotate(45deg);
            transition: all 0.6s;
        }
        .btn-login:hover::after {
            left: 100%;
        }
        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(67, 97, 238, 0.4);
        }
        .demo-section {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 12px;
            padding: 20px;
            margin-top: 25px;
            border-left: 4px solid #4361ee;
        }
        .demo-title {
            color: #4361ee;
            font-weight: 700;
            margin-bottom: 12px;
            font-size: 1rem;
        }
        .demo-item {
            padding: 8px 0;
            border-bottom: 1px solid #dee2e6;
            font-size: 0.9rem;
        }
        .demo-item:last-child {
            border-bottom: none;
        }
        .role-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            margin-left: 8px;
        }
        .role-admin { background: #f72585; color: white; }
        .role-instructor { background: #4cc9f0; color: white; }
        .role-student { background: #4895ef; color: white; }
        .alert-error {
            background: #fee;
            border: 2px solid #f72585;
            color: #a4133c;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 20px;
            animation: shake 0.5s;
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6c757d;
            cursor: pointer;
        }
        .password-wrapper {
            position: relative;
        }
        .feature-list {
            display: flex;
            justify-content: space-around;
            margin-top: 25px;
            text-align: center;
            color: white;
            font-size: 0.9rem;
        }
        .feature-item {
            flex: 1;
            padding: 10px;
        }
        .feature-icon {
            font-size: 1.5rem;
            margin-bottom: 8px;
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="logo">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <h2 class="mb-2">TutorMaster Pro</h2>
                <p class="mb-0 opacity-75">Plataforma Profesional de Tutoría</p>
            </div>
            
            <div class="login-body">
                <?php if (isset($error)): ?>
                <div class="alert-error">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-envelope me-2"></i>Correo Electrónico
                        </label>
                        <input type="email" class="form-control" name="email" required 
                               placeholder="usuario@ejemplo.com"
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-lock me-2"></i>Contraseña
                        </label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" name="password" required 
                                   placeholder="••••••••" id="password">
                            <button type="button" class="password-toggle" onclick="togglePassword()">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-login mb-4">
                        <i class="fas fa-sign-in-alt me-2"></i>Iniciar Sesión
                    </button>
                </form>
                
                <div class="demo-section">
                    <div class="demo-title">
                        <i class="fas fa-key me-2"></i>Credenciales de Demo
                    </div>
                    <div class="demo-item">
                        <strong>admin@tutormaster.com</strong> 
                        <span class="role-badge role-admin">Admin</span>
                        <div class="text-muted">Contraseña: admin123</div>
                    </div>
                    <div class="demo-item">
                        <strong>instructor@demo.com</strong>
                        <span class="role-badge role-instructor">Instructor</span>
                        <div class="text-muted">Contraseña: instructor123</div>
                    </div>
                    <div class="demo-item">
                        <strong>estudiante@demo.com</strong>
                        <span class="role-badge role-student">Estudiante</span>
                        <div class="text-muted">Contraseña: student123</div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="feature-list">
            <div class="feature-item">
                <div class="feature-icon"><i class="fas fa-users"></i></div>
                <div>Gestión Estudiantes</div>
            </div>
            <div class="feature-item">
                <div class="feature-icon"><i class="fas fa-file-alt"></i></div>
                <div>Sistema de Tests</div>
            </div>
            <div class="feature-item">
                <div class="feature-icon"><i class="fas fa-chart-line"></i></div>
                <div>Reportes Avanzados</div>
            </div>
        </div>
    </div>
    
    <script>
        // Mostrar/ocultar contraseña
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.querySelector('.password-toggle i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
        
        // Auto-llenar para demo
        document.addEventListener('DOMContentLoaded', function() {
            // Si hay error, mantener el campo de email
            const urlParams = new URLSearchParams(window.location.search);
            const demo = urlParams.get('demo');
            
            if (demo) {
                const credentials = {
                    'admin': {email: 'admin@tutormaster.com', pass: 'admin123'},
                    'instructor': {email: 'instructor@demo.com', pass: 'instructor123'},
                    'student': {email: 'estudiante@demo.com', pass: 'student123'}
                };
                
                if (credentials[demo]) {
                    document.querySelector('[name="email"]').value = credentials[demo].email;
                    document.querySelector('[name="password"]').value = credentials[demo].pass;
                    document.querySelector('form').submit();
                }
            }
            
            // Efecto de entrada
            const inputs = document.querySelectorAll('.form-control');
            inputs.forEach((input, index) => {
                input.style.animationDelay = `${index * 0.1}s`;
                input.classList.add('animate__animated', 'animate__fadeInUp');
            });
        });
    </script>
    
    <!-- Animations CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
</body>
</html>
