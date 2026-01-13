<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Tests - TutorMaster Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-3 bg-light min-vh-100">
                <h4 class="mt-3">TutorMaster</h4>
                <ul class="nav flex-column">
                    <li><a href="dashboard.php" class="nav-link">Dashboard</a></li>
                    <li><a href="students.php" class="nav-link">Estudiantes</a></li>
                    <li><a href="tests.php" class="nav-link active">Tests</a></li>
                    <li><a href="logout.php" class="nav-link text-danger">Cerrar Sesión</a></li>
                </ul>
            </div>
            <div class="col-9">
                <div class="p-4">
                    <h1>Gestión de Tests</h1>
                    <p>Selecciona un test y asigna estudiantes</p>
                    
                    <div class="card">
                        <div class="card-body">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Nombre</th>
                                        <th>Tipo</th>
                                        <th>Preguntas</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>Digital SAT Practice Test 1</td>
                                        <td><span class="badge bg-primary">SAT</span></td>
                                        <td>20</td>
                                        <td>
                                            <button class="btn btn-sm btn-success">Asignar</button>
                                            <button class="btn btn-sm btn-info">Ver</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>ACT Practice Test</td>
                                        <td><span class="badge bg-success">ACT</span></td>
                                        <td>30</td>
                                        <td>
                                            <button class="btn btn-sm btn-success">Asignar</button>
                                            <button class="btn btn-sm btn-info">Ver</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
