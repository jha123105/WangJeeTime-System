<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — WangjeeTime</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        forest: '#2E7D32',
                        'forest-dark': '#1B5E20',
                        problue: '#1565C0',
                        softbg: '#F5F7FA',
                        charcoal: '#333333',
                        alertred: '#F44336',
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-softbg text-charcoal min-h-screen flex flex-col justify-center items-center p-4 font-sans antialiased">

    <div class="w-full max-w-md bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-100">
        <!-- Top Header in Forest Green -->
        <div class="bg-forest px-6 py-8 text-center text-white">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-white/15 mb-3">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/>
                </svg>
            </div>
            <h1 class="text-2xl font-bold tracking-tight">WangjeeTime</h1>
            <p class="text-sm text-green-100 mt-1">Wangjee Agribiotech Attendance & Scheduling</p>
        </div>

        <!-- Login Form -->
        <div class="p-6 sm:p-8">
            @if ($errors->any())
                <div class="mb-5 p-3.5 rounded-lg bg-red-50 border border-alertred/30 text-alertred text-sm flex items-start gap-2.5">
                    <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.4 12.82A2 2 0 004.62 19.5h14.76a2 2 0 001.73-2.82l-7.4-12.82a2 2 0 00-3.42 0z"/>
                    </svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-semibold text-charcoal mb-1.5">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        placeholder="you@wangjee.com"
                        class="w-full px-4 py-2.5 rounded-lg border border-gray-300 text-charcoal placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-forest/40 focus:border-forest transition"
                    >
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-charcoal mb-1.5">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        placeholder="Enter your password"
                        class="w-full px-4 py-2.5 rounded-lg border border-gray-300 text-charcoal placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-forest/40 focus:border-forest transition"
                    >
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded accent-problue border-gray-300">
                        <span class="text-charcoal">Remember Me</span>
                    </label>

                    <a href="{{ route('password.request') }}" class="font-medium text-problue hover:underline">
                        Forgot Password?
                    </a>
                </div>

                <button
                    type="submit"
                    class="w-full py-2.5 px-4 bg-forest hover:bg-forest-dark text-white font-semibold rounded-lg shadow-sm transition cursor-pointer"
                >
                    Log In
                </button>
            </form>
        </div>
    </div>

    <p class="mt-6 text-xs text-gray-500">&copy; {{ date('Y') }} Wangjee Agribiotech. All rights reserved.</p>
</body>
</html>