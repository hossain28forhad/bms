<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Dashboard | BMS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 min-h-screen">

    <header class="bg-white shadow px-6 py-4 flex justify-between">
        <h1 class="font-bold text-xl text-slate-800">BMS Admin</h1>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button class="bg-red-500 text-white px-4 py-2 rounded-lg">
                Logout
            </button>
        </form>
    </header>

    <main class="p-8">
        <h2 class="text-2xl font-bold">
            Welcome, {{ auth()->user()->name }}
        </h2>

        <p class="text-slate-500 mt-2">
            Administrator Dashboard
        </p>
    </main>

</body>
</html>
