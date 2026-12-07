<?php
session_start();
require_once "conexion.php";

/* =========================================================
   OBTENER LOS SERVICIOS DESDE LA BASE DE DATOS
   ========================================================= */

$sql = "SELECT
            s.id_servicio,
            s.nombre,
            s.descripcion,
            s.precio,
            s.duracion,
            s.imagen,
            c.nombre_categoria
        FROM servicios s
        INNER JOIN categorias c
            ON s.id_categoria = c.id_categoria
        ORDER BY s.id_servicio ASC";

$resultado = mysqli_query($conexion, $sql);

if (!$resultado) {
    die("Error al consultar los servicios: " . mysqli_error($conexion));
}

/* =========================================================
   SEPARAR SERVICIOS POR CATEGORÍA
   ========================================================= */

$hombres = [];
$ninos = [];
$mujeres = [];

while ($servicio = mysqli_fetch_assoc($resultado)) {
    if ($servicio["nombre_categoria"] === "Hombres") {
        $hombres[] = $servicio;
    } elseif ($servicio["nombre_categoria"] === "Niños") {
        $ninos[] = $servicio;
    } elseif ($servicio["nombre_categoria"] === "Mujeres") {
        $mujeres[] = $servicio;
    }
}

/* =========================================================
   FUNCIÓN PARA MOSTRAR CADA SERVICIO
   ========================================================= */

function mostrarServicio($servicio)
{
    $id = (int)$servicio["id_servicio"];

    $nombreOriginal = $servicio["nombre"];
    $nombre = htmlspecialchars($nombreOriginal, ENT_QUOTES, "UTF-8");

    $descripcion = htmlspecialchars(
        $servicio["descripcion"] ?? "",
        ENT_QUOTES,
        "UTF-8"
    );

    /*
     * Las imágenes se obtienen directamente de la base de datos.
     * Si es una URL completa, no se agrega la carpeta imagenes/.
     */

    $imagenOriginal = trim($servicio["imagen"] ?? "");
    $imagenOriginal = str_replace("\\", "/", $imagenOriginal);

    if (
        strpos($imagenOriginal, "https://") === 0 ||
        strpos($imagenOriginal, "http://") === 0
    ) {
        $imagen = htmlspecialchars(
            $imagenOriginal,
            ENT_QUOTES,
            "UTF-8"
        );
    } elseif ($imagenOriginal !== "") {
        $imagenOriginal = ltrim($imagenOriginal, "/");

        if (strpos($imagenOriginal, "imagenes/") !== 0) {
            $imagenOriginal = "imagenes/" . $imagenOriginal;
        }

        $imagen = htmlspecialchars(
            $imagenOriginal,
            ENT_QUOTES,
            "UTF-8"
        );
    } else {
        $imagen = "";
    }

    $precio = number_format((float)$servicio["precio"], 2);
    $duracion = (int)$servicio["duracion"];

    /* =====================================================
       ETIQUETA DEL SERVICIO
       ===================================================== */

    $etiqueta = "SERVICIO";
    $nombreMinuscula = strtolower($nombreOriginal);

    if ($servicio["nombre_categoria"] === "Hombres") {
        if (strpos($nombreMinuscula, "ceja") !== false) {
            $etiqueta = "CEJAS";
        } else {
            $etiqueta = "HOMBRES";
        }
    } elseif ($servicio["nombre_categoria"] === "Niños") {
        $etiqueta = "NIÑOS";
    } elseif ($servicio["nombre_categoria"] === "Mujeres") {
        if (strpos($nombreMinuscula, "pestaña") !== false) {
            $etiqueta = "PESTAÑAS";
        } elseif (strpos($nombreMinuscula, "ceja") !== false) {
            $etiqueta = "CEJAS";
        } elseif (strpos($nombreMinuscula, "peinado") !== false) {
            $etiqueta = "PEINADOS";
        } elseif (strpos($nombreMinuscula, "maquillaje") !== false) {
            $etiqueta = "MAQUILLAJE";
        } elseif (
            strpos($nombreMinuscula, "manicure") !== false ||
            strpos($nombreMinuscula, "nail") !== false ||
            strpos($nombreMinuscula, "pedicure") !== false
        ) {
            $etiqueta = "UÑAS";
        } elseif (strpos($nombreMinuscula, "corte") !== false) {
            $etiqueta = "CABELLO";
        } elseif (strpos($nombreMinuscula, "laminado") !== false) {
            $etiqueta = "CEJAS";
        } else {
            $etiqueta = "BELLEZA";
        }
    }

    $nombreJS = htmlspecialchars(
        json_encode($nombreOriginal, JSON_UNESCAPED_UNICODE),
        ENT_QUOTES,
        "UTF-8"
    );

    /* =====================================================
       TARJETA DEL SERVICIO
       ===================================================== */

    echo '
    <article class="servicio-card">

        <div class="imagen-servicio">
            <img
                src="' . $imagen . '"
                alt="' . $nombre . '"
                loading="lazy"
                onerror="imagenError(this)"
            >
        </div>

        <div class="contenido-servicio">

            <span class="etiqueta">' . $etiqueta . '</span>

            <h3>' . $nombre . '</h3>

            <p class="descripcion">' . $descripcion . '</p>

            <div class="datos-servicio">

                <div>
                    <span>Precio</span>
                    <strong>$' . $precio . '</strong>
                </div>

                <div>
                    <span>Duración</span>
                    <strong>' . $duracion . ' min</strong>
                </div>

            </div>

            <button
                type="button"
                class="btn-elegir"
                data-id="' . $id . '"
                data-nombre="' . htmlspecialchars(
                    $nombreOriginal,
                    ENT_QUOTES,
                    "UTF-8"
                ) . '"
                onclick="seleccionarServicio(' . $id . ', ' . $nombreJS . ')"
            >
                Elegir servicio
            </button>

        </div>

    </article>
    ';
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Catálogo | LUMA Estudio de Belleza</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --rosa-fondo: #fff0f8;
            --rosa-claro: #fff7fc;
            --rosa-suave: #fce0ee;
            --rosa: #f3c4dc;
            --rosa-medio: #d98ab5;
            --rosa-fuerte: #b83f91;
            --morado: #7b68c8;
            --azul-logo: #168fbd;
            --negro: #302b38;
            --gris: #6f6873;
            --blanco: #ffffff;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: var(--rosa-fondo);
            color: var(--negro);
        }

        /* HEADER */

        header {
            width: 100%;
            background: rgba(255, 255, 255, 0.94);
            border-bottom: 1px solid rgba(216, 138, 181, 0.25);
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(10px);
        }

        .header-contenido {
            max-width: 1250px;
            margin: auto;
            padding: 18px 35px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .logo {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 38px;
            letter-spacing: 6px;
            color: var(--azul-logo);
            font-weight: bold;
        }

        .logo-subtitulo {
            font-size: 10px;
            letter-spacing: 3px;
            color: var(--gris);
            margin-top: -3px;
        }

        .btn-regresar {
            text-decoration: none;
            color: var(--rosa-fuerte);
            border: 1px solid var(--rosa);
            padding: 10px 20px;
            border-radius: 30px;
            font-size: 13px;
            transition: 0.3s;
        }

        .btn-regresar:hover {
            background: var(--rosa-fuerte);
            color: white;
        }

        /* AVISO */

        .aviso-servicio {
            max-width: 850px;
            margin: 30px auto 0;
            padding: 15px 22px;
            background: rgba(255, 255, 255, 0.85);
            border: 1px solid var(--rosa);
            border-radius: 18px;
            text-align: center;
            color: var(--gris);
            font-size: 13px;
            box-shadow: 0 6px 20px rgba(80, 50, 70, 0.04);
        }

        .aviso-servicio strong {
            color: var(--rosa-fuerte);
        }

        /* HERO */

        .hero {
            max-width: 1200px;
            margin: 35px auto 30px;
            padding: 70px 30px;
            text-align: center;
            background: linear-gradient(135deg, #fff7fc, #fce0ee);
            border-radius: 35px;
            border: 1px solid rgba(216, 138, 181, 0.25);
        }

        .mini-titulo {
            font-size: 12px;
            letter-spacing: 5px;
            color: var(--rosa-fuerte);
            margin-bottom: 18px;
        }

        .hero h1 {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 54px;
            font-weight: normal;
            color: var(--negro);
            margin-bottom: 15px;
        }

        .hero p {
            max-width: 650px;
            margin: auto;
            color: var(--gris);
            line-height: 1.8;
            font-size: 15px;
        }

        /* CONTENEDOR */

        .contenedor {
            max-width: 1250px;
            margin: auto;
            padding: 20px 30px 80px;
        }

        /* TÍTULOS */

        .titulo-seccion {
            display: flex;
            align-items: center;
            gap: 18px;
            margin: 55px 0 25px;
        }

        .titulo-seccion h2 {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 32px;
            font-weight: normal;
            color: var(--negro);
        }

        .linea {
            height: 1px;
            flex: 1;
            background: var(--rosa);
        }

        .subtitulo-seccion {
            color: var(--gris);
            font-size: 14px;
            margin-bottom: 25px;
        }

        /* GRID */

        .grid-servicios {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 22px;
        }

        /* TARJETAS */

        .servicio-card {
            background: var(--blanco);
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid rgba(216, 138, 181, 0.2);
            box-shadow: 0 8px 25px rgba(80, 50, 70, 0.07);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .servicio-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 15px 35px rgba(80, 50, 70, 0.13);
        }

        /* IMÁGENES */

        .imagen-servicio {
            width: 100%;
            height: 220px;
            overflow: hidden;
            background: var(--rosa-suave);
        }

        .imagen-servicio img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.5s ease;
        }

        .servicio-card:hover .imagen-servicio img {
            transform: scale(1.05);
        }

        /* CONTENIDO */

        .contenido-servicio {
            padding: 20px;
        }

        .etiqueta {
            display: inline-block;
            font-size: 9px;
            letter-spacing: 2px;
            color: var(--rosa-fuerte);
            background: var(--rosa-suave);
            padding: 6px 10px;
            border-radius: 20px;
            margin-bottom: 12px;
        }

        .contenido-servicio h3 {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 21px;
            font-weight: normal;
            margin-bottom: 10px;
            color: var(--negro);
        }

        .descripcion {
            color: var(--gris);
            font-size: 12px;
            line-height: 1.6;
            min-height: 58px;
            margin-bottom: 18px;
        }

        /* PRECIO Y DURACIÓN */

        .datos-servicio {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            border-top: 1px solid #f0e3ea;
            padding-top: 15px;
            margin-bottom: 15px;
        }

        .datos-servicio div {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .datos-servicio span {
            font-size: 10px;
            color: var(--gris);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .datos-servicio strong {
            font-size: 15px;
            color: var(--rosa-fuerte);
        }

        /* BOTÓN ELEGIR */

        .btn-elegir {
            width: 100%;
            border: none;
            background: var(--rosa-fuerte);
            color: white;
            padding: 11px 15px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 12px;
            transition: 0.3s;
        }

        .btn-elegir:hover {
            background: var(--morado);
            transform: translateY(-2px);
        }

        .btn-elegir.seleccionado {
            background: var(--morado);
        }

        /* RESUMEN DE SERVICIOS SELECCIONADOS */

        .resumen-seleccion {
            max-width: 1150px;
            margin: 25px auto 35px;
            padding: 25px;
            background: white;
            border: 1px solid var(--rosa);
            border-radius: 25px;
            box-shadow: 0 8px 25px rgba(80, 50, 70, 0.06);
            display: none;
        }

        .resumen-seleccion.visible {
            display: block;
        }

        .resumen-seleccion h2 {
            font-family: Georgia, "Times New Roman", serif;
            font-weight: normal;
            font-size: 27px;
            margin-bottom: 8px;
        }

        .resumen-intro {
            color: var(--gris);
            font-size: 13px;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .lista-seleccionados {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .elemento-seleccionado {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding: 15px;
            border: 1px solid #f0e3ea;
            border-radius: 15px;
            background: var(--rosa-claro);
        }

        .elemento-info {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .elemento-info strong {
            color: var(--negro);
            font-size: 14px;
        }

        .elemento-info span {
            color: var(--gris);
            font-size: 12px;
        }

        .btn-quitar {
            flex-shrink: 0;
            border: 1px solid var(--rosa);
            border-radius: 20px;
            padding: 8px 13px;
            background: white;
            color: var(--rosa-fuerte);
            cursor: pointer;
            font-size: 12px;
        }

        .btn-quitar:hover {
            background: var(--rosa-suave);
        }

        .totales-seleccion {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 15px;
            padding: 20px 0;
            margin-top: 15px;
            border-top: 1px solid var(--rosa);
        }

        .total-dato {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .total-dato span {
            color: var(--gris);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .total-dato strong {
            color: var(--rosa-fuerte);
            font-size: 20px;
        }

        .acciones-seleccion {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 5px;
        }

        .btn-continuar,
        .btn-confirmar,
        .btn-limpiar {
            border: none;
            border-radius: 25px;
            padding: 12px 20px;
            cursor: pointer;
            font-size: 12px;
            transition: 0.3s;
        }

        .btn-continuar {
            color: var(--rosa-fuerte);
            background: var(--rosa-suave);
        }

        .btn-confirmar {
            color: white;
            background: var(--rosa-fuerte);
        }

        .btn-limpiar {
            color: var(--gris);
            background: #f3eff2;
        }

        .btn-continuar:hover {
            background: var(--rosa);
        }

        .btn-confirmar:hover {
            background: var(--morado);
        }

        .btn-limpiar:hover {
            background: #e9e1e7;
        }

        /* SIN SERVICIOS */

        .sin-servicios {
            background: white;
            border-radius: 20px;
            padding: 35px;
            text-align: center;
            color: var(--gris);
            border: 1px solid var(--rosa);
        }

        /* FOOTER */

        footer {
            background: var(--negro);
            color: white;
            text-align: center;
            padding: 40px 20px;
        }

        footer .logo-footer {
            font-family: Georgia, "Times New Roman", serif;
            color: var(--rosa);
            font-size: 30px;
            letter-spacing: 5px;
            margin-bottom: 10px;
        }

        footer p {
            font-size: 12px;
            color: #cfc7ce;
        }

        /* RESPONSIVE */

        @media (max-width: 1050px) {
            .grid-servicios {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 800px) {
            .grid-servicios {
                grid-template-columns: repeat(2, 1fr);
            }

            .hero h1 {
                font-size: 43px;
            }

            .header-contenido {
                padding: 15px 20px;
            }

            .resumen-seleccion {
                margin: 25px 20px 35px;
            }
        }

        @media (max-width: 560px) {
            .grid-servicios {
                grid-template-columns: 1fr;
            }

            .hero {
                margin: 30px 15px;
                padding: 50px 20px;
            }

            .hero h1 {
                font-size: 36px;
            }

            .contenedor {
                padding: 10px 18px 60px;
            }

            .titulo-seccion h2 {
                font-size: 26px;
            }

            .logo {
                font-size: 30px;
            }

            .btn-regresar {
                padding: 8px 13px;
                font-size: 11px;
            }

            .resumen-seleccion {
                margin: 20px 15px 30px;
                padding: 18px;
            }

            .resumen-seleccion h2 {
                font-size: 24px;
            }

            .elemento-seleccionado {
                align-items: flex-start;
            }

            .acciones-seleccion button {
                flex: 1 1 100%;
            }
        }
    </style>
</head>

<body>

    <!-- HEADER -->

    <header>
        <div class="header-contenido">

            <div>
                <div class="logo">LUMA</div>
                <div class="logo-subtitulo">ESTUDIO DE BELLEZA</div>
            </div>

            <a href="pagina_principalEB.php" class="btn-regresar">
                ← Volver
            </a>

        </div>
    </header>

    <!-- AVISO -->

    <div class="aviso-servicio">
        ✨ <strong>Elige uno o varios servicios</strong>
        y después confirma tu cita.
    </div>

    <!-- RESUMEN DE SERVICIOS SELECCIONADOS -->

    <section
        class="resumen-seleccion"
        id="resumenSeleccion"
        aria-live="polite"
    >
        <h2>Tu selección LUMA</h2>

        <p class="resumen-intro">
            Aquí aparecerán los servicios que hayas elegido.
            Puedes seguir explorando el catálogo, quitar servicios
            o confirmar cuando termines.
        </p>

        <div
            class="lista-seleccionados"
            id="listaSeleccionados"
        ></div>

        <div class="totales-seleccion">

            <div class="total-dato">
                <span>Servicios seleccionados</span>
                <strong id="cantidadServicios">0</strong>
            </div>

            <div class="total-dato">
                <span>Duración total</span>
                <strong id="duracionTotal">0 min</strong>
            </div>

            <div class="total-dato">
                <span>Total estimado</span>
                <strong id="precioTotal">$0.00</strong>
            </div>

        </div>

        <div class="acciones-seleccion">

            <button
                type="button"
                class="btn-continuar"
                onclick="continuarExplorando()"
            >
                Seguir viendo catálogo
            </button>

            <button
                type="button"
                class="btn-confirmar"
                onclick="confirmarSeleccion()"
            >
                Confirmar servicios
            </button>

            <button
                type="button"
                class="btn-limpiar"
                onclick="limpiarSeleccion()"
            >
                Vaciar selección
            </button>

        </div>
    </section>

    <!-- FORMULARIO PARA ENVIAR TODOS LOS SERVICIOS A CITAS.PHP -->

    <form
        id="formularioCita"
        action="citas.php"
        method="POST"
        style="display:none;"
    ></form>

    <!-- HERO -->

    <section class="hero">

        <div class="mini-titulo">
            LUMA · ESTUDIO DE BELLEZA · DESDE 2026
        </div>

        <h1>Catálogo LUMA</h1>

        <p>
            Descubre nuestros servicios de belleza
            y encuentra el cuidado perfecto para ti.
            Cada servicio está pensado para resaltar
            tu esencia y hacerte sentir especial.
        </p>

    </section>

    <!-- SERVICIOS -->

    <main class="contenedor">

        <!-- HOMBRES Y NIÑOS -->

        <div class="titulo-seccion">
            <h2>Hombres y niños</h2>
            <div class="linea"></div>
        </div>

        <p class="subtitulo-seccion">
            Cortes, detalles y cuidados
            pensados para cada estilo.
        </p>

        <div class="grid-servicios">

            <?php
            if (count($hombres) > 0) {
                foreach ($hombres as $servicio) {
                    mostrarServicio($servicio);
                }
            }

            if (count($ninos) > 0) {
                foreach ($ninos as $servicio) {
                    mostrarServicio($servicio);
                }
            }

            if (count($hombres) === 0 && count($ninos) === 0) {
                echo '
                    <div class="sin-servicios">
                        No hay servicios disponibles en esta categoría.
                    </div>
                ';
            }
            ?>

        </div>

        <!-- MUJERES -->

        <div class="titulo-seccion">
            <h2>Mujeres</h2>
            <div class="linea"></div>
        </div>

        <p class="subtitulo-seccion">
            Cuidado, belleza y detalles
            para resaltar tu esencia.
        </p>

        <div class="grid-servicios">

            <?php
            if (count($mujeres) > 0) {
                foreach ($mujeres as $servicio) {
                    mostrarServicio($servicio);
                }
            } else {
                echo '
                    <div class="sin-servicios">
                        No hay servicios disponibles en esta categoría.
                    </div>
                ';
            }
            ?>

        </div>

    </main>

    <!-- FOOTER -->

    <footer>

        <div class="logo-footer">LUMA</div>

        <p>
            Estudio de Belleza · Tu belleza, tu esencia.
        </p>

        <p style="margin-top:10px;">
            Centro de Tlaxcala · Recinto Histórico
        </p>

    </footer>

    <!-- JAVASCRIPT -->

    <script>
        /*
         * La selección se guarda en sessionStorage para que
         * no se pierda al seguir explorando el catálogo.
         */

        const CLAVE_SELECCION = "luma_servicios_seleccionados";

        let serviciosSeleccionados = [];

        function cargarSeleccion() {
            try {
                const guardados = sessionStorage.getItem(CLAVE_SELECCION);

                if (guardados) {
                    const datos = JSON.parse(guardados);

                    if (Array.isArray(datos)) {
                        serviciosSeleccionados = datos.filter(servicio =>
                            servicio &&
                            Number.isInteger(Number(servicio.id)) &&
                            typeof servicio.nombre === "string"
                        );
                    }
                }
            } catch (error) {
                serviciosSeleccionados = [];
            }

            actualizarResumen();
        }

        function guardarSeleccion() {
            sessionStorage.setItem(
                CLAVE_SELECCION,
                JSON.stringify(serviciosSeleccionados)
            );
        }

        function seleccionarServicio(id, nombre) {
            id = Number(id);

            const existe = serviciosSeleccionados.some(
                servicio => Number(servicio.id) === id
            );

            if (existe) {
                alert(
                    "💗 Este servicio ya está en tu selección.\n\n" +
                    "Puedes seguir explorando o confirmar tus servicios."
                );

                mostrarResumen();
                return;
            }

            const eraPrimeraSeleccion =
                serviciosSeleccionados.length === 0;

            serviciosSeleccionados.push({
                id: id,
                nombre: nombre
            });

            guardarSeleccion();
            actualizarResumen();

            if (eraPrimeraSeleccion) {
                const continuar = confirm(
                    "💗 ¡Tu servicio está seleccionado!\n\n" +
                    nombre + "\n\n" +
                    "¿Deseas seguir viendo el catálogo y elegir " +
                    "otro servicio o confirmar tu cita?\n\n" +
                    "Aceptar: seguir explorando.\n" +
                    "Cancelar: confirmar tu cita."
                );

                if (continuar) {
                    continuarExplorando();
                } else {
                    confirmarSeleccion();
                }
            } else {
                const continuar = confirm(
                    "💗 ¡Servicio agregado a tu selección!\n\n" +
                    nombre + "\n\n" +
                    "¿Deseas seguir viendo el catálogo y elegir " +
                    "otro servicio o confirmar tu cita?\n\n" +
                    "Aceptar: seguir explorando.\n" +
                    "Cancelar: confirmar tu cita."
                );

                if (continuar) {
                    continuarExplorando();
                } else {
                    confirmarSeleccion();
                }
            }
        }

        function actualizarResumen() {
            const resumen = document.getElementById("resumenSeleccion");
            const lista = document.getElementById("listaSeleccionados");

            lista.innerHTML = "";

            let totalPrecio = 0;
            let totalDuracion = 0;

            document.querySelectorAll(".btn-elegir").forEach(boton => {
                const id = Number(boton.dataset.id);

                const seleccionado = serviciosSeleccionados.some(
                    servicio => Number(servicio.id) === id
                );

                boton.classList.toggle("seleccionado", seleccionado);

                boton.textContent = seleccionado
                    ? "Agregado ✓"
                    : "Elegir servicio";
            });

            if (serviciosSeleccionados.length === 0) {
                resumen.classList.remove("visible");
                document.getElementById("cantidadServicios").textContent = "0";
                document.getElementById("duracionTotal").textContent = "0 min";
                document.getElementById("precioTotal").textContent = "$0.00";
                return;
            }

            resumen.classList.add("visible");

            serviciosSeleccionados.forEach(servicio => {
                const boton = document.querySelector(
                    '.btn-elegir[data-id="' + Number(servicio.id) + '"]'
                );

                let precio = 0;
                let duracion = 0;

                if (boton) {
                    const tarjeta = boton.closest(".servicio-card");
                    const datos = tarjeta.querySelectorAll(".datos-servicio strong");

                    if (datos.length >= 2) {
                        precio = Number(
                            datos[0].textContent.replace(/[$,]/g, "")
                        ) || 0;

                        duracion = Number(
                            datos[1].textContent.replace(/[^\d]/g, "")
                        ) || 0;
                    }
                }

                totalPrecio += precio;
                totalDuracion += duracion;

                const elemento = document.createElement("div");
                elemento.className = "elemento-seleccionado";

                const informacion = document.createElement("div");
                informacion.className = "elemento-info";

                const nombre = document.createElement("strong");
                nombre.textContent = servicio.nombre;

                const detalle = document.createElement("span");
                detalle.textContent =
                    "$" + precio.toFixed(2) +
                    " · " + duracion + " min";

                informacion.appendChild(nombre);
                informacion.appendChild(detalle);

                const quitar = document.createElement("button");
                quitar.type = "button";
                quitar.className = "btn-quitar";
                quitar.textContent = "Quitar";

                quitar.addEventListener("click", function() {
                    quitarServicio(servicio.id);
                });

                elemento.appendChild(informacion);
                elemento.appendChild(quitar);

                lista.appendChild(elemento);
            });

            document.getElementById("cantidadServicios").textContent =
                serviciosSeleccionados.length;

            document.getElementById("duracionTotal").textContent =
                totalDuracion + " min";

            document.getElementById("precioTotal").textContent =
                "$" + totalPrecio.toFixed(2);
        }

        function mostrarResumen() {
            if (serviciosSeleccionados.length === 0) {
                alert("Primero elige al menos un servicio. 💗");
                return;
            }

            const resumen = document.getElementById("resumenSeleccion");
            resumen.classList.add("visible");
            resumen.scrollIntoView({
                behavior: "smooth",
                block: "center"
            });
        }

        function continuarExplorando() {
            document.getElementById("resumenSeleccion").classList.add("visible");

            const hero = document.querySelector(".hero");

            window.scrollTo({
                top: hero.offsetTop - 100,
                behavior: "smooth"
            });
        }

        function quitarServicio(id) {
            serviciosSeleccionados = serviciosSeleccionados.filter(
                servicio => Number(servicio.id) !== Number(id)
            );

            guardarSeleccion();
            actualizarResumen();
        }

        function limpiarSeleccion() {
            if (serviciosSeleccionados.length === 0) {
                return;
            }

            const confirmar = confirm(
                "¿Seguro que deseas quitar todos los servicios seleccionados?"
            );

            if (!confirmar) {
                return;
            }

            serviciosSeleccionados = [];

            sessionStorage.removeItem(CLAVE_SELECCION);

            actualizarResumen();
        }

        function confirmarSeleccion() {
            if (serviciosSeleccionados.length === 0) {
                alert("💗 Elige al menos un servicio antes de continuar.");
                return;
            }

            const confirmar = confirm(
                "💗 ¿Confirmas los " +
                serviciosSeleccionados.length +
                " servicio(s) seleccionados?\n\n" +
                "Continuarás a la página para agendar tu cita."
            );

            if (!confirmar) {
                return;
            }

            const formulario = document.getElementById("formularioCita");
            formulario.innerHTML = "";

            serviciosSeleccionados.forEach(servicio => {
                const campo = document.createElement("input");

                campo.type = "hidden";
                campo.name = "selected_ids[]";
                campo.value = Number(servicio.id);

                formulario.appendChild(campo);
            });

            formulario.submit();
        }

        function imagenError(imagen) {
            imagen.onerror = null;

            imagen.src =
                "https://images.unsplash.com/photo-1516975080664-ed2fc6a32937?auto=format&fit=crop&w=800&q=80";
        }

        /*
         * Recuperar la selección al cargar el catálogo.
         */

        window.addEventListener("DOMContentLoaded", function() {
            cargarSeleccion();

            if (serviciosSeleccionados.length === 0) {
                setTimeout(function() {
                    alert(
                        "💗 ¡Bienvenida a LUMA!\n\n" +
                        "Elige uno o varios servicios para comenzar " +
                        "a agendar tu cita."
                    );
                }, 400);
            }
        });
    </script>

</body>
</html>