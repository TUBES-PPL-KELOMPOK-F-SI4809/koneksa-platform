import { Link } from "@inertiajs/react";
import { cn } from "@/lib/utils";
import type { Paginated } from "@/lib/laravel";

function formatPageLabel(raw: string): string {
  if (raw.includes("Previous") || raw.includes("&laquo;")) return "Sebelumnya";
  if (raw.includes("Next") || raw.includes("&raquo;")) return "Berikutnya";
  return raw;
}

/** Navigasi halaman untuk paginator Laravel; label HTML bawaan diganti teks Indonesia. */
export function Pagination({ page, className }: { page: Pick<Paginated<unknown>, "links" | "last_page">; className?: string }) {
  if (page.last_page <= 1) return null;
  return (
    <nav aria-label="Halaman" className={cn("flex flex-wrap items-center justify-center gap-1.5", className)}>
      {page.links.map((l, i) =>
        l.url ? (
          <Link
            key={i}
            href={l.url}
            preserveScroll
            preserveState
            aria-current={l.active ? "page" : undefined}
            className={cn(
              "inline-flex h-8 min-w-8 items-center justify-center rounded-full px-3 text-xs font-medium",
              l.active ? "bg-primary text-primary-foreground" : "border border-hairline bg-card text-ink hover:border-primary hover:text-primary",
            )}
          >
            {formatPageLabel(l.label)}
          </Link>
        ) : (
          <span key={i} className="inline-flex h-8 min-w-8 items-center justify-center px-2 text-xs text-ink-subtle">
            {formatPageLabel(l.label)}
          </span>
        ),
      )}
    </nav>
  );
}
