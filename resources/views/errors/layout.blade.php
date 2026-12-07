<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('codigo') · @yield('titulo') | I.E. José Faustino Sánchez Carrión</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    {{-- Página independiente: sin Vite ni consultas a la BD, para que se vea aunque lo que falle sea eso --}}
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
            background: linear-gradient(160deg, #7a1a0c 0%, #4a0f07 100%); color: #212529; padding: 1.5rem;
        }
        .caja {
            background: #fff; border-radius: 18px; max-width: 520px; width: 100%;
            padding: 2.5rem 2rem; text-align: center; box-shadow: 0 20px 50px rgba(0,0,0,.25);
        }
        .insignia { width: 84px; height: auto; margin-bottom: 1rem; }
        .codigo { font-size: 3.2rem; font-weight: 800; color: #7a1a0c; line-height: 1; margin: 0; }
        h1 { font-size: 1.35rem; margin: .6rem 0 .5rem; }
        p { color: #6c757d; line-height: 1.5; margin: 0 0 1.5rem; }
        .acciones { display: flex; gap: .6rem; justify-content: center; flex-wrap: wrap; }
        .btn {
            display: inline-block; padding: .6rem 1.2rem; border-radius: 10px; text-decoration: none;
            font-weight: 600; font-size: .95rem; border: 2px solid #7a1a0c; cursor: pointer; background: none;
        }
        .btn-primario { background: #7a1a0c; color: #fff; }
        .btn-secundario { color: #7a1a0c; }
        .btn:hover { opacity: .88; }
        .pie { margin-top: 1.75rem; font-size: .8rem; color: #adb5bd; }
    </style>
</head>
<body>
    <main class="caja">
        <img class="insignia" src="/images/INSIGNIA G.U.E..png" alt="Insignia de la I.E. José Faustino Sánchez Carrión">
        <p class="codigo">@yield('codigo')</p>
        <h1>@yield('titulo')</h1>
        <p>@yield('mensaje')</p>
        <div class="acciones">
            @section('acciones')
                <a href="/" class="btn btn-primario">Ir al inicio</a>
                <button type="button" class="btn btn-secundario" onclick="history.back()">Volver atrás</button>
            @show
        </div>
        <div class="pie">I.E. Emblemática José Faustino Sánchez Carrión — Trujillo</div>
    </main>
</body>
</html>
