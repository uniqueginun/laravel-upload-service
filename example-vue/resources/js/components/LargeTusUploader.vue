<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import Uppy from '@uppy/core';
import Tus from '@uppy/tus';
import Dashboard from '@uppy/vue/dashboard';

import '@uppy/core/css/style.css';
import '@uppy/dashboard/css/style.css';

type UploadedAttachment = {
    uuid: string;
    app_code: string;
    module_code: string;
    attach_type: string;
    attach_id: string;
    original_filename: string;
    mime_type: string;
    size_bytes: number;
    checksum_sha256: string | null;
    status: string;
    upload_driver: string;
    tus_upload_key: string | null;
    client_upload_id: string | null;
    metadata: Record<string, unknown> | null;
};

const props = withDefaults(
    defineProps<{
        endpoint?: string;
        baseUrl?: string;

        appCode: string;
        appSecret: string;

        moduleCode: string;
        attachType: string;
        attachId: string | number;

        uploadedBy?: string | number | null;
        source?: string;

        maxFileSize?: number | null;
    }>(),
    {
        endpoint: 'http://localhost:8081/api/v1/tus',
        baseUrl: 'http://localhost:8081',
        source: 'vue-large-uploader',
        uploadedBy: null,
        maxFileSize: null,
    },
);

const emit = defineEmits<{
    uploaded: [attachment: UploadedAttachment];
    error: [error: unknown];
    progress: [progress: number];
}>();

const uppy = shallowRef<Uppy | null>(null);
const clientUploadId = ref<string>(crypto.randomUUID());
const attachment = ref<UploadedAttachment | null>(null);
const isResolvingAttachment = ref(false);
const uploadSessionId = ref<string | null>(null);

function getXsrfToken(): string | null {
    if (typeof document === 'undefined') {
        return null;
    }
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
    if (!match?.[1]) {
        return null;
    }
    return decodeURIComponent(match[1]);
}

function tusRequestHeaders(): Record<string, string> {
    const h: Record<string, string> = {
        'X-App-Code': props.appCode,
        'X-Upload-Service-Key': props.appSecret,
    };
    if (uploadSessionId.value) {
        h['X-Upload-Session-Id'] = uploadSessionId.value;
    }
    return h;
}

function createUppy() {
    const instance = new Uppy({
        autoProceed: false,
        allowMultipleUploadBatches: false,
        restrictions: {
            maxNumberOfFiles: 1,
            minNumberOfFiles: 1,
            maxFileSize: props.maxFileSize ?? undefined,
        },
    });

    instance.setMeta({
        module_code: props.moduleCode,
        attach_type: props.attachType,
        attach_id: String(props.attachId),
        client_upload_id: clientUploadId.value,
        uploaded_by: props.uploadedBy ? String(props.uploadedBy) : '',
        source: props.source,
    });

    instance.use(Tus, {
        endpoint: '/api/upload/tus',
        chunkSize: 5 * 1024 * 1024,
        retryDelays: [0, 1000, 3000, 5000, 10000],
        removeFingerprintOnSuccess: true,
        headers: tusRequestHeaders,
    });

    instance.on('file-added', () => {
        // New upload attempt gets a new client ID.
        clientUploadId.value = crypto.randomUUID();

        instance.setMeta({
            module_code: props.moduleCode,
            attach_type: props.attachType,
            attach_id: String(props.attachId),
            client_upload_id: clientUploadId.value,
            uploaded_by: props.uploadedBy ? String(props.uploadedBy) : '',
            source: props.source,
        });
    });

    instance.on('progress', (progress) => {
        emit('progress', progress);
    });

    instance.on('upload-success', async (_file, response) => {
        try {
            isResolvingAttachment.value = true;

            const uploadUrl = response?.uploadURL || '';
            const uploadKey = extractUploadKey(uploadUrl);

            let resolved: UploadedAttachment | null = null;

            if (uploadKey) {
                resolved = await fetchAttachmentByUploadKey(uploadKey);
            }

            if (!resolved) {
                resolved = await fetchAttachmentByClientUploadId(
                    clientUploadId.value,
                );
            }

            if (resolved) {
                attachment.value = resolved;
                emit('uploaded', resolved);
            }
        } catch (error) {
            emit('error', error);
        } finally {
            isResolvingAttachment.value = false;
        }
    });

    instance.on('error', (error) => {
        emit('error', error);
    });

    return instance;
}

async function fetchAttachmentByUploadKey(uploadKey: string): Promise<UploadedAttachment | null> {
  const response = await fetch(`/api/upload/tus-uploads/${encodeURIComponent(uploadKey)}/attachment`, {
    method: 'GET',
    headers: {
      Accept: 'application/json',
    },
  })

  if (!response.ok) {
    return null
  }

  const json = await response.json()

  return json?.data ?? null
}

async function fetchAttachmentByClientUploadId(id: string): Promise<UploadedAttachment | null> {
  const response = await fetch(`/api/upload/tus-client-uploads/${encodeURIComponent(id)}/attachment`, {
    method: 'GET',
    headers: {
      Accept: 'application/json',
    },
  })

  if (!response.ok) {
    return null
  }

  const json = await response.json()

  return json?.data ?? null
}

function extractUploadKey(uploadUrl: string): string | null {
    if (!uploadUrl) {
        return null;
    }

    try {
        const url = new URL(uploadUrl);
        const parts = url.pathname.split('/').filter(Boolean);
        return parts.length ? parts[parts.length - 1] : null;
    } catch {
        const parts = uploadUrl.split('/').filter(Boolean);
        return parts.length ? parts[parts.length - 1] : null;
    }
}

function normalizeTusEndpoint(endpoint: string): string {
    return endpoint.endsWith('/') ? endpoint : `${endpoint}/`;
}

function pauseUpload() {
    uppy.value?.pauseAll();
}

function resumeUpload() {
    uppy.value?.resumeAll();
}

function cancelUpload() {
    uppy.value?.cancelAll();
}

async function fetchUploadSession(): Promise<string> {
    const xsrf = getXsrfToken();
    const response = await fetch('/upload/sessions', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            ...(xsrf ? { 'X-XSRF-TOKEN': xsrf } : {}),
        },
        body: JSON.stringify({
            module_code: props.moduleCode,
            attach_type: props.attachType,
        }),
    });

    if (!response.ok) {
        const body = await response.text();
        throw new Error(
            body || `Failed to create upload session (${response.status})`,
        );
    }

    const json: unknown = await response.json();
    const sessionId =
        typeof json === 'object' &&
        json !== null &&
        'session_id' in json &&
        typeof (json as { session_id: unknown }).session_id === 'string'
            ? (json as { session_id: string }).session_id
            : null;

    if (!sessionId) {
        throw new Error('Upload session response missing session_id');
    }

    uploadSessionId.value = sessionId;
    return sessionId;
}

onMounted(async () => {
    try {
        await fetchUploadSession();
        uppy.value = createUppy();
    } catch (error) {
        emit('error', error);
    }
});

onBeforeUnmount(() => {
    uppy.value?.destroy();
});
</script>

<template>
    <div class="large-uploader">
        <Dashboard
            v-if="uppy"
            :uppy="uppy"
            :props="{
                proudlyDisplayPoweredByUppy: false,
                height: 360,
                hideUploadButton: false,
                showProgressDetails: true,
                note: 'Upload one large file. You can pause and resume.',
            }"
        />

        <div class="large-uploader__actions">
            <button type="button" @click="pauseUpload">Pause</button>

            <button type="button" @click="resumeUpload">Resume</button>

            <button type="button" @click="cancelUpload">Cancel</button>
        </div>

        <p v-if="isResolvingAttachment">Finalizing upload...</p>

        <div v-if="attachment" class="large-uploader__result">
            <strong>Upload completed</strong>

            <pre>{{ attachment }}</pre>
        </div>
    </div>
</template>

<style scoped>
.large-uploader {
    width: 100%;
}

.large-uploader__actions {
    display: flex;
    gap: 8px;
    margin-top: 12px;
}

.large-uploader__actions button {
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 8px 12px;
    cursor: pointer;
    background: white;
}

.large-uploader__result {
    margin-top: 16px;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 8px;
    background: #fafafa;
}

.large-uploader__result pre {
    overflow: auto;
    white-space: pre-wrap;
}
</style>
