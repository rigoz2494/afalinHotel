<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Отзыв об отдыхе · Афалина</title>
    @vite('resources/css/app.css')
</head>
<body class="bg-coast-mist px-4 py-10 font-sans antialiased">
    <main class="coast-panel mx-auto max-w-xl rounded-3xl p-6 sm:p-10">
        <img src="/images/afalina-logo.webp" alt="Афалина" class="mb-6 h-14 w-auto">
        @if ($action)
            <h1 class="font-coastal-heading mb-5 text-3xl font-medium">Как прошёл ваш отдых в «Афалине»?</h1>
            <form class="grid gap-5" method="post" action="{{ $action }}">
                @csrf
                <label class="grid gap-2 font-medium">
                    Оценка
                    <select class="coast-field" name="rating" required>
                        <option value="">Выберите от 1 до 5</option>
                        @for ($rating = 5; $rating >= 1; $rating--)
                            <option value="{{ $rating }}" @selected((int) old('rating') === $rating)>{{ $rating }}</option>
                        @endfor
                    </select>
                </label>
                @error('rating') <p class="text-red-700" role="alert">Выберите оценку от 1 до 5.</p> @enderror
                <label class="grid gap-2 font-medium">
                    Ваш отзыв
                    <textarea class="coast-field" name="review" rows="6" maxlength="3000" required>{{ old('review') }}</textarea>
                </label>
                @error('review') <p class="text-red-700" role="alert">Напишите отзыв до 3000 символов.</p> @enderror
                <button class="coast-icon inline-flex items-center gap-3 justify-self-start rounded-full px-6 py-3 font-semibold" type="submit">Отправить отзыв <span aria-hidden="true">→</span></button>
            </form>
        @else
            <h1 class="font-coastal-heading mb-5 text-3xl font-medium">Спасибо за отзыв!</h1>
            <p>Мы получили вашу оценку и комментарий.</p>
        @endif
    </main>
</body>
</html>
