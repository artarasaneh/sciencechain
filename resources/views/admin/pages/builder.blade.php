<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Page Builder — {{ $page->title }}</title>
    @vite(['resources/css/app.css', 'resources/js/builder/main.js'])
    <style>
        * { box-sizing: border-box; }
        body, html { margin: 0; padding: 0; height: 100%; overflow: hidden; }
        #page-builder-app { height: 100vh; }
    </style>
</head>
<body class="bg-gray-100">
    <div id="page-builder-app" data-page-id="{{ $page->id }}"></div>
</body>
</html>
