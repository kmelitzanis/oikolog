@include('errors.layout', ['code' => $exception->getStatusCode(), 'text' => 500])
