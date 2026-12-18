import { useState } from 'react'
import { poserQuestion } from './api.js'

const LONGUEUR_MAX = 1000

export default function App() {
  const [question, setQuestion] = useState('')
  const [etat, setEtat] = useState('repos') // repos | chargement | succes | erreur
  const [resultat, setResultat] = useState(null)
  const [erreur, setErreur] = useState('')

  const texteTrop = question.length > LONGUEUR_MAX
  const texteVide = question.trim().length === 0

  async function envoyer() {
    if (texteVide || texteTrop) return

    setEtat('chargement')
    setErreur('')

    try {
      const reponse = await poserQuestion(question.trim())
      setResultat(reponse)
      setEtat('succes')
    } catch (e) {
      setErreur(e.message)
      setEtat('erreur')
    }
  }

  return (
    <div className="page">
      <header className="entete">
        <p className="repere">Campusdesk</p>
        <h1>Quelle est votre question ?</h1>
        <p className="sous-titre">
          L'assistant cherche dans la documentation et répond à votre question.
        </p>
      </header>

      <form
        className="formulaire"
        onSubmit={(e) => {
          e.preventDefault()
          envoyer()
        }}
      >
        <label htmlFor="question" className="etiquette">
          Votre question
        </label>
        <textarea
          id="question"
          value={question}
          onChange={(e) => setQuestion(e.target.value)}
          placeholder="ex : mon lien de réinitialisation ne fonctionne plus, que faire ?"
          rows={4}
          disabled={etat === 'chargement'}
        />
        <div className="ligne-formulaire">
          <span className={texteTrop ? 'compteur compteur-alerte' : 'compteur'}>
            {question.length} / {LONGUEUR_MAX}
          </span>
          <button type="submit" disabled={etat === 'chargement' || texteVide || texteTrop}>
            {etat === 'chargement' ? 'Recherche en cours…' : 'Poser la question'}
          </button>
        </div>
      </form>

      {etat === 'chargement' && (
        <p className="etat-info" role="status">
          Recherche dans la documentation, puis génération de la réponse…
        </p>
      )}

      {etat === 'erreur' && (
        <div className="bloc bloc-erreur" role="alert">
          <p>{erreur}</p>
          <button type="button" onClick={envoyer}>
            Réessayer
          </button>
        </div>
      )}

      {etat === 'succes' && resultat && (
        <section className="bloc bloc-resultat">
          <p className="disclaimer">{resultat.disclaimer}</p>
          <p className="reponse">{resultat.reponse}</p>

          <div className="sources">
            <h2>Sources utilisées</h2>
            <ul>
              {resultat.sources.map((source) => (
                <li key={source.id}>
                  <span className="source-id">{source.id}</span>
                  <span className="source-titre">{source.titre}</span>
                  <span className="source-score">score {source.score}</span>
                </li>
              ))}
            </ul>
          </div>

          <p className="meta">
            Durée : {resultat.duree_ms} ms · Tokens : {resultat.tokens}
          </p>
        </section>
      )}
    </div>
  )
}