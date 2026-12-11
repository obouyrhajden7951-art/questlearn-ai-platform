/**
 * StudentChallengeService.ts
 * Phase 12 — QuestLearn AI
 * Connecteur API pour le système de défis étudiant.
 *
 * Contrat réel vérifié (TentativeController + StoreReponseRequest) :
 * - POST /etudiant/defis/{idDefi}/start
 * - POST /etudiant/tentatives/{idTentative}/reponses  { idQuestion, idOption, contenuReponseEtudiant }
 * - POST /etudiant/tentatives/{idTentative}/submit    (le score est recalculé côté serveur
 *   depuis les réponses persistées ; aucun score client n'est accepté)
 *
 * Le fallback mock n'est utilisé que si VITE_USE_MOCK_DATA=true ;
 * sinon les erreurs API sont propagées (aucun faux résultat inventé).
 */

import { APP_CONFIG } from '../../../../lib/constants';
import { storageService } from '../../../../services/storage.service';
import { isMockEnabled } from '../../../../services/api';
import { mockStudentChallengeService } from './MockStudentChallengeService';
import type {
  StudentChallenge,
  StudentAttempt,
  StudentHintsState,
  StudentChallengeHint,
  QuestionAnswer,
} from '../types/student-challenge.types';

const API_BASE = APP_CONFIG.API_BASE_URL;

async function request<T>(
  url: string,
  options?: RequestInit
): Promise<T> {
  const token = storageService.getToken();
  const response = await fetch(url, {
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
    credentials: 'include',
    ...options,
  });

  if (!response.ok) {
    const errorBody = await response.json().catch(() => ({}));
    const message =
      (errorBody as { message?: string }).message ||
      `Erreur HTTP ${response.status}`;
    throw new Error(message);
  }

  const json = await response.json();
  // Les APIs PHP retournent { data: ... } ou directement le payload
  return (json.data !== undefined ? json.data : json) as T;
}

// ─── Lister les défis accessibles ────────────────────────────────────────────

export async function listChallenges(): Promise<StudentChallenge[]> {
  try {
    const data = await request<StudentChallenge[]>(`${API_BASE}/etudiant/defis`);
    return Array.isArray(data) ? data : [];
  } catch (err) {
    if (!isMockEnabled()) throw err;
    return [];
  }
}

// ─── Récupérer un défi ───────────────────────────────────────────────────────

export async function getChallenge(
  idDefi: number | string
): Promise<StudentChallenge> {
  try {
    return await request<StudentChallenge>(
      `${API_BASE}/etudiant/defis/${idDefi}`
    );
  } catch (err) {
    if (!isMockEnabled()) throw err;
    console.warn('[StudentChallengeService] getChallenge fallback mock', idDefi);
    return mockStudentChallengeService.getChallenge(Number(idDefi));
  }
}

// ─── Démarrer une tentative ──────────────────────────────────────────────────

export async function startAttempt(
  idDefi: number | string
): Promise<StudentAttempt> {
  try {
    return await request<StudentAttempt>(
      `${API_BASE}/etudiant/defis/${idDefi}/start`,
      { method: 'POST' }
    );
  } catch (err) {
    if (!isMockEnabled()) throw err;
    const msg = err instanceof Error ? err.message : String(err);
    // Propager l'erreur de blocage pour que la UI l'affiche
    if (
      msg.toLowerCase().includes('bloqu') ||
      msg.toLowerCase().includes('echec') ||
      msg.toLowerCase().includes('tentative')
    ) {
      throw err;
    }
    console.warn('[StudentChallengeService] startAttempt fallback mock', idDefi);
    return mockStudentChallengeService.startAttempt(Number(idDefi));
  }
}

// ─── Enregistrer une réponse ─────────────────────────────────────────────────

export async function saveAnswer(
  idTentative: number | string,
  payload: QuestionAnswer
): Promise<void> {
  // Contrat backend (StoreReponseRequest) : une option unique par réponse QCM.
  const body = {
    idQuestion: payload.idQuestion,
    idOption: payload.selectedOptionIds?.[0] ?? null,
    contenuReponseEtudiant: payload.texteLibre ?? null,
  };
  try {
    await request<unknown>(
      `${API_BASE}/etudiant/tentatives/${idTentative}/reponses`,
      {
        method: 'POST',
        body: JSON.stringify(body),
      }
    );
  } catch (err) {
    if (!isMockEnabled()) throw err;
    console.warn('[StudentChallengeService] saveAnswer ignored (mock mode)');
  }
}

// ─── Soumettre une tentative ─────────────────────────────────────────────────

export async function submitAttempt(
  idTentative: number | string,
  answers: QuestionAnswer[]
): Promise<StudentAttempt> {
  if (isMockEnabled()) {
    try {
      // Persiste d'abord chaque réponse, puis clôture : le score vient du serveur.
      for (const answer of answers) {
        await saveAnswer(idTentative, answer);
      }
      return await request<StudentAttempt>(
        `${API_BASE}/etudiant/tentatives/${idTentative}/submit`,
        { method: 'POST', body: JSON.stringify({}) }
      );
    } catch {
      console.warn('[StudentChallengeService] submitAttempt fallback mock', idTentative);
      return mockStudentChallengeService.submitAttempt(
        Number(idTentative),
        answers.map((a) => ({
          idQuestion: a.idQuestion,
          idOptions: a.selectedOptionIds,
          texte: a.texteLibre,
        }))
      );
    }
  }

  for (const answer of answers) {
    await saveAnswer(idTentative, answer);
  }
  return request<StudentAttempt>(
    `${API_BASE}/etudiant/tentatives/${idTentative}/submit`,
    { method: 'POST', body: JSON.stringify({}) }
  );
}

// ─── Récupérer le détail d'une tentative ────────────────────────────────────

export async function getAttemptDetails(
  idTentative: number | string
): Promise<StudentAttempt> {
  try {
    return await request<StudentAttempt>(
      `${API_BASE}/etudiant/tentatives/${idTentative}`
    );
  } catch (err) {
    if (!isMockEnabled()) throw err;
    console.warn('[StudentChallengeService] getAttemptDetails fallback mock', idTentative);
    return mockStudentChallengeService.getAttemptDetails(Number(idTentative));
  }
}

// ─── Récupérer l'état des indices ────────────────────────────────────────────

export async function getHints(
  idDefi: number | string
): Promise<StudentHintsState> {
  try {
    return await request<StudentHintsState>(
      `${API_BASE}/etudiant/defis/${idDefi}/hints`
    );
  } catch (err) {
    if (!isMockEnabled()) throw err;
    console.warn('[StudentChallengeService] getHints fallback mock', idDefi);
    return mockStudentChallengeService.getHints(Number(idDefi));
  }
}

// ─── Utiliser un indice ──────────────────────────────────────────────────────

export async function useHint(
  idDefi: number | string,
  hintId: number | string
): Promise<StudentChallengeHint> {
  try {
    return await request<StudentChallengeHint>(
      `${API_BASE}/etudiant/defis/${idDefi}/hints/${hintId}/use`,
      { method: 'POST' }
    );
  } catch (err) {
    if (!isMockEnabled()) throw err;
    const msg = err instanceof Error ? err.message : String(err);
    // Propager les erreurs métier (ordre, max atteint, bloqué)
    if (
      msg.toLowerCase().includes('ordre') ||
      msg.toLowerCase().includes('max') ||
      msg.toLowerCase().includes('bloqu') ||
      msg.toLowerCase().includes('déjà')
    ) {
      throw err;
    }
    console.warn('[StudentChallengeService] useHint fallback mock', idDefi, hintId);
    const mockRes = await mockStudentChallengeService.useHint(Number(idDefi), Number(hintId));
    return {
      idIndice: Number(hintId),
      contenuIndice: mockRes.contenuIndice,
      ordreIndice: 1,
      estConsulte: true,
    };
  }
}

// ─── Export objet ────────────────────────────────────────────────────────────

export const studentChallengeService = {
  listChallenges,
  getChallenge,
  startAttempt,
  saveAnswer,
  submitAttempt,
  getAttemptDetails,
  getHints,
  useHint,
};

export default studentChallengeService;
