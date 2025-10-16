<?php
// Archivo de prueba para verificar la conexión a la base de datos
echo "<h1>Prueba de Conexión</h1>";

// Mostrar información de PHP
echo "<h2>Información de PHP:</h2>";
echo "Versión PHP: " . phpversion() . "<br>";
echo "Extensiones MySQL disponibles: ";
if (extension_loaded('mysqli')) {
    echo "mysqli ✓ ";
}
if (extension_loaded('pdo_mysql')) {
    echo "pdo_mysql ✓";
}
echo "<br><br>";

// Probar conexión a MySQL
echo "<h2>Prueba de Conexión a MySQL:</h2>";
try {
    $link = mysqli_connect("db", "root", "root", "examen25");
    
    if (mysqli_connect_errno()) {
        echo "❌ Error de conexión: " . mysqli_connect_error() . "<br>";
    } else {
        echo "✅ Conexión exitosa a la base de datos<br>";
        
        // Probar consulta a tabla alumnos
        $result = mysqli_query($link, "SELECT COUNT(*) as total FROM alumnos");
        if ($result) {
            $row = mysqli_fetch_array($result);
            echo "✅ Tabla 'alumnos' tiene " . $row['total'] . " registros<br>";
        } else {
            echo "❌ Error consultando tabla alumnos: " . mysqli_error($link) . "<br>";
        }
        
        // Probar consulta a tabla notasa25
        $result = mysqli_query($link, "SELECT COUNT(*) as total FROM notasa25");
        if ($result) {
            $row = mysqli_fetch_array($result);
            echo "✅ Tabla 'notasa25' tiene " . $row['total'] . " registros<br>";
        } else {
            echo "❌ Error consultando tabla notasa25: " . mysqli_error($link) . "<br>";
        }
        
        // Probar consulta a tabla alucura25
        $result = mysqli_query($link, "SELECT COUNT(*) as total FROM alucura25");
        if ($result) {
            $row = mysqli_fetch_array($result);
            echo "✅ Tabla 'alucura25' tiene " . $row['total'] . " registros<br>";
        } else {
            echo "❌ Error consultando tabla alucura25: " . mysqli_error($link) . "<br>";
        }
        
        mysqli_close($link);
    }
} catch (Exception $e) {
    echo "❌ Excepción: " . $e->getMessage() . "<br>";
}

echo "<br><a href='ExamenDePrueba.php'>Ir a ExamenDePrueba.php</a>";
?>