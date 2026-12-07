<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Button } from '@/Components/ui/button';
import { Field, FieldError, FieldGroup, FieldLabel } from '@/Components/ui/field';
import { Input } from '@/Components/ui/input';
import type { AddressDraft } from '@/types/checkout';

const props = defineProps<{
    submitUrl: string;
    draft?: AddressDraft | null;
}>();

const emit = defineEmits<{
    cancel: [];
}>();

const form = useForm<AddressDraft>({
    line_1: props.draft?.line_1 ?? '',
    line_2: props.draft?.line_2 ?? '',
    city: props.draft?.city ?? '',
    state: props.draft?.state ?? '',
    country: props.draft?.country ?? '',
    zip_code: props.draft?.zip_code ?? '',
});

function submit(): void {
    form.post(props.submitUrl, {
        preserveScroll: true,
        preserveState: 'errors',
    });
}

const fields: { key: keyof AddressDraft; label: string; autocomplete: string; optional?: boolean }[] = [
    { key: 'line_1', label: 'Address line 1', autocomplete: 'address-line1' },
    { key: 'line_2', label: 'Address line 2', autocomplete: 'address-line2', optional: true },
    { key: 'city', label: 'City', autocomplete: 'address-level2' },
    { key: 'state', label: 'State', autocomplete: 'address-level1' },
    { key: 'country', label: 'Country', autocomplete: 'country-name' },
    { key: 'zip_code', label: 'ZIP code', autocomplete: 'postal-code', optional: true },
];
</script>

<template>
    <form class="space-y-6" @submit.prevent="submit">
        <FieldGroup>
            <Field v-for="field in fields" :key="field.key" :data-invalid="!!form.errors[field.key]">
                <FieldLabel :for="`address_${field.key}`">
                    {{ field.label }}
                    <span v-if="field.optional" class="font-normal text-muted-foreground">(optional)</span>
                </FieldLabel>
                <Input
                    :id="`address_${field.key}`"
                    v-model="form[field.key]"
                    type="text"
                    :autocomplete="field.autocomplete"
                    :required="!field.optional"
                    :aria-invalid="!!form.errors[field.key]"
                />
                <FieldError :errors="[form.errors[field.key]]" />
            </Field>
        </FieldGroup>

        <div class="flex items-center justify-end gap-3">
            <Button type="button" variant="outline" :disabled="form.processing" @click="emit('cancel')">
                Cancel
            </Button>
            <Button type="submit" :disabled="form.processing">Save address</Button>
        </div>
    </form>
</template>
