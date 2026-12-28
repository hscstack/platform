<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface FakeUser {
    id: number;
    name: string;
    username: string | null;
    email: string;
    curriculum: string | null;
    institution: string | null;
    image_url: string | null;
    created_at: string;
}

interface DripItem {
    id: number;
    curriculum: string;
    body: string;
    answers: Array<{
        body: string;
        replies?: Array<{ body: string } | string>;
        posted_at?: string;
    }>;
    status: 'pending' | 'posted' | 'completed';
    forum_post_id: number | null;
    posted_at: string | null;
    subject?: { id: number; name: string } | null;
    node?: { id: number; name: string } | null;
}

interface ChatDripItem {
    id: number;
    content: string;
    status: 'pending' | 'posted';
    publish_at: string | null;
    posted_at: string | null;
}

interface AnswerDripItem {
    id: number;
    forum_post_id: number;
    body: string;
    publish_at: string;
    forum_post?: { id: number; slug: string; body: string } | null;
}

const props = defineProps<{
    activeTab: 'queue' | 'answers' | 'chat' | 'users';
    seedAccounts: FakeUser[];
    dripItems: DripItem[];
    answerItems: AnswerDripItem[];
    chatItems: ChatDripItem[];
    subjects: Array<{
        id: number;
        name: string;
        course: string;
        chapters: Array<{ id: number; name: string }>;
    }>;
    settings: {
        enabled: boolean;
        answers_enabled: boolean;
        votes_enabled: boolean;
        chat_enabled: boolean;
    };
    stats: {
        seed_accounts_count: number;
        pending_count: number;
        answers_queue_count: number;
        chat_pending_count: number;
    };
}>();

const activeTab = computed(() => props.activeTab || 'queue');
const showUsersModal = ref(false);
const showItemsModal = ref(false);
const showChatModal = ref(false);
const runningQuestions = ref(false);
const runningAnswers = ref(false);
const runningVotes = ref(false);
const runningChat = ref(false);
const copiedSample = ref<string | null>(null);
const selectedDripIds = ref<number[]>([]);
const selectedAnswerIds = ref<number[]>([]);
const selectedChatIds = ref<number[]>([]);
const selectedUserIds = ref<number[]>([]);

function toggleSelectAll(
    type: 'queue' | 'answers' | 'chat' | 'users',
    checked: boolean,
) {
    if (type === 'queue') {
        selectedDripIds.value = checked ? props.dripItems.map((i) => i.id) : [];
    } else if (type === 'answers') {
        selectedAnswerIds.value = checked
            ? props.answerItems.map((i) => i.id)
            : [];
    } else if (type === 'chat') {
        selectedChatIds.value = checked ? props.chatItems.map((i) => i.id) : [];
    } else {
        selectedUserIds.value = checked
            ? props.seedAccounts.map((u) => u.id)
            : [];
    }
}

async function copySample(key: string, text: string) {
    try {
        await navigator.clipboard.writeText(text);
        copiedSample.value = key;
        setTimeout(() => {
            if (copiedSample.value === key) {
                copiedSample.value = null;
            }
        }, 1500);
    } catch {
        // Fallback if clipboard API is unavailable
        const el = document.createElement('textarea');
        el.value = text;
        document.body.appendChild(el);
        el.select();
        document.execCommand('copy');
        document.body.removeChild(el);
        copiedSample.value = key;
        setTimeout(() => {
            if (copiedSample.value === key) {
                copiedSample.value = null;
            }
        }, 1500);
    }
}

const settingsForm = useForm({
    enabled: props.settings.enabled,
    answers_enabled: props.settings.answers_enabled,
    votes_enabled: props.settings.votes_enabled,
    chat_enabled: props.settings.chat_enabled,
});

const usersForm = useForm<{
    users_json: string;
    avatars: File[];
}>({
    users_json: '',
    avatars: [],
});

const itemsForm = useForm({
    items_json: '',
});

const chatForm = useForm({
    messages_json: '',
});

const sampleChatJson = `[
  { "user": 1, "message": "hello" },
  { "user": 2, "message": "hi" },
  { "user": 1, "message": "kmn aso?" }
]`;

const sampleChatPrompt = `Generate a valid JSON array of global chat messages following this exact schema. Return ONLY the raw JSON array (no markdown fences or extra text).

Schema rules:
- Each item is an object with:
  - "user" (integer, REQUIRED): 1-based index of the seed account (1 = 1st account, 2 = 2nd account, 3 = 3rd account, etc.). Reusing the same number posts from the SAME account.
  - "message" (string, REQUIRED): A single short, natural chat message.
Note: Messages are posted in order every 5–15 minutes automatically.

Example:
${sampleChatJson}`;

const sampleUsersJson = `[
  { "name": "Rafiq Ahmed", "username": "rafiq_ahmed", "curriculum": "hsc", "institution": "Notre Dame College", "group": "science", "batch": "2026" },
  { "name": "Nusrat Jahan", "username": "nusrat_jahan", "curriculum": "hsc", "institution": "Viqarunnisa Noon", "group": "science", "batch": "2026" }
]`;

const sampleUsersPrompt = `Generate a valid JSON array of student accounts following this exact schema. Return ONLY the raw JSON array (no markdown fences or extra text).

Schema rules:
- "name" (string, REQUIRED): Realistic full name.
- "username" (string, REQUIRED): Unique lowercase/alphanumeric handle (no spaces).
- "email" (string, optional): Auto-generated from username if omitted.
- "curriculum" (string, optional): "hsc" or "ssc" (default: "hsc").
- "group" (string, optional): "science", "commerce", or "humanities" (default: "science").
- "batch" (string, optional): e.g. "2026".
- "institution" (string, optional): School or college name.

Example:
${sampleUsersJson}`;

const sampleItemsJson = `[
  {
    "curriculum": "hsc",
    "subject_id": 1,
    "chapter_id": 1,
    "body": "How do you solve second-order SHM differential equations?",
    "answers": [
      "Start with x'' + w^2 x = 0 and use the general solution A cos(wt + phi).",
      "Then plug in initial position and velocity to find A and phi."
    ]
  }
]`;

const sampleItemsPrompt = computed(() => {
    const subjectLines = props.subjects
        .map((s) => {
            const chapters = s.chapters?.length
                ? s.chapters.map((c) => `${c.id}=${c.name}`).join(', ')
                : 'none';

            return `  - ${s.id}: ${s.name} (${s.course}) | chapters: [${chapters}]`;
        })
        .join('\n');

    return `Generate a valid JSON array of forum posts with optional pre-defined answers following this exact schema. Return ONLY the raw JSON array (no markdown fences or extra text).

Schema rules:
- "curriculum" (string, optional): "hsc" or "ssc" (default: "hsc").
- "subject_id" (integer, REQUIRED): Pick the matching subject ID from the list below.
- "chapter_id" (integer, optional): Pick a matching chapter ID from that subject's chapters list.
- "body" (string, REQUIRED): The question/post text.
- "answers" (array of strings, optional): Pre-defined answers transferred to the answer queue after the post goes live.
Note: Timing and fake student authors are assigned automatically by the system.

Available subjects and chapters:
${subjectLines || '  (none)'}

Example:
${sampleItemsJson}`;
});

function saveSettings() {
    settingsForm.post('/admin/automation/settings', {
        preserveScroll: true,
    });
}

function runAnswersNow() {
    runningAnswers.value = true;
    router.post(
        '/admin/automation/run-answers',
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                runningAnswers.value = false;
            },
        },
    );
}

function runVotesNow() {
    runningVotes.value = true;
    router.post(
        '/admin/automation/run-votes',
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                runningVotes.value = false;
            },
        },
    );
}

function deleteAnswerItem(ids: number | number[]) {
    const list = Array.isArray(ids) ? ids : [ids];

    if (!list.length || !confirm(`Delete ${list.length} queued answer(s)?`)) {
        return;
    }

    router.delete('/admin/automation/answers', {
        data: { ids: list },
        preserveScroll: true,
        onSuccess: () => {
            selectedAnswerIds.value = [];
        },
    });
}

function runQuestionsNow() {
    runningQuestions.value = true;
    router.post(
        '/admin/automation/run-questions',
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                runningQuestions.value = false;
            },
        },
    );
}

function onAvatarFilesChange(event: Event) {
    const input = event.target as HTMLInputElement;
    usersForm.avatars = input.files ? Array.from(input.files) : [];
}

function submitFakeUsers() {
    usersForm.post('/admin/automation/seed-accounts', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            showUsersModal.value = false;
            usersForm.reset();
        },
    });
}

function submitDripItems() {
    itemsForm.post('/admin/automation/items', {
        preserveScroll: true,
        onSuccess: () => {
            showItemsModal.value = false;
            itemsForm.reset();
        },
    });
}

function deleteFakeUser(ids: number | number[]) {
    const list = Array.isArray(ids) ? ids : [ids];

    if (!list.length || !confirm(`Delete ${list.length} seed account(s)?`)) {
        return;
    }

    router.delete('/admin/automation/seed-accounts', {
        data: { ids: list },
        preserveScroll: true,
        onSuccess: () => {
            selectedUserIds.value = [];
        },
    });
}

function deleteDripItem(ids: number | number[]) {
    const list = Array.isArray(ids) ? ids : [ids];

    if (!list.length || !confirm(`Delete ${list.length} queued item(s)?`)) {
        return;
    }

    router.delete('/admin/automation/items', {
        data: { ids: list },
        preserveScroll: true,
        onSuccess: () => {
            selectedDripIds.value = [];
        },
    });
}

function submitChatItems() {
    chatForm.post('/admin/automation/chat', {
        preserveScroll: true,
        onSuccess: () => {
            showChatModal.value = false;
            chatForm.reset();
        },
    });
}

function deleteChatItem(ids: number | number[]) {
    const list = Array.isArray(ids) ? ids : [ids];

    if (
        !list.length ||
        !confirm(`Delete ${list.length} queued chat message(s)?`)
    ) {
        return;
    }

    router.delete('/admin/automation/chat', {
        data: { ids: list },
        preserveScroll: true,
        onSuccess: () => {
            selectedChatIds.value = [];
        },
    });
}

function runChatNow() {
    runningChat.value = true;
    router.post(
        '/admin/automation/chat/run-now',
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                runningChat.value = false;
            },
        },
    );
}

function statusBadgeClass(status: DripItem['status']) {
    if (status === 'completed') {
        return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300';
    }

    if (status === 'posted') {
        return 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300';
    }

    return 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300';
}
</script>

<template>
    <Head title="Automation" />

    <div class="mx-auto max-w-6xl space-y-6 p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Automation</h1>
                <p class="text-sm text-slate-500 dark:text-gray-400">
                    Manage seed accounts, queued forum Q&amp;As, and global chat
                    drip messages.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                    @click="showUsersModal = true"
                >
                    + Bulk Seed Accounts
                </button>
                <button
                    type="button"
                    class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                    @click="showChatModal = true"
                >
                    + Bulk Chat Messages
                </button>
                <button
                    type="button"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                    @click="showItemsModal = true"
                >
                    + Bulk Add Q&amp;A
                </button>
            </div>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div
                class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-gray-900"
            >
                <div class="text-xs text-slate-500 dark:text-gray-400">
                    Seed Accounts
                </div>
                <div class="mt-1 text-2xl font-bold">
                    {{ stats.seed_accounts_count }}
                </div>
            </div>
            <div
                class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-gray-900"
            >
                <div class="text-xs text-slate-500 dark:text-gray-400">
                    Forum Queue
                </div>
                <div class="mt-1 text-2xl font-bold text-amber-600">
                    {{ stats.pending_count }}
                </div>
            </div>
            <div
                class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-gray-900"
            >
                <div class="text-xs text-slate-500 dark:text-gray-400">
                    Answers Queue
                </div>
                <div class="mt-1 text-2xl font-bold text-blue-600">
                    {{ stats.answers_queue_count }}
                </div>
            </div>
            <div
                class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-gray-900"
            >
                <div class="text-xs text-slate-500 dark:text-gray-400">
                    Chat Queue
                </div>
                <div class="mt-1 text-2xl font-bold text-indigo-600">
                    {{ stats.chat_pending_count }}
                </div>
            </div>
        </div>

        <!-- Hourly Settings -->
        <form
            class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-gray-900"
            @submit.prevent="saveSettings"
        >
            <div class="flex flex-wrap items-center gap-6">
                <label
                    class="flex cursor-pointer items-center gap-2 text-sm font-medium"
                >
                    <input
                        v-model="settingsForm.enabled"
                        type="checkbox"
                        class="h-4 w-4 rounded"
                    />
                    Forum posts enabled
                </label>
                <label
                    class="flex cursor-pointer items-center gap-2 text-sm font-medium"
                >
                    <input
                        v-model="settingsForm.answers_enabled"
                        type="checkbox"
                        class="h-4 w-4 rounded"
                    />
                    Forum answers enabled
                </label>
                <label
                    class="flex cursor-pointer items-center gap-2 text-sm font-medium"
                >
                    <input
                        v-model="settingsForm.votes_enabled"
                        type="checkbox"
                        class="h-4 w-4 rounded"
                    />
                    Forum votes enabled
                </label>
                <label
                    class="flex cursor-pointer items-center gap-2 text-sm font-medium"
                >
                    <input
                        v-model="settingsForm.chat_enabled"
                        type="checkbox"
                        class="h-4 w-4 rounded"
                    />
                    Global chat enabled
                </label>
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="rounded-lg border border-slate-200 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                    :disabled="settingsForm.processing"
                >
                    Save Settings
                </button>
                <button
                    type="button"
                    class="rounded-lg bg-slate-900 px-3 py-1.5 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-50 dark:bg-gray-100 dark:text-gray-900 dark:hover:bg-gray-200"
                    :disabled="runningQuestions"
                    @click="runQuestionsNow"
                >
                    {{ runningQuestions ? 'Running...' : 'Run Posts Now' }}
                </button>
                <button
                    type="button"
                    class="rounded-lg bg-indigo-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
                    :disabled="runningAnswers"
                    @click="runAnswersNow"
                >
                    {{ runningAnswers ? 'Running...' : 'Run Answers Now' }}
                </button>
                <button
                    type="button"
                    class="rounded-lg border border-slate-200 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                    :disabled="runningVotes"
                    @click="runVotesNow"
                >
                    {{ runningVotes ? 'Running...' : 'Run Vote Now' }}
                </button>
                <button
                    type="button"
                    class="rounded-lg border border-slate-900 px-3 py-1.5 text-sm font-medium text-slate-900 hover:bg-slate-50 disabled:opacity-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800"
                    :disabled="runningChat"
                    @click="runChatNow"
                >
                    {{ runningChat ? 'Running...' : 'Run Chat Now' }}
                </button>
            </div>
        </form>

        <!-- Tabs -->
        <div class="flex gap-2 border-b border-slate-200 dark:border-gray-800">
            <Link
                href="/admin/automation"
                class="border-b-2 px-4 py-2 text-sm font-medium transition"
                :class="
                    activeTab === 'queue'
                        ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-400'
                        : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-gray-400 dark:hover:text-gray-200'
                "
            >
                Q&amp;A Queue ({{ dripItems.length }})
            </Link>
            <Link
                href="/admin/automation/answers"
                class="border-b-2 px-4 py-2 text-sm font-medium transition"
                :class="
                    activeTab === 'answers'
                        ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-400'
                        : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-gray-400 dark:hover:text-gray-200'
                "
            >
                Answers Queue ({{ answerItems.length }})
            </Link>
            <Link
                href="/admin/automation/chat"
                class="border-b-2 px-4 py-2 text-sm font-medium transition"
                :class="
                    activeTab === 'chat'
                        ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-400'
                        : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-gray-400 dark:hover:text-gray-200'
                "
            >
                Global Chat ({{ chatItems.length }})
            </Link>
            <Link
                href="/admin/automation/users"
                class="border-b-2 px-4 py-2 text-sm font-medium transition"
                :class="
                    activeTab === 'users'
                        ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-400'
                        : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-gray-400 dark:hover:text-gray-200'
                "
            >
                Seed Accounts ({{ seedAccounts.length }})
            </Link>
        </div>

        <!-- Queue Table -->
        <div v-if="activeTab === 'queue'" class="space-y-2">
            <div
                v-if="selectedDripIds.length"
                class="flex items-center justify-end"
            >
                <button
                    type="button"
                    class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-red-700"
                    @click="deleteDripItem(selectedDripIds)"
                >
                    Delete Selected ({{ selectedDripIds.length }})
                </button>
            </div>
            <div
                class="overflow-x-auto rounded-2xl border border-slate-200/90 bg-white shadow-2xs dark:border-gray-800 dark:bg-gray-900"
            >
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b bg-gray-50 text-xs text-slate-500 uppercase dark:bg-gray-800 dark:text-gray-400"
                    >
                        <tr>
                            <th class="w-10 px-4 py-3">
                                <input
                                    type="checkbox"
                                    class="h-4 w-4 rounded"
                                    :checked="
                                        dripItems.length > 0 &&
                                        selectedDripIds.length ===
                                            dripItems.length
                                    "
                                    @change="
                                        toggleSelectAll(
                                            'queue',
                                            ($event.target as HTMLInputElement)
                                                .checked,
                                        )
                                    "
                                />
                            </th>
                            <th class="px-4 py-3">Question</th>
                            <th class="px-4 py-3">Curriculum</th>
                            <th class="px-4 py-3">Answers</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody
                        class="divide-y divide-slate-100 dark:divide-gray-800"
                    >
                        <tr v-if="!dripItems.length">
                            <td
                                colspan="6"
                                class="px-4 py-8 text-center text-slate-500 dark:text-gray-400"
                            >
                                No queued questions yet. Click "+ Bulk Add
                                Q&amp;A" to get started.
                            </td>
                        </tr>
                        <tr v-for="item in dripItems" :key="item.id">
                            <td class="px-4 py-3">
                                <input
                                    v-model="selectedDripIds"
                                    type="checkbox"
                                    :value="item.id"
                                    class="h-4 w-4 rounded"
                                />
                            </td>
                            <td class="max-w-md px-4 py-3">
                                <p class="line-clamp-2 font-medium">
                                    {{ item.body }}
                                </p>
                                <p
                                    v-if="item.subject"
                                    class="text-xs text-slate-500 dark:text-gray-400"
                                >
                                    {{ item.subject.name
                                    }}<span v-if="item.node">
                                        · {{ item.node.name }}</span
                                    >
                                </p>
                            </td>
                            <td class="px-4 py-3 uppercase">
                                {{ item.curriculum }}
                            </td>
                            <td class="px-4 py-3">
                                {{ item.answers?.length ?? 0 }}
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-xs font-medium capitalize"
                                    :class="statusBadgeClass(item.status)"
                                >
                                    {{ item.status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button
                                    type="button"
                                    class="text-xs font-medium text-red-600 hover:underline"
                                    @click="deleteDripItem(item.id)"
                                >
                                    Delete
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Answers Queue Table -->
        <div v-else-if="activeTab === 'answers'" class="space-y-2">
            <div
                v-if="selectedAnswerIds.length"
                class="flex items-center justify-end"
            >
                <button
                    type="button"
                    class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-red-700"
                    @click="deleteAnswerItem(selectedAnswerIds)"
                >
                    Delete Selected ({{ selectedAnswerIds.length }})
                </button>
            </div>
            <div
                class="overflow-x-auto rounded-2xl border border-slate-200/90 bg-white shadow-2xs dark:border-gray-800 dark:bg-gray-900"
            >
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b bg-gray-50 text-xs text-slate-500 uppercase dark:bg-gray-800 dark:text-gray-400"
                    >
                        <tr>
                            <th class="w-10 px-4 py-3">
                                <input
                                    type="checkbox"
                                    class="h-4 w-4 rounded"
                                    :checked="
                                        answerItems.length > 0 &&
                                        selectedAnswerIds.length ===
                                            answerItems.length
                                    "
                                    @change="
                                        toggleSelectAll(
                                            'answers',
                                            ($event.target as HTMLInputElement)
                                                .checked,
                                        )
                                    "
                                />
                            </th>
                            <th class="px-4 py-3">Answer</th>
                            <th class="px-4 py-3">Post</th>
                            <th class="px-4 py-3">Scheduled</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody
                        class="divide-y divide-slate-100 dark:divide-gray-800"
                    >
                        <tr v-if="!answerItems.length">
                            <td
                                colspan="5"
                                class="px-4 py-8 text-center text-slate-500 dark:text-gray-400"
                            >
                                No queued answers yet. They appear here
                                automatically once a forum post goes live.
                            </td>
                        </tr>
                        <tr v-for="item in answerItems" :key="item.id">
                            <td class="px-4 py-3">
                                <input
                                    v-model="selectedAnswerIds"
                                    type="checkbox"
                                    :value="item.id"
                                    class="h-4 w-4 rounded"
                                />
                            </td>
                            <td class="max-w-md px-4 py-3">
                                <p class="line-clamp-2">{{ item.body }}</p>
                            </td>
                            <td
                                class="max-w-xs px-4 py-3 text-xs text-slate-500 dark:text-gray-400"
                            >
                                <span v-if="item.forum_post"
                                    >#{{ item.forum_post.id }} ·
                                    {{
                                        item.forum_post.body.slice(0, 45)
                                    }}...</span
                                >
                                <span v-else>#{{ item.forum_post_id }}</span>
                            </td>
                            <td
                                class="px-4 py-3 text-xs text-slate-500 dark:text-gray-400"
                            >
                                {{ new Date(item.publish_at).toLocaleString() }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button
                                    type="button"
                                    class="text-xs font-medium text-red-600 hover:underline"
                                    @click="deleteAnswerItem(item.id)"
                                >
                                    Delete
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Global Chat Table -->
        <div v-else-if="activeTab === 'chat'" class="space-y-2">
            <div
                v-if="selectedChatIds.length"
                class="flex items-center justify-end"
            >
                <button
                    type="button"
                    class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-red-700"
                    @click="deleteChatItem(selectedChatIds)"
                >
                    Delete Selected ({{ selectedChatIds.length }})
                </button>
            </div>
            <div
                class="overflow-x-auto rounded-2xl border border-slate-200/90 bg-white shadow-2xs dark:border-gray-800 dark:bg-gray-900"
            >
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b bg-gray-50 text-xs text-slate-500 uppercase dark:bg-gray-800 dark:text-gray-400"
                    >
                        <tr>
                            <th class="w-10 px-4 py-3">
                                <input
                                    type="checkbox"
                                    class="h-4 w-4 rounded"
                                    :checked="
                                        chatItems.length > 0 &&
                                        selectedChatIds.length ===
                                            chatItems.length
                                    "
                                    @change="
                                        toggleSelectAll(
                                            'chat',
                                            ($event.target as HTMLInputElement)
                                                .checked,
                                        )
                                    "
                                />
                            </th>
                            <th class="px-4 py-3">Message</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody
                        class="divide-y divide-slate-100 dark:divide-gray-800"
                    >
                        <tr v-if="!chatItems.length">
                            <td
                                colspan="4"
                                class="px-4 py-8 text-center text-slate-500 dark:text-gray-400"
                            >
                                No queued chat messages yet. Click "+ Bulk Chat
                                Messages" to add some.
                            </td>
                        </tr>
                        <tr v-for="item in chatItems" :key="item.id">
                            <td class="px-4 py-3">
                                <input
                                    v-model="selectedChatIds"
                                    type="checkbox"
                                    :value="item.id"
                                    class="h-4 w-4 rounded"
                                />
                            </td>
                            <td class="px-4 py-3">{{ item.content }}</td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-xs font-medium capitalize"
                                    :class="
                                        item.status === 'posted'
                                            ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300'
                                            : 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300'
                                    "
                                >
                                    {{ item.status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button
                                    type="button"
                                    class="text-xs font-medium text-red-600 hover:underline"
                                    @click="deleteChatItem(item.id)"
                                >
                                    Delete
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Seed Accounts Table -->
        <div v-else class="space-y-2">
            <div
                v-if="selectedUserIds.length"
                class="flex items-center justify-end"
            >
                <button
                    type="button"
                    class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-red-700"
                    @click="deleteFakeUser(selectedUserIds)"
                >
                    Delete Selected ({{ selectedUserIds.length }})
                </button>
            </div>
            <div
                class="overflow-x-auto rounded-2xl border border-slate-200/90 bg-white shadow-2xs dark:border-gray-800 dark:bg-gray-900"
            >
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b bg-gray-50 text-xs text-slate-500 uppercase dark:bg-gray-800 dark:text-gray-400"
                    >
                        <tr>
                            <th class="w-10 px-4 py-3">
                                <input
                                    type="checkbox"
                                    class="h-4 w-4 rounded"
                                    :checked="
                                        seedAccounts.length > 0 &&
                                        selectedUserIds.length ===
                                            seedAccounts.length
                                    "
                                    @change="
                                        toggleSelectAll(
                                            'users',
                                            ($event.target as HTMLInputElement)
                                                .checked,
                                        )
                                    "
                                />
                            </th>
                            <th class="px-4 py-3">User</th>
                            <th class="px-4 py-3">Email</th>
                            <th class="px-4 py-3">Curriculum</th>
                            <th class="px-4 py-3">Institution</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody
                        class="divide-y divide-slate-100 dark:divide-gray-800"
                    >
                        <tr v-if="!seedAccounts.length">
                            <td
                                colspan="6"
                                class="px-4 py-8 text-center text-slate-500 dark:text-gray-400"
                            >
                                No seed accounts yet. Click "+ Bulk Seed
                                Accounts" to create them.
                            </td>
                        </tr>
                        <tr v-for="user in seedAccounts" :key="user.id">
                            <td class="px-4 py-3">
                                <input
                                    v-model="selectedUserIds"
                                    type="checkbox"
                                    :value="user.id"
                                    class="h-4 w-4 rounded"
                                />
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <img
                                        v-if="user.image_url"
                                        :src="user.image_url"
                                        :alt="user.name"
                                        class="h-8 w-8 rounded-full object-cover"
                                    />
                                    <div
                                        v-else
                                        class="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-700"
                                    >
                                        {{
                                            user.name.slice(0, 2).toUpperCase()
                                        }}
                                    </div>
                                    <div>
                                        <div class="font-medium">
                                            {{ user.name }}
                                        </div>
                                        <div
                                            class="text-xs text-slate-500 dark:text-gray-400"
                                        >
                                            @{{ user.username }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td
                                class="px-4 py-3 text-slate-600 dark:text-gray-300"
                            >
                                {{ user.email }}
                            </td>
                            <td class="px-4 py-3 uppercase">
                                {{ user.curriculum || '—' }}
                            </td>
                            <td
                                class="px-4 py-3 text-slate-600 dark:text-gray-300"
                            >
                                {{ user.institution || '—' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button
                                    type="button"
                                    class="text-xs font-medium text-red-600 hover:underline"
                                    @click="deleteFakeUser(user.id)"
                                >
                                    Delete
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Bulk Seed Accounts Modal -->
        <div
            v-if="showUsersModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="showUsersModal = false"
        >
            <div
                class="w-full max-w-xl rounded-xl bg-white p-6 shadow-xl dark:bg-gray-900"
            >
                <h2 class="text-lg font-bold">Bulk Create Seed Accounts</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-gray-400">
                    Paste a JSON array of users. Optionally select multiple
                    avatar images to randomly assign.
                </p>

                <form class="mt-4 space-y-4" @submit.prevent="submitFakeUsers">
                    <div>
                        <div class="flex items-center justify-between">
                            <label class="block text-sm font-medium"
                                >Users JSON</label
                            >
                            <button
                                type="button"
                                class="text-xs font-medium text-indigo-600 hover:underline"
                                @click="copySample('users', sampleUsersPrompt)"
                            >
                                {{
                                    copiedSample === 'users'
                                        ? 'Copied!'
                                        : 'Copy Sample JSON'
                                }}
                            </button>
                        </div>
                        <textarea
                            v-model="usersForm.users_json"
                            rows="8"
                            class="mt-1 w-full rounded-lg border p-3 font-mono text-xs"
                            :placeholder="sampleUsersJson"
                        />
                        <p
                            v-if="usersForm.errors.users_json"
                            class="mt-1 text-xs text-red-600"
                        >
                            {{ usersForm.errors.users_json }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium"
                            >Profile Images (optional, randomly assigned)</label
                        >
                        <input
                            type="file"
                            multiple
                            accept="image/*"
                            class="mt-1 block w-full text-xs"
                            @change="onAvatarFilesChange"
                        />
                        <p
                            v-if="usersForm.avatars.length"
                            class="mt-1 text-xs text-slate-500 dark:text-gray-400"
                        >
                            {{ usersForm.avatars.length }} image(s) selected.
                        </p>
                    </div>

                    <div class="flex justify-end gap-2">
                        <button
                            type="button"
                            class="rounded-lg border px-4 py-2 text-sm"
                            @click="showUsersModal = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
                            :disabled="usersForm.processing"
                        >
                            {{
                                usersForm.processing
                                    ? 'Creating...'
                                    : 'Create Users'
                            }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bulk Add Chat Messages Modal -->
        <div
            v-if="showChatModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="showChatModal = false"
        >
            <div
                class="w-full max-w-xl rounded-xl bg-white p-6 shadow-xl dark:bg-gray-900"
            >
                <h2 class="text-lg font-bold">Bulk Add Global Chat Messages</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-gray-400">
                    Paste conversations as JSON (multiple messages per user
                    supported). They post automatically every 5–15 minutes.
                </p>

                <form class="mt-4 space-y-4" @submit.prevent="submitChatItems">
                    <div>
                        <div class="flex items-center justify-between">
                            <label class="block text-sm font-medium"
                                >Messages JSON</label
                            >
                            <button
                                type="button"
                                class="text-xs font-medium text-indigo-600 hover:underline"
                                @click="copySample('chat', sampleChatPrompt)"
                            >
                                {{
                                    copiedSample === 'chat'
                                        ? 'Copied!'
                                        : 'Copy Sample JSON'
                                }}
                            </button>
                        </div>
                        <textarea
                            v-model="chatForm.messages_json"
                            rows="8"
                            class="mt-1 w-full rounded-lg border p-3 font-mono text-xs"
                            :placeholder="sampleChatJson"
                        />
                        <p
                            v-if="chatForm.errors.messages_json"
                            class="mt-1 text-xs text-red-600"
                        >
                            {{ chatForm.errors.messages_json }}
                        </p>
                    </div>

                    <div class="flex justify-end gap-2">
                        <button
                            type="button"
                            class="rounded-lg border px-4 py-2 text-sm"
                            @click="showChatModal = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
                            :disabled="chatForm.processing"
                        >
                            {{
                                chatForm.processing
                                    ? 'Adding...'
                                    : 'Add Messages'
                            }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bulk Add Q&A Modal -->
        <div
            v-if="showItemsModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="showItemsModal = false"
        >
            <div
                class="w-full max-w-xl rounded-xl bg-white p-6 shadow-xl dark:bg-gray-900"
            >
                <h2 class="text-lg font-bold">Bulk Add Q&amp;A to Queue</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-gray-400">
                    Paste a JSON array of questions with their answers and
                    optional replies. Timing is handled automatically.
                </p>

                <form class="mt-4 space-y-4" @submit.prevent="submitDripItems">
                    <div>
                        <div class="flex items-center justify-between">
                            <label class="block text-sm font-medium"
                                >Q&amp;A JSON</label
                            >
                            <button
                                type="button"
                                class="text-xs font-medium text-indigo-600 hover:underline"
                                @click="copySample('items', sampleItemsPrompt)"
                            >
                                {{
                                    copiedSample === 'items'
                                        ? 'Copied!'
                                        : 'Copy Sample JSON'
                                }}
                            </button>
                        </div>
                        <textarea
                            v-model="itemsForm.items_json"
                            rows="12"
                            class="mt-1 w-full rounded-lg border p-3 font-mono text-xs"
                            :placeholder="sampleItemsJson"
                        />
                        <p
                            v-if="itemsForm.errors.items_json"
                            class="mt-1 text-xs text-red-600"
                        >
                            {{ itemsForm.errors.items_json }}
                        </p>
                    </div>

                    <div class="flex justify-end gap-2">
                        <button
                            type="button"
                            class="rounded-lg border px-4 py-2 text-sm"
                            @click="showItemsModal = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
                            :disabled="itemsForm.processing"
                        >
                            {{
                                itemsForm.processing
                                    ? 'Adding...'
                                    : 'Add to Queue'
                            }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
