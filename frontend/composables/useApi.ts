type ApiOptions = {
  method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
  body?: Record<string, unknown>;
  token?: string;
  query?: Record<string, string | number | undefined | null>;
};

export const useApi = () => {
  const config = useRuntimeConfig();

  const request = async <T>(path: string, options: ApiOptions = {}) => {
    const headers: Record<string, string> = {
      Accept: 'application/json',
    };

    if (options.body) {
      headers['Content-Type'] = 'application/json';
    }

    if (options.token) {
      headers.Authorization = `Bearer ${options.token}`;
    }

    return await $fetch<T>(path, {
      baseURL: config.public.apiBase,
      method: options.method || 'GET',
      body: options.body,
      query: options.query,
      headers,
    });
  };

  return { request };
};
