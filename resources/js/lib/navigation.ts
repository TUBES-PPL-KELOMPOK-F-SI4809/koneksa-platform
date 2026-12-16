import { useMemo } from "react";
import { router, usePage } from "@inertiajs/react";

/**
 * Pengganti `next/navigation` di atas router Inertia agar komponen hasil porting dari
 * referensi Next.js tetap memakai API yang sama (pathname, search params, push/replace).
 */
export function usePathname(): string {
  return usePage().url.split("?")[0] ?? "/";
}

export function useSearchParams(): URLSearchParams {
  const url = usePage().url;
  return useMemo(() => new URLSearchParams(url.split("?")[1] ?? ""), [url]);
}

type NavOptions = { scroll?: boolean };

export function useRouter() {
  return useMemo(
    () => ({
      push: (href: string, opts?: NavOptions) =>
        router.visit(href, { preserveScroll: opts?.scroll === false }),
      replace: (href: string, opts?: NavOptions) =>
        router.visit(href, {
          replace: true,
          preserveState: true,
          preserveScroll: opts?.scroll === false,
        }),
      refresh: () => router.reload(),
      back: () => window.history.back(),
      prefetch: (_href: string) => undefined,
    }),
    [],
  );
}
