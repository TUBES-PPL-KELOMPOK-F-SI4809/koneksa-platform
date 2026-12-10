<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f2f6fa" media="(prefers-color-scheme: light)">
        <meta name="theme-color" content="#111c2d" media="(prefers-color-scheme: dark)">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=bricolage-grotesque:500,600,700|figtree:400,500,600,700|instrument-serif:400i|dm-mono:400,500|plus-jakarta-sans:400,500,600,700|inter:400,500,600,700|jetbrains-mono:400,500,600&display=swap" rel="stylesheet" />

        <script>try{var t=localStorage.getItem("koneksa-theme");if(t==="dark"||(!t&&matchMedia("(prefers-color-scheme: dark)").matches))document.documentElement.classList.add("dark")}catch(e){}</script>

        <!-- Scripts -->
        @routes
        @vite('resources/js/app.js')
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
