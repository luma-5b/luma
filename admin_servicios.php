<?php
session_start();

if (
    !isset($_SESSION["id_usuario"]) ||
    !isset($_SESSION["nombre_usuario"])
) {
    header("Location: login_admin.php");
    exit;
}

require_once __DIR__ . "/conexion.php";

$mensaje = "";
$error = "";

/* ESCAPAR TEXTO PARA MOSTRARLO DE FORMA SEGURA */
function limpiar($dato) {
    return htmlspecialchars((string)$dato, ENT_QUOTES, "UTF-8");
}

/* CONSULTAR CATEGORÍAS */
$categorias = [];

$sqlCategorias = "SELECT id_categoria, nombre_categoria
                  FROM categorias
                  ORDER BY nombre_categoria ASC";

$resultadoCategorias = mysqli_query($conexion, $sqlCategorias);

if ($resultadoCategorias) {
    while ($fila = mysqli_fetch_assoc($resultadoCategorias)) {
        $categorias[] = $fila;
    }
} else {
    $error = "No se pudieron consultar las categorías.";
}

/* ELIMINAR SERVICIO */
if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["eliminar_servicio"])) {

    $id = filter_var(
        $_POST["id_servicio"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$id || $id < 1) {
        $error = "El servicio seleccionado no es válido.";
    } else {
        $stmt = mysqli_prepare(
            $conexion,
            "DELETE FROM servicios WHERE id_servicio = ?"
        );

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $id);

            if (mysqli_stmt_execute($stmt)) {
                if (mysqli_stmt_affected_rows($stmt) > 0) {
                    $mensaje = "Servicio eliminado correctamente.";
                } else {
                    $error = "No se encontró el servicio seleccionado.";
                }
            } else {
                $error = "No se pudo eliminar el servicio. Puede estar relacionado con una cita existente.";
            }

            mysqli_stmt_close($stmt);
        } else {
            $error = "No se pudo preparar la eliminación.";
        }
    }
}

/* AGREGAR O EDITAR SERVICIO */
if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["guardar_servicio"])) {

    $id = filter_var(
        $_POST["id_servicio"] ?? 0,
        FILTER_VALIDATE_INT
    );

    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $precio = $_POST["precio"] ?? "";
    $duracion = filter_var(
        $_POST["duracion"] ?? null,
        FILTER_VALIDATE_INT
    );
    $id_categoria = filter_var(
        $_POST["id_categoria"] ?? null,
        FILTER_VALIDATE_INT
    );
    $imagen = trim($_POST["imagen"] ?? "");

    if (
        $nombre === "" ||
        !is_numeric($precio) ||
        (float)$precio < 0 ||
        !$duracion ||
        $duracion < 1 ||
        !$id_categoria ||
        $id_categoria < 1
    ) {
        $error = "Completa correctamente el nombre, precio, duración y categoría.";
    } elseif (mb_strlen($nombre) > 100 || mb_strlen($descripcion) > 255 || mb_strlen($imagen) > 255) {
        $error = "Revisa la longitud del nombre, la descripción o la imagen.";
    } else {
        /* VERIFICAR QUE LA CATEGORÍA EXISTA */
        $categoriaValida = false;

        foreach ($categorias as $categoria) {
            if ((int)$categoria["id_categoria"] === (int)$id_categoria) {
                $categoriaValida = true;
                break;
            }
        }

        if (!$categoriaValida) {
            $error = "Selecciona una categoría válida.";
        } else {
            $precio = (float)$precio;

            if ($id > 0) {
                /* ACTUALIZAR SERVICIO */
                $sql = "UPDATE servicios
                        SET id_categoria = ?,
                            nombre = ?,
                            descripcion = ?,
                            precio = ?,
                            duracion = ?,
                            imagen = ?
                        WHERE id_servicio = ?";

                $stmt = mysqli_prepare($conexion, $sql);

                if ($stmt) {
                    mysqli_stmt_bind_param(
                        $stmt,
                        "issdisi",
                        $id_categoria,
                        $nombre,
                        $descripcion,
                        $precio,
                        $duracion,
                        $imagen,
                        $id
                    );

                    if (mysqli_stmt_execute($stmt)) {
                        $mensaje = "Servicio actualizado correctamente.";
                    } else {
                        $error = "No se pudo actualizar el servicio.";
                    }

                    mysqli_stmt_close($stmt);
                } else {
                    $error = "No se pudo preparar la actualización.";
                }
            } else {
                /* INSERTAR SERVICIO */
                $sql = "INSERT INTO servicios
                        (id_categoria, nombre, descripcion, precio, duracion, imagen)
                        VALUES (?, ?, ?, ?, ?, ?)";

                $stmt = mysqli_prepare($conexion, $sql);

                if ($stmt) {
                    mysqli_stmt_bind_param(
                        $stmt,
                        "issdis",
                        $id_categoria,
                        $nombre,
                        $descripcion,
                        $precio,
                        $duracion,
                        $imagen
                    );

                    if (mysqli_stmt_execute($stmt)) {
                        $mensaje = "Servicio agregado correctamente.";
                    } else {
                        $error = "No se pudo agregar el servicio.";
                    }

                    mysqli_stmt_close($stmt);
                } else {
                    $error = "No se pudo preparar el registro.";
                }
            }
        }
    }
}

/* OBTENER SERVICIO PARA EDITAR */
$servicioEditar = null;

if (isset($_GET["editar"])) {
    $idEditar = filter_var($_GET["editar"], FILTER_VALIDATE_INT);

    if ($idEditar && $idEditar > 0) {
        $stmt = mysqli_prepare(
            $conexion,
            "SELECT id_servicio, id_categoria, nombre, descripcion, precio, duracion, imagen
             FROM servicios
             WHERE id_servicio = ?"
        );

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $idEditar);
            mysqli_stmt_execute($stmt);

            $resultadoEditar = mysqli_stmt_get_result($stmt);
            $servicioEditar = mysqli_fetch_assoc($resultadoEditar);

            mysqli_stmt_close($stmt);
        }
    }
}

/* CONSULTAR TODOS LOS SERVICIOS */
$sqlServicios = "SELECT
                    s.id_servicio,
                    s.nombre,
                    s.descripcion,
                    s.precio,
                    s.duracion,
                    s.imagen,
                    s.id_categoria,
                    c.nombre_categoria
                 FROM servicios s
                 INNER JOIN categorias c
                    ON s.id_categoria = c.id_categoria
                 ORDER BY s.id_servicio DESC";

$resultadoServicios = mysqli_query($conexion, $sqlServicios);

if (!$resultadoServicios) {
    $error = "No se pudieron consultar los servicios. Verifica la estructura de tus tablas.";
}

$nombreAdmin = limpiar($_SESSION["nombre_usuario"]);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administrar servicios | LUMA</title>

    <style>
        :root {
            --rosa-claro: #fff7fc;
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
            background: var(--rosa-claro);
            color: var(--negro);
            font-family: Arial, Helvetica, sans-serif;
        }

        header {
            background: var(--blanco);
            padding: 18px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            box-shadow: 0 3px 15px #b83f9112;
        }

        .logo {
            font-family: Georgia, serif;
            color: var(--rosa-fuerte);
            font-size: 30px;
            font-weight: bold;
            letter-spacing: 3px;
        }

        .logo small {
            display: block;
            font-family: Arial, sans-serif;
            font-size: 10px;
            letter-spacing: 3px;
            text-align: center;
            color: var(--gris);
        }

        .enlaces {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .boton {
            display: inline-block;
            border: none;
            border-radius: 20px;
            padding: 11px 17px;
            font-size: 14px;
            text-decoration: none;
            cursor: pointer;
            font-weight: bold;
        }

        .boton-principal {
            background: var(--rosa-fuerte);
            color: white;
        }

        .boton-secundario {
            background: var(--rosa);
            color: var(--negro);
        }

        .boton-editar {
            background: var(--morado);
            color: white;
        }

        .boton-eliminar {
            background: #b83250;
            color: white;
        }

        main {
            width: 94%;
            max-width: 1250px;
            margin: 35px auto;
        }

        h1 {
            font-family: Georgia, serif;
            color: var(--rosa-fuerte);
            font-size: 34px;
            margin-bottom: 8px;
        }

        .subtitulo {
            color: var(--gris);
            margin-bottom: 25px;
        }

        .tarjeta {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 20px #b83f9110;
        }

        h2 {
            color: var(--rosa-fuerte);
            font-family: Georgia, serif;
            margin-top: 0;
        }

        .formulario {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 17px;
        }

        .campo {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .campo-completo {
            grid-column: 1 / -1;
        }

        label {
            font-weight: bold;
            font-size: 14px;
        }

        input, textarea, select {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--rosa);
            border-radius: 10px;
            background: #fffafd;
            color: var(--negro);
            font-size: 14px;
        }

        textarea {
            resize: vertical;
            min-height: 85px;
        }

        input:focus, textarea:focus, select:focus {
            outline: 2px solid var(--rosa-medio);
        }

        .acciones-formulario {
            grid-column: 1 / -1;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .mensaje {
            background: #e4f7e8;
            color: #226b37;
            padding: 14px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .error {
            background: #ffe8ed;
            color: #a51f43;
            padding: 14px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .tabla-contenedor {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        th {
            background: #fce0ee;
            color: var(--rosa-fuerte);
            padding: 14px;
            text-align: left;
        }

        td {
            padding: 13px;
            border-bottom: 1px solid #f5ddeb;
            vertical-align: middle;
        }

        tr:hover td {
            background: #fffafd;
        }

        .imagen-servicio {
            width: 75px;
            height: 65px;
            object-fit: contain;
            border-radius: 10px;
            background: var(--rosa-claro);
        }

        .acciones-tabla {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .acciones-tabla form {
            margin: 0;
        }

        .acciones-tabla .boton {
            padding: 9px 12px;
        }

        footer {
            text-align: center;
            padding: 25px;
            color: var(--gris);
        }

        @media (max-width: 650px) {
            .formulario {
                grid-template-columns: 1fr;
            }

            .campo-completo,
            .acciones-formulario {
                grid-column: auto;
            }

            h1 {
                font-size: 28px;
            }

            .tarjeta {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<header>
    <div class="logo">
        LUMA
        <small>ESTUDIO DE BELLEZA</small>
    </div>

    <div class="enlaces">
        <a class="boton boton-secundario" href="adminEB.php">
            Volver al panel
        </a>

        <a class="boton boton-principal" href="loginEB.php">
            Cerrar sesión
        </a>
    </div>
</header>

<main>

    <h1>Administración de servicios 💗</h1>

    <p class="subtitulo">
        Bienvenida, <?= $nombreAdmin ?>. Administra los servicios de LUMA.
    </p>

    <?php if ($mensaje !== ""): ?>
        <div class="mensaje"><?= limpiar($mensaje) ?></div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="error"><?= limpiar($error) ?></div>
    <?php endif; ?>

    <section class="tarjeta">
        <h2>
            <?= $servicioEditar ? "Editar servicio" : "Agregar un nuevo servicio" ?>
        </h2>

        <form method="POST" action="admin_servicios.php" class="formulario">

            <input
                type="hidden"
                name="id_servicio"
                value="<?= limpiar($servicioEditar["id_servicio"] ?? 0) ?>"
            >

            <div class="campo">
                <label for="nombre">Nombre del servicio</label>
                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    maxlength="100"
                    required
                    value="<?= limpiar($servicioEditar["nombre"] ?? "") ?>"
                    placeholder="Ej. Corte clásico"
                >
            </div>

            <div class="campo">
                <label for="id_categoria">Categoría</label>

                <select id="id_categoria" name="id_categoria" required>
                    <option value="">Selecciona una categoría</option>

                    <?php foreach ($categorias as $categoria): ?>
                        <option
                            value="<?= (int)$categoria["id_categoria"] ?>"
                            <?= isset($servicioEditar["id_categoria"]) &&
                                (int)$servicioEditar["id_categoria"] ===
                                (int)$categoria["id_categoria"]
                                ? "selected" : "" ?>
                        >
                            <?= limpiar($categoria["nombre_categoria"]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo campo-completo">
                <label for="descripcion">Descripción</label>
                <textarea
                    id="descripcion"
                    name="descripcion"
                    maxlength="255"
                    placeholder="Describe brevemente el servicio"
                ><?= limpiar($servicioEditar["descripcion"] ?? "") ?></textarea>
            </div>

            <div class="campo">
                <label for="precio">Precio ($)</label>
                <input
                    type="number"
                    id="precio"
                    name="precio"
                    min="0"
                    step="0.01"
                    required
                    value="<?= limpiar($servicioEditar["precio"] ?? "") ?>"
                    placeholder="180.00"
                >
            </div>

            <div class="campo">
                <label for="duracion">Duración (minutos)</label>
                <input
                    type="number"
                    id="duracion"
                    name="duracion"
                    min="1"
                    step="1"
                    required
                    value="<?= limpiar($servicioEditar["duracion"] ?? "") ?>"
                    placeholder="45"
                >
            </div>

            <div class="campo campo-completo">
                <label for="imagen">Imagen del servicio</label>
                <input
                    type="text"
                    id="imagen"
                    name="imagen"
                    maxlength="255"
                    value="<?= limpiar($servicioEditar["imagen"] ?? "") ?>"
                    placeholder="URL de la imagen o ruta del archivo"
                >
            </div>

            <div class="acciones-formulario">
                <button
                    type="submit"
                    name="guardar_servicio"
                    class="boton boton-principal"
                >
                    <?= $servicioEditar ? "Guardar cambios" : "Agregar servicio" ?>
                </button>

                <?php if ($servicioEditar): ?>
                    <a
                        href="admin_servicios.php"
                        class="boton boton-secundario"
                    >
                        Cancelar edición
                    </a>
                <?php endif; ?>
            </div>

        </form>
    </section>

    <section class="tarjeta">
        <h2>Servicios registrados ✨</h2>

        <div class="tabla-contenedor">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Imagen</th>
                        <th>Servicio</th>
                        <th>Categoría</th>
                        <th>Descripción</th>
                        <th>Precio</th>
                        <th>Duración</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($resultadoServicios && mysqli_num_rows($resultadoServicios) > 0): ?>

                        <?php while ($servicio = mysqli_fetch_assoc($resultadoServicios)): ?>
                            <tr>
                                <td><?= (int)$servicio["id_servicio"] ?></td>

                                <td>
                                    <?php if (!empty($servicio["imagen"])): ?>
                                        <img
                                            class="imagen-servicio"
                                            src="<?= limpiar($servicio["imagen"]) ?>"
                                            alt="<?= limpiar($servicio["nombre"]) ?>"
                                            loading="lazy"
                                        >
                                    <?php else: ?>
                                        Sin imagen
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <strong><?= limpiar($servicio["nombre"]) ?></strong>
                                </td>

                                <td><?= limpiar($servicio["nombre_categoria"]) ?></td>

                                <td><?= limpiar($servicio["descripcion"]) ?></td>

                                <td>
                                    $<?= number_format((float)$servicio["precio"], 2) ?>
                                </td>

                                <td><?= (int)$servicio["duracion"] ?> min</td>

                                <td>
                                    <div class="acciones-tabla">
                                        <a
                                            class="boton boton-editar"
                                            href="admin_servicios.php?editar=<?= (int)$servicio["id_servicio"] ?>"
                                        >
                                            Editar
                                        </a>

                                        <form
                                            method="POST"
                                            action="admin_servicios.php"
                                            onsubmit="return confirm('¿Seguro que deseas eliminar este servicio?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="id_servicio"
                                                value="<?= (int)$servicio["id_servicio"] ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="eliminar_servicio"
                                                class="boton boton-eliminar"
                                            >
                                                Eliminar
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="8">
                                Todavía no hay servicios registrados.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

<footer>
    LUMA | Estudio de Belleza 💗
</footer>

</body>
</html>