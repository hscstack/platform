<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BarChart3,
    BookOpen,
    Code2,
    Facebook,
    Github,
    Globe,
    GraduationCap,
    Mail,
} from 'lucide-vue-next';

const products = [
    {
        icon: GraduationCap,
        name: 'EdTech Platforms',
        tag: 'Education',
        text: 'Complete online education systems with courses, assessments, progress tracking, and communities.',
        href: '/products',
        accent: 'bg-purple-50 text-purple-600 dark:bg-purple-500/10 dark:text-purple-400',
    },
    {
        icon: BookOpen,
        name: 'Learning Platforms',
        tag: 'Core',
        text: 'Structured notes, board questions, PDFs, videos, blogs, and study trackers.',
        href: '/',
        accent: 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400',
    },
    {
        icon: BarChart3,
        name: 'Result Analysis',
        tag: 'Analytics',
        text: 'Merit lists, top institution breakdowns, and board-wide GPA statistics.',
        href: '/products',
        accent: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400',
    },
];

const services = [
    {
        icon: Globe,
        title: 'Websites & Web Apps',
        text: 'Fast, mobile-first websites and full-stack web applications for businesses and creators.',
    },
    {
        icon: Code2,
        title: 'Software Engineering',
        text: 'Custom software, admin dashboards, automation workflows, and API integrations.',
    },
    {
        icon: GraduationCap,
        title: 'Client & Freelance Builds',
        text: 'Third-party development for coaching centers, educators, startups, and teams.',
    },
];
</script>

<template>
    <Head>
        <title>About - HSCStack</title>
        <meta
            name="description"
            content="HSCStack builds EdTech platforms, websites, result analytics tools, and custom software solutions."
        />
        <meta property="og:title" content="About - HSCStack" />
        <meta
            property="og:description"
            content="HSCStack builds EdTech platforms, websites, result analytics tools, and custom software solutions."
        />
        <meta property="og:type" content="website" />
    </Head>

    <div class="mx-auto max-w-5xl space-y-10 px-4 pt-8 pb-20 sm:px-6 sm:pt-14">
        <!-- Hero -->
        <section
            class="relative overflow-hidden rounded-3xl border border-slate-200/90 bg-white p-8 shadow-2xs sm:p-12 dark:border-gray-800 dark:bg-gray-900"
        >
            <div
                class="pointer-events-none absolute -top-24 -right-24 h-64 w-64 rounded-full bg-indigo-500/10 blur-3xl dark:bg-indigo-500/15"
            />
            <div
                class="pointer-events-none absolute -bottom-24 -left-24 h-64 w-64 rounded-full bg-sky-500/10 blur-3xl dark:bg-sky-500/10"
            />

            <div class="relative max-w-2xl">
                <span
                    class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-[11px] font-bold tracking-wider text-indigo-600 uppercase dark:bg-indigo-500/10 dark:text-indigo-400"
                >
                    HSCStack Ecosystem
                </span>
                <h1
                    class="mt-4 text-3xl leading-tight font-black tracking-tight text-slate-950 sm:text-5xl dark:text-gray-100"
                >
                    EdTech products, websites &amp;
                    <span class="text-indigo-600 dark:text-indigo-400"
                        >software solutions.</span
                    >
                </h1>
                <p
                    class="mt-4 text-sm leading-relaxed font-medium text-slate-600 sm:text-base dark:text-gray-400"
                >
                    HSCStack builds student platforms, result analytics, and
                    custom software under one brand — and takes on freelance and
                    third-party client projects for educators, startups, and
                    businesses across Bangladesh.
                </p>

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <Link
                        href="/products"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white shadow-2xs transition hover:bg-indigo-700"
                    >
                        <span>Explore Products</span>
                        <ArrowRight class="h-4 w-4" />
                    </Link>
                    <a
                        href="mailto:hello@hscstack.com"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"
                    >
                        <Mail class="h-4 w-4" />
                        <span>hello@hscstack.com</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- Services Strip -->
        <section class="space-y-4">
            <div class="flex items-end justify-between gap-2">
                <h2
                    class="text-xl font-black tracking-tight text-slate-950 dark:text-gray-100"
                >
                    Client &amp; Freelance Services
                </h2>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div
                    v-for="service in services"
                    :key="service.title"
                    class="rounded-2xl border border-slate-200/90 bg-slate-950 p-6 text-white shadow-2xs dark:border-gray-800 dark:bg-gray-900"
                >
                    <div
                        class="mb-4 flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 text-indigo-300"
                    >
                        <component :is="service.icon" class="h-5 w-5" />
                    </div>
                    <h3 class="text-base font-bold">{{ service.title }}</h3>
                    <p
                        class="mt-1.5 text-xs leading-relaxed font-medium text-slate-300 dark:text-gray-400"
                    >
                        {{ service.text }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Products Bento Grid -->
        <section class="space-y-4">
            <div class="flex items-end justify-between gap-2">
                <h2
                    class="text-xl font-black tracking-tight text-slate-950 dark:text-gray-100"
                >
                    Products &amp; Platforms
                </h2>
                <Link
                    href="/products"
                    class="inline-flex items-center gap-1 text-xs font-bold text-indigo-600 hover:underline dark:text-indigo-400"
                >
                    <span>See all</span>
                    <ArrowRight class="h-3.5 w-3.5" />
                </Link>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <Link
                    v-for="product in products"
                    :key="product.name"
                    :href="product.href"
                    class="group flex flex-col rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs transition hover:-translate-y-0.5 hover:border-indigo-300 hover:shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:hover:border-indigo-500/40"
                >
                    <div class="mb-4 flex items-center justify-between gap-2">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl"
                            :class="product.accent"
                        >
                            <component :is="product.icon" class="h-5 w-5" />
                        </div>
                        <span
                            class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold tracking-wider text-slate-500 uppercase dark:bg-gray-800 dark:text-gray-400"
                        >
                            {{ product.tag }}
                        </span>
                    </div>
                    <h3
                        class="text-sm font-bold text-slate-900 group-hover:text-indigo-600 dark:text-gray-100 dark:group-hover:text-indigo-400"
                    >
                        {{ product.name }}
                    </h3>
                    <p
                        class="mt-1.5 text-xs leading-relaxed font-medium text-slate-500 dark:text-gray-400"
                    >
                        {{ product.text }}
                    </p>
                </Link>
            </div>
        </section>

        <!-- Connect -->
        <section
            class="flex flex-col justify-between gap-5 rounded-2xl border border-slate-200/90 bg-white p-6 shadow-2xs sm:flex-row sm:items-center dark:border-gray-800 dark:bg-gray-900"
        >
            <div>
                <h3
                    class="text-base font-bold text-slate-900 dark:text-gray-100"
                >
                    Connect
                </h3>
                <p
                    class="mt-1 text-xs leading-relaxed font-medium text-slate-500 dark:text-gray-400"
                >
                    Hiring for a website, EdTech platform, or custom software
                    project? Email
                    <a
                        href="mailto:hello@hscstack.com"
                        class="font-bold text-indigo-600 hover:underline dark:text-indigo-400"
                        >hello@hscstack.com</a
                    >.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a
                    href="mailto:hello@hscstack.com"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                >
                    <Mail class="h-3.5 w-3.5 text-indigo-500" />
                    <span>Email</span>
                </a>
                <a
                    href="https://github.com/hscstack"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                >
                    <Github class="h-3.5 w-3.5" />
                    <span>GitHub</span>
                </a>
                <a
                    href="https://facebook.com/hscstackbd"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                >
                    <Facebook class="h-3.5 w-3.5 text-blue-600" />
                    <span>Facebook</span>
                </a>
            </div>
        </section>
    </div>
</template>
