<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Compass } from '@lucide/vue';
import CoastAction from '@/components/landing/CoastAction.vue';
import { provideLocale } from '@/composables/useLocale';

const { locale } = provideLocale();
</script>

<template>
    <Head :title="locale === 'ru' ? 'Страница не найдена' : 'Page not found'" />
    <main
        class="bg-coast-mist flex min-h-svh items-center justify-center px-4 py-10 text-center"
    >
        <div
            class="coast-panel flex max-w-lg flex-col items-center rounded-3xl p-7 sm:p-12"
        >
            <img
                src="/images/afalina-logo.webp"
                alt=""
                class="hotel-logo mb-8 h-16 w-auto"
            />
            <p class="text-coast-blue flex items-center gap-2 font-semibold">
                <Compass aria-hidden="true" />404
            </p>
            <h1
                class="font-coastal-heading mt-3 text-3xl font-medium sm:text-4xl"
            >
                {{ locale === 'ru' ? 'Страница не найдена' : 'Page not found' }}
            </h1>
            <p class="text-coast-muted mt-4">
                {{
                    locale === 'ru'
                        ? 'Возможно, ссылка устарела или в адресе есть ошибка.'
                        : 'The link may be out of date or the address may be incorrect.'
                }}
            </p>
            <CoastAction href="/" class="mt-8">{{
                locale === 'ru' ? 'На главную' : 'Back to the hotel'
            }}</CoastAction>
        </div>
    </main>
</template>
