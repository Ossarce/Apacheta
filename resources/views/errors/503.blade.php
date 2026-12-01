{{--
    Página de mantenimiento (503). Se PRERENDERIZA al bajar el sitio (php artisan down --render="errors::503") y se
    sirve desde storage/framework/down antes de cargar vendor/ o Laravel: así sigue en pie mientras el deploy
    reinstala dependencias y recompila assets. Por eso es autocontenida: estilos en línea, sin @vite, sin layout,
    sin sesión ni base de datos. La foto y el logo salen de public/images (archivos fijos, no los toca Vite).
    Mismo lenguaje que la 404 (scss/layout/_errors.scss): foto con velo de basalto y texto claro (Photo Ink) en
    ambos temas. Voz de escalador, como la 404 ("Te saliste de la ruta").
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Volvemos en un momento · Apacheta</title>
    <link rel="icon" type="image/svg+xml" href="/images/base/favicon/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700&display=swap">
    <style>
        * { box-sizing: border-box; }
        html { font-size: 62.5%; }
        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            font-family: Lato, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            color: #fffcfa;
            background-color: #1a1c18;
            background-image:
                radial-gradient(ellipse at center, rgba(26, 28, 24, .55) 0%, rgba(26, 28, 24, 0) 70%),
                linear-gradient(rgba(26, 28, 24, .6), rgba(26, 28, 24, .6)),
                url('/images/base/encuentra.webp');
            background-position: center, center, 45% center;
            background-size: cover;
        }
        header { padding: 2.4rem 2rem 0; }
        header img { display: block; width: 15rem; height: auto; }
        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4.8rem 2rem 6.4rem;
            text-align: center;
        }
        .contenido { max-width: 60rem; }
        h1 {
            margin: 0 0 1.2rem;
            font-size: 3.2rem;
            font-weight: 700;
            line-height: 1.15;
            text-wrap: balance;
        }
        ::selection { color: #262721; background-color: #e4e9d6; }
        .bajada {
            max-width: 48rem;
            margin: 0 auto;
            font-size: 1.7rem;
            line-height: 1.6;
            color: #ece8dc;
        }
        .bajada p { margin: 0; text-wrap: pretty; }
        .bajada p + p { margin-top: .4rem; }
        @media (min-width: 768px) {
            header { padding: 3.2rem 4rem 0; }
            h1 { font-size: 4.8rem; }
        }
    </style>
</head>
<body>
    <header>
        <img src="/images/base/logo.svg" alt="Apacheta" width="715" height="135">
    </header>
    <main>
        <div class="contenido">
            <h1>Estamos reequipando la vía</h1>
            {{-- Una idea por línea: así los cortes no parten una frase a la mitad --}}
            <div class="bajada">
                <p>Subimos una versión nueva de Apacheta.</p>
                <p>En un par de minutos la página se recarga sola.</p>
                <p>Lo que ya guardaste está a salvo.</p>
            </div>
        </div>
    </main>
</body>
</html>
