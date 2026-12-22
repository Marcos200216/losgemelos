<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0B4F8A">
    <title>Ingresar · Cevichería Los Gemelos</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --az: #0B4F8A; --cel: #D6EEFC; --celf: #3BB0F0; --nar: #F58220;
            --amar: #FFC400; --cor: #E8503A; --tx: #1B2A38; --borde: #cfe3f3;
        }
        * { box-sizing: border-box; }
        [hidden] { display: none !important; }
        html { background: var(--az); }
        body {
            margin: 0; min-height: 100vh; min-height: 100dvh;
            font-family: 'Nunito', system-ui, -apple-system, 'Segoe UI', sans-serif;
            color: var(--tx); background: var(--az);
        }

        /* ---------- Teléfono: marca arriba, panel abajo ---------- */
        .escena { display: flex; flex-direction: column; min-height: 100vh; min-height: 100dvh; overflow: hidden; }

        .marca {
            position: relative; flex: 1 0 auto; isolation: isolate; overflow: hidden;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            padding: calc(28px + env(safe-area-inset-top)) 20px 76px; text-align: center; color: #fff;
            background: radial-gradient(circle at 80% 0%, #1a78bd 0%, var(--az) 55%, #083d6b 100%);
        }
        .logo-aro {
            width: 132px; height: 132px; border-radius: 50%; background: #fff;
            display: grid; place-items: center; margin-bottom: 14px;
            box-shadow: 0 0 0 8px rgba(255, 255, 255, .16), 0 16px 36px rgba(0, 0, 0, .28);
            animation: entra .7s cubic-bezier(.2, .9, .3, 1.4) backwards, flota 5s .7s ease-in-out infinite;
        }
        .logo-aro img { max-width: 80%; max-height: 80%; object-fit: contain; }
        .marca h1 { margin: 0; font-size: 1.7rem; line-height: 1.15; font-weight: 900; animation: sube .5s .1s backwards; }
        .marca h1 span { display: block; color: var(--amar); }

        .burbujas i {
            position: absolute; bottom: -40px; z-index: -1; border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, .28); background: rgba(255, 255, 255, .07);
            animation: burbuja 9s linear infinite;
        }
        .burbujas i:nth-child(1) { left: 8%;  width: 22px; height: 22px; }
        .burbujas i:nth-child(2) { left: 22%; width: 12px; height: 12px; animation-delay: 3s; animation-duration: 7s; }
        .burbujas i:nth-child(3) { left: 70%; width: 30px; height: 30px; animation-delay: 1.5s; animation-duration: 11s; }
        .burbujas i:nth-child(4) { left: 86%; width: 14px; height: 14px; animation-delay: 5s; animation-duration: 8s; }
        .burbujas i:nth-child(5) { left: 52%; width: 10px; height: 10px; animation-delay: 6s; }

        .olas { position: absolute; left: 0; bottom: -1px; width: 100%; height: 66px; overflow: hidden; }
        .olas svg { position: absolute; left: 0; bottom: 0; width: 200%; height: 100%; animation: ola 12s linear infinite; }
        .olas svg.atras { opacity: .45; animation-duration: 8s; animation-direction: reverse; }

        .panel {
            position: relative; z-index: 2; background: #fff;
            padding: 6px 22px calc(26px + env(safe-area-inset-bottom));
            animation: panel .55s cubic-bezier(.2, .9, .25, 1) backwards;
        }
        .caja { width: 100%; max-width: 420px; margin: 0 auto; }
        .caja h2 { margin: 0; font-size: 1.6rem; font-weight: 900; color: var(--az); }
        .sub { margin: 2px 0 0; color: #5b6b79; font-weight: 700; }

        /* ---------- Formulario ---------- */
        .aviso {
            margin-top: 14px; padding: 12px 14px; border-radius: 14px; background: #fdecea; color: #a3281a;
            font-weight: 800; animation: sacude .4s;
        }
        .grupo { margin-top: 16px; }
        .grupo label { display: block; margin-bottom: 6px; font-weight: 800; color: var(--az); font-size: .95rem; }
        .entrada { position: relative; }
        .entrada input {
            width: 100%; min-height: 56px; padding: 0 16px 0 50px; border: 2px solid var(--borde);
            border-radius: 16px; background: #f6fbfe; font: inherit; font-weight: 700; font-size: 1.05rem;
            color: var(--tx); transition: border-color .2s, box-shadow .2s, background .2s;
        }
        .entrada input:focus { outline: 0; background: #fff; border-color: var(--celf); box-shadow: 0 0 0 4px rgba(59, 176, 240, .25); }
        .entrada > svg {
            position: absolute; left: 16px; top: 50%; width: 22px; height: 22px; margin-top: -11px;
            color: var(--az); pointer-events: none;
        }
        .entrada.con-ojo input { padding-right: 58px; }
        .ojo {
            position: absolute; right: 6px; top: 50%; margin-top: -22px; width: 44px; height: 44px;
            border: 0; border-radius: 12px; background: var(--cel); color: var(--az);
            display: grid; place-items: center; cursor: pointer;
        }
        .ojo:focus-visible { outline: 3px solid var(--celf); }
        .ojo svg { width: 22px; height: 22px; }
        .ojo .tachado { display: none; }
        .ojo.viendo .tachado { display: block; }
        .mayus { margin: 6px 0 0; font-size: .85rem; font-weight: 800; color: #a3281a; }

        .recordar { display: flex; align-items: center; gap: 12px; min-height: 48px; margin-top: 12px; font-weight: 800; cursor: pointer; }
        .recordar input { position: absolute; opacity: 0; }
        .sw {
            position: relative; flex: none; width: 54px; height: 32px; border-radius: 999px;
            background: #c5d3de; transition: background .25s;
        }
        .sw::before {
            content: ''; position: absolute; top: 3px; left: 3px; width: 26px; height: 26px; border-radius: 50%;
            background: #fff; box-shadow: 0 2px 6px rgba(0, 0, 0, .25); transition: transform .28s cubic-bezier(.3, 1.4, .5, 1);
        }
        .recordar input:checked + .sw { background: #7AB317; }
        .recordar input:checked + .sw::before { transform: translateX(22px); }
        .recordar input:focus-visible + .sw { outline: 3px solid var(--celf); outline-offset: 2px; }

        .entrar {
            display: flex; align-items: center; justify-content: center; gap: 10px;
            width: 100%; min-height: 58px; margin-top: 14px; border: 0; border-radius: 18px;
            background: var(--nar); color: var(--tx); font: inherit; font-weight: 900; font-size: 1.15rem;
            cursor: pointer; box-shadow: 0 8px 20px rgba(245, 130, 32, .4); transition: transform .12s, box-shadow .2s;
            -webkit-tap-highlight-color: transparent;
        }
        .entrar:hover { transform: translateY(-1px); box-shadow: 0 11px 26px rgba(245, 130, 32, .55); }
        .entrar:active { transform: scale(.97); }
        .entrar:disabled { opacity: .75; cursor: wait; }
        .entrar:focus-visible { outline: 3px solid var(--az); outline-offset: 3px; }
        .entrar svg { width: 22px; height: 22px; transition: transform .2s; }
        .entrar:hover svg { transform: translateX(4px); }
        .giro {
            display: none; width: 20px; height: 20px; border-radius: 50%;
            border: 3px solid rgba(27, 42, 56, .25); border-top-color: var(--tx); animation: gira .7s linear infinite;
        }
        .entrar.cargando .giro { display: block; }
        .entrar.cargando svg { display: none; }

        @media (min-width: 600px) and (max-width: 859px) and (orientation: portrait) {
            .logo-aro { width: 210px; height: 210px; }
            .marca h1 { font-size: 2.4rem; }
        }

        /* Teléfonos bajitos: todo cabe sin desplazar */
        @media (max-width: 599px) and (max-height: 720px) {
            .marca { padding: 14px 16px 46px; }
            .logo-aro { width: 88px; height: 88px; margin-bottom: 8px; }
            .marca h1 { font-size: 1.35rem; }
            .olas { height: 42px; }
            .panel { padding-bottom: 16px; }
            .caja h2 { font-size: 1.35rem; }
            .sub { display: none; }
            .grupo { margin-top: 10px; }
            .entrada input { min-height: 50px; }
            .recordar { margin-top: 6px; }
            .entrar { min-height: 52px; margin-top: 8px; }
        }

        /* ---------- Tablet, computadora y teléfono acostado ---------- */
        @media (min-width: 860px), (orientation: landscape) and (min-width: 560px) {
            body { background: var(--cel); }
            html { background: var(--cel); }
            .escena {
                display: grid; grid-template-columns: 1fr 1fr; width: min(960px, calc(100% - 40px));
                min-height: min(580px, calc(100vh - 40px)); margin: 0 auto; border-radius: 32px; background: #fff;
                box-shadow: 0 24px 60px rgba(11, 79, 138, .25); animation: sube .5s backwards;
                position: relative; top: max(20px, calc((100vh - 580px) / 2)); margin-bottom: 40px;
            }
            .marca { padding: 32px 24px 80px; }
            .logo-aro { width: 180px; height: 180px; }
            .marca h1 { font-size: 2.1rem; }
            .panel { display: flex; align-items: center; padding: 32px 36px; animation: none; }
        }
        @media (orientation: landscape) and (max-height: 520px) {
            .escena { top: 0; min-height: calc(100vh - 8px); margin: 4px auto; border-radius: 24px; }
            .marca { padding: 16px 16px 46px; }
            .logo-aro { width: 96px; height: 96px; margin-bottom: 10px; }
            .marca h1 { font-size: 1.35rem; }
            .olas { height: 40px; }
            .panel { padding: 8px 24px; }
            .caja h2 { font-size: 1.3rem; }
            .sub { display: none; }
            .grupo { margin-top: 8px; }
            .grupo label { margin-bottom: 2px; }
            .entrada input { min-height: 46px; }
            .recordar { margin-top: 4px; min-height: 44px; }
            .entrar { min-height: 46px; margin-top: 4px; }
        }

        @keyframes entra { from { opacity: 0; transform: scale(.5) rotate(-12deg); } }
        @keyframes flota { 50% { transform: translateY(-8px); } }
        @keyframes sube { from { opacity: 0; transform: translateY(18px); } }
        @keyframes panel { from { transform: translateY(60px); opacity: 0; } }
        @keyframes burbuja { to { transform: translateY(-560px); opacity: 0; } }
        @keyframes ola { to { transform: translateX(-50%); } }
        @keyframes gira { to { transform: rotate(360deg); } }
        @keyframes sacude { 25% { transform: translateX(-6px); } 75% { transform: translateX(6px); } }
        @media (prefers-reduced-motion: reduce) { *, *::before { animation: none !important; transition: none !important; } }
    </style>
</head>
<body>
    <main class="escena">
        <section class="marca">
            <div class="burbujas" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div>

            <div class="logo-aro">
                <img src="{{ asset('images/logo.png') }}" alt="" onerror="this.parentElement.hidden = true">
            </div>
            <h1>Cevichería <span>Los Gemelos</span></h1>

            <div class="olas" aria-hidden="true">
                <svg class="atras" viewBox="0 0 1440 70" preserveAspectRatio="none">
                    <path fill="#3BB0F0" d="M0 35 C120 0 240 0 360 35 S600 70 720 35 S960 0 1080 35 S1320 70 1440 35 V70 H0Z"/>
                </svg>
                <svg viewBox="0 0 1440 70" preserveAspectRatio="none">
                    <path fill="#fff" d="M0 45 C120 20 240 20 360 45 S600 70 720 45 S960 20 1080 45 S1320 70 1440 45 V70 H0Z"/>
                </svg>
            </div>
        </section>

        <section class="panel">
            <div class="caja">
                <h2 id="saludo">¡Hola!</h2>
                <p class="sub">Ingresa para continuar</p>

                @if ($errors->any())
                    <div class="aviso" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="aviso" id="sin-red" role="alert" hidden>Sin internet. Revisa la conexión e intenta de nuevo.</div>

                <form method="POST" action="{{ route('login.store') }}" id="form-ingreso">
                    @csrf

                    <div class="grupo">
                        <label for="email">Usuario</label>
                        <div class="entrada">
                            <input id="email" type="text" name="email" value="{{ old('email') }}"
                                   autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" required>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                <circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/>
                            </svg>
                        </div>
                    </div>

                    <div class="grupo">
                        <label for="password">Contraseña</label>
                        <div class="entrada con-ojo">
                            <input id="password" type="password" name="password" autocomplete="current-password" required>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                <rect x="5" y="11" width="14" height="10" rx="3"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>
                            </svg>
                            <button type="button" class="ojo" id="ver-clave" aria-label="Mostrar contraseña" aria-pressed="false">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>
                                    <path class="tachado" d="M4 4l16 16"/>
                                </svg>
                            </button>
                        </div>
                        <p class="mayus" id="mayus" hidden>Las mayúsculas están activadas.</p>
                    </div>

                    <label class="recordar">
                        <input type="checkbox" name="remember" value="1">
                        <span class="sw" aria-hidden="true"></span>
                        Mantener la sesión abierta
                    </label>

                    <button type="submit" class="entrar" id="entrar">
                        <span class="giro" aria-hidden="true"></span>
                        <span id="entrar-texto">Ingresar</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6"/>
                        </svg>
                    </button>
                </form>
            </div>
        </section>
    </main>

    <script>
        (function () {
            var form = document.getElementById('form-ingreso');
            var usuario = document.getElementById('email');
            var clave = document.getElementById('password');
            var ojo = document.getElementById('ver-clave');
            var boton = document.getElementById('entrar');
            var texto = document.getElementById('entrar-texto');
            var sinRed = document.getElementById('sin-red');

            var hora = new Date().getHours();
            document.getElementById('saludo').textContent =
                hora < 12 ? '¡Buenos días!' : (hora < 18 ? '¡Buenas tardes!' : '¡Buenas noches!');

            // En computadora el cursor queda listo; en teléfono no se abre el teclado solo
            if (window.matchMedia('(pointer: fine)').matches) {
                (usuario.value ? clave : usuario).focus();
            }

            ojo.addEventListener('click', function () {
                var ver = clave.type === 'password';
                clave.type = ver ? 'text' : 'password';
                ojo.classList.toggle('viendo', ver);
                ojo.setAttribute('aria-pressed', ver);
                ojo.setAttribute('aria-label', ver ? 'Ocultar contraseña' : 'Mostrar contraseña');
            });

            clave.addEventListener('keyup', function (e) {
                if (e.getModifierState) {
                    document.getElementById('mayus').hidden = !e.getModifierState('CapsLock');
                }
            });

            form.addEventListener('submit', function (e) {
                if (!navigator.onLine) {
                    e.preventDefault();
                    sinRed.hidden = false;
                    return;
                }
                boton.disabled = true;
                boton.classList.add('cargando');
                texto.textContent = 'Entrando…';
            });

            // Si se vuelve atrás en el navegador, el botón queda activo otra vez
            window.addEventListener('pageshow', function () {
                boton.disabled = false;
                boton.classList.remove('cargando');
                texto.textContent = 'Ingresar';
            });

            window.addEventListener('online', function () { sinRed.hidden = true; });
        })();
    </script>
</body>
</html>