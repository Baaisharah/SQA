{{-- 🔐 SHARED | 👁️ Shown when a database operation fails (QueryException, HTTP 503). The message text is unchanged; only the page is styled. --}}
@include('errors.page', ['code' => 503, 'title' => 'Not saved', 'icon' => 'fa-database', 'message' => 'The database operation could not be completed. No changes were saved.'])
