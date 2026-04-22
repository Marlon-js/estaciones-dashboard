⚡ Estaciones de Media Tensión — TP Modelado de Datos
Sistema de modelado y monitoreo de datos para Estaciones de Media Tensión (MT), desarrollado como Trabajo Práctico universitario. Incluye modelo relacional completo en MySQL, conjunto de consultas SQL y un dashboard web en PHP con visualizaciones y exportación de datos.

📋 Tabla de Contenidos
Descripción del Proyecto
Estructura del Repositorio
Modelo de Datos
Requisitos
Instalación y Puesta en Marcha
Consultas SQL del TP
Dashboard PHP
Datos de Ejemplo Incluidos
Tecnologías Utilizadas

📌 Descripción del Proyecto
Este TP modela un sistema de gestión de datos para una red de Estaciones de Media Tensión. Cada estación puede tener múltiples sensores que registran distintas magnitudes eléctricas (Tensión, Corriente, Potencia, Coseno φ, Frecuencia) a lo largo del tiempo.

El sistema resuelve:

Definición del modelo relacional con claves primarias y foráneas
Tipos de datos apropiados para cada campo
Datos geográficos (latitud/longitud) de cada estación
Histórico de mediciones asociado a cada sensor por estación
7 consultas SQL que responden a preguntas analíticas concretas
Dashboard web en PHP con gráficos, tabla filtrable y exportación CSV

📁 Estructura del Repositorio
estaciones-mt/
│
├── version_2.sql       # Script SQL completo: tablas, datos de ejemplo y consultas
├── dashboard.php       # Dashboard web PHP con gráficos y exportación
└── README.md           # Este archivo

🗄️ Modelo de Datos
Diagrama de relaciones
pais
 └── provincia
      └── localidad
           └── estacion ──────────┐
                                  │  (N:M via estacion_sensor)
sensor ── unidad                  │
 └────────────────── estacion_sensor
                           └── medicion

Tablas
Tabla	            Descripción
pais	    País al que pertenece la estación
provincia 	Provincia, referencia a pais
localidad 	Localidad, referencia a provincia
estacion	  Nodo principal: nombre, lat/lng, localidad
unidad	  Tipo de magnitud (Tensión, Corriente, Potencia…)
sensor  	Instrumento de medición, asociado a una unidad
estacion_sensor	  Tabla de unión: qué sensores tiene cada estación
medicion	  Registro de valor + fecha/hora por sensor/estación

Tipos de datos destacados
Campo	      Tipo      	Justificación
estacion.lat / lng	  DECIMAL(10,7)	    Precisión GPS de 7 decimales
medicion.valor	  DECIMAL(12,4)	    Valores eléctricos con decimales
medicion.fecha_hora	  DATETIME    	Registro de fecha y hora exacta
medicion.id	  BIGINT    	Tabla con alto volumen de registros

⚙️ Requisitos
XAMPP (o WAMP / LAMP) con:
PHP 7.4 o superior
MySQL / MariaDB
Extensión mysqli habilitada (viene activa por defecto en XAMPP)
HeidiSQL (opcional, para ejecutar el .sql visualmente)
Navegador web moderno

🚀 Instalación y Puesta en Marcha
Paso 1 — Instalar XAMPP
Descargá e instalá XAMPP desde apachefriends.org. Iniciá los módulos Apache y MySQL desde el panel de control.

Paso 2 — Ejecutar el script SQL
Opción A — HeidiSQL:

Abrí HeidiSQL y conectate a localhost con tu usuario/contraseña.
Menú Archivo → Ejecutar archivo SQL.
Seleccioná version_2.sql y ejecutá.
Opción B — phpMyAdmin:

Entrá a http://localhost/phpmyadmin.
Pestañas Importar → Elegir archivo → seleccioná version_2.sql → Continuar.
Esto crea automáticamente la base de datos estaciones_mt con todas sus tablas y datos de ejemplo.

Paso 3 — Configurar el dashboard
Copiá dashboard.php a la carpeta raíz de XAMPP:

C:\xampp\htdocs\estaciones-mt\dashboard.php
Si tu MySQL tiene contraseña, editá las primeras líneas del archivo:

php
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';        // ← ingresá tu contraseña aquí
$DB_NAME = 'estaciones_mt';

Paso 4 — Abrir en el navegador
http://localhost/estaciones-mt/dashboard.php
🔍 Consultas SQL del TP
Las 7 consultas se encuentran al final de version_2.sql. A continuación se describe qué hace cada una:

1. Listado de sensores ordenados alfabéticamente
Lista todos los sensores con su tipo de magnitud, ordenados de la A a la Z.

sql
SELECT s.id, s.nombre AS sensor, u.nombre AS unidad
FROM sensor s
JOIN unidad u ON u.id = s.unidad_id
ORDER BY s.nombre ASC;
2. Cantidad de sensores por estación
Muestra cuántos sensores tiene asignados cada estación. Usa LEFT JOIN para incluir estaciones sin sensores con resultado 0.

sql
SELECT e.nombre AS estacion, lo.nombre AS localidad, COUNT(es.id) AS cantidad_sensores
FROM estacion e
JOIN localidad lo ON lo.id = e.localidad_id
LEFT JOIN estacion_sensor es ON es.estacion_id = e.id
GROUP BY e.id, e.nombre, lo.nombre
ORDER BY cantidad_sensores DESC;
3. Sensores por coordenadas GPS
Devuelve los sensores de la estación ubicada exactamente en Lat: -34.5400377, Long: -58.5588413 (EST-Villa Ballester).

sql
SELECT e.nombre AS estacion, e.lat, e.lng, s.nombre AS sensor, u.nombre AS unidad
FROM estacion e
JOIN estacion_sensor es ON es.estacion_id = e.id
JOIN sensor s ON s.id = es.sensor_id
JOIN unidad u ON u.id = s.unidad_id
WHERE e.lat = -34.5400377
  AND e.lng = -58.5588413;
4. Sensores de localidades que comienzan con "V"
Usa el operador LIKE 'V%' para filtrar localidades como Villa Ballester, Villa Gesell, Villa del Parque, Villa Mercedes.

sql
SELECT lo.nombre AS localidad, e.nombre AS estacion, s.nombre AS sensor, u.nombre AS unidad
FROM estacion e
JOIN localidad lo ON lo.id = e.localidad_id
JOIN estacion_sensor es ON es.estacion_id = e.id
JOIN sensor s ON s.id = es.sensor_id
JOIN unidad u ON u.id = s.unidad_id
WHERE lo.nombre LIKE 'V%'
ORDER BY lo.nombre, s.nombre;
5. Promedio de Corriente hoy — Villa Ballester
Calcula el promedio de todas las mediciones de tipo Corriente del día actual (CURDATE()) para la estación de Villa Ballester.

sql
SELECT e.nombre AS estacion, s.nombre AS sensor,
       ROUND(AVG(m.valor), 4) AS promedio_corriente, DATE(m.fecha_hora) AS fecha
FROM medicion m
JOIN estacion_sensor es ON es.id = m.estacion_sensor_id
JOIN estacion e ON e.id = es.estacion_id
JOIN localidad lo ON lo.id = e.localidad_id
JOIN sensor s ON s.id = es.sensor_id
JOIN unidad u ON u.id = s.unidad_id
WHERE lo.nombre = 'Villa Ballester'
  AND u.nombre LIKE 'Corriente%'
  AND DATE(m.fecha_hora) = CURDATE()
GROUP BY e.nombre, s.nombre, u.nombre, DATE(m.fecha_hora);
Resultado con datos de ejemplo: 139.3714 A

6. Valor máximo de Potencia hoy — Villa Ballester
Obtiene el pico de potencia registrado en el día actual para Villa Ballester.

sql
SELECT e.nombre AS estacion, s.nombre AS sensor,
       MAX(m.valor) AS max_potencia, DATE(m.fecha_hora) AS fecha
FROM medicion m
JOIN estacion_sensor es ON es.id = m.estacion_sensor_id
JOIN estacion e ON e.id = es.estacion_id
JOIN localidad lo ON lo.id = e.localidad_id
JOIN sensor s ON s.id = es.sensor_id
JOIN unidad u ON u.id = s.unidad_id
WHERE lo.nombre = 'Villa Ballester'
  AND u.nombre LIKE 'Potencia%'
  AND DATE(m.fecha_hora) = CURDATE()
GROUP BY e.nombre, s.nombre, u.nombre, DATE(m.fecha_hora);
Resultado con datos de ejemplo: 422.00 kW

7. Valor mínimo de Tensión en Abril — Villa Ballester
Obtiene la tensión mínima registrada en el mes de abril, agrupando también por año para soportar datos históricos de múltiples años.

sql
SELECT e.nombre AS estacion, s.nombre AS sensor,
       MIN(m.valor) AS min_tension, MONTH(m.fecha_hora) AS mes, YEAR(m.fecha_hora) AS anio
FROM medicion m
JOIN estacion_sensor es ON es.id = m.estacion_sensor_id
JOIN estacion e ON e.id = es.estacion_id
JOIN localidad lo ON lo.id = e.localidad_id
JOIN sensor s ON s.id = es.sensor_id
JOIN unidad u ON u.id = s.unidad_id
WHERE lo.nombre = 'Villa Ballester'
  AND u.nombre LIKE 'Tensión%'
  AND MONTH(m.fecha_hora) = 4
GROUP BY e.nombre, s.nombre, u.nombre, MONTH(m.fecha_hora), YEAR(m.fecha_hora);
Resultado con datos de ejemplo: 13450.00 V

🖥️ Dashboard PHP
El archivo dashboard.php genera una interfaz web completa con las siguientes secciones:

KPI Cards
Muestra en tiempo real:

Total de mediciones en la base de datos
Cantidad de estaciones activas
Tipos de sensores definidos
Timestamp de la última medición registrada

Gráficos (Chart.js)
Gráfico	    Tipo	    Datos
Sensores por Estación 	Barras horizontales	  Consulta 2 del TP
Corriente hoy — Villa Ballester	    Línea	  Consulta 5 del TP
Potencia hoy — Villa Ballester	  Barras	  Consulta 6 del TP
Tensión mínima en Abril 	Línea	  Consulta 7 del TP

Tabla filtrable
Muestra hasta 200 mediciones con filtros por:

Estación
Tipo de magnitud (unidad)
Fecha específica
Exportación CSV
El botón "Exportar CSV" descarga los datos visibles (respetando los filtros activos) en formato .csv compatible con Excel, con codificación UTF-8 correcta para tildes y caracteres especiales.


📊 Datos de Ejemplo Incluidos
El script carga automáticamente los siguientes datos de prueba:

Países: Argentina, Uruguay, Chile

Estaciones:

Estación	    Localidad   	Provincia
EST-Villa Ballester 	Villa Ballester	  Buenos Aires
EST-Villa Gesell	  Villa Gesell	  Buenos Aires
EST-Villa del Parque	  Villa del Parque	  uenos Aires
EST-Palermo 	Palermo	  Buenos Aires
EST-Rosario Centro	  Rosario 	Santa Fe
EST-Villa Mercedes  	Villa Mercedes  San Luis

Sensores disponibles: Tensión Fase A/B/C · Corriente Fase A/B · Corriente General · Potencia Activa · Potencia Máxima · Coseno φ Red · Frecuencia Red

Mediciones incluidas:

Corriente horaria del día actual en Villa Ballester (7 registros)
Potencia horaria del día actual en Villa Ballester (7 registros)
Tensión diaria de Abril 2026 en Villa Ballester (8 registros)
Muestras adicionales en otras estaciones

🛠️ Tecnologías Utilizadas
Tecnología	    Uso
MySQL / MariaDB	    Motor de base de datos relacional
HeidiSQL	    Cliente SQL para desarrollo y pruebas
PHP 7.4+	    Backend del dashboard (mysqli)
Chart.js 4.4	    Gráficos interactivos en el dashboard
HTML5 / CSS3	    Interfaz del dashboard
XAMPP	    Servidor local para ejecutar PHP + MySQL
👤 Autor
Marlon — Trabajo Práctico AHK, materia Computación II.
