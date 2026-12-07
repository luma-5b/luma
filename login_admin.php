<?php
session_start();
require_once __DIR__ . "/conexion.php";

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre_usuario = trim($_POST["nombre_usuario"] ?? "");
    $contrasena = $_POST["contrasena"] ?? "";

    if ($nombre_usuario === "" || $contrasena === "") {

        $mensaje = "Por favor, completa todos los campos.";

    } else {

        $sql = "SELECT id_usuario, nombre_usuario, contrasena
                FROM usuarios
                WHERE nombre_usuario = ?
                LIMIT 1";

        $stmt = mysqli_prepare($conexion, $sql);

        if ($stmt) {

            mysqli_stmt_bind_param($stmt, "s", $nombre_usuario);
            mysqli_stmt_execute($stmt);

            $resultado = mysqli_stmt_get_result($stmt);
            $usuario = $resultado
                ? mysqli_fetch_assoc($resultado)
                : null;

            mysqli_stmt_close($stmt);

            if (
                $usuario &&
                password_verify($contrasena, $usuario["contrasena"])
            ) {

                session_regenerate_id(true);

                // Usar los mismos nombres que verifica adminEB.php.
                $_SESSION["id_usuario"] = $usuario["id_usuario"];
                $_SESSION["nombre_usuario"] = $usuario["nombre_usuario"];

                // Mostrar bienvenida y abrir el panel correcto.
                echo "<script>
                    alert('¡Bienvenida al panel de administración de LUMA!');
                    window.location.href = '/Vero4B/adminEB.php';
                </script>";
                exit;

            } else {

                $mensaje = "El nombre de usuario o la contraseña son incorrectos.";
            }

        } else {

            $mensaje = "No se pudo consultar la base de datos.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrador | LUMA</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #fff7fc, #fce0ee);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #302b38;
        }

        .contenedor {
            width: 90%;
            max-width: 430px;
            background: white;
            padding: 40px;
            border-radius: 25px;
            box-shadow: 0 10px 35px rgba(184, 63, 145, 0.15);
            text-align: center;
        }

        .logo {
            font-family: Georgia, serif;
            font-size: 42px;
            font-weight: bold;
            color: #b83f91;
            letter-spacing: 4px;
            margin-bottom: 5px;
        }

        .subtitulo {
            color: #7b68c8;
            font-size: 13px;
            letter-spacing: 2px;
            margin-bottom: 30px;
        }

        h1 {
            font-family: Georgia, serif;
            color: #302b38;
            margin-bottom: 8px;
        }

        .descripcion {
            color: #6f6873;
            margin-bottom: 25px;
            font-size: 14px;
        }

        .campo {
            text-align: left;
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
            color: #302b38;
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #f3c4dc;
            border-radius: 12px;
            outline: none;
            font-size: 15px;
        }

        input:focus {
            border-color: #d98ab5;
            box-shadow: 0 0 0 3px rgba(217, 138, 181, 0.15);
        }

        .boton {
            width: 100%;
            border: none;
            padding: 14px;
            border-radius: 13px;
            background: #b83f91;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 8px;
        }

        .boton:hover {
            background: #a33480;
        }

        .error {
            background: #fff0f0;
            color: #b83f91;
            border-radius: 10px;
            padding: 10px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .volver {
            display: inline-block;
            margin-top: 22px;
            color: #7b68c8;
            text-decoration: none;
            font-size: 14px;
        }

        .volver:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>

<div class="contenedor">

    <div class="logo">LUMA</div>
    <div class="subtitulo">ESTUDIO DE BELLEZA</div>

    <h1>Administrador</h1>

    <p class="descripcion">
        Ingresa tus datos para acceder al panel administrativo.
    </p>

    <?php if ($mensaje !== ""): ?>
        <div class="error">
            <?= htmlspecialchars($mensaje, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="/Vero4B/login_admin.php">

        <div class="campo">
            <label for="nombre_usuario">Nombre de usuario</label>
            <input
                type="text"
                id="nombre_usuario"
                name="nombre_usuario"
                placeholder="Escribe tu usuario"
                autocomplete="username"
                required
            >
        </div>

        <div class="campo">
            <label for="contrasena">Contraseña</label>
            <input
                type="password"
                id="contrasena"
                name="contrasena"
                placeholder="Escribe tu contraseña"
                autocomplete="current-password"
                required
            >
        </div>

        <button type="submit" class="boton">Entrar</button>

    </form>

    <a href="pagina_principalEB.php" class="volver">
        ← Volver a LUMA
    </a>

</div>

</body>
</html>