{{-- 🔐 SHARED | 👁️ View: one styled error page for every HTTP error, in the same palette and fonts as the sign-in page.
     The status code is unchanged; only the page the browser shows is styled. JSON requests still get JSON. --}}
@php
    $code = $code ?? 500;
    $title = $title ?? 'Something went wrong';
    $message = $message ?? 'Please try again.';
    $icon = $icon ?? 'fa-circle-exclamation';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} | Suka Dessert Inventory System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root { --dark: #A14646; --primary: #DA6556; --canvas: #F8F9FA; --ink: #3B2A2A; --muted: #8A7777; --line: #F0E4E2; }
        * { box-sizing: border-box; }
        body { background: var(--canvas); color: var(--ink); font-family: 'DM Sans', sans-serif; }
        h1, .brand-name { font-family: 'Playfair Display', serif; }
        .soft-card { background: #fff; border: 1px solid var(--line); box-shadow: 0 12px 32px rgba(161, 70, 70, .08); }
        .btn-primary { background: var(--primary); color: #fff; border-radius: .6rem; padding: .7rem 1rem; font-weight: 700; }
        .btn-primary:hover { background: var(--dark); }
        .btn-light { border: 1px solid #EEDBD7; color: var(--muted); border-radius: .6rem; padding: .7rem 1rem; font-weight: 700; background: #fff; }
    </style>
</head>
<body class="flex min-h-screen items-center justify-center px-4">
    <main class="soft-card w-full max-w-md rounded-2xl p-8">
        <div class="mb-6 text-center">
            <img src="{{ asset('sukadessertlogo.jpg') }}" alt="Suka Dessert logo" class="mx-auto mb-3 h-16 w-16 rounded-full object-cover">
            <h1 class="brand-name text-2xl font-bold text-[#A14646]">{{ $title }}</h1>
            <p class="mt-1 text-sm text-[#8A7777]">Suka Dessert Inventory System &middot; Error {{ $code }}</p>
        </div>
        <div role="alert" class="flex gap-3 rounded-lg border border-[#F4C7C7] bg-[#FDECEC] px-4 py-3 text-sm text-[#A14646]">
            <i class="fa-solid {{ $icon }} mt-0.5"></i>
            <div>{{ $message }}</div>
        </div>
        <div class="mt-6 flex flex-col gap-3 sm:flex-row">
            <a href="{{ url()->previous() }}" class="btn-light flex-1 text-center text-sm"><i class="fa-solid fa-arrow-left mr-2"></i>Go back</a>
            <a href="{{ url('/') }}" class="btn-primary flex-1 text-center text-sm"><i class="fa-solid fa-house mr-2"></i>Dashboard</a>
        </div>
    </main>
</body>
</html>
