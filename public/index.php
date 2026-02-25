<?php
// Minimal welcome landing page with Login and Signup buttons
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Welcome — SMMS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100 flex items-center justify-center min-h-screen">

    <div class="bg-white shadow-xl rounded-2xl p-10 max-w-3xl w-full text-center">

        <!-- Logo -->
        <div class="text-4xl font-bold text-blue-600 mb-4">
            AMAZING
        </div>

        <!-- Title -->
        <h1 class="text-3xl font-bold text-slate-800 mb-4">
            Welcome to the Sales & Inventory System
        </h1>

        <!-- Description -->
        <p class="text-slate-500 mb-8">
            Fast POS, inventory control and sales tracking.  
            Sign in to manage sales or create an account to get started.
        </p>

        <!-- Buttons -->
        <div class="flex justify-center gap-4">

            <a href="login.php"
               class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg shadow transition">
               Login
            </a>

            <a href="signup.php"
               class="px-6 py-3 bg-slate-200 hover:bg-slate-300 text-slate-800 rounded-lg transition">
               Sign Up
            </a>

        </div>

        <!-- Footer Note -->
        <p class="text-xs text-slate-400 mt-8">
            Secure access • Role based system
        </p>

    </div>

</body>
</html>