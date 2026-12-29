<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f2f6fa" media="(prefers-color-scheme: light)">
        <meta name="theme-color" content="#111c2d" media="(prefers-color-scheme: dark)">
        <meta name="description" content="KONEKSA mencatat siklus kemitraan UMKM dan Mitra Industri: kebutuhan, proposal, kesepakatan dua pihak, progres, hingga hasil yang dipantau Pemerintah Daerah.">

        <title inertia>{{ config('app.name', 'KONEKSA') }}</title>
        <link rel="icon" type="image/svg+xml" href="/logo.svg">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800|jetbrains-mono:400,500,600|bricolage-grotesque:500,600,700,800|figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <script>try{var t=localStorage.getItem("koneksa-theme");if(t==="dark"||(!t&&matchMedia("(prefers-color-scheme: dark)").matches))document.documentElement.classList.add("dark")}catch(e){}</script>

        @routes
        @viteReactRefresh
        @vite('resources/js/app.tsx')
        @inertiaHead
    </head>
    <body class="min-h-dvh bg-canvas font-sans text-ink antialiased">
        @inertia
    </body>
</html>
