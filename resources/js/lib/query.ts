import { useRef, useState } from "react";
import axios from "axios";
import { router, usePage } from "@inertiajs/react";
import { MUTATIONS } from "@/lib/trpc/routes";
import type { MutationCallbacks, ProcOptions, Typed } from "@/lib/trpc/client";

/**
 * Pengganti minimal TanStack Query di atas Inertia:
 * - Data baca datang dari prop halaman `queries[endpoint]` yang disiapkan controller Laravel.
 *   Bila input filter berbeda dari `queryInputs[endpoint]`, props dimuat ulang dengan filter
 *   tersebut sebagai query string (URL tetap bisa dibagikan).
 * - Aksi dikirim ke endpoint Laravel lewat router Inertia; respons redirect membawa props
 *   terbaru sehingga invalidasi cache tidak diperlukan.
 */
export class ActionError extends Error {
  constructor(
    message: string,
    public errors: Record<string, string> = {},
  ) {
    super(message);
  }
}

type PageWithQueries = {
  queries?: Record<string, unknown>;
  queryInputs?: Record<string, unknown>;
  flash?: { result?: unknown; actionError?: string | null };
};

const clean = (input?: Record<string, unknown>) =>
  Object.fromEntries(
    Object.entries(input ?? {}).filter(([, v]) => v !== undefined && v !== null && v !== ""),
  );
/** Bandingkan input sebagai string (query string tidak membedakan `true`/"true", 1/"1"). */
const normalize = (v: Record<string, unknown>) =>
  JSON.stringify(
    Object.keys(v)
      .sort()
      .map((k) => [k, String(v[k])]),
  );
const same = (a: Record<string, unknown>, b: Record<string, unknown>) => normalize(a) === normalize(b);

type QueryOpts<O, S> = Partial<ProcOptions> &
  Typed<O, unknown> & {
    enabled?: boolean;
    select?: (data: O) => S;
    placeholderData?: unknown;
    initialData?: O;
    refetchInterval?: number | false;
  };

export function useQuery<O, S = O>(opts: QueryOpts<O, S>) {
  const props = usePage<PageWithQueries>().props;
  const endpoint = opts.endpoint ?? "";
  const enabled = opts.enabled !== false && !!endpoint;
  const want = clean(opts.input);
  const have = props.queryInputs?.[endpoint];
  const [fetching, setFetching] = useState(false);
  const requested = useRef<string | null>(null);

  if (enabled && have !== undefined && !same(clean(have as Record<string, unknown>), want)) {
    const key = JSON.stringify(want);
    if (requested.current !== key) {
      requested.current = key;
      queueMicrotask(() => {
        setFetching(true);
        router.get(window.location.pathname, want as Record<string, string>, {
          only: ["queries", "queryInputs"],
          preserveState: true,
          preserveScroll: true,
          replace: true,
          onFinish: () => setFetching(false),
        });
      });
    }
  }

  const raw = props.queries?.[endpoint] ?? opts.initialData;
  const data = (raw !== undefined && opts.select ? opts.select(raw as O) : raw) as S | undefined;
  const hasData = data !== undefined;
  return {
    data,
    isPending: enabled && !hasData,
    isLoading: enabled && !hasData,
    isFetching: fetching,
    isPlaceholderData: fetching,
    isSuccess: hasData,
    isError: false,
    error: null as Error | null,
    status: hasData ? "success" : "pending",
    refetch: () =>
      new Promise<void>((resolve) =>
        router.reload({ only: ["queries", "queryInputs"], onFinish: () => resolve() }),
      ),
  };
}

export const useHydratedQuery = useQuery;
export const useHydrated = () => true;
export const keepPreviousData = <T,>(previous: T) => previous;

type Callbacks<TData, TVars> = MutationCallbacks<TData, TVars, any>;

export function useMutation<TData, TVars>(
  opts: Partial<ProcOptions> & Typed<TData, TVars> & Callbacks<TData, TVars>,
) {
  const [isPending, setPending] = useState(false);
  const [variables, setVariables] = useState<TVars | undefined>();
  const [error, setError] = useState<ActionError | null>(null);

  function mutateAsync(input: TVars, cb: Callbacks<TData, TVars> = {}): Promise<TData> {
    const route = MUTATIONS[opts.endpoint ?? ""]?.((input ?? {}) as unknown as Record<string, unknown>);
    if (!route) return Promise.reject(new ActionError(`Aksi ${opts.endpoint} belum tersedia`));
    setPending(true);
    setVariables(input);
    setError(null);
    // onMutate referensi bisa async (optimistic update); di sini cukup dijalankan.
    const ctx = undefined;
    void opts.onMutate?.(input);
    let result: TData | undefined;
    let failure: ActionError | null = null;

    const fail = (err: ActionError) => {
      failure = err;
      setError(err);
      opts.onError?.(err, input, ctx);
      cb.onError?.(err, input, ctx);
    };
    const succeed = (data: TData) => {
      result = data;
      opts.onSuccess?.(data, input, ctx);
      cb.onSuccess?.(data, input, ctx);
    };
    const settle = () => {
      setPending(false);
      opts.onSettled?.(result, failure, input, ctx);
      cb.onSettled?.(result, failure, input, ctx);
    };
    const body = (route.data ?? input ?? {}) as Record<string, any>;

    if (route.kind === "json") {
      const hasFile = Object.values(body).some((v) => v instanceof Blob);
      return axios
        .request<TData>({
          method: route.method,
          url: route.url,
          data: hasFile ? toFormData(body) : body,
          headers: { Accept: "application/json" },
        })
        .then((res) => {
          succeed(res.data);
          return res.data;
        })
        .catch((e) => {
          const errs = Object.fromEntries(
            Object.entries(e.response?.data?.errors ?? {}).map(([k, v]) => [k, (v as string[])[0]]),
          ) as Record<string, string>;
          const err = new ActionError(
            Object.values(errs)[0] || e.response?.data?.message || "Terjadi kesalahan. Coba lagi.",
            errs,
          );
          fail(err);
          throw err;
        })
        .finally(settle);
    }

    return new Promise<TData>((resolve, reject) => {
      router[route.method](route.url, body, {
        preserveScroll: true,
        preserveState: true,
        headers: { "X-Koneksa-Action": "1" },
        onSuccess: (page) => {
          const flash = (page.props as PageWithQueries).flash;
          if (flash?.actionError) {
            const err = new ActionError(flash.actionError);
            fail(err);
            reject(err);
            return;
          }
          const data = (flash?.result ?? null) as TData;
          succeed(data);
          resolve(data);
        },
        onError: (errors) => {
          const errs = errors as Record<string, string>;
          const err = new ActionError(Object.values(errs)[0] ?? "Periksa kembali isian Anda.", errs);
          fail(err);
          reject(err);
        },
        onFinish: settle,
      });
    }).catch((e) => {
      if (!(e instanceof ActionError)) throw e;
      return Promise.reject(e);
    });
  }

  return {
    mutate: (input: TVars, cb?: Callbacks<TData, TVars>) => {
      mutateAsync(input, cb).catch(() => undefined);
    },
    mutateAsync,
    isPending,
    variables,
    error,
    reset: () => setError(null),
  };
}

function toFormData(body: Record<string, any>) {
  const fd = new FormData();
  for (const [k, v] of Object.entries(body)) if (v !== undefined && v !== null) fd.append(k, v);
  return fd;
}

/** Cache query tidak ada di Inertia; operasi cache menjadi no-op yang aman. */
export function useQueryClient() {
  return {
    invalidateQueries: (_?: unknown) => Promise.resolve(),
    cancelQueries: (_?: unknown) => Promise.resolve(),
    prefetchQuery: (_?: unknown) => Promise.resolve(),
    // eslint-disable-next-line @typescript-eslint/no-explicit-any -- pembaruan optimistis referensi diabaikan
    setQueryData: (_k?: unknown, _v?: any) => undefined,
    getQueryData: <T,>(_?: unknown): T | undefined => undefined,
    getQueriesData: (_?: unknown) => [] as [unknown[], unknown][],
    setQueriesData: (_f?: unknown, _u?: unknown) => [] as [unknown, unknown][],
    clear: () => undefined,
  };
}
