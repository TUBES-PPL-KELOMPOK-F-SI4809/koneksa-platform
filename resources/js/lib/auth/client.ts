import axios, { AxiosError } from "axios";
import { router } from "@inertiajs/react";

/**
 * Pengganti klien Better Auth referensi di atas endpoint autentikasi Laravel (Breeze).
 * Permintaan dikirim sebagai JSON sehingga hasilnya `{ data, error }` seperti referensi;
 * setelah berhasil, komponen memanggil navigasi Inertia untuk memuat sesi baru.
 */
type AuthError = { status: number; message: string; errors: Record<string, string> };
type AuthResult<T> = { data: T | null; error: AuthError | null };

async function call<T>(method: "post" | "put" | "patch" | "delete", url: string, body?: object): Promise<AuthResult<T>> {
  try {
    const res = await axios.request<T>({ method, url, data: body, headers: { Accept: "application/json" } });
    return { data: res.data, error: null };
  } catch (err) {
    const e = err as AxiosError<{ message?: string; errors?: Record<string, string[]> }>;
    const errors = Object.fromEntries(
      Object.entries(e.response?.data?.errors ?? {}).map(([k, v]) => [k, v[0] ?? ""]),
    );
    return {
      data: null,
      error: {
        status: e.response?.status ?? 0,
        message: Object.values(errors)[0] || e.response?.data?.message || "Terjadi kesalahan",
        errors,
      },
    };
  }
}

type LoginData = { user: { role: string }; next: string | null };

export const signIn = {
  email: (input: { email: string; password: string }) => call<LoginData>("post", "/login", input),
};

export const signUp = {
  email: (input: { name: string; email: string; password: string; role: string; callbackURL?: string }) =>
    call<LoginData>("post", "/register", { ...input, password_confirmation: input.password }),
};

export async function signOut(): Promise<AuthResult<null>> {
  return new Promise((resolve) => {
    router.post("/logout", {}, {
      onSuccess: () => resolve({ data: null, error: null }),
      onError: () => resolve({ data: null, error: { status: 500, message: "Gagal keluar", errors: {} } }),
    });
  });
}

export const authClient = {
  requestPasswordReset: (input: { email: string; redirectTo?: string }) =>
    call<{ status: string }>("post", "/lupa-password", { email: input.email }),
  resetPassword: (input: { newPassword: string; token: string; email?: string }) =>
    call<{ status: string }>("post", "/reset-password", {
      token: input.token,
      email: input.email,
      password: input.newPassword,
      password_confirmation: input.newPassword,
    }),
  sendVerificationEmail: (_input?: { email?: string; callbackURL?: string }) =>
    call<{ status: string }>("post", "/email/verification-notification"),
  changePassword: (input: { currentPassword: string; newPassword: string; revokeOtherSessions?: boolean }) =>
    call<null>("put", "/password", {
      current_password: input.currentPassword,
      password: input.newPassword,
      password_confirmation: input.newPassword,
    }),
  updateUser: (input: { name: string }) => call<null>("patch", "/profile", input),
};
