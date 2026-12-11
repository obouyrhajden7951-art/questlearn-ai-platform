import React, { useState } from 'react';
import { Modal } from '@/components/ui/Modal';
import { Button } from '@/components/ui/Button';
import { Sparkles, CheckCircle2 } from 'lucide-react';
import type { StudentPreviewResponse } from '../services/aiAnalysisService';

interface AIConfirmationModalProps {
    isOpen: boolean;
    onClose: () => void;
    onConfirm: (options?: { forceMock?: boolean }) => Promise<void>;
    preview: StudentPreviewResponse | null;
    isLoading: boolean;
}

export const AIConfirmationModal: React.FC<AIConfirmationModalProps> = ({
    isOpen,
    onClose,
    onConfirm,
    preview,
    isLoading
}) => {
    const [forceMock, setForceMock] = useState(false);

    if (!preview) return null;
    const { pedagogical_data: snapshot, provider_name, model_name, provider_configured } = preview;

    const handleLaunch = async () => {
        await onConfirm({ forceMock });
    };

    return (
        <Modal
            isOpen={isOpen}
            onClose={() => { if (!isLoading) onClose(); }}
            title="Lancement de l'Analyse Pédagogique IA"
            size="lg"
        >
            <div className="space-y-6">
                {/* En-tête informatif */}
                <div className="p-4 rounded-xl bg-gradient-to-r from-indigo-500/10 via-purple-500/10 to-pink-500/10 border border-indigo-500/20">
                    <div className="flex items-start gap-3">
                        <div className="p-2.5 rounded-xl bg-indigo-500/20 text-indigo-400 shrink-0">
                            <Sparkles className="w-5 h-5" />
                        </div>
                        <div>
                            <h4 className="text-sm font-bold text-gray-900 dark:text-white">
                                Diagnostic IA pour {snapshot.etudiant.prenom} {snapshot.etudiant.nom}
                            </h4>
                            <p className="text-xs text-gray-600 dark:text-gray-300 mt-1 leading-relaxed">
                                Le moteur d'analyse va agréger les résultats d'épreuves, le taux de complétion, les erreurs répétées et les difficultés actives pour construire un prompt strict et produire des remédiations personnalisées.
                            </p>
                        </div>
                    </div>
                </div>

                {/* Instantané des données transmises */}
                <div>
                    <h5 className="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-3 flex items-center gap-1.5">
                        <CheckCircle2 className="w-4 h-4 text-emerald-500" /> Données transmises au prompt (Anonymisées)
                    </h5>

                    <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4">
                        <div className="p-3 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10">
                            <span className="text-[11px] text-gray-500 block">Progression</span>
                            <span className="text-lg font-black text-gray-900 dark:text-white">
                                {snapshot.progression.pourcentage_global}%
                            </span>
                            <span className="text-[10px] text-gray-400 block mt-0.5">
                                {snapshot.progression.etapes_validees}/{snapshot.progression.etapes_total} étapes
                            </span>
                        </div>

                        <div className="p-3 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10">
                            <span className="text-[11px] text-gray-500 block">Score Moyen</span>
                            <span className="text-lg font-black text-gray-900 dark:text-white">
                                {snapshot.evaluations.score_moyen}%
                            </span>
                            <span className="text-[10px] text-gray-400 block mt-0.5">
                                {snapshot.evaluations.total_tentatives} épreuves
                            </span>
                        </div>

                        <div className="p-3 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10">
                            <span className="text-[11px] text-gray-500 block">Échecs</span>
                            <span className="text-lg font-black text-rose-500">
                                {snapshot.evaluations.tentatives_echouees}
                            </span>
                            <span className="text-[10px] text-gray-400 block mt-0.5">
                                sur {snapshot.evaluations.total_tentatives} tentatives
                            </span>
                        </div>

                        <div className="p-3 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10">
                            <span className="text-[11px] text-gray-500 block">Difficultés Actives</span>
                            <span className="text-lg font-black text-amber-500">
                                {snapshot.difficultes_detectees.length}
                            </span>
                            <span className="text-[10px] text-gray-400 block mt-0.5">
                                alertes signalées
                            </span>
                        </div>
                    </div>

                    {/* Difficultés détectées */}
                    {snapshot.difficultes_detectees.length > 0 && (
                        <div className="p-3 rounded-xl bg-amber-500/10 border border-amber-500/20 text-xs">
                            <span className="font-bold text-amber-500 block mb-1.5">
                                Difficultés actives identifiées ({snapshot.difficultes_detectees.length}) :
                            </span>
                            <div className="flex flex-wrap gap-1.5">
                                {snapshot.difficultes_detectees.map((d, idx) => (
                                    <span key={idx} className="px-2 py-0.5 rounded-md bg-amber-500/20 text-amber-400 font-mono text-[11px]">
                                        {d.notion} ({d.occurrences}x échec)
                                    </span>
                                ))}
                            </div>
                        </div>
                    )}
                </div>

                {/* Information Fournisseur & Mode */}
                <div className="pt-2 border-t border-gray-200 dark:border-white/10 space-y-2">
                    <div className="text-xs text-gray-500 dark:text-gray-400 flex items-center justify-between">
                        <span>Fournisseur IA sélectionné : <strong className="text-gray-800 dark:text-gray-200">{provider_name}</strong> ({model_name})</span>
                        <span className={`px-2 py-0.5 rounded text-[10px] font-bold ${provider_configured ? 'bg-emerald-500/10 text-emerald-400' : 'bg-amber-500/10 text-amber-400'}`}>
                            {provider_configured ? 'Actif' : 'Mode Déterministe'}
                        </span>
                    </div>

                    <label className="flex items-center gap-3 cursor-pointer select-none pt-1">
                        <input
                            type="checkbox"
                            checked={forceMock}
                            onChange={(e) => setForceMock(e.target.checked)}
                            className="w-4 h-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <span className="text-xs text-gray-600 dark:text-gray-300">
                            Forcer le simulateur déterministe (sans appel d'API distante)
                        </span>
                    </label>
                </div>

                {/* Boutons d'action */}
                <div className="flex items-center justify-end gap-3 pt-3">
                    <Button
                        variant="ghost"
                        onClick={onClose}
                        disabled={isLoading}
                    >
                        Annuler
                    </Button>
                    <Button
                        variant="primary"
                        onClick={handleLaunch}
                        isLoading={isLoading}
                        leftIcon={<Sparkles className="w-4 h-4" />}
                    >
                        {isLoading ? 'Analyse en cours...' : 'Exécuter l\'analyse IA'}
                    </Button>
                </div>
            </div>
        </Modal>
    );
};
