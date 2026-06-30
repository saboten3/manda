<script setup lang="ts">
type Project = {
  id: number;
  title: string;
  description: string;
  industry?: { name: string };
  area?: { name: string };
  company?: { name: string };
  sales_amount: number;
  profit_amount: number;
  asking_price: number;
  employee_count: number;
  transfer_reason?: string;
};

type Document = {
  id: number;
  title: string;
  description?: string | null;
  filename: string;
  mime_type?: string | null;
  file_size: number;
  visibility: string;
  is_public: boolean;
  created_at: string;
};

const route = useRoute();
const config = useRuntimeConfig();
const { request } = useApi();
const { data: response } = await useAsyncData(`project-${route.params.id}`, () =>
  request<{ data: Project }>(`/projects/${route.params.id}`),
);

useSeoMeta({
  title: () => response.value?.data ? `${response.value.data.title} | M&A 案件情報` : '案件詳細 | M&A 案件情報',
  description: () => response.value?.data?.description?.slice(0, 120) || 'M&A案件の詳細情報です。',
  ogTitle: () => response.value?.data?.title || 'M&A 案件情報',
  ogDescription: () => response.value?.data?.description?.slice(0, 120) || 'M&A案件の詳細情報です。',
});

const inquiry = reactive({
  name: '',
  email: '',
  phone: '',
  message: '',
});
const sent = ref(false);
const errorMessage = ref('');
const favoriteMessage = ref('');
const favorited = ref(false);
const documents = ref<Document[]>([]);
const docRequest = reactive({
  name: '',
  email: '',
  phone: '',
  company_name: '',
  message: '',
  project_document_id: null as number | null,
});
const docRequestSent = ref(false);
const docRequestError = ref('');

const formatYen = (value: number) => new Intl.NumberFormat('ja-JP', { style: 'currency', currency: 'JPY' }).format(value);
const formatBytes = (bytes: number) => {
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
  return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
};

const submitInquiry = async () => {
  errorMessage.value = '';
  sent.value = false;

  try {
    await request('/inquiries', {
      method: 'POST',
      body: {
        project_id: Number(route.params.id),
        ...inquiry,
      },
    });
    sent.value = true;
    Object.assign(inquiry, { name: '', email: '', phone: '', message: '' });
  } catch {
    errorMessage.value = '問い合わせ送信に失敗しました。入力内容を確認してください。';
  }
};

const loadFavorite = async () => {
  const token = import.meta.client ? (localStorage.getItem('api_token') || '') : '';
  if (!token) {
    favorited.value = false;
    return;
  }
  try {
    const result = await request<{ favorited: boolean }>(`/favorites/project/${route.params.id}`, { token });
    favorited.value = result.favorited;
  } catch {
    favorited.value = false;
  }
};

const toggleFavorite = async () => {
  favoriteMessage.value = '';
  const token = localStorage.getItem('api_token') || '';
  if (!token) {
    favoriteMessage.value = 'お気に入り登録にはログインが必要です。';
    return;
  }

  try {
    if (favorited.value) {
      await request(`/favorites/project/${route.params.id}`, { method: 'DELETE', token });
      favorited.value = false;
      favoriteMessage.value = 'お気に入りを解除しました。';
    } else {
      await request('/favorites', {
        method: 'POST',
        token,
        body: { project_id: Number(route.params.id) },
      });
      favorited.value = true;
      favoriteMessage.value = 'お気に入りに追加しました。';
    }
  } catch {
    favoriteMessage.value = 'お気に入りの更新に失敗しました。';
  }
};

const loadDocuments = async () => {
  try {
    const token = import.meta.client ? (localStorage.getItem('api_token') || '') : '';
    const result = await request<{ data: Document[] }>(`/projects/${route.params.id}/documents`, token ? { token } : {});
    documents.value = result.data;
  } catch {
    documents.value = [];
  }
};

const downloadDocument = async (doc: Document) => {
  const token = localStorage.getItem('api_token') || '';
  if (!token) {
    docRequestError.value = 'ダウンロードにはログインが必要です。';
    return;
  }
  const url = `${config.public.apiBase}/documents/${doc.id}/download`;
  const res = await fetch(url, { headers: { Authorization: `Bearer ${token}` } });
  if (!res.ok) {
    docRequestError.value = res.status === 403 ? '資料請求が承認されていません。' : 'ダウンロードに失敗しました。';
    return;
  }
  const blob = await res.blob();
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = doc.filename;
  link.click();
  URL.revokeObjectURL(link.href);
};

const submitDocumentRequest = async () => {
  docRequestError.value = '';
  docRequestSent.value = false;
  const token = import.meta.client ? (localStorage.getItem('api_token') || '') : '';
  try {
    await request('/document-requests', {
      method: 'POST',
      token: token || undefined,
      body: {
        project_id: Number(route.params.id),
        project_document_id: docRequest.project_document_id || null,
        name: docRequest.name,
        email: docRequest.email,
        phone: docRequest.phone || null,
        company_name: docRequest.company_name || null,
        message: docRequest.message || null,
      },
    });
    docRequestSent.value = true;
    Object.assign(docRequest, { name: '', email: '', phone: '', company_name: '', message: '', project_document_id: null });
  } catch {
    docRequestError.value = '資料請求の送信に失敗しました。入力内容を確認してください。';
  }
};

onMounted(async () => {
  await Promise.all([loadFavorite(), loadDocuments()]);
});
</script>

<template>
  <main v-if="response?.data">
    <NuxtLink to="/projects" class="back-link">案件一覧へ戻る</NuxtLink>
    <section class="detail-layout">
      <article class="detail">
        <h1>{{ response.data.title }}</h1>
        <button type="button" class="favorite-button" :class="{ active: favorited }" @click="toggleFavorite">
          {{ favorited ? '★ お気に入り解除' : '☆ お気に入りに追加' }}
        </button>
        <p v-if="favoriteMessage" class="notice">{{ favoriteMessage }}</p>
        <div class="tags">
          <span>{{ response.data.industry?.name }}</span>
          <span>{{ response.data.area?.name }}</span>
        </div>
        <p>{{ response.data.description }}</p>
        <dl>
          <div><dt>売上</dt><dd>{{ formatYen(response.data.sales_amount) }}</dd></div>
          <div><dt>営業利益</dt><dd>{{ formatYen(response.data.profit_amount) }}</dd></div>
          <div><dt>譲渡希望価格</dt><dd>{{ formatYen(response.data.asking_price) }}</dd></div>
          <div><dt>従業員数</dt><dd>{{ response.data.employee_count }}名</dd></div>
          <div><dt>譲渡理由</dt><dd>{{ response.data.transfer_reason || '非公開' }}</dd></div>
        </dl>

        <section class="documents">
          <h2>関連資料</h2>
          <p v-if="documents.length === 0" class="empty">資料はまだ登録されていません。</p>
          <article v-for="doc in documents" :key="doc.id" class="doc-item">
            <div>
              <strong>{{ doc.title }}</strong>
              <span class="visibility" :class="{ public: doc.is_public }">
                {{ doc.is_public ? '公開' : '要請求' }}
              </span>
            </div>
            <p v-if="doc.description" class="doc-desc">{{ doc.description }}</p>
            <div class="doc-meta">
              <span>{{ doc.filename }}</span>
              <span>{{ formatBytes(doc.file_size) }}</span>
              <button type="button" @click="downloadDocument(doc)">ダウンロード</button>
            </div>
          </article>
        </section>
      </article>

      <aside class="side">
        <section class="inquiry-card">
          <h2>問い合わせ</h2>
          <form @submit.prevent="submitInquiry">
            <input v-model="inquiry.name" required placeholder="氏名" />
            <input v-model="inquiry.email" required type="email" placeholder="メールアドレス" />
            <input v-model="inquiry.phone" placeholder="電話番号" />
            <textarea v-model="inquiry.message" required rows="5" placeholder="問い合わせ内容" />
            <button type="submit">送信</button>
          </form>
          <p v-if="sent" class="success">問い合わせを送信しました。</p>
          <p v-if="errorMessage" class="error">{{ errorMessage }}</p>
        </section>

        <section class="inquiry-card">
          <h2>資料請求</h2>
          <form @submit.prevent="submitDocumentRequest">
            <select v-model.number="docRequest.project_document_id">
              <option :value="null">案件全体の資料を希望</option>
              <option v-for="doc in documents.filter(d => !d.is_public)" :key="doc.id" :value="doc.id">
                {{ doc.title }}
              </option>
            </select>
            <input v-model="docRequest.name" required placeholder="氏名" />
            <input v-model="docRequest.email" required type="email" placeholder="メールアドレス" />
            <input v-model="docRequest.phone" placeholder="電話番号" />
            <input v-model="docRequest.company_name" placeholder="会社名" />
            <textarea v-model="docRequest.message" rows="4" placeholder="ご質問・利用目的（任意）" />
            <button type="submit">資料請求</button>
          </form>
          <p v-if="docRequestSent" class="success">資料請求を送信しました。承認後にダウンロード可能になります。</p>
          <p v-if="docRequestError" class="error">{{ docRequestError }}</p>
        </section>
      </aside>
    </section>
  </main>
</template>

<style scoped>
.back-link {
  display: inline-block;
  margin-bottom: 16px;
  color: #2563eb;
}

.detail-layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 360px;
  gap: 24px;
  align-items: start;
}

.detail,
.inquiry-card {
  padding: 24px;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
}

.side {
  display: grid;
  gap: 16px;
}

h1 { margin-top: 0; font-size: 30px; }
h2 { margin-top: 0; font-size: 20px; }

.tags { display: flex; gap: 8px; margin-bottom: 18px; }
.tags span { padding: 4px 10px; background: #eef2ff; border-radius: 999px; font-size: 13px; }

dl { display: grid; gap: 12px; margin: 24px 0; }
dl div { display: flex; justify-content: space-between; gap: 16px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9; }
dt { color: #64748b; }
dd { margin: 0; font-weight: 700; }

form { display: grid; gap: 12px; }
input, textarea, select, button {
  width: 100%; box-sizing: border-box;
  border: 1px solid #d1d5db; border-radius: 6px; padding: 10px 12px;
  background: #ffffff; font: inherit;
}
button {
  color: #ffffff; background: #2563eb; border-color: #2563eb; cursor: pointer;
}

.favorite-button {
  width: auto; margin-bottom: 12px;
  color: #1f2937; background: #ffffff; border-color: #d1d5db;
}
.favorite-button.active { color: #ffffff; background: #f59e0b; border-color: #f59e0b; }

.documents { margin-top: 24px; padding-top: 24px; border-top: 1px solid #f1f5f9; }
.empty { color: #94a3b8; }
.doc-item {
  display: grid; gap: 6px; padding: 14px; margin-bottom: 12px;
  background: #f8fafc; border-radius: 6px;
}
.doc-item div:first-child {
  display: flex; align-items: center; justify-content: space-between; gap: 8px;
}
.doc-desc { margin: 0; font-size: 13px; color: #475569; }
.doc-meta { display: flex; align-items: center; gap: 10px; font-size: 13px; color: #64748b; }
.doc-meta button { width: auto; margin-left: auto; padding: 6px 12px; font-size: 13px; }
.visibility { padding: 2px 8px; background: #fee2e2; color: #991b1b; border-radius: 999px; font-size: 12px; }
.visibility.public { background: #dcfce7; color: #166534; }

.success { color: #047857; }
.notice { color: #1d4ed8; }
.error { color: #b91c1c; }

@media (max-width: 860px) {
  .detail-layout { grid-template-columns: 1fr; }
}
</style>
