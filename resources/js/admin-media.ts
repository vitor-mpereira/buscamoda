for (const form of document.querySelectorAll('[data-photo-upload]')) {
  const input = form.querySelector<HTMLInputElement>('input[type=file]')
  const preview = form.querySelector<HTMLImageElement>('[data-photo-preview]')
  if (!input || !preview) continue

  let previewUrl: string | undefined
  input.addEventListener('change', () => {
    if (previewUrl) URL.revokeObjectURL(previewUrl)
    previewUrl = undefined
    preview.hidden = true
    preview.removeAttribute('src')

    const file = input.files?.[0]
    if (!file || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) return

    previewUrl = URL.createObjectURL(file)
    preview.src = previewUrl
    preview.hidden = false
  })
}
