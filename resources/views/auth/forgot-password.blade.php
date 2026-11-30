<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — WangjeeTime</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#F5F7FA] text-[#333333] min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-lg p-6 sm:p-8 border border-gray-100">
        <h2 class="text-xl font-bold text-[#2E7D32] mb-2">Reset Password</h2>
        <p class="text-sm text-gray-600 mb-5">Enter your registered email address and we will send you a password reset link.</p>
        <form method="POST" action="#" class="space-y-4">
            @csrf
            <input type="email" name="email" required placeholder="you@wangjee.com" class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:outline-none focus:border-[#2E7D32]">
            <button type="submit" class="w-full py-2.5 bg-[#2E7D32] text-white font-semibold rounded-lg hover:bg-[#1B5E20] transition">Send Reset Link</button>
        </form>
        <a href="{{ route('login') }}" class="block text-center text-sm text-[#1565C0] font-medium mt-4 hover:underline">Back to Login</a>
    </div>
</body>
</html>