<?php

session_start();

require_once "conexion.php";

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $password = trim($_POST["password"] ?? "");

    if ($password === "") {

        $mensaje = "Por favor, escribe tu contraseña.";

    } elseif (!ctype_digit($password)) {

        $mensaje = "La contraseña debe contener únicamente números.";

    } else {

        $sql = "
            SELECT
                id_cliente,
                nombre,
                contrasena
            FROM clientes
            WHERE contrasena IS NOT NULL
            AND contrasena <> ''
        ";

        $resultado = mysqli_query($conexion, $sql);

        $cliente_encontrado = false;

        if ($resultado) {

            while ($cliente = mysqli_fetch_assoc($resultado)) {

                if (password_verify($password, $cliente["contrasena"])) {

                    $cliente_encontrado = true;

                    session_regenerate_id(true);

                    $_SESSION["id_cliente"] = $cliente["id_cliente"];
                    $_SESSION["nombre_cliente"] = $cliente["nombre"];

                    unset($_SESSION["nuevo_password_hash"]);

                    $nombre = htmlspecialchars(
                        $cliente["nombre"],
                        ENT_QUOTES,
                        "UTF-8"
                    );

                    echo "
                    <script>
                        alert('💗 ¡Bienvenida nuevamente, $nombre!');
                        window.location.href = 'catalogoEB.php';
                    </script>
                    ";

                    exit;
                }
            }

            mysqli_free_result($resultado);
        }

        if (!$cliente_encontrado) {

            $_SESSION["nuevo_password_hash"] = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            echo "
            <script>
                alert(
                    '💗 ¡Bienvenida a LUMA!\\n\\n' +
                    'Esta será tu contraseña personal para ingresar nuevamente.\\n\\n' +
                    'Ahora completa tus datos para crear tu registro.'
                );

                window.location.href = 'registro_clientesEB.php';
            </script>
            ";

            exit;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Iniciar sesión | LUMA</title>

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

/* FONDO */

body {

    min-height: 100vh;

    display: flex;

    justify-content: center;

    align-items: center;

    padding: 75px 18px 25px;

    font-family: Arial, Helvetica, sans-serif;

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

/* BOTÓN DE ADMINISTRACIÓN */

.boton-administracion {

    position: fixed;

    top: 25px;

    right: 30px;

    display: inline-flex;

    align-items: center;

    justify-content: center;

    padding: 11px 20px;

    border: 1px solid transparent;

    border-radius: 13px;

    background: rgba(255, 255, 255, 0.65);

    color: #403943;

    text-decoration: none;

    font-size: 14px;

    font-weight: 600;

    letter-spacing: 0.3px;

    transition: all 0.3s ease;

    z-index: 100;

}

.boton-administracion:hover {

    background: #fce0ee;

    color: var(--rosa-fuerte);

    border-color: #efbad5;

    box-shadow:
        0 5px 16px rgba(184, 63, 145, 0.13);

    transform: translateY(-2px);

}

.boton-administracion:focus-visible {

    outline: 3px solid var(--rosa-fuerte);

    outline-offset: 3px;

}

/* CONTENEDOR */

.contenedor {

    width: 100%;

    max-width: 430px;

}

/* LOGO */

.logo {

    text-align: center;

    margin-bottom: 22px;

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

    border: 3px solid var(--azul-logo);

    border-radius: 50%;

    position: absolute;

    left: 9px;

    top: 7px;

}

.linea {

    width: 4px;

    height: 50px;

    background: var(--azul-logo);

    position: absolute;

    left: 29px;

    top: 3px;

    transform: rotate(35deg);

    border-radius: 10px;

}

.curva {

    width: 28px;

    height: 16px;

    border-bottom: 3px solid var(--azul-logo);

    border-radius: 0 0 50% 50%;

    position: absolute;

    left: 17px;

    top: 31px;

}

.estrella {

    position: absolute;

    color: var(--rosa-fuerte);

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

    font-family: Georgia, "Times New Roman", serif;

    font-size: 39px;

    letter-spacing: 8px;

    color: var(--rosa-fuerte);

}

.sublogo {

    font-size: 10px;

    letter-spacing: 4px;

    color: var(--morado);

    margin-top: 3px;

}

/* TARJETA */

.tarjeta {

    background: rgba(255, 255, 255, .95);

    border-radius: 28px;

    padding: 35px 32px;

    box-shadow:
        0 20px 55px rgba(184, 63, 145, .18);

}

.tarjeta h1 {

    font-family: Georgia, "Times New Roman", serif;

    text-align: center;

    font-size: 29px;

    margin-bottom: 8px;

}

.descripcion {

    text-align: center;

    color: var(--gris);

    font-size: 13px;

    line-height: 1.5;

    margin-bottom: 25px;

}

/* MENSAJES */

.mensaje {

    background: #fff0f5;

    color: #a33d78;

    border: 1px solid #efb9d3;

    padding: 12px 14px;

    border-radius: 13px;

    text-align: center;

    font-size: 13px;

    margin-bottom: 18px;

}

/* CAMPOS */

.campo {

    margin-bottom: 20px;

}

.campo label {

    display: block;

    font-size: 13px;

    font-weight: bold;

    margin-bottom: 8px;

}

.campo-contrasena {

    position: relative;

}

.campo input {

    width: 100%;

    height: 52px;

    border: 1.5px solid #e9bfd6;

    border-radius: 15px;

    padding: 0 50px 0 16px;

    background: #fffafd;

    color: var(--negro);

    font-size: 16px;

    letter-spacing: 3px;

    outline: none;

}

.campo input:focus {

    border-color: var(--rosa-medio);

    box-shadow:
        0 0 0 4px rgba(217, 138, 181, .13);

}

/* BOTÓN MOSTRAR CONTRASEÑA */

.btn-ojo {

    position: absolute;

    right: 13px;

    top: 50%;

    transform: translateY(-50%);

    border: none;

    background: transparent;

    cursor: pointer;

    font-size: 19px;

    color: var(--rosa-fuerte);

}

/* BOTÓN CONTINUAR */

.btn-iniciar {

    width: 100%;

    height: 54px;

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
        0 10px 23px rgba(184, 63, 145, .23);

    transition: .25s;

}

.btn-iniciar:hover {

    transform: translateY(-2px);

}

/* REGRESAR */

.regresar {

    display: block;

    text-align: center;

    margin-top: 20px;

    text-decoration: none;

    color: var(--morado);

    font-size: 13px;

}

.regresar:hover {

    color: var(--rosa-fuerte);

}

/* RESPONSIVE */

@media (max-width: 450px) {

    .tarjeta {

        padding: 30px 22px;

    }

    .nombre-logo {

        font-size: 34px;

    }

    .boton-administracion {

        top: 15px;

        right: 15px;

        padding: 9px 14px;

        font-size: 12px;

    }

}

</style>

</head>

<body>

<!-- ACCESO AL ADMINISTRADOR -->

<a
    href="login_admin.php"
    class="boton-administracion"
>
    Administración
</a>

<div class="contenedor">

    <!-- LOGOTIPO LUMA -->

    <div class="logo">

        <div class="simbolo">

            <div class="circulo"></div>

            <div class="linea"></div>

            <div class="curva"></div>

            <div class="estrella uno">✦</div>

            <div class="estrella dos">✦</div>

            <div class="estrella tres">✧</div>

        </div>

        <div class="nombre-logo">
            LUMA
        </div>

        <div class="sublogo">
            ESTUDIO DE BELLEZA
        </div>

    </div>

    <!-- INICIO DE SESIÓN DEL CLIENTE -->

    <div class="tarjeta">

        <h1>Bienvenida</h1>

        <p class="descripcion">
            Ingresa tu contraseña personal
            para continuar a LUMA.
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

        <form method="POST" action="">

            <div class="campo">

                <label for="password">
                    Contraseña personal
                </label>

                <div class="campo-contrasena">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        inputmode="numeric"
                        pattern="[0-9]+"
                        maxlength="20"
                        placeholder="Escribe tu contraseña"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="btn-ojo"
                        onclick="mostrarPassword()"
                        id="btnOjo"
                        aria-label="Mostrar u ocultar contraseña"
                    >
                        👁
                    </button>

                </div>

            </div>

            <button
                type="submit"
                class="btn-iniciar"
            >
                Continuar
            </button>

        </form>

        <a
            href="pagina_principalEB.php"
            class="regresar"
        >
            ← Regresar
        </a>

    </div>

</div>

<script>

function mostrarPassword() {

    const password = document.getElementById("password");

    const boton = document.getElementById("btnOjo");

    if (password.type === "password") {

        password.type = "text";

        boton.textContent = "🙈";

    } else {

        password.type = "password";

        boton.textContent = "👁";

    }

}

</script>

</body>

</html>