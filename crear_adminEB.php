<?php

require_once "conexion.php";

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre_usuario = trim($_POST["nombre_usuario"] ?? "");
    $contrasena = trim($_POST["contrasena"] ?? "");

    if ($nombre_usuario === "" || $contrasena === "") {

        $mensaje = "Por favor, completa todos los campos.";

    } else {

        $sql = "
            SELECT id_usuario
            FROM usuarios
            WHERE nombre_usuario = ?
            LIMIT 1
        ";

        $stmt = mysqli_prepare($conexion, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "s",
            $nombre_usuario
        );

        mysqli_stmt_execute($stmt);

        $resultado = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($resultado) > 0) {

            $mensaje =
                "Ese administrador ya existe.";

        } else {

            $contrasena_hash = password_hash(
                $contrasena,
                PASSWORD_DEFAULT
            );

            $sql_insertar = "
                INSERT INTO usuarios
                (
                    nombre_usuario,
                    contrasena
                )
                VALUES
                (
                    ?,
                    ?
                )
            ";

            $stmt_insertar =
                mysqli_prepare(
                    $conexion,
                    $sql_insertar
                );

            mysqli_stmt_bind_param(
                $stmt_insertar,
                "ss",
                $nombre_usuario,
                $contrasena_hash
            );

            if (
                mysqli_stmt_execute(
                    $stmt_insertar
                )
            ) {

                $mensaje =
                    "Administrador creado correctamente.";

            } else {

                $mensaje =
                    "No se pudo crear el administrador.";
            }

            mysqli_stmt_close(
                $stmt_insertar
            );
        }

        mysqli_stmt_close($stmt);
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
    Crear administrador | LUMA
</title>

<style>

:root {

    --rosa-fondo: #fff0f8;
    --rosa-claro: #fff7fc;
    --rosa-suave: #fce0ee;
    --rosa-medio: #d98ab5;
    --rosa-fuerte: #b83f91;
    --morado: #7b68c8;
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

    padding: 20px;

    font-family:
        Arial,
        Helvetica,
        sans-serif;

    background:
        linear-gradient(
            135deg,
            var(--rosa-claro),
            var(--rosa-suave),
            var(--rosa)
        );

    color:
        var(--negro);
}

.contenedor {

    width: 100%;

    max-width: 430px;
}

.logo {

    text-align: center;

    margin-bottom: 25px;
}

.nombre-logo {

    font-family:
        Georgia,
        "Times New Roman",
        serif;

    font-size: 40px;

    letter-spacing: 8px;

    color:
        var(--rosa-fuerte);
}

.sublogo {

    font-size: 10px;

    letter-spacing: 4px;

    color:
        var(--morado);
}

.tarjeta {

    background:
        rgba(255,255,255,.96);

    border-radius: 28px;

    padding: 35px 32px;

    box-shadow:
        0 20px 55px
        rgba(184,63,145,.18);
}

h1 {

    text-align: center;

    font-family:
        Georgia,
        "Times New Roman",
        serif;

    font-size: 28px;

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

    padding: 12px;

    border-radius: 12px;

    background:
        #fff0f5;

    color:
        #a33d78;

    text-align: center;

    font-size: 13px;

    margin-bottom: 18px;
}

.campo {

    margin-bottom: 20px;
}

label {

    display: block;

    font-size: 13px;

    font-weight: bold;

    margin-bottom: 8px;
}

input {

    width: 100%;

    height: 52px;

    border:
        1.5px solid
        #e9bfd6;

    border-radius: 15px;

    padding: 0 16px;

    background:
        #fffafd;

    font-size: 15px;

    outline: none;
}

input:focus {

    border-color:
        var(--rosa-medio);

    box-shadow:
        0 0 0 4px
        rgba(217,138,181,.13);
}

button {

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
}

</style>

</head>

<body>

<div class="contenedor">

    <div class="logo">

        <div class="nombre-logo">
            LUMA
        </div>

        <div class="sublogo">
            ESTUDIO DE BELLEZA
        </div>

    </div>

    <div class="tarjeta">

        <h1>
            Crear administrador
        </h1>

        <p class="descripcion">
            Registra los datos que utilizarás
            para entrar al panel de administración.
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

        <form method="POST">

            <div class="campo">

                <label for="nombre_usuario">
                    Nombre de administrador
                </label>

                <input
                    type="text"
                    id="nombre_usuario"
                    name="nombre_usuario"
                    placeholder="Ejemplo: Administradora LUMA"
                    maxlength="100"
                    required
                >

            </div>

            <div class="campo">

                <label for="contrasena">
                    Contraseña
                </label>

                <input
                    type="password"
                    id="contrasena"
                    name="contrasena"
                    placeholder="Escribe tu contraseña"
                    maxlength="100"
                    required
                >

            </div>

            <button type="submit">
                Crear administrador
            </button>

        </form>

    </div>

</div>

</body>

</html>