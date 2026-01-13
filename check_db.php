<?php
try {
    $db = new PDO('sqlite:data/tutormaster.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== VERIFICACIÓN DE BASE DE DATOS ===\n\n";
    
    // Verificar tablas
    $tables = $db->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
    
    echo "Tablas encontradas:\n";
    foreach ($tables as $table) {
        echo "- $table\n";
    }
    
    echo "\n=== ESTRUCTURA DE TABLA USERS ===\n";
    $columns = $db->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Columnas:\n";
    foreach ($columns as $col) {
        echo "- {$col['name']} ({$col['type']})\n";
    }
    
    echo "\n=== DATOS DE USUARIOS ===\n";
    $users = $db->query("SELECT id, email, first_name, last_name, role FROM users")->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($users) > 0) {
        foreach ($users as $user) {
            echo "- ID: {$user['id']}, Email: {$user['email']}, Nombre: {$user['first_name']} {$user['last_name']}, Rol: {$user['role']}\n";
        }
    } else {
        echo "No hay usuarios en la base de datos.\n";
    }
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
