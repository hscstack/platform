<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Layers, Users } from 'lucide-vue-next';
import { computed } from 'vue';
import type { ProductItem } from '@/components/ProductCard.vue';

const props = defineProps<{
    product: ProductItem;
}>();

const displayImage = computed(() => {
    return props.product.image_url || props.product.image_path || null;
});
</script>

<template>
    <article
        class="group overflow-hidden rounded-2xl border border-indigo-200/70 bg-gradient-to-br from-indigo-50/50 via-white to-white p-4 shadow-2xs transition hover:border-indigo-300 hover:shadow-xs sm:p-5 dark:border-indigo-900/50 dark:from-indigo-950/20 dark:via-gray-900 dark:to-gray-900 dark:hover:border-indigo-800/70"
    >
        <!-- Header -->
        <div class="mb-3 flex items-center justify-between gap-2">
            <span
                class="inline-flex items-center gap-1.5 rounded-full bg-indigo-100 px-2.5 py-0.5 text-[11px] font-bold text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300"
            >
                <Layers class="h-3 w-3" />
                More From Us
            </span>

            <span
                v-if="product.users"
                class="inline-flex shrink-0 items-center gap-1 rounded-lg bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-gray-800 dark:text-gray-300"
            >
                <Users class="h-3 w-3" />
                {{ product.users }}
            </span>
        </div>

        <!-- Body -->
        <Link
            href="/products"
            class="flex flex-col gap-3.5 sm:flex-row sm:items-center"
        >
            <div
                v-if="displayImage"
                class="aspect-[16/10] w-full shrink-0 overflow-hidden rounded-xl bg-slate-100 sm:h-36 sm:w-52 dark:bg-gray-800"
            >
                <img
                    :src="displayImage"
                    :alt="product.name"
                    loading="lazy"
                    class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                />
            </div>

            <div class="min-w-0 flex-1">
                <h3
                    class="text-base font-bold text-slate-900 transition-colors group-hover:text-indigo-600 sm:text-lg dark:text-gray-100 dark:group-hover:text-indigo-400"
                >
                    {{ product.name }}
                </h3>
                <p
                    class="mt-1 line-clamp-2 text-xs leading-relaxed text-slate-600 sm:text-sm dark:text-gray-400"
                >
                    {{ product.description }}
                </p>
            </div>
        </Link>

        <div class="mt-3 flex justify-end">
            <Link
                href="/products"
                class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 transition hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300"
            >
                <span>সব দেখুন</span>
                <ArrowRight class="h-3.5 w-3.5" />
            </Link>
        </div>
    </article>
</template>
