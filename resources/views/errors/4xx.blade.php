{{-- 🔐 SHARED | 👁️ Styled error page for HTTP 4xx (see errors/page). --}}
@include('errors.page', ['code' => method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 400, 'title' => 'Request not completed', 'icon' => 'fa-circle-exclamation', 'message' => 'This request could not be completed. Please go back and try again.'])
