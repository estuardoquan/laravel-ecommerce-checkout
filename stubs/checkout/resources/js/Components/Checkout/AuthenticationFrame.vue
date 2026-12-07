<script setup lang="ts">
import { onBeforeUnmount, onMounted } from 'vue';
import { Button } from '@/Components/ui/button';

/**
 * 3-D Secure challenge in an iframe. The challenge page posts
 * {"Status": "SUCCESS" | "FAILED", "AuthenticationId": "..."} (string or object)
 * to this window; messages from any other origin are ignored.
 */
const props = defineProps<{
    url: string;
}>();

const emit = defineEmits<{
    authenticated: [id: string];
    failed: [message: string];
}>();

const origin = new URL(props.url, window.location.href).origin;

function parse(data: unknown): { Status?: unknown; AuthenticationId?: unknown } | null {
    if (typeof data === 'object' && data !== null) return data;

    if (typeof data !== 'string') return null;

    try {
        const parsed: unknown = JSON.parse(data);

        return typeof parsed === 'object' && parsed !== null ? parsed : null;
    } catch {
        return null;
    }
}

function onMessage(event: MessageEvent): void {
    if (event.origin !== origin) return;

    const data = parse(event.data);

    if (!data) return;

    if (data.Status === 'SUCCESS' && typeof data.AuthenticationId === 'string' && data.AuthenticationId !== '') {
        emit('authenticated', data.AuthenticationId);
    } else if (data.Status === 'FAILED' || data.Status === 'SUCCESS') {
        emit('failed', '3-D Secure authentication failed. Please try again.');
    }
}

onMounted(() => window.addEventListener('message', onMessage));
onBeforeUnmount(() => window.removeEventListener('message', onMessage));
</script>

<template>
    <div class="fixed inset-0 z-50 flex flex-col bg-black/90" role="dialog" aria-modal="true" aria-label="3-D Secure">
        <div class="flex justify-end p-3">
            <Button type="button" variant="secondary" size="sm" @click="emit('failed', '3-D Secure authentication was cancelled.')">
                Cancel
            </Button>
        </div>
        <iframe :src="url" title="3-D Secure" class="w-full flex-1 border-0 bg-white" />
    </div>
</template>
