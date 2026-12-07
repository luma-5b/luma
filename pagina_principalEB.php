<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>LUMA | Estudio de Belleza</title>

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
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: var(--rosa-claro);
            color: var(--negro);
        }

        /* =========================
           NAVBAR
        ========================= */

        nav {
            width: 100%;
            background: rgba(255,255,255,0.96);
            padding: 15px 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0 4px 18px rgba(80, 40, 80, 0.08);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .logo-nav {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 34px;
            letter-spacing: 7px;
            color: var(--azul-logo);
            font-weight: 500;
        }

        /* =========================
           HERO
        ========================= */

        .hero {
            min-height: 650px;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 60px 20px;

            background:
                radial-gradient(
                    circle at top left,
                    #ffffff 0%,
                    transparent 35%
                ),
                linear-gradient(
                    135deg,
                    #fff7fc,
                    #fceaf5
                );
        }

        .tarjeta-principal {
            width: min(100%, 900px);
            background: rgba(255,255,255,0.94);
            border-radius: 35px;
            padding: 55px 40px;
            text-align: center;

            box-shadow:
                0 20px 55px rgba(104, 55, 105, 0.14);

            border: 1px solid rgba(217,138,181,0.22);
        }

        .pequeno-titulo {
            color: var(--rosa-fuerte);
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 4px;
            margin-bottom: 18px;
        }

        /* =========================
           LOGO
        ========================= */

        .marca {
            text-align: center;
            padding-top: 20px;
            margin-bottom: 25px;
        }

        .simbolo {
            width: 96px;
            height: 96px;
            margin: 0 auto 8px;
            position: relative;
            color: var(--morado);
        }

        .simbolo .circulo {
            position: absolute;
            inset: 12px 10px 10px;
            border: 5px solid var(--morado);
            border-radius: 50%;
        }

        .simbolo .linea {
            position: absolute;
            left: 46px;
            top: 0;
            width: 5px;
            height: 94px;
            border-radius: 4px;
            background: var(--morado);
        }

        .simbolo .curva {
            position: absolute;
            left: 25px;
            top: 35px;
            width: 48px;
            height: 30px;
            border: 5px solid var(--morado);
            border-top: 0;
            border-radius: 0 0 50% 50%;
        }

        .brillo {
            position: absolute;
            font-size: 27px;
            line-height: 1;
            color: var(--morado);
        }

        .brillo.uno {
            top: 3px;
            right: 3px;
        }

        .brillo.dos {
            top: 29px;
            right: -17px;
        }

        .brillo.tres {
            top: 41px;
            left: -16px;
        }

        .nombre {
            color: var(--azul-logo);
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(50px, 7vw, 76px);
            font-weight: 500;
            letter-spacing: 8px;
            line-height: 1;
        }

        .desde {
            margin-top: 8px;
            color: var(--azul-logo);
            font-size: 20px;
            font-weight: 800;
            letter-spacing: 3px;
        }

        /* =========================
           FRASE
        ========================= */

        .frase {
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(30px, 5vw, 48px);
            color: var(--negro);
            margin-top: 28px;
            margin-bottom: 18px;
        }

        .descripcion {
            max-width: 650px;
            margin: auto;
            color: var(--gris);
            font-size: 17px;
            line-height: 1.8;
        }

        /* =========================
           BOTÓN
        ========================= */

        .boton-login {
            display: inline-block;
            margin-top: 35px;
            padding: 15px 38px;
            border-radius: 50px;

            background:
                linear-gradient(
                    135deg,
                    var(--rosa-fuerte),
                    var(--morado)
                );

            color: white;
            text-decoration: none;
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 1px;

            box-shadow:
                0 10px 25px rgba(184,63,145,0.25);

            transition: 0.3s ease;
        }

        .boton-login:hover {
            transform: translateY(-3px);

            box-shadow:
                0 15px 30px rgba(184,63,145,0.35);
        }

        /* =========================
           INFORMACIÓN
        ========================= */

        .informacion {
            padding: 80px 20px;
            background: white;
        }

        .titulo-seccion {
            text-align: center;
            font-family: Georgia, "Times New Roman", serif;
            font-size: 36px;
            margin-bottom: 45px;
            color: var(--negro);
        }

        .contenedor-info {
            max-width: 950px;
            margin: auto;

            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
        }

        .tarjeta-info {
            padding: 35px;
            background: var(--rosa-claro);
            border-radius: 25px;
            text-align: center;
            border: 1px solid #f3d6e5;
        }

        .icono {
            font-size: 35px;
            margin-bottom: 15px;
        }

        .tarjeta-info h3 {
            color: var(--rosa-fuerte);
            margin-bottom: 10px;
            font-size: 21px;
        }

        .tarjeta-info p {
            color: var(--gris);
            line-height: 1.7;
        }

        /* =========================
           CONOCE LUMA
        ========================= */

        .conoce {
            padding: 90px 20px;
            text-align: center;

            background:
                linear-gradient(
                    135deg,
                    #fff7fc,
                    #f8eef8
                );
        }

        .conoce-contenido {
            max-width: 750px;
            margin: auto;
        }

        .conoce h2 {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 40px;
            margin-bottom: 25px;
        }

        .conoce p {
            color: var(--gris);
            line-height: 1.9;
            font-size: 17px;
        }

        .frase-final {
            margin-top: 40px;
            font-family: Georgia, "Times New Roman", serif;
            font-size: 28px;
            color: var(--morado);
        }

        /* =========================
           FOOTER
        ========================= */

        footer {
            background: var(--negro);
            color: white;
            text-align: center;
            padding: 35px 20px;
        }

        footer .footer-logo {
            font-family: Georgia, "Times New Roman", serif;
            color: var(--rosa);
            font-size: 30px;
            letter-spacing: 6px;
            margin-bottom: 10px;
        }

        footer p {
            color: #d8d3da;
            font-size: 14px;
            margin-top: 5px;
        }

        /* =========================
           RESPONSIVE
        ========================= */

        @media (max-width: 650px) {

            .hero {
                padding: 35px 15px;
            }

            .tarjeta-principal {
                padding: 40px 20px;
                border-radius: 25px;
            }

            .contenedor-info {
                grid-template-columns: 1fr;
            }

            .frase {
                font-size: 31px;
            }

            .descripcion {
                font-size: 15px;
            }

            .nombre {
                font-size: 55px;
            }

            .desde {
                font-size: 16px;
            }

        }

    </style>

</head>


<body>


<!-- =========================
     NAVBAR
========================= -->

<nav>

    <div class="logo-nav">
        LUMA
    </div>

</nav>


<!-- =========================
     HERO PRINCIPAL
========================= -->

<section class="hero">

    <div class="tarjeta-principal">

        <div class="pequeno-titulo">
            ESTUDIO DE BELLEZA
        </div>


        <!-- LOGO COMPLETO -->

        <div class="marca">

            <div class="simbolo">

                <div class="circulo"></div>

                <div class="linea"></div>

                <div class="curva"></div>

                <span class="brillo uno">✦</span>

                <span class="brillo dos">✦</span>

                <span class="brillo tres">✦</span>

            </div>


            <div class="nombre">
                LUMA
            </div>


            <div class="desde">
                DESDE 2026
            </div>

        </div>


        <h1 class="frase">
            Tu belleza, tu esencia.
        </h1>


        <p class="descripcion">

            Un espacio creado para consentirte, cuidar cada detalle
            y ayudarte a expresar tu esencia a través de la belleza.

        </p>


        <!--
            ESTE ES EL ÚNICO ENLACE QUE NECESITAMOS
            PARA PASAR A LA SIGUIENTE INTERFAZ.
        -->

        <a href="loginEB.php" class="boton-login">
            Continuar
        </a>

    </div>

</section>


<!-- =========================
     INFORMACIÓN
========================= -->

<section class="informacion">

    <h2 class="titulo-seccion">
        Un espacio pensado para ti
    </h2>


    <div class="contenedor-info">


        <div class="tarjeta-info">

            <div class="icono">
                ♡
            </div>

            <h3>
                Nuestra ubicación
            </h3>

            <p>
                Centro de Tlaxcala<br>
                Recinto Histórico
            </p>

        </div>


        <div class="tarjeta-info">

            <div class="icono">
                ✦
            </div>

            <h3>
                Horario
            </h3>

            <p>
                Lunes a domingo<br>
                9:00 a.m. — 10:00 p.m.
            </p>

        </div>


    </div>

</section>


<!-- =========================
     CONOCE LUMA
========================= -->

<section class="conoce">

    <div class="conoce-contenido">

        <h2>
            Conoce LUMA
        </h2>

        <p>

            En LUMA creemos que la belleza también es una forma
            de expresar quién eres. Nuestro espacio está pensado
            para ofrecer una experiencia sencilla, agradable
            y especial para cada persona.

        </p>


        <div class="frase-final">

            "Tu esencia merece brillar."

        </div>

    </div>

</section>


<!-- =========================
     FOOTER
========================= -->

<footer>

    <div class="footer-logo">
        LUMA
    </div>

    <p>
        Estudio de Belleza · Desde 2026
    </p>

    <p>
        Centro de Tlaxcala, Recinto Histórico
    </p>

</footer>


</body>

</html>