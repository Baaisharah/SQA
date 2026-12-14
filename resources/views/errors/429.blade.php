{{-- 🔐 SHARED | 👁️ Styled error page for HTTP 429 (see errors/page). --}}
@include('errors.page', ['code' => 429, 'title' => 'Too many attempts', 'icon' => 'fa-hourglass-half', 'message' => 'Too many attempts were made in a short time. Please wait one minute and try again.'])
