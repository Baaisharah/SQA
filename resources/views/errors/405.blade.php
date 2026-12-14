{{-- 🔐 SHARED | 👁️ Styled error page for HTTP 405 (see errors/page). --}}
@include('errors.page', ['code' => 405, 'title' => 'Action not allowed', 'icon' => 'fa-ban', 'message' => 'This action cannot be done from this address. Please use the buttons on the page.'])
