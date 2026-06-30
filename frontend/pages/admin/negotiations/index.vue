<script setup lang="ts">
type Negotiation = {
  id: number;
  project_id: number;
  inquiry_id?: number | null;
  status: string;
  note?: string | null;
  last_contacted_at?: string | null;
  project?: { id: number; title: string };
  buyer?: { id: number; name: string; email: string } | null;
  seller_company?: { id: number; name: string } | null;
  staff?: { id: number; name: string } | null;
  created_at: string;
  updated_at: string;
};

const statusLabels: Record<string, string> = {
  initial: '初期接触',
  nda: 'NDA締結',
  meeting: '面談',
  due_diligence: 'デューデリ',
  agreed: '合意',
  lost: '失注',
  closed: '完了',
};

type Staff = { id: number; name: string; role?: { slug: string; name: string } };

type NegotiationListResponse = {
  data: Negotiation[];
  meta?: { current_page: number; last_page: number; total: number };
  meta_extra?: { date_field: string };
};

const { request } = useApi();
const token = ref('');
const negotiations = ref<NegotiationListResponse | null>(null);
const staffList = ref<Staff[]>([]);
const message = ref('');
const errorMessage = ref('');

const filters = reactive({
  status: '',
  staff_user_id: '',
  keyword: '',
  date_field: 'last_contacted_at',
  from: '',
  to: '',
  page: 1,
});

const dateFieldLabels: Record<string, string> = {
  last_contacted_at: '最終接触日',
  updated_at: '更新日',
  created_at: '作成日',
};

const form = reactive({
  project_id: 0,
  inquiry_id: null as number | null,
  buyer_user_id: null as number | null,
  seller_company_id: null as number | null,
  staff_user_id: null as number | null,
  status: 'initial',
  note: '',
  last_contacted_at: '',
});

const editingId = ref<number | null>(null);

const load = async () => {
  errorMessage.value = '';
  if (!token.value) {
    negotiations.value = { data: [] };
    return;
  }
  try {
    negotiations.value = await request<NegotiationListResponse>('/admin/negotiations', {
      token: token.value,
      query: {
        status: filters.status || undefined,
        staff_user_id: filters.staff_user_id || undefined,
        keyword: filters.keyword || undefined,
        date_field: filters.date_field || undefined,
        from: filters.from || undefined,
        to: filters.to || undefined,
        page: filters.page,
      },
    });
  } catch {
    errorMessage.value = '商談一覧を取得できませんでした。';
  }
};

const loadStaff = async () => {
  if (!token.value) return;
  try {
    const result = await request<{ data: Staff[] }>('/admin/users/staff', { token: token.value });
    staffList.value = result.data;
  } catch {
    staffList.value = [];
  }
};

const search = async () => {
  filters.page = 1;
  await load();
};

const resetFilters = async () => {
  Object.assign(filters, {
    status: '',
    staff_user_id: '',
    keyword: '',
    date_field: 'last_contacted_at',
    from: '',
    to: '',
    page: 1,
  });
  await load();
};

const movePage = async (page: number) => {
  filters.page = page;
  await load();
};

const resetForm = () => {
  editingId.value = null;
  Object.assign(form, {
    project_id: 0,
    inquiry_id: null,
    buyer_user_id: null,
    seller_company_id: null,
    staff_user_id: null,
    status: 'initial',
    note: '',
    last_contacted_at: '',
  });
};

const edit = (negotiation: Negotiation) => {
  editingId.value = negotiation.id;
  Object.assign(form, {
    project_id: negotiation.project_id,
    inquiry_id: negotiation.inquiry_id ?? null,
    buyer_user_id: negotiation.buyer?.id ?? null,
    seller_company_id: negotiation.seller_company?.id ?? null,
    staff_user_id: negotiation.staff?.id ?? null,
    status: negotiation.status,
    note: negotiation.note ?? '',
    last_contacted_at: negotiation.last_contacted_at?.slice(0, 16) ?? '',
  });
};

const save = async () => {
  message.value = '';
  errorMessage.value = '';
  try {
    const path = editingId.value ? `/admin/negotiations/${editingId.value}` : '/admin/negotiations';
    await request(path, {
      method: editingId.value ? 'PUT' : 'POST',
      token: token.value,
      body: {
        project_id: Number(form.project_id),
        inquiry_id: form.inquiry_id || null,
        buyer_user_id: form.buyer_user_id || null,
        seller_company_id: form.seller_company_id || null,
        staff_user_id: form.staff_user_id || null,
        status: form.status,
        note: form.note || null,
        last_contacted_at: form.last_contacted_at || null,
      },
    });
    message.value = editingId.value ? '商談を更新しました。' : '商談を登録しました。';
    resetForm();
    await load();
  } catch {
    errorMessage.value = '商談の保存に失敗しました。入力内容を確認してください。';
  }
};

const updateStatusInline = async (negotiation: Negotiation, status: string) => {
  await request(`/admin/negotiations/${negotiation.id}`, {
    method: 'PUT',
    token: token.value,
    body: {
      project_id: negotiation.project_id,
      inquiry_id: negotiation.inquiry_id,
      buyer_user_id: negotiation.buyer?.id ?? null,
      seller_company_id: negotiation.seller_company?.id ?? null,
      staff_user_id: negotiation.staff?.id ?? null,
      status,
      note: negotiation.note ?? null,
      last_contacted_at: negotiation.last_contacted_at,
    },
  });
  await load();
};

const destroy = async (id: number) => {
  await request(`/admin/negotiations/${id}`, { method: 'DELETE', token: token.value });
  message.value = '商談を削除しました。';
  await load();
};

onMounted(async () => {
  token.value = localStorage.getItem('api_token') || '';
  await Promise.all([loadStaff(), load()]);
});
</script>

<template>
  <main>
    <h1>商談管理</h1>
    <div class="toolbar">
      <input v-model="token" placeholder="管理者APIトークン" @change="localStorage.setItem('api_token', token)" />
      <button type="button" @click="load">再読み込み</button>
    </div>

    <form class="filters" @submit.prevent="search">
      <select v-model="filters.status">
        <option value="">ステータス すべて</option>
        <option v-for="(label, key) in statusLabels" :key="key" :value="key">{{ label }}</option>
      </select>
      <select v-model="filters.staff_user_id">
        <option value="">担当 すべて</option>
        <option v-for="staff in staffList" :key="staff.id" :value="staff.id">{{ staff.name }}</option>
      </select>
      <input v-model="filters.keyword" placeholder="案件名・企業名・メモ" />
      <select v-model="filters.date_field">
        <option v-for="(label, key) in dateFieldLabels" :key="key" :value="key">{{ label }}</option>
      </select>
      <input v-model="filters.from" type="date" />
      <input v-model="filters.to" type="date" />
      <div class="filter-actions">
        <button type="submit">検索</button>
        <button type="button" class="secondary" @click="resetFilters">クリア</button>
      </div>
    </form>

    <p v-if="message" class="success">{{ message }}</p>
    <p v-if="errorMessage" class="error">{{ errorMessage }}</p>
    <p v-if="negotiations?.meta" class="count">{{ negotiations.meta.total }} 件</p>

    <section class="layout">
      <form class="panel" @submit.prevent="save">
        <h2>{{ editingId ? '商談編集' : '商談登録' }}</h2>
        <label>案件ID <input v-model.number="form.project_id" type="number" required min="1" /></label>
        <label>問い合わせID <input v-model.number="form.inquiry_id" type="number" min="1" placeholder="任意" /></label>
        <label>バイヤーUserID <input v-model.number="form.buyer_user_id" type="number" min="1" placeholder="任意" /></label>
        <label>売り手企業ID <input v-model.number="form.seller_company_id" type="number" min="1" placeholder="任意" /></label>
        <label>担当スタッフ
          <select v-model.number="form.staff_user_id">
            <option :value="null">未割当</option>
            <option v-for="staff in staffList" :key="staff.id" :value="staff.id">{{ staff.name }}</option>
          </select>
        </label>
        <label>ステータス
          <select v-model="form.status">
            <option v-for="(label, key) in statusLabels" :key="key" :value="key">{{ label }}</option>
          </select>
        </label>
        <label>最終接触日時 <input v-model="form.last_contacted_at" type="datetime-local" /></label>
        <label>メモ <textarea v-model="form.note" rows="4" /></label>
        <div class="actions">
          <button type="submit">{{ editingId ? '更新' : '登録' }}</button>
          <button type="button" @click="resetForm">クリア</button>
        </div>
      </form>

      <section class="list">
        <article v-for="negotiation in negotiations?.data" :key="negotiation.id">
          <header>
            <strong>{{ negotiation.project?.title || `案件ID ${negotiation.project_id}` }}</strong>
            <span class="badge">{{ statusLabels[negotiation.status] || negotiation.status }}</span>
          </header>
          <dl>
            <div><dt>売り手企業</dt><dd>{{ negotiation.seller_company?.name || '-' }}</dd></div>
            <div><dt>バイヤー</dt><dd>{{ negotiation.buyer?.name || '-' }}</dd></div>
            <div><dt>担当</dt><dd>{{ negotiation.staff?.name || '-' }}</dd></div>
            <div><dt>最終接触</dt><dd>{{ negotiation.last_contacted_at?.slice(0, 10) || '-' }}</dd></div>
          </dl>
          <p v-if="negotiation.note" class="note">{{ negotiation.note }}</p>
          <div class="actions">
            <select :value="negotiation.status" @change="updateStatusInline(negotiation, ($event.target as HTMLSelectElement).value)">
              <option v-for="(label, key) in statusLabels" :key="key" :value="key">{{ label }}</option>
            </select>
            <button type="button" @click="edit(negotiation)">編集</button>
            <button type="button" class="danger" @click="destroy(negotiation.id)">削除</button>
          </div>
        </article>
        <p v-if="negotiations && negotiations.data.length === 0" class="empty">該当する商談はありません。</p>

        <div v-if="negotiations?.meta && negotiations.meta.last_page > 1" class="pagination">
          <button type="button" :disabled="negotiations.meta.current_page <= 1" @click="movePage(negotiations.meta.current_page - 1)">前へ</button>
          <span>{{ negotiations.meta.current_page }} / {{ negotiations.meta.last_page }}</span>
          <button type="button" :disabled="negotiations.meta.current_page >= negotiations.meta.last_page" @click="movePage(negotiations.meta.current_page + 1)">次へ</button>
        </div>
      </section>
    </section>
  </main>
</template>

<style scoped>
.toolbar {
  display: flex;
  gap: 8px;
  margin-bottom: 16px;
}

.toolbar input {
  flex: 1;
}

input,
select,
textarea,
button {
  border: 1px solid #d1d5db;
  border-radius: 6px;
  padding: 9px 11px;
  font: inherit;
}

button {
  color: #ffffff;
  background: #2563eb;
  border-color: #2563eb;
  cursor: pointer;
}

button.danger {
  background: #dc2626;
  border-color: #dc2626;
}

button.secondary {
  color: #1f2937;
  background: #ffffff;
  border-color: #d1d5db;
}

button:disabled { opacity: 0.45; cursor: not-allowed; }

.filters {
  display: grid;
  grid-template-columns: repeat(7, minmax(0, 1fr));
  gap: 8px;
  align-items: center;
  margin-bottom: 16px;
}

.filter-actions {
  display: flex;
  gap: 6px;
}

.count { color: #64748b; font-size: 13px; }
.empty { color: #94a3b8; }

.pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  margin: 16px 0;
}

@media (max-width: 1100px) {
  .filters { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}

.layout {
  display: grid;
  grid-template-columns: 360px minmax(0, 1fr);
  gap: 24px;
  align-items: start;
}

.panel,
.list article {
  display: grid;
  gap: 10px;
  padding: 18px;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
}

.panel label {
  display: grid;
  gap: 4px;
  font-size: 13px;
  color: #475569;
}

.list {
  display: grid;
  gap: 12px;
}

.list article header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.badge {
  padding: 2px 8px;
  background: #eef2ff;
  border-radius: 999px;
  font-size: 12px;
}

dl {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 8px;
  margin: 0;
  font-size: 14px;
}

dl div {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  padding-right: 8px;
}

dt {
  color: #64748b;
}

dd {
  margin: 0;
  font-weight: 600;
}

.note {
  margin: 0;
  padding: 8px 12px;
  background: #f8fafc;
  border-radius: 6px;
  font-size: 13px;
}

.actions {
  display: flex;
  gap: 8px;
  align-items: center;
}

.success {
  color: #047857;
}

.error {
  color: #b91c1c;
}

@media (max-width: 900px) {
  .layout {
    grid-template-columns: 1fr;
  }
}
</style>
