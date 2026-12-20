<script setup lang="ts">
import type { DateValue } from '@internationalized/date';
import type { HTMLAttributes } from 'vue';
import { getLocalTimeZone, parseDate, today } from '@internationalized/date';
import { CalendarDaysIcon, ChevronLeftIcon, ChevronRightIcon } from '@lucide/vue';
import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import {
    CalendarCell,
    CalendarCellTrigger,
    CalendarGrid,
    CalendarGridBody,
    CalendarGridHead,
    CalendarGridRow,
    CalendarHeadCell,
    CalendarHeader,
    CalendarHeading,
    CalendarNext,
    CalendarPrev,
    CalendarRoot,
    PopoverContent,
    PopoverPortal,
    PopoverRoot,
    PopoverTrigger,
} from 'reka-ui';
import Button from '@/components/ui/button/Button.vue';
import { cn } from 'cn';
import type { AppPageProps } from '@/types';

defineOptions({ inheritAttrs: false });

const props = withDefaults(
    defineProps<{
        disabled?: boolean;
        invalid?: boolean;
        id?: string;
        name?: string;
        min?: string;
        max?: string;
        required?: boolean;
        placeholder?: string;
        class?: HTMLAttributes['class'];
    }>(),
    {
        disabled: false,
        invalid: false,
        required: false,
    },
);

const model = defineModel<string | number | null>({ default: '' });
const page = usePage<AppPageProps>();
const isOpen = ref(false);
const locale = computed(() => (page.props.locale === 'bn' ? 'bn-BD' : 'en-GB'));
const isBangla = computed(() => page.props.locale === 'bn');

function toDateValue(value: unknown): DateValue | undefined {
    if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) {
        return undefined;
    }

    const date = new Date(`${value}T00:00:00.000Z`);

    if (Number.isNaN(date.getTime()) || date.toISOString().slice(0, 10) !== value) {
        return undefined;
    }

    return parseDate(value);
}

const selectedDate = computed<DateValue | undefined>({
    get: () => toDateValue(model.value),
    set: (value) => {
        model.value = value?.toString() ?? '';

        if (value) {
            isOpen.value = false;
        }
    },
});
const minDate = computed(() => toDateValue(props.min));
const maxDate = computed(() => toDateValue(props.max));
const defaultPlaceholder = computed(
    () => selectedDate.value ?? minDate.value ?? maxDate.value ?? today(getLocalTimeZone()),
);
const emptyLabel = computed(
    () => props.placeholder ?? (isBangla.value ? 'তারিখ নির্বাচন করুন' : 'Select a date'),
);
const previousMonthLabel = computed(() => (isBangla.value ? 'আগের মাস' : 'Previous month'));
const nextMonthLabel = computed(() => (isBangla.value ? 'পরের মাস' : 'Next month'));
const calendarLabel = computed(() => (isBangla.value ? 'তারিখ নির্বাচন' : 'Choose a date'));
const selectedLabel = computed(() => {
    const value = selectedDate.value?.toString();

    if (!value) {
        return emptyLabel.value;
    }

    const [year, month, day] = value.split('-').map(Number);
    const date = new Date(Date.UTC(year ?? 0, (month ?? 1) - 1, day ?? 1));

    return new Intl.DateTimeFormat(locale.value, {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        timeZone: 'UTC',
    }).format(date);
});
</script>

<template>
    <div class="w-full min-w-0">
        <PopoverRoot v-model:open="isOpen">
            <PopoverTrigger as-child>
                <Button
                    v-bind="$attrs"
                    :id="id"
                    type="button"
                    variant="outline"
                    :disabled="disabled"
                    :aria-invalid="invalid ? 'true' : undefined"
                    :aria-required="required ? 'true' : undefined"
                    :class="
                        cn(
                            'w-full justify-start gap-2 text-left font-normal',
                            !selectedDate && 'text-muted-foreground',
                            props.class,
                        )
                    "
                >
                    <CalendarDaysIcon class="size-4" aria-hidden="true" />
                    <span class="truncate">{{ selectedLabel }}</span>
                </Button>
            </PopoverTrigger>
            <PopoverPortal>
                <PopoverContent
                    align="start"
                    :side-offset="4"
                    :aria-label="calendarLabel"
                    class="data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 z-50 w-auto rounded-lg border border-border bg-popover p-0 text-popover-foreground shadow-md outline-none"
                >
                    <CalendarRoot
                        v-model="selectedDate"
                        :default-placeholder="defaultPlaceholder"
                        :min-value="minDate"
                        :max-value="maxDate"
                        :locale="locale"
                        :fixed-weeks="true"
                        :initial-focus="true"
                        :calendar-label="calendarLabel"
                        class="p-3"
                        v-slot="{ grid, weekDays }"
                    >
                        <CalendarHeader class="relative flex w-full items-center justify-between">
                            <CalendarPrev
                                type="button"
                                :aria-label="previousMonthLabel"
                                class="inline-flex size-7 items-center justify-center rounded-md border border-border bg-transparent p-0 text-foreground opacity-70 transition-opacity hover:bg-accent hover:opacity-100"
                            >
                                <ChevronLeftIcon class="size-4" aria-hidden="true" />
                            </CalendarPrev>
                            <CalendarHeading class="text-sm font-medium" />
                            <CalendarNext
                                type="button"
                                :aria-label="nextMonthLabel"
                                class="inline-flex size-7 items-center justify-center rounded-md border border-border bg-transparent p-0 text-foreground opacity-70 transition-opacity hover:bg-accent hover:opacity-100"
                            >
                                <ChevronRightIcon class="size-4" aria-hidden="true" />
                            </CalendarNext>
                        </CalendarHeader>

                        <div v-for="month in grid" :key="month.value.toString()" class="mt-4 w-full">
                            <CalendarGrid class="w-full border-collapse space-y-1">
                                <CalendarGridHead>
                                    <CalendarGridRow class="flex">
                                        <CalendarHeadCell
                                            v-for="day in weekDays"
                                            :key="day"
                                            class="w-8 rounded-md text-center text-[0.8rem] font-normal text-muted-foreground"
                                        >
                                            {{ day }}
                                        </CalendarHeadCell>
                                    </CalendarGridRow>
                                </CalendarGridHead>
                                <CalendarGridBody>
                                    <CalendarGridRow
                                        v-for="(week, weekIndex) in month.rows"
                                        :key="weekIndex"
                                        class="mt-2 flex w-full"
                                    >
                                        <CalendarCell
                                            v-for="day in week"
                                            :key="day.toString()"
                                            :date="day"
                                            class="relative p-0 text-center text-sm focus-within:relative focus-within:z-20"
                                        >
                                            <CalendarCellTrigger
                                                :day="day"
                                                :month="month.value"
                                                class="inline-flex size-8 items-center justify-center rounded-md p-0 font-normal transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring data-[selected]:bg-primary data-[selected]:text-primary-foreground data-[selected]:hover:bg-primary data-[selected]:hover:text-primary-foreground data-[today]:bg-accent data-[today]:text-accent-foreground data-[outside-view]:text-muted-foreground data-[disabled]:pointer-events-none data-[disabled]:opacity-40"
                                            />
                                        </CalendarCell>
                                    </CalendarGridRow>
                                </CalendarGridBody>
                            </CalendarGrid>
                        </div>
                    </CalendarRoot>
                </PopoverContent>
            </PopoverPortal>
        </PopoverRoot>
        <input v-if="name" type="hidden" :name="name" :value="model ?? ''" />
    </div>
</template>
