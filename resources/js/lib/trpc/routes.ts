/**
 * Peta prosedur tRPC referensi -> endpoint Laravel. Satu-satunya tempat yang perlu diubah
 * bila URL aksi berubah. `kind: "json"` dipakai untuk aksi yang mengembalikan data (unggah).
 */
type Input = Record<string, unknown>;
type Route = { method: "post" | "put" | "patch" | "delete"; url: string; kind?: "json"; data?: Input };

const id = (v: unknown) => encodeURIComponent(String(v ?? ""));
const omit = (input: Input, ...keys: string[]) =>
  Object.fromEntries(Object.entries(input).filter(([k]) => !keys.includes(k)));

export const MUTATIONS: Record<string, (input: Input) => Route> = {
  "organization.upsertProfile": () => ({ method: "post", url: "/app/profil" }),
  "organization.setPublished": () => ({ method: "post", url: "/app/profil/publikasi" }),
  "product.create": () => ({ method: "post", url: "/app/produk" }),
  "product.update": (i) => ({ method: "put", url: `/app/produk/${id(i.id)}`, data: i.data as Input }),
  "product.setArchived": (i) => ({ method: "post", url: `/app/produk/${id(i.id)}/arsip`, data: omit(i, "id") }),
  "need.create": () => ({ method: "post", url: "/app/kebutuhan" }),
  "need.update": (i) => ({ method: "put", url: `/app/kebutuhan/${id(i.id)}`, data: i.data as Input }),
  "need.setStatus": (i) => ({ method: "post", url: `/app/kebutuhan/${id(i.id)}/status`, data: omit(i, "id") }),
  "proposal.send": () => ({ method: "post", url: "/app/proposal" }),
  "proposal.respond": (i) => ({ method: "post", url: `/app/proposal/${id(i.id)}/respons`, data: omit(i, "id") }),
  "proposal.withdraw": (i) => ({ method: "post", url: `/app/proposal/${id(i.id)}/tarik`, data: {} }),
  "partnership.proposeAgreement": (i) => ({ method: "post", url: `/app/kemitraan/${id(i.partnershipId)}/kesepakatan`, data: omit(i, "partnershipId") }),
  "partnership.approveAgreement": (i) => ({ method: "post", url: `/app/kemitraan/${id(i.partnershipId ?? i.id)}/kesepakatan/setujui`, data: omit(i, "partnershipId", "id") }),
  "partnership.addProgress": (i) => ({ method: "post", url: `/app/kemitraan/${id(i.partnershipId)}/progres`, data: omit(i, "partnershipId") }),
  "partnership.requestCompletion": (i) => ({ method: "post", url: `/app/kemitraan/${id(i.partnershipId)}/selesai`, data: omit(i, "partnershipId") }),
  "partnership.approveCompletion": (i) => ({ method: "post", url: `/app/kemitraan/${id(i.partnershipId ?? i.id)}/selesai/setujui`, data: {} }),
  "partnership.rejectCompletion": (i) => ({ method: "post", url: `/app/kemitraan/${id(i.partnershipId ?? i.id)}/selesai/tolak`, data: omit(i, "partnershipId", "id") }),
  "partnership.cancel": (i) => ({ method: "post", url: `/app/kemitraan/${id(i.partnershipId ?? i.id)}/batal`, data: omit(i, "partnershipId", "id") }),
  "monitoring.setVerified": (i) => ({ method: "post", url: `/pemda/organisasi/${id(i.orgId)}/verifikasi`, data: omit(i, "orgId") }),
  "monitoring.setAccountStatus": (i) => ({ method: "post", url: `/pemda/pelaku-usaha/${id(i.userId)}/status`, data: omit(i, "userId") }),
  "monitoring.remind": (i) => ({ method: "post", url: `/pemda/kemitraan/${id(i.partnershipId)}/pengingat`, data: omit(i, "partnershipId") }),
  "notification.markRead": () => ({ method: "post", url: "/notifikasi/baca", kind: "json" }),
  "media.upload": () => ({ method: "post", url: "/uploads", kind: "json" }),
};
