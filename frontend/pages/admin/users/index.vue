<script setup lang="ts">
type Role = { id: number; slug: string; name: string };

type AdminUser = {
  id: number;
  name: string;
  email: string;
  is_admin: boolean;
  role?: Role | null;
  inquiries_count?: number;
  favorites_count?: number;
  created_at: string;
};

const { request } = useApi();
const token = ref('');
const keyword = ref('');
const users = ref<{ data: AdminUser[] } | null>(null);
const roles = ref<Role[]>([]);
const errorMessage = ref('');
const message = ref('');
const validation = ref<Record<string, string[]>>({});

const editingId = ref<number | null>(null);
const form = reactive({
  name: '',
  email: '',
  role_id: null as number | null,
  is_admin: false,
});

const load = async () => {
  errorMessage.value = '';
  if (!token.value) {
    users.value = { data: [] };
    return;
  }
  try {
    users.value = await request<{ data: AdminUser[] }>('/admin/users', {
      token: token.value,
      query: { keyword: keyword.value || undefined },
    });
  } catch {
    errorMessage.value = 'ユーザー一覧を取得できませんでした。';
  }
};

const loadRoles = async () => {
  if (!token.value) return;
  try {
    const result = await request<{ data: Role[] }>('/admin/roles', { token: token.value });
    roles.value = result.data;
  } catch {
    roles.value = [];
  }
};

const edit = (user: AdminUser) => {
  editingId.value = user.id;
  validation.value = {};
  message.value = '';
  Object.assign(form, {
    name: user.name,
    email: user.email,
    role_id: user.role?.id ?? null,
    is_admin: user.is_admin,
  });
};

const cancel = () => {
  editingId.value = null;
  validation.value = {};
  Object.assign(form, { name: '', email: '', role_id: null, is_admin: false });
};

const save = async () => {
  if (!editingId.value) return;
  validation.value = {};
  errorMessage.value = '';
  message.value = '';
  try {
    await request(`/admin/users/${editingId.value}`, {
      method: 'PATCH',
      token: token.value,
      body: {
        name: form.name,
        email: form.email,
        role_id: form.role_id,
        is_admin: form.is_admin,
      },
    });
    message.value = 'ユーザー情報を更新しました。';
    cancel();
    await load();
  } catch (err: unknown) {
    const e = err as { data?: { errors?: Record<string, string[]>; message?: string } };
    if (e?.data?.errors) {
      validation.value = e.data.errors;
    } else {
      errorMessage.value = e?.data?.message || 'ユーザー更新に失敗しました。';
    }
  }
};

onMounted(async () => {
  token.value = localStorage.getItem('api_token') || '';
  await Promise.all([loadRoles(), load()]);
});
</script>

<template>
  <main>
    <h1>ユーザー管理</h1>
    <div class="toolbar">
      <input v-model="token" placeholder="管理者APIトークン" @change="localStorage.setItem('api_token', token)" />
      <input v-model="keyword" placeholder="氏名・メールで検索" @keyup.enter="load" />
      <button type="button" @click="load">再読み込み</button>
    </div>
    <p v-if="message" class="success">{{ message }}</p>
    <p v-if="errorMessage" class="error">{{ errorMessage }}</p>

    <section class="layout">
      <form v-if="editingId" class="edit-panel" @submit.prevent="save">
        <h2>ユーザー編集 (ID: {{ editingId }})</h2>
        <label>氏名
          <input v-model="form.name" maxlength="100" />
          <small v-for="err in validation.name" :key="err" class="err">{{ err }}</small>
        </label>
        <label>メール
          <input v-model="form.email" type="email" />
          <small v-for="err in validation.email" :key="err" class="err">{{ err }}</small>
        </label>
        <label>ロール
          <select v-model.number="form.role_id">
            <option :value="null">未設定</option>
            <option v-for="role in roles" :key="role.id" :value="role.id">{{ role.name }}（{{ role.slug }}）</option>
          </select>
          <small v-for="err in validation.role_id" :key="err" class="err">{{ err }}</small>
        </label>
        <label class="checkbox">
          <input v-model="form.is_admin" type="checkbox" />
          管理者権限を付与
          <small v-for="err in validation.is_admin" :key="err" class="err">{{ err }}</small>
        </label>
        <div class="actions">
          <button type="submit">更新</button>
          <button type="button" class="secondary" @click="cancel">キャンセル</button>
        </div>
      </form>
      <div v-else class="edit-panel placeholder">
        <p>右の一覧から「編集」を押すと、ここで氏名 / メール / ロール / 管理者権限を編集できます。</p>
      </div>

      <table class="user-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>氏名</th>
            <th>メール</th>
            <th>ロール</th>
            <th>権限</th>
            <th>問合せ</th>
            <th>お気に入り</th>
            <th>登録日</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="user in users?.data" :key="user.id" :class="{ editing: user.id === editingId }">
            <td>{{ user.id }}</td>
            <td>{{ user.name }}</td>
            <td>{{ user.email }}</td>
            <td>{{ user.role?.name || '-' }}</td>
            <td>
              <span :class="['badge', user.is_admin ? 'admin' : 'member']">
                {{ user.is_admin ? '管理者' : '会員' }}
              </span>
            </td>
            <td>{{ user.inquiries_count ?? '-' }}</td>
            <td>{{ user.favorites_count ?? '-' }}</td>
            <td>{{ new Date(user.created_at).toLocaleDateString('ja-JP') }}</td>
            <td><button type="button" class="link" @click="edit(user)">編集</button></td>
          </tr>
        </tbody>
      </table>
    </section>
  </main>
</template>

<style scoped>
.toolbar { display: flex; gap: 8px; margin-bottom: 16px; }
.toolbar input { flex: 1; }

input, select, button {
  border: 1px solid #d1d5db; border-radius: 6px; padding: 9px 11px; font: inherit;
}
button { color: #fff; background: #2563eb; border-color: #2563eb; cursor: pointer; }
button.secondary { color: #1f2937; background: #fff; border-color: #d1d5db; }
button.link { padding: 4px 10px; font-size: 13px; }

.layout {
  display: grid;
  grid-template-columns: 340px minmax(0, 1fr);
  gap: 24px;
  align-items: start;
}

.edit-panel {
  display: grid;
  gap: 12px;
  padding: 18px;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  position: sticky;
  top: 16px;
}

.edit-panel.placeholder { color: #64748b; font-size: 14px; }
.edit-panel label { display: grid; gap: 4px; font-size: 13px; color: #475569; }
.edit-panel label.checkbox { grid-template-columns: auto 1fr; align-items: center; gap: 8px; }
.edit-panel label.checkbox input { width: auto; }
.err { color: #b91c1c; font-size: 12px; }
.actions { display: flex; gap: 8px; }

.user-table {
  width: 100%;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  border-collapse: collapse;
  overflow: hidden;
}
.user-table th, .user-table td {
  padding: 10px 12px;
  text-align: left;
  border-bottom: 1px solid #f1f5f9;
  font-size: 14px;
}
.user-table th { background: #f8fafc; color: #64748b; font-weight: 600; }
.user-table tr.editing { background: #eff6ff; }

.badge { padding: 2px 8px; border-radius: 999px; font-size: 12px; }
.badge.admin { background: #fef3c7; color: #92400e; }
.badge.member { background: #dbeafe; color: #1e40af; }

.success { color: #047857; }
.error { color: #b91c1c; }

@media (max-width: 1100px) {
  .layout { grid-template-columns: 1fr; }
  .edit-panel { position: static; }
}
</style>
