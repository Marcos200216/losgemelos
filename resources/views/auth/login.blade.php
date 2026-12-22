<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ingresar · Cevichería Los Gemelos</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --azul: #0B4F8A;
            --cielo: #D6EEFC;
            --celeste: #3BB0F0;
            --naranja: #F58220;
            --coral: #E8503A;
            --texto: #1B2A38;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            font-family: 'Nunito', system-ui, -apple-system, 'Segoe UI', sans-serif;
            color: var(--texto);
            background: var(--cielo);
        }
        .card {
            width: 100%;
            max-width: 400px;
            background: #fff;
            border-radius: 20px;
            padding: 32px 28px;
            box-shadow: 0 10px 30px rgba(11, 79, 138, .15);
        }
        .logo { display: block; margin: 0 auto 12px; max-width: 160px; max-height: 120px; }
        h1 { margin: 0 0 4px; text-align: center; font-size: 1.4rem; color: var(--azul); }
        p.sub { margin: 0 0 24px; text-align: center; color: #5b6b7a; }
        label { display: block; margin-bottom: 6px; font-weight: 700; }
        input[type=text], input[type=password] {
            width: 100%;
            min-height: 48px;
            padding: 10px 14px;
            border: 2px solid #c9dcea;
            border-radius: 12px;
            font: inherit;
            margin-bottom: 16px;
        }
        input:focus { outline: none; border-color: var(--celeste); box-shadow: 0 0 0 3px rgba(59,176,240,.25); }
        .check { display: flex; align-items: center; gap: 8px; margin-bottom: 20px; font-weight: 600; }
        .check input { width: 20px; height: 20px; }
        button {
            width: 100%;
            min-height: 52px;
            border: 0;
            border-radius: 12px;
            background: var(--naranja);
            color: var(--texto);
            font: inherit;
            font-weight: 800;
            font-size: 1.05rem;
            cursor: pointer;
        }
        button:hover { filter: brightness(.95); }
        button:disabled { opacity: .6; cursor: wait; }
        .error {
            background: #fdecea;
            color: #a1291a;
            border-radius: 10px;
            padding: 10px 14px;
            margin-bottom: 16px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <main class="card">
        <img class="logo" src="{{ asset('images/logo.png') }}" alt="Cevichería Los Gemelos"
             onerror="this.style.display='none'">
        <h1>Cevichería Los Gemelos</h1>
        <p class="sub">Ingresa para continuar</p>

        @if ($errors->any())
            <div class="error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" onsubmit="this.querySelector('button').disabled = true;">
            @csrf
            <label for="email">Usuario</label>
            <input id="email" type="text" autocapitalize="none" name="email" value="{{ old('email') }}"
                   autocomplete="username" required autofocus>

            <label for="password">Contraseña</label>
            <input id="password" type="password" name="password"
                   autocomplete="current-password" required>

            <label class="check">
                <input type="checkbox" name="remember" value="1"> Mantener la sesión abierta
            </label>

            <button type="submit">Ingresar</button>
        </form>
    </main>
</body>
</html>