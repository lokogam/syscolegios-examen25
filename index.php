<?php
/**
 * SYSCOLEGIOS - Examen de Prueba
 * Sistema de Calificaciones para Aspirantes a Programador
 * Año Lectivo 2025
 */

// Incluir configuración
require_once 'includes/config.php';

// Definir constantes del sistema
define('CURSO_ACTUAL', '210A');
define('ANIO_LECTIVO', '2025');

// Frases motivacionales
$frases = [
    'Esperamos que pueda suceder cualquier cosa, y nunca estamos prevenidos para nada. Sophie Soynonov',
    'El pasado es como una lámpara colocada a la entrada del porvenir. Félicité Robert de Lamennais',
    'Valor es lo que se necesita para levantarse y hablar, pero también es lo que se requiere para sentarse y escuchar.',
    'Si no sueltas el pasado, ¿con qué mano agarras el futuro?'
];

// Configuración de paginación
$alumnosPorPagina = 50; // Número de alumnos por página
$paginaActual = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;

// Obtener datos
$datosAlumnos = obtenerDatosAlumnos();
$todosLosAlumnos = isset($datosAlumnos['alumnos']) ? $datosAlumnos['alumnos'] : array();
$todosLosCodigos = isset($datosAlumnos['codigos']) ? $datosAlumnos['codigos'] : array();

// Calcular paginación
$totalAlumnos = count($todosLosAlumnos);
$totalPaginas = ceil($totalAlumnos / $alumnosPorPagina);
$paginaActual = min($paginaActual, $totalPaginas); // No exceder el total de páginas

// Calcular índices para la página actual
$indiceInicio = ($paginaActual - 1) * $alumnosPorPagina;
$indiceFin = min($indiceInicio + $alumnosPorPagina, $totalAlumnos);

// Obtener alumnos para la página actual
$codigosPagina = array_slice($todosLosCodigos, $indiceInicio, $alumnosPorPagina);
$alumnos = array();
foreach ($codigosPagina as $codigo) {
    $alumnos[$codigo] = $todosLosAlumnos[$codigo];
}
$codigosAlumnos = $codigosPagina;

$notas = obtenerNotasGuardadas();
$numeroColumnasNotas = obtenerNumeroColumnasNotas(); // Obtener número dinámico de columnas
$fraseAleatoria = $frases[array_rand($frases)];

// Verificar que tenemos datos válidos
if (empty($alumnos)) {
    error_log("ADVERTENCIA: No se encontraron datos de alumnos");
}
if (empty($codigosAlumnos)) {
    error_log("ADVERTENCIA: No se encontraron códigos de alumnos");
}

// Información de debug si está habilitada
$debug = null;
if (isset($_GET['debug'])) {
    $debug = array(
        'total_alumnos' => is_array($alumnos) ? count($alumnos) : 0,
        'total_notas' => is_array($notas) ? count($notas) : 0,
        'curso' => CURSO_ACTUAL,
        'anio' => ANIO_LECTIVO,
        'fecha_sistema' => date('Y-m-d H:i:s'),
        'php_version' => phpversion(),
        'memoria_uso' => memory_get_usage(true) / 1024 / 1024 . ' MB',
        'datos_alumnos_originales' => $datosAlumnos,
        'alumnos_procesados' => $alumnos,
        'codigos_procesados' => $codigosAlumnos
    );
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SYSCOLEGIOS - Examen de Prueba</title>
    
    <!-- CSS Externo -->
    <link rel="stylesheet" href="assets/css/styles.css">
    
    <!-- jQuery UI CSS -->
    <link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    
    <!-- jQuery y jQuery UI -->
    <script src="https://code.jquery.com/jquery-1.12.4.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
</head>

<body>
    <div id="principal">
        <h1>COLEGIO DE PRUEBA SYSCOLEGIOS</h1>
        
        <marquee behavior="scroll" direction="left">
            <?php echo htmlspecialchars($fraseAleatoria) . ' - ' . date('Y-m-d'); ?>
        </marquee>
        
        <h2>PLANILLA DE INGRESO DE CALIFICACIONES</h2>
        
        <!-- Información del sistema -->
        <div style="text-align: center; margin: 20px 0;">
            <p><strong>Curso:</strong> <?php echo CURSO_ACTUAL; ?> | 
               <strong>Total Alumnos:</strong> <?php echo $totalAlumnos; ?> | 
               <strong>Página:</strong> <?php echo $paginaActual; ?> de <?php echo $totalPaginas; ?> |
               <strong>Mostrando:</strong> <?php echo ($indiceInicio + 1); ?>-<?php echo $indiceFin; ?> | 
               <strong>Fecha:</strong> <input type="text" id="fecha" readonly="readonly" size="10" class="fecha" /></p>
        </div>
        
        <!-- Mensajes de sistema -->
        <div id="mensaje-error" class="mensaje-error"></div>
        <div id="mensaje-exito" class="mensaje-exito"></div>
        
        <?php if (empty($alumnos)): ?>
        <!-- Mensaje de error si no hay alumnos -->
        <div class="alert alert-warning" style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; margin: 20px 0; border-radius: 5px;">
            <h4>⚠️ No se encontraron datos de alumnos</h4>
            <p>Posibles causas:</p>
            <ul>
                <li>La base de datos no está conectada</li>
                <li>La tabla 'alumnos' está vacía</li>
                <li>Error en la configuración de la base de datos</li>
            </ul>
            <p><strong>Soluciones:</strong></p>
            <ul>
                <li><a href="diagnostico_bd.php" target="_blank">🔍 Ejecutar diagnóstico de BD</a></li>
                <li><a href="utils/verificar_estructura.php" target="_blank">🔧 Verificar estructura de BD</a></li>
            </ul>
        </div>
        <?php endif; ?>
        
        <hr />
        
        <!-- Controles de Paginación -->
        <?php if ($totalPaginas > 1): ?>
        <div class="paginacion" style="text-align: center; margin: 20px 0; background: #f8f9fa; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6;">
            <div style="margin-bottom: 10px;">
                <strong>📄 Navegación de Páginas</strong>
            </div>
            
            <div class="controles-paginacion" style="display: flex; justify-content: center; align-items: center; flex-wrap: wrap; gap: 10px;">
                <!-- Botón Primera Página -->
                <?php if ($paginaActual > 1): ?>
                    <a href="?pagina=1" class="btn-paginacion" style="background: #007bff; color: white; padding: 8px 12px; text-decoration: none; border-radius: 4px; font-size: 12px;">
                        ⏮️ Primera
                    </a>
                    <a href="?pagina=<?php echo $paginaActual - 1; ?>" class="btn-paginacion" style="background: #28a745; color: white; padding: 8px 12px; text-decoration: none; border-radius: 4px; font-size: 12px;">
                        ◀️ Anterior
                    </a>
                <?php endif; ?>
                
                <!-- Selector de Página -->
                <div style="margin: 0 10px;">
                    <span style="margin-right: 5px;">Página:</span>
                    <select id="selectorPagina" onchange="irAPagina(this.value)" style="padding: 5px; border-radius: 4px; border: 1px solid #ccc;">
                        <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo ($i == $paginaActual) ? 'selected' : ''; ?>>
                                <?php echo $i; ?> (<?php echo (($i-1) * $alumnosPorPagina + 1); ?>-<?php echo min($i * $alumnosPorPagina, $totalAlumnos); ?>)
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <!-- Botón Última Página -->
                <?php if ($paginaActual < $totalPaginas): ?>
                    <a href="?pagina=<?php echo $paginaActual + 1; ?>" class="btn-paginacion" style="background: #28a745; color: white; padding: 8px 12px; text-decoration: none; border-radius: 4px; font-size: 12px;">
                        ▶️ Siguiente
                    </a>
                    <a href="?pagina=<?php echo $totalPaginas; ?>" class="btn-paginacion" style="background: #007bff; color: white; padding: 8px 12px; text-decoration: none; border-radius: 4px; font-size: 12px;">
                        Última ⏭️
                    </a>
                <?php endif; ?>
            </div>
            
            <!-- Información adicional -->
            <div style="margin-top: 10px; font-size: 11px; color: #666;">
                Alumnos por página: <?php echo $alumnosPorPagina; ?> | 
                Total: <?php echo $totalAlumnos; ?> alumnos en <?php echo $totalPaginas; ?> página(s)
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Controles -->
        <div style="text-align: center; margin: 20px 0;">
            <img src="/assets/images/SignoMas.svg" id="masCol" width="50" height="50" 
                 title="Adicionar Columna de Notas" alt="Agregar Columna" />
            <p><em>Haz clic en el botón + para agregar más columnas de notas</em></p>
            
            <!-- Información de límite de columnas -->
            <div style="background: #e3f2fd; padding: 10px; margin: 10px 0; border-radius: 5px; font-size: 12px; color: #1976d2;">
                <strong>📊 Límite de Columnas:</strong> 
                <span id="info-columnas"><?php echo $numeroColumnasNotas; ?> de 25 columnas utilizadas</span>
                <?php if ($numeroColumnasNotas >= 23): ?>
                    <span style="color: #f57c00; font-weight: bold;">⚠️ Cerca del límite máximo</span>
                <?php elseif ($numeroColumnasNotas >= 25): ?>
                    <span style="color: #d32f2f; font-weight: bold;">🚫 Límite máximo alcanzado</span>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Contenedor de la tabla -->
        <form id="Form1">
            <div id="contenedor">
                <!-- La tabla se genera dinámicamente con JavaScript -->
            </div>
        </form>
        
        <!-- Diálogo de mensajes jQuery UI -->
        <div id="mensaje" title="Mensaje SYSCOLEGIOS"></div>
        
        <hr />
        
        <!-- Botones de acción -->
        <div style="text-align: center; margin: 20px 0;">
            <input type="button" id="grabar" value="💾 Grabar Notas">
            <input type="button" id="regresar" value="⬅️ Regresar" onclick="window.history.go(-1);">
            <input type="button" id="limpiar" value="🗑️ Limpiar Todo">
        </div>
        
        <!-- Ayuda para navegación con teclado -->
        <div style="background: #f0f0f0; padding: 10px; margin: 20px 0; border-radius: 5px; font-size: 12px;">
            <strong>💡 Ayuda de Navegación:</strong>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 10px;">
                <div>
                    <strong>🏗️ Navegación en Tabla:</strong>
                    <ul style="margin: 5px 0; padding-left: 20px;">
                        <li><strong>Enter:</strong> Ir al siguiente campo</li>
                        <li><strong>Flechas:</strong> Navegar entre campos (↑↓←→)</li>
                        <li><strong>Notas válidas:</strong> Entre 1.0 y 5.0</li>
                    </ul>
                </div>
                <div>
                    <strong>📄 Navegación de Páginas:</strong>
                    <ul style="margin: 5px 0; padding-left: 20px;">
                        <li><strong>Ctrl + ←:</strong> Página anterior</li>
                        <li><strong>Ctrl + →:</strong> Página siguiente</li>
                        <li><strong>Ctrl + Home:</strong> Primera página</li>
                        <li><strong>Ctrl + End:</strong> Última página</li>
                    </ul>
                </div>
            </div>
            <div style="margin-top: 10px;">
                <strong>🎨 Colores de Rendimiento:</strong> 
                <span style="color: red; font-weight: bold;">■ Bajo (≤2.9)</span>, 
                <span style="color: orange; font-weight: bold;">■ Básico (≤3.9)</span>, 
                <span style="color: green; font-weight: bold;">■ Alto (≤4.5)</span>, 
                <span style="color: blue; font-weight: bold;">■ Superior (≤5.0)</span>
            </div>
        </div>
        
        <?php if ($debug): ?>
        <!-- Información de debug -->
        <div style="background: #ffffcc; padding: 10px; margin: 20px 0; border: 1px solid #ffcc00; border-radius: 5px; font-size: 11px;">
            <strong>🔧 Debug Info:</strong>
            <pre><?php echo json_encode($debug, JSON_PRETTY_PRINT); ?></pre>
        </div>
        <?php endif; ?>
        
        <hr />
        
        <!-- Footer -->
        <div style="text-align: center; font-size: 11px; color: #666; margin-top: 20px;">
            <p>SYSCOLEGIOS v2.0 - Sistema de Gestión de Calificaciones<br>
            Desarrollado para el Examen de Aspirantes a Programador 2025</p>
        </div>
    </div>

    <!-- JavaScript Externo -->
    <script src="assets/js/app.js?v=<?php echo time(); ?>"></script>
    
    <!-- Pasar datos de PHP a JavaScript -->
    <script>
        // Variables globales desde PHP
        var Alumnos = <?php echo json_encode($alumnos, JSON_UNESCAPED_UNICODE); ?>;
        var CodsAlum = <?php echo json_encode($codigosAlumnos); ?>;
        var Notas = <?php echo json_encode($notas); ?>;
        var TotalColumnasFromDB = <?php echo $numeroColumnasNotas; ?>; // Número dinámico de columnas desde BD
        
        // Configuración adicional
        var ConfigSistema = {
            curso: '<?php echo CURSO_ACTUAL; ?>',
            totalAlumnos: <?php echo $totalAlumnos; ?>,
            alumnosPorPagina: <?php echo $alumnosPorPagina; ?>,
            paginaActual: <?php echo $paginaActual; ?>,
            totalPaginas: <?php echo $totalPaginas; ?>,
            indiceInicio: <?php echo $indiceInicio; ?>,
            indiceFin: <?php echo $indiceFin; ?>,
            fechaActual: '<?php echo date('Y-m-d'); ?>',
            debugMode: <?php echo isset($_GET['debug']) ? 'true' : 'false'; ?>,
            limiteMaximoColumnas: 25
        };
        
        // Función para actualizar información de columnas
        function actualizarInfoColumnas() {
            const infoElement = document.getElementById('info-columnas');
            if (infoElement) {
                const restantes = ConfigSistema.limiteMaximoColumnas - TotalColumnasFromDB;
                let html = `${TotalColumnasFromDB} de ${ConfigSistema.limiteMaximoColumnas} columnas utilizadas`;
                
                if (TotalColumnasFromDB >= ConfigSistema.limiteMaximoColumnas) {
                    html += ' <span style="color: #d32f2f; font-weight: bold;">🚫 Límite máximo alcanzado</span>';
                } else if (TotalColumnasFromDB >= ConfigSistema.limiteMaximoColumnas - 2) {
                    html += ` <span style="color: #f57c00; font-weight: bold;">⚠️ ${restantes} columnas restantes</span>`;
                } else {
                    html += ` <span style="color: #388e3c; font-weight: bold;">✅ ${restantes} columnas disponibles</span>`;
                }
                
                infoElement.innerHTML = html;
            }
        }
        
        // Función para navegar a una página específica
        function irAPagina(numeroPagina) {
            if (numeroPagina >= 1 && numeroPagina <= ConfigSistema.totalPaginas) {
                window.location.href = '?pagina=' + numeroPagina;
            }
        }
        
        // Navegación con teclado para paginación
        document.addEventListener('keydown', function(e) {
            // Ctrl + Flecha Izquierda: Página anterior
            if (e.ctrlKey && e.key === 'ArrowLeft' && ConfigSistema.paginaActual > 1) {
                e.preventDefault();
                irAPagina(ConfigSistema.paginaActual - 1);
            }
            // Ctrl + Flecha Derecha: Página siguiente
            else if (e.ctrlKey && e.key === 'ArrowRight' && ConfigSistema.paginaActual < ConfigSistema.totalPaginas) {
                e.preventDefault();
                irAPagina(ConfigSistema.paginaActual + 1);
            }
            // Ctrl + Home: Primera página
            else if (e.ctrlKey && e.key === 'Home') {
                e.preventDefault();
                irAPagina(1);
            }
            // Ctrl + End: Última página
            else if (e.ctrlKey && e.key === 'End') {
                e.preventDefault();
                irAPagina(ConfigSistema.totalPaginas);
            }
        });
        
        <?php if ($debug): ?>
        console.log('🔧 SYSCOLEGIOS Debug Mode Activado');
        console.log('📊 Datos del sistema:', ConfigSistema);
        console.log('👥 Alumnos cargados:', Object.keys(Alumnos).length);
        console.log('📝 Notas cargadas:', Object.keys(Notas).length);
        console.log('📄 Paginación activa - Página ' + ConfigSistema.paginaActual + ' de ' + ConfigSistema.totalPaginas);
        <?php endif; ?>
    </script>
</body>
</html>