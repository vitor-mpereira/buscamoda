export function recordContactClick() {
  const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content
  if (!token) return

  void fetch('/eventos/contato', {
    method: 'POST',
    keepalive: true,
    headers: { 'X-CSRF-TOKEN': token },
  }).catch(() => {})
}
