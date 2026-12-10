{{-- 🔐 SHARED | 👁️ View: sign-in page using the same palette and fonts as the module pages --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in | Suka Dessert Inventory System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root { --dark: #A14646; --primary: #DA6556; --secondary: #EB895B; --soft: #FDB773; --canvas: #F8F9FA; --ink: #3B2A2A; --muted: #8A7777; --line: #F0E4E2; }
        * { box-sizing: border-box; }
        body { background: var(--canvas); color: var(--ink); font-family: 'DM Sans', sans-serif; }
        h1, .brand-name { font-family: 'Playfair Display', serif; }
        .soft-card { background: #fff; border: 1px solid var(--line); box-shadow: 0 12px 32px rgba(161, 70, 70, .08); }
        .field { width: 100%; border: 1px solid var(--line); border-radius: .6rem; padding: .7rem .9rem; background: #fff; outline: none; }
        .field:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(218, 101, 86, .15); }
        .btn-primary { background: var(--primary); color: #fff; border-radius: .6rem; padding: .75rem 1rem; font-weight: 700; width: 100%; }
        .btn-primary:hover { background: var(--dark); }
    </style>
</head>
<body class="flex min-h-screen items-center justify-center px-4">
    <main class="soft-card w-full max-w-md rounded-2xl p-8">
        <div class="mb-6 text-center">
            <img src="{{ asset('sukadessertlogo.jpg') }}" alt="Suka Dessert logo" class="mx-auto mb-3 h-16 w-16 rounded-full object-cover">
            <h1 class="brand-name text-2xl font-bold text-[#A14646]">Suka Dessert</h1>
            <p class="mt-1 text-sm text-[#8A7777]">Inventory System &middot; Sign in to continue</p>
        </div>
        <form method="POST" action="{{ route('login.store') }}" class="space-y-4" novalidate>
            @csrf
            <div>
                <label for="email" class="mb-1 block text-sm font-semibold">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="field" autocomplete="username" autofocus required>
            </div>
            <div>
                <label for="password" class="mb-1 block text-sm font-semibold">Password</label>
                <input id="password" name="password" type="password" class="field" autocomplete="current-password" required>
            </div>
            @if ($errors->any())
                <div role="alert" class="rounded-lg border border-[#F4C7C7] bg-[#FDECEC] px-3 py-2 text-sm text-[#A14646]">
                    @foreach ($errors->all() as $message)<div>{{ $message }}</div>@endforeach
                </div>
            @endif
            <button type="submit" class="btn-primary"><i class="fa-solid fa-right-to-bracket mr-2"></i>Sign in</button>
        </form>
        <p class="mt-6 text-center text-xs text-[#8A7777]">Accounts are created by an administrator.</p>
    </main>
</body>
</html>
