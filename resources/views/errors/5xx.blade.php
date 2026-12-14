{{-- 🔐 SHARED | 👁️ Styled error page for HTTP 5xx (see errors/page). --}}
@include('errors.page', ['code' => method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 500, 'title' => 'Something went wrong', 'icon' => 'fa-triangle-exclamation', 'message' => 'Something went wrong on our side. No changes were saved. Please try again.'])
