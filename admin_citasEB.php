<?php
session_start();

if (!isset($_SESSION["id_usuario"]) || !isset($_SESSION["nombre_usuario"])) {
    header("Location: login_admin.php");
    exit;
}

require_once __DIR__ . "/conexion.php";

$mensaje = "";
$error = "";

/* =========================================
   ELIMINAR UNA CITA
========================================= */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["eliminar"])) {
    $id_cita = filter_input(INPUT_POST, "id_cita", FILTER_VALIDATE_INT);

    if ($id_cita) {
        $stmt = mysqli_prepare(
            $conexion,
            "DELETE FROM citas WHERE id_cita = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id_cita);

        if (mysqli_stmt_execute($stmt)) {
            $mensaje = "La cita se eliminó correctamente.";
        } else {
            $error = "No se pudo eliminar la cita. Puede estar relacionada con otros registros.";
        }

        mysqli_stmt_close($stmt);
    } else {
        $error = "El identificador de la cita no es válido.";
    }
}

/* =========================================
   ACTUALIZAR UNA CITA
========================================= */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["guardar"])) {
    $id_cita = filter_input(INPUT_POST, "id_cita", FILTER_VALIDATE_INT);
    $id_cliente = filter_input(INPUT_POST, "id_cliente", FILTER_VALIDATE_INT);
    $id_servicio = filter_input(INPUT_POST, "id_servicio", FILTER_VALIDATE_INT);
    $fecha_cita = trim($_POST["fecha_cita"] ?? "");
    $hora_cita = trim($_POST["hora_cita"] ?? "");

    if (
        $id_cita &&
        $id_cliente &&
        $id_servicio &&
        $fecha_cita !== "" &&
        $hora_cita !== ""
    ) {
        /*
         * Se recuperan el precio y la duración actuales
         * del servicio seleccionado.
         */
        $stmtServicio = mysqli_prepare(
            $conexion,
            "SELECT precio, duracion
             FROM servicios
             WHERE id_servicio = ?"
        );

        mysqli_stmt_bind_param($stmtServicio, "i", $id_servicio);
        mysqli_stmt_execute($stmtServicio);
        mysqli_stmt_bind_result($stmtServicio, $precio_servicio, $duracion_servicio);

        $servicioExiste = mysqli_stmt_fetch($stmtServicio);
        mysqli_stmt_close($stmtServicio);

        if ($servicioExiste) {
            $stmt = mysqli_prepare(
                $conexion,
                "UPDATE citas
                 SET id_cliente = ?,
                     id_servicio = ?,
                     fecha_cita = ?,
                     hora_cita = ?,
                     precio = ?,
                     duracion = ?
                 WHERE id_cita = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "iissdii",
                $id_cliente,
                $id_servicio,
                $fecha_cita,
                $hora_cita,
                $precio_servicio,
                $duracion_servicio,
                $id_cita
            );

            if (mysqli_stmt_execute($stmt)) {
                $mensaje = "La cita se actualizó correctamente.";
            } else {
                $error = "No se pudo actualizar la cita. Revisa que el horario sea válido.";
            }

            mysqli_stmt_close($stmt);
        } else {
            $error = "El servicio seleccionado no existe.";
        }
    } else {
        $error = "Completa todos los campos para actualizar la cita.";
    }
}

/* =========================================
   CONSULTAR CLIENTES
========================================= */
$clientes = mysqli_query(
    $conexion,
    "SELECT id_cliente, nombre
     FROM clientes
     ORDER BY nombre ASC"
);

if (!$clientes) {
    die("Error al consultar los clientes. Verifica la estructura de la tabla clientes.");
}

$listaClientes = [];

while ($cliente = mysqli_fetch_assoc($clientes)) {
    $listaClientes[] = $cliente;
}

/* =========================================
   CONSULTAR SERVICIOS
========================================= */
$servicios = mysqli_query(
    $conexion,
    "SELECT id_servicio, nombre, precio, duracion
     FROM servicios
     ORDER BY nombre ASC"
);

if (!$servicios) {
    die("Error al consultar los servicios. Verifica que la tabla servicios tenga los campos nombre, precio y duracion.");
}

$listaServicios = [];

while ($servicio = mysqli_fetch_assoc($servicios)) {
    $listaServicios[] = $servicio;
}

/* =========================================
   CONSULTAR CITAS
========================================= */
$sql = "
    SELECT
        c.id_cita,
        c.id_cliente,
        c.id_servicio,
        c.fecha_cita,
        c.hora_cita,
        c.precio,
        c.duracion,
        cl.nombre AS nombre_cliente,
        s.nombre AS nombre_servicio
    FROM citas c
    INNER JOIN clientes cl
        ON c.id_cliente = cl.id_cliente
    INNER JOIN servicios s
        ON c.id_servicio = s.id_servicio
    ORDER BY c.fecha_cita DESC, c.hora_cita DESC
";

$resultado = mysqli_query($conexion, $sql);

if (!$resultado) {
    die("Error al consultar las citas. Verifica que los nombres de las columnas coincidan con tu base de datos.");
}

function escapar($valor) {
    return htmlspecialchars((string)($valor ?? ""), ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administrar citas | LUMA</title>

    <style>
        :root {
            --rosa-claro: #fff7fc;
            --rosa-fondo: #fff0f8;
            --rosa: #f3c4dc;
            --rosa-medio: #d98ab5;
            --rosa-fuerte: #b83f91;
            --morado: #7b68c8;
            --negro: #302b38;
            --gris: #6f6873;
            --blanco: #ffffff;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            background: var(--rosa-claro);
            color: var(--negro);
        }

        header {
            background: var(--blanco);
            padding: 22px 35px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            box-shadow: 0 3px 15px rgba(184, 63, 145, 0.10);
        }

        .logo {
            font-family: Georgia, serif;
            font-size: 30px;
            color: var(--rosa-fuerte);
            letter-spacing: 3px;
            margin: 0;
        }

        .subtitulo {
            color: var(--gris);
            font-size: 12px;
            letter-spacing: 2px;
            margin-top: 5px;
        }

        .btn-volver {
            display: inline-block;
            padding: 11px 18px;
            border-radius: 25px;
            background: var(--rosa-fuerte);
            color: white;
            text-decoration: none;
            font-weight: bold;
        }

        .btn-volver:hover {
            background: var(--morado);
        }

        main {
            width: 95%;
            max-width: 1250px;
            margin: 35px auto;
        }

        .titulo {
            text-align: center;
            margin-bottom: 30px;
        }

        .titulo h2 {
            font-family: Georgia, serif;
            font-size: 34px;
            color: var(--rosa-fuerte);
            margin-bottom: 8px;
        }

        .titulo p {
            color: var(--gris);
        }

        .mensaje,
        .error {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
        }

        .mensaje {
            background: #e5f7e9;
            color: #236b35;
        }

        .error {
            background: #ffe6ed;
            color: #a51f4b;
        }

        .contenedor-tabla {
            background: white;
            padding: 20px;
            border-radius: 20px;
            box-shadow: 0 5px 22px rgba(184, 63, 145, 0.10);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        th {
            background: var(--rosa);
            color: var(--negro);
            padding: 15px 12px;
            text-align: left;
        }

        td {
            padding: 13px 12px;
            border-bottom: 1px solid #f5dfeb;
            vertical-align: middle;
        }

        tr:hover td {
            background: #fffafd;
        }

        input,
        select {
            width: 100%;
            padding: 9px;
            margin: 4px 0;
            border: 1px solid var(--rosa);
            border-radius: 8px;
            font-size: 13px;
            background: white;
            color: var(--negro);
        }

        input:focus,
        select:focus {
            outline: 2px solid var(--rosa-medio);
            border-color: var(--rosa-fuerte);
        }

        .acciones {
            min-width: 180px;
        }

        button {
            border: none;
            padding: 9px 13px;
            border-radius: 20px;
            cursor: pointer;
            font-weight: bold;
            margin: 3px 0;
        }

        .btn-guardar {
            background: var(--rosa-fuerte);
            color: white;
        }

        .btn-eliminar {
            background: #f9e0e9;
            color: #a51f4b;
        }

        .btn-guardar:hover {
            background: var(--morado);
        }

        .btn-eliminar:hover {
            background: #f3c4dc;
        }

        .sin-citas {
            text-align: center;
            padding: 35px;
            color: var(--gris);
        }

        footer {
            text-align: center;
            color: var(--gris);
            padding: 25px;
            font-size: 13px;
        }

        @media (max-width: 600px) {
            header {
                padding: 20px;
            }

            .logo {
                font-size: 25px;
            }

            .titulo h2 {
                font-size: 28px;
            }

            main {
                width: 96%;
                margin: 25px auto;
            }

            .contenedor-tabla {
                padding: 10px;
            }
        }
    </style>
</head>

<body>

<header>
    <div>
        <h1 class="logo">LUMA</h1>
        <div class="subtitulo">ESTUDIO DE BELLEZA</div>
    </div>

    <a class="btn-volver" href="adminEB.php">
        ← Volver al panel
    </a>
</header>

<main>

    <div class="titulo">
        <h2>Administrar citas</h2>
        <p>Consulta y administra las citas de tus clientes.</p>
    </div>

    <?php if ($mensaje !== ""): ?>
        <div class="mensaje">
            <?= escapar($mensaje) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?= escapar($error) ?>
        </div>
    <?php endif; ?>

    <section class="contenedor-tabla">

        <?php if (mysqli_num_rows($resultado) > 0): ?>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Cliente</th>
                        <th>Servicio</th>
                        <th>Precio</th>
                        <th>Duración</th>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>

                <?php while ($cita = mysqli_fetch_assoc($resultado)): ?>

                    <tr>
                        <form method="POST" action="admin_citasEB.php">

                            <td>
                                <?= escapar($cita["id_cita"]) ?>

                                <input
                                    type="hidden"
                                    name="id_cita"
                                    value="<?= escapar($cita["id_cita"]) ?>"
                                >
                            </td>

                            <td>
                                <select name="id_cliente" required>
                                    <?php foreach ($listaClientes as $cliente): ?>
                                        <option
                                            value="<?= escapar($cliente["id_cliente"]) ?>"
                                            <?= (int)$cliente["id_cliente"] === (int)$cita["id_cliente"] ? "selected" : "" ?>
                                        >
                                            <?= escapar($cliente["nombre"]) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>

                            <td>
                                <select name="id_servicio" required>
                                    <?php foreach ($listaServicios as $servicio): ?>
                                        <option
                                            value="<?= escapar($servicio["id_servicio"]) ?>"
                                            <?= (int)$servicio["id_servicio"] === (int)$cita["id_servicio"] ? "selected" : "" ?>
                                        >
                                            <?= escapar($servicio["nombre"]) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>

                            <td>
                                $<?= number_format((float)$cita["precio"], 2) ?>
                            </td>

                            <td>
                                <?= escapar($cita["duracion"]) ?> min
                            </td>

                            <td>
                                <input
                                    type="date"
                                    name="fecha_cita"
                                    value="<?= escapar($cita["fecha_cita"]) ?>"
                                    required
                                >
                            </td>

                            <td>
                                <input
                                    type="time"
                                    name="hora_cita"
                                    value="<?= escapar(substr((string)$cita["hora_cita"], 0, 5)) ?>"
                                    required
                                >
                            </td>

                            <td class="acciones">
                                <button
                                    type="submit"
                                    name="guardar"
                                    class="btn-guardar"
                                >
                                    Guardar cambios
                                </button>

                                <button
                                    type="submit"
                                    name="eliminar"
                                    class="btn-eliminar"
                                    formnovalidate
                                    onclick="return confirm('¿Seguro que deseas eliminar esta cita?');"
                                >
                                    Eliminar
                                </button>
                            </td>

                        </form>
                    </tr>

                <?php endwhile; ?>

                </tbody>
            </table>

        <?php else: ?>

            <div class="sin-citas">
                <h3>💗 Todavía no hay citas registradas</h3>
                <p>Cuando se registren citas, aparecerán aquí.</p>
            </div>

        <?php endif; ?>

    </section>

</main>

<footer>
    © <?= date("Y") ?> LUMA | Estudio de Belleza
</footer>

</body>
</html>