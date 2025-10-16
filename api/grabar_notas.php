<?php
/**
 * SYSCOLEGIOS - API para grabar notas
 * Endpoint AJAX para guardar calificaciones de estudiantes
 */

header('Content-Type: application/json; charset=utf-8');

// Incluir configuración
require_once '../includes/config.php';

// Verificar método de petición
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo generarRespuestaJSON(false, 'Método no permitido');
    exit;
}

try {
    // Obtener datos del POST
    $notasJSON = $_POST['notas'] ?? '';
    $fecha = $_POST['fecha'] ?? date('Y-m-d');
    $curso = $_POST['curso'] ?? '210A';
    $totalColumnas = intval($_POST['total_columnas'] ?? 2);
    
    // Validar datos
    if (empty($notasJSON)) {
        throw new Exception('No se recibieron datos de notas');
    }
    
    // Decodificar JSON
    $notasData = json_decode($notasJSON, true);
    if ($notasData === null) {
        throw new Exception('Error al decodificar datos JSON');
    }
    
    // Validar fecha
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        throw new Exception('Formato de fecha inválido');
    }
    
    // Obtener conexión
    $conexion = obtenerConexion();
    if (!$conexion) {
        throw new Exception('Error de conexión a la base de datos');
    }
    
    // Iniciar transacción
    $conexion->begin_transaction();
    
    $procesados = 0;
    $errores = array();
    
    foreach ($notasData as $codigo => $notas) {
        try {
            // Validar código de alumno
            if (empty($codigo)) {
                throw new Exception("Código de alumno vacío: $codigo");
            }
            
            // Verificar si el alumno existe
            $stmtVerificar = $conexion->prepare("SELECT codigo FROM alumnos WHERE codigo = ?");
            $stmtVerificar->bind_param("s", $codigo);
            $stmtVerificar->execute();
            $resultado = $stmtVerificar->get_result();
            
            if ($resultado->num_rows === 0) {
                throw new Exception("El alumno con código $codigo no existe");
            }
            
            // Obtener el máximo número de columnas actual
            $maxColumnas = obtenerMaximoNumeroColumnasNotas();
            
            // Usar INSERT ... ON DUPLICATE KEY UPDATE para manejar actualizaciones
            $campos = array('codigo', 'curso', 'fecha_ingreso');
            $placeholders = array('?', '?', '?');
            $tipos = "sss";
            $valores = array($codigo, $curso, $fecha);
            
            // Calcular promedio y contar notas
            $sumaNotas = 0;
            $cantidadNotas = 0;
            $actualizaciones = array();
            
            // Agregar solo las columnas de notas que tienen valores
            for ($i = 1; $i <= $maxColumnas; $i++) {
                if (isset($notas[$i]) && $notas[$i] !== '' && $notas[$i] !== null) {
                    $valorNota = floatval($notas[$i]);
                    $campos[] = "nota$i";
                    $placeholders[] = "?";
                    $tipos .= "d";
                    $valores[] = $valorNota;
                    $actualizaciones[] = "nota$i = VALUES(nota$i)";
                    
                    // Sumar para promedio
                    $sumaNotas += $valorNota;
                    $cantidadNotas++;
                }
            }
            
            // Calcular promedio (dividir entre total de columnas disponibles)
            $promedio = 0;
            if ($cantidadNotas > 0) {
                $promedio = $sumaNotas / $maxColumnas; // Dividir entre total de columnas, no solo las ingresadas
            }
            
            // NO agregar promedio a notasa25 - solo va en alucura25
            
            // Si no hay notas que actualizar, continuar con el siguiente alumno
            if (empty($actualizaciones)) {
                continue;
            }
            
            $sql = "INSERT INTO notasa25 (" . implode(", ", $campos) . ") VALUES (" . implode(", ", $placeholders) . ")";
            $sql .= " ON DUPLICATE KEY UPDATE " . implode(", ", $actualizaciones);
            
            $stmt = $conexion->prepare($sql);
            if (!$stmt) {
                throw new Exception("Error preparando consulta: " . $conexion->error);
            }
            
            $stmt->bind_param($tipos, ...$valores);
            
            if (!$stmt->execute()) {
                throw new Exception("Error al guardar notas: " . $stmt->error);
            }
            
            $procesados++;
            
            // Guardar/actualizar promedio en tabla alucura25 (responsabilidad principal)
            try {
                // Primero verificar si existe el registro en alucura25
                $stmtVerificarAlucura = $conexion->prepare("SELECT codigo FROM alucura25 WHERE codigo = ? AND curso = ?");
                $stmtVerificarAlucura->bind_param("ss", $codigo, $curso);
                $stmtVerificarAlucura->execute();
                $resultadoAlucura = $stmtVerificarAlucura->get_result();
                
                if ($resultadoAlucura->num_rows > 0) {
                    // Actualizar registro existente
                    $stmtActualizarAlucura = $conexion->prepare("UPDATE alucura25 SET promedio = ? WHERE codigo = ? AND curso = ?");
                    $stmtActualizarAlucura->bind_param("dss", $promedio, $codigo, $curso);
                    
                    if (!$stmtActualizarAlucura->execute()) {
                        error_log("Error actualizando promedio en alucura25 para alumno $codigo: " . $stmtActualizarAlucura->error);
                    }
                } else {
                    // Crear nuevo registro en alucura25 si no existe
                    $stmtInsertarAlucura = $conexion->prepare("INSERT INTO alucura25 (codcolegio, curso, codigo, puesto, puestocol, promedio) VALUES ('00026011', ?, ?, 0, '', ?)");
                    $stmtInsertarAlucura->bind_param("ssd", $curso, $codigo, $promedio);
                    
                    if (!$stmtInsertarAlucura->execute()) {
                        error_log("Error insertando promedio en alucura25 para alumno $codigo: " . $stmtInsertarAlucura->error);
                    }
                }
            } catch (Exception $e) {
                // Log del error pero no interrumpir el proceso
                error_log("Error gestionando promedio en alucura25 para alumno $codigo: " . $e->getMessage());
            }
            
        } catch (Exception $e) {
            $errores[] = "Alumno $codigo: " . $e->getMessage();
            continue;
        }
    }
    
    if (empty($errores)) {
        // Confirmar transacción
        $conexion->commit();
        
        // Obtener notas actualizadas
        $notasActualizadas = obtenerNotasGuardadas($curso, $fecha);
        
        echo generarRespuestaJSON(true, "Se procesaron $procesados registros exitosamente", array(
            'procesados' => $procesados,
            'notas' => $notasActualizadas
        ));
        
    } else {
        // Revertir transacción
        $conexion->rollback();
        
        $mensaje = "Se encontraron errores:\n" . implode("\n", $errores);
        if ($procesados > 0) {
            $mensaje = "Se procesaron $procesados registros, pero hubo errores:\n" . implode("\n", $errores);
        }
        
        echo generarRespuestaJSON(false, $mensaje, array(
            'procesados' => $procesados,
            'errores' => $errores
        ));
    }
    
} catch (Exception $e) {
    // Revertir transacción si está activa
    if (isset($conexion) && $conexion instanceof mysqli) {
        $conexion->rollback();
    }
    
    // Registrar error
    registrarLog("Error en grabar_notas.php: " . $e->getMessage(), 'ERROR');
    
    echo generarRespuestaJSON(false, 'Error interno del servidor: ' . $e->getMessage());
}
?>