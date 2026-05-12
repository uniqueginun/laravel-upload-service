<script setup lang="ts">
import UploadController from '@/actions/App/Http/Controllers/UploadController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { upload } from '@/routes';
import { Form, Head, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import LargeTusUploader from '@/components/LargeTusUploader.vue';

type AttachType = { id: string; name: string };

const attachTypesByModule: Record<string, AttachType[]> = {
    vacations: [
        { id: 'medical_report', name: 'Medical report' },
        { id: 'schedule_report', name: 'Schedule report' },
        { id: 'vacation_request', name: 'Vacation request' },
    ],
    tickets: [
        { id: 'manager_approval', name: 'Manager approval' },
        { id: 'hr_approval', name: 'HR approval' },
        { id: 'incident_case', name: 'Incident case' },
    ],
};

const moduleCode = ref<'vacations' | 'tickets'>('vacations');

const attachTypeOptions = computed(
    () => attachTypesByModule[moduleCode.value] ?? [],
);

const page = usePage();
const userId = computed(() => page.props.auth.user?.id ?? '');

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Upload',
                href: upload(),
            },
        ],
    },
});

function handleUploaded(attachment: any) {
    console.log('Uploaded attachment:', attachment);
}

function handleError(error: unknown) {
    console.error('Upload error:', error);
}

const selectClass =
    'border-input h-9 w-full rounded-md border bg-transparent px-3 py-1 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30';
</script>

<template>
    <Head title="Upload" />

    <div class="mx-auto flex max-w-lg flex-col gap-6 p-4">
        <Heading
            variant="small"
            title="Attachments"
            description="Upload one or more files with module and link metadata."
        />

        <LargeTusUploader
            endpoint="/api/upload/tus"
            base-url=""
            app-code="vue_client"
            module-code="tickets"
            attach-type="ticket_request"
            attach-id="1001"
            uploaded-by="501"
            source="ticket-create-form"
            :max-file-size="1024 * 1024 * 1024"
            @uploaded="handleUploaded"
            @error="handleError"
        />

        <!-- <Form
            :action="UploadController.store.url()"
            method="post"
            class="space-y-6"
            #default="{ errors, processing }"
        >
            <input type="hidden" name="metadata[uploaded_by]" :value="userId" />
            <input type="hidden" name="metadata[source]" value="vue_example" />

            <div class="grid gap-2">
                <Label for="module_code">Module</Label>
                <select
                    id="module_code"
                    v-model="moduleCode"
                    name="module_code"
                    required
                    :class="selectClass"
                >
                    <option value="vacations">Vacations</option>
                    <option value="tickets">Tickets</option>
                </select>
                <InputError class="mt-2" :message="errors.module_code" />
            </div>

            <div class="grid gap-2">
                <Label for="attach_type">Attachment type</Label>
                <select
                    :key="moduleCode"
                    id="attach_type"
                    name="attach_type"
                    required
                    :class="selectClass"
                >
                    <option
                        v-for="opt in attachTypeOptions"
                        :key="opt.id"
                        :value="opt.id"
                    >
                        {{ opt.name }}
                    </option>
                </select>
                <InputError class="mt-2" :message="errors.attach_type" />
            </div>

            <div class="grid gap-2">
                <Label for="attach_id">Attach ID</Label>
                <Input
                    id="attach_id"
                    name="attach_id"
                    type="text"
                    required
                    autocomplete="off"
                    placeholder="Reference id"
                />
                <InputError class="mt-2" :message="errors.attach_id" />
            </div>

            <div class="grid gap-2">
                <Label for="attachment">Files</Label>
                <Input
                    id="attachment"
                    name="attachment"
                    type="file"
                    required
                />
                <InputError class="mt-2" :message="errors.attachment" />
            </div>

            <Button type="submit" :disabled="processing">
                {{ processing ? 'Uploading…' : 'Submit' }}
            </Button>
        </Form> -->
    </div>
</template>
