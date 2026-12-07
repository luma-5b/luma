<?php

session_start();

require_once "conexion.php";


/* =========================================================
   VERIFICAR CONTRASEÑA TEMPORAL
========================================================= */

if (
    !isset($_SESSION["nuevo_password_hash"]) ||
    empty($_SESSION["nuevo_password_hash"])
) {

    header("Location: loginEB.php");

    exit;
}


$mensaje = "";


/* =========================================================
   REGISTRAR CLIENTE
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim(
        $_POST["nombre"] ?? ""
    );

    $telefono = trim(
        $_POST["telefono"] ?? ""
    );

    $correo = trim(
        $_POST["correo"] ?? ""
    );

    $edad = trim(
        $_POST["edad"] ?? ""
    );

    $genero = trim(
        $_POST["genero"] ?? ""
    );


    /* =====================================================
       VALIDAR CAMPOS
    ===================================================== */

    if (
        $nombre === "" ||
        $telefono === "" ||
        $correo === "" ||
        $edad === "" ||
        $genero === ""
    ) {

        $mensaje =
            "Por favor, completa todos los campos.";

    }

    elseif (
        !ctype_digit($edad) ||
        (int)$edad < 1 ||
        (int)$edad > 100
    ) {

        $mensaje =
            "Por favor, escribe una edad válida.";

    }

    elseif (
        $genero !== "Femenino" &&
        $genero !== "Masculino"
    ) {

        $mensaje =
            "Selecciona un género válido.";

    }

    else {

        /*
         * RECUPERAR LA CONTRASEÑA QUE EL CLIENTE
         * CREÓ EN loginEB.php
         */

        $password_hash =
            $_SESSION["nuevo_password_hash"];


        /*
         * FECHA AUTOMÁTICA
         */

        $fecha_registro =
            date("Y-m-d H:i:s");


        /* =================================================
           INSERTAR CLIENTE
        ================================================= */

        $sql = "
            INSERT INTO clientes
            (
                nombre,
                telefono,
                correo,
                edad,
                genero,
                fecha_registro,
                contrasena
            )
            VALUES
            (?, ?, ?, ?, ?, ?, ?)
        ";


        $stmt =
            mysqli_prepare(
                $conexion,
                $sql
            );


        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "sssisss",
                $nombre,
                $telefono,
                $correo,
                $edad,
                $genero,
                $fecha_registro,
                $password_hash
            );


            if (
                mysqli_stmt_execute(
                    $stmt
                )
            ) {

                /* =========================================
                   GUARDAR INFORMACIÓN DEL CLIENTE
                ========================================== */

                $_SESSION["id_cliente"] =
                    mysqli_insert_id($conexion);

                $_SESSION["nombre_cliente"] =
                    $nombre;


                /*
                 * YA NO NECESITAMOS LA CONTRASEÑA
                 * TEMPORAL PORQUE YA SE GUARDÓ.
                 */

                unset(
                    $_SESSION["nuevo_password_hash"]
                );


                $nombre_mensaje =
                    htmlspecialchars(
                        $nombre,
                        ENT_QUOTES,
                        "UTF-8"
                    );


                /*
                 * IR DIRECTAMENTE AL CATÁLOGO
                 */

                echo "

                <script>

                    alert(
                        '💗 ¡Registro exitoso, $nombre_mensaje!'
                    );

                    window.location.href =
                        'catalogoEB.php';

                </script>

                ";

                exit;

            } else {

                $mensaje =
                    "No fue posible guardar tu registro.";

            }


            mysqli_stmt_close($stmt);

        } else {

            $mensaje =
                "Ocurrió un error al preparar el registro.";

        }
    }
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

<title>
    Registro | LUMA
</title>

<style>

:root {

    --rosa-claro: #fff7fc;
    --rosa-suave: #fce0ee;
    --rosa: #f3c4dc;
    --rosa-medio: #d98ab5;
    --rosa-fuerte: #b83f91;
    --morado: #7b68c8;
    --azul-logo: #168fbd;
    --negro: #302b38;
    --gris: #6f6873;
}

* {

    box-sizing: border-box;

    margin: 0;

    padding: 0;
}

body {

    min-height: 100vh;

    display: flex;

    justify-content: center;

    align-items: center;

    padding: 25px 18px;

    font-family:
        Arial,
        Helvetica,
        sans-serif;

    background:

        radial-gradient(
            circle at top left,
            #ffffff,
            transparent 35%
        ),

        linear-gradient(
            135deg,
            var(--rosa-claro),
            var(--rosa-suave),
            var(--rosa)
        );

    color: var(--negro);
}

.contenedor {

    width: 100%;

    max-width: 500px;
}

.logo {

    text-align: center;

    margin-bottom: 20px;
}

.simbolo {

    width: 60px;

    height: 60px;

    margin: 0 auto 5px;

    position: relative;
}

.circulo {

    width: 43px;

    height: 43px;

    border:
        3px solid
        var(--azul-logo);

    border-radius: 50%;

    position: absolute;

    left: 9px;

    top: 7px;
}

.linea {

    width: 4px;

    height: 50px;

    background:
        var(--azul-logo);

    position: absolute;

    left: 29px;

    top: 3px;

    transform:
        rotate(35deg);

    border-radius: 10px;
}

.curva {

    width: 28px;

    height: 16px;

    border-bottom:
        3px solid
        var(--azul-logo);

    border-radius:
        0 0 50% 50%;

    position: absolute;

    left: 17px;

    top: 31px;
}

.estrella {

    position: absolute;

    color:
        var(--rosa-fuerte);

    font-size: 13px;
}

.estrella.uno {

    top: 0;

    right: 0;
}

.estrella.dos {

    bottom: 1px;

    left: 0;

    font-size: 9px;
}

.estrella.tres {

    top: 18px;

    right: -6px;

    font-size: 8px;
}

.nombre-logo {

    font-family:
        Georgia,
        "Times New Roman",
        serif;

    font-size: 39px;

    letter-spacing: 8px;

    color:
        var(--rosa-fuerte);
}

.sublogo {

    font-size: 10px;

    letter-spacing: 4px;

    color:
        var(--morado);

    margin-top: 3px;
}

.tarjeta {

    background:
        rgba(
            255,
            255,
            255,
            .95
        );

    border-radius: 28px;

    padding: 32px;

    box-shadow:
        0 20px 55px
        rgba(
            184,
            63,
            145,
            .18
        );
}

.tarjeta h1 {

    font-family:
        Georgia,
        "Times New Roman",
        serif;

    text-align: center;

    font-size: 29px;

    margin-bottom: 8px;
}

.descripcion {

    text-align: center;

    color:
        var(--gris);

    font-size: 13px;

    line-height: 1.5;

    margin-bottom: 25px;
}

.mensaje {

    background:
        #fff0f5;

    color:
        #a33d78;

    border:
        1px solid
        #efb9d3;

    padding:
        12px 14px;

    border-radius: 13px;

    text-align: center;

    font-size: 13px;

    margin-bottom: 18px;
}

.formulario {

    display: grid;

    grid-template-columns:
        1fr 1fr;

    gap: 17px;
}

.campo {

    margin-bottom: 2px;
}

.campo-completo {

    grid-column:
        1 / -1;
}

.campo label {

    display: block;

    font-size: 13px;

    font-weight: bold;

    margin-bottom: 8px;
}

.campo input,
.campo select {

    width: 100%;

    height: 49px;

    border:
        1.5px solid
        #e9bfd6;

    border-radius: 14px;

    padding:
        0 14px;

    background:
        #fffafd;

    color:
        var(--negro);

    font-size: 14px;

    outline: none;
}

.campo input:focus,
.campo select:focus {

    border-color:
        var(--rosa-medio);

    box-shadow:
        0 0 0 4px
        rgba(
            217,
            138,
            181,
            .13
        );
}

.btn-registrarme {

    grid-column:
        1 / -1;

    width: 100%;

    height: 54px;

    margin-top: 5px;

    border: none;

    border-radius: 16px;

    background:
        linear-gradient(
            135deg,
            var(--rosa-medio),
            var(--rosa-fuerte)
        );

    color: white;

    font-size: 15px;

    font-weight: bold;

    cursor: pointer;

    box-shadow:
        0 10px 23px
        rgba(
            184,
            63,
            145,
            .23
        );

    transition: .25s;
}

.btn-registrarme:hover {

    transform:
        translateY(-2px);
}

.regresar {

    display: block;

    text-align: center;

    margin-top: 20px;

    text-decoration: none;

    color:
        var(--morado);

    font-size: 13px;
}

.regresar:hover {

    color:
        var(--rosa-fuerte);
}

@media (max-width: 520px) {

    .tarjeta {

        padding:
            28px 21px;
    }

    .formulario {

        grid-template-columns:
            1fr;
    }

    .campo-completo,
    .btn-registrarme {

        grid-column:
            auto;
    }

    .nombre-logo {

        font-size: 34px;
    }
}

</style>

</head>

<body>

<div class="contenedor">

    <div class="logo">

        <div class="simbolo">

            <div class="circulo"></div>

            <div class="linea"></div>

            <div class="curva"></div>

            <div class="estrella uno">
                ✦
            </div>

            <div class="estrella dos">
                ✦
            </div>

            <div class="estrella tres">
                ✧
            </div>

        </div>

        <div class="nombre-logo">
            LUMA
        </div>

        <div class="sublogo">
            ESTUDIO DE BELLEZA
        </div>

    </div>


    <div class="tarjeta">

        <h1>
            Crea tu registro
        </h1>

        <p class="descripcion">

            Completa tus datos para comenzar
            a disfrutar de LUMA.

        </p>


        <?php if ($mensaje !== ""): ?>

            <div class="mensaje">

                <?php

                echo htmlspecialchars(
                    $mensaje,
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </div>

        <?php endif; ?>


        <form
            method="POST"
            action=""
            class="formulario"
        >


            <!-- NOMBRE -->

            <div class="campo campo-completo">

                <label for="nombre">
                    Nombre completo
                </label>

                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    maxlength="100"
                    placeholder="Escribe tu nombre"
                    value="<?php
                        echo htmlspecialchars(
                            $_POST["nombre"] ?? "",
                            ENT_QUOTES,
                            "UTF-8"
                        );
                    ?>"
                    required
                >

            </div>


            <!-- TELÉFONO -->

            <div class="campo">

                <label for="telefono">
                    Teléfono
                </label>

                <input
                    type="tel"
                    id="telefono"
                    name="telefono"
                    maxlength="20"
                    placeholder="Tu teléfono"
                    value="<?php
                        echo htmlspecialchars(
                            $_POST["telefono"] ?? "",
                            ENT_QUOTES,
                            "UTF-8"
                        );
                    ?>"
                    required
                >

            </div>


            <!-- CORREO -->

            <div class="campo">

                <label for="correo">
                    Correo electrónico
                </label>

                <input
                    type="email"
                    id="correo"
                    name="correo"
                    maxlength="100"
                    placeholder="tucorreo@ejemplo.com"
                    value="<?php
                        echo htmlspecialchars(
                            $_POST["correo"] ?? "",
                            ENT_QUOTES,
                            "UTF-8"
                        );
                    ?>"
                    required
                >

            </div>


            <!-- EDAD -->

            <div class="campo">

                <label for="edad">
                    Edad
                </label>

                <input
                    type="number"
                    id="edad"
                    name="edad"
                    min="1"
                    max="100"
                    placeholder="Tu edad"
                    value="<?php
                        echo htmlspecialchars(
                            $_POST["edad"] ?? "",
                            ENT_QUOTES,
                            "UTF-8"
                        );
                    ?>"
                    required
                >

            </div>


            <!-- GÉNERO -->

            <div class="campo">

                <label for="genero">
                    Género
                </label>

                <select
                    id="genero"
                    name="genero"
                    required
                >

                    <option value="">
                        Selecciona una opción
                    </option>

                    <option value="Femenino">
                        Femenino
                    </option>

                    <option value="Masculino">
                        Masculino
                    </option>

                </select>

            </div>


            <!-- BOTÓN -->

            <button
                type="submit"
                class="btn-registrarme"
            >
                Registrarme
            </button>

        </form>


        <a
            href="loginEB.php"
            class="regresar"
        >
            ← Regresar
        </a>

    </div>

</div>

</body>

</html>