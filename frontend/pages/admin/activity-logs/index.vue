<script setup lang="ts">
type ActivityLog = {
  id: number;
  action: string;
  subject_type?: string | null;
  subject_short_type?: string | null;
  subject_id?: number | null;
  properties?: Record<string, unknown> | null;
  ip_address?: string | null;
  user?: { id: number; name: string; email: string };
  created_at: string;
};

type LogResponse = {
  data: ActivityLog[];
  links: { prev: string | null; next: string | null };
  meta: { current_page: number; last_page: number; total: number };
  meta_extra?: { distinct_actions: string[] };
};

const { request } = useApi();
const config = useRuntimeConfig();
const token = ref('');
const logs = ref<LogResponse | null>(null);
const errorMessage = ref('');
const filters = reactive({
  action: '',
  user_id: '',
  subject_type: '',
  from: '',
  to: '',
  page: 1,
});

const load = async () => {
  errorMessage.value = '';
  if (!token.value) {
    logs.value = null;
    return;
  }
  try {
    logs.value = await request<LogResponse>('/admin/activity-logs', {
      token: token.value,
      query: {
        action: filters.action || undefined,
        user_id: filters.user_id || undefined,
        subject_type: filters.subject_type || undefined,
        from: filters.from || undefined,
        to: filters.to || undefined,
        page: filters.page,
      },
    });
  } catch {
    errorMessage.value = '操作ログを取得できませんでした。';
  }
};

const search = async () => {
  filters.page = 1;
  await load();
};

const movePage = async (page: number) => {
  filters.page = page;
  await load();
};

const exportCsv = async () => {
  if (!token.value) return;
  const params = new URLSearchParams();
  for (const [k, v] of Object.entries({
    action: filters.action,
    user_id: filters.user_id,
    subject_type: filters.subject_type,
    from: filters.from,
    to: filters.to,
  })) {
    if (v) params.append(k, v);
  }
  const url = `${config.public.apiBase}/admin/activity-logs/export?${params.toString()}`;
  const res = await fetch(url, { headers: { Authorization: `Bearer ${token.value}` } });
  if (!res.ok) {
    errorMessage.value = 'CSV出力に失敗しました。';
    return;
  }
  const blob = await res.blob();
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = `activity_logs_${new Date().toISOString().slice(0, 10)}.csv`;
  link.click();
  URL.revokeObjectURL(link.href);
};

const formatProperties = (props: Record<string, unknown> | null | undefined) => {
  if (!props) return '';
  return Object.entries(props).map(([k, v]) => `${k}: ${typeof v === 'object' ? JSON.stringify(v) : v}`).join(' / ');
};

onMounted(async () => {
  token.value = localStorage.getItem('api_token') || '';
  await load();
});
</script>

<template>
  <main>
    <h1>操作ログ</h1>
    <div class="toolbar">
      <input v-model="token" placeholder="管理者APIトークン" @change="localStorage.setItem('api_token', token)" />
      <button type="button" @click="load">再読み込み</button>
      <button type="button" class="secondary" @click="exportCsv">CSVダウンロード</button>
    </div>

    <form class="filters" @submit.prevent="search">
      <select v-model="filters.action">
        <option value="">アクション すべて</option>
        <option v-for="a in logs?.meta_extra?.distinct_actions || []" :key="a" :value="a">{{ a }}</option>
      </select>
      <input v-model="filters.user_id" placeholder="ユーザーID" inputmode="numeric" />
      <input v-model="filters.subject_type" placeholder="対象モデル (例: App\Models\Inquiry)" />
      <input v-model="filters.from" type="date" />
      <input v-model="filters.to" type="date" />
      <button type="submit">検索</button>
    </form>

    <p v-if="errorMessage" class="error">{{ errorMessage }}</p>
    <p v-if="logs" class="count">{{ logs.meta.total }} 件</p>

    <section class="log-list">
      <article v-for="log in logs?.data" :key="log.id">
        <header>
          <span class="action">{{ log.action }}</span>
          <span class="time">{{ new Date(log.created_at).toLocaleString('ja-JP') }}</span>
        </header>
        <div class="meta">
          <span>ユーザー: {{ log.user?.name || '匿名' }}</span>
          <span v-if="log.subject_short_type">対象: {{ log.subject_short_type }} #{{ log.subject_id }}</span>
          <span v-if="log.ip_address">IP: {{ log.ip_address }}</span>
        </div>
        <p v-if="log.properties" class="props">{{ formatProperties(log.properties) }}</p>
      </article>
      <p v-if="logs && logs.data.length === 0" class="empty">ログはありません。</p>
    </section>

    <div v-if="logs && logs.meta.last_page > 1" class="pagination">
      <button type="button" :disabled="logs.meta.current_page <= 1" @click="movePage(logs.meta.current_page - 1)">前へ</button>
      <span>{{ logs.meta.current_page }} / {{ logs.meta.last_page }}</span>
      <button type="button" :disabled="logs.meta.current_page >= logs.meta.last_page" @click="movePage(logs.meta.current_page + 1)">次へ</button>
    </div>
  </main>
</template>

<style scoped>
.toolbar { display: flex; gap: 8px; margin-bottom: 12px; }
.toolbar input { flex: 1; }

.filters {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 8px;
  margin-bottom: 16px;
}

input, select, button {
  border: 1px solid #d1d5db; border-radius: 6px; padding: 9px 11px; font: inherit;
}
button { color: #fff; background: #2563eb; border-color: #2563eb; cursor: pointer; }
button.secondary { color: #1f2937; background: #fff; border-color: #d1d5db; }
button:disabled { opacity: 0.45; cursor: not-allowed; }

.count { color: #64748b; font-size: 13px; }

.log-list { display: grid; gap: 8px; }
.log-list article {
  display: grid; gap: 6px; padding: 12px 16px;
  background: #fff; border: 1px solid #e5e7eb; border-radius: 6px;
  font-size: 14px;
}

header { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.action { font-weight: 700; color: #1d4ed8; font-family: ui-monospace, monospace; }
.time { color: #64748b; font-size: 12px; }

.meta { display: flex; flex-wrap: wrap; gap: 12px; color: #475569; font-size: 13px; }
.props { margin: 0; padding: 6px 10px; background: #f8fafc; border-radius: 6px; font-size: 12px; color: #475569; }

.pagination {
  display: flex; align-items: center; justify-content: center; gap: 12px; margin: 24px 0;
}

.error { color: #b91c1c; }
.empty { color: #94a3b8; }

@media (max-width: 900px) {
  .filters { grid-template-columns: 1fr 1fr; }
}
</style>
