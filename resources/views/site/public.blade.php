<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $business->name }}@if (! empty($business->city)) — {{ $business->city }}@endif</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body style="background-color: #FFFFFF;">
    @include('site.partials.template', [
        'business' => $business,
        'sections' => $sections,
        'photos' => $photos,
        'editable' => false,
    ])
</body>
</html>
