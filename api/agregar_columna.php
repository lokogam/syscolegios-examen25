<?php
/**
 * SYSCOLEGIOS - API para agregar nueva columna de notas
 * Endpoint AJAX para crear nuevas columnas dinámicamente
 */

header('Content-Type: application/json; charset=utf-8');

// Incluir configuración
require_once '../includes/config.php';

// Constante para límite máximo de columnas
define('LIMITE_MAXIMO_COLUMNAS', 25);

// Verificar método de petición
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo generarRespuestaJSON(false, 'Método no permitido');
    exit;
}

try {
    // Obtener el número actual máximo de columnas
    $columnasActuales = obtenerMaximoNumeroColumnasNotas();
    
    // Validación de límite máximo
    if ($columnasActuales >= LIMITE_MAXIMO_COLUMNAS) {
        echo generarRespuestaJSON(false, 
            "Límite máximo alcanzado: No se pueden agregar más de " . LIMITE_MAXIMO_COLUMNAS . " columnas. " .
            "Actualmente tienes {$columnasActuales} columnas. " .
            "Este límite garantiza el rendimiento y usabilidad del sistema.", 
            array(
                'limite_alcanzado' => true,
                'limite_maximo' => LIMITE_MAXIMO_COLUMNAS,
                'columnas_actuales' => $columnasActuales
            )
        );
        exit;
    }
    
    // Validación adicional desde el frontend
    $limiteFromFrontend = isset($_POST['limite_maximo']) ? intval($_POST['limite_maximo']) : LIMITE_MAXIMO_COLUMNAS;
    $columnasFromFrontend = isset($_POST['columnas_actuales']) ? intval($_POST['columnas_actuales']) : $columnasActuales;
    
    if ($columnasFromFrontend >= $limiteFromFrontend) {
        echo generarRespuestaJSON(false, 
            "Validación cruzada: El frontend reporta {$columnasFromFrontend} columnas, " .
            "que excede el límite de {$limiteFromFrontend}",
            array(
                'validacion_cruzada_fallida' => true,
                'columnas_frontend' => $columnasFromFrontend,
                'columnas_backend' => $columnasActuales
            )
        );
        exit;
    }
    
    $nuevaColumna = $columnasActuales + 1;
    
    // Agregar la nueva columna
    $resultado = agregarNuevaColumnaNota($nuevaColumna);
    
    if ($resultado) {
        // Obtener el nuevo número de columnas
        $nuevoTotal = obtenerMaximoNumeroColumnasNotas();
        
        // Verificar una vez más que no excedimos el límite
        if ($nuevoTotal > LIMITE_MAXIMO_COLUMNAS) {
            // Esto no debería pasar, pero por seguridad...
            registrarLog("ADVERTENCIA: Se excedió el límite máximo de columnas. Total: {$nuevoTotal}", 'WARNING');
        }
        
        echo generarRespuestaJSON(true, "Nueva columna agregada: nota{$nuevaColumna}", array(
            'columna_anterior' => $columnasActuales,
            'nueva_columna' => $nuevaColumna,
            'total_columnas' => $nuevoTotal,
            'limite_maximo' => LIMITE_MAXIMO_COLUMNAS,
            'columnas_restantes' => LIMITE_MAXIMO_COLUMNAS - $nuevoTotal,
            'cerca_del_limite' => ($nuevoTotal >= LIMITE_MAXIMO_COLUMNAS - 2),
            'limite_alcanzado' => ($nuevoTotal >= LIMITE_MAXIMO_COLUMNAS)
        ));
    } else {
        echo generarRespuestaJSON(false, 'Error al agregar nueva columna en la base de datos');
    }
    
} catch (Exception $e) {
    // Registrar error
    registrarLog("Error en agregar_columna.php: " . $e->getMessage(), 'ERROR');
    
    echo generarRespuestaJSON(false, 'Error interno del servidor: ' . $e->getMessage());
}
?>