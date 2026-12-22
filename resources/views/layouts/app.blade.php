<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo', 'Inicio') · Los Gemelos</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        /* ===== Base: Cevichería Los Gemelos ===== */
        :root {
            --azul: #0B4F8A;
            --cielo: #D6EEFC;
            --celeste: #3BB0F0;
            --naranja: #F58220;
            --amarillo: #FFC400;
            --lima: #7AB317;
            --coral: #E8503A;
            --texto: #1B2A38;
            --blanco: #FFFFFF;
            --sombra: 0 2px 6px rgba(11, 79, 138, .08), 0 10px 28px rgba(11, 79, 138, .10);
        }

        * { box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }
        [hidden] { display: none !important; }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Nunito', system-ui, -apple-system, 'Segoe UI', sans-serif;
            color: var(--texto);
            background: linear-gradient(180deg, #C4E7FB 0%, var(--cielo) 260px, #E4F4FE 100%) fixed;
            line-height: 1.4;
        }

        h1, h2, h3, p { margin: 0; }
        a { color: inherit; }

        .contenedor { max-width: 1180px; margin: 0 auto; padding: 20px 16px 48px; }

        /* Botones */
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            min-height: 44px; padding: 0 18px;
            border: 2px solid transparent; border-radius: 12px;
            font: inherit; font-weight: 800; font-size: 1rem; text-decoration: none;
            cursor: pointer; transition: transform .12s, background .15s, border-color .15s;
            -webkit-tap-highlight-color: transparent;
        }
        .btn:active { transform: scale(.97); }
        .btn:focus-visible { outline: 3px solid var(--celeste); outline-offset: 2px; }
        .btn-naranja { background: var(--naranja); color: var(--texto); }
        .btn-naranja:hover { background: #FF9440; }
        .btn-borde { background: var(--blanco); color: var(--azul); border-color: var(--azul); }
        .btn-borde:hover { background: var(--cielo); border-color: var(--celeste); }

        /* Tarjeta de dato */
        .dato {
            background: var(--blanco); border-radius: 22px; padding: 18px 20px;
            box-shadow: var(--sombra);
        }
        .dato .etiqueta { display: block; font-weight: 700; color: #4B6479; }
        .dato .valor { display: block; margin-top: 4px; font-size: 2rem; font-weight: 900; color: var(--azul); }

        /* Aviso sin internet */
        .aviso-internet {
            position: sticky; top: 0; z-index: 100;
            background: var(--coral); color: #fff;
            text-align: center; font-weight: 800; padding: 10px 16px;
        }

        /* Indicador de caja */
        .caja-estado {
            display: inline-flex; align-items: center; gap: 8px;
            min-height: 34px; padding: 0 14px; border-radius: 999px;
            font-weight: 800; font-size: .9rem; white-space: nowrap;
        }
        .caja-estado .punto { width: 10px; height: 10px; border-radius: 50%; }
        .caja-estado.abierta { background: #E3F2C6; color: #2F4A06; }
        .caja-estado.abierta .punto { background: var(--lima); }
        .caja-estado.cerrada { background: #FDE3CC; color: #7A3B00; }
        .caja-estado.cerrada .punto { background: var(--naranja); }

        @media (max-width: 699px) {
            .contenedor { padding: 14px 12px 40px; }
        }
    </style>
    @stack('estilos')
</head>
<body>
    <div id="aviso-internet" class="aviso-internet" role="alert" hidden>
        Sin conexión a internet. No recargues la página; espera a que vuelva para cobrar.
    </div>

    @yield('encabezado')

    <main>
        @yield('contenido')
    </main>

    <script>
        (function () {
            var aviso = document.getElementById('aviso-internet');
            function revisar() { aviso.hidden = navigator.onLine; }
            window.addEventListener('online', revisar);
            window.addEventListener('offline', revisar);
            revisar();
        })();
    </script>
    @stack('scripts')
</body>
</html>