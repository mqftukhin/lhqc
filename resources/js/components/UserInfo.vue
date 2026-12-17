<script setup lang="ts">
import { computed } from 'vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/composables/useInitials';
import type { Team, User } from '@/types';

type Props = {
    user?: User | null;
    showEmail?: boolean;
    team?: Team | null;
};

const props = withDefaults(defineProps<Props>(), {
    user: null,
    showEmail: false,
    team: null,
});

const { getInitials } = useInitials();

const showAvatar = computed(
    () => !!props.user?.avatar && props.user.avatar !== '',
);

const userName = computed(() => props.user?.name ?? 'Guest');

const userEmail = computed(() => props.user?.email ?? '');
</script>

<template>
    <Avatar class="h-8 w-8 overflow-hidden rounded-lg">
        <AvatarImage
            v-if="showAvatar"
            :src="user!.avatar!"
            :alt="userName"
        />

        <AvatarFallback class="rounded-lg text-black dark:text-white">
            {{ getInitials(userName) }}
        </AvatarFallback>
    </Avatar>

    <div class="grid flex-1 text-left text-sm leading-tight">
        <span class="truncate font-medium">
            {{ userName }}
        </span>

        <span
            v-if="team"
            class="truncate text-xs text-muted-foreground"
        >
            {{ team.name }}
        </span>

        <span
            v-else-if="showEmail && userEmail"
            class="truncate text-xs text-muted-foreground"
        >
            {{ userEmail }}
        </span>
    </div>
</template>