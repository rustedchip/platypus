@php
    $routeName = \Illuminate\Support\Facades\Route::currentRouteName();
    $viewName = $title ?? ($routeName
        ? collect(explode('.', $routeName))->map(fn ($part) => ucfirst(str_replace(['-', '_'], ' ', $part)))->implode(' ')
        : null);
@endphp
<title>{{ config('app.name', 'Platypus Tickets') }}@if ($viewName) | {{ $viewName }}@endif</title>
