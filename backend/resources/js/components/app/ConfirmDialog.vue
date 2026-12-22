<script setup lang="ts">
import AlertDialog from '@/components/ui/alert-dialog/AlertDialog.vue';
import AlertDialogCancel from '@/components/ui/alert-dialog/AlertDialogCancel.vue';
import AlertDialogContent from '@/components/ui/alert-dialog/AlertDialogContent.vue';
import AlertDialogDescription from '@/components/ui/alert-dialog/AlertDialogDescription.vue';
import AlertDialogFooter from '@/components/ui/alert-dialog/AlertDialogFooter.vue';
import AlertDialogHeader from '@/components/ui/alert-dialog/AlertDialogHeader.vue';
import AlertDialogTitle from '@/components/ui/alert-dialog/AlertDialogTitle.vue';
import Button from '@/components/ui/button/Button.vue';

const props = withDefaults(
    defineProps<{
        show: boolean;
        title: string;
        message: string;
        confirmLabel?: string;
        cancelLabel?: string;
        processing?: boolean;
        destructive?: boolean;
    }>(),
    {
        confirmLabel: 'Confirm',
        cancelLabel: 'Cancel',
        processing: false,
        destructive: false,
    },
);

const emit = defineEmits<{
    confirm: [];
    cancel: [];
}>();

function handleOpenChange(open: boolean): void {
    if (open) {
        return;
    }

    if (!props.processing && props.show) {
        emit('cancel');
    }
}

function confirm(): void {
    if (props.processing) {
        return;
    }

    emit('confirm');
}
</script>

<template>
    <AlertDialog :open="show" @update:open="handleOpenChange">
        <AlertDialogContent class="max-w-md rounded-xl border border-border bg-card p-6 shadow-lg">
            <AlertDialogHeader>
                <AlertDialogTitle>{{ title }}</AlertDialogTitle>
                <AlertDialogDescription>{{ message }}</AlertDialogDescription>
            </AlertDialogHeader>

            <AlertDialogFooter>
                <AlertDialogCancel :disabled="processing">
                    {{ cancelLabel }}
                </AlertDialogCancel>
                <Button
                    type="button"
                    :disabled="processing"
                    :variant="destructive ? 'destructive' : 'default'"
                    @click="confirm"
                >
                    {{ confirmLabel }}
                </Button>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
