export type NavItem = {
    label: string;
    labelBn?: string;
    href: string;
    /** Material Symbols Rounded name — rendered via MaterialIcon (filled, wght 300) */
    icon: string;
    match: (url: string) => boolean;
    showInBottom?: boolean;
    showInNavRail?: boolean;
};

export const primaryNavItems: NavItem[] = [
    {
        label: 'Home',
        labelBn: 'হোম',
        href: '/',
        icon: 'home',
        match: (url) =>
            url === '/' || url.startsWith('/?') || url.startsWith('/feed'),
        showInBottom: true,
    },
    {
        label: 'Notes',
        labelBn: 'নোট আর্কাইভ',
        href: '/notes',
        icon: 'auto_stories',
        match: (url) =>
            url.startsWith('/notes') || url.startsWith('/resources'),
        showInBottom: true,
    },
    {
        label: 'People',
        labelBn: 'সহপাঠী (People)',
        href: '/peers',
        icon: 'group',
        match: (url) => url.startsWith('/peers'),
        showInBottom: true,
        showInNavRail: true,
    },
    {
        label: 'Forum',
        href: '/forum',
        icon: 'forum',
        match: (url) => url.startsWith('/forum'),
        showInBottom: true,
    },
    {
        label: 'Chat',
        labelBn: 'Global Chat',
        href: '/chat',
        icon: 'chat',
        match: (url) => url.startsWith('/chat'),
        showInBottom: true,
    },
    {
        label: 'Tracker',
        labelBn: 'স্টাডি ট্র্যাকার',
        href: '/tracker',
        icon: 'timer',
        match: (url) => url.startsWith('/tracker'),
        showInBottom: true,
    },
    {
        label: 'Leaderboard',
        labelBn: 'লিডারবোর্ড',
        href: '/leaderboard',
        icon: 'leaderboard',
        match: (url) => url.startsWith('/leaderboard'),
        showInBottom: false,
        showInNavRail: false,
    },
    {
        label: 'Blogs',
        href: '/blogs',
        icon: 'menu_book',
        match: (url) => url.startsWith('/blogs'),
        showInBottom: false,
    },
    {
        label: 'HSCStack AI',
        labelBn: 'HSCStack AI',
        href: '/ai',
        icon: 'smart_toy',
        match: (url) => url.startsWith('/ai'),
        showInBottom: false,
    },
    {
        label: 'Donate',
        labelBn: 'ডোনেট করুন',
        href: '/donate',
        icon: 'volunteer_activism',
        match: (url) => url.startsWith('/donate'),
        showInBottom: false,
    },
];

export const overflowNavItems: NavItem[] = [
    {
        label: 'Platform Guide',
        labelBn: 'প্ল্যাটফর্ম নির্দেশিকা',
        href: '/guide',
        icon: 'menu_book',
        match: (url) => url.startsWith('/guide'),
        showInNavRail: false,
    },
    {
        label: 'Support Center',
        labelBn: 'সাপোর্ট সেন্টার',
        href: '/support',
        icon: 'help',
        match: (url) => url.startsWith('/support'),
        showInNavRail: false,
    },
];

export const allNavItems: NavItem[] = [...primaryNavItems, ...overflowNavItems];
