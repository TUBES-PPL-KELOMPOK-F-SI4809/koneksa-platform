import type { Api } from "@/lib/types-router";
import type { ActionError } from "@/lib/query";

/**
 * Pengganti `useTRPC()` referensi. Mengembalikan "opsi" ringan (nama prosedur + input) yang
 * dibaca oleh `useQuery`/`useMutation` di `@/lib/query`; tidak ada klien tRPC sungguhan.
 */
export type ProcOptions = {
  endpoint: string;
  input?: Record<string, unknown>;
  queryKey: unknown[];
  [k: string]: unknown;
};

/** Penanda tipe (tidak ada nilai runtime) agar hook bisa menurunkan tipe data & variabel. */
export type Typed<O, I> = { __data?: O; __vars?: I };

export type MutationCallbacks<O, I, C = unknown> = {
  onMutate?: (variables: I) => C | Promise<C>;
  onSuccess?: (data: O, variables: I, context: Awaited<C> | undefined) => void;
  onError?: (err: ActionError, variables: I, context: Awaited<C> | undefined) => void;
  onSettled?: (data: O | undefined, err: ActionError | null, variables: I, context: Awaited<C> | undefined) => void;
};

type In<I> = I extends void ? Record<string, never> | undefined : I;

type Proc<I, O> = {
  queryOptions: (input?: In<I>, opts?: object) => ProcOptions & Typed<O, I>;
  mutationOptions: <C = unknown>(opts?: MutationCallbacks<O, I, C>) => ProcOptions & Typed<O, I> & MutationCallbacks<O, I, any>;
  queryKey: (input?: In<I>) => unknown[];
  queryFilter: (input?: In<I>) => { queryKey: unknown[] };
  pathKey: () => unknown[];
};

type Trpc = {
  [N in keyof Api]: {
    [P in keyof Api[N]]: Api[N][P] extends { input: infer I; output: infer O } ? Proc<I, O> : never;
  } & { pathKey: () => unknown[] };
};

function proc(endpoint: string): Proc<any, any> {
  return {
    queryOptions: (input, opts) => ({
      ...(opts ?? {}),
      endpoint,
      input: input as Record<string, unknown> | undefined,
      queryKey: [endpoint, input ?? null],
    }),
    mutationOptions: (opts) => ({ ...(opts ?? {}), endpoint, queryKey: [endpoint] }),
    queryKey: (input) => [endpoint, input ?? null],
    queryFilter: (input) => ({ queryKey: [endpoint, input ?? null] }),
    pathKey: () => [endpoint],
  };
}

const trpc = new Proxy({} as Trpc, {
  get: (_, ns: string) =>
    new Proxy({}, {
      get: (__, name: string) => (name === "pathKey" ? () => [ns] : proc(`${ns}.${name}`)),
    }),
});

export function useTRPC(): Trpc {
  return trpc;
}
