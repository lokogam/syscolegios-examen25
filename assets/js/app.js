/**
 * SYSCOLEGIOS - Sistema de Calificaciones
 * JavaScript para manejo de notas y funcionalidades avanzadas
 */

// Variables globales
var rango = [0, 2.9, 3.9, 4.5, 5.0]; // Rangos de notas válidas
var escala = ['', 'Bajo', 'Básico', 'Alto', 'Superior'];
var coloresDes = ['', 'desempeno-bajo', 'desempeno-basico', 'desempeno-alto', 'desempeno-superior'];
var totalColumnas = 2; // Se actualizará dinámicamente desde la BD
var datosAlumnos = {}; // Datos de alumnos
var codigosAlumnos = []; // Códigos de alumnos
var notasGuardadas = {}; // Notas guardadas
var campoActual = null; // Campo actualmente seleccionado para navegación

$(document).ready(function() {
    inicializarAplicacion();
});

/**
 * Inicializar la aplicación
 */
function inicializarAplicacion() {
    // Configurar datepicker
    $("#fecha").datepicker({
        dateFormat: 'yy-mm-dd',
        defaultDate: new Date()
    });
    
    // Configurar botones jQuery UI
    $('input[type=button]').button();
    
    // Configurar diálogo de mensajes
    $("#mensaje").dialog({
        autoOpen: false,
        modal: true,
        width: 400,
        buttons: {
            "OK": function() {
                $(this).dialog("close");
            }
        }
    });
    
    // Asignar variables desde PHP
    if (typeof Alumnos !== 'undefined') {
        datosAlumnos = Alumnos;
        codigosAlumnos = CodsAlum;
        if (typeof Notas !== 'undefined') {
            notasGuardadas = Notas;
        }
        // Actualizar totalColumnas desde la BD
        if (typeof TotalColumnasFromDB !== 'undefined') {
            totalColumnas = TotalColumnasFromDB;
            console.log('📊 Total de columnas detectadas desde BD:', totalColumnas);
        }
    }
    
    // Generar tabla inicial
    generarTabla();
    
    // Configurar event listeners
    configurarEventListeners();
    
    // Configurar navegación con teclado
    configurarNavegacionTeclado();
    
    // Controlar visibilidad del botón agregar columna
    controlarVisibilidadBotonAgregar();
    
    // Establecer fecha actual
    $("#fecha").val(new Date().toISOString().split('T')[0]);
}

/**
 * Configurar todos los event listeners
 */
function configurarEventListeners() {
    // Botón agregar columna
    $("#masCol").click(function() {
        // Verificar límite antes de proceder
        const LIMITE_MAXIMO_COLUMNAS = 25;
        
        if (totalColumnas >= LIMITE_MAXIMO_COLUMNAS) {
            mostrarMensaje(`🚫 No se pueden agregar más columnas. Límite máximo: ${LIMITE_MAXIMO_COLUMNAS}`, "error");
            return;
        }
        
        adicionarColumna();
    });
    
    // Botón grabar
    $("#grabar").click(function() {
        grabarNotas();
    });
    
    // Botón limpiar
    $("#limpiar").click(function() {
        limpiarTodo();
    });
    
    // Cambios en campos de entrada
    $(document).on('change blur', '.entrada', function() {
        var id = $(this).attr('id');
        var nota = $(this).val();
        procesarCambioNota(id, nota);
    });
    
    // Focus en campos de entrada
    $(document).on('focus', '.entrada', function() {
        campoActual = $(this);
        $(this).addClass('campo-activo');
    });
    
    // Perder focus en campos de entrada
    $(document).on('blur', '.entrada', function() {
        $(this).removeClass('campo-activo');
    });
}

/**
 * Calcular el ancho dinámico de las columnas basado en el número total
 */
function calcularAnchoColumnas() {
    // Anchos base disponibles para las columnas de notas
    var anchoDisponible = 800; // Ancho disponible total
    var anchoCodigoAlumno = 260; // Ancho fijo para código + alumno
    var anchoPromedioDesempeno = 170; // Ancho fijo para promedio + desempeño
    
    // Calcular ancho restante para columnas de notas
    var anchoParaNotas = anchoDisponible - anchoCodigoAlumno - anchoPromedioDesempeno;
    
    // Determinar tamaño de input y columna basado en número de columnas
    var anchoColumna, anchoInput, sizeInput, etiquetaCorta;
    
    if (totalColumnas <= 3) {
        // Pocas columnas: inputs más grandes
        anchoColumna = Math.max(90, anchoParaNotas / totalColumnas);
        anchoInput = 70;
        sizeInput = 4;
        etiquetaCorta = false;
    } else if (totalColumnas <= 6) {
        // Columnas medianas: tamaño estándar
        anchoColumna = Math.max(70, anchoParaNotas / totalColumnas);
        anchoInput = 55;
        sizeInput = 3;
        etiquetaCorta = false;
    } else if (totalColumnas <= 10) {
        // Muchas columnas: inputs más pequeños
        anchoColumna = Math.max(50, anchoParaNotas / totalColumnas);
        anchoInput = 45;
        sizeInput = 2;
        etiquetaCorta = true; // Usar N1, N2, etc.
    } else if (totalColumnas <= 15) {
        // Muchas columnas: inputs muy pequeños
        anchoColumna = Math.max(40, anchoParaNotas / totalColumnas);
        anchoInput = 35;
        sizeInput = 2;
        etiquetaCorta = true;
    } else {
        // Demasiadas columnas: tamaño mínimo
        anchoColumna = Math.max(30, anchoParaNotas / totalColumnas);
        anchoInput = 25;
        sizeInput = 1;
        etiquetaCorta = true;
    }
    
    return {
        anchoColumna: Math.floor(anchoColumna),
        anchoInput: Math.floor(anchoInput),
        sizeInput: sizeInput,
        etiquetaCorta: etiquetaCorta
    };
}

/**
 * Aplicar estilos dinámicos a la tabla basado en número de columnas
 */
function aplicarEstilosDinamicos() {
    var config = calcularAnchoColumnas();
    
    // Crear o actualizar estilos dinámicos
    var styleId = 'estilos-dinamicos-tabla';
    $('#' + styleId).remove(); // Remover estilos previos
    
    var css = `
        <style id="${styleId}">
            /* Estilos para columnas de notas dinámicas */
            #tabla1 th:nth-child(n+3):nth-child(-n+${totalColumnas + 2}) {
                width: ${config.anchoColumna}px !important;
                min-width: ${config.anchoColumna}px !important;
                max-width: ${config.anchoColumna}px !important;
                font-size: ${config.etiquetaCorta ? '10px' : '11px'} !important;
            }
            
            #tabla1 td:nth-child(n+3):nth-child(-n+${totalColumnas + 2}) {
                width: ${config.anchoColumna}px !important;
                min-width: ${config.anchoColumna}px !important;
                max-width: ${config.anchoColumna}px !important;
            }
            
            /* Estilos para inputs de notas */
            #tabla1 .entrada {
                width: ${config.anchoInput}px !important;
                min-width: ${config.anchoInput}px !important;
                max-width: ${config.anchoInput}px !important;
                font-size: ${config.sizeInput === 1 ? '9pt' : config.sizeInput === 2 ? '10pt' : '12pt'} !important;
                padding: ${config.anchoInput < 40 ? '2px' : '5px'} !important;
            }
            
            #tabla1 .salida {
                width: ${config.anchoInput}px !important;
                min-width: ${config.anchoInput}px !important;
                max-width: ${config.anchoInput}px !important;
                font-size: ${config.sizeInput === 1 ? '9pt' : config.sizeInput === 2 ? '10pt' : '12pt'} !important;
                padding: ${config.anchoInput < 40 ? '2px' : '5px'} !important;
            }
            
            /* Ajustes adicionales para muchas columnas */
            ${totalColumnas > 9 ? `
                #tabla1 th, #tabla1 td {
                    padding: 2px 1px !important;
                }
                #tabla1 {
                    font-size: 10px !important;
                }
            ` : ''}
            
            ${totalColumnas > 25 ? `
                #tabla1 th {
                    writing-mode: vertical-rl;
                    text-orientation: mixed;
                    height: 60px;
                }
            ` : ''}
        </style>
    `;
    
    $('head').append(css);
    
    console.log(`📐 Configuración de columnas aplicada:
    - Total columnas: ${totalColumnas}
    - Ancho columna: ${config.anchoColumna}px
    - Ancho input: ${config.anchoInput}px
    - Size input: ${config.sizeInput}
    - Etiqueta corta: ${config.etiquetaCorta ? 'Sí (N1, N2...)' : 'No (Nota 1, Nota 2...)'}`);
}

/**
 * Generar la tabla de calificaciones
 */
function generarTabla() {
    var config = calcularAnchoColumnas();
    var html = '<table id="tabla1" border="1" align="center">';
    
    // Generar encabezados
    html += '<tr><th>CÓDIGO</th><th>ALUMNO</th>';
    for (var i = 1; i <= totalColumnas; i++) {
        var etiqueta;
        if (config.etiquetaCorta) {
            etiqueta = 'N' + i;
        } else {
            etiqueta = totalColumnas <= 6 ? 'Nota ' + i : 'N' + i;
        }
        html += '<th>' + etiqueta + '</th>';
    }
    html += '<th>PROM</th><th>DESEMPEÑO</th></tr>';
    
    // Generar filas de alumnos
    $.each(codigosAlumnos, function(index, codigo) {
        html += '<tr>';
        html += '<td align="center">' + codigo + '</td>';
        html += '<td>' + datosAlumnos[codigo] + '</td>';
        
        // Generar campos de notas con tamaño dinámico
        for (var i = 1; i <= totalColumnas; i++) {
            var valorNota = obtenerNotaGuardada(codigo, i);
            var inputId = generarIdCampo(codigo, i);
            html += '<td><input type="text" id="' + inputId + '" value="' + valorNota + 
                   '" size="' + config.sizeInput + '" class="entrada" data-codigo="' + codigo + '" data-columna="' + i + 
                   '" autocomplete="off"></td>';
        }
        
        // Campo promedio
        var promedio = calcularPromedioConDatos(codigo);
        html += '<td><input type="text" id="PROM' + codigo + '" value="' + promedio + 
               '" size="' + config.sizeInput + '" class="salida" readonly></td>';
        
        // Campo desempeño
        var desempeno = obtenerDesempeno(promedio);
        var claseDesempeno = obtenerClaseDesempeno(promedio);
        html += '<td><div id="DES' + codigo + '" class="' + claseDesempeno + '">' + 
               desempeno + '</div></td>';
        
        html += '</tr>';
    });
    
    html += '</table>';
    $("#contenedor").html(html);
    
    // Aplicar estilos dinámicos basados en número de columnas
    aplicarEstilosDinamicos();
    
    // Aplicar colores y estilos a notas existentes
    aplicarEstilosIniciales();
}

/**
 * Aplicar estilos iniciales a notas existentes
 */
function aplicarEstilosIniciales() {
    $.each(codigosAlumnos, function(index, codigo) {
        // Aplicar colores a las notas
        for (var i = 1; i <= totalColumnas; i++) {
            var inputId = generarIdCampo(codigo, i);
            var valor = $("#" + inputId).val();
            
            if (valor !== '' && !isNaN(parseFloat(valor))) {
                aplicarColorNota(inputId, parseFloat(valor));
            }
        }
    });
}

/**
 * Adicionar una nueva columna de notas
 */
function adicionarColumna() {
    // Validar límite máximo de columnas
    const LIMITE_MAXIMO_COLUMNAS = 25;
    
    if (totalColumnas >= LIMITE_MAXIMO_COLUMNAS) {
        mostrarMensaje(`⚠️ Límite máximo alcanzado: No se pueden agregar más de ${LIMITE_MAXIMO_COLUMNAS} columnas de notas. 
        Esto garantiza el rendimiento y usabilidad del sistema.`, "error");
        return;
    }
    
    // Mostrar indicador de carga
    mostrarCargando(true);
    
    // Hacer llamada AJAX para crear la columna en la base de datos
    $.ajax({
        url: 'api/agregar_columna.php',
        type: 'POST',
        dataType: 'json',
        data: {
            limite_maximo: LIMITE_MAXIMO_COLUMNAS,
            columnas_actuales: totalColumnas
        },
        success: function(response) {
            mostrarCargando(false);
            
            if (response.success) {
                // Actualizar el número total de columnas
                totalColumnas = response.data.total_columnas;
                
                // Actualizar variable global para mantener sincronización
                if (typeof TotalColumnasFromDB !== 'undefined') {
                    TotalColumnasFromDB = totalColumnas;
                }
                
                // Regenerar la tabla con la nueva columna
                generarTabla();
                
                // Verificar y controlar visibilidad del botón
                controlarVisibilidadBotonAgregar();
                
                // Actualizar información de columnas en la página si la función existe
                if (typeof actualizarInfoColumnas === 'function') {
                    actualizarInfoColumnas();
                }
                
                // Mostrar mensaje de confirmación con información de ajuste
                var config = calcularAnchoColumnas();
                var mensajeCompleto = `✅ Nueva columna agregada: nota${response.data.nueva_columna}. 
                Total de columnas: ${totalColumnas}/${LIMITE_MAXIMO_COLUMNAS}. 
                Columnas ajustadas automáticamente (ancho: ${config.anchoColumna}px cada una)`;
                
                // Advertir si se está cerca del límite
                if (response.data.cerca_del_limite) {
                    mensajeCompleto += `\n⚠️ Advertencia: Quedan ${response.data.columnas_restantes} columnas disponibles.`;
                }
                
                // Notificar si se alcanzó el límite
                if (response.data.limite_alcanzado) {
                    mensajeCompleto += `\n🚫 LÍMITE MÁXIMO ALCANZADO - No se pueden agregar más columnas.`;
                }
                
                mostrarMensaje(mensajeCompleto, "exito");
                
                // Aplicar animación a la nueva columna
                animarNuevaColumna();
                
                // Recalcular todos los promedios ya que ahora se divide entre más columnas
                recalcularTodosLosPromedios();
                
            } else {
                mostrarMensaje("❌ Error al agregar columna: " + response.message, "error");
            }
        },
        error: function(xhr, status, error) {
            mostrarCargando(false);
            mostrarMensaje("❌ Error de conexión al agregar columna: " + error, "error");
        }
    });
}

/**
 * Controlar la visibilidad del botón agregar columna
 */
function controlarVisibilidadBotonAgregar() {
    const LIMITE_MAXIMO_COLUMNAS = 25;
    const botonAgregar = $("#masCol");
    const contenedorBoton = botonAgregar.parent();
    
    if (totalColumnas >= LIMITE_MAXIMO_COLUMNAS) {
        // Ocultar botón y mostrar mensaje informativo
        botonAgregar.fadeOut(300);
        
        // Verificar si ya existe el mensaje de límite
        if (!$("#mensaje-limite-columnas").length) {
            const mensajeLimite = `
                <div id="mensaje-limite-columnas" style="
                    background: #f8d7da; 
                    color: #721c24; 
                    border: 1px solid #f5c6cb; 
                    border-radius: 8px; 
                    padding: 15px; 
                    margin: 10px 0; 
                    text-align: center;
                    font-weight: bold;
                    display: none;
                ">
                    <span style="font-size: 20px;">🚫</span><br>
                    <strong>Límite Máximo Alcanzado</strong><br>
                    <span style="font-size: 12px;">Se han agregado todas las columnas permitidas (${LIMITE_MAXIMO_COLUMNAS})</span><br>
                    <span style="font-size: 11px; color: #6c757d;">Esto garantiza el rendimiento y usabilidad del sistema</span>
                </div>
            `;
            contenedorBoton.append(mensajeLimite);
            $("#mensaje-limite-columnas").fadeIn(500);
        }
    } else {
        // Mostrar botón si está oculto
        botonAgregar.fadeIn(300);
        $("#mensaje-limite-columnas").fadeOut(300, function() {
            $(this).remove();
        });
        
        // Actualizar título del botón con información del límite
        const columnasRestantes = LIMITE_MAXIMO_COLUMNAS - totalColumnas;
        botonAgregar.attr('title', 
            `Adicionar Columna de Notas (${columnasRestantes} columnas restantes de ${LIMITE_MAXIMO_COLUMNAS})`
        );
    }
}

/**
 * Recalcular todos los promedios cuando cambia el número de columnas
 */
function recalcularTodosLosPromedios() {
    $.each(codigosAlumnos, function(index, codigo) {
        actualizarPromedioYDesempeno(codigo);
    });
}

/**
 * Animar la nueva columna agregada
 */
function animarNuevaColumna() {
    var nuevaColumna = $("#tabla1 th:nth-child(" + (totalColumnas + 2) + "), " +
                      "#tabla1 td:nth-child(" + (totalColumnas + 2) + ")");
    nuevaColumna.hide().fadeIn(500);
}

/**
 * Procesar cambio en una nota
 */
function procesarCambioNota(id, nota) {
    // Limpiar campo si está vacío
    if (nota === '') {
        limpiarCampo(id);
        return;
    }
    
    // Convertir a número
    nota = parseFloat(nota);
    
    // Validar rango de nota
    if (!validarNota(nota)) {
        mostrarErrorNota(id, "Nota inválida. Debe estar entre 1.0 y 5.0");
        return;
    }
    
    // Limpiar errores previos
    limpiarErrorNota(id);
    
    // Aplicar colores según la nota
    aplicarColorNota(id, nota);
    
    // Obtener código del alumno
    var codigo = $("#" + id).data('codigo');
    
    // Actualizar promedio y desempeño
    actualizarPromedioYDesempeno(codigo);
}

/**
 * Validar que la nota esté en el rango correcto
 */
function validarNota(nota) {
    return !isNaN(nota) && nota >= 1.0 && nota <= 5.0;
}

/**
 * Mostrar error en una nota específica
 */
function mostrarErrorNota(id, mensaje) {
    $("#" + id).addClass('error');
    $("#" + id).attr('title', mensaje);
    
    // Opcional: mostrar tooltip con el error
    $("#" + id).tooltip({
        content: mensaje,
        position: { my: "left+15 center", at: "right center" }
    });
}

/**
 * Limpiar error de una nota
 */
function limpiarErrorNota(id) {
    $("#" + id).removeClass('error');
    $("#" + id).removeAttr('title');
    if ($("#" + id).tooltip("instance")) {
        $("#" + id).tooltip("destroy");
    }
}

/**
 * Limpiar un campo completamente
 */
function limpiarCampo(id) {
    $("#" + id).removeClass('error');
    $("#" + id).css('color', '');
    limpiarErrorNota(id);
    
    var codigo = $("#" + id).data('codigo');
    actualizarPromedioYDesempeno(codigo);
}

/**
 * Aplicar color a la nota según su valor
 */
function aplicarColorNota(id, nota) {
    var color = 'black';
    
    if (nota <= rango[1]) color = 'red';
    else if (nota <= rango[2]) color = 'orange';
    else if (nota <= rango[3]) color = 'green';
    else if (nota <= rango[4]) color = 'blue';
    
    $("#" + id).css('color', color);
}

/**
 * Calcular promedio de un alumno usando datos guardados
 * NOTA: Se divide entre el total de columnas disponibles (7), no entre las notas ingresadas
 */
function calcularPromedioConDatos(codigo) {
    var suma = 0;
    
    for (var i = 1; i <= totalColumnas; i++) {
        var valor = obtenerNotaGuardada(codigo, i);
        
        if (valor !== '' && !isNaN(parseFloat(valor))) {
            suma += parseFloat(valor);
        }
        // Las notas vacías cuentan como 0 para el promedio
    }
    
    // Si no hay ninguna nota, retornar vacío
    if (suma === 0) return '';
    
    // Dividir siempre entre el total de columnas disponibles
    return (suma / totalColumnas).toFixed(1);
}

/**
 * Calcular promedio de un alumno
 * NOTA: Se divide entre el total de columnas disponibles (7), no entre las notas ingresadas
 */
function calcularPromedio(codigo) {
    var suma = 0;
    
    for (var i = 1; i <= totalColumnas; i++) {
        var inputId = generarIdCampo(codigo, i);
        var valor = $("#" + inputId).val();
        
        if (valor !== '' && !isNaN(parseFloat(valor))) {
            suma += parseFloat(valor);
        }
        // Las notas vacías cuentan como 0 para el promedio
    }
    
    // Si no hay ninguna nota, retornar vacío
    if (suma === 0) return '';
    
    // Dividir siempre entre el total de columnas disponibles
    return (suma / totalColumnas).toFixed(1);
}

/**
 * Actualizar promedio y desempeño de un alumno
 */
function actualizarPromedioYDesempeno(codigo) {
    var promedio = calcularPromedio(codigo);
    
    $("#PROM" + codigo).val(promedio);
    
    var desempeno = obtenerDesempeno(promedio);
    var claseDesempeno = obtenerClaseDesempeno(promedio);
    
    $("#DES" + codigo).text(desempeno).attr('class', claseDesempeno);
}

/**
 * Obtener desempeño basado en el promedio
 */
function obtenerDesempeno(promedio) {
    if (promedio === '' || isNaN(promedio)) return '';
    
    promedio = parseFloat(promedio);
    
    if (promedio <= rango[1]) return 'Bajo';
    if (promedio <= rango[2]) return 'Básico';
    if (promedio <= rango[3]) return 'Alto';
    if (promedio <= rango[4]) return 'Superior';
    
    return '';
}

/**
 * Obtener clase CSS para el desempeño
 */
function obtenerClaseDesempeno(promedio) {
    if (promedio === '' || isNaN(promedio)) return '';
    
    promedio = parseFloat(promedio);
    
    if (promedio <= rango[1]) return 'desempeno-bajo';
    if (promedio <= rango[2]) return 'desempeno-basico';
    if (promedio <= rango[3]) return 'desempeno-alto';
    if (promedio <= rango[4]) return 'desempeno-superior';
    
    return '';
}

/**
 * Generar ID para un campo de nota
 */
function generarIdCampo(codigo, columna) {
    var prefijos = ['', 'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T'];
    // Si necesitamos más prefijos, usar números
    if (columna >= prefijos.length) {
        return 'N' + columna + codigo;
    }
    return prefijos[columna] + codigo;
}

/**
 * Obtener nota guardada
 */
function obtenerNotaGuardada(codigo, columna) {
    if (notasGuardadas[codigo] && notasGuardadas[codigo][columna]) {
        return notasGuardadas[codigo][columna];
    }
    return '';
}

/**
 * Grabar todas las notas usando AJAX
 */
function grabarNotas() {
    var datosParaGrabar = recopilarDatos();
    
    if (Object.keys(datosParaGrabar).length === 0) {
        mostrarMensaje("No hay datos para grabar", "error");
        return;
    }
    
    // Mostrar indicador de carga
    mostrarCargando(true);
    
    $.ajax({
        url: 'api/grabar_notas.php',
        type: 'POST',
        dataType: 'json',
        data: {
            notas: JSON.stringify(datosParaGrabar),
            fecha: $("#fecha").val(),
            curso: '210A',
            total_columnas: totalColumnas
        },
        success: function(response) {
            mostrarCargando(false);
            
            if (response.success) {
                mostrarMensaje("Notas grabadas exitosamente", "exito");
                // Actualizar datos guardados
                notasGuardadas = response.notas || {};
            } else {
                mostrarMensaje("Error al grabar: " + (response.message || "Error desconocido"), "error");
            }
        },
        error: function(xhr, status, error) {
            mostrarCargando(false);
            mostrarMensaje("Error de conexión: " + error, "error");
        }
    });
}

/**
 * Recopilar todos los datos de la tabla
 */
function recopilarDatos() {
    var datos = {};
    
    $.each(codigosAlumnos, function(index, codigo) {
        datos[codigo] = {};
        
        for (var i = 1; i <= totalColumnas; i++) {
            var inputId = generarIdCampo(codigo, i);
            var valor = $("#" + inputId).val();
            
            if (valor !== '' && validarNota(parseFloat(valor))) {
                datos[codigo][i] = parseFloat(valor);
            }
        }
        
        // Si no hay notas para este alumno, no incluirlo
        if (Object.keys(datos[codigo]).length === 0) {
            delete datos[codigo];
        } else {
            // Agregar promedio
            datos[codigo]['promedio'] = calcularPromedio(codigo);
        }
    });
    
    return datos;
}

/**
 * Configurar navegación con teclado
 */
function configurarNavegacionTeclado() {
    $(document).on('keydown', '.entrada', function(e) {
        var currentField = $(this);
        var codigo = currentField.data('codigo');
        var columna = parseInt(currentField.data('columna'));
        
        switch(e.which) {
            case 13: // Enter - ir al siguiente campo
                e.preventDefault();
                navegarSiguienteCampo(codigo, columna);
                break;
                
            case 37: // Flecha izquierda
                e.preventDefault();
                navegarCampoIzquierda(codigo, columna);
                break;
                
            case 39: // Flecha derecha
                e.preventDefault();
                navegarCampoDerecha(codigo, columna);
                break;
                
            case 38: // Flecha arriba
                e.preventDefault();
                navegarCampoArriba(codigo, columna);
                break;
                
            case 40: // Flecha abajo
                e.preventDefault();
                navegarCampoAbajo(codigo, columna);
                break;
        }
    });
}

/**
 * Navegar al siguiente campo (Enter)
 */
function navegarSiguienteCampo(codigo, columna) {
    if (columna < totalColumnas) {
        // Siguiente columna en la misma fila
        enfocarCampo(codigo, columna + 1);
    } else {
        // Primera columna de la siguiente fila
        var siguienteIndice = codigosAlumnos.indexOf(codigo) + 1;
        if (siguienteIndice < codigosAlumnos.length) {
            enfocarCampo(codigosAlumnos[siguienteIndice], 1);
        }
    }
}

/**
 * Navegar hacia la izquierda
 */
function navegarCampoIzquierda(codigo, columna) {
    if (columna > 1) {
        enfocarCampo(codigo, columna - 1);
    }
}

/**
 * Navegar hacia la derecha
 */
function navegarCampoDerecha(codigo, columna) {
    if (columna < totalColumnas) {
        enfocarCampo(codigo, columna + 1);
    }
}

/**
 * Navegar hacia arriba
 */
function navegarCampoArriba(codigo, columna) {
    var indiceActual = codigosAlumnos.indexOf(codigo);
    if (indiceActual > 0) {
        enfocarCampo(codigosAlumnos[indiceActual - 1], columna);
    }
}

/**
 * Navegar hacia abajo
 */
function navegarCampoAbajo(codigo, columna) {
    var indiceActual = codigosAlumnos.indexOf(codigo);
    if (indiceActual < codigosAlumnos.length - 1) {
        enfocarCampo(codigosAlumnos[indiceActual + 1], columna);
    }
}

/**
 * Enfocar un campo específico
 */
function enfocarCampo(codigo, columna) {
    var inputId = generarIdCampo(codigo, columna);
    var campo = $("#" + inputId);
    if (campo.length) {
        campo.focus().select();
    }
}

/**
 * Mostrar mensaje al usuario
 */
function mostrarMensaje(mensaje, tipo) {
    $("#mensaje").html(mensaje);
    $("#mensaje").dialog("open");
    
    // También mostrar en consola para depuración
    console.log(tipo + ": " + mensaje);
}

/**
 * Mostrar/ocultar indicador de carga
 */
function mostrarCargando(mostrar) {
    if (mostrar) {
        $("#grabar").prop('disabled', true).append(' <span class="spinner"></span>');
    } else {
        $("#grabar").prop('disabled', false).find('.spinner').remove();
    }
}

/**
 * Limpiar todos los campos de notas
 */
function limpiarTodo() {
    if (!confirm('¿Está seguro de que desea limpiar todas las notas? Esta acción no se puede deshacer.')) {
        return;
    }
    
    // Limpiar todos los campos de entrada
    $('.entrada').val('').removeClass('error').css('color', '');
    
    // Limpiar todos los promedios
    $('.salida').val('');
    
    // Limpiar todos los desempeños
    $('[id^="DES"]').text('').attr('class', '');
    
    // Limpiar notas guardadas en memoria
    notasGuardadas = {};
    
    // Mostrar mensaje
    mostrarMensaje("Todos los campos han sido limpiados", "exito");
}

/**
 * Funciones de utilidad para debugging
 */
function depurarDatos() {
    console.log("Datos de alumnos:", datosAlumnos);
    console.log("Códigos de alumnos:", codigosAlumnos);
    console.log("Notas guardadas:", notasGuardadas);
    console.log("Total columnas:", totalColumnas);
}

// Exponer función para debugging
window.depurarDatos = depurarDatos;