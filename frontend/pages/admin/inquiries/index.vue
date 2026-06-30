<script setup lang="ts">
type Inquiry = {
  id: number;
  name: string;
  email: string;
  phone?: string;
  message: string;
  status: string;
  created_at: string;
  project?: {
    id: number;
    title: string;
  };
};

const { request } = useApi();
const config = useRuntimeConfig();
const token = ref('');
const inquiries = ref<{ data: Inquiry[] } | null>(null);
const errorMessage = ref('');

const exportCsv = async () => {
  if (!token.value) {
    errorMessage.value = 'ログイン状態を確認してください。';
    return;
  }
  try {
    const url = `${config.public.apiBase}/admin/inquiries/export`;
    const response = await fetch(url, {
      headers: { Authorization: `Bearer ${token.value}`, Accept: 'text/csv' },
    });
    if (!response.ok) {
      errorMessage.value = 'CSVの取得に失敗しました。';
      return;
    }
    const blob = await response.blob();
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `inquiries_${new Date().toISOString().slice(0, 10)}.csv`;
    link.click();
    URL.revokeObjectURL(link.href);
  } catch {
    errorMessage.value = 'CSVの取得中にエラーが発生しました。';
  }
};
const statusLabels: Record<string, string> = {
  new: '新規',
  in_progress: '対応中',
  replied: '返信済み',
  closed: '完了',
};

const loadInquiries = async () => {
  errorMessage.value = '';
  if (!token.value) {
    inquiries.value = { data: [] };
    return;
  }

  try {
    inquiries.value = await request<{ data: Inquiry[] }>('/admin/inquiries', { token: token.value });
  } catch {
    errorMessage.value = '問い合わせ一覧を取得できませんでした。ログイン状態を確認してください。';
  }
};

const updateStatus = async (inquiry: Inquiry, status: string) => {
  await request(`/admin/inquiries/${inquiry.id}/status`, {
    method: 'PATCH',
    token: token.value,
    body: { status },
  });
  await loadInquiries();
};

onMounted(async () => {
  token.value = localStorage.getItem('api_token') || '';
  await loadInquiries();
});
</script>

<template>
  <main>
    <h1>問い合わせ管理</h1>
    <div class="toolbar">
      <input v-model="token" placeholder="管理者APIトークン" @change="localStorage.setItem('api_token', token)" />
      <button type="button" @click="loadInquiries">再読み込み</button>
      <button type="button" class="secondary" @click="exportCsv">CSVダウンロード</button>
    </div>
    <p v-if="errorMessage" class="error">{{ errorMessage }}</p>

    <section class="inquiry-list">
      <article v-for="inquiry in inquiries?.data" :key="inquiry.id">
        <div>
          <strong>{{ inquiry.name }}</strong>
          <span>{{ inquiry.email }}</span>
        </div>
        <p class="project-title">{{ inquiry.project?.title || `案件ID: ${inquiry.id}` }}</p>
        <p>{{ inquiry.message }}</p>
        <div class="status-row">
          <select :value="inquiry.status" @change="updateStatus(inquiry, ($event.target as HTMLSelectElement).value)">
            <option v-for="(label, status) in statusLabels" :key="status" :value="status">
              {{ label }}
            </option>
          </select>
          <small>{{ inquiry.created_at }}</small>
        </div>
      </article>
    </section>
  </main>
</template>

<style scoped>
.toolbar {
  display: flex;
  gap: 8px;
  margin-bottom: 16px;
}

input,
select,
button {
  border: 1px solid #d1d5db;
  border-radius: 6px;
  padding: 10px 12px;
}

.status-row {
  display: flex;
  align-items: center;
  gap: 12px;
}

input {
  min-width: min(520px, 100%);
}

button {
  color: #ffffff;
  background: #2563eb;
  border-color: #2563eb;
}

button.secondary {
  color: #1f2937;
  background: #ffffff;
  border-color: #d1d5db;
}

.inquiry-list {
  display: grid;
  gap: 12px;
}

article {
  display: grid;
  gap: 8px;
  padding: 18px;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
}

article div {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 8px;
}

span,
small {
  color: #64748b;
}

.project-title {
  margin: 0;
  font-weight: 700;
}

.error {
  color: #b91c1c;
}

@media (max-width: 700px) {
  .toolbar {
    flex-direction: column;
  }
}
</style>
