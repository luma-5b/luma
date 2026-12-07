<?php
session_start();

/* PROTEGER EL PANEL DE ADMINISTRACIÓN */
if (
    !isset($_SESSION["id_usuario"]) ||
    !isset($_SESSION["nombre_usuario"])
) {
    header("Location: login_admin.php");
    exit;
}

/* NOMBRE DEL ADMINISTRADOR */
$nombre_admin = htmlspecialchars(
    $_SESSION["nombre_usuario"],
    ENT_QUOTES,
    "UTF-8"
);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Panel de administración | LUMA</title>

    <style>
        :root {
            --rosa-claro: #fff7fc;
            --rosa: #f3c4dc;
            --rosa-medio: #d98ab5;
            --rosa-fuerte: #b83f91;
            --morado: #7b68c8;
            --azul-logo: #168fbd;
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

        /* ENCABEZADO */
        header {
            background: var(--blanco);
            padding: 18px 6%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            box-shadow: 0 3px 18px #b83f9110;
        }

        .logo {
            color: var(--rosa-fuerte);
            font-family: Georgia, serif;
            font-size: 34px;
            font-weight: bold;
            letter-spacing: 4px;
        }

        .logo small {
            display: block;
            color: var(--gris);
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
            letter-spacing: 3px;
            text-align: center;
            margin-top: 3px;
        }

        .cerrar-sesion {
            display: inline-block;
            background: var(--rosa-fuerte);
            color: var(--blanco);
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: bold;
            transition: 0.3s;
        }

        .cerrar-sesion:hover {
            background: var(--morado);
            transform: translateY(-2px);
        }

        /* CONTENIDO PRINCIPAL */
        main {
            width: 90%;
            max-width: 1150px;
            margin: 45px auto;
        }

        .bienvenida {
            text-align: center;
            margin-bottom: 40px;
        }

        .bienvenida h1 {
            font-family: Georgia, serif;
            color: var(--rosa-fuerte);
            font-size: 36px;
            margin-bottom: 12px;
        }

        .bienvenida p {
            color: var(--gris);
            font-size: 16px;
            line-height: 1.7;
        }

        .bienvenida strong {
            color: var(--rosa-fuerte);
        }

        .decoracion {
            color: var(--rosa-medio);
            font-size: 25px;
            margin-top: 15px;
        }

        /* TARJETAS */
        .titulo-seccion {
            text-align: center;
            color: var(--rosa-fuerte);
            font-family: Georgia, serif;
            font-size: 27px;
            margin-bottom: 25px;
        }

        .contenedor-tarjetas {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 25px;
        }

        .tarjeta {
            background: var(--blanco);
            border: 1px solid #f7dfed;
            border-radius: 22px;
            padding: 30px 25px;
            text-align: center;
            box-shadow: 0 5px 22px #b83f9110;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .tarjeta:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 28px #b83f9120;
        }

        .icono {
            width: 75px;
            height: 75px;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto 18px;
            border-radius: 50%;
            background: #fff0f8;
            font-size: 35px;
        }

        .tarjeta h3 {
            color: var(--rosa-fuerte);
            font-family: Georgia, serif;
            font-size: 23px;
            margin: 0 0 12px;
        }

        .tarjeta p {
            color: var(--gris);
            font-size: 14px;
            line-height: 1.7;
            min-height: 48px;
            margin-bottom: 22px;
        }

        .boton {
            display: inline-block;
            background: var(--rosa-fuerte);
            color: var(--blanco);
            text-decoration: none;
            padding: 12px 22px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: bold;
            transition: 0.3s;
        }

        .boton:hover {
            background: var(--morado);
            transform: translateY(-2px);
        }

        .boton-catalogo {
            background: var(--azul-logo);
        }

        .boton-catalogo:hover {
            background: var(--morado);
        }

        /* PIE DE PÁGINA */
        footer {
            margin-top: 55px;
            padding: 25px 15px;
            background: var(--blanco);
            color: var(--gris);
            text-align: center;
            font-size: 13px;
            border-top: 1px solid #f7dfed;
        }

        footer strong {
            color: var(--rosa-fuerte);
            font-family: Georgia, serif;
            letter-spacing: 2px;
        }

        @media (max-width: 700px) {
            header {
                justify-content: center;
                text-align: center;
            }

            main {
                width: 92%;
                margin: 30px auto;
            }

            .contenedor-tarjetas {
                grid-template-columns: 1fr;
            }

            .bienvenida h1 {
                font-size: 29px;
            }

            .tarjeta {
                padding: 25px 20px;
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

    <!-- CERRAR SESIÓN: REGRESAR AL LOGIN DE CLIENTES -->
    <a class="cerrar-sesion" href="loginEB.php">
        Cerrar sesión
    </a>
</header>

<main>

    <section class="bienvenida">
        <h1>Panel de administración</h1>

        <p>
            ¡Bienvenida, <strong><?= $nombre_admin ?></strong>! 💗
            <br>
            Administra la información de tu estudio de belleza
            desde un solo lugar.
        </p>

        <div class="decoracion">✿ ───── ♡ ───── ✿</div>
    </section>

    <h2 class="titulo-seccion">¿Qué deseas administrar?</h2>

    <section class="contenedor-tarjetas">

        <!-- ADMINISTRAR CITAS -->
        <article class="tarjeta">
            <div class="icono">📅</div>

            <h3>Citas</h3>

            <p>
                Consulta las citas registradas y administra
                las fechas, horarios, clientes y servicios.
            </p>

            <a class="boton" href="admin_citasEB.php">
                Administrar citas
            </a>
        </article>

        <!-- ADMINISTRAR CLIENTES -->
        <article class="tarjeta">
            <div class="icono">👩🏻‍💼</div>

            <h3>Clientes</h3>

            <p>
                Consulta la información de las personas
                registradas en LUMA.
            </p>

            <a class="boton" href="admin_clientesEB.php">
                Consultar clientes
            </a>
        </article>

        <!-- ADMINISTRAR SERVICIOS -->
        <article class="tarjeta">
            <div class="icono">💅</div>

            <h3>Servicios</h3>

            <p>
                Agrega nuevos servicios y administra
                sus nombres, precios, descripciones,
                duraciones e imágenes.
            </p>

            <a class="boton" href="admin_servicios.php">
                Administrar servicios
            </a>
        </article>

        <!-- CONSULTAR CATÁLOGO -->
        <article class="tarjeta">
            <div class="icono">🌸</div>

            <h3>Catálogo</h3>

            <p>
                Consulta el catálogo de servicios
                que se muestra a los clientes de LUMA.
            </p>

            <a class="boton boton-catalogo" href="catalogoEB.php">
                Ver catálogo
            </a>
        </article>

    </section>

</main>

<footer>
    <strong>LUMA</strong> | Estudio de Belleza
    <br><br>
    Panel de administración
</footer>

</body>
</html>