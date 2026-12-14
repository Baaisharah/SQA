{{-- 🔐 SHARED | 👁️ Styled error page for HTTP 419 (see errors/page). --}}
@include('errors.page', ['code' => 419, 'title' => 'Page expired', 'icon' => 'fa-clock-rotate-left', 'message' => 'This page has expired. Please go back, refresh the page and try again.'])
