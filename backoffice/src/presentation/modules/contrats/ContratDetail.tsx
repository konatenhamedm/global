import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Ban, CheckCircle2, FileDown, Phone, Send, Trash2, Wallet } from 'lucide-react'
import { useNavigate } from '@tanstack/react-router'
import { useState } from 'react'
import { preremplirDepuisContrat } from '../proformas/ProformaEditeur'
import { PdfViewer, type SourcePdf } from '../../components/ui/PdfViewer'
import { api } from '@/lib/api'
import { fmtDate, fmtFCFA, MODE_PAIEMENT, STATUT_CONTRAT, STATUT_PAIEMENT } from '@/lib/format'
import type { Contrat } from '@/lib/types'
import { StatusBadge } from '../../components/ui/Badge'
import { Button } from '../../components/ui/Button'
import { ConfirmDialog, Modal } from '../../components/ui/Modal'
import { EncaisserModal, useRafraichirFinances } from '../encaissements/EncaisserModal'
import { Tabs } from '../../components/ui/Tabs'
import { useToast } from '../../components/ui/Toast'
import { Historique, RelanceModal } from '../../components/RelanceModal'

const Ligne = ({ k, v, strong }: { k: string; v: string; strong?: boolean }) => <div className={`flex justify-between gap-4 py-1.5 text-sm ${strong ? 'font-bold' : ''}`}><span className="text-muted">{k}</span><span className="tabular-nums">{v}</span></div>

export function ContratDetail({ id, onClose }: { id: number; onClose: () => void }) {
  const toast = useToast(), qc = useQueryClient()
  const q = useQuery({ queryKey: ['contrat', id], queryFn: () => api.get<Contrat>(`/gestion/contrats/${id}`) })
  const [onglet, setOnglet] = useState<'lignes' | 'finances' | 'suivi'>('lignes')
  const [encaisser, setEncaisser] = useState(false), [paiementAnnule, setPaiementAnnule] = useState<number | null>(null)
  const [relance, setRelance] = useState(false), [annuler, setAnnuler] = useState(false)
  const c = q.data

  const rafraichir = useRafraichirFinances()
  const refresh = () => { rafraichir(id); qc.invalidateQueries({ queryKey: ['contrats'] }) }
  const action = (path: string, ok: string, body?: unknown) => ({ path, ok, body })
  const run = useMutation({
    mutationFn: ({ path, body }: { path: string; ok: string; body?: unknown }) => api.post(`/gestion/contrats/${id}/${path}`, body),
    onSuccess: (_d, v) => { toast.success(v.ok); refresh(); setAnnuler(false) },
    onError: toast.error,
  })
  const retirerPaiement = useMutation({
    mutationFn: (pid: number) => api.del(`/gestion/contrats/${id}/paiements/${pid}`),
    onSuccess: () => { toast.success('Paiement annulé : le solde a été recalculé.'); refresh(); setPaiementAnnule(null) },
    onError: toast.error,
  })
  const navigate = useNavigate()
  const proforma = useMutation({ mutationFn: () => preremplirDepuisContrat(id), onSuccess: d => { sessionStorage.setItem('proforma-depart', JSON.stringify(d)); navigate({ to: '/proformas' }) }, onError: toast.error })
  const [signature, setSignature] = useState(true)
  const [apercu, setApercu] = useState<SourcePdf | null>(null)
  const doc = useMutation({
    mutationFn: (f: 'word' | 'excel') => api.download(`/gestion/contrats/${id}/document`, { format: f, signature: signature ? 1 : 0 }, `Contrat-${c?.numero}.${f === 'word' ? 'docx' : 'xlsx'}`),
    onError: toast.error,
  })

  return (
    <Modal open onClose={onClose} size="3xl" title={c ? `Contrat ${c.numero}` : 'Contrat'} description={c ? `${c.clientNom}${c.marque ? ` · ${c.marque}` : ''}` : undefined}
      footer={c && <>
        <label className="mr-auto flex cursor-pointer items-center gap-2 text-xs font-medium text-muted"><input type="checkbox" checked={signature} onChange={e => setSignature(e.target.checked)} className="size-4 accent-[var(--color-brand)]" />Apposer la signature</label>
        {(['word', 'excel'] as const).map(f => <Button key={f} variant="secondary" icon={<FileDown className="size-4" />} loading={doc.isPending && doc.variables === f} onClick={() => doc.mutate(f)}>{f === 'word' ? 'Word' : 'Excel'}</Button>)}
        <Button variant="secondary" icon={<FileDown className="size-4" />} loading={proforma.isPending} onClick={() => proforma.mutate()}>Proforma</Button>
        <Button variant="secondary" icon={<FileDown className="size-4" />} onClick={() => setApercu({ path: `/gestion/contrats/${id}/document`, nom: `Contrat-${c.numero}.pdf`, params: { format: 'pdf', signature: signature ? 1 : 0 } })}>Aperçu PDF</Button>
        {c.statut !== 'ANNULE' && c.statut !== 'SIGNE' && <Button variant="secondary" icon={<Ban className="size-4" />} onClick={() => setAnnuler(true)}>Annuler</Button>}
        {c.statut === 'EN_ATTENTE' && <Button variant="secondary" icon={<Phone className="size-4" />} onClick={() => setRelance(true)}>Relancer</Button>}
        {c.statut === 'BROUILLON' && <Button icon={<Send className="size-4" />} loading={run.isPending} onClick={() => run.mutate(action('envoyer', 'Contrat marqué comme envoyé au client.'))}>Marquer envoyé</Button>}
        {(c.statut === 'EN_ATTENTE' || c.statut === 'BROUILLON') && <Button variant="success" icon={<CheckCircle2 className="size-4" />} loading={run.isPending} onClick={() => run.mutate(action('signer', 'Contrat signé : les panneaux sont désormais occupés.'))}>Signé par le client</Button>}
      </>}>
      {!c ? <div className="skeleton h-48" /> : (
        <div className="space-y-6">
          <div className="flex flex-wrap items-center gap-2"><StatusBadge status={c.statut} map={STATUT_CONTRAT} /><StatusBadge status={c.statutPaiement} map={STATUT_PAIEMENT} />
            <span className="text-xs text-muted">Commercial : {c.commercialNom ?? '—'} · {c.termesPaiement ?? 'Termes non précisés'}</span></div>

          <Tabs value={onglet} onChange={setOnglet} tabs={[{ key: 'lignes', label: 'Panneaux', badge: c.lignes?.length ?? c.nbPanneaux }, { key: 'finances', label: 'Finances', badge: c.soldeDu > 0 ? 'Solde dû' : undefined }, { key: 'suivi', label: 'Relances & conditions' }]} />

          {onglet === 'lignes' && <div className="overflow-x-auto rounded-xl border border-line">
            <table className="w-full min-w-[640px] text-left text-sm">
              <thead className="bg-surface-2 text-[11px] uppercase tracking-wider text-muted"><tr><th className="px-3 py-2">Site</th><th className="px-3 py-2">Emplacement</th><th className="px-3 py-2">Période</th><th className="px-3 py-2 text-right">Loyer / mois</th><th className="px-3 py-2 text-right">Mois</th><th className="px-3 py-2 text-right">Total HT</th></tr></thead>
              <tbody className="divide-y divide-line">{c.lignes?.map(l => (
                <tr key={l.id}><td className="px-3 py-2 font-mono text-xs font-bold">{l.reference}</td><td className="px-3 py-2 text-xs">{l.emplacement ?? '—'}<div className="text-muted">{[l.format, l.eclairage].filter(Boolean).join(' · ')}</div></td>
                  <td className="whitespace-nowrap px-3 py-2 text-xs">{fmtDate(l.dateDebut)} → {fmtDate(l.dateFin)}</td><td className="px-3 py-2 text-right tabular-nums">{fmtFCFA(l.loyerMensuelHt)}</td>
                  <td className="px-3 py-2 text-right tabular-nums">{l.nombreDeMois}</td><td className="px-3 py-2 text-right font-semibold tabular-nums">{fmtFCFA(l.montantLocationHt)}</td></tr>))}</tbody>
            </table>
          </div>}

          {onglet === 'finances' && <div className="grid gap-6 md:grid-cols-2">
            <div className="rounded-xl border border-line p-4">
              <Ligne k="Location mensuelle HT" v={fmtFCFA(c.loyerMensuelHt)} />
              <Ligne k="Location brute HT" v={fmtFCFA(c.montantLocationBrutHt)} />
              {c.montantRemise > 0 && <Ligne k={`Remise ${c.remisePct} %`} v={`− ${fmtFCFA(c.montantRemise)}`} />}
              {c.montantTaxesEnSus > 0 && <Ligne k="Taxes ODP / TM en sus" v={fmtFCFA(c.montantTaxesEnSus)} />}
              <div className="my-1 border-t border-line" />
              <Ligne k="Montant total du contrat HT" v={fmtFCFA(c.montantTotalHt)} strong />
              <Ligne k="Total TTC (TVA 18 % + TSP 3 %)" v={fmtFCFA(c.montantTotalTtc)} />
              <Ligne k="Déjà encaissé" v={fmtFCFA(c.montantPaye)} />
              <Ligne k="Solde dû" v={fmtFCFA(c.soldeDu)} strong />
              {c.soldeDu > 0 && c.statut !== 'ANNULE' && <Button className="mt-3 w-full" icon={<Wallet className="size-4" />} onClick={() => setEncaisser(true)}>Encaisser un paiement</Button>}
            </div>
            <div className="rounded-xl border border-line p-4 text-sm"><h3 className="mb-2 font-bold">Résumé</h3>
              <Ligne k="Période" v={`${fmtDate(c.dateDebut)} → ${fmtDate(c.dateFin)}`} /><Ligne k="Panneaux" v={String(c.nbPanneaux)} /><Ligne k="Créé le" v={fmtDate(c.createdAt)} />
              <Ligne k="Envoyé le" v={fmtDate(c.envoyeLe)} /><Ligne k="Signé le" v={fmtDate(c.signeLe)} /></div>
            <div className="rounded-xl border border-line p-4 md:col-span-2">
              <h3 className="mb-2 text-sm font-bold">Historique des paiements</h3>
              {!c.paiements?.length ? <p className="text-xs text-muted">Aucun paiement enregistré.</p> : (
                <div className="overflow-x-auto"><table className="w-full min-w-[520px] text-left text-sm">
                  <thead className="text-[11px] uppercase tracking-wider text-muted"><tr><th className="py-1.5 pr-3">Date</th><th className="pr-3">Mode</th><th className="pr-3">Référence</th><th className="pr-3 text-right">Montant</th><th className="pr-3">Saisi par</th><th /></tr></thead>
                  <tbody className="divide-y divide-line">{c.paiements.map(p => (
                    <tr key={p.id}><td className="whitespace-nowrap py-2 pr-3 text-xs">{fmtDate(p.datePaiement)}</td><td className="pr-3 text-xs">{MODE_PAIEMENT[p.mode]}</td>
                      <td className="pr-3 text-xs">{p.reference ?? '—'}{p.note && <div className="text-muted">{p.note}</div>}</td>
                      <td className="pr-3 text-right font-semibold tabular-nums">{fmtFCFA(p.montant)}</td><td className="pr-3 text-xs text-muted">{p.enregistrePar ?? '—'}</td>
                      <td className="text-right"><button type="button" title="Annuler ce paiement" aria-label="Annuler ce paiement" className="rounded-lg p-1.5 text-muted hover:bg-rose-50 hover:text-rose-600" onClick={() => setPaiementAnnule(p.id)}><Trash2 className="size-4" /></button></td></tr>))}</tbody>
                </table></div>)}
            </div>
          </div>}

          {onglet === 'suivi' && <div className="grid gap-6 md:grid-cols-2">
            <div><h3 className="mb-2 text-sm font-bold">Historique des relances</h3><Historique cible="CONTRAT" id={id} /></div>
            <div><h3 className="mb-1 text-sm font-bold">Conditions spécifiques</h3><p className="whitespace-pre-line text-xs text-muted">{c.conditionsVente || 'Aucune condition particulière.'}</p></div>
          </div>}
        </div>
      )}
      {encaisser && c && <EncaisserModal contrat={c} onClose={() => setEncaisser(false)} />}
      <ConfirmDialog open={paiementAnnule != null} onClose={() => setPaiementAnnule(null)} danger title="Annuler ce paiement ?" message="Le montant sera retiré de l'encaissé et le solde dû recalculé. À utiliser en cas d'erreur de saisie." confirmLabel="Annuler le paiement"
        loading={retirerPaiement.isPending} onConfirm={() => paiementAnnule != null && retirerPaiement.mutate(paiementAnnule)} />
      {relance && c && <RelanceModal cible="CONTRAT" id={id} titre={`${c.clientNom} — ${c.numero}`} onClose={() => setRelance(false)} />}
      <ConfirmDialog open={annuler} onClose={() => setAnnuler(false)} danger title="Annuler ce contrat ?" message="Les panneaux seront libérés. Cette action est définitive." confirmLabel="Annuler le contrat"
        loading={run.isPending} onConfirm={() => run.mutate(action('annuler', 'Contrat annulé.'))} />
      <PdfViewer source={apercu} titre={`Aperçu du contrat ${c?.numero ?? ""}`} onClose={() => setApercu(null)} />
    </Modal>
  )
}
