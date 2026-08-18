<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Error') - {{ config('app.name', 'ICT Asset Management') }}</title>
    @vite('resources/css/app.css')
    <style>
        :root {
            --primary: #4361ee;
            --danger: #e63946;
            --dark: #1d3557;
            --body-bg: #f0f2f5;
        }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--body-bg);
            color: #333;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body>
    @yield('body')
</body>
</html>
