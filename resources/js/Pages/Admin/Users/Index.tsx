import { useState, type FormEvent } from "react";
import { router, useForm, usePage } from "@inertiajs/react";
import { MoreHorizontal, Search, ShieldCheck, Trash2, UserCheck, UserPlus, Users, UserX } from "lucide-react";
import { toast } from "sonner";
import { ConfirmDialog } from "@/components/koneksa/ConfirmDialog";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { Field } from "@/components/koneksa/Field";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { Pagination } from "@/components/koneksa/Pagination";
import { StatCard } from "@/components/koneksa/StatCard";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from "@/components/ui/dropdown-menu";
import { Input } from "@/components/ui/input";
import { Select } from "@/components/ui/select";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import ShellLayout from "@/layouts/ShellLayout";
import type { Tone } from "@/lib/domain";
import { visit, type Paginated } from "@/lib/laravel";

type Role = "admin" | "pemda" | "mitra" | "umkm";
type U = {
  id: number;
  name: string;
  email: string;
  phone: string | null;
  role: Role;
  account_status: "enabled" | "disabled";
  must_change_password: boolean;
};
type Props = {
  users: Paginated<U>;
  filters: { search?: string; role?: string; account_status?: string };
  summary: { total: number; enabled: number; disabled: number; pemda: number };
};

const ROLE: Record<Role, { label: string; tone: Tone }> = {
  admin: { label: "Superadmin", tone: "secondary" },
  pemda: { label: "Pemda", tone: "primary" },
  mitra: { label: "Mitra Industri", tone: "info" },
  umkm: { label: "Pelaku UMKM", tone: "success" },
};

function CreatePemdaDialog({ open, onOpenChange }: { open: boolean; onOpenChange: (o: boolean) => void }) {
  const form = useForm({ name: "", email: "", phone: "", password: "", password_confirmation: "" });
  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.post("/admin/users/pemda", {
      preserveScroll: true,
      onSuccess: () => {
        form.reset();
        onOpenChange(false);
        toast.success("Akun Pemda dibuat. Petugas wajib mengganti kata sandi saat login pertama.");
      },
    });
  };
  const field = (k: keyof typeof form.data, label: string, type = "text", required = true) => (
    <Field id={`pemda-${k}`} label={label} required={required} error={form.errors[k]}>
      <Input
        id={`pemda-${k}`}
        type={type}
        required={required}
        value={form.data[k]}
        onChange={(e) => form.setData(k, e.target.value)}
        autoComplete={type === "password" ? "new-password" : undefined}
      />
    </Field>
  );
  return (
    <Dialog open={open} onOpenChange={(o) => !form.processing && onOpenChange(o)}>
      <DialogContent>
        <form onSubmit={submit} className="flex flex-col gap-4">
          <DialogHeader>
            <DialogTitle>Buat akun petugas Pemda</DialogTitle>
            <DialogDescription>Akun Pemda wajib mengganti kata sandi sementara saat pertama masuk.</DialogDescription>
          </DialogHeader>
          {field("name", "Nama instansi / petugas")}
          {field("email", "Email kedinasan", "email")}
          {field("phone", "Nomor telepon", "tel", false)}
          <div className="grid gap-4 sm:grid-cols-2">
            {field("password", "Kata sandi sementara", "password")}
            {field("password_confirmation", "Konfirmasi", "password")}
          </div>
          <DialogFooter>
            <Button type="button" variant="outline" onClick={() => onOpenChange(false)} disabled={form.processing}>
              Batal
            </Button>
            <Button type="submit" disabled={form.processing}>
              Buat akun
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  );
}

/** KSA-38/39/40: manajemen status akun pengguna dan penyediaan akun Pemda. */
export default function AdminUsers({ users, filters, summary }: Props) {
  const me = usePage<{ auth: { user: { id: number } | null } }>().props.auth.user;
  const [f, setF] = useState({ search: filters.search ?? "", role: filters.role ?? "", account_status: filters.account_status ?? "" });
  const [creating, setCreating] = useState(false);
  const go = (v: typeof f) =>
    router.get("/admin/users", Object.fromEntries(Object.entries(v).filter(([, x]) => x)), { preserveState: true, replace: true });
  const set = (k: keyof typeof f, v: string) => {
    const next = { ...f, [k]: v };
    setF(next);
    if (k !== "search") go(next);
  };
  const toggle = (u: U) =>
    visit("patch", `/admin/users/${u.id}/status`, { account_status: u.account_status === "enabled" ? "disabled" : "enabled" })
      .then(() => toast.success("Status akun diperbarui dan dicatat di audit trail."))
      .catch((e: Error) => toast.error(e.message));

  return (
    <ShellLayout title="Manajemen pengguna">
      <PageHeader
        title="Manajemen pengguna"
        description="Kelola status aktif akun pengguna dan sediakan akun resmi Pemerintah Daerah."
        icon={Users}
        actions={
          <Button onClick={() => setCreating(true)}>
            <UserPlus /> Akun Pemda
          </Button>
        }
      />
      <div className="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Total pengguna" value={summary.total} icon={Users} />
        <StatCard label="Akun aktif" value={summary.enabled} icon={UserCheck} tone="success" />
        <StatCard label="Akun nonaktif" value={summary.disabled} icon={UserX} tone="error" />
        <StatCard label="Petugas Pemda" value={summary.pemda} icon={ShieldCheck} tone="secondary" />
      </div>
      <Card>
        <CardContent>
          <form
            onSubmit={(e) => {
              e.preventDefault();
              go(f);
            }}
            className="mb-4 grid gap-3 md:grid-cols-[minmax(0,1fr)_200px_200px]"
          >
            <div className="relative">
              <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" aria-hidden="true" />
              <Input
                type="search"
                value={f.search}
                onChange={(e) => set("search", e.target.value)}
                placeholder="Cari nama, email, atau telepon"
                className="pl-9"
                aria-label="Cari pengguna"
              />
            </div>
            <Select
              aria-label="Peran"
              value={f.role}
              onValueChange={(v) => set("role", v)}
              options={[{ value: "", label: "Semua peran" }, ...(Object.keys(ROLE) as Role[]).map((r) => ({ value: r, label: ROLE[r].label }))]}
            />
            <Select
              aria-label="Status akun"
              value={f.account_status}
              onValueChange={(v) => set("account_status", v)}
              options={[
                { value: "", label: "Semua status" },
                { value: "enabled", label: "Aktif" },
                { value: "disabled", label: "Nonaktif" },
              ]}
            />
          </form>
          {users.data.length ? (
            <>
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>Pengguna</TableHead>
                    <TableHead>Peran</TableHead>
                    <TableHead>Status</TableHead>
                    <TableHead>Telepon</TableHead>
                    <TableHead className="w-12">
                      <span className="sr-only">Aksi</span>
                    </TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {users.data.map((u) => (
                    <TableRow key={u.id}>
                      <TableCell>
                        <p className="font-medium text-ink">{u.name}</p>
                        <p className="text-xs text-ink-muted">{u.email}</p>
                      </TableCell>
                      <TableCell>
                        <StatusBadge tone={ROLE[u.role].tone}>{ROLE[u.role].label}</StatusBadge>
                      </TableCell>
                      <TableCell>
                        <div className="flex flex-wrap gap-1">
                          <StatusBadge tone={u.account_status === "enabled" ? "success" : "error"}>
                            {u.account_status === "enabled" ? "Aktif" : "Nonaktif"}
                          </StatusBadge>
                          {u.must_change_password ? <StatusBadge tone="warning">Wajib ganti sandi</StatusBadge> : null}
                        </div>
                      </TableCell>
                      <TableCell>{u.phone ?? "-"}</TableCell>
                      <TableCell>
                        {u.id !== me?.id ? (
                          <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                              <Button size="icon" variant="ghost" aria-label={`Aksi untuk ${u.name}`}>
                                <MoreHorizontal />
                              </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                              <DropdownMenuItem onSelect={() => toggle(u)}>
                                {u.account_status === "enabled" ? <UserX /> : <UserCheck />}
                                {u.account_status === "enabled" ? "Nonaktifkan" : "Aktifkan"}
                              </DropdownMenuItem>
                              <ConfirmDialog
                                trigger={
                                  <DropdownMenuItem onSelect={(e) => e.preventDefault()} className="text-error">
                                    <Trash2 /> Hapus akun
                                  </DropdownMenuItem>
                                }
                                title={`Hapus akun ${u.name}?`}
                                description="Akun dihapus secara lunak (soft delete) dan tercatat di audit trail."
                                confirmLabel="Hapus"
                                tone="destructive"
                                onConfirm={() =>
                                  visit("delete", `/admin/users/${u.id}`)
                                    .then(() => toast.success("Akun dihapus."))
                                    .catch((e: Error) => {
                                      toast.error(e.message);
                                      throw e;
                                    })
                                }
                              />
                            </DropdownMenuContent>
                          </DropdownMenu>
                        ) : (
                          <span className="text-xs text-ink-subtle">Anda</span>
                        )}
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
              <Pagination page={users} className="mt-4" />
            </>
          ) : (
            <EmptyState title="Tidak ada pengguna" description="Tidak ada pengguna yang sesuai dengan filter." />
          )}
        </CardContent>
      </Card>
      <CreatePemdaDialog open={creating} onOpenChange={setCreating} />
    </ShellLayout>
  );
}
