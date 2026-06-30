<script setup lang="ts">
type Project = {
  id: number;
  title: string;
  description: string;
  industry?: { id: number; name: string };
  area?: { id: number; name: string };
  sales_amount: number;
  asking_price: number;
  employee_count: number;
};

type ProjectResponse = {
  data: Project[];
  meta: {
    current_page: number;
    last_page: number;
    total: number;
  };
};

const route = useRoute();
const router = useRouter();
const { request } = useApi();

useSeoMeta({
  title: '案件一覧 | M&A 案件情報',
  description: '業種、地域、売上規模、譲渡希望価格からM&A案件を検索できます。',
  ogTitle: '案件一覧 | M&A 案件情報',
  ogDescription: 'M&A案件の一覧・検索ページです。',
});

const filters = reactive({
  keyword: String(route.query.keyword || ''),
  industry_id: String(route.query.industry_id || ''),
  area_id: String(route.query.area_id || ''),
  sales_range: String(route.query.sales_range || ''),
  price_range: String(route.query.price_range || ''),
});

const salesRanges: Record<string, { label: string; min?: number; max?: number }> = {
  small: { label: '1億円未満', max: 100_000_000 },
  middle: { label: '1億円以上 5億円未満', min: 100_000_000, max: 500_000_000 },
  large: { label: '5億円以上', min: 500_000_000 },
};

const priceRanges: Record<string, { label: string; min?: number; max?: number }> = {
  low: { label: '5,000万円未満', max: 50_000_000 },
  middle: { label: '5,000万円以上 3億円未満', min: 50_000_000, max: 300_000_000 },
  high: { label: '3億円以上', min: 300_000_000 },
};

const { data: industries } = await useAsyncData('industries', () => request<{ data: Array<{ id: number; name: string }> }>('/industries'));
const { data: areas } = await useAsyncData('areas', () => request<{ data: Array<{ id: number; name: string }> }>('/areas'));

const apiQuery = computed(() => {
  const sales = salesRanges[filters.sales_range] || {};
  const price = priceRanges[filters.price_range] || {};

  return {
    page: Number(route.query.page || 1),
    keyword: filters.keyword || undefined,
    industry_id: filters.industry_id || undefined,
    area_id: filters.area_id || undefined,
    sales_min: sales.min,
    sales_max: sales.max,
    price_min: price.min,
    price_max: price.max,
  };
});

const { data: projects, pending, refresh } = await useAsyncData(
  'projects',
  () => request<ProjectResponse>('/projects', { query: apiQuery.value }),
  { watch: [() => route.fullPath] },
);

watch(
  () => route.query,
  () => {
    filters.keyword = String(route.query.keyword || '');
    filters.industry_id = String(route.query.industry_id || '');
    filters.area_id = String(route.query.area_id || '');
    filters.sales_range = String(route.query.sales_range || '');
    filters.price_range = String(route.query.price_range || '');
  },
);

const search = async () => {
  await router.push({
    query: {
      keyword: filters.keyword || undefined,
      industry_id: filters.industry_id || undefined,
      area_id: filters.area_id || undefined,
      sales_range: filters.sales_range || undefined,
      price_range: filters.price_range || undefined,
      page: undefined,
    },
  });
  await refresh();
};

const movePage = async (page: number) => {
  await router.push({ query: { ...route.query, page } });
};

const formatYen = (value: number) => new Intl.NumberFormat('ja-JP', { style: 'currency', currency: 'JPY' }).format(value);
</script>

<template>
  <main>
    <h1>案件一覧</h1>

    <form class="search-form" @submit.prevent="search">
      <input v-model="filters.keyword" placeholder="キーワード" />
      <select v-model="filters.industry_id">
        <option value="">業種すべて</option>
        <option v-for="industry in industries?.data" :key="industry.id" :value="industry.id">
          {{ industry.name }}
        </option>
      </select>
      <select v-model="filters.area_id">
        <option value="">地域すべて</option>
        <option v-for="area in areas?.data" :key="area.id" :value="area.id">
          {{ area.name }}
        </option>
      </select>
      <select v-model="filters.sales_range">
        <option value="">売上すべて</option>
        <option v-for="(range, key) in salesRanges" :key="key" :value="key">
          {{ range.label }}
        </option>
      </select>
      <select v-model="filters.price_range">
        <option value="">譲渡価格すべて</option>
        <option v-for="(range, key) in priceRanges" :key="key" :value="key">
          {{ range.label }}
        </option>
      </select>
      <button type="submit">検索</button>
    </form>

    <p v-if="pending">読み込み中...</p>
    <template v-else>
      <p class="result-count">{{ projects?.meta.total || 0 }}件</p>
      <div class="project-grid">
        <NuxtLink v-for="project in projects?.data" :key="project.id" :to="`/projects/${project.id}`" class="project-card">
          <strong>{{ project.title }}</strong>
          <p>{{ project.description }}</p>
          <dl>
            <div><dt>業種</dt><dd>{{ project.industry?.name }}</dd></div>
            <div><dt>地域</dt><dd>{{ project.area?.name }}</dd></div>
            <div><dt>売上</dt><dd>{{ formatYen(project.sales_amount) }}</dd></div>
            <div><dt>希望価格</dt><dd>{{ formatYen(project.asking_price) }}</dd></div>
          </dl>
        </NuxtLink>
      </div>

      <div v-if="projects?.meta && projects.meta.last_page > 1" class="pagination">
        <button type="button" :disabled="projects.meta.current_page <= 1" @click="movePage(projects.meta.current_page - 1)">前へ</button>
        <span>{{ projects.meta.current_page }} / {{ projects.meta.last_page }}</span>
        <button type="button" :disabled="projects.meta.current_page >= projects.meta.last_page" @click="movePage(projects.meta.current_page + 1)">次へ</button>
      </div>
    </template>
  </main>
</template>

<style scoped>
h1 {
  font-size: 28px;
}

.search-form {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
  margin: 20px 0;
}

.search-form input,
.search-form select,
.search-form button,
.pagination button {
  min-height: 40px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  padding: 0 12px;
  background: #ffffff;
}

.search-form button,
.pagination button {
  color: #ffffff;
  background: #2563eb;
  border-color: #2563eb;
}

.pagination button:disabled {
  cursor: not-allowed;
  opacity: 0.45;
}

.result-count {
  color: #64748b;
}

.project-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.project-card {
  display: block;
  min-height: 240px;
  padding: 18px;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
}

.project-card p {
  display: -webkit-box;
  overflow: hidden;
  min-height: 72px;
  color: #4b5563;
  -webkit-line-clamp: 3;
  -webkit-box-orient: vertical;
}

dl {
  display: grid;
  gap: 8px;
  margin: 0;
  font-size: 14px;
}

dl div {
  display: flex;
  justify-content: space-between;
  gap: 12px;
}

dt {
  color: #6b7280;
}

dd {
  margin: 0;
  font-weight: 600;
}

.pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  margin: 24px 0;
}

@media (max-width: 760px) {
  .search-form,
  .project-grid {
    grid-template-columns: 1fr;
  }
}
</style>
