import React from 'react';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { ProgressBar } from '@/components/ui/ProgressBar';
import {
    Brain,
    Sparkles,
    CheckCircle,
    AlertCircle,
    Clock,
    BookOpen,
    HelpCircle,
    RotateCcw,
    ShieldAlert,
    TrendingUp,
    AlertTriangle
} from 'lucide-react';
import type { AIAnalysisRecord, PerformanceLevel } from '../types/ai-analysis.types';

interface AIAnalysisDetailPanelProps {
    record: AIAnalysisRecord | null;
    onReAnalyze?: () => void;
    onClose?: () => void;
}

export const AIAnalysisDetailPanel: React.FC<AIAnalysisDetailPanelProps> = ({
    record,
    onReAnalyze,
    onClose
}) => {
    if (!record) {
        return (
            <div className="h-full min-h-[360px] flex flex-col items-center justify-center p-8 text-center text-gray-400 bg-white dark:bg-[#1E293B]/50 rounded-2xl border border-gray-100 dark:border-white/10">
                <Brain className="w-12 h-12 text-gray-300 dark:text-gray-600 mb-3" />
                <h3 className="text-base font-semibold text-gray-700 dark:text-gray-300">
                    Aucune analyse sélectionnée
                </h3>
                <p className="text-xs text-gray-500 max-w-sm mt-1">
                    Sélectionnez un étudiant dans la liste pour consulter sa dernière analyse IA ou lancez un nouvel audit pédagogique.
                </p>
            </div>
        );
    }

    const { analysis, student_name, student_email, provider, model, created_at, duration_seconds } = record;

    if (!analysis) {
        return (
            <div className="p-6 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-500">
                <div className="flex items-center gap-2 font-bold mb-2">
                    <AlertTriangle className="w-5 h-5" /> Erreur d'analyse
                </div>
                <p className="text-xs">{record.error_message || "Le rapport d'analyse IA n'a pas pu être structuré."}</p>
            </div>
        );
    }

    const getLevelBadge = (level: PerformanceLevel) => {
        switch (level) {
            case 'AVANCE':
                return <Badge variant="success">Niveau : Avancé</Badge>;
            case 'BON':
                return <Badge variant="primary">Niveau : Bon</Badge>;
            case 'MOYEN':
                return <Badge variant="cyan">Niveau : Moyen</Badge>;
            case 'EN_DIFFICULTE':
                return <Badge variant="warning">Niveau : En Difficulté</Badge>;
            case 'CRITIQUE':
                return <Badge variant="danger">Niveau : Critique</Badge>;
            default:
                return <Badge variant="default">Niveau : Non évaluable</Badge>;
        }
    };

    const formattedDate = new Date(created_at).toLocaleString('fr-FR', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });

    const confidencePercent = Math.round(
        analysis.confidence <= 1 ? analysis.confidence * 100 : analysis.confidence
    );

    return (
        <div className="space-y-6 animate-fadeIn">
            {/* Header Fiche Analyse */}
            <div className="p-6 rounded-2xl bg-white dark:bg-[#1E293B]/70 border border-gray-100 dark:border-white/10 shadow-sm">
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-gray-100 dark:border-white/10">
                    <div className="flex items-center gap-3">
                        <div className="w-12 h-12 rounded-2xl bg-gradient-to-tr from-[#6366F1] to-[#06B6D4] flex items-center justify-center text-white font-black text-lg shadow-md shadow-[#6366F1]/20">
                            {student_name ? student_name.slice(0, 2).toUpperCase() : 'ET'}
                        </div>
                        <div>
                            <div className="flex items-center gap-2">
                                <h2 className="text-lg font-black text-gray-900 dark:text-white">
                                    {student_name}
                                </h2>
                                {getLevelBadge(analysis.performance_level)}
                            </div>
                            <p className="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                {student_email} • Matricule #{record.student_id}
                            </p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2">
                        {onReAnalyze && (
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={onReAnalyze}
                                leftIcon={<RotateCcw className="w-3.5 h-3.5" />}
                            >
                                Relancer l'audit
                            </Button>
                        )}
                        {onClose && (
                            <Button variant="ghost" size="sm" onClick={onClose}>
                                Fermer
                            </Button>
                        )}
                    </div>
                </div>

                {/* Métadonnées IA & Score de confiance */}
                <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-4">
                    <div className="p-3 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-100 dark:border-white/5">
                        <span className="text-[11px] text-gray-400 block">Fournisseur IA</span>
                        <div className="flex items-center gap-1.5 mt-0.5">
                            <Sparkles className="w-3.5 h-3.5 text-[#6366F1]" />
                            <span className="text-xs font-bold text-gray-900 dark:text-white truncate">
                                {provider}
                            </span>
                        </div>
                        <span className="text-[10px] text-gray-400 block truncate">{model}</span>
                    </div>

                    <div className="p-3 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-100 dark:border-white/5">
                        <span className="text-[11px] text-gray-400 block">Date d'audit</span>
                        <div className="flex items-center gap-1.5 mt-0.5">
                            <Clock className="w-3.5 h-3.5 text-gray-400" />
                            <span className="text-xs font-semibold text-gray-800 dark:text-gray-200">
                                {formattedDate}
                            </span>
                        </div>
                        <span className="text-[10px] text-gray-400 block">Temps : {duration_seconds}s</span>
                    </div>

                    <div className="col-span-2 p-3 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-100 dark:border-white/5">
                        <div className="flex items-center justify-between text-xs mb-1">
                            <span className="text-gray-500 font-medium">Score de Confiance du Modèle</span>
                            <span className="font-bold text-indigo-500">{confidencePercent}%</span>
                        </div>
                        <ProgressBar
                            value={confidencePercent}
                            variant={confidencePercent > 75 ? 'success' : confidencePercent > 50 ? 'primary' : 'warning'}
                            size="sm"
                        />
                        <span className="text-[10px] text-gray-400 block mt-1">
                            Difficulté suggérée : <strong className="text-gray-700 dark:text-gray-200">{analysis.suggested_difficulty}</strong>
                        </span>
                    </div>
                </div>
            </div>

            {/* Résumé exécutif */}
            <div className="p-5 rounded-2xl bg-white dark:bg-[#1E293B]/70 border border-gray-100 dark:border-white/10 shadow-sm">
                <h3 className="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2 flex items-center gap-2">
                    <BookOpen className="w-4 h-4 text-[#6366F1]" /> Synthèse Pédagogique
                </h3>
                <p className="text-sm text-gray-700 dark:text-gray-200 leading-relaxed font-normal">
                    {analysis.summary}
                </p>
            </div>

            {/* Colonnes Compétences : Forces vs Faiblesses */}
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                {/* Notions Maîtrisées */}
                <div className="p-5 rounded-2xl bg-white dark:bg-[#1E293B]/70 border border-emerald-500/20 shadow-sm">
                    <h4 className="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 mb-3 flex items-center gap-2">
                        <CheckCircle className="w-4 h-4 text-emerald-500" />
                        Notions Maîtrisées ({analysis.mastered_concepts.length})
                    </h4>
                    {analysis.mastered_concepts.length > 0 ? (
                        <div className="flex flex-wrap gap-2">
                            {analysis.mastered_concepts.map((concept, idx) => (
                                <span
                                    key={idx}
                                    className="px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20 text-xs font-medium"
                                >
                                    ✓ {concept}
                                </span>
                            ))}
                        </div>
                    ) : (
                        <p className="text-xs text-gray-400 italic">Aucune notion validée pour le moment.</p>
                    )}
                </div>

                {/* Notions Fragiles / En Difficulté */}
                <div className="p-5 rounded-2xl bg-white dark:bg-[#1E293B]/70 border border-amber-500/20 shadow-sm">
                    <h4 className="text-xs font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400 mb-3 flex items-center gap-2">
                        <AlertCircle className="w-4 h-4 text-amber-500" />
                        Lacunes & Notions Vulnérables ({analysis.weak_concepts.length})
                    </h4>
                    {analysis.weak_concepts.length > 0 ? (
                        <div className="flex flex-wrap gap-2">
                            {analysis.weak_concepts.map((concept, idx) => (
                                <span
                                    key={idx}
                                    className="px-2.5 py-1 rounded-lg bg-amber-500/10 text-amber-700 dark:text-amber-300 border border-amber-500/20 text-xs font-medium"
                                >
                                    ⚠ {concept}
                                </span>
                            ))}
                        </div>
                    ) : (
                        <p className="text-xs text-gray-400 italic">Aucune lacune majeure détectée.</p>
                    )}
                </div>
            </div>

            {/* Erreurs Récurrentes */}
            {analysis.recurring_errors && analysis.recurring_errors.length > 0 && (
                <div className="p-5 rounded-2xl bg-white dark:bg-[#1E293B]/70 border border-gray-100 dark:border-white/10 shadow-sm">
                    <h4 className="text-xs font-bold uppercase tracking-wider text-rose-500 mb-3 flex items-center gap-2">
                        <ShieldAlert className="w-4 h-4" /> Patterns d'Erreurs Identifiés
                    </h4>
                    <ul className="space-y-2">
                        {analysis.recurring_errors.map((error, idx) => (
                            <li key={idx} className="flex items-start gap-2.5 text-xs text-gray-700 dark:text-gray-300">
                                <span className="w-1.5 h-1.5 rounded-full bg-rose-500 shrink-0 mt-1.5" />
                                <span>{error}</span>
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            {/* Recommandations Pédagogiques */}
            <div className="p-5 rounded-2xl bg-white dark:bg-[#1E293B]/70 border border-gray-100 dark:border-white/10 shadow-sm">
                <h4 className="text-xs font-bold uppercase tracking-wider text-indigo-500 mb-3 flex items-center gap-2">
                    <TrendingUp className="w-4 h-4" /> Recommandations Personnalisées
                </h4>
                <div className="space-y-2.5">
                    {analysis.recommendations.map((rec, idx) => (
                        <div
                            key={idx}
                            className="p-3 rounded-xl bg-indigo-50/50 dark:bg-white/5 border border-indigo-100 dark:border-white/5 flex items-start gap-3"
                        >
                            <div className="w-6 h-6 rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 font-bold text-xs flex items-center justify-center shrink-0">
                                {idx + 1}
                            </div>
                            <p className="text-xs text-gray-700 dark:text-gray-200 leading-relaxed font-medium">
                                {rec}
                            </p>
                        </div>
                    ))}
                </div>
            </div>

            {/* Chapitres à réviser */}
            {analysis.chapters_to_review && analysis.chapters_to_review.length > 0 && (
                <div className="p-5 rounded-2xl bg-white dark:bg-[#1E293B]/70 border border-gray-100 dark:border-white/10 shadow-sm">
                    <h4 className="text-xs font-bold uppercase tracking-wider text-[#06B6D4] mb-3 flex items-center gap-2">
                        <BookOpen className="w-4 h-4" /> Modules & Chapitres à Réassigner en Priorité
                    </h4>
                    <div className="space-y-1.5">
                        {analysis.chapters_to_review.map((chap, idx) => (
                            <div key={idx} className="flex items-center gap-2 text-xs text-gray-800 dark:text-gray-200">
                                <span className="text-[#06B6D4] font-bold">→</span>
                                <span className="font-semibold">{chap}</span>
                            </div>
                        ))}
                    </div>
                </div>
            )}

            {/* Limitations & Clause Éthique */}
            {analysis.data_limitations && analysis.data_limitations.length > 0 && (
                <div className="p-4 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 text-xs text-gray-500 dark:text-gray-400">
                    <div className="flex items-start gap-2">
                        <HelpCircle className="w-4 h-4 text-gray-400 shrink-0 mt-0.5" />
                        <div>
                            <span className="font-semibold text-gray-700 dark:text-gray-300">
                                Limitations & Transparence Algorithmique :
                            </span>{' '}
                            {analysis.data_limitations.join(' ')}
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
};
