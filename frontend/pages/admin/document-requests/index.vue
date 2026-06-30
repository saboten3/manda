<script setup lang="ts">
type DocReq = {
  id: number;
  project_id: number;
  project_document_id?: number | null;
  name: string;
  email: string;
  phone?: string | null;
  company_name?: string | null;
  message?: string | null;
  status: string;
  approved_at?: string | null;
  admin_note?: string | null;
  project?: { id: number; title: string };
  document?: { id: number; title: string };
  approver?: { id: number; name: string };
  created_at: string;
};

const statusLabels: Record<string, string> = {
  pending: '保留',
  approved: '承認',
  rejected: '却下',
};

const { request } = useApi();
const token = ref('');
const requests = ref<{ data: DocReq[] } | null>(null);
const filterStatus = ref<string>('');
const message = ref('');
const errorMessage = ref('');
const adminNote = reactive<Record<number, string>>({});

const load = async () => {
  errorMessage.value = '';
  if (!token.value) {
    requests.value = { data: [] };
    return;
  }
  try {
    requests.value = await request<{ data: DocReq[] }>('/admin/document-requests', {
      token: token.value,
      query: { status: filterStatus.value || undefined },
    });
  } catch {
    errorMessage.value = '資料請求一覧を取得できませんでした。';
  }
};

const updateStatus = async (req: DocReq, status: string) => {
  message.value = '';
  try {
    await request(`/admin/document-requests/${req.id}/status`, {
      method: 'PATCH',
      token: token.value,
      body: {
        status,
        admin_note: adminNote[req.id] ?? req.admin_note ?? null,
      },
    });
    message.value = `資料請求 #${req.id} を「${statusLabels[status]}」にしました。`;
    await load();
  } catch {
    errorMessage.value = 'ステータス更新に失敗しました。';
  }
};

onMounted(async () => {
  token.value = localStorage.getItem('api_token') || '';
  await load();
});
</script>

<template>
  <main>
    <h1>資料請求管理</h1>
    <div class="toolbar">
      <input v-model="token" placeholder="管理者APIトークン" @change="localStorage.setItem('api_token', token)" />
      <select v-model="filterStatus" @change="load">
        <option value="">すべてのステータス</option>
        <option v-for="(label, key) in statusLabels" :key="key" :value="key">{{ label }}</option>
      </select>
      <button type="button" @click="load">再読み込み</button>
    </div>
    <p v-if="message" class="success">{{ message }}</p>
    <p v-if="errorMessage" class="error">{{ errorMessage }}</p>

    <section class="list">
      <article v-for="req in requests?.data" :key="req.id">
        <header>
          <strong>{{ req.project?.title || `案件ID ${req.project_id}` }}</strong>
          <span class="badge" :class="req.status">{{ statusLabels[req.status] || req.status }}</span>
        </header>
        <dl>
          <div><dt>申請者</dt><dd>{{ req.name }} / {{ req.email }}</dd></div>
          <div><dt>会社</dt><dd>{{ req.company_name || '-' }}</dd></div>
          <div><dt>電話</dt><dd>{{ req.phone || '-' }}</dd></div>
          <div><dt>対象資料</dt><dd>{{ req.document?.title || '案件全体' }}</dd></div>
        </dl>
        <p v-if="req.message" class="msg">{{ req.message }}</p>
        <textarea v-model="adminNote[req.id]" :placeholder="req.admin_note || '管理者メモ（任意）'" rows="2" />
        <div class="actions">
          <button type="button" class="approve" @click="updateStatus(req, 'approved')">承認</button>
          <button type="button" class="reject" @click="updateStatus(req, 'rejected')">却下</button>
          <button type="button" @click="updateStatus(req, 'pending')">保留に戻す</button>
        </div>
        <small>申請日時: {{ new Date(req.created_at).toLocaleString('ja-JP') }}</small>
      </article>
      <p v-if="requests && requests.data.length === 0" class="empty">資料請求はありません。</p>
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
button.approve { background: #16a34a; border-color: #16a34a; }
button.reject { background: #dc2626; border-color: #dc2626; }

.list { display: grid; gap: 12px; }
.list article {
  display: grid; gap: 10px; padding: 18px;
  background: #fff; border: 1px solid #e5e7eb; border-radius: 8px;
}
header { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.badge { padding: 2px 8px; background: #e2e8f0; color: #475569; border-radius: 999px; font-size: 12px; }
.badge.approved { background: #dcfce7; color: #166534; }
.badge.rejected { background: #fee2e2; color: #991b1b; }
.badge.pending { background: #fef3c7; color: #92400e; }

dl { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin: 0; font-size: 14px; }
dl div { display: flex; justify-content: space-between; gap: 8px; padding-right: 8px; }
dt { color: #64748b; }
dd { margin: 0; font-weight: 600; }

.msg { margin: 0; padding: 8px 12px; background: #f8fafc; border-radius: 6px; font-size: 13px; }
.actions { display: flex; gap: 8px; }
small { color: #94a3b8; }
.empty { color: #94a3b8; }
.success { color: #047857; }
.error { color: #b91c1c; }
</style>
