<?php
// Script simple para verificar la base de datos
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🔍 DIAGNÓSTICO DE BASE DE DATOS</h2>";

// Probar conexión directa
echo "<h3>1. Conexión Directa a MySQL</h3>";
try {
    $pdo = new PDO('mysql:host=db;dbname=EXAMEN', 'user', 'password');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Conexión PDO exitosa<br>";
    
    // Verificar tablas
    echo "<h3>2. Tablas Disponibles</h3>";
    $stmt = $pdo->query("SHOW TABLES");
    $tablas = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Tablas encontradas: " . implode(', ', $tablas) . "<br>";
    
    // Verificar estructura de alumnos
    if (in_array('alumnos', $tablas)) {
        echo "<h3>3. Estructura de tabla 'alumnos'</h3>";
        $stmt = $pdo->query("DESCRIBE alumnos");
        $estructura = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<pre>" . print_r($estructura, true) . "</pre>";
        
        // Contar registros
        echo "<h3>4. Registros en 'alumnos'</h3>";
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM alumnos");
        $count = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "Total de alumnos: " . $count['total'] . "<br>";
        
        // Mostrar algunos registros
        echo "<h3>5. Primeros 5 registros</h3>";
        $stmt = $pdo->query("SELECT codigo, nombres FROM alumnos LIMIT 5");
        $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<pre>" . print_r($registros, true) . "</pre>";
    } else {
        echo "❌ Tabla 'alumnos' no encontrada<br>";
    }
    
} catch (PDOException $e) {
    echo "❌ Error de conexión PDO: " . $e->getMessage() . "<br>";
}

echo "<hr>";

// Probar con nuestra función
echo "<h3>6. Prueba con función obtenerDatosAlumnos()</h3>";
require_once 'includes/config.php';

try {
    $datos = obtenerDatosAlumnos();
    echo "Resultado de obtenerDatosAlumnos():<br>";
    echo "<pre>" . print_r($datos, true) . "</pre>";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

echo "<h3>7. Prueba de conexión con obtenerConexion()</h3>";
$conexion = obtenerConexion();
if ($conexion) {
    echo "✅ obtenerConexion() funciona<br>";
    
    // Probar consulta directa
    $result = $conexion->query("SELECT COUNT(*) as total FROM alumnos");
    if ($result) {
        $row = $result->fetch_assoc();
        echo "Total alumnos (consulta directa): " . $row['total'] . "<br>";
    } else {
        echo "❌ Error en consulta directa: " . $conexion->error . "<br>";
    }
} else {
    echo "❌ obtenerConexion() falló<br>";
}
?>