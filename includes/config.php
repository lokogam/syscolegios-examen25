<?php
/**
 * SYSCOLEGIOS - Configuración de Base de Datos
 * Archivo de configuración y utilidades para conexión a la base de datos
 */

// Configuración de la base de datos
define('DB_HOST', 'db');
define('DB_USER', 'user');
define('DB_PASS', 'password');
define('DB_NAME', 'examen25');

// Configuración de caracteres
define('DB_CHARSET', 'utf8mb4');

// Configuración de errores
error_reporting(E_ALL);
ini_set('display_errors', 1);

/**
 * Obtener conexión a la base de datos
 * @return mysqli|false Conexión a la base de datos o false en caso de error
 */
function obtenerConexion() {
    static $conexion = null;
    
    if ($conexion === null) {
        try {
            $conexion = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            
            if ($conexion->connect_error) {
                throw new Exception("Error de conexión: " . $conexion->connect_error);
            }
            
            // Configurar charset
            $conexion->set_charset(DB_CHARSET);
            
        } catch (Exception $e) {
            error_log("Error de conexión a la base de datos: " . $e->getMessage());
            return false;
        }
    }
    
    return $conexion;
}

/**
 * Ejecutar una consulta preparada
 * @param string $sql Consulta SQL con placeholders
 * @param string $tipos Tipos de datos para bind_param
 * @param array $valores Valores para los placeholders
 * @return array|false Resultado de la consulta o false en caso de error
 */
function ejecutarConsultaPreparada($sql, $tipos = '', $valores = array()) {
    $conexion = obtenerConexion();
    if (!$conexion) {
        return false;
    }
    
    try {
        $stmt = $conexion->prepare($sql);
        if (!$stmt) {
            throw new Exception("Error preparando consulta: " . $conexion->error);
        }
        
        if (!empty($tipos) && !empty($valores)) {
            $stmt->bind_param($tipos, ...$valores);
        }
        
        if (!$stmt->execute()) {
            throw new Exception("Error ejecutando consulta: " . $stmt->error);
        }
        
        $resultado = $stmt->get_result();
        if ($resultado) {
            return $resultado->fetch_all(MYSQLI_ASSOC);
        }
        
        return true; // Para consultas INSERT, UPDATE, DELETE
        
    } catch (Exception $e) {
        error_log("Error en consulta preparada: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtener datos de alumnos de la tabla alumnos
 * @return array Array con datos de alumnos
 */
function obtenerDatosAlumnos() {
    $sql = "SELECT codigo, nombres FROM alumnos ORDER BY codigo";
    $resultado = ejecutarConsultaPreparada($sql);
    
    if ($resultado === false) {
        error_log("ERROR: No se pudieron obtener datos de alumnos - consulta falló");
        return array(
            'alumnos' => array(),
            'codigos' => array()
        );
    }
    
    $alumnos = array();
    $codigos = array();
    
    foreach ($resultado as $fila) {
        $alumnos[$fila['codigo']] = $fila['nombres'];
        $codigos[] = $fila['codigo'];
    }
    
    // Log para debugging
    error_log("INFO: Obtenidos " . count($alumnos) . " alumnos de la base de datos");
    
    return array(
        'alumnos' => $alumnos,
        'codigos' => $codigos
    );
}

/**
 * Obtener número de columnas de notas disponibles en la tabla
 * @return int Número de columnas de notas
 */
function obtenerNumeroColumnasNotas() {
    return obtenerMaximoNumeroColumnasNotas();
}

/**
 * Obtener notas guardadas de la tabla notasa25
 * @param string $curso Código del curso
 * @param string $fecha Fecha de las notas (opcional)
 * @return array Array con notas guardadas
 */
function obtenerNotasGuardadas($curso = '210A', $fecha = null) {
    // Obtener número dinámico de columnas
    $maxColumnas = obtenerNumeroColumnasNotas();
    
    // Construir consulta dinámicamente
    $columnasSelect = "codigo";
    for ($i = 1; $i <= $maxColumnas; $i++) {
        $columnasSelect .= ", nota$i";
    }
    
    $sql = "SELECT $columnasSelect FROM notasa25 WHERE curso = ?";
    $tipos = 's';
    $valores = array($curso);
    
    if ($fecha !== null) {
        $sql .= " AND fecha_ingreso = ?";
        $tipos .= 's';
        $valores[] = $fecha;
    }
    
    $resultado = ejecutarConsultaPreparada($sql, $tipos, $valores);
    
    if ($resultado === false) {
        return array();
    }
    
    $notas = array();
    
    foreach ($resultado as $fila) {
        $codigo = $fila['codigo'];
        $notas[$codigo] = array();
        
        for ($i = 1; $i <= $maxColumnas; $i++) {
            if (!empty($fila["nota$i"])) {
                $notas[$codigo][$i] = $fila["nota$i"];
            }
        }
    }
    
    return $notas;
}

/**
 * Verificar estructura de la base de datos
 * @return array Resultado de la verificación
 */
function verificarEstructuraBD() {
    // Inicializar resultados con valores por defecto
    $resultados = array(
        'tabla_alumnos' => false,
        'tabla_notasa25' => false,
        'columnas_notasa25' => array(),
        'tiene_fecha_ingreso' => false
    );
    
    $conexion = obtenerConexion();
    if (!$conexion) {
        error_log("Error: No se pudo conectar a la base de datos en verificarEstructuraBD()");
        return $resultados; // Retornar array con valores por defecto
    }
    
    try {
        // Verificar tabla alumnos
        $sql = "SHOW TABLES LIKE 'alumnos'";
        $resultado = $conexion->query($sql);
        $resultados['tabla_alumnos'] = $resultado && $resultado->num_rows > 0;
        
        // Verificar tabla notasa25
        $sql = "SHOW TABLES LIKE 'notasa25'";
        $resultado = $conexion->query($sql);
        $resultados['tabla_notasa25'] = $resultado && $resultado->num_rows > 0;
        
        // Verificar estructura de notasa25 si existe
        if ($resultados['tabla_notasa25']) {
            $sql = "DESCRIBE notasa25";
            $resultado = $conexion->query($sql);
            
            if ($resultado) {
                $columnas = array();
                while ($fila = $resultado->fetch_assoc()) {
                    $columnas[] = $fila['Field'];
                }
                $resultados['columnas_notasa25'] = $columnas;
                $resultados['tiene_fecha_ingreso'] = in_array('fecha_ingreso', $columnas);
            }
        }
        
    } catch (Exception $e) {
        error_log("Error en verificarEstructuraBD(): " . $e->getMessage());
    }
    
    return $resultados;
}

/**
 * Crear estructura de base de datos si no existe
 * @return bool True si se creó exitosamente, false en caso contrario
 */
function crearEstructuraBD() {
    $conexion = obtenerConexion();
    if (!$conexion) {
        return false;
    }
    
    try {
        // Crear tabla alumnos si no existe
        $sql = "CREATE TABLE IF NOT EXISTS alumnos (
            codigo INT PRIMARY KEY,
            nombres VARCHAR(255) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        if (!$conexion->query($sql)) {
            throw new Exception("Error creando tabla alumnos: " . $conexion->error);
        }
        
        // Crear tabla notasa25 si no existe
        $sql = "CREATE TABLE IF NOT EXISTS notasa25 (
            codigo VARCHAR(20) NOT NULL,
            curso VARCHAR(20) NOT NULL DEFAULT '210A',
            nota1 DECIMAL(3,1) NULL DEFAULT NULL,
            nota2 DECIMAL(3,1) NULL DEFAULT NULL,
            nota3 DECIMAL(3,1) NULL DEFAULT NULL,
            nota4 DECIMAL(3,1) NULL DEFAULT NULL,
            nota5 DECIMAL(3,1) NULL DEFAULT NULL,
            nota6 DECIMAL(3,1) NULL DEFAULT NULL,
            nota7 DECIMAL(3,1) NULL DEFAULT NULL,
            fecha_ingreso DATE NOT NULL DEFAULT (CURRENT_DATE),
            PRIMARY KEY (codigo, curso, fecha_ingreso)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        if (!$conexion->query($sql)) {
            throw new Exception("Error creando tabla notasa25: " . $conexion->error);
        }
        
        return true;
        
    } catch (Exception $e) {
        error_log("Error creando estructura BD: " . $e->getMessage());
        return false;
    }
}

/**
 * Migrar tabla notasa25 a nueva estructura si es necesario
 * @return bool True si se migró exitosamente, false en caso contrario
 */
function migrarTablaNota25() {
    $conexion = obtenerConexion();
    if (!$conexion) {
        return false;
    }
    
    try {
        // Verificar si necesita migración (checar si tiene id autoincrement)
        $sql = "SHOW COLUMNS FROM notasa25 WHERE Field = 'id' AND Extra = 'auto_increment'";
        $resultado = $conexion->query($sql);
        
        if ($resultado && $resultado->num_rows > 0) {
            // Necesita migración
            error_log("Migrando tabla notasa25 a nueva estructura...");
            
            // Crear tabla temporal con nueva estructura
            $sql = "CREATE TABLE notasa25_temp (
                codigo VARCHAR(20) NOT NULL,
                curso VARCHAR(20) NOT NULL DEFAULT '210A',
                nota1 DECIMAL(3,1) NULL DEFAULT NULL,
                nota2 DECIMAL(3,1) NULL DEFAULT NULL,
                nota3 DECIMAL(3,1) NULL DEFAULT NULL,
                nota4 DECIMAL(3,1) NULL DEFAULT NULL,
                nota5 DECIMAL(3,1) NULL DEFAULT NULL,
                nota6 DECIMAL(3,1) NULL DEFAULT NULL,
                nota7 DECIMAL(3,1) NULL DEFAULT NULL,
                promedio DECIMAL(3,1) NULL DEFAULT NULL,
                fecha_ingreso DATE NOT NULL DEFAULT (CURRENT_DATE),
                PRIMARY KEY (codigo, curso, fecha_ingreso)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            
            if (!$conexion->query($sql)) {
                throw new Exception("Error creando tabla temporal: " . $conexion->error);
            }
            
            // Copiar datos existentes
            $sql = "INSERT INTO notasa25_temp (codigo, curso, nota1, nota2, nota3, nota4, nota5, nota6, nota7, promedio, fecha_ingreso)
                    SELECT codigo, curso, nota1, nota2, nota3, nota4, nota5, nota6, nota7, promedio, 
                           COALESCE(fecha_ingreso, CURRENT_DATE) as fecha_ingreso
                    FROM notasa25
                    ON DUPLICATE KEY UPDATE
                    nota1 = VALUES(nota1), nota2 = VALUES(nota2), nota3 = VALUES(nota3),
                    nota4 = VALUES(nota4), nota5 = VALUES(nota5), nota6 = VALUES(nota6), nota7 = VALUES(nota7)";
            
            if (!$conexion->query($sql)) {
                throw new Exception("Error copiando datos: " . $conexion->error);
            }
            
            // Hacer backup de tabla original
            $sql = "RENAME TABLE notasa25 TO notasa25_backup_" . date('YmdHis');
            if (!$conexion->query($sql)) {
                throw new Exception("Error haciendo backup: " . $conexion->error);
            }
            
            // Renombrar tabla temporal
            $sql = "RENAME TABLE notasa25_temp TO notasa25";
            if (!$conexion->query($sql)) {
                throw new Exception("Error renombrando tabla: " . $conexion->error);
            }
            
            error_log("Migración de tabla notasa25 completada exitosamente");
            return true;
        }
        
        return true; // No necesita migración
        
    } catch (Exception $e) {
        error_log("Error en migración de tabla notasa25: " . $e->getMessage());
        
        // Limpiar tabla temporal si existe
        $conexion->query("DROP TABLE IF EXISTS notasa25_temp");
        
        return false;
    }
}

/**
 * Agregar columna fecha_ingreso si no existe
 * @return bool True si se agregó exitosamente o ya existe, false en caso contrario
 */
function agregarColumnaFechaIngreso() {
    $conexion = obtenerConexion();
    if (!$conexion) {
        return false;
    }
    
    try {
        // Verificar si la columna ya existe
        $sql = "SHOW COLUMNS FROM notasa25 LIKE 'fecha_ingreso'";
        $resultado = $conexion->query($sql);
        
        if ($resultado && $resultado->num_rows > 0) {
            return true; // La columna ya existe
        }
        
        // Agregar la columna
        $sql = "ALTER TABLE notasa25 ADD COLUMN fecha_ingreso DATE NOT NULL DEFAULT (CURRENT_DATE)";
        
        if (!$conexion->query($sql)) {
            throw new Exception("Error agregando columna fecha_ingreso: " . $conexion->error);
        }
        
        return true;
        
    } catch (Exception $e) {
        error_log("Error agregando columna fecha_ingreso: " . $e->getMessage());
        return false;
    }
}

/**
 * Función de utilidad para logging
 * @param string $mensaje Mensaje a registrar
 * @param string $nivel Nivel del log (INFO, WARNING, ERROR)
 */
function registrarLog($mensaje, $nivel = 'INFO') {
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] [$nivel] $mensaje" . PHP_EOL;
    error_log($logEntry, 3, 'logs/app.log');
}

/**
 * Agregar nueva columna de nota a la tabla notasa25
 * @param int $numeroColumna Número de la nueva columna (8, 9, 10, etc.)
 * @return bool True si se agregó exitosamente, false en caso contrario
 */
function agregarNuevaColumnaNota($numeroColumna) {
    $conexion = obtenerConexion();
    if (!$conexion) {
        return false;
    }
    
    try {
        // Verificar si la columna ya existe
        $sql = "SHOW COLUMNS FROM notasa25 LIKE 'nota$numeroColumna'";
        $resultado = $conexion->query($sql);
        
        if ($resultado && $resultado->num_rows > 0) {
            return true; // La columna ya existe
        }
        
        // Agregar la nueva columna
        $sql = "ALTER TABLE notasa25 ADD COLUMN nota$numeroColumna FLOAT NULL DEFAULT NULL AFTER " . 
               ($numeroColumna > 1 ? "nota" . ($numeroColumna - 1) : "curso");
        
        if (!$conexion->query($sql)) {
            error_log("Error agregando columna nota$numeroColumna: " . $conexion->error);
            return false;
        }
        
        error_log("INFO: Columna nota$numeroColumna agregada exitosamente");
        return true;
        
    } catch (Exception $e) {
        error_log("Error en agregarNuevaColumnaNota($numeroColumna): " . $e->getMessage());
        return false;
    }
}

/**
 * Obtener el número máximo de columnas de notas en la tabla
 * @return int Número máximo de columnas de notas
 */
function obtenerMaximoNumeroColumnasNotas() {
    $conexion = obtenerConexion();
    if (!$conexion) {
        return 7; // Valor por defecto
    }
    
    try {
        $sql = "SHOW COLUMNS FROM notasa25 LIKE 'nota%'";
        $resultado = $conexion->query($sql);
        
        if (!$resultado) {
            return 7;
        }
        
        $maxNumero = 0;
        while ($fila = $resultado->fetch_assoc()) {
            if (preg_match('/^nota(\d+)$/', $fila['Field'], $matches)) {
                $numero = intval($matches[1]);
                if ($numero > $maxNumero) {
                    $maxNumero = $numero;
                }
            }
        }
        
        return $maxNumero > 0 ? $maxNumero : 7;
        
    } catch (Exception $e) {
        error_log("Error obteniendo máximo número de columnas: " . $e->getMessage());
        return 7;
    }
}

/**
 * Función para generar respuesta JSON
 * @param bool $success Indica si la operación fue exitosa
 * @param string $message Mensaje descriptivo
 * @param array $data Datos adicionales (opcional)
 * @return string JSON string
 */
function generarRespuestaJSON($success, $message, $data = null) {
    $respuesta = array(
        'success' => $success,
        'message' => $message,
        'timestamp' => date('Y-m-d H:i:s')
    );
    
    if ($data !== null) {
        $respuesta['data'] = $data;
    }
    
    return json_encode($respuesta, JSON_UNESCAPED_UNICODE);
}

// Verificar y crear estructura si es necesario al incluir este archivo
if (!defined('SKIP_STRUCTURE_CHECK')) {
    $verificacion = verificarEstructuraBD();
    
    // Solo proceder si la verificación fue exitosa y retornó un array válido
    if (is_array($verificacion)) {
        $tabla_alumnos_existe = isset($verificacion['tabla_alumnos']) && $verificacion['tabla_alumnos'];
        $tabla_notasa25_existe = isset($verificacion['tabla_notasa25']) && $verificacion['tabla_notasa25'];
        
        if (!$tabla_alumnos_existe || !$tabla_notasa25_existe) {
            crearEstructuraBD();
        }
        
        // Migrar tabla si es necesario
        if ($tabla_notasa25_existe) {
            migrarTablaNota25();
        }
        
        if (isset($verificacion['tiene_fecha_ingreso']) && !$verificacion['tiene_fecha_ingreso']) {
            agregarColumnaFechaIngreso();
        }
    } else {
        // Si la verificación falló, intentar crear la estructura básica
        error_log("Error en verificación de BD, intentando crear estructura básica");
        crearEstructuraBD();
    }
}
?>