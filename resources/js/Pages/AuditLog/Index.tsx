import { Fragment, useState, type FormEvent } from "react";
import { router } from "@inertiajs/react";
import { ScrollText, Search } from "lucide-react";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { Pagination } from "@/components/koneksa/Pagination";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Select } from "@/components/ui/select";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import ShellLayout from "@/layouts/ShellLayout";
import { dateTime, type Paginated } from "@/lib/laravel";

type Log = {
  id: number;
  created_at: string;
  actor: { name: string; email: string } | null;
  actor_role: string | null;
  module: string;
  action: string;
  description: string;
  ip_address: string | null;
  metadata: Record<string, unknown> | null;
  auditable_type: string | null;
  auditable_id: number | null;
};
type F = { search: string; module: string; action: string; actor_role: string; date_from: string; date_to: string };

/** Audit trail tindakan kritis (khusus Superadmin). */
export default function AuditLogIndex({ logs, filters, modules }: { logs: Paginated<Log>; filters: Partial<F>; modules: string[] }) {
  const empty: F = { search: "", module: "", action: "", actor_role: "", date_from: "", date_to: "" };
  const [f, setF] = useState<F>({ ...empty, ...Object.fromEntries(Object.entries(filters).filter(([, v]) => v != null)) });
  const [open, setOpen] = useState<number | null>(null);
  const go = (v: F) =>
    router.get("/admin/audit-logs", Object.fromEntries(Object.entries(v).filter(([, x]) => x)), { preserveState: true, replace: true });
  const set = (k: keyof F, v: string) => setF((p) => ({ ...p, [k]: v }));
  const submit = (e: FormEvent) => {
    e.preventDefault();
    go(f);
  };

  return (
    <ShellLayout title="Audit trail">
      <PageHeader
        title="Audit trail"
        description="Riwayat tindakan kritis dan perubahan administratif KONEKSA."
        icon={ScrollText}
        actions={<StatusBadge tone="primary">{logs.total} entri</StatusBadge>}
      />
      <Card>
        <CardContent>
          <form onSubmit={submit} className="mb-4 grid gap-3 md:grid-cols-3 xl:grid-cols-[minmax(0,1fr)_160px_160px_150px_150px_auto_auto]">
            <div className="relative md:col-span-3 xl:col-span-1">
              <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" aria-hidden="true" />
              <Input
                type="search"
                value={f.search}
                onChange={(e) => set("search", e.target.value)}
                placeholder="Nama, email, IP, atau deskripsi"
                className="pl-9"
                aria-label="Cari log"
              />
            </div>
            <Select
              aria-label="Modul"
              value={f.module}
              onValueChange={(v) => set("module", v)}
              options={[{ value: "", label: "Semua modul" }, ...modules.map((m) => ({ value: m, label: m }))]}
            />
            <Select
              aria-label="Peran aktor"
              value={f.actor_role}
              onValueChange={(v) => set("actor_role", v)}
              options={[
                { value: "", label: "Semua peran" },
                { value: "admin", label: "Superadmin" },
                { value: "pemda", label: "Pemda" },
                { value: "mitra", label: "Mitra" },
                { value: "umkm", label: "UMKM" },
              ]}
            />
            <Input type="date" aria-label="Dari tanggal" value={f.date_from} onChange={(e) => set("date_from", e.target.value)} />
            <Input type="date" aria-label="Sampai tanggal" value={f.date_to} onChange={(e) => set("date_to", e.target.value)} />
            <Button type="submit">Terapkan</Button>
            <Button
              type="button"
              variant="ghost"
              onClick={() => {
                setF(empty);
                go(empty);
              }}
            >
              Reset
            </Button>
          </form>
          {logs.data.length ? (
            <>
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>Waktu</TableHead>
                    <TableHead>Aktor</TableHead>
                    <TableHead>Modul & aksi</TableHead>
                    <TableHead>Deskripsi</TableHead>
                    <TableHead>IP</TableHead>
                    <TableHead className="text-right">Detail</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {logs.data.map((l) => (
                    <Fragment key={l.id}>
                      <TableRow>
                        <TableCell className="whitespace-nowrap text-xs">{dateTime(l.created_at)}</TableCell>
                        <TableCell>
                          <p className="font-medium text-ink">{l.actor?.name ?? "Sistem / terhapus"}</p>
                          <p className="text-xs text-ink-muted">
                            {l.actor_role ?? "-"}
                            {l.actor?.email ? ` · ${l.actor.email}` : ""}
                          </p>
                        </TableCell>
                        <TableCell>
                          <StatusBadge tone="primary" dot={false}>
                            {l.module}
                          </StatusBadge>
                          <p className="mt-1 font-mono text-xs text-ink-muted">{l.action}</p>
                        </TableCell>
                        <TableCell className="max-w-sm whitespace-normal break-words">{l.description}</TableCell>
                        <TableCell className="font-mono text-xs">{l.ip_address ?? "-"}</TableCell>
                        <TableCell className="text-right">
                          {l.metadata ? (
                            <Button size="sm" variant="ghost" aria-expanded={open === l.id} onClick={() => setOpen(open === l.id ? null : l.id)}>
                              {open === l.id ? "Tutup" : "Metadata"}
                            </Button>
                          ) : (
                            "-"
                          )}
                        </TableCell>
                      </TableRow>
                      {open === l.id && l.metadata ? (
                        <TableRow>
                          <TableCell colSpan={6} className="bg-muted/50">
                            <p className="mb-2 text-xs text-ink-muted">
                              Target: {l.auditable_type ?? "-"} #{l.auditable_id ?? "-"}
                            </p>
                            <pre className="overflow-x-auto rounded-lg bg-card p-3 text-xs">{JSON.stringify(l.metadata, null, 2)}</pre>
                          </TableCell>
                        </TableRow>
                      ) : null}
                    </Fragment>
                  ))}
                </TableBody>
              </Table>
              <Pagination page={logs} className="mt-4" />
            </>
          ) : (
            <EmptyState title="Tidak ada catatan" description="Tidak ada audit trail yang sesuai dengan filter." />
          )}
        </CardContent>
      </Card>
    </ShellLayout>
  );
}
