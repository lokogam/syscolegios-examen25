<?php
/**
 * SYSCOLEGIOS - Verificador de estructura de base de datos
 * Utilidad para verificar y actualizar la estructura de la base de datos
 */

// Evitar verificación automática en config.php
define('SKIP_STRUCTURE_CHECK', true);

require_once '../includes/config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // Obtener conexión
    $conexion = obtenerConexion();
    if (!$conexion) {
        throw new Exception('No se pudo conectar a la base de datos');
    }
    
    $resultados = array();
    $errores = array();
    $acciones = array();
    
    // Verificar base de datos
    $sql = "SELECT DATABASE() as db_actual";
    $resultado = $conexion->query($sql);
    $db_info = $resultado->fetch_assoc();
    $resultados['base_datos'] = $db_info['db_actual'];
    
    // Verificar tabla alumnos
    $sql = "SHOW TABLES LIKE 'alumnos'";
    $resultado = $conexion->query($sql);
    $tiene_alumnos = $resultado && $resultado->num_rows > 0;
    $resultados['tabla_alumnos'] = $tiene_alumnos;
    
    if (!$tiene_alumnos) {
        // Crear tabla alumnos
        $sql = "CREATE TABLE IF NOT EXISTS alumnos (
            codigo INT PRIMARY KEY,
            nombres VARCHAR(255) NOT NULL,
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        if ($conexion->query($sql)) {
            $acciones[] = 'Tabla alumnos creada';
            $resultados['tabla_alumnos'] = true;
        } else {
            $errores[] = 'Error creando tabla alumnos: ' . $conexion->error;
        }
    }
    
    // Verificar tabla alucura25
    $sql = "SHOW TABLES LIKE 'alucura25'";
    $resultado = $conexion->query($sql);
    $tiene_alucura25 = $resultado && $resultado->num_rows > 0;
    $resultados['tabla_alucura25'] = $tiene_alucura25;
    
    if (!$tiene_alucura25) {
        // Crear tabla alucura25
        $sql = "CREATE TABLE IF NOT EXISTS alucura25 (
            id INT AUTO_INCREMENT PRIMARY KEY,
            codigo INT NOT NULL,
            curso VARCHAR(20) NOT NULL DEFAULT '210A',
            activo BOOLEAN DEFAULT TRUE,
            fecha_ingreso DATE DEFAULT (CURRENT_DATE),
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_alumno_curso (codigo, curso),
            FOREIGN KEY (codigo) REFERENCES alumnos(codigo) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        if ($conexion->query($sql)) {
            $acciones[] = 'Tabla alucura25 creada';
            $resultados['tabla_alucura25'] = true;
        } else {
            $errores[] = 'Error creando tabla alucura25: ' . $conexion->error;
        }
    }
    
    // Verificar tabla notasa25
    $sql = "SHOW TABLES LIKE 'notasa25'";
    $resultado = $conexion->query($sql);
    $tiene_notasa25 = $resultado && $resultado->num_rows > 0;
    $resultados['tabla_notasa25'] = $tiene_notasa25;
    
    if (!$tiene_notasa25) {
        // Crear tabla notasa25
        $sql = "CREATE TABLE IF NOT EXISTS notasa25 (
            id INT AUTO_INCREMENT PRIMARY KEY,
            codigo INT NOT NULL,
            curso VARCHAR(20) NOT NULL DEFAULT '210A',
            nota1 DECIMAL(3,1) NULL CHECK (nota1 >= 1.0 AND nota1 <= 5.0),
            nota2 DECIMAL(3,1) NULL CHECK (nota2 >= 1.0 AND nota2 <= 5.0),
            nota3 DECIMAL(3,1) NULL CHECK (nota3 >= 1.0 AND nota3 <= 5.0),
            nota4 DECIMAL(3,1) NULL CHECK (nota4 >= 1.0 AND nota4 <= 5.0),
            nota5 DECIMAL(3,1) NULL CHECK (nota5 >= 1.0 AND nota5 <= 5.0),
            nota6 DECIMAL(3,1) NULL CHECK (nota6 >= 1.0 AND nota6 <= 5.0),
            nota7 DECIMAL(3,1) NULL CHECK (nota7 >= 1.0 AND nota7 <= 5.0),
            promedio DECIMAL(3,1) NULL CHECK (promedio >= 1.0 AND promedio <= 5.0),
            fecha_ingreso DATE NOT NULL DEFAULT (CURRENT_DATE),
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_alumno_curso_fecha (codigo, curso, fecha_ingreso),
            FOREIGN KEY (codigo) REFERENCES alumnos(codigo) ON DELETE CASCADE,
            INDEX idx_curso_fecha (curso, fecha_ingreso),
            INDEX idx_codigo (codigo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        if ($conexion->query($sql)) {
            $acciones[] = 'Tabla notasa25 creada';
            $resultados['tabla_notasa25'] = true;
        } else {
            $errores[] = 'Error creando tabla notasa25: ' . $conexion->error;
        }
    }
    
    // Verificar columnas de notasa25
    if ($resultados['tabla_notasa25']) {
        $sql = "DESCRIBE notasa25";
        $resultado = $conexion->query($sql);
        $columnas = array();
        
        while ($fila = $resultado->fetch_assoc()) {
            $columnas[] = $fila['Field'];
        }
        
        $resultados['columnas_notasa25'] = $columnas;
        
        // Verificar columna fecha_ingreso
        if (!in_array('fecha_ingreso', $columnas)) {
            $sql = "ALTER TABLE notasa25 ADD COLUMN fecha_ingreso DATE NOT NULL DEFAULT (CURRENT_DATE)";
            if ($conexion->query($sql)) {
                $acciones[] = 'Columna fecha_ingreso agregada a notasa25';
                $columnas[] = 'fecha_ingreso';
            } else {
                $errores[] = 'Error agregando columna fecha_ingreso: ' . $conexion->error;
            }
        }
        
        $resultados['tiene_fecha_ingreso'] = in_array('fecha_ingreso', $columnas);
    }
    
    // Verificar datos de alumnos
    if ($resultados['tabla_alumnos']) {
        $sql = "SELECT COUNT(*) as total FROM alumnos";
        $resultado = $conexion->query($sql);
        $count = $resultado->fetch_assoc();
        $resultados['total_alumnos'] = $count['total'];
        
        // Si no hay alumnos, insertar datos de ejemplo
        if ($count['total'] == 0) {
            $alumnos_ejemplo = array(
                101 => 'JUAN CARLOS PÉREZ GONZÁLEZ',
                102 => 'MARÍA FERNANDA RODRÍGUEZ LÓPEZ',
                103 => 'CARLOS ANDRÉS MARTÍNEZ RUIZ',
                104 => 'ANA SOFÍA GARCÍA HERRERA',
                105 => 'LUIS MIGUEL TORRES VARGAS',
                106 => 'PAOLA ANDREA JIMÉNEZ CASTRO',
                107 => 'DIEGO ALEJANDRO MORALES CRUZ',
                108 => 'NATALIA ISABEL ROMERO VEGA',
                109 => 'ANDRÉS FELIPE GUTIÉRREZ SOTO',
                110 => 'JESSICA PAOLA MENDOZA RÍOS'
            );
            
            $insertados = 0;
            foreach ($alumnos_ejemplo as $codigo => $nombre) {
                $stmt = $conexion->prepare("INSERT INTO alumnos (codigo, nombres) VALUES (?, ?)");
                $stmt->bind_param("is", $codigo, $nombre);
                if ($stmt->execute()) {
                    $insertados++;
                }
            }
            
            if ($insertados > 0) {
                $acciones[] = "$insertados alumnos de ejemplo insertados";
                $resultados['total_alumnos'] = $insertados;
            }
        }
    }
    
    // Verificar datos en alucura25
    if ($resultados['tabla_alucura25'] && $resultados['total_alumnos'] > 0) {
        $sql = "SELECT COUNT(*) as total FROM alucura25";
        $resultado = $conexion->query($sql);
        $count = $resultado->fetch_assoc();
        $resultados['total_alucura25'] = $count['total'];
        
        // Si no hay datos en alucura25, insertar referencias
        if ($count['total'] == 0) {
            $sql = "INSERT INTO alucura25 (codigo, curso) SELECT codigo, '210A' FROM alumnos";
            if ($conexion->query($sql)) {
                $insertados = $conexion->affected_rows;
                $acciones[] = "$insertados registros insertados en alucura25";
                $resultados['total_alucura25'] = $insertados;
            }
        }
    }
    
    // Resultado final
    $respuesta = array(
        'success' => empty($errores),
        'message' => empty($errores) ? 'Verificación completada exitosamente' : 'Se encontraron errores',
        'resultados' => $resultados,
        'acciones' => $acciones,
        'errores' => $errores,
        'timestamp' => date('Y-m-d H:i:s')
    );
    
    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    $respuesta = array(
        'success' => false,
        'message' => 'Error en verificación: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    );
    
    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}
?>