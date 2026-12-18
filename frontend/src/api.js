const API_URL = import.meta.env.VITE_API_URL ?? 'http://localhost:8000'
const TIMEOUT_MS = 30000

export async function poserQuestion(question) {
  const controller = new AbortController()
  const minuteur = setTimeout(() => controller.abort(), TIMEOUT_MS)

  try {
    const reponseHttp = await fetch(`${API_URL}/api/question`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ question }),
      signal: controller.signal,
    })

    const corps = await reponseHttp.json().catch(() => null)

    if (!reponseHttp.ok) {
      throw new Error(corps?.message || `Erreur du serveur (${reponseHttp.status}).`)
    }

    return corps
  } catch (erreur) {
    if (erreur.name === 'AbortError') {
      throw new Error("Le délai de 30 secondes a été dépassé, vous pouvez réessayer.")
    }
    throw new Error(erreur.message || 'Une erreur réseau est survenue.')
  } finally {
    clearTimeout(minuteur)
  }
}