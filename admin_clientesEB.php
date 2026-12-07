<?php
session_start();

// Proteger el acceso a la página.
if (
    !isset($_SESSION["id_usuario"]) ||
    !isset($_SESSION["nombre_usuario"])
) {
    header("Location: login_admin.php");
    exit;
}

// Conexión a la base de datos.
require_once __DIR__ . "/conexion.php";

// Obtener el nombre del administrador.
$nombre_admin = htmlspecialchars(
    $_SESSION["nombre_usuario"],
    ENT_QUOTES,
    "UTF-8"
);

// Consultar los clientes registrados.
$sql = "SELECT
            id_cliente,
            nombre,
            telefono,
            correo,
            edad,
            genero,
            fecha_registro
        FROM clientes
        ORDER BY id_cliente DESC";

$resultado = mysqli_query($conexion, $sql);

$error = "";

if (!$resultado) {
    $error = "No fue posible consultar los clientes. Verifica la tabla clientes y sus campos.";
}

$total_clientes = $resultado
    ? mysqli_num_rows($resultado)
    : 0;
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Administrar clientes | LUMA</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: "Trebuchet MS", Arial, sans-serif;
            background: #fff7fc;
            color: #302b38;
            min-height: 100vh;
        }

        header {
            background: white;
            padding: 18px 6%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
            box-shadow: 0 3px 15px rgba(217, 138, 181, .13);
        }

        .marca {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .simbolo {
            width: 45px;
            height: 45px;
            border: 3px solid #168fbd;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: Georgia, serif;
            font-size: 29px;
            color: #b83f91;
        }

        .nombre-marca {
            font-family: Georgia, serif;
            font-size: 28px;
            letter-spacing: 4px;
            color: #b83f91;
        }

        .subtitulo-marca {
            font-size: 10px;
            letter-spacing: 2px;
            color: #6f6873;
            margin-top: 3px;
        }

        .botones-header {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .enlace {
            display: inline-block;
            text-decoration: none;
            padding: 10px 17px;
            border-radius: 25px;
            font-size: 14px;
            transition: .2s;
        }

        .volver {
            color: #b83f91;
            border: 1px solid #d98ab5;
        }

        .volver:hover {
            background: #fff0f8;
        }

        .salir {
            color: white;
            background: #b83f91;
        }

        .salir:hover {
            background: #7b68c8;
        }

        main {
            width: 92%;
            max-width: 1250px;
            margin: 40px auto;
        }

        .bienvenida {
            background: linear-gradient(
                135deg,
                #fce0ee,
                #fff7fc
            );
            border: 1px solid #f3c4dc;
            border-radius: 25px;
            padding: 30px;
            margin-bottom: 30px;
        }

        .etiqueta {
            color: #b83f91;
            font-size: 12px;
            letter-spacing: 3px;
            margin-bottom: 12px;
        }

        h1 {
            font-family: Georgia, serif;
            font-weight: normal;
            font-size: clamp(27px, 4vw, 36px);
            margin-bottom: 12px;
        }

        .bienvenida p {
            color: #6f6873;
            line-height: 1.7;
        }

        .resumen {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            background: white;
            border: 1px solid #f3c4dc;
            border-radius: 20px;
            padding: 24px;
            margin-bottom: 25px;
            box-shadow: 0 5px 18px rgba(217, 138, 181, .07);
        }

        .resumen h2 {
            font-family: Georgia, serif;
            font-size: 21px;
            font-weight: normal;
            margin-bottom: 7px;
        }

        .resumen p {
            color: #6f6873;
            font-size: 14px;
        }

        .cantidad {
            background: #fff0f8;
            color: #b83f91;
            border-radius: 15px;
            padding: 15px 22px;
            text-align: center;
        }

        .cantidad strong {
            display: block;
            font-family: Georgia, serif;
            font-size: 30px;
        }

        .cantidad span {
            font-size: 12px;
        }

        .tabla-contenedor {
            background: white;
            border: 1px solid #f3c4dc;
            border-radius: 20px;
            padding: 22px;
            box-shadow: 0 7px 22px rgba(217, 138, 181, .08);
        }

        .titulo-tabla {
            font-family: Georgia, serif;
            font-size: 24px;
            font-weight: normal;
            margin-bottom: 20px;
        }

        .tabla-scroll {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        thead {
            background: #fff0f8;
        }

        th {
            color: #9f337b;
            font-size: 13px;
            text-align: left;
            padding: 15px 12px;
            white-space: nowrap;
        }

        td {
            padding: 15px 12px;
            border-bottom: 1px solid #f9e5f0;
            font-size: 13px;
            color: #504653;
        }

        tbody tr:hover {
            background: #fffafd;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .identificador {
            color: #b83f91;
            font-weight: bold;
        }

        .sin-registros {
            text-align: center;
            padding: 35px 15px;
            color: #6f6873;
            line-height: 1.8;
        }

        .sin-registros .icono {
            font-size: 35px;
            margin-bottom: 10px;
        }

        .error {
            padding: 18px;
            border-radius: 15px;
            background: #fff0f0;
            color: #a52c5d;
            line-height: 1.7;
        }

        footer {
            text-align: center;
            color: #6f6873;
            font-size: 12px;
            padding: 25px 15px;
            line-height: 1.8;
        }

        @media (max-width: 600px) {
            header {
                padding: 16px 5%;
            }

            main {
                margin: 25px auto;
            }

            .bienvenida {
                padding: 23px;
            }

            .resumen {
                padding: 20px;
            }

            .tabla-contenedor {
                padding: 15px;
            }

            .botones-header {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<header>

    <div class="marca">

        <div class="simbolo">L</div>

        <div>
            <div class="nombre-marca">LUMA</div>

            <div class="subtitulo-marca">
                ESTUDIO DE BELLEZA
            </div>
        </div>

    </div>

    <div class="botones-header">

        <a class="enlace volver" href="adminEB.php">
            ← Volver al panel
        </a>

        <a class="enlace salir" href="loginEB.php">
            Cerrar sesión
        </a>

    </div>

</header>

<main>

    <section class="bienvenida">

        <div class="etiqueta">
            ADMINISTRACIÓN DE CLIENTES
        </div>

        <h1>Clientes de LUMA 🌸</h1>

        <p>
            ¡Bienvenida, <?= $nombre_admin ?>!

            Aquí puedes consultar la información de los clientes
            registrados en el estudio de belleza.
        </p>

    </section>

    <section class="resumen">

        <div>
            <h2>Directorio de clientes</h2>

            <p>
                Consulta los datos guardados en la base de datos.
            </p>
        </div>

        <div class="cantidad">

            <strong><?= $total_clientes ?></strong>

            <span>
                <?= $total_clientes === 1
                    ? "Cliente registrado"
                    : "Clientes registrados" ?>
            </span>

        </div>

    </section>

    <section class="tabla-contenedor">

        <h2 class="titulo-tabla">
            Información de los clientes
        </h2>

        <?php if ($error !== ""): ?>

            <div class="error">
                <?= htmlspecialchars(
                    $error,
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>
            </div>

        <?php elseif ($total_clientes > 0): ?>

            <div class="tabla-scroll">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Teléfono</th>
                            <th>Correo electrónico</th>
                            <th>Edad</th>
                            <th>Género</th>
                            <th>Fecha de registro</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php while (
                            $cliente = mysqli_fetch_assoc($resultado)
                        ): ?>

                            <tr>

                                <td class="identificador">
                                    <?= htmlspecialchars(
                                        (string)$cliente["id_cliente"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        (string)($cliente["nombre"] ?? ""),
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        (string)($cliente["telefono"] ?? ""),
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        (string)($cliente["correo"] ?? ""),
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        (string)($cliente["edad"] ?? ""),
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        (string)($cliente["genero"] ?? ""),
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        (string)($cliente["fecha_registro"] ?? ""),
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="sin-registros">

                <div class="icono">🌸</div>

                <p>
                    Todavía no hay clientes registrados.
                    <br>
                    Cuando se registren, aparecerán aquí.
                </p>

            </div>

        <?php endif; ?>

    </section>

</main>

<footer>

    © <?= date("Y") ?> LUMA | Estudio de Belleza

    <br>

    Tu belleza, tu esencia. 💗

</footer>

</body>
</html>