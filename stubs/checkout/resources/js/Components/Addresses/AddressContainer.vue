<script setup lang="ts">
import { BookUser, MapPinPlus } from '@lucide/vue';
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Button } from '@/Components/ui/button';
import AddressForm from '@/Components/Addresses/AddressForm.vue';
import AddressList from '@/Components/Addresses/AddressList.vue';
import AddressMap from '@/Components/Addresses/AddressMap.vue';
import AddressTabs from '@/Components/Addresses/AddressTabs.vue';
import { googleMapsEnabled } from '@/composables/useGoogleMaps';
import type { AddressDraft, AddressTab, CheckoutAddress, Key } from '@/types/checkout';

const props = defineProps<{
    addresses: CheckoutAddress[];
    selectedId: Key | null;
    storeUrl: string;
    selectUrl: string;
    error?: string;
}>();

const emit = defineEmits<{
    selected: [];
}>();

const tab = ref(0);
const draft = ref<AddressDraft | null>(null);
const manual = ref(false);
const selecting = ref(false);

const tabs = computed<AddressTab[]>(() => [
    { label: 'Saved addresses', icon: BookUser },
    { label: googleMapsEnabled ? 'Map' : 'New address', icon: MapPinPlus },
]);

const showForm = computed(() => !googleMapsEnabled || manual.value || draft.value !== null);

function select(id: Key): void {
    if (id === props.selectedId) {
        emit('selected');

        return;
    }

    router.patch(
        props.selectUrl,
        { address_id: id },
        {
            preserveScroll: true,
            preserveState: 'errors',
            onStart: () => (selecting.value = true),
            onFinish: () => (selecting.value = false),
        },
    );
}

function reset(): void {
    draft.value = null;
    manual.value = false;
    tab.value = 0;
}
</script>

<template>
    <div class="space-y-6">
        <AddressTabs v-model="tab" :tabs="tabs" />

        <div v-if="tab === 0" class="space-y-6">
            <AddressList :addresses="addresses" :selected-id="selectedId" :disabled="selecting" @select="select" />
            <p v-if="error" class="text-sm text-destructive">{{ error }}</p>
            <div class="flex flex-wrap gap-3">
                <Button v-if="selectedId !== null" type="button" @click="emit('selected')">Continue</Button>
                <Button type="button" variant="outline" @click="tab = 1">Add a new address</Button>
            </div>
        </div>

        <template v-else>
            <AddressForm v-if="showForm" :submit-url="storeUrl" :draft="draft" @cancel="reset" />
            <AddressMap v-else @verify="(value) => (draft = value)" @manual="manual = true" />
        </template>
    </div>
</template>
