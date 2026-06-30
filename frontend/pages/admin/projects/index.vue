<script setup lang="ts">
type Project = {
  id: number;
  company?: { id: number; name: string };
  title: string;
  description: string;
  industry?: { id: number; name: string };
  area?: { id: number; name: string };
  sales_amount: number;
  profit_amount: number;
  asking_price: number;
  employee_count: number;
  transfer_reason?: string;
  is_public: boolean;
  status: string;
};

type Company = {
  id: number;
  name: string;
  representative_name?: string;
  email?: string;
  phone?: string;
  address?: string;
};

const { request } = useApi();
const token = ref('');
const editingId = ref<number | null>(null);
const editingCompanyId = ref<number | null>(null);
const message = ref('');
const errorMessage = ref('');
const projects = ref<{ data: Project[] } | null>(null);
const companies = ref<{ data: Company[] } | null>(null);

const form = reactive({
  company_id: 1,
  title: '',
  description: '',
  industry_id: 1,
  area_id: 1,
  sales_amount: 0,
  profit_amount: 0,
  asking_price: 0,
  employee_count: 0,
  transfer_reason: '',
  is_public: true,
  status: 'published',
});

const companyForm = reactive({
  name: '',
  representative_name: '',
  email: '',
  phone: '',
  address: '',
});

onMounted(async () => {
  token.value = localStorage.getItem('api_token') || '';
  await Promise.all([loadProjects(), loadCompanies()]);
});

const { data: industries } = await useAsyncData('admin-industries', () => request<{ data: Array<{ id: number; name: string }> }>('/industries'));
const { data: areas } = await useAsyncData('admin-areas', () => request<{ data: Array<{ id: number; name: string }> }>('/areas'));

const loadProjects = async () => {
  if (!token.value) {
    projects.value = { data: [] };
    return;
  }
  projects.value = await request<{ data: Project[] }>('/admin/projects', { token: token.value });
};

const loadCompanies = async () => {
  if (!token.value) {
    companies.value = { data: [] };
    return;
  }
  companies.value = await request<{ data: Company[] }>('/admin/companies', { token: token.value });
  form.company_id = companies.value.data[0]?.id || 1;
};

const resetForm = () => {
  editingId.value = null;
  Object.assign(form, {
    company_id: companies.value?.data[0]?.id || 1,
    title: '',
    description: '',
    industry_id: industries.value?.data[0]?.id || 1,
    area_id: areas.value?.data[0]?.id || 1,
    sales_amount: 0,
    profit_amount: 0,
    asking_price: 0,
    employee_count: 0,
    transfer_reason: '',
    is_public: true,
    status: 'published',
  });
};

const resetCompanyForm = () => {
  editingCompanyId.value = null;
  Object.assign(companyForm, { name: '', representative_name: '', email: '', phone: '', address: '' });
};

const edit = (project: Project) => {
  editingId.value = project.id;
  Object.assign(form, {
    company_id: project.company?.id || companies.value?.data[0]?.id || 1,
    title: project.title,
    description: project.description,
    industry_id: project.industry?.id || 1,
    area_id: project.area?.id || 1,
    sales_amount: project.sales_amount,
    profit_amount: project.profit_amount,
    asking_price: project.asking_price,
    employee_count: project.employee_count,
    transfer_reason: project.transfer_reason || '',
    is_public: project.is_public,
    status: project.status,
  });
};

const editCompany = (company: Company) => {
  editingCompanyId.value = company.id;
  Object.assign(companyForm, {
    name: company.name,
    representative_name: company.representative_name || '',
    email: company.email || '',
    phone: company.phone || '',
    address: company.address || '',
  });
};

const save = async () => {
  errorMessage.value = '';
  const path = editingId.value ? `/admin/projects/${editingId.value}` : '/admin/projects';
  await request(path, {
    method: editingId.value ? 'PUT' : 'POST',
    token: token.value,
    body: { ...form },
  });
  message.value = '案件を保存しました。';
  resetForm();
  await loadProjects();
};

const saveCompany = async () => {
  errorMessage.value = '';
  const path = editingCompanyId.value ? `/admin/companies/${editingCompanyId.value}` : '/admin/companies';
  await request(path, {
    method: editingCompanyId.value ? 'PUT' : 'POST',
    token: token.value,
    body: { ...companyForm },
  });
  message.value = '企業を保存しました。';
  resetCompanyForm();
  await loadCompanies();
};

const destroy = async (id: number) => {
  await request(`/admin/projects/${id}`, { method: 'DELETE', token: token.value });
  message.value = '案件を削除しました。';
  await loadProjects();
};
</script>

<template>
  <main>
    <h1>案件管理</h1>
    <div class="token-row">
      <input v-model="token" placeholder="管理者APIトークン" @change="localStorage.setItem('api_token', token)" />
      <button type="button" @click="Promise.all([loadProjects(), loadCompanies()])">読み込み</button>
    </div>
    <p v-if="message" class="success">{{ message }}</p>
    <p v-if="errorMessage" class="error">{{ errorMessage }}</p>

    <section class="admin-layout">
      <form class="panel" @submit.prevent="saveCompany">
        <h2>企業作成・編集</h2>
        <input v-model="companyForm.name" required placeholder="企業名" />
        <input v-model="companyForm.representative_name" placeholder="代表者名" />
        <input v-model="companyForm.email" type="email" placeholder="メールアドレス" />
        <input v-model="companyForm.phone" placeholder="電話番号" />
        <textarea v-model="companyForm.address" rows="3" placeholder="住所" />
        <div class="actions">
          <button type="submit">{{ editingCompanyId ? '企業更新' : '企業登録' }}</button>
          <button type="button" @click="resetCompanyForm">クリア</button>
        </div>
        <div class="mini-list">
          <button v-for="company in companies?.data" :key="company.id" type="button" @click="editCompany(company)">
            {{ company.name }}
          </button>
        </div>
      </form>

      <form class="panel" @submit.prevent="save">
        <h2>案件作成・編集</h2>
        <select v-model.number="form.company_id">
          <option v-for="company in companies?.data" :key="company.id" :value="company.id">
            {{ company.name }}
          </option>
        </select>
        <input v-model="form.title" required placeholder="案件タイトル" />
        <textarea v-model="form.description" required rows="5" placeholder="案件説明" />
        <select v-model.number="form.industry_id">
          <option v-for="industry in industries?.data" :key="industry.id" :value="industry.id">{{ industry.name }}</option>
        </select>
        <select v-model.number="form.area_id">
          <option v-for="area in areas?.data" :key="area.id" :value="area.id">{{ area.name }}</option>
        </select>
        <div class="number-grid">
          <input v-model.number="form.sales_amount" type="number" min="0" placeholder="売上" />
          <input v-model.number="form.profit_amount" type="number" min="0" placeholder="営業利益" />
          <input v-model.number="form.asking_price" type="number" min="0" placeholder="譲渡希望価格" />
          <input v-model.number="form.employee_count" type="number" min="0" placeholder="従業員数" />
        </div>
        <textarea v-model="form.transfer_reason" rows="3" placeholder="譲渡理由" />
        <label><input v-model="form.is_public" type="checkbox" /> 公開</label>
        <select v-model="form.status">
          <option value="draft">下書き</option>
          <option value="published">公開中</option>
          <option value="closed">終了</option>
        </select>
        <div class="actions">
          <button type="submit">{{ editingId ? '案件更新' : '案件登録' }}</button>
          <button type="button" @click="resetForm">クリア</button>
        </div>
      </form>
    </section>

    <section class="project-list">
      <article v-for="project in projects?.data" :key="project.id">
        <strong>{{ project.title }}</strong>
        <span>{{ project.company?.name }} / {{ project.status }} / {{ project.is_public ? '公開' : '非公開' }}</span>
        <div class="actions">
          <button type="button" @click="edit(project)">編集</button>
          <button type="button" @click="destroy(project.id)">削除</button>
        </div>
      </article>
    </section>
  </main>
</template>

<style scoped>
.token-row,
.actions {
  display: flex;
  gap: 8px;
}

.token-row {
  margin-bottom: 16px;
}

.token-row input {
  flex: 1;
}

.admin-layout {
  display: grid;
  grid-template-columns: 380px minmax(0, 1fr);
  gap: 24px;
  align-items: start;
}

.panel,
.project-list article {
  display: grid;
  gap: 10px;
  padding: 18px;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
}

.number-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}

.mini-list {
  display: grid;
  gap: 6px;
  max-height: 220px;
  overflow: auto;
}

.project-list {
  display: grid;
  gap: 12px;
  margin-top: 24px;
}

input,
select,
textarea,
button {
  border: 1px solid #d1d5db;
  border-radius: 6px;
  padding: 9px 10px;
}

.actions button:first-child,
.token-row button {
  color: #ffffff;
  background: #2563eb;
  border-color: #2563eb;
}

.success {
  color: #047857;
}

.error {
  color: #b91c1c;
}

@media (max-width: 900px) {
  .admin-layout,
  .number-grid {
    grid-template-columns: 1fr;
  }
}
</style>
