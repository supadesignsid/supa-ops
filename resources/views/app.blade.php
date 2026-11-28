<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Production System · SUPA</title>
    <link rel="icon" type="image/png" href="{{ Vite::asset('resources/images/favicon.png') }}">
    @viteReactRefresh
    @vite('resources/js/inertia.jsx')
    <x-inertia::head />
</head>
<body>
    <x-inertia::app />
</body>
</html>
