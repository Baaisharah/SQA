{{-- 🔐 SHARED | 👁️ Styled error page for HTTP 403 (see errors/page). --}}
@include('errors.page', ['code' => 403, 'title' => 'Access denied', 'icon' => 'fa-ban', 'message' => 'You do not have permission to perform this action.'])
