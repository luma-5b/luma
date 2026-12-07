<?php
session_start();
require_once "conexion.php";

/* =========================================================
   COMPROBAR SESIÓN
========================================================= */

if (!isset($_SESSION["id_cliente"])) {
    header("Location: loginEB.php");
    exit;
}

$id_cliente = (int)$_SESSION["id_cliente"];

/* =========================================================
   DATOS DEL CLIENTE
========================================================= */

$sql_cliente = "SELECT id_cliente, nombre
                FROM clientes
                WHERE id_cliente = ?
                LIMIT 1";

$stmt_cliente = mysqli_prepare($conexion, $sql_cliente);
mysqli_stmt_bind_param($stmt_cliente, "i", $id_cliente);
mysqli_stmt_execute($stmt_cliente);

$resultado_cliente = mysqli_stmt_get_result($stmt_cliente);
$cliente = mysqli_fetch_assoc($resultado_cliente);

mysqli_stmt_close($stmt_cliente);

if (!$cliente) {
    session_destroy();
    header("Location: loginEB.php");
    exit;
}

$nombre_cliente = $cliente["nombre"];

/* =========================================================
   SERVICIOS SELECCIONADOS
========================================================= */

$ids_recibidos = [];

if (isset($_POST["selected_ids"]) && is_array($_POST["selected_ids"])) {
    $ids_recibidos = $_POST["selected_ids"];
} elseif (isset($_POST["id_servicio"])) {
    $ids_recibidos = [$_POST["id_servicio"]];
} elseif (isset($_GET["id_servicio"])) {
    $ids_recibidos = [$_GET["id_servicio"]];
}

$ids_servicios = [];

foreach ($ids_recibidos as $id) {
    if (filter_var($id, FILTER_VALIDATE_INT) !== false && (int)$id > 0) {
        $id = (int)$id;

        if (!in_array($id, $ids_servicios, true)) {
            $ids_servicios[] = $id;
        }
    }
}

if (empty($ids_servicios)) {
    echo "<script>
        alert('Por favor, selecciona al menos un servicio.');
        window.location.href = 'catalogoEB.php';
    </script>";
    exit;
}

/* =========================================================
   OBTENER SERVICIOS
========================================================= */

$servicios = [];
$total_precio = 0;
$total_duracion = 0;

$sql_servicio = "SELECT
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
                 WHERE s.id_servicio = ?
                 LIMIT 1";

$stmt_servicio = mysqli_prepare($conexion, $sql_servicio);

foreach ($ids_servicios as $id_servicio) {

    mysqli_stmt_bind_param($stmt_servicio, "i", $id_servicio);
    mysqli_stmt_execute($stmt_servicio);

    $resultado_servicio = mysqli_stmt_get_result($stmt_servicio);
    $servicio = mysqli_fetch_assoc($resultado_servicio);

    if (!$servicio) {
        mysqli_stmt_close($stmt_servicio);

        echo "<script>
            alert('Uno de los servicios seleccionados ya no está disponible.');
            window.location.href = 'catalogoEB.php';
        </script>";
        exit;
    }

    $servicio["precio"] = (float)$servicio["precio"];
    $servicio["duracion"] = (int)$servicio["duracion"];

    $servicios[] = $servicio;

    $total_precio += $servicio["precio"];
    $total_duracion += $servicio["duracion"];
}

mysqli_stmt_close($stmt_servicio);

/* =========================================================
   HORARIO LUMA: 9:00 AM A 10:00 PM

   Se calcula la última hora de inicio según la duración
   total de los servicios, para que todo termine antes
   o exactamente a las 10:00 PM.

   step=60 permite seleccionar cualquier minuto.
========================================================= */

$hora_limite_obj = new DateTime("today 22:00");
$hora_limite_obj->modify("-" . $total_duracion . " minutes");

$hora_limite = $hora_limite_obj->format("H:i");

$fecha_minima = date("Y-m-d");
$mensaje = "";

$fecha_formulario = $_POST["fecha_cita"] ?? "";
$hora_formulario = $_POST["hora_cita"] ?? "";

/* =========================================================
   PROCESAR RESERVACIÓN
========================================================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["fecha_cita"]) &&
    isset($_POST["hora_cita"])
) {

    $fecha_cita = trim($_POST["fecha_cita"]);
    $hora_cita = trim($_POST["hora_cita"]);

    if ($fecha_cita === "" || $hora_cita === "") {

        $mensaje = "Selecciona la fecha y la hora de tu cita.";

    } else {

        /* VALIDAR FECHA */

        $fecha_obj = DateTime::createFromFormat("!Y-m-d", $fecha_cita);
        $errores_fecha = DateTime::getLastErrors();

        $fecha_valida = $fecha_obj &&
            (!$errores_fecha ||
            (
                $errores_fecha["warning_count"] === 0 &&
                $errores_fecha["error_count"] === 0
            )) &&
            $fecha_obj->format("Y-m-d") === $fecha_cita;

        if (!$fecha_valida) {

            $mensaje = "La fecha seleccionada no es válida.";

        } elseif ($fecha_cita < date("Y-m-d")) {

            $mensaje = "No puedes seleccionar una fecha anterior a hoy.";

        } else {

            /* VALIDAR HORA */

            $hora_obj = DateTime::createFromFormat("!H:i", $hora_cita);
            $errores_hora = DateTime::getLastErrors();

            $hora_valida = $hora_obj &&
                (!$errores_hora ||
                (
                    $errores_hora["warning_count"] === 0 &&
                    $errores_hora["error_count"] === 0
                )) &&
                $hora_obj->format("H:i") === $hora_cita;

            if (!$hora_valida) {

                $mensaje = "La hora seleccionada no es válida.";

            } else {

                $hora_inicio = new DateTime($fecha_cita . " " . $hora_cita);
                $hora_apertura = new DateTime($fecha_cita . " 09:00");
                $hora_cierre = new DateTime($fecha_cita . " 22:00");

                $hora_fin = clone $hora_inicio;
                $hora_fin->modify("+" . $total_duracion . " minutes");

                /* VALIDAR HORARIO */

                if ($hora_inicio < $hora_apertura) {

                    $mensaje = "LUMA comienza a atender a partir de las 9:00 a.m.";

                } elseif ($hora_inicio >= $hora_cierre) {

                    $mensaje = "La hora seleccionada debe estar dentro del horario de LUMA.";

                } elseif ($hora_fin > $hora_cierre) {

                    $mensaje = "Tus servicios terminarían después de las 10:00 p.m. Elige una hora más temprana.";

                } else {

                    /* VALIDAR QUE NO SEA UNA HORA PASADA */

                    $ahora = new DateTime();

                    if (
                        $fecha_cita === $ahora->format("Y-m-d") &&
                        $hora_inicio <= $ahora
                    ) {

                        $mensaje = "La hora seleccionada ya pasó. Elige otra hora.";

                    } else {

                        /* =================================================
                           CONSULTAR CITAS EXISTENTES
                        ================================================= */

                        $sql_citas = "SELECT hora_cita, duracion
                                      FROM citas
                                      WHERE fecha_cita = ?";

                        $stmt_citas = mysqli_prepare($conexion, $sql_citas);

                        mysqli_stmt_bind_param(
                            $stmt_citas,
                            "s",
                            $fecha_cita
                        );

                        mysqli_stmt_execute($stmt_citas);

                        $resultado_citas = mysqli_stmt_get_result($stmt_citas);

                        $ocupado = false;

                        while ($cita_existente = mysqli_fetch_assoc($resultado_citas)) {

                            $inicio_existente = new DateTime(
                                $fecha_cita . " " . $cita_existente["hora_cita"]
                            );

                            $fin_existente = clone $inicio_existente;

                            $fin_existente->modify(
                                "+" . (int)$cita_existente["duracion"] . " minutes"
                            );

                            /* COMPROBAR TRASLAPAMIENTO */

                            if (
                                $hora_inicio < $fin_existente &&
                                $hora_fin > $inicio_existente
                            ) {
                                $ocupado = true;
                                break;
                            }
                        }

                        mysqli_stmt_close($stmt_citas);

                        if ($ocupado) {

                            $mensaje = "Hora ya agendada, por favor seleccione otra hora.";

                        } else {

                            /* =================================================
                               GUARDAR CITAS EN LA BASE DE DATOS
                            ================================================= */

                            mysqli_begin_transaction($conexion);

                            try {

                                $sql_insertar = "INSERT INTO citas
                                    (
                                        id_cliente,
                                        id_servicio,
                                        fecha_cita,
                                        hora_cita,
                                        precio,
                                        duracion
                                    )
                                    VALUES (?, ?, ?, ?, ?, ?)";

                                $stmt_insertar = mysqli_prepare(
                                    $conexion,
                                    $sql_insertar
                                );

                                $minutos_acumulados = 0;

                                foreach ($servicios as $servicio) {

                                    $hora_servicio = clone $hora_inicio;

                                    $hora_servicio->modify(
                                        "+" . $minutos_acumulados . " minutes"
                                    );

                                    $hora_registro = $hora_servicio->format("H:i:s");

                                    $id_servicio_guardar = (int)$servicio["id_servicio"];
                                    $precio_guardar = (float)$servicio["precio"];
                                    $duracion_guardar = (int)$servicio["duracion"];

                                    mysqli_stmt_bind_param(
                                        $stmt_insertar,
                                        "iissdi",
                                        $id_cliente,
                                        $id_servicio_guardar,
                                        $fecha_cita,
                                        $hora_registro,
                                        $precio_guardar,
                                        $duracion_guardar
                                    );

                                    if (!mysqli_stmt_execute($stmt_insertar)) {
                                        throw new Exception("Error al guardar la cita.");
                                    }

                                    $minutos_acumulados += $duracion_guardar;
                                }

                                mysqli_stmt_close($stmt_insertar);

                                mysqli_commit($conexion);

                                /* =================================================
                                   MOSTRAR CONFIRMACIÓN PERSONALIZADA
                                ================================================= */

                                $lista_nombres = [];

                                foreach ($servicios as $servicio) {
                                    $lista_nombres[] = $servicio["nombre"];
                                }

                                $nombre_seguro = json_encode(
                                    $nombre_cliente,
                                    JSON_UNESCAPED_UNICODE
                                );

                                $servicios_seguros = json_encode(
                                    $lista_nombres,
                                    JSON_UNESCAPED_UNICODE
                                );

                                $fecha_segura = json_encode($fecha_cita);
                                $hora_segura = json_encode($hora_cita);

                                $precio_seguro = json_encode(
                                    number_format($total_precio, 2, ".", "")
                                );

                                $duracion_segura = json_encode($total_duracion);

                                ?>

                                <!DOCTYPE html>
                                <html lang="es">
                                <head>

                                    <meta charset="UTF-8">
                                    <meta name="viewport" content="width=device-width, initial-scale=1.0">

                                    <title>Cita confirmada | LUMA</title>

                                    <style>

                                        * {
                                            box-sizing: border-box;
                                            margin: 0;
                                            padding: 0;
                                        }

                                        body {
                                            min-height: 100vh;
                                            font-family: Arial, Helvetica, sans-serif;
                                            display: flex;
                                            justify-content: center;
                                            align-items: center;
                                            padding: 20px;

                                            background:
                                                radial-gradient(
                                                    circle at top left,
                                                    #ffffff,
                                                    transparent 45%
                                                ),
                                                linear-gradient(
                                                    135deg,
                                                    #fff0f8,
                                                    #f5eaff,
                                                    #fce0ee
                                                );
                                        }

                                        .modal {
                                            width: 100%;
                                            max-width: 460px;
                                            background: #fffafd;
                                            border: 1px solid #ead6f8;
                                            border-radius: 28px;
                                            padding: 32px 25px;
                                            text-align: center;

                                            box-shadow:
                                                0 20px 60px
                                                rgba(123,104,200,.17);

                                            animation: aparecer .35s ease;
                                        }

                                        @keyframes aparecer {
                                            from {
                                                opacity: 0;
                                                transform: translateY(15px);
                                            }

                                            to {
                                                opacity: 1;
                                                transform: translateY(0);
                                            }
                                        }

                                        .icono {
                                            width: 75px;
                                            height: 75px;
                                            display: flex;
                                            justify-content: center;
                                            align-items: center;
                                            margin: 0 auto 16px;
                                            border-radius: 50%;

                                            background: linear-gradient(
                                                135deg,
                                                #fce0ee,
                                                #e9ddff
                                            );

                                            font-size: 34px;
                                        }

                                        .logo {
                                            font-family: Georgia, "Times New Roman", serif;
                                            font-size: 27px;
                                            letter-spacing: 6px;
                                            color: #168fbd;
                                        }

                                        .sublogo {
                                            font-size: 9px;
                                            letter-spacing: 3px;
                                            color: #7b68c8;
                                            margin-top: 4px;
                                            margin-bottom: 22px;
                                        }

                                        h1 {
                                            font-family: Georgia, "Times New Roman", serif;
                                            color: #b83f91;
                                            font-weight: normal;
                                            font-size: 26px;
                                            margin-bottom: 12px;
                                        }

                                        .texto {
                                            font-size: 14px;
                                            color: #746982;
                                            line-height: 1.7;
                                            margin-bottom: 20px;
                                        }

                                        .detalle {
                                            text-align: left;
                                            padding: 17px;
                                            margin-bottom: 22px;
                                            border-radius: 17px;

                                            background: linear-gradient(
                                                135deg,
                                                #fff3fb,
                                                #f4edff
                                            );

                                            border: 1px solid #efd9f4;
                                        }

                                        .detalle p {
                                            color: #71677e;
                                            font-size: 13px;
                                            line-height: 1.8;
                                            margin-bottom: 5px;
                                            overflow-wrap: anywhere;
                                        }

                                        .detalle p:last-child {
                                            margin-bottom: 0;
                                        }

                                        .detalle strong {
                                            color: #a54eaa;
                                        }

                                        .pregunta {
                                            color: #574b65;
                                            font-size: 14px;
                                            font-weight: bold;
                                            margin-bottom: 15px;
                                        }

                                        .botones {
                                            display: flex;
                                            flex-direction: column;
                                            gap: 12px;
                                        }

                                        .boton {
                                            width: 100%;
                                            min-height: 52px;
                                            padding: 14px;
                                            border: none;
                                            border-radius: 15px;
                                            font-size: 14px;
                                            font-weight: bold;
                                            cursor: pointer;
                                            transition: .2s;
                                        }

                                        .boton:hover {
                                            transform: translateY(-2px);
                                        }

                                        .boton-inicio {
                                            color: #ffffff;

                                            background: linear-gradient(
                                                135deg,
                                                #d98ab5,
                                                #b83f91
                                            );

                                            box-shadow:
                                                0 8px 18px
                                                rgba(184,63,145,.18);
                                        }

                                        .boton-salir {
                                            color: #7b68c8;

                                            background: linear-gradient(
                                                135deg,
                                                #f1e9ff,
                                                #e7ddff
                                            );

                                            border: 1px solid #ded0fa;
                                        }

                                        @media(max-width:480px) {
                                            .modal {
                                                padding: 27px 19px;
                                            }

                                            h1 {
                                                font-size: 23px;
                                            }
                                        }

                                    </style>

                                </head>

                                <body>

                                    <div class="modal">

                                        <div class="icono">💗</div>

                                        <div class="logo">LUMA</div>

                                        <div class="sublogo">
                                            ESTUDIO DE BELLEZA
                                        </div>

                                        <h1>¡Tu cita ha sido confirmada!</h1>

                                        <p class="texto">
                                            Tu reservación se registró correctamente.
                                            Gracias por elegir LUMA.
                                        </p>

                                        <div class="detalle">

                                            <p>
                                                <strong>Cliente:</strong>
                                                <span id="nombreCliente"></span>
                                            </p>

                                            <p>
                                                <strong>Fecha:</strong>
                                                <span id="fechaCita"></span>
                                            </p>

                                            <p>
                                                <strong>Hora:</strong>
                                                <span id="horaCita"></span>
                                            </p>

                                            <p>
                                                <strong>Servicios:</strong>
                                                <span id="serviciosCita"></span>
                                            </p>

                                            <p>
                                                <strong>Duración:</strong>
                                                <span id="duracionCita"></span> minutos
                                            </p>

                                            <p>
                                                <strong>Total:</strong>
                                                $<span id="precioCita"></span>
                                            </p>

                                        </div>

                                        <p class="pregunta">
                                            ¿Deseas salir o volver al inicio?
                                        </p>

                                        <div class="botones">

                                            <button
                                                type="button"
                                                class="boton boton-inicio"
                                                onclick="volverInicio()"
                                            >
                                                Volver al inicio
                                            </button>

                                            <button
                                                type="button"
                                                class="boton boton-salir"
                                                onclick="salirGoogle()"
                                            >
                                                Salir
                                            </button>

                                        </div>

                                    </div>

                                    <script>

                                        sessionStorage.removeItem(
                                            'luma_servicios_seleccionados'
                                        );

                                        const cliente = <?php echo $nombre_seguro; ?>;
                                        const nombres = <?php echo $servicios_seguros; ?>;
                                        const fecha = <?php echo $fecha_segura; ?>;
                                        const hora = <?php echo $hora_segura; ?>;
                                        const precio = <?php echo $precio_seguro; ?>;
                                        const duracion = <?php echo $duracion_segura; ?>;

                                        document.getElementById("nombreCliente").textContent = cliente;

                                        document.getElementById("fechaCita").textContent = fecha;

                                        document.getElementById("horaCita").textContent = hora;

                                        document.getElementById("serviciosCita").textContent =
                                            nombres.join(", ");

                                        document.getElementById("duracionCita").textContent =
                                            duracion;

                                        document.getElementById("precioCita").textContent =
                                            Number(precio).toFixed(2);

                                        function volverInicio() {
                                            window.location.href = "pagina_principal.php";
                                        }

                                        function salirGoogle() {
                                            window.location.href = "https://www.google.com/";
                                        }

                                    </script>

                                </body>
                                </html>

                                <?php
                                exit;

                            } catch (Throwable $e) {

                                mysqli_rollback($conexion);

                                $mensaje = "No se pudo registrar la cita. Verifica la información e inténtalo nuevamente.";
                            }
                        }
                    }
                }
            }
        }
    }
}

/* =========================================================
   FUNCIÓN PARA ESCAPAR TEXTO
========================================================= */

function h($texto)
{
    return htmlspecialchars((string)$texto, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reservar cita | LUMA</title>

    <style>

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

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            min-height: 100vh;
            font-family: Arial, Helvetica, sans-serif;
            color: var(--negro);

            background:
                radial-gradient(
                    circle at top left,
                    rgba(255,255,255,.95),
                    transparent 35%
                ),
                linear-gradient(
                    135deg,
                    var(--rosa-claro),
                    var(--rosa-suave),
                    var(--rosa)
                );

            padding: 30px 20px;
        }

        .contenedor {
            max-width: 900px;
            margin: auto;
        }

        .logo {
            text-align: center;
            margin-bottom: 25px;
        }

        .nombre-logo {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 39px;
            letter-spacing: 8px;
            color: var(--azul-logo);
        }

        .sublogo {
            font-size: 10px;
            letter-spacing: 4px;
            color: var(--morado);
            margin-top: 4px;
        }

        .tarjeta {
            background: rgba(255,255,255,.96);
            border-radius: 28px;
            padding: 32px;
            box-shadow: 0 20px 55px rgba(184,63,145,.16);
            border: 1px solid rgba(255,255,255,.9);
        }

        .titulo {
            text-align: center;
            margin-bottom: 25px;
        }

        .titulo h1 {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 30px;
            margin-bottom: 7px;
            font-weight: normal;
        }

        .titulo p {
            color: var(--gris);
            font-size: 13px;
            line-height: 1.7;
        }

        .cliente {
            background: linear-gradient(135deg, var(--rosa-claro), #fce8f3);
            border: 1px solid #f1c8dc;
            border-radius: 18px;
            padding: 16px 19px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .icono-cliente {
            width: 43px;
            height: 43px;
            border-radius: 50%;
            background: var(--rosa);
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 20px;
            flex-shrink: 0;
        }

        .datos-cliente strong {
            display: block;
            color: var(--rosa-fuerte);
            font-size: 12px;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .datos-cliente span {
            font-size: 16px;
            font-weight: bold;
        }

        .subtitulo {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 23px;
            font-weight: normal;
            margin-bottom: 18px;
        }

        .lista-servicios {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .servicio {
            display: grid;
            grid-template-columns: 150px 1fr;
            gap: 20px;
            padding: 15px;
            background: #fffafd;
            border: 1px solid #f1d7e5;
            border-radius: 20px;
        }

        .imagen-servicio {
            width: 100%;
            height: 135px;
            object-fit: cover;
            border-radius: 15px;
            background: var(--rosa-suave);
        }

        .categoria {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            background: var(--rosa-suave);
            color: var(--rosa-fuerte);
            font-size: 10px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .info-servicio h3 {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 21px;
            font-weight: normal;
            margin-bottom: 7px;
        }

        .descripcion {
            color: var(--gris);
            font-size: 12px;
            line-height: 1.6;
            margin-bottom: 10px;
        }

        .datos-servicio {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .dato {
            padding: 8px 11px;
            background: white;
            border: 1px solid #f0d0df;
            border-radius: 12px;
            font-size: 12px;
        }

        .dato strong {
            color: var(--rosa-fuerte);
        }

        .resumen {
            margin-top: 22px;
            padding: 20px;
            border: 1px solid var(--rosa);
            border-radius: 18px;
            background: linear-gradient(135deg, #fff7fc, #fce8f3);
        }

        .resumen h3 {
            font-family: Georgia, "Times New Roman", serif;
            font-weight: normal;
            font-size: 21px;
            margin-bottom: 13px;
        }

        .resumen-linea {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-top: 10px;
            font-size: 13px;
        }

        .resumen-linea strong {
            color: var(--rosa-fuerte);
        }

        .separador {
            height: 1px;
            background: #f0d0df;
            margin: 28px 0;
        }

        .mensaje {
            padding: 13px 15px;
            border-radius: 14px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 13px;
            line-height: 1.6;
            background: #fff0f5;
            border: 1px solid #efb9d3;
            color: #a33d78;
        }

        .formulario {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .campo label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .campo input {
            width: 100%;
            height: 50px;
            border: 1.5px solid #edc3da;
            border-radius: 14px;
            padding: 0 15px;
            background: #fffafd;
            color: var(--negro);
            font-size: 14px;
            outline: none;
        }

        .campo input:focus {
            border-color: var(--rosa-medio);
            box-shadow: 0 0 0 4px rgba(217,138,181,.13);
        }

        .btn-confirmar {
            width: 100%;
            min-height: 55px;
            margin-top: 23px;
            border: none;
            border-radius: 17px;
            background: linear-gradient(135deg, var(--rosa-medio), var(--rosa-fuerte));
            color: white;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            box-shadow: 0 10px 22px rgba(184,63,145,.22);
            transition: .25s;
        }

        .btn-confirmar:hover {
            transform: translateY(-2px);
            background: var(--morado);
        }

        .regresar {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: var(--morado);
            text-decoration: none;
            font-size: 13px;
        }

        .regresar:hover {
            color: var(--rosa-fuerte);
        }

        @media (max-width: 650px) {

            body {
                padding: 20px 12px;
            }

            .tarjeta {
                padding: 23px 17px;
            }

            .servicio {
                grid-template-columns: 1fr;
            }

            .imagen-servicio {
                height: 200px;
            }

            .formulario {
                grid-template-columns: 1fr;
            }

            .nombre-logo {
                font-size: 34px;
            }

            .titulo h1 {
                font-size: 27px;
            }
        }

    </style>

</head>

<body>

<div class="contenedor">

    <div class="logo">
        <div class="nombre-logo">LUMA</div>
        <div class="sublogo">ESTUDIO DE BELLEZA</div>
    </div>

    <div class="tarjeta">

        <div class="titulo">
            <h1>Reserva tu cita</h1>
            <p>Revisa tus servicios y elige la fecha y hora que prefieras.</p>
        </div>

        <div class="cliente">

            <div class="icono-cliente">♡</div>

            <div class="datos-cliente">
                <strong>Cliente</strong>
                <span><?php echo h($nombre_cliente); ?></span>
            </div>

        </div>

        <h2 class="subtitulo">Tus servicios seleccionados</h2>

        <div class="lista-servicios">

            <?php foreach ($servicios as $servicio): ?>

                <?php
                    $imagen = trim($servicio["imagen"] ?? "");
                    $imagen = str_replace("\\", "/", $imagen);

                    if (
                        $imagen !== "" &&
                        strpos($imagen, "http://") !== 0 &&
                        strpos($imagen, "https://") !== 0
                    ) {
                        $imagen = ltrim($imagen, "/");

                        if (strpos($imagen, "imagenes/") !== 0) {
                            $imagen = "imagenes/" . $imagen;
                        }
                    }
                ?>

                <article class="servicio">

                    <?php if ($imagen !== ""): ?>

                        <img
                            class="imagen-servicio"
                            src="<?php echo h($imagen); ?>"
                            alt="<?php echo h($servicio["nombre"]); ?>"
                            onerror="this.style.display='none';"
                        >

                    <?php else: ?>

                        <div class="imagen-servicio"></div>

                    <?php endif; ?>

                    <div class="info-servicio">

                        <span class="categoria">
                            <?php echo h($servicio["nombre_categoria"]); ?>
                        </span>

                        <h3><?php echo h($servicio["nombre"]); ?></h3>

                        <p class="descripcion">
                            <?php echo h($servicio["descripcion"]); ?>
                        </p>

                        <div class="datos-servicio">

                            <div class="dato">
                                <strong>Precio:</strong>
                                $<?php echo number_format($servicio["precio"], 2); ?>
                            </div>

                            <div class="dato">
                                <strong>Duración:</strong>
                                <?php echo (int)$servicio["duracion"]; ?> min
                            </div>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

        <div class="resumen">

            <h3>Resumen de tu cita</h3>

            <div class="resumen-linea">
                <span>Servicios elegidos</span>
                <strong><?php echo count($servicios); ?></strong>
            </div>

            <div class="resumen-linea">
                <span>Duración total</span>
                <strong><?php echo $total_duracion; ?> minutos</strong>
            </div>

            <div class="resumen-linea">
                <span>Total a pagar</span>
                <strong>$<?php echo number_format($total_precio, 2); ?></strong>
            </div>

        </div>

        <div class="separador"></div>

        <h2 class="subtitulo">Elige fecha y hora</h2>

        <?php if ($mensaje !== ""): ?>

            <div class="mensaje">
                <?php echo h($mensaje); ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="citas.php">

            <?php foreach ($ids_servicios as $id): ?>

                <input
                    type="hidden"
                    name="selected_ids[]"
                    value="<?php echo (int)$id; ?>"
                >

            <?php endforeach; ?>

            <div class="formulario">

                <div class="campo">

                    <label for="fecha_cita">Fecha de la cita</label>

                    <input
                        type="date"
                        id="fecha_cita"
                        name="fecha_cita"
                        min="<?php echo h($fecha_minima); ?>"
                        value="<?php echo h($fecha_formulario); ?>"
                        required
                    >

                </div>

                <div class="campo">

                    <label for="hora_cita">Hora de inicio</label>

                    <input
                        type="time"
                        id="hora_cita"
                        name="hora_cita"
                        min="09:00"
                        max="<?php echo h($hora_limite); ?>"
                        step="60"
                        value="<?php echo h($hora_formulario); ?>"
                        required
                    >

                </div>

            </div>

            <button type="submit" class="btn-confirmar">
                Confirmar mi cita 💗
            </button>

        </form>

        <a href="catalogoEB.php" class="regresar">
            ← Regresar al catálogo
        </a>

    </div>

</div>

</body>
</html>