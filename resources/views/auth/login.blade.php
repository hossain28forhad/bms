
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Login | BMS</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8">

        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-slate-800">BMS</h1>
            <p class="text-slate-500 mt-2">
                Business Management System
            </p>
        </div>

        <form id="loginForm">

            @csrf

            <div class="mb-5">
                <label class="block mb-2 font-medium text-slate-700">
                    Email Address
                </label>

                <input
                    type="email"
                    name="email"
                    required
                    autocomplete="username"
                    class="w-full border border-slate-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 outline-none"
                    placeholder="admin@example.com"
                >
            </div>

            <div class="mb-5">
                <label class="block mb-2 font-medium text-slate-700">
                    Password
                </label>

                <input
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    class="w-full border border-slate-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 outline-none"
                    placeholder="Enter password"
                >
            </div>

            <label class="flex items-center gap-2 mb-6 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1">
                Remember me
            </label>

            <button
                type="submit"
                id="loginBtn"
                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 rounded-lg transition"
            >
                Sign In
            </button>

        </form>

        <p class="text-center text-xs text-slate-400 mt-8">
            © {{ date('Y') }} Business Management System
        </p>

    </div>

</body>
</html>
