{{-- 🔐 SHARED | 👁️ Styled error page for HTTP 500 (see errors/page). --}}
@include('errors.page', ['code' => 500, 'title' => 'Something went wrong', 'icon' => 'fa-triangle-exclamation', 'message' => 'Something went wrong on our side. No changes were saved. Please try again.'])
