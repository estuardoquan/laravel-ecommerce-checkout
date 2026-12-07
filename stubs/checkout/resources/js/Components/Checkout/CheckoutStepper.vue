<script setup lang="ts">
import { Check } from '@lucide/vue';
import { Button } from '@/Components/ui/button';
import {
    Stepper,
    StepperDescription,
    StepperItem,
    StepperSeparator,
    StepperTitle,
    StepperTrigger,
} from '@/Components/ui/stepper';
import type { CheckoutStep } from '@/types/checkout';

defineProps<{
    steps: CheckoutStep[];
    /** Highest step the customer may open (1-based). */
    available: number;
}>();

const current = defineModel<number>({ required: true });
</script>

<template>
    <Stepper v-model="current" :linear="false" class="flex w-full items-start gap-2 p-6">
        <StepperItem
            v-for="(step, i) in steps"
            :key="step.title"
            v-slot="{ state }"
            :step="i + 1"
            :disabled="i + 1 > available"
            class="relative flex w-full flex-col items-center justify-center"
        >
            <StepperSeparator
                v-if="i < steps.length - 1"
                class="absolute top-5 right-[calc(-50%+10px)] left-[calc(50%+20px)] block h-0.5 shrink-0 rounded-full bg-muted group-data-[state=completed]:bg-primary"
            />

            <StepperTrigger as-child>
                <Button
                    :variant="state === 'completed' || state === 'active' ? 'default' : 'outline'"
                    size="icon"
                    class="z-10 shrink-0 rounded-full"
                    :class="[state === 'active' && 'ring-2 ring-ring ring-offset-2 ring-offset-background']"
                    :disabled="i + 1 > available"
                >
                    <Check v-if="state === 'completed'" class="size-5" />
                    <component :is="step.icon" v-else class="size-4" />
                </Button>
            </StepperTrigger>

            <div class="mt-5 flex flex-col items-center text-center">
                <StepperTitle
                    :class="[state === 'active' && 'text-primary']"
                    class="text-sm font-semibold transition lg:text-base"
                >
                    {{ step.title }}
                </StepperTitle>
                <StepperDescription
                    :class="[state === 'active' && 'text-primary']"
                    class="sr-only text-xs text-muted-foreground transition md:not-sr-only lg:text-sm"
                >
                    {{ step.description }}
                </StepperDescription>
            </div>
        </StepperItem>
    </Stepper>
</template>
