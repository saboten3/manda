<template>
  <div>
    <header class="site-header">
      <NuxtLink to="/projects" class="brand">M&A 案件情報</NuxtLink>
      <nav>
        <NuxtLink to="/projects">案件一覧</NuxtLink>
        <NuxtLink to="/mypage">マイページ</NuxtLink>
        <NuxtLink to="/admin/projects">案件管理</NuxtLink>
        <NuxtLink to="/admin/inquiries">問い合わせ</NuxtLink>
        <NuxtLink to="/admin/negotiations">商談</NuxtLink>
        <NuxtLink to="/admin/documents">資料</NuxtLink>
        <NuxtLink to="/admin/document-requests">資料請求</NuxtLink>
        <NuxtLink to="/admin/users">ユーザー</NuxtLink>
        <NuxtLink to="/admin/activity-logs">ログ</NuxtLink>
      </nav>
    </header>
    <NuxtPage />
  </div>
</template>

<style>
body {
  margin: 0;
  color: #1f2937;
  background: #f8fafc;
  font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
}

a {
  color: inherit;
  text-decoration: none;
}

.site-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 24px;
  background: #ffffff;
  border-bottom: 1px solid #e5e7eb;
}

.brand {
  font-weight: 700;
}

nav {
  display: flex;
  gap: 16px;
  font-size: 14px;
}

main {
  width: min(1120px, calc(100% - 32px));
  margin: 24px auto;
}

button,
input,
select,
textarea {
  font: inherit;
}

button {
  cursor: pointer;
}
</style>
