import React from 'react';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { SearchInput } from '@/components/ui/SearchInput';
import { Select } from '@/components/ui/Select';
import {
    Sparkles,
    Clock,
    User
} from 'lucide-react';
import type { StudentPedagogicalOverview, PerformanceLevel } from '../types/ai-analysis.types';

interface StudentAIListProps {
    students: StudentPedagogicalOverview[];
    loading: boolean;
    searchTerm: string;
    onSearchChange: (value: string) => void;
    statusFilter: string;
    onStatusFilterChange: (value: string) => void;
    selectedStudentId?: number;
    onSelectStudent: (student: StudentPedagogicalOverview) => void;
    onRequestAnalysis: (student: StudentPedagogicalOverview) => void;
}

export const StudentAIList: React.FC<StudentAIListProps> = ({
    students,
    loading,
    searchTerm,
    onSearchChange,
    statusFilter,
    onStatusFilterChange,
    selectedStudentId,
    onSelectStudent,
    onRequestAnalysis
}) => {
    const getPerformanceBadge = (level?: PerformanceLevel) => {
        switch (level) {
            case 'CRITIQUE':
                return <Badge variant="danger">Critique</Badge>;
            case 'EN_DIFFICULTE':
                return <Badge variant="warning">En Difficulté</Badge>;
            case 'MOYEN':
                return <Badge variant="cyan">Moyen</Badge>;
            case 'BON':
                return <Badge variant="primary">Bon Niveau</Badge>;
            case 'AVANCE':
                return <Badge variant="success">Avancé</Badge>;
            default:
                return null;
        }
    };

    return (
        <div className="space-y-4">
            {/* Barre de recherche et filtres */}
            <div className="flex flex-col sm:flex-row gap-3">
                <div className="flex-1">
                    <SearchInput
                        value={searchTerm}
                        onChange={(e) => onSearchChange(e.target.value)}
                        onClear={() => onSearchChange('')}
                        placeholder="Rechercher par nom, prénom ou email..."
                    />
                </div>
                <div className="w-full sm:w-48">
                    <Select
                        value={statusFilter}
                        onChange={(e) => onStatusFilterChange(e.target.value)}
                        options={[
                            { value: 'all', label: 'Tous les profils' },
                            { value: 'needs_attention', label: 'Attention Requise' },
                            { value: 'analyzed', label: 'Déjà Analysés' },
                            { value: 'not_analyzed', label: 'Non Analysés' }
                        ]}
                    />
                </div>
            </div>

            {/* Liste des étudiants */}
            {loading ? (
                <div className="space-y-3">
                    {[1, 2, 3, 4].map((i) => (
                        <div key={i} className="h-24 rounded-2xl bg-white/5 border border-white/10 animate-pulse" />
                    ))}
                </div>
            ) : students.length === 0 ? (
                <div className="p-8 text-center bg-white/5 rounded-2xl border border-white/10 text-gray-400">
                    <User className="w-10 h-10 mx-auto text-gray-500 mb-2 opacity-50" />
                    <p className="text-sm font-semibold text-gray-300">Aucun étudiant trouvé</p>
                    <p className="text-xs text-gray-500 mt-0.5">Modifiez vos critères de recherche ou de filtre.</p>
                </div>
            ) : (
                <div className="space-y-3 max-h-[560px] overflow-y-auto pr-1">
                    {students.map((student) => {
                        const isSelected = student.idUtilisateur === selectedStudentId;

                        return (
                            <div
                                key={student.idUtilisateur}
                                onClick={() => onSelectStudent(student)}
                                className={`p-4 rounded-2xl border transition-all cursor-pointer ${
                                    isSelected
                                        ? 'bg-indigo-500/10 border-indigo-500/40 shadow-md ring-1 ring-indigo-500/30'
                                        : 'bg-white dark:bg-[#1E293B]/70 border-gray-100 dark:border-white/10 hover:border-indigo-500/30 hover:shadow-sm'
                                }`}
                            >
                                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    {/* Infos étudiant */}
                                    <div className="flex items-center gap-3">
                                        <div className="w-11 h-11 rounded-xl bg-gradient-to-tr from-indigo-500/20 to-cyan-500/20 border border-indigo-500/30 flex items-center justify-center font-bold text-indigo-500 dark:text-cyan-400 text-sm shrink-0">
                                            {student.prenom[0]}{student.nom[0]}
                                        </div>
                                        <div>
                                            <div className="flex items-center gap-2">
                                                <h4 className="text-sm font-bold text-gray-900 dark:text-white">
                                                    {student.prenom} {student.nom}
                                                </h4>
                                                {student.needs_attention && (
                                                    <Badge variant="danger">Attention</Badge>
                                                )}
                                                {student.latest_analysis && getPerformanceBadge(student.latest_analysis.performance_level)}
                                            </div>
                                            <p className="text-xs text-gray-400 mt-0.5">
                                                {student.email} • {student.groupes.join(', ') || 'Sans groupe'}
                                            </p>
                                        </div>
                                    </div>

                                    {/* Métriques clés */}
                                    <div className="flex items-center gap-4 text-xs">
                                        <div className="text-center sm:text-right">
                                            <span className="text-[10px] text-gray-400 block">Progression</span>
                                            <span className="font-bold text-gray-900 dark:text-white">
                                                {student.progression}%
                                            </span>
                                        </div>
                                        <div className="text-center sm:text-right">
                                            <span className="text-[10px] text-gray-400 block">Tentatives</span>
                                            <span className="font-bold text-gray-900 dark:text-white">
                                                {student.total_tentatives}
                                            </span>
                                        </div>
                                        <div className="text-center sm:text-right">
                                            <span className="text-[10px] text-gray-400 block">Difficultés</span>
                                            <span className={`font-bold ${student.difficultes_actives > 0 ? 'text-amber-500' : 'text-gray-400'}`}>
                                                {student.difficultes_actives} active(s)
                                            </span>
                                        </div>
                                    </div>

                                    {/* Actions */}
                                    <div className="flex items-center gap-2 pt-2 sm:pt-0 border-t sm:border-0 border-gray-100 dark:border-white/5" onClick={(e) => e.stopPropagation()}>
                                        <Button
                                            variant="primary"
                                            size="sm"
                                            onClick={() => onRequestAnalysis(student)}
                                            leftIcon={<Sparkles className="w-3.5 h-3.5" />}
                                        >
                                            {student.latest_analysis ? 'Nouvel Audit IA' : 'Analyser avec IA'}
                                        </Button>
                                    </div>
                                </div>

                                {/* Ligne informative dernière analyse */}
                                <div className="mt-3 pt-2.5 border-t border-gray-100 dark:border-white/5 flex items-center justify-between text-[11px] text-gray-400">
                                    <div className="flex items-center gap-1.5">
                                        <Clock className="w-3 h-3" />
                                        <span>
                                            {student.latest_analysis ? (
                                                <>Dernière analyse : <strong className="text-gray-600 dark:text-gray-300 font-semibold">{new Date(student.latest_analysis.date).toLocaleDateString('fr-FR')}</strong></>
                                            ) : (
                                                <span className="italic">Aucune analyse préalable</span>
                                            )}
                                        </span>
                                    </div>
                                    {student.latest_analysis?.provider && (
                                        <span className="font-mono text-[10px] bg-gray-100 dark:bg-white/5 px-2 py-0.5 rounded">
                                            {student.latest_analysis.provider}
                                        </span>
                                    )}
                                </div>
                            </div>
                        );
                    })}
                </div>
            )}
        </div>
    );
};
