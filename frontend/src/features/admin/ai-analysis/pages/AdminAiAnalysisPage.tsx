import React, { useState, useEffect, useCallback } from 'react';
import { aiAnalysisService, type StudentPreviewResponse } from '../services/aiAnalysisService';
import { AIAnalysisStatsCards } from '../components/AIAnalysisStatsCards';
import { StudentAIList } from '../components/StudentAIList';
import { AIAnalysisDetailPanel } from '../components/AIAnalysisDetailPanel';
import { AIAnalysisHistory } from '../components/AIAnalysisHistory';
import { AIConfirmationModal } from '../components/AIConfirmationModal';
import { Button } from '@/components/ui/Button';
import {
    Sparkles,
    RefreshCw,
    History,
    Users,
    AlertCircle,
    CheckCircle2
} from 'lucide-react';
import type {
    StudentPedagogicalOverview,
    AIAnalysisRecord,
    AIStatsOverview
} from '../types/ai-analysis.types';

export const AdminAiAnalysisPage: React.FC = () => {
    // États données
    const [stats, setStats] = useState<AIStatsOverview | null>(null);
    const [students, setStudents] = useState<StudentPedagogicalOverview[]>([]);
    const [loadingStats, setLoadingStats] = useState(true);
    const [loadingStudents, setLoadingStudents] = useState(true);

    // Filtres
    const [searchTerm, setSearchTerm] = useState('');
    const [statusFilter, setStatusFilter] = useState('all');

    // Étudiant sélectionné & Rapport actif
    const [selectedStudent, setSelectedStudent] = useState<StudentPedagogicalOverview | null>(null);
    const [activeRecord, setActiveRecord] = useState<AIAnalysisRecord | null>(null);
    const [studentHistory, setStudentHistory] = useState<AIAnalysisRecord[]>([]);

    // Modal de confirmation & Lancement IA
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [previewSnapshot, setPreviewSnapshot] = useState<StudentPreviewResponse | null>(null);
    const [isAnalyzing, setIsAnalyzing] = useState(false);
    const [feedbackMessage, setFeedbackMessage] = useState<{ type: 'success' | 'error'; text: string } | null>(null);

    // Onglet principal (Étudiants & Diagnostic vs Historique Global)
    const [activeTab, setActiveTab] = useState<'audit' | 'all_history'>('audit');
    const [allHistory, setAllHistory] = useState<AIAnalysisRecord[]>([]);

    // Chargement des statistiques
    const loadStats = useCallback(async () => {
        try {
            setLoadingStats(true);
            const data = await aiAnalysisService.getStats();
            setStats(data);
        } catch (err) {
            console.error('Erreur chargement stats IA:', err);
        } finally {
            setLoadingStats(false);
        }
    }, []);

    // Chargement des étudiants
    const loadStudents = useCallback(async () => {
        try {
            setLoadingStudents(true);
            const list = await aiAnalysisService.getStudents({
                search: searchTerm,
                status: statusFilter
            });
            setStudents(list);

            // Si un étudiant est déjà sélectionné, on le met à jour
            if (selectedStudent) {
                const updated = list.find(s => s.idUtilisateur === selectedStudent.idUtilisateur);
                if (updated) setSelectedStudent(updated);
            } else if (list.length > 0) {
                handleSelectStudent(list[0]);
            }
        } catch (err) {
            console.error('Erreur chargement étudiants:', err);
        } finally {
            setLoadingStudents(false);
        }
    }, [searchTerm, statusFilter, selectedStudent?.idUtilisateur]);

    useEffect(() => {
        loadStats();
    }, [loadStats]);

    useEffect(() => {
        loadStudents();
    }, [searchTerm, statusFilter]);

    // Sélection d'un étudiant
    const handleSelectStudent = async (student: StudentPedagogicalOverview) => {
        setSelectedStudent(student);
        try {
            const history = await aiAnalysisService.getStudentHistory(student.idUtilisateur);
            setStudentHistory(history);
            if (history.length > 0) {
                setActiveRecord(history[0]);
            } else {
                setActiveRecord(null);
            }
        } catch (err) {
            console.error('Erreur chargement historique étudiant:', err);
            setActiveRecord(null);
        }
    };

    // Demande d'analyse (Ouvre la modal de prévisualisation)
    const handleRequestAnalysis = async (student: StudentPedagogicalOverview) => {
        try {
            setSelectedStudent(student);
            const snapshot = await aiAnalysisService.getStudentPreview(student.idUtilisateur);
            setPreviewSnapshot(snapshot);
            setIsModalOpen(true);
        } catch (err) {
            setFeedbackMessage({
                type: 'error',
                text: "Impossible de générer l'aperçu des données pédagogiques."
            });
        }
    };

    // Exécution de l'analyse IA
    const handleConfirmAnalysis = async (options?: { forceMock?: boolean }) => {
        if (!selectedStudent) return;

        try {
            setIsAnalyzing(true);
            const resultRecord = await aiAnalysisService.triggerAnalysis(selectedStudent.idUtilisateur, options);
            setActiveRecord(resultRecord);
            setIsModalOpen(false);

            setFeedbackMessage({
                type: 'success',
                text: `Analyse IA complétée avec succès pour ${selectedStudent.prenom} ${selectedStudent.nom} (Fournisseur : ${resultRecord.provider}).`
            });

            // Recharger l'historique de cet étudiant et la liste globale
            const history = await aiAnalysisService.getStudentHistory(selectedStudent.idUtilisateur);
            setStudentHistory(history);
            loadStats();
            loadStudents();

            setTimeout(() => setFeedbackMessage(null), 5000);
        } catch (err: any) {
            setFeedbackMessage({
                type: 'error',
                text: err.message || "Une erreur est survenue lors de l'exécution de l'analyse IA."
            });
        } finally {
            setIsAnalyzing(false);
        }
    };

    // Chargement de tout l'historique
    const loadAllHistory = async () => {
        try {
            const records = await aiAnalysisService.getAllAnalyses();
            setAllHistory(records);
        } catch (err) {
            console.error('Erreur chargement global history:', err);
        }
    };

    return (
        <div className="space-y-8 animate-fadeIn">
            {/* Header de la page */}
            <div className="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#6366F1]/15 border border-[#6366F1]/30 text-[#6366F1] dark:text-indigo-400 text-xs font-bold uppercase tracking-wider mb-2">
                        <Sparkles className="w-3.5 h-3.5" /> Moteur d'Adaptabilité Pédagogique & IA
                    </div>
                    <h1 className="text-2xl sm:text-3xl font-black text-[#0F172A] dark:text-white tracking-tight">
                        Analyses Cognitives & Diagnostic IA
                    </h1>
                    <p className="text-sm text-gray-500 dark:text-gray-400 mt-1 max-w-2xl">
                        Analyse intelligente des résultats de quizz, tentatives d'épreuves, temps d'apprentissage et détection des notions fragiles avec remédiation automatisée.
                    </p>
                </div>

                <div className="flex items-center gap-2.5">
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={() => { loadStats(); loadStudents(); }}
                        leftIcon={<RefreshCw className="w-3.5 h-3.5" />}
                    >
                        Actualiser
                    </Button>
                </div>
            </div>

            {/* Notification Toast/Feedback */}
            {feedbackMessage && (
                <div className={`p-4 rounded-xl border flex items-center justify-between ${
                    feedbackMessage.type === 'success'
                        ? 'bg-emerald-500/10 border-emerald-500/20 text-emerald-600 dark:text-emerald-400'
                        : 'bg-rose-500/10 border-rose-500/20 text-rose-600 dark:text-rose-400'
                }`}>
                    <div className="flex items-center gap-2 text-xs font-semibold">
                        {feedbackMessage.type === 'success' ? (
                            <CheckCircle2 className="w-4 h-4 shrink-0" />
                        ) : (
                            <AlertCircle className="w-4 h-4 shrink-0" />
                        )}
                        <span>{feedbackMessage.text}</span>
                    </div>
                    <button
                        onClick={() => setFeedbackMessage(null)}
                        className="text-xs opacity-60 hover:opacity-100 font-bold ml-4"
                    >
                        ✕
                    </button>
                </div>
            )}

            {/* 4 Cartes de statistiques / KPIs */}
            <AIAnalysisStatsCards stats={stats} loading={loadingStats} />

            {/* Onglets navigation */}
            <div className="flex border-b border-gray-200 dark:border-white/10">
                <button
                    onClick={() => setActiveTab('audit')}
                    className={`pb-3 px-4 text-xs font-bold uppercase tracking-wider flex items-center gap-2 border-b-2 transition-colors ${
                        activeTab === 'audit'
                            ? 'border-indigo-500 text-indigo-500'
                            : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'
                    }`}
                >
                    <Users className="w-4 h-4" /> Cohorte & Diagnostic Étudiant
                </button>
                <button
                    onClick={() => { setActiveTab('all_history'); loadAllHistory(); }}
                    className={`pb-3 px-4 text-xs font-bold uppercase tracking-wider flex items-center gap-2 border-b-2 transition-colors ${
                        activeTab === 'all_history'
                            ? 'border-indigo-500 text-indigo-500'
                            : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'
                    }`}
                >
                    <History className="w-4 h-4" /> Registre des Audits IA ({stats?.total_analyses ?? 0})
                </button>
            </div>

            {/* Contenu principal selon onglet */}
            {activeTab === 'audit' ? (
                <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    {/* Colonne Gauche : Liste des étudiants (5 cols) */}
                    <div className="lg:col-span-5 space-y-4">
                        <div className="p-4 rounded-2xl bg-white dark:bg-[#1E293B]/70 border border-gray-100 dark:border-white/10 shadow-sm">
                            <h3 className="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-3 flex items-center gap-2">
                                <Users className="w-4 h-4 text-[#6366F1]" /> Étudiants de la Plateforme
                            </h3>
                            <StudentAIList
                                students={students}
                                loading={loadingStudents}
                                searchTerm={searchTerm}
                                onSearchChange={setSearchTerm}
                                statusFilter={statusFilter}
                                onStatusFilterChange={setStatusFilter}
                                selectedStudentId={selectedStudent?.idUtilisateur}
                                onSelectStudent={handleSelectStudent}
                                onRequestAnalysis={handleRequestAnalysis}
                            />
                        </div>
                    </div>

                    {/* Colonne Droite : Fiche d'Analyse active & Historique (7 cols) */}
                    <div className="lg:col-span-7 space-y-6">
                        <AIAnalysisDetailPanel
                            record={activeRecord}
                            onReAnalyze={() => selectedStudent && handleRequestAnalysis(selectedStudent)}
                        />

                        {/* Historique spécifique à cet étudiant */}
                        {selectedStudent && (
                            <div className="p-5 rounded-2xl bg-white dark:bg-[#1E293B]/70 border border-gray-100 dark:border-white/10 shadow-sm">
                                <AIAnalysisHistory
                                    history={studentHistory}
                                    selectedId={activeRecord?.id}
                                    onSelectRecord={(rec) => setActiveRecord(rec)}
                                    studentName={`${selectedStudent.prenom} ${selectedStudent.nom}`}
                                />
                            </div>
                        )}
                    </div>
                </div>
            ) : (
                /* Onglet Registre Global de tous les audits */
                <div className="p-6 rounded-2xl bg-white dark:bg-[#1E293B]/70 border border-gray-100 dark:border-white/10 shadow-sm">
                    <AIAnalysisHistory
                        history={allHistory}
                        selectedId={activeRecord?.id}
                        onSelectRecord={(rec) => {
                            setActiveRecord(rec);
                            setActiveTab('audit');
                        }}
                    />
                </div>
            )}

            {/* Modal de prévisualisation et confirmation transparente */}
            <AIConfirmationModal
                isOpen={isModalOpen}
                onClose={() => setIsModalOpen(false)}
                onConfirm={handleConfirmAnalysis}
                preview={previewSnapshot}
                isLoading={isAnalyzing}
            />
        </div>
    );
};
