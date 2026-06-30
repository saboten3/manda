<script setup lang="ts">
type Project = {
  id: number;
  title: string;
  industry?: { name: string };
  area?: { name: string };
};

type Inquiry = {
  id: number;
  status: string;
  message: string;
  created_at: string;
  project?: { id: number; title: string };
};

type Notification = {
  id: number;
  type: string;
  title: string;
  body?: string | null;
  read_at?: string | null;
  created_at: string;
};

type DocumentRequest = {
  id: number;
  status: string;
  message?: string | null;
  approved_at?: string | null;
  admin_note?: string | null;
  created_at: string;
  project?: { id: number; title: string };
  document?: { id: number; title: string };
};

const docStatusLabels: Record<string, string> = {
  pending: '保留中',
  approved: '承認済み',
  rejected: '却下',
};

const { request } = useApi();
const token = ref('');
const data = ref<{
  user: { name: string; email: string; role?: { slug: string; name: string } };
  favorites: { data: Project[] };
  inquiries: { data: Inquiry[] };
  document_requests: { data: DocumentRequest[] };
} | null>(null);
const notifications = ref<{ data: Notification[]; meta_extra?: { unread_count: number } } | null>(null);
const errorMessage = ref('');

const load = async () => {
  errorMessage.value = '';
  token.value = localStorage.getItem('api_token') || '';
  if (!token.value) {
    errorMessage.value = 'ログインしてください。';
    return;
  }

  try {
    data.value = await request('/mypage', { token: token.value });
    notifications.value = await request('/notifications', { token: token.value });
  } catch {
    errorMessage.value = 'マイページを取得できませんでした。';
  }
};

const markRead = async (notification: Notification) => {
  if (notification.read_at) return;
  await request(`/notifications/${notification.id}/read`, { method: 'PATCH', token: token.value });
  await load();
};

const markAllRead = async () => {
  await request('/notifications/read-all', { method: 'PATCH', token: token.value });
  await load();
};

onMounted(load);
</script>

<template>
  <main>
    <h1>マイページ</h1>
    <p v-if="errorMessage" class="error">{{ errorMessage }}</p>

    <section v-if="data" class="panel">
      <h2>{{ data.user.name }}</h2>
      <p>{{ data.user.email }} <span v-if="data.user.role" class="role-pill">{{ data.user.role.name }}</span></p>
    </section>

    <section class="section-block">
      <div class="section-header">
        <h2>通知
          <span v-if="notifications?.meta_extra?.unread_count" class="badge">
            未読 {{ notifications.meta_extra.unread_count }}
          </span>
        </h2>
        <button v-if="notifications?.meta_extra?.unread_count" type="button" class="link" @click="markAllRead">
          すべて既読
        </button>
      </div>
      <div class="list">
        <article
          v-for="notification in notifications?.data"
          :key="notification.id"
          :class="['item notification', { unread: !notification.read_at }]"
          @click="markRead(notification)"
        >
          <strong>{{ notification.title }}</strong>
          <span>{{ new Date(notification.created_at).toLocaleString('ja-JP') }}</span>
          <p v-if="notification.body">{{ notification.body }}</p>
        </article>
        <p v-if="notifications && notifications.data.length === 0" class="empty">通知はありません。</p>
      </div>
    </section>

    <section class="section-block">
      <h2>お気に入り案件</h2>
      <div class="list">
        <NuxtLink v-for="project in data?.favorites.data" :key="project.id" :to="`/projects/${project.id}`" class="item">
          <strong>{{ project.title }}</strong>
          <span>{{ project.industry?.name }} / {{ project.area?.name }}</span>
        </NuxtLink>
        <p v-if="data && data.favorites.data.length === 0" class="empty">お気に入り案件はまだありません。</p>
      </div>
    </section>

    <section class="section-block">
      <h2>資料請求履歴</h2>
      <div class="list">
        <article v-for="req in data?.document_requests.data" :key="req.id" class="item">
          <div class="row-head">
            <strong>{{ req.project?.title || `案件ID ${req.id}` }}</strong>
            <span class="doc-status" :class="req.status">{{ docStatusLabels[req.status] || req.status }}</span>
          </div>
          <span>{{ req.document?.title || '案件全体' }} / {{ new Date(req.created_at).toLocaleString('ja-JP') }}</span>
          <p v-if="req.message">{{ req.message }}</p>
          <p v-if="req.admin_note" class="admin-note">管理者メモ: {{ req.admin_note }}</p>
          <NuxtLink v-if="req.status === 'approved' && req.document" :to="`/projects/${req.project?.id}`" class="link">
            案件詳細でダウンロード →
          </NuxtLink>
        </article>
        <p v-if="data && data.document_requests.data.length === 0" class="empty">資料請求はまだありません。</p>
      </div>
    </section>

    <section class="section-block">
      <h2>問い合わせ履歴</h2>
      <div class="list">
        <article v-for="inquiry in data?.inquiries.data" :key="inquiry.id" class="item">
          <strong>{{ inquiry.project?.title }}</strong>
          <span>{{ inquiry.status }} / {{ new Date(inquiry.created_at).toLocaleString('ja-JP') }}</span>
          <p>{{ inquiry.message }}</p>
        </article>
        <p v-if="data && data.inquiries.data.length === 0" class="empty">問い合わせ履歴はありません。</p>
      </div>
    </section>
  </main>
</template>

<style scoped>
.panel,
.item {
  padding: 18px;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
}

.section-block {
  margin-top: 24px;
}

.section-header {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
}

.badge {
  margin-left: 8px;
  padding: 2px 8px;
  background: #fee2e2;
  color: #991b1b;
  border-radius: 999px;
  font-size: 12px;
}

.link {
  border: 0;
  padding: 0;
  color: #2563eb;
  background: transparent;
  cursor: pointer;
  font-size: 13px;
}

.list {
  display: grid;
  gap: 12px;
}

.item {
  display: grid;
  gap: 6px;
}

.notification {
  cursor: pointer;
}

.notification.unread {
  border-left: 4px solid #2563eb;
}

span {
  color: #64748b;
}

.empty {
  margin: 0;
  color: #94a3b8;
}

.error {
  color: #b91c1c;
}

.role-pill {
  display: inline-block;
  margin-left: 8px;
  padding: 2px 8px;
  background: #ede9fe;
  color: #5b21b6;
  border-radius: 999px;
  font-size: 12px;
}

.row-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.doc-status {
  padding: 2px 8px;
  border-radius: 999px;
  font-size: 12px;
  background: #fef3c7;
  color: #92400e;
}
.doc-status.approved { background: #dcfce7; color: #166534; }
.doc-status.rejected { background: #fee2e2; color: #991b1b; }

.admin-note {
  margin: 0;
  padding: 6px 10px;
  background: #f1f5f9;
  border-radius: 6px;
  font-size: 13px;
  color: #475569;
}

.link {
  color: #2563eb;
  font-size: 14px;
}
</style>
