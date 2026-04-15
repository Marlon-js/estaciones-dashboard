<?php
// ==========================================================
//  TP - MODELADO DE DATOS — Dashboard PHP
//  Vista Datos + Exportación + Gráficos
//  Requiere: PHP 7.4+, extensión mysqli habilitada
//  Base de datos: estaciones_mt (HeidiSQL / MySQL / MariaDB)
// ==========================================================

// ── CONFIGURACIÓN DE CONEXIÓN ──────────────────────────────
$DB_HOST = 'localhost';
$DB_USER = 'root';       // cambiá si tu usuario es distinto
$DB_PASS = '';           // tu contraseña MySQL
$DB_NAME = 'estaciones_mt';

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
$conn->set_charset('utf8mb4');

if ($conn->connect_error) {
    die('<div style="font-family:monospace;padding:2rem;color:#ff4444">
         ❌ Error de conexión: ' . $conn->connect_error . '<br>
         Verificá que MySQL esté corriendo y que la base <b>estaciones_mt</b> exista.</div>');
}

// ── FILTROS (GET) ──────────────────────────────────────────
$filtro_estacion = intval($_GET['estacion'] ?? 0);
$filtro_unidad   = intval($_GET['unidad']   ?? 0);
$filtro_fecha    = $_GET['fecha'] ?? '';

// ── EXPORTAR CSV ───────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {

    $where  = [];
    $params = [];
    $types  = '';

    if ($filtro_estacion) { $where[] = 'e.id = ?';         $params[] = $filtro_estacion; $types .= 'i'; }
    if ($filtro_unidad)   { $where[] = 'u.id = ?';         $params[] = $filtro_unidad;   $types .= 'i'; }
    if ($filtro_fecha)    { $where[] = 'DATE(m.fecha_hora) = ?'; $params[] = $filtro_fecha; $types .= 's'; }

    $sql_csv = "
        SELECT
            e.nombre  AS Estacion,
            l.nombre  AS Localidad,
            s.nombre  AS Sensor,
            u.nombre  AS Unidad,
            m.valor   AS Valor,
            m.fecha_hora AS FechaHora
        FROM medicion m
        JOIN estacion_sensor es ON es.id          = m.estacion_sensor_id
        JOIN estacion        e  ON e.id           = es.estacion_id
        JOIN localidad       l  ON l.id           = e.localidad_id
        JOIN sensor          s  ON s.id           = es.sensor_id
        JOIN unidad          u  ON u.id           = s.unidad_id
    ";
    if ($where) $sql_csv .= ' WHERE ' . implode(' AND ', $where);
    $sql_csv .= ' ORDER BY m.fecha_hora DESC';

    $stmt = $conn->prepare($sql_csv);
    if ($params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="mediciones_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8 para Excel

    fputcsv($out, ['Estacion','Localidad','Sensor','Unidad','Valor','FechaHora'], ';');
    while ($row = $res->fetch_assoc()) fputcsv($out, $row, ';');
    fclose($out);
    exit;
}

// ── DATOS PARA TABLA ───────────────────────────────────────
$where  = [];
$params = [];
$types  = '';

if ($filtro_estacion) { $where[] = 'e.id = ?';              $params[] = $filtro_estacion; $types .= 'i'; }
if ($filtro_unidad)   { $where[] = 'u.id = ?';              $params[] = $filtro_unidad;   $types .= 'i'; }
if ($filtro_fecha)    { $where[] = 'DATE(m.fecha_hora) = ?'; $params[] = $filtro_fecha;   $types .= 's'; }

$sql_tabla = "
    SELECT
        e.nombre   AS estacion,
        l.nombre   AS localidad,
        s.nombre   AS sensor,
        u.nombre   AS unidad,
        m.valor,
        m.fecha_hora
    FROM medicion m
    JOIN estacion_sensor es ON es.id  = m.estacion_sensor_id
    JOIN estacion        e  ON e.id   = es.estacion_id
    JOIN localidad       l  ON l.id   = e.localidad_id
    JOIN sensor          s  ON s.id   = es.sensor_id
    JOIN unidad          u  ON u.id   = s.unidad_id
";
if ($where) $sql_tabla .= ' WHERE ' . implode(' AND ', $where);
$sql_tabla .= ' ORDER BY m.fecha_hora DESC LIMIT 200';

$stmt = $conn->prepare($sql_tabla);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$mediciones = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// ── DATOS PARA GRÁFICOS ────────────────────────────────────

// Gráfico 1: Sensores por Estación
$res1 = $conn->query("
    SELECT e.nombre AS estacion, COUNT(es.id) AS total
    FROM estacion e
    LEFT JOIN estacion_sensor es ON es.estacion_id = e.id
    GROUP BY e.id, e.nombre
    ORDER BY total DESC
");
$g1_labels = []; $g1_data = [];
while ($r = $res1->fetch_assoc()) { $g1_labels[] = $r['estacion']; $g1_data[] = $r['total']; }

// Gráfico 2: Corriente en el día de hoy — Villa Ballester
$res2 = $conn->query("
    SELECT TIME(m.fecha_hora) AS hora, m.valor
    FROM medicion m
    JOIN estacion_sensor es ON es.id = m.estacion_sensor_id
    JOIN estacion        e  ON e.id  = es.estacion_id
    JOIN localidad       l  ON l.id  = e.localidad_id
    JOIN sensor          s  ON s.id  = es.sensor_id
    JOIN unidad          u  ON u.id  = s.unidad_id
    WHERE l.nombre = 'Villa Ballester'
      AND u.nombre LIKE 'Corriente%'
      AND DATE(m.fecha_hora) = CURDATE()
    ORDER BY m.fecha_hora
");
$g2_labels = []; $g2_data = [];
while ($r = $res2->fetch_assoc()) { $g2_labels[] = $r['hora']; $g2_data[] = $r['valor']; }

// Gráfico 3: Potencia en el día de hoy — Villa Ballester
$res3 = $conn->query("
    SELECT TIME(m.fecha_hora) AS hora, m.valor
    FROM medicion m
    JOIN estacion_sensor es ON es.id = m.estacion_sensor_id
    JOIN estacion        e  ON e.id  = es.estacion_id
    JOIN localidad       l  ON l.id  = e.localidad_id
    JOIN sensor          s  ON s.id  = es.sensor_id
    JOIN unidad          u  ON u.id  = s.unidad_id
    WHERE l.nombre = 'Villa Ballester'
      AND u.nombre LIKE 'Potencia%'
      AND DATE(m.fecha_hora) = CURDATE()
    ORDER BY m.fecha_hora
");
$g3_labels = []; $g3_data = [];
while ($r = $res3->fetch_assoc()) { $g3_labels[] = $r['hora']; $g3_data[] = $r['valor']; }

// Gráfico 4: Tensión mínima por día en Abril — Villa Ballester
$res4 = $conn->query("
    SELECT DATE(m.fecha_hora) AS dia, MIN(m.valor) AS min_tension
    FROM medicion m
    JOIN estacion_sensor es ON es.id = m.estacion_sensor_id
    JOIN estacion        e  ON e.id  = es.estacion_id
    JOIN localidad       l  ON l.id  = e.localidad_id
    JOIN sensor          s  ON s.id  = es.sensor_id
    JOIN unidad          u  ON u.id  = s.unidad_id
    WHERE l.nombre = 'Villa Ballester'
      AND u.nombre LIKE 'Tensión%'
      AND MONTH(m.fecha_hora) = 4
    GROUP BY DATE(m.fecha_hora)
    ORDER BY dia
");
$g4_labels = []; $g4_data = [];
while ($r = $res4->fetch_assoc()) { $g4_labels[] = $r['dia']; $g4_data[] = $r['min_tension']; }

// ── LISTAS PARA FILTROS ────────────────────────────────────
$estaciones = $conn->query("SELECT id, nombre FROM estacion ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);
$unidades   = $conn->query("SELECT id, nombre FROM unidad   ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);

// Estadísticas de resumen
$total_mediciones = $conn->query("SELECT COUNT(*) c FROM medicion")->fetch_assoc()['c'];
$total_estaciones = $conn->query("SELECT COUNT(*) c FROM estacion")->fetch_assoc()['c'];
$total_sensores   = $conn->query("SELECT COUNT(*) c FROM sensor")->fetch_assoc()['c'];
$ultima_medicion  = $conn->query("SELECT MAX(fecha_hora) f FROM medicion")->fetch_assoc()['f'];

// JSON para gráficos
$j = fn($v) => json_encode($v, JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Estaciones MT — Dashboard</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Share+Tech+Mono&family=Exo+2:wght@300;400;600;800&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
/* ─── VARIABLES ──────────────────────────── */
:root {
    --bg:       #080e14;
    --panel:    #0d1620;
    --border:   #1a2e44;
    --accent:   #00c8ff;
    --accent2:  #f7c948;
    --accent3:  #39ff85;
    --danger:   #ff4d6d;
    --text:     #c8dae8;
    --muted:    #4a6880;
    --mono:     'Share Tech Mono', monospace;
    --sans:     'Exo 2', sans-serif;
}

/* ─── RESET / BASE ───────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
    background: var(--bg);
    color: var(--text);
    font-family: var(--sans);
    font-size: 14px;
    min-height: 100vh;
    background-image:
        linear-gradient(rgba(0,200,255,.03) 1px, transparent 1px),
        linear-gradient(90deg, rgba(0,200,255,.03) 1px, transparent 1px);
    background-size: 40px 40px;
}

/* ─── HEADER ─────────────────────────────── */
header {
    background: linear-gradient(135deg, #0d1e2e 0%, #091520 100%);
    border-bottom: 1px solid var(--border);
    padding: 1.2rem 2rem;
    display: flex;
    align-items: center;
    gap: 1.2rem;
    position: sticky;
    top: 0;
    z-index: 100;
    box-shadow: 0 4px 30px rgba(0,0,0,.5);
}
.header-icon {
    width: 42px; height: 42px;
    background: linear-gradient(135deg, var(--accent), #0066ff);
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.3rem;
    box-shadow: 0 0 16px rgba(0,200,255,.4);
    flex-shrink: 0;
}
header h1 { font-size: 1.25rem; font-weight: 800; letter-spacing: .04em; color: #fff; }
header p  { font-size: .75rem; color: var(--muted); font-family: var(--mono); }

/* ─── LAYOUT ─────────────────────────────── */
.container { max-width: 1400px; margin: 0 auto; padding: 1.5rem 1.5rem 3rem; }

/* ─── KPI CARDS ──────────────────────────── */
.kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1.8rem;
}
.kpi {
    background: var(--panel);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 1.1rem 1.4rem;
    display: flex;
    flex-direction: column;
    gap: .3rem;
    position: relative;
    overflow: hidden;
    transition: border-color .2s;
}
.kpi::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 2px;
    background: var(--kpi-color, var(--accent));
}
.kpi:hover { border-color: var(--kpi-color, var(--accent)); }
.kpi-label { font-size: .72rem; color: var(--muted); letter-spacing: .08em; text-transform: uppercase; }
.kpi-value { font-family: var(--mono); font-size: 2rem; color: #fff; line-height: 1; }
.kpi-sub   { font-size: .7rem; color: var(--muted); font-family: var(--mono); }

/* ─── SECTION TITLE ──────────────────────── */
.section-title {
    display: flex;
    align-items: center;
    gap: .7rem;
    margin-bottom: 1rem;
    font-weight: 700;
    font-size: .85rem;
    letter-spacing: .1em;
    text-transform: uppercase;
    color: var(--accent);
}
.section-title::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--border);
}

/* ─── GRÁFICOS ───────────────────────────── */
.charts-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(420px, 1fr));
    gap: 1.2rem;
    margin-bottom: 2rem;
}
.chart-card {
    background: var(--panel);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 1.2rem 1.4rem 1rem;
    display: flex;
    flex-direction: column;
    gap: .7rem;
}
.chart-card h3 {
    font-size: .78rem;
    color: var(--muted);
    letter-spacing: .08em;
    text-transform: uppercase;
    font-weight: 600;
}
.chart-card canvas { width: 100% !important; }

/* ─── FILTROS / TOOLBAR ──────────────────── */
.toolbar {
    background: var(--panel);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 1rem 1.2rem;
    margin-bottom: 1rem;
    display: flex;
    flex-wrap: wrap;
    gap: .8rem;
    align-items: flex-end;
}
.field { display: flex; flex-direction: column; gap: .3rem; }
.field label { font-size: .68rem; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
.field select, .field input {
    background: #0a1a28;
    border: 1px solid var(--border);
    border-radius: 7px;
    color: var(--text);
    padding: .45rem .75rem;
    font-family: var(--sans);
    font-size: .82rem;
    outline: none;
    min-width: 160px;
    transition: border-color .2s;
}
.field select:focus, .field input:focus { border-color: var(--accent); }
.field select option { background: #0d1620; }

.btn {
    padding: .48rem 1.1rem;
    border-radius: 7px;
    border: none;
    font-family: var(--sans);
    font-size: .82rem;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    transition: all .15s;
    letter-spacing: .03em;
}
.btn-primary { background: var(--accent); color: #000; }
.btn-primary:hover { background: #33d4ff; box-shadow: 0 0 14px rgba(0,200,255,.4); }
.btn-success { background: var(--accent3); color: #000; }
.btn-success:hover { background: #55ffaa; box-shadow: 0 0 14px rgba(57,255,133,.35); }
.btn-ghost   { background: transparent; color: var(--muted); border: 1px solid var(--border); }
.btn-ghost:hover { border-color: var(--muted); color: var(--text); }

/* ─── TABLA ──────────────────────────────── */
.table-wrapper {
    background: var(--panel);
    border: 1px solid var(--border);
    border-radius: 14px;
    overflow: hidden;
}
.table-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: .9rem 1.2rem;
    border-bottom: 1px solid var(--border);
    gap: 1rem;
    flex-wrap: wrap;
}
.table-header span { font-size: .78rem; color: var(--muted); font-family: var(--mono); }
.table-scroll { overflow-x: auto; }

table { width: 100%; border-collapse: collapse; }
thead th {
    padding: .7rem 1rem;
    text-align: left;
    font-size: .68rem;
    letter-spacing: .1em;
    text-transform: uppercase;
    color: var(--muted);
    background: #0a1620;
    border-bottom: 1px solid var(--border);
    white-space: nowrap;
    font-weight: 600;
}
tbody tr {
    border-bottom: 1px solid rgba(26,46,68,.6);
    transition: background .12s;
}
tbody tr:hover { background: rgba(0,200,255,.04); }
tbody tr:last-child { border-bottom: none; }
tbody td {
    padding: .6rem 1rem;
    font-size: .82rem;
    vertical-align: middle;
    white-space: nowrap;
}
.td-valor {
    font-family: var(--mono);
    font-size: .9rem;
    color: var(--accent2);
    text-align: right;
}
.td-fecha { font-family: var(--mono); font-size: .75rem; color: var(--muted); }
.badge {
    display: inline-block;
    padding: .18rem .55rem;
    border-radius: 20px;
    font-size: .65rem;
    font-weight: 700;
    letter-spacing: .05em;
    text-transform: uppercase;
}
.badge-tension  { background: rgba(0,200,255,.15); color: var(--accent); }
.badge-corriente{ background: rgba(247,201,72,.15); color: var(--accent2); }
.badge-potencia { background: rgba(57,255,133,.15); color: var(--accent3); }
.badge-coseno   { background: rgba(200,100,255,.15); color: #c864ff; }
.badge-frecuencia{ background: rgba(255,100,100,.15); color: #ff8080; }
.badge-default  { background: rgba(100,120,140,.15); color: var(--muted); }

.empty-state {
    text-align: center;
    padding: 3rem;
    color: var(--muted);
    font-family: var(--mono);
    font-size: .82rem;
}

/* ─── FOOTER ─────────────────────────────── */
footer {
    border-top: 1px solid var(--border);
    padding: 1rem 2rem;
    text-align: center;
    font-size: .68rem;
    color: var(--muted);
    font-family: var(--mono);
}

@media (max-width: 600px) {
    .charts-grid { grid-template-columns: 1fr; }
    header h1 { font-size: 1rem; }
}
</style>
</head>
<body>

<!-- ── HEADER ──────────────────────────────────────────── -->
<header>
    <div class="header-icon">⚡</div>
    <div>
        <h1>Estaciones de Media Tensión</h1>
        <p>MONITOREO EN TIEMPO REAL · TP MODELADO DE DATOS</p>
    </div>
</header>

<div class="container">

    <!-- ── KPI CARDS ──────────────────────────────────── -->
    <div class="kpi-grid" style="margin-top:1.5rem">
        <div class="kpi" style="--kpi-color:var(--accent)">
            <span class="kpi-label">Mediciones Totales</span>
            <span class="kpi-value"><?= number_format($total_mediciones) ?></span>
            <span class="kpi-sub">registros en BD</span>
        </div>
        <div class="kpi" style="--kpi-color:var(--accent2)">
            <span class="kpi-label">Estaciones Activas</span>
            <span class="kpi-value"><?= $total_estaciones ?></span>
            <span class="kpi-sub">nodos monitoreados</span>
        </div>
        <div class="kpi" style="--kpi-color:var(--accent3)">
            <span class="kpi-label">Tipos de Sensor</span>
            <span class="kpi-value"><?= $total_sensores ?></span>
            <span class="kpi-sub">instrumentos definidos</span>
        </div>
        <div class="kpi" style="--kpi-color:#c864ff">
            <span class="kpi-label">Última Medición</span>
            <span class="kpi-value" style="font-size:1.1rem;padding-top:.25rem">
                <?= $ultima_medicion ? date('d/m H:i', strtotime($ultima_medicion)) : '—' ?>
            </span>
            <span class="kpi-sub"><?= $ultima_medicion ? date('Y', strtotime($ultima_medicion)) : '' ?></span>
        </div>
    </div>

    <!-- ── GRÁFICOS ────────────────────────────────────── -->
    <div class="section-title">📊 Gráficos</div>
    <div class="charts-grid">

        <div class="chart-card">
            <h3>Sensores por Estación</h3>
            <canvas id="g1" height="200"></canvas>
        </div>

        <div class="chart-card">
            <h3>Corriente hoy — Villa Ballester (A)</h3>
            <canvas id="g2" height="200"></canvas>
        </div>

        <div class="chart-card">
            <h3>Potencia hoy — Villa Ballester (kW)</h3>
            <canvas id="g3" height="200"></canvas>
        </div>

        <div class="chart-card">
            <h3>Tensión mínima en Abril — Villa Ballester (V)</h3>
            <canvas id="g4" height="200"></canvas>
        </div>

    </div>

    <!-- ── VISTA DE DATOS ──────────────────────────────── -->
    <div class="section-title">📋 Vista de Datos</div>

    <!-- Filtros -->
    <form method="GET" action="">
    <div class="toolbar">
        <div class="field">
            <label>Estación</label>
            <select name="estacion">
                <option value="0">— Todas —</option>
                <?php foreach ($estaciones as $e): ?>
                <option value="<?= $e['id'] ?>" <?= $filtro_estacion == $e['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($e['nombre']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label>Tipo de Magnitud</label>
            <select name="unidad">
                <option value="0">— Todas —</option>
                <?php foreach ($unidades as $u): ?>
                <option value="<?= $u['id'] ?>" <?= $filtro_unidad == $u['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($u['nombre']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label>Fecha</label>
            <input type="date" name="fecha" value="<?= htmlspecialchars($filtro_fecha) ?>">
        </div>
        <button type="submit" class="btn btn-primary">🔍 Filtrar</button>
        <a href="?" class="btn btn-ghost">✕ Limpiar</a>
    </div>
    </form>

    <!-- Tabla -->
    <div class="table-wrapper">
        <div class="table-header">
            <span><?= count($mediciones) ?> registros mostrados (máx. 200)</span>
            <?php
            // Armar URL de exportación con los mismos filtros
            $exp_params = http_build_query([
                'export'   => 'csv',
                'estacion' => $filtro_estacion,
                'unidad'   => $filtro_unidad,
                'fecha'    => $filtro_fecha,
            ]);
            ?>
            <a href="?<?= $exp_params ?>" class="btn btn-success">⬇ Exportar CSV</a>
        </div>

        <div class="table-scroll">
        <?php if (empty($mediciones)): ?>
            <div class="empty-state">No hay mediciones que coincidan con los filtros aplicados.</div>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Estación</th>
                    <th>Localidad</th>
                    <th>Sensor</th>
                    <th>Unidad</th>
                    <th style="text-align:right">Valor</th>
                    <th>Fecha / Hora</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($mediciones as $m):
                // Badge dinámico según tipo de unidad
                $u = strtolower($m['unidad']);
                $badge = 'badge-default';
                if (str_contains($u, 'tensión'))    $badge = 'badge-tension';
                elseif (str_contains($u, 'corriente')) $badge = 'badge-corriente';
                elseif (str_contains($u, 'potencia'))  $badge = 'badge-potencia';
                elseif (str_contains($u, 'coseno'))    $badge = 'badge-coseno';
                elseif (str_contains($u, 'frecuencia'))$badge = 'badge-frecuencia';
            ?>
                <tr>
                    <td><?= htmlspecialchars($m['estacion']) ?></td>
                    <td><?= htmlspecialchars($m['localidad']) ?></td>
                    <td><?= htmlspecialchars($m['sensor']) ?></td>
                    <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($m['unidad']) ?></span></td>
                    <td class="td-valor"><?= number_format($m['valor'], 2) ?></td>
                    <td class="td-fecha"><?= $m['fecha_hora'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
        </div>
    </div>

</div><!-- /container -->

<footer>
    TP MODELADO DE DATOS · ESTACIONES MT · PHP + MySQL + Chart.js
    · <?= date('Y') ?>
</footer>

<!-- ── CHART.JS INIT ────────────────────────────────────── -->
<script>
Chart.defaults.color          = '#4a6880';
Chart.defaults.borderColor    = '#1a2e44';
Chart.defaults.font.family    = "'Exo 2', sans-serif";
Chart.defaults.plugins.legend.display = false;

const ACCENT  = '#00c8ff';
const ACCENT2 = '#f7c948';
const ACCENT3 = '#39ff85';
const PURPLE  = '#c864ff';

// ── Gráfico 1: Sensores por estación (barras horizontales)
new Chart(document.getElementById('g1'), {
    type: 'bar',
    data: {
        labels: <?= $j($g1_labels) ?>,
        datasets: [{
            data: <?= $j($g1_data) ?>,
            backgroundColor: ACCENT + '33',
            borderColor: ACCENT,
            borderWidth: 2,
            borderRadius: 5,
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        plugins: { tooltip: { callbacks: {
            label: ctx => ' ' + ctx.raw + ' sensores'
        }}},
        scales: {
            x: { grid: { color: '#1a2e4455' }, ticks: { stepSize: 1 } },
            y: { grid: { display: false } }
        }
    }
});

// ── Gráfico 2: Corriente hoy — línea
new Chart(document.getElementById('g2'), {
    type: 'line',
    data: {
        labels: <?= $j($g2_labels) ?>,
        datasets: [{
            data: <?= $j($g2_data) ?>,
            borderColor: ACCENT2,
            backgroundColor: ACCENT2 + '18',
            borderWidth: 2,
            pointBackgroundColor: ACCENT2,
            pointRadius: 4,
            tension: .35,
            fill: true,
        }]
    },
    options: {
        responsive: true,
        plugins: { tooltip: { callbacks: { label: ctx => ' ' + ctx.raw + ' A' }}},
        scales: {
            x: { grid: { color: '#1a2e4455' } },
            y: { grid: { color: '#1a2e4455' }, ticks: { callback: v => v + ' A' } }
        }
    }
});

// ── Gráfico 3: Potencia hoy — barras
new Chart(document.getElementById('g3'), {
    type: 'bar',
    data: {
        labels: <?= $j($g3_labels) ?>,
        datasets: [{
            data: <?= $j($g3_data) ?>,
            backgroundColor: ACCENT3 + '33',
            borderColor: ACCENT3,
            borderWidth: 2,
            borderRadius: 5,
        }]
    },
    options: {
        responsive: true,
        plugins: { tooltip: { callbacks: { label: ctx => ' ' + ctx.raw + ' kW' }}},
        scales: {
            x: { grid: { color: '#1a2e4455' } },
            y: { grid: { color: '#1a2e4455' }, ticks: { callback: v => v + ' kW' } }
        }
    }
});

// ── Gráfico 4: Tensión mínima abril — línea
new Chart(document.getElementById('g4'), {
    type: 'line',
    data: {
        labels: <?= $j($g4_labels) ?>,
        datasets: [{
            data: <?= $j($g4_data) ?>,
            borderColor: PURPLE,
            backgroundColor: PURPLE + '18',
            borderWidth: 2,
            pointBackgroundColor: PURPLE,
            pointRadius: 4,
            tension: .35,
            fill: true,
        }]
    },
    options: {
        responsive: true,
        plugins: { tooltip: { callbacks: { label: ctx => ' ' + ctx.raw + ' V' }}},
        scales: {
            x: { grid: { color: '#1a2e4455' } },
            y: { grid: { color: '#1a2e4455' }, ticks: { callback: v => v + ' V' } }
        }
    }
});
</script>
</body>
</html>