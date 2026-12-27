<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ArrowRight, BadgeCheck, Users } from 'lucide-vue-next';

export interface SpotlightContributor {
    id: number;
    name: string;
    username: string;
    image_path?: string | null;
    image_url?: string | null;
    institution?: string | null;
    is_verified?: boolean;
}

const props = defineProps<{
    contributors: SpotlightContributor[];
}>();

const hiddenMobileIndex =
    props.contributors.length > 3
        ? Math.floor(Math.random() * props.contributors.length)
        : -1;
</script>

<template>
    <article
        @click="router.visit('/contributors')"
        class="cursor-pointer rounded-2xl border border-indigo-200/70 bg-gradient-to-br from-indigo-50/60 via-white to-white p-4 shadow-2xs transition hover:border-indigo-300 hover:shadow-xs sm:p-5 dark:border-indigo-900/50 dark:from-indigo-950/20 dark:via-gray-900 dark:to-gray-900 dark:hover:border-indigo-800/70"
    >
        <div class="flex items-center justify-between gap-2">
            <span
                class="inline-flex items-center gap-1.5 rounded-full bg-indigo-100 px-2.5 py-0.5 text-[11px] font-bold text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300"
            >
                <Users class="h-3 w-3" />
                Our Contributors
            </span>

            <Link
                href="/contributors"
                class="text-xs font-semibold text-slate-600 transition hover:text-indigo-700 dark:text-gray-400 dark:hover:text-indigo-400"
            >
                সবাইকে দেখুন
            </Link>
        </div>

        <p
            class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-gray-400"
        >
            HSCStack-এ নোট শেয়ার, ব্লগ লিখে কিংবা নানাভাবে কন্ট্রিবিউট করা
            শিক্ষার্থীদের একাংশ। কন্ট্রিবিউটরদের ভেরিফাইড ব্যাজ দেওয়া হয়।
        </p>

        <div class="mt-3.5 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
            <Link
                v-for="(person, index) in contributors"
                :key="person.id"
                :href="`/u/${person.username}`"
                @click.stop
                class="group items-center gap-3 rounded-xl border border-slate-200/80 bg-white p-2.5 transition hover:border-indigo-300 hover:shadow-2xs dark:border-gray-800 dark:bg-gray-900/80 dark:hover:border-indigo-800"
                :class="index === hiddenMobileIndex ? 'hidden sm:flex' : 'flex'"
            >
                <img
                    v-if="person.image_url || person.image_path"
                    :src="person.image_url || '/storage/' + person.image_path"
                    :alt="person.name"
                    class="h-10 w-10 shrink-0 rounded-full object-cover ring-1 ring-slate-200 dark:ring-gray-700"
                />
                <span
                    v-else
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-indigo-500 to-teal-600 text-sm font-bold text-white"
                >
                    {{ person.name?.charAt(0)?.toUpperCase() || 'C' }}
                </span>

                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-1">
                        <span
                            class="truncate text-sm font-bold text-slate-900 group-hover:text-indigo-700 dark:text-gray-100 dark:group-hover:text-indigo-400"
                        >
                            {{ person.name }}
                        </span>
                        <BadgeCheck
                            v-if="person.is_verified"
                            class="h-3.5 w-3.5 shrink-0 text-sky-500"
                        />
                    </div>
                    <p
                        v-if="person.institution"
                        class="truncate text-[11px] text-slate-500 dark:text-gray-400"
                    >
                        {{ person.institution }}
                    </p>
                </div>
            </Link>
        </div>

        <div class="mt-3 flex justify-end">
            <Link
                href="/join"
                @click.stop
                class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-2xs transition hover:bg-indigo-700"
            >
                <span>কন্ট্রিবিউটর হোন</span>
                <ArrowRight class="h-3.5 w-3.5" />
            </Link>
        </div>
    </article>
</template>
