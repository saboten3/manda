<script setup lang="ts">
const { request } = useApi();
const mode = ref<'login' | 'register'>('login');
const name = ref('');
const email = ref('admin@example.com');
const password = ref('password');
const token = ref('');
const errorMessage = ref('');
const successMessage = ref('');

const submit = async () => {
  errorMessage.value = '';
  successMessage.value = '';

  try {
    const response = await request<{ token: string }> (mode.value === 'login' ? '/login' : '/register', {
      method: 'POST',
      body: {
        ...(mode.value === 'register' ? { name: name.value } : {}),
        email: email.value,
        password: password.value,
      },
    });
    token.value = response.token;
    localStorage.setItem('api_token', response.token);
    successMessage.value = 'ログイン状態を保存しました。';
  } catch {
    errorMessage.value = mode.value === 'login' ? 'ログインに失敗しました。' : '会員登録に失敗しました。';
  }
};

const logout = async () => {
  errorMessage.value = '';
  try {
    await request('/logout', { method: 'POST', token: localStorage.getItem('api_token') || '' });
  } catch {
    // ローカルトークン削除を優先するため、APIエラーは握りつぶします。
  }
  localStorage.removeItem('api_token');
  token.value = '';
  successMessage.value = 'ログアウトしました。';
};
</script>

<template>
  <main>
    <section class="login-panel">
      <h1>{{ mode === 'login' ? 'ログイン' : '会員登録' }}</h1>
      <div class="tabs">
        <button type="button" :class="{ active: mode === 'login' }" @click="mode = 'login'">ログイン</button>
        <button type="button" :class="{ active: mode === 'register' }" @click="mode = 'register'">会員登録</button>
      </div>
      <input v-if="mode === 'register'" v-model="name" placeholder="氏名" />
      <input v-model="email" type="email" placeholder="メールアドレス" />
      <input v-model="password" type="password" placeholder="パスワード" />
      <button type="button" @click="submit">{{ mode === 'login' ? 'ログイン' : '登録' }}</button>
      <button type="button" class="secondary" @click="logout">ログアウト</button>
      <p v-if="successMessage" class="success">{{ successMessage }}</p>
      <p v-if="errorMessage" class="error">{{ errorMessage }}</p>
    </section>
  </main>
</template>

<style scoped>
.login-panel {
  display: grid;
  gap: 12px;
  max-width: 480px;
  padding: 24px;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
}

.tabs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
}

input,
button {
  border: 1px solid #d1d5db;
  border-radius: 6px;
  padding: 10px 12px;
}

button {
  color: #ffffff;
  background: #2563eb;
  border-color: #2563eb;
}

.tabs button,
.secondary {
  color: #1f2937;
  background: #ffffff;
  border-color: #d1d5db;
}

.tabs .active {
  color: #ffffff;
  background: #1f2937;
  border-color: #1f2937;
}

.success {
  color: #047857;
}

.error {
  color: #b91c1c;
}
</style>
