{{-- 🔐 SHARED | 👁️ Styled error page for HTTP 401 (see errors/page). --}}
@include('errors.page', ['code' => 401, 'title' => 'Sign in required', 'icon' => 'fa-lock', 'message' => 'Please sign in to continue.'])
