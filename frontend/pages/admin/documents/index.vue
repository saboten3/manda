<script setup lang="ts">
type Doc = {
  id: number;
  project_id: number;
  title: string;
  description?: string | null;
  filename: string;
  file_size: number;
  visibility: string;
  is_public: boolean;
  uploaded_by?: { id: number; name: string };
  created_at: string;
};

type Project = { id: number; title: string };

const { request } = useApi();
const config = useRuntimeConfig();
const token = ref('');
const projects = ref<Project[]>([]);
const selectedProjectId = ref<number | null>(null);
const documents = ref<Doc[]>([]);
const message = ref('');
const errorMessage = ref('');

const form = reactive({
  title: '',
  description: '',
  visibility: 'restricted',
  file: null as File | null,
});

const formatBytes = (bytes: number) => {
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
  return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
};

const loadProjects = async () => {
  if (!token.value) return;
  const result = await request<{ data: Project[] }>('/admin/projects', { token: token.value });
  projects.value = result.data;
  if (!selectedProjectId.value && projects.value[0]) {
    selectedProjectId.value = projects.value[0].id;
  }
};

const loadDocuments = async () => {
  errorMessage.value = '';
  if (!token.value || !selectedProjectId.value) {
    documents.value = [];
    return;
  }
  try {
    const result = await request<{ data: Doc[] }>(`/admin/projects/${selectedProjectId.value}/documents`, {
      token: token.value,
    });
    documents.value = result.data;
  } catch {
    errorMessage.value = '資料一覧を取得できませんでした。';
  }
};

const onFileChange = (event: Event) => {
  const target = event.target as HTMLInputElement;
  form.file = target.files?.[0] ?? null;
};

const upload = async () => {
  message.value = '';
  errorMessage.value = '';
  if (!form.file || !selectedProjectId.value) {
    errorMessage.value = 'ファイルと案件を選択してください。';
    return;
  }
  const data = new FormData();
  data.append('title', form.title);
  data.append('description', form.description);
  data.append('visibility', form.visibility);
  data.append('file', form.file);

  try {
    const res = await fetch(`${config.public.apiBase}/admin/projects/${selectedProjectId.value}/documents`, {
      method: 'POST',
      headers: { Authorization: `Bearer ${token.value}`, Accept: 'application/json' },
      body: data,
    });
    if (!res.ok) {
      const err = await res.json().catch(() => ({}));
      errorMessage.value = err.message || `アップロードに失敗しました (${res.status})。`;
      return;
    }
    message.value = '資料をアップロードしました。';
    Object.assign(form, { title: '', description: '', visibility: 'restricted', file: null });
    const fileInput = document.querySelector<HTMLInputElement>('input[type=file]');
    if (fileInput) fileInput.value = '';
    await loadDocuments();
  } catch {
    errorMessage.value = 'アップロードでエラーが発生しました。';
  }
};

const destroy = async (doc: Doc) => {
  if (!confirm(`「${doc.title}」を削除しますか？`)) return;
  await request(`/admin/projects/${doc.project_id}/documents/${doc.id}`, {
    method: 'DELETE',
    token: token.value,
  });
  message.value = '資料を削除しました。';
  await loadDocuments();
};

const download = async (doc: Doc) => {
  const res = await fetch(`${config.public.apiBase}/admin/projects/${doc.project_id}/documents/${doc.id}/download`, {
    headers: { Authorization: `Bearer ${token.value}` },
  });
  if (!res.ok) {
    errorMessage.value = 'ダウンロードに失敗しました。';
    return;
  }
  const blob = await res.blob();
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = doc.filename;
  link.click();
  URL.revokeObjectURL(link.href);
};

onMounted(async () => {
  token.value = localStorage.getItem('api_token') || '';
  await loadProjects();
  await loadDocuments();
});

watch(selectedProjectId, () => loadDocuments());
</script>

<template>
  <main>
    <h1>資料管理</h1>
    <div class="toolbar">
      <input v-model="token" placeholder="管理者APIトークン" @change="localStorage.setItem('api_token', token)" />
      <select v-model.number="selectedProjectId">
        <option v-for="project in projects" :key="project.id" :value="project.id">{{ project.title }}</option>
      </select>
      <button type="button" @click="loadDocuments">再読み込み</button>
    </div>
    <p v-if="message" class="success">{{ message }}</p>
    <p v-if="errorMessage" class="error">{{ errorMessage }}</p>

    <section class="layout">
      <form class="panel" @submit.prevent="upload">
        <h2>資料アップロード</h2>
        <label>タイトル <input v-model="form.title" required maxlength="200" /></label>
        <label>説明 <textarea v-model="form.description" rows="3" /></label>
        <label>公開設定
          <select v-model="form.visibility">
            <option value="public">公開（誰でもダウンロード）</option>
            <option value="restricted">資料請求必須</option>
          </select>
        </label>
        <label>ファイル <input type="file" @change="onFileChange" required /></label>
        <small>※ pdf/doc/xls/ppt/zip/画像、最大 20MB</small>
        <button type="submit">アップロード</button>
      </form>

      <section class="list">
        <article v-for="doc in documents" :key="doc.id">
          <header>
            <strong>{{ doc.title }}</strong>
            <span class="badge" :class="{ public: doc.is_public }">{{ doc.is_public ? '公開' : '要請求' }}</span>
          </header>
          <p v-if="doc.description" class="desc">{{ doc.description }}</p>
          <div class="meta">
            <span>{{ doc.filename }}</span>
            <span>{{ formatBytes(doc.file_size) }}</span>
            <span>{{ doc.uploaded_by?.name || '-' }}</span>
          </div>
          <div class="actions">
            <button type="button" @click="download(doc)">ダウンロード</button>
            <button type="button" class="danger" @click="destroy(doc)">削除</button>
          </div>
        </article>
        <p v-if="documents.length === 0" class="empty">資料はまだありません。</p>
      </section>
    </section>
  </main>
</template>

<style scoped>
.toolbar { display: flex; gap: 8px; margin-bottom: 16px; }
.toolbar input { flex: 1; }
input, select, textarea, button {
  border: 1px solid #d1d5db; border-radius: 6px; padding: 9px 11px; font: inherit;
}
button { color: #fff; background: #2563eb; border-color: #2563eb; cursor: pointer; }
button.danger { background: #dc2626; border-color: #dc2626; }

.layout { display: grid; grid-template-columns: 360px minmax(0, 1fr); gap: 24px; align-items: start; }

.panel, .list article {
  display: grid; gap: 10px; padding: 18px;
  background: #fff; border: 1px solid #e5e7eb; border-radius: 8px;
}
.panel label { display: grid; gap: 4px; font-size: 13px; color: #475569; }
.list { display: grid; gap: 12px; }
.list article header { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.badge { padding: 2px 8px; background: #fee2e2; color: #991b1b; border-radius: 999px; font-size: 12px; }
.badge.public { background: #dcfce7; color: #166534; }
.desc { margin: 0; color: #475569; font-size: 13px; }
.meta { display: flex; gap: 12px; color: #64748b; font-size: 13px; }
.actions { display: flex; gap: 8px; }
.empty { color: #94a3b8; }
.success { color: #047857; }
.error { color: #b91c1c; }

@media (max-width: 900px) {
  .layout { grid-template-columns: 1fr; }
}
</style>
