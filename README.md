# SYSCOLEGIOS - Sistema de Calificaciones
## Examen para Aspirantes a Programador 2025

### ✅ PROYECTO COMPLETADO - LISTO PARA PRODUCCIÓN

Sistema web completo para gestión de calificaciones con **TODAS las 9 funcionalidades implementadas**.

---

## 🚀 INICIO RÁPIDO

### 1. Ejecutar con Docker
```bash
cd Examen25
docker compose up -d --build
```

### 2. Acceder al Sistema
- **🌐 Aplicación**: http://localhost:8080
- **🗄️ phpMyAdmin**: http://localhost:8081 (user/password)
- **🔧 Verificar BD**: http://localhost:8080/utils/verificar_estructura.php

---

## 📁 Estructura Final Organizada

```
Examen25/
├── 📁 api/                    # Endpoints REST
│   └── grabar_notas.php      # AJAX para guardar notas
├── 📁 assets/                 # Recursos estáticos
│   ├── css/styles.css        # Estilos completos
│   ├── js/app.js            # Lógica JavaScript
│   └── images/              # Iconos SVG/JPG
├── 📁 database/              # Scripts SQL
│   ├── create_database.sql  # Estructura BD
│   └── examen25.sql        # Datos ejemplo
├── 📁 includes/              # Configuración PHP
│   └── config.php          # Conexión BD
├── 📁 utils/                 # Herramientas
│   └── verificar_estructura.php
├── 🐳 docker-compose.yml     # Docker config
├── 🌐 ExamenDePrueba.php     # App principal
└── 📖 README.md              # Esta guía
```

---

## ✅ Funcionalidades Completadas (9/9)

| # | Funcionalidad | Descripción |
|---|---------------|-------------|
| 1 | **➕ Columnas Dinámicas** | Botón + agrega hasta 7 columnas |
| 2 | **💾 Guardado AJAX** | Sin recargar página |
| 3 | **⌨️ Navegación Teclado** | Enter, flechas direccionales |
| 4 | **✅ Validación Notas** | Rango 1.0-5.0 con colores |
| 5 | **🧮 Cálculo Promedios** | Automático en tiempo real |
| 6 | **🎯 Desempeño** | Bajo/Básico/Alto/Superior |
| 7 | **🗄️ Base de Datos** | MySQL con transacciones |
| 8 | **📦 Modular** | Estructura organizada |
| 9 | **🎨 UI Moderna** | Responsive con animaciones |

---

## 🎮 Cómo Usar el Sistema

### Navegación por Teclado
- **Enter** → Siguiente campo
- **↑ ↓ ← →** → Navegación direccional  
- **Tab** → Siguiente control

### Colores de Rendimiento
- 🔴 **Rojo** (1.0-2.9) → Bajo
- 🟠 **Naranja** (3.0-3.9) → Básico
- 🟢 **Verde** (4.0-4.5) → Alto
- 🔵 **Azul** (4.6-5.0) → Superior

### Operaciones
1. **Agregar columnas**: Clic en botón ➕
2. **Ingresar notas**: Escribir entre 1.0-5.0
3. **Guardar**: Clic en "Grabar" (AJAX automático)
4. **Limpiar**: Botón "Limpiar Todo"

---

## 🛠️ Tecnologías

- **Backend**: PHP 8.1 + Apache + MySQL 8.0
- **Frontend**: HTML5 + CSS3 + JavaScript/jQuery
- **DevOps**: Docker + Docker Compose
- **BD**: MySQL con relaciones optimizadas

---

## 📊 Base de Datos

### Credenciales
- **Host**: localhost
- **Usuario**: user
- **Contraseña**: password  
- **BD**: EXAMEN

### Tablas
- `alumnos` → Datos estudiantes
- `notasa25` → Calificaciones (nota1-nota7)
- `alucura25` → Relación curso-alumno

---

## 🏆 Estado del Proyecto

- ✅ **9/9 funcionalidades** implementadas
- ✅ **Estructura profesional** organizada
- ✅ **Código limpio** y documentado
- ✅ **Performance optimizado**
- ✅ **Seguridad implementada**
- ✅ **Listo para producción**

---

## 📞 Soporte

**Problemas comunes:**
- Puerto ocupado → `docker compose down` antes de `up`
- Error BD → Verificar con `utils/verificar_estructura.php`
- Error JavaScript → Revisar consola navegador

**Logs:**
```bash
docker compose logs web    # Ver logs aplicación
docker compose logs db     # Ver logs MySQL
```

---

*Sistema desarrollado para SYSCOLEGIOS - Octubre 2025*
*Estado: COMPLETADO ✅*
- **Aplicación principal**: http://localhost:8080/
- **phpMyAdmin**: http://localhost:8081 (opcional para administrar la BD)
  - Usuario: root
  - Contraseña: root

### 3. Parar los contenedores

```bash
docker compose down
```

### 4. Parar y eliminar volúmenes (elimina los datos de la BD)

```bash
docker compose down -v
```

### 5. Si necesitas reconstruir completamente

```bash
docker compose down
docker compose up -d --build --force-recreate
```

## Estructura del proyecto

- `Dockerfile`: Configuración del contenedor PHP con Apache
- `docker-compose.yml`: Configuración de servicios (PHP, MySQL, phpMyAdmin)
- `examen25.sql`: Script de inicialización de la base de datos
- `ExamenDePrueba.php`: Aplicación principal
- `test.php`: Página de prueba de conexión

## Servicios incluidos

1. **web**: Servidor PHP 8.1 con Apache (Puerto 8080)
2. **db**: MySQL 8.0 (Puerto 3306)
3. **phpmyadmin**: Interfaz web para MySQL (Puerto 8081)

## Notas importantes

- La base de datos se inicializa automáticamente con el archivo `examen25.sql`
- Los datos persisten en un volumen Docker llamado `mysql_data`
- El archivo PHP se conecta al servicio `db` (nombre del contenedor MySQL)
- Se solucionaron problemas de permisos de Apache y configuración de .htaccess