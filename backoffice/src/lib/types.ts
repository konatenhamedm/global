export type Role = 'ROLE_DIRECTION' | 'ROLE_COMMERCIAL' | 'ROLE_OPERATION'
export interface Me { id: number; email: string; nom: string; role: Role; roleLibelle: string }

export type StatutContrat = 'BROUILLON' | 'EN_ATTENTE' | 'SIGNE' | 'ANNULE'
export type StatutPaiement = 'EN_ATTENTE' | 'PARTIEL' | 'PAYE'
export type ModePaiement = 'VIREMENT' | 'CHEQUE' | 'ESPECES' | 'MOBILE_MONEY' | 'AUTRE'
export type StatutPose = 'A_PLANIFIER' | 'PLANIFIEE' | 'POSEE' | 'RETIREE'
export type StatutProposition = 'EN_ATTENTE' | 'ACCEPTEE' | 'REFUSEE'
export type TypePhoto = 'PRES' | 'MI_CHEMIN' | 'LOIN'
export type Canal = 'TELEPHONE' | 'EMAIL' | 'WHATSAPP' | 'VISITE'
export type EtatPanneau = 'LIBRE' | 'RESERVE' | 'OCCUPE'
export type EtatRapport = 'A_ENVOYER' | 'ATTENTE_VALIDATION' | 'VALIDE'

export interface Client { id: number; nom: string; contact: string | null; email: string | null; entreprise?: string | null; contactNom?: string | null; adresse?: string | null; nombreContrats?: number }
export interface Reseau { id: number; code: string; libelle: string; description: string | null; paysId: number | null; ordre: number; actif: boolean; nombrePanneaux: number }
export interface Pays { id: number; code: string; nom: string; nombreVilles?: number; nombreReseaux?: number }
export interface Ville { id: number; paysId: number; nom: string }

export interface ContratLigne {
  id: number; panneauId: number; reference: string; emplacement: string | null; format: string | null; eclairage: string | null
  dateDebut: string; dateFin: string; loyerMensuelHt: number; taxeOdpMensuelle: number; taxeTmMensuelle: number; taxesEnSus: boolean
  montantLocationHt: number; nombreDeMois: number
}
export interface Contrat {
  id: number; numero: string; clientId: number; clientNom: string; clientContact: string | null; marque: string | null; commercialNom: string | null
  statut: StatutContrat; statutPaiement: StatutPaiement; dateDebut: string | null; dateFin: string | null; nbPanneaux: number; remisePct: number
  loyerMensuelHt: number; montantLocationBrutHt: number; montantRemise: number; montantTaxesEnSus: number; montantTotalHt: number; montantTotalTtc: number
  montantPaye: number; soldeDu: number; createdAt: string; envoyeLe: string | null; signeLe: string | null
  termesPaiement?: string | null; conditionsVente?: string | null; lignes?: ContratLigne[]; paiements?: PaiementContrat[]
}

export interface PaiementContrat {
  id: number; montant: number; datePaiement: string; mode: ModePaiement; modeLibelle: string; reference: string | null; note: string | null; enregistrePar: string | null; createdAt: string
}

/** Une « facture » = un contrat de location non annulé. */
export interface Facture extends Contrat { enRetard: boolean; dernierPaiement: string | null }
export interface Encaissements {
  delaiRetardJours: number
  totaux: { facture: number; encaisse: number; reste: number; nbImpayes: number; nbSoldees: number; nbEnRetard: number; montantEnRetard: number; tauxRecouvrement: number | null }
  factures: Facture[]
  derniersPaiements: (PaiementContrat & { contratId: number; contratNumero: string; clientNom: string })[]
}

export interface Rentabilite { vente: number; couts: number; marge: number; taux: number | null }
export interface Photo { id: number; type: TypePhoto; nomOriginal: string | null; createdAt: string }
export interface Impression {
  id: number; numero: string; clientId: number; clientNom: string; clientContact: string | null; panneauId: number; panneauReference: string
  montantImpressionHt: number; montantPoseHt: number; coutProductionHt: number; montantTtc: number; montantPaye: number; statutPaiement: StatutPaiement
  statutPose: StatutPose; format: string | null; largeurM: number | null; hauteurM: number | null
  datePosePrevue: string | null; dateRetraitPrevue: string | null; datePoseReelle: string | null; dateRetraitReel: string | null
  photosCompletes: boolean; nbPhotos: number; rapportId: number | null; rentabilite: Rentabilite; createdAt: string
  caracteristiquesBache?: string | null; conditionsVente?: string | null; contratId?: number | null; photos?: Photo[]
}

export interface Rapport {
  id: number; numero: string; clientId: number; clientNom: string; nbPanneaux: number; etat: EtatRapport; createdAt: string
  envoyeLe: string | null; envoyeA: string | null; valideLe: string | null; validationNote: string | null; validationPreuve: boolean; poses?: Impression[]
}

export interface Proposition {
  id: number; reference: string; clientId: number; clientNom: string; objet: string; montantEstimeHt: number; probabilite: number; ventePotentielle: number
  envoyeLe: string; commercialNom: string | null; commentaire: string | null; statut: StatutProposition; createdAt: string; deciseLe: string | null
}
export interface Previsions {
  enAttente: { nombre: number; montant: number }; acceptees: { nombre: number; montant: number }; refusees: { nombre: number; montant: number }
  ventePotentielle: number; tauxTransformation: number | null
}
export interface Relance { id: number; cible: string; cibleId: number; canal: Canal; note: string | null; auteurNom: string | null; date: string }

export interface FichePanneau {
  loyerLandlordMensuel: number; taxeOdpMensuelle: number; taxeMunicipaleParM2: number; surfaceM2: number; electriciteMensuelle: number; taxeFonciereMensuelle: number; coutMensuel: number
}
export type EtatFace = 'Libre' | 'Reserve' | 'Encours'
export interface FacePanneau { id?: number; code?: string; numFace: string; prix: number; etat: EtatFace; legende: string | null }
export interface Panneau {
  id: number; reference: string; commune: string | null; localisation: string | null; format: string | null; eclairage: string | null
  reseau: string | null; reseauLibelle: string | null; etat: EtatPanneau; tarifMensuelHt: number; fiche: FichePanneau | null
  /** Chemin relatif au dossier public uploads/ (ex. media_deeps/gf-001.jpg), null si pas encore de photo. */
  photo: string | null
  tailleId?: number | null; illuminationId?: number | null; gpsLat?: string | null; gpsLong?: string | null
  faces?: FacePanneau[]
}
export interface PhotoPanneau { photo: string; legende: string }

export interface OccupationLigne { reseau: string; libelle: string; total: number; occupes: number; reserves: number; libres: number; taux: number }
export interface Occupation { parReseau: OccupationLigne[]; total: { total: number; occupes: number; reserves: number; libres: number; taux: number } }
export interface Dashboard {
  jour: string; occupation: Occupation; caMois: number; caAnnee: number; margeMois?: number; tauxMargeMois?: number | null
  contratsEnAttente: number; contratsImpayes: number; propositionsEnAttente: number; ventePotentielle: number; posesAPlanifier: number
  retraitsProches: number; rapportsEnAttente: number; nbAlertes: number; serieCa: { mois: number; montant: number }[]
}
export interface Alerte {
  type: 'CONTRAT' | 'PROPOSITION' | 'RAPPORT_POSE' | 'RETRAIT'; libelle: string; id: number; reference: string; clientId: number; clientNom: string
  depuis: string | null; echeance: string; joursRetard: number; derniereRelance: string | null; nbRelances: number
}
export interface Ventes { annee: number; clients: { clientId: number; clientNom: string; mois: number[]; total: number; contrats: { id: number; numero: string }[] }[]; totauxMensuels: number[]; total: number }
export interface RentabiliteLigne {
  panneauId: number; reference: string; commune: string | null; reseau: string | null; reseauLibelle: string | null; revenu: number; couts: number; marge: number; taux: number | null
  detailCouts: { loyerLandlord: number; taxeOdp: number; taxeMunicipale: number; electricite: number; taxeFonciere: number }
}
export interface RentabiliteMois { mois: string; lignes: RentabiliteLigne[]; totaux: { revenu: number; couts: number; marge: number; taux: number | null } }
export interface PlanningPose {
  id: number; numero: string; clientNom: string; panneau: string; statutPose: StatutPose
  datePosePrevue: string | null; dateRetraitPrevue: string | null; datePoseReelle: string | null; dateRetraitReel: string | null
}
export interface Membre { id: number; email: string; nom: string; role: Role }

export interface BlocProforma { lignes: { libelle: string; prixUnitaire: number; quantite: number; total: number }[]; totalHt: number; remise: number; htApresRemise: number; tva: number; tsp: number; ttc: number }
export interface ProformaCalcule { blocs: { location?: BlocProforma; impression?: BlocProforma; pose?: BlocProforma }; totalGeneralTtc: number; taxes?: { villes: { ville: string; odp: number; tm: number; faces: number; parFace: number; total: number }[]; total: number } }

export type TypeProforma = 'LOCATION_IMPRESSION' | 'LOCATION' | 'IMPRESSION' | 'TAXES'
export interface ProformaResume { id: number; numero: string; type: TypeProforma; clientId: number | null; clientNom: string; totalTtc: number; auteurNom: string | null; creeLe: string; modifieLe: string }
export interface ProformaDetail extends ProformaResume { donnees: Record<string, any> }

export interface Analyse {
  periode: { debut: string; fin: string; jours: number; granularite: 'jour' | 'semaine' | 'mois' }
  ca: { total: number; precedent: number; variation: number | null }
  serieCa: { label: string; ca: number; impression: number }[]
  serieOccupation: { label: string; occupes: number; taux: number }[]
  caParReseau: { reseau: string; libelle: string; ca: number }[]
  topClients: { client: string; ca: number }[]
  contratsParStatut: { statut: string; nombre: number }[]
  propositions: { statut: string; nombre: number; montant: number }[]
  indicateurs: { contratsSignes: number; clientsActifs: number; panierMoyen: number | null; caImpression: number; tauxTransformation: number | null; tauxOccupationMoyen: number; faces: number }
}
