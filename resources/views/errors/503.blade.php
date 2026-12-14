{{-- 🔐 SHARED | 👁️ Styled error page for HTTP 503 (see errors/page). --}}
@include('errors.page', ['code' => 503, 'title' => 'Service unavailable', 'icon' => 'fa-triangle-exclamation', 'message' => 'The system is temporarily unavailable. No changes were saved. Please try again shortly.'])
