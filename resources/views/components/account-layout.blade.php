@props(['title', 'page'])

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f2f3ed">
        <title>{{ $title }} · Form Feedback</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/account.js'])
        <style>
            {!! file_get_contents(resource_path('views/welcome.css')) !!}
            {!! file_get_contents(resource_path('views/account.css')) !!}
        </style>
    </head>
    <body
        data-page="{{ $page }}"
        data-supabase-url="{{ config('services.supabase.url') }}"
        data-supabase-key="{{ config('services.supabase.key') }}"
        data-login-url="{{ route('login') }}"
        data-dashboard-url="{{ route('dashboard') }}"
    >
        <main class="feedback-layout">
            <header class="feedback-header">
                <a class="feedback-brand" href="{{ route('feedback.create') }}" aria-label="Form Feedback, halaman utama">
                    <span class="brand-mark" aria-hidden="true">F</span>
                    <span>FORM FEEDBACK</span>
                </a>
                {{ $header ?? '' }}
            </header>

            {{ $slot }}
        </main>
    </body>
</html>
