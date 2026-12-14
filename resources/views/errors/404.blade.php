{{-- 🔐 SHARED | 👁️ Styled error page for HTTP 404 (see errors/page). --}}
@include('errors.page', ['code' => 404, 'title' => 'Page not found', 'icon' => 'fa-magnifying-glass', 'message' => 'The page or record you are looking for does not exist or may have been removed.'])
